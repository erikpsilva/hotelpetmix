<?php
declare(strict_types=1);

// Contratação da plataforma com cobrança no Asaas. Usado pelo checkout, pelo webhook e pela fila.
// Cada pedido (contratacoes) vira um cliente + uma assinatura recorrente no Asaas; a primeira cobrança paga cria o hotel.
// O pedido guarda em asaas_ambiente onde foi criado: trocar o ambiente na central não mistura cobranças.

require_once __DIR__ . '/asaas.php';
require_once __DIR__ . '/documentos.php';

// Ambiente escolhido na central. Começa em homologação até o administrador ativar a produção.
function asaasAmbienteAtivo(array $prefs): string
{
    return ($prefs['ambiente'] ?? '') === 'producao' ? 'producao' : 'homologacao';
}

function asaasDisponivel(array $prefs): bool
{
    $config = asaasConfig(asaasAmbienteAtivo($prefs));
    return $config !== null && strlen($config['webhook_token']) >= 16 && ($prefs['gateway'] ?? '') === 'Asaas' && empty($prefs['pausa']);
}

function asaasSql(PDO $db, string $sql, array $params = []): PDOStatement
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query;
}

// Pedido ainda sem cobrança passa para o ambiente ativo; o cliente do outro ambiente não serve.
function asaasUsarAmbiente(PDO $db, array &$order, string $ambiente): void
{
    if ($order['asaas_ambiente'] === $ambiente) return;
    asaasSql($db, 'UPDATE contratacoes SET asaas_ambiente=?,asaas_cliente=NULL WHERE id=?', [$ambiente, $order['id']]);
    $order['asaas_ambiente'] = $ambiente;
    $order['asaas_cliente'] = null;
}

function asaasGarantirCliente(PDO $db, array &$order): string
{
    if ($order['asaas_cliente']) return $order['asaas_cliente'];
    $amb = $order['asaas_ambiente'];
    $existente = asaas($amb, 'GET', '/customers?externalReference=' . rawurlencode('contratacao-' . $order['id'])
        . '&cpfCnpj=' . $order['cpf'])['data'][0] ?? null;
    $cliente = $existente ?: asaas($amb, 'POST', '/customers', [
        'name' => $order['responsavel'],
        'cpfCnpj' => $order['cpf'],
        'email' => $order['email'],
        'mobilePhone' => $order['telefone'],
        'company' => $order['hotel'],
        'externalReference' => 'contratacao-' . $order['id'],
    ]);
    asaasSql($db, 'UPDATE contratacoes SET asaas_cliente=? WHERE id=?', [$cliente['id'], $order['id']]);
    return $order['asaas_cliente'] = $cliente['id'];
}

function asaasExigirPix(array $assinatura, array $cobranca): void
{
    // Sem chave Pix ativa, o Asaas pode substituir a assinatura por boleto.
    if (($assinatura['billingType'] ?? null) !== 'PIX' || ($cobranca['billingType'] ?? null) !== 'PIX') {
        throw new DomainException('Pix indisponível no momento. Escolha cartão ou tente mais tarde.');
    }
}

function asaasNovaAssinatura(PDO $db, array &$order, string $forma, array $extra = []): array
{
    $amb = $order['asaas_ambiente'];
    $meses=(int)asaasSql($db,'SELECT meses FROM planos WHERE id=? AND ativo=1 AND mensalidade=?',[$order['plano_id'],$order['valor']])->fetchColumn();
    $cycle=match($meses){1=>'MONTHLY',6=>'SEMIANNUALLY',12=>'YEARLY',default=>throw new DomainException('Plano alterado. Revise a contratação.')};
    $assinatura = asaas($amb, 'POST', '/subscriptions', [
        'customer' => asaasGarantirCliente($db, $order),
        'billingType' => $forma === 'pix' ? 'PIX' : 'CREDIT_CARD',
        'value' => (float)$order['valor'],
        'nextDueDate' => date('Y-m-d'),
        'cycle' => $cycle,
        'description' => "HotelPetMix · ".($meses===1?'Mensal':($meses===6?'Semestral':'Anual'))." · " . $order['subdominio'] . '.hotelpetmix.com.br',
        'externalReference' => 'contratacao-' . $order['id'],
    ] + $extra);
    try {
        $cobrancas = asaas($amb, 'GET', '/subscriptions/' . rawurlencode($assinatura['id']) . '/payments');
        $primeira = $cobrancas['data'][0] ?? null;
        if (!$primeira) throw new AsaasErro('O Asaas não gerou a primeira cobrança. Tente novamente.');
        if ($forma === 'pix') asaasExigirPix($assinatura, $primeira);
    } catch (AsaasErro | DomainException $erro) {
        if ($forma === 'pix' || isset($cobrancas)) asaasCancelarAssinatura($amb, $assinatura['id']);
        throw $erro;
    }
    asaasSql($db, 'UPDATE contratacoes SET forma=?,asaas_assinatura=?,asaas_cobranca=?,pix_copia_cola=NULL,pix_qr=NULL WHERE id=?',
        [$forma, $assinatura['id'], $primeira['id'], $order['id']]);
    $order = array_merge($order, ['forma' => $forma, 'asaas_assinatura' => $assinatura['id'], 'asaas_cobranca' => $primeira['id']]);
    return $primeira;
}

