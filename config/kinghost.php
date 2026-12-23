<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

// Esta integração nunca aceita o domínio da revenda pela requisição do usuário.
function kingApi(string $tipo,?array $args=null): SimpleXMLElement {
    if (!in_array($tipo,['mysql','subdominio'],true)) throw new LogicException();
    [$user,$pass]=json_decode(file_get_contents(hpmRuntimeDir().'/secrets/revenda.json'),true,8,JSON_THROW_ON_ERROR);
    $domain=1009122;
    $url='https://api.uni5.net/'.$tipo.($args===null?'/'.$domain:($tipo==='mysql'?'.xml':'/'));
    $c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPAUTH=>CURLAUTH_DIGEST,
        CURLOPT_USERPWD=>$user.':'.$pass,CURLOPT_TIMEOUT=>18,CURLOPT_CONNECTTIMEOUT=>4]);
    if ($args!==null) curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query(['idDominio'=>$domain]+$args));
    $raw=curl_exec($c);
    $xml=$raw ? simplexml_load_string($raw,SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING) : false;
    if (curl_getinfo($c,CURLINFO_RESPONSE_CODE)!==200 || $xml===false || (string)$xml->status!=='ok') {
        throw new RuntimeException('Erro na KingHost: '.$tipo);
    }
    return $xml;
}
function kingGravar(string $file,array $data): void {
    $tmp=$file.'.'.bin2hex(random_bytes(8));
    $json=json_encode($data,JSON_THROW_ON_ERROR);
    if(file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,$file)) throw new RuntimeException('Configuração indisponível');
}
function kingPermitido(string $slug,string $ambiente): bool {
    return preg_match('/^[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/D',$slug)
        && !in_array($slug,['www','admin','api','mail','ftp','webmail','smtp','pop','imap','app','login','ns1','ns2','autodiscover','autoconfig'],true)
        && str_starts_with($slug,'teste-')===($ambiente==='homologacao');
}
function kingDisponivel(string $slug,string $ambiente): bool {
    if (!kingPermitido($slug,$ambiente)) return false;
    if (!is_readable(hpmRuntimeDir().'/hotel.sql') || !is_readable(hpmRuntimeDir().'/008_loja.sql')) return false;
    foreach (basesReservadas() as $slot) if ($slot['slug']===$slug) return $slot['ambiente']===$ambiente && empty($slot['pedido']);
    foreach (kingApi('subdominio')->body as $sub) if(strtolower((string)$sub)===$slug) return false;
    return true;
}
function kingReservar(array $o): void {
    $root=hpmRuntimeDir();
    $slug=$o['subdominio'];
    $env=$o['asaas_ambiente'];
    if(!kingPermitido($slug,$env)) return;
    $file=$root.'/hospedagem.json';
    $lock=fopen($root.'/king.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) return;
    try {
        $slots=basesReservadas();
        foreach($slots as $slot) if($slot['slug']===$slug) return;
        $id=(int)$o['id'];
        $job=$root.'/pedido-'.$id.'.json';
        if(is_file($job)) {
            $state=json_decode(file_get_contents($job),true,16,JSON_THROW_ON_ERROR);
        } else {
            if(!kingDisponivel($slug,$env)) return;
            $state=['key'=>bin2hex(random_bytes(16)),'senha'=>'Ax9'.bin2hex(random_bytes(6)),'slug'=>$slug,'ambiente'=>$env,'pedido'=>$id];
            kingGravar($job,$state);
        }
        if(empty($state['banco'])) {
            // Não repetir uma criação de resultado incerto após timeout.
            if(isset($state['criando'])) return;
            $state['criando']=true;
            kingGravar($job,$state);
            $reply=kingApi('mysql',['senha'=>$state['senha']]);
            if(!preg_match('/\bhotelpetmix[0-9]{2,}\b/',(string)$reply->body,$m)) return;
            $state['banco']=$m[0];
            kingGravar($job,$state);
        }
        if(empty($state['dns'])) {
            if(!isset($state['solicitado'])){
                $state['solicitado']=true;
                kingGravar($job,$state);
                kingApi('subdominio',['subdominio'=>$slug,'diretorio'=>'.']);
            } else {
                $found=false;
                foreach(kingApi('subdominio')->body as $sub) if((string)$sub===$slug) $found=true;
                if(!$found) return;
            }
            $state['dns']=true;
            kingGravar($job,$state);
        }
        $slots[$state['key']]=$state;
        kingGravar($file,$slots);
    } finally {fclose($lock);}
}
// O certificado curinga da hospedagem cobre novos hosts após a propagação do DNS.
function kingHttps(string $slug): bool {
    return kingEstadoHttps($slug)==='ok';
}
function kingEstadoHttps(string $slug): string {
    if(!preg_match('/^[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/D',$slug)) return 'invalido';
    $c=curl_init('https://'.$slug.'.hotelpetmix.com.br/images/logo.png');
    curl_setopt_array($c,[CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_CONNECTTIMEOUT=>3]);
    $data=curl_exec($c);
    if (curl_errno($c)===60) return 'certificado';
    if (!$data) return 'conexao';
    return $data && curl_getinfo($c,CURLINFO_RESPONSE_CODE)===200 && hash('sha256',$data)===hash_file('sha256',ROOT.'/images/logo.png') ? 'ok' : 'conteudo';
}
