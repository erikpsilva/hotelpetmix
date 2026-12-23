<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($recebido)) exit;
require_once ROOT.'/config/saque_sandbox.php';
header('Cache-Control: no-store');
try {
    $cfg=configSaqueSandbox();
    if (!hash_equals($cfg['token_hash'],hash('sha256',$recebido))) webhookResposta(401,'Token inválido.');
    $body=json_decode(file_get_contents('php://input'),true);
    $id=$body['transfer']['id']??'';
    if (($body['type']??'')==='TRANSFER' && is_string($id) && preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$id)
        && str_starts_with(asaasConfig('homologacao')['key']??'','$aact_hmlg_')) {
        // O payload do webhook pode omitir a referência. Conferir sempre no Sandbox.
        $t=asaas('homologacao','GET','/transfers/'.$id);
        $ref=validarPixSandbox($t,$cfg['assinatura'],time());
        if ($ref && ($t['id']??null)===$id && ($t['status']??'')==='PENDING'
            && vincularSaque(hpmRuntimeDir().'/saques-sandbox',$ref,$id)) {
            exit('{"status":"APPROVED"}');
        }
    }
} catch (Throwable $e) {
    error_log('HotelPetMix: autorização Sandbox indisponível ('.$e->getCode().')');
}
echo '{"status":"REFUSED","refuseReason":"Saque sem reserva válida no HotelPetMix."}';