function asaasCancelarAssinatura(?string $ambiente, ?string $id): void
{
    if (!$ambiente || !$id) return;
    try {
        asaas($ambiente, 'DELETE', '/subscriptions/' . rawurlencode($id));
    } catch (AsaasErro $erro) {
        if ($erro->status !== 404) throw $erro;
    }
}

// Desfaz uma tentativa (troca de forma, edição de dados ou cancelamento) antes de cobrar de outro jeito.
// Devolve true se a cobrança anterior já estava paga: nesse caso o hotel é criado e nada é descartado.
function asaasDescartarTentativa(PDO $db, array &$order, bool $novoCliente = false): bool
{
    $amb = $order['asaas_ambiente'];
    if ($order['asaas_cobranca']) {
        $cobranca = asaas($amb, 'GET', '/payments/' . rawurlencode($order['asaas_cobranca']));
        if (asaasPago((string)$cobranca['status'])) {
            asaasConcluir($db, $order, $cobranca);
            $order['hotel_id'] = true;
            return true;
        }
    }
    asaasCancelarAssinatura($amb, $order['asaas_assinatura']);
    $cliente = $novoCliente ? ',asaas_cliente=NULL' : '';
    asaasSql($db, "UPDATE contratacoes SET forma=NULL,asaas_assinatura=NULL,asaas_cobranca=NULL,pix_copia_cola=NULL,pix_qr=NULL$cliente WHERE id=?",
        [$order['id']]);
    $order = array_merge($order, ['forma' => null, 'asaas_assinatura' => null, 'asaas_cobranca' => null]);
    if ($novoCliente) $order['asaas_cliente'] = null;
    return false;
}

final class PixPendente extends DomainException {}

function asaasIniciarPix(PDO $db, array $order, string $ambiente): void
{
    if ($order['forma'] === 'pix' && $order['asaas_ambiente'] === $ambiente
        && $order['asaas_assinatura'] && $order['asaas_cobranca']) {
        if (asaasConsultarPix($db, $order)) return;
        $id = $order['asaas_cobranca'];
    } else {
        if ($order['asaas_assinatura'] && asaasDescartarTentativa($db, $order)) return;
        asaasUsarAmbiente($db, $order, $ambiente);
        $id = asaasNovaAssinatura($db, $order, 'pix')['id'];
    }
    try {
        $pix = asaas($ambiente, 'GET', '/payments/' . rawurlencode($id) . '/pixQrCode');
        if (empty($pix['payload'])) throw new AsaasErro('Pix sem código.');
    } catch (AsaasErro $erro) {
        throw new PixPendente('O código Pix ainda não está disponível. Tente gerar novamente ou escolha cartão.', 0, $erro);
    }
    // O endereço fica reservado por 24 horas enquanto o Pix não é pago.
    asaasSql($db, 'UPDATE contratacoes SET pix_copia_cola=?,pix_qr=?,expira=GREATEST(expira,NOW()+INTERVAL 1 DAY) WHERE id=?',
        [$pix['payload'] ?? '', $pix['encodedImage'] ?? '', $order['id']]);
}

function luhnValido(string $numero): bool
{
    $soma = 0;
    foreach (array_reverse(str_split($numero)) as $i => $d) {
        $d = (int)$d * ($i % 2 ? 2 : 1);
        $soma += $d > 9 ? $d - 9 : $d;
    }
    return $soma % 10 === 0;
}

