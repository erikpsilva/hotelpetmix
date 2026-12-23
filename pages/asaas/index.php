<?php
declare(strict_types=1);

// Webhook do Asaas: https://hotelpetmix.com.br/asaas/webhook
// Configurar nas duas contas do Asaas (sandbox e produção), cada uma com o token do seu ambiente em secrets/asaas.json.
// O token recebido identifica o ambiente: um evento de homologação nunca vira pagamento de produção.
// Sandbox também recebe TRANSFER_DONE, TRANSFER_FAILED e TRANSFER_CANCELLED.

if (!defined('ROOT') || $subdomain !== null || !in_array($route[1] ?? '', ['webhook','carteira','autorizar-sandbox'], true)) {
    http_response_code(404);
    exit;
}
require_once ROOT . '/config/asaas_contratacao.php';
header('Content-Type: application/json');

function webhookResposta(int $status, string $texto): never
{
    http_response_code($status);
    exit(json_encode(['ok' => $status < 300, 'mensagem' => $texto]));
}

function registrarEvento(PDO $db, int $pagamento, string $provedor, string $eventoId): void
{
    asaasSql($db, 'INSERT INTO eventos_pagamento(pagamento_id,provedor,evento_externo,processado_em) VALUES (?,?,?,NOW())',
        [$pagamento, $provedor, $eventoId]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') webhookResposta(405, 'Use POST.');
$recebido = (string)($_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '');
if ($route[1]==='autorizar-sandbox') {
    require __DIR__.'/autorizar.php';
    exit;
}
if ($route[1] === 'carteira') {
    require __DIR__.'/carteira.php';
    exit;
}
$amb = null;
$configurado = false;
foreach (array_keys(ASAAS_AMBIENTES) as $ambiente) {
    $config = asaasConfig($ambiente);
    if (!$config || strlen($config['webhook_token']) < 16) continue;
    $configurado = true;
    if (hash_equals($config['webhook_token'], $recebido)) $amb = $ambiente;
}
if ($amb && $recebido === (asaasConfig($amb === 'producao' ? 'homologacao' : 'producao')['webhook_token'] ?? '')) {
    webhookResposta(503, 'Use tokens distintos por ambiente.');
}
if (!$configurado) webhookResposta(503, 'Webhook não configurado.');
if (!$amb) webhookResposta(401, 'Token inválido.');
$provedor = asaasProvedor($amb);
$evento = json_decode((string)file_get_contents('php://input'), true);
if ($amb==='homologacao' && is_array($evento) && is_string($evento['event']??null)) {
    $transfer=str_starts_with($evento['event'],'TRANSFER_');
    $item=$evento[$transfer?'transfer':'payment']??[];
    if (($transfer || str_starts_with($evento['event'],'PAYMENT_'))
        && is_string($item['externalReference']??null) && str_starts_with($item['externalReference'],'hpm-')) {
        require __DIR__.'/interna.php';
        exit;
    }
    if ($transfer) webhookResposta(200,'Transferência externa à carteira.');
}
$cobranca = $evento['payment'] ?? null;
if (!is_array($evento) || !is_array($cobranca) || empty($evento['event']) || empty($cobranca['id'])) {
    webhookResposta(400, 'Evento inválido.');
}
$tipo = (string)$evento['event'];
$eventoId = (string)($evento['id'] ?? ($tipo . '-' . $cobranca['id']));
if (!in_array($tipo, ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED', 'PAYMENT_OVERDUE', 'PAYMENT_REFUNDED'], true)) {
    webhookResposta(200, 'Evento ignorado.');
}

$db = getDbConnection();
try {
    $id = $cobranca['id'];
    if (!is_string($id) || !preg_match('/^pay_[a-zA-Z0-9_-]+$/D', $id)) webhookResposta(400, 'Cobrança inválida.');
    $cobranca = asaas($amb, 'GET', '/payments/' . rawurlencode($id));
    if (($cobranca['id'] ?? null) !== $id) webhookResposta(502, 'Cobrança divergente.');
    $db->beginTransaction();
    $pagamento = asaasSql($db, 'SELECT * FROM pagamentos WHERE provedor=? AND referencia=? FOR UPDATE',
        [$provedor, $cobranca['id']])->fetch();
    if ($pagamento && asaasSql($db, 'SELECT id FROM eventos_pagamento WHERE provedor=? AND evento_externo=?',
        [$provedor, $eventoId])->fetch()) {
        $db->commit();
        webhookResposta(200, 'Evento já processado.');
    }
    $assinatura = !empty($cobranca['subscription'])
        ? asaasSql($db, 'SELECT a.* FROM assinaturas a JOIN contratacoes c ON c.hotel_id=a.hotel_id AND CAST(c.asaas_assinatura AS BINARY)=CAST(a.referencia_externa AS BINARY) WHERE a.referencia_externa=? AND c.asaas_ambiente=? AND c.asaas_cliente=? FOR UPDATE', [$cobranca['subscription'], $amb, $cobranca['customer'] ?? ''])->fetch()
        : null;

    if ($tipo === 'PAYMENT_CONFIRMED' || $tipo === 'PAYMENT_RECEIVED') {
        // Confirma pelo próprio Asaas antes de liberar algo (não confia só no corpo recebido).

        if (!asaasPago((string)$cobranca['status'])) {
            $db->commit();
            webhookResposta(200, 'Cobrança ainda não paga.');
        }
        $ref = (string)($cobranca['externalReference'] ?? '');
        $pedido = asaasSql($db, 'SELECT * FROM contratacoes WHERE asaas_ambiente=? AND (asaas_cobranca=? OR (asaas_assinatura IS NOT NULL AND asaas_assinatura=?)
            OR (?<>\'\' AND CONCAT(\'contratacao-\',id)=?)) ORDER BY id LIMIT 1 FOR UPDATE',
            [$amb, $cobranca['id'], $cobranca['subscription'] ?? '', $ref, $ref])->fetch();
        if ($pedido && !$pedido['hotel_id']) {
            // Primeira mensalidade: cria o hotel e a fila implanta o banco.
            asaasConcluir($db, $pedido, $cobranca);
        } elseif ($pagamento) {
            if ($pagamento['estado'] !== 'confirmado') {
                asaasSql($db, "UPDATE pagamentos SET estado='confirmado',confirmado_em=NOW() WHERE id=?", [$pagamento['id']]);
            }
            registrarEvento($db, (int)$pagamento['id'], $provedor, $eventoId);
        } elseif ($assinatura && $assinatura['estado'] !== 'cancelada') {
            if (number_format((float)$cobranca['value'], 2, '.', '') !== number_format((float)$assinatura['valor_mensal'], 2, '.', '')) throw new DomainException('Valor de renovação divergente.');
            // Renovação mensal: registra o recebimento e avança o vencimento.
            $vencimento = $cobranca['dueDate'] ?? date('Y-m-d');
            asaasSql($db, "INSERT INTO pagamentos(assinatura_id,provedor,referencia,valor,competencia,estado,confirmado_em)
                VALUES (?,?,?,?,?,'confirmado',NOW())",
                [$assinatura['id'], $provedor, $cobranca['id'], number_format((float)$cobranca['value'], 2, '.', ''), $vencimento]);
            registrarEvento($db, (int)$db->lastInsertId(), $provedor, $eventoId);
            asaasSql($db, "UPDATE assinaturas SET estado='ativa',
                proximo_vencimento=GREATEST(COALESCE(proximo_vencimento,'1000-01-01'),DATE_ADD(?, INTERVAL (SELECT meses FROM planos WHERE planos.id=assinaturas.plano_id) MONTH)) WHERE id=?",
                [$vencimento, $assinatura['id']]);
        }
    } elseif ($tipo === 'PAYMENT_OVERDUE') {
        if (($cobranca['status'] ?? '') === 'OVERDUE' && $assinatura && $assinatura['estado'] === 'ativa') {
            asaasSql($db, "UPDATE assinaturas SET estado='atrasada' WHERE id=?", [$assinatura['id']]);
        }
    } elseif ($tipo === 'PAYMENT_REFUNDED' && ($cobranca['status'] ?? '') === 'REFUNDED' && $pagamento && $pagamento['estado'] === 'confirmado') {
        // Estorno feito no Asaas: registra, sem suspender o hotel automaticamente (mesma regra do estorno manual).
        asaasSql($db, "UPDATE pagamentos SET estado='estornado',estornado_em=NOW() WHERE id=?", [$pagamento['id']]);
        registrarEvento($db, (int)$pagamento['id'], $provedor, $eventoId);
    }
    $db->commit();
    webhookResposta(200, 'Processado.');
} catch (Throwable $erro) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('HotelPetMix: webhook Asaas falhou em ' . $tipo . ' (' . $erro->getCode() . ')');
    webhookResposta(500, 'Falha ao processar. O Asaas tentará novamente.');
}
