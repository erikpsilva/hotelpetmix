<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function configSaqueSandbox(): array {
    $path=hpmRuntimeDir().'/secrets/saque-sandbox.json';
    $cfg=is_readable($path)?json_decode(file_get_contents($path),true):[];
    if (!preg_match('/^[a-f0-9]{64}$/D',$cfg['assinatura']??'')
        || !preg_match('/^[a-f0-9]{64}$/D',$cfg['token_hash']??'')) {
        throw new DomainException('Autorização de saque indisponível.');
    }
    return $cfg;
}

// Somente o servidor que reservou o saldo assina a solicitação. O token do webhook é independente.
function assinarSaque(string $ref,int $centavos,string $destino,int $expira,string $segredo): string {
    $dados=json_encode(['sandbox-pix-v1',$ref,$centavos,strtolower(trim($destino)),$expira],JSON_THROW_ON_ERROR);
    // 4 bytes de validade e 16 de assinatura em base64url, referência total até 99 caracteres.
    $tag=pack('N',$expira).substr(hash_hmac('sha256',$dados,$segredo,true),0,16);
    return $ref.'-'.rtrim(strtr(base64_encode($tag),'+/','-_'),'=');
}

function validarPixSandbox(array $t,string $segredo,int $agora): ?string {
    $ref=$t['externalReference']??'';
    $destino=$t['bankAccount']['pixAddressKey']??null;
    $valor=$t['value']??null;
    if (!is_string($ref) || !preg_match('/^(hpm-[1-9][0-9]{0,17}-[a-f0-9]{48})-([A-Za-z0-9_-]{27})$/D',$ref,$m)
        || !is_string($destino) || trim($destino)==='' || !is_numeric($valor) || $valor<=0
        || abs($valor*100-round($valor*100))>0.00001
        || ($t['operationType']??'')!=='PIX' || ($t['type']??'')!=='BANK_ACCOUNT'
        || !empty($t['isAutomaticTransfer']) || !empty($t['recurring'])) return null;
    $expira=unpack('N',base64_decode(strtr($m[2],'-_','+/'),true))[1];
    if ($expira<$agora || $expira>$agora+660) return null;
    $esperada=assinarSaque($m[1],(int)round($valor*100),$destino,$expira,$segredo);
    return hash_equals($esperada,$ref)?$m[1]:null;
}

function vincularSaque(string $dir,string $ref,string $id): bool {
    if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) return false;
    $file=fopen($dir.'/'.hash('sha256',$ref),'c+');
    if (!$file) return false;
    try {
        if (!flock($file,LOCK_EX)) return false;
        $anterior=stream_get_contents($file);
        if ($anterior!=='') return $anterior===$id;
        return fwrite($file,$id)===strlen($id) && fflush($file);
    } finally { fclose($file); }
}