function asaasNumeroCartaoValido(string $numero, string $ambiente): bool
{
    // O cartão de aprovação da FAQ do Sandbox do Asaas não passa pelo algoritmo de Luhn.
    if ($numero === '4444444444444444') return $ambiente === 'homologacao';
    return strlen($numero) >= 13 && strlen($numero) <= 19 && luhnValido($numero);
}

function asaasPagarCartao(PDO $db, array $order, array $cartao, string $ip, string $ambiente): void
{
    $numero = soDigitos($cartao['numero']);
    $validade = soDigitos($cartao['validade']);
    $cvv = soDigitos($cartao['cvv']);
    $cpf = soDigitos($cartao['cpf']);
    $cep = soDigitos($cartao['cep']);
    $mes = (int)substr($validade, 0, 2);
    $ano = 2000 + (int)substr($validade, 2, 2);
    ensure(mb_strlen(trim($cartao['titular'])) >= 3, 'Informe o nome impresso no cartão.');
    ensure(asaasNumeroCartaoValido($numero, $ambiente), 'Número do cartão inválido.');
    ensure(strlen($validade) === 4 && $mes >= 1 && $mes <= 12 && sprintf('%04d%02d', $ano, $mes) >= date('Ym'), 'Validade do cartão inválida.');
    ensure(strlen($cvv) >= 3 && strlen($cvv) <= 4, 'Código de segurança inválido.');
    ensure(cpfValido($cpf) || cnpjValido($cpf), 'CPF ou CNPJ do titular inválido.');
    ensure(strlen($cep) === 8, 'Informe o CEP da fatura do cartão.');
    ensure(trim($cartao['numero_endereco']) !== '', 'Informe o número do endereço da fatura.');
    if ($order['asaas_assinatura'] && asaasDescartarTentativa($db, $order)) return;
    asaasUsarAmbiente($db, $order, $ambiente);
    // Os dados do cartão seguem direto para o Asaas e não são gravados nem registrados em log.
    $cobranca = asaasNovaAssinatura($db, $order, 'cartao', [
        'creditCard' => [
            'holderName' => trim($cartao['titular']),
            'number' => $numero,
            'expiryMonth' => sprintf('%02d', $mes),
            'expiryYear' => (string)$ano,
            'ccv' => $cvv,
        ],
        'creditCardHolderInfo' => [
            'name' => trim($cartao['titular']),
            'email' => $order['email'],
            'cpfCnpj' => $cpf,
            'postalCode' => $cep,
            'addressNumber' => mb_substr(trim($cartao['numero_endereco']), 0, 10),
            'phone' => $order['telefone'],
        ],
        'remoteIp' => $ip,
    ]);
    $cobranca = asaas($ambiente, 'GET', '/payments/' . rawurlencode($cobranca['id']));
    if (!asaasPago((string)$cobranca['status'])) {
        asaasDescartarTentativa($db, $order);
        throw new DomainException('O cartão não foi aprovado. Confira os dados ou use outro cartão.');
    }
    asaasConcluir($db, $order, $cobranca);
}

// Consulta o Asaas no máximo a cada 4 segundos por pedido (tela de Pix aguardando).
function asaasConsultarPix(PDO $db, array $order): bool
{
    if ($order['forma'] !== 'pix' || !$order['asaas_cobranca'] || $order['hotel_id']) return (bool)$order['hotel_id'];
    if ($order['consultado_em'] && strtotime($order['consultado_em']) > time() - 4) return false;
    asaasSql($db, 'UPDATE contratacoes SET consultado_em=NOW() WHERE id=?', [$order['id']]);
    $cobranca = asaas($order['asaas_ambiente'], 'GET', '/payments/' . rawurlencode($order['asaas_cobranca']));
    if (!asaasPago((string)$cobranca['status'])) return false;
    asaasConcluir($db, $order, $cobranca);
    return true;
}

function asaasValidarCobranca(array $order, array $payment): void
{
    foreach (['asaas_cliente'=>'customer', 'asaas_assinatura'=>'subscription', 'asaas_cobranca'=>'id'] as $campo=>$atributo) {
        if (empty($order[$campo]) || $order[$campo] !== ($payment[$atributo] ?? null)) {
            throw new DomainException('Cobrança não corresponde à contratação.');
        }
    }
    if (!asaasPago($payment['status'] ?? '') || !is_numeric($payment['value'] ?? null)
        || number_format((float)$payment['value'], 2, '.', '') !== number_format((float)$order['valor'], 2, '.', '')
        || ($payment['billingType'] ?? '') !== match ($order['forma']) {
            'pix'=>'PIX', 'cartao'=>'CREDIT_CARD', default=>null,
        }) {
        throw new DomainException('Confira o pagamento antes de liberar o hotel.');
    }
}

