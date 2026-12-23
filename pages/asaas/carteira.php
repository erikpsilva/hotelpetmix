<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($recebido)) exit;
require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/loja.php';
require_once ROOT.'/config/carteira.php';

function rows(string $sql, array $args=[]): array {
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($args);
    return $stmt->columnCount() ? $stmt->fetchAll() : [];
}

// Cada webhook pertence a uma base e a um ambiente. Um evento atrasado
// continua atualizando o extrato original mesmo após uma troca no painel.
$slug=$route[2]??'';
if (strlen($recebido)<16 || !preg_match('/^[a-z0-9-]{1,63}$/D',$slug)) webhookResposta(401,'Token inválido.');
try {
    $key=asaasSql(getDbConnection(true),"SELECT chave_banco FROM hoteis WHERE subdominio=? AND estado IN ('ativo','suspenso')",[$slug])->fetchColumn();
    if (!$key) webhookResposta(401,'Token inválido.');
    $hotelKey=hpmDbConfig('hotel',$key)['name'];
    $file=hpmRuntimeDir()."/secrets/recebimentos/$hotelKey.json";
    $cfg=is_readable($file)?json_decode(file_get_contents($file),true):[];
    $matches=[];
    foreach (array_keys(ASAAS_AMBIENTES) as $mode) {
        $candidate=credenciaisCarteira($cfg?:[],$mode);
        if (hash_equals($candidate['webhook_token']??'', $recebido)) $matches[]=$candidate;
    }
    if (count($matches)!==1) webhookResposta(401,'Token inválido.');
    $conta=$matches[0];
    $payload=json_decode(file_get_contents('php://input'),true);
    $event=$payload['event']??'';
    if (!is_string($event) || !$event) webhookResposta(400,'Evento inválido.');
    $transfer=str_starts_with($event,'TRANSFER_');
    if (!$transfer && !str_starts_with($event,'PAYMENT_')) webhookResposta(200,'Evento ignorado.');
    $external=$payload[$transfer?'transfer':'payment']['id']??'';
    if (!is_string($external) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$external)) webhookResposta(400,'Referência inválida.');
    $db=hpmConnect('hotel',$key);
    $db->beginTransaction();
    $mov=rows('SELECT * FROM carteira WHERE ambiente=? AND externo=? FOR UPDATE',[$conta['modo'],$external])[0]??null;
    // A API é a fonte do estado. Repetições atualizam a mesma linha, sem emitir pagamentos.
    if ($mov && ($mov['tipo']==='saque')===$transfer) sincronizarMovimento($mov);
    $db->commit();
    webhookResposta(200,'Processado.');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('HotelPetMix: falha no webhook da carteira ('.$e->getCode().')');
    webhookResposta(500,'Não foi possível conciliar o evento.');
}
