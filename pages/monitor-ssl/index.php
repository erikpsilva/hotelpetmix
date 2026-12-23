<?php
declare(strict_types=1);

// Apenas o monitor privado pode consultar esta fila. Não recebe domínio nem pedido do cliente.
if (!defined('ROOT') || hpmLocal() || $_SERVER['HTTP_HOST']!=='hotelpetmix.com.br'
    || $_SERVER['REQUEST_METHOD']!=='POST' || ($_SERVER['HTTPS']??'')!=='on') {
    http_response_code(404);
    exit;
}
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=UTF-8');
$file=hpmRuntimeDir().'/secrets/ssl-monitor.sha256';
$key=$_SERVER['HTTP_X_HPM_MONITOR']??'';
if (!is_readable($file) || strlen($key)!==64 || !hash_equals(trim(file_get_contents($file)),hash('sha256',$key))) {
    http_response_code(403);
    exit;
}

require_once ROOT.'/config/hospedagem.php';
$db=hpmConnect('central');
$env=preferenciasPlataforma($db)['ambiente'];
$start=hpmRuntimeDir().'/inicio-automatico';
if (!is_readable($start) || (int)file_get_contents($start)<1) { http_response_code(503); exit; }
$q=$db->prepare("SELECT c.id,c.subdominio,TIMESTAMPDIFF(MINUTE,p.confirmado_em,NOW()) minutos
    FROM contratacoes c JOIN hoteis h ON h.id=c.hotel_id AND h.subdominio=c.subdominio
    JOIN pagamentos p ON p.id=c.pagamento_id AND p.valor=c.valor
    JOIN assinaturas a ON a.id=p.assinatura_id AND a.hotel_id=h.id AND a.plano_id=c.plano_id
    WHERE c.id>=? AND c.asaas_ambiente=? AND p.provedor=? AND c.estado='paga' AND h.estado='pendente'
    AND a.estado='ativa' AND p.estado='confirmado' AND h.chave_banco IS NULL
    ORDER BY c.proxima_tentativa,c.id LIMIT 3");
$q->execute([(int)file_get_contents($start),$env,$env==='homologacao'?'asaas-homologacao':'asaas']);
$jobs=$q->fetchAll();
$result=[];
foreach ($jobs as $job) {
    $slug=$job['subdominio'];
    $id=(int)$job['id'];
    if (!kingPermitido($slug,$env)) continue;
    $db->prepare("UPDATE contratacoes SET proxima_tentativa=NOW() WHERE id=? AND estado='paga'")->execute([$id]);
    if (ativarHospedagem($db,$id)) {
        $status='pronta';
    } else {
        $status='verificar';
        foreach (basesReservadas() as $slot) {
            if (($slot['pedido']??null)!==$id || $slot['slug']!==$slug || $slot['ambiente']!==$env || empty($slot['dns'])) continue;
            $tls=kingEstadoHttps($slug);
            if ($tls==='certificado' && $job['minutos']>=10) $status='ssl';
            elseif ($tls!=='ok' && $job['minutos']<10) $status='aguardar';
        }
    }
    $result[]=['hotel'=>$slug,'situacao'=>$status];
}
echo json_encode(['ambiente'=>$env,'pedidos'=>$result],JSON_THROW_ON_ERROR);