// O prefixo não hexadecimal é definido pelo servidor, nunca pelo formulário.
function sandboxPublico(array $order): bool
{
    return ($order['asaas_ambiente']??null)==='homologacao' && str_starts_with($order['sessao']??'', 'demo');
}

// Primeira cobrança paga: cria hotel pendente, assinatura ativa e pagamento confirmado; a fila implanta o banco.
// Exige transação aberta com o pedido bloqueado (SELECT ... FOR UPDATE).
function asaasConcluir(PDO $db, array $order, array $cobranca): void
{
    if ($order['hotel_id']) return;
    asaasValidarCobranca($order, $cobranca);
    if (sandboxPublico($order)) {
        asaasSql($db, "UPDATE contratacoes SET estado='pronta',senha_hash=NULL,pix_qr=NULL,proxima_tentativa=NULL WHERE id=?",[$order['id']]);
        return;
    }
    $provedor = asaasProvedor((string)$order['asaas_ambiente']);
    $valor = number_format((float)$cobranca['value'], 2, '.', '');
    $vencimento = $cobranca['dueDate'] ?? date('Y-m-d');
    asaasSql($db, 'INSERT INTO hoteis(nome,subdominio,responsavel,email,telefone,documento) VALUES (?,?,?,?,?,?)',
        [$order['hotel'], $order['subdominio'], $order['responsavel'], $order['email'], $order['telefone'], $order['cpf']]);
    $hotel = (int)$db->lastInsertId();
    asaasSql($db, "INSERT INTO assinaturas(hotel_id,plano_id,valor_mensal,estado,inicio,proximo_vencimento,referencia_externa)
        VALUES (?,?,?,'ativa',CURDATE(),DATE_ADD(?, INTERVAL (SELECT meses FROM planos WHERE id=?) MONTH),?)",
        [$hotel, $order['plano_id'], $order['valor'], $vencimento, $order['plano_id'], $cobranca['subscription'] ?? $order['asaas_assinatura']]);
    $assinatura = (int)$db->lastInsertId();
    asaasSql($db, "INSERT INTO pagamentos(assinatura_id,provedor,referencia,valor,competencia,estado,confirmado_em)
        VALUES (?,?,?,?,?,'confirmado',NOW())", [$assinatura, $provedor, $cobranca['id'], $valor, $vencimento]);
    $pagamento = (int)$db->lastInsertId();
    asaasSql($db, 'INSERT INTO eventos_pagamento(pagamento_id,provedor,evento_externo,processado_em) VALUES (?,?,?,NOW())',
        [$pagamento, $provedor, 'confirmacao-' . $cobranca['id']]);
    asaasSql($db, "UPDATE contratacoes SET estado='paga',hotel_id=?,pagamento_id=?,proxima_tentativa=NOW(),pix_qr=NULL WHERE id=?",
        [$hotel, $pagamento, $order['id']]);
}

// Fila: pedidos vencidos com cobrança no Asaas. Pagos viram hotel; não pagos têm a assinatura cancelada antes de sair.
function asaasLimparExpirados(PDO $db): void
{
    $ids = $db->query("SELECT id FROM contratacoes WHERE hotel_id IS NULL AND asaas_assinatura IS NOT NULL
        AND expira<=NOW() LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        $db->beginTransaction();
        try {
            $order = asaasSql($db, 'SELECT * FROM contratacoes WHERE id=? AND hotel_id IS NULL FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if ($order) {
                $amb = (string)$order['asaas_ambiente'];
                $cobranca = $order['asaas_cobranca'] ? asaas($amb, 'GET', '/payments/' . rawurlencode($order['asaas_cobranca'])) : null;
                if (!sandboxPublico($order) && $cobranca && asaasPago((string)$cobranca['status'])) {
                    asaasConcluir($db, $order, $cobranca);
                } else {
                    asaasCancelarAssinatura($amb, $order['asaas_assinatura']);
                    asaasSql($db, 'DELETE FROM contratacoes WHERE id=?', [$id]);
                }
            }
            $db->commit();
        } catch (Throwable $erro) {
            $db->rollBack();
            error_log('HotelPetMix: pedido Asaas ' . $id . ' não pôde ser encerrado (' . $erro->getCode() . ')');
        }
    }
}
