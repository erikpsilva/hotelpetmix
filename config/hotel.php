<?php
declare(strict_types=1);

if (!defined('ROOT')) exit;
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if ($panel && !$demo) {
    require ROOT . '/admin/includes/auth_check.php';
}
$db = $demo ? new PDO('mysql:host=127.0.0.1;port=3306;dbname=hpmdemo;charset=utf8mb4', 'hpmdemo',
    file_get_contents(hpmRuntimeDir().'/secrets/demo-password'),
    [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]) : getDbConnection();

function rows(string $sql, array $args=[]): array {
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($args);
    return $stmt->columnCount() ? $stmt->fetchAll() : [];
}
function esc(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function brl($value): string {
    return 'R$ '.number_format((float)$value,2,',','.');
}
$site=rows('SELECT id,titulo,apresentacao,logo,cor_primaria,cor_secundaria,whatsapp,endereco,fuso,publicado FROM site WHERE id=1')[0];
date_default_timezone_set($site['fuso']);
$today=date('Y-m-d');
$publicUrl=BASE_URL.($demo?'/demo':'/');
$tutorUrl=rtrim($publicUrl,'/').'/tutor';
$hotelKey=$db->query('SELECT DATABASE()')->fetchColumn();
require_once ROOT.'/config/loja.php';
$adminUrl=BASE_URL.($demo?'/admin/demo':'/admin/inicio');
$week=['Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'];
$preview=false;
if (!$panel && !$site['publicado']) {
    session_start();
    validateHotelSession();
    if (!$demo && empty($_SESSION['usuario'])) {
        http_response_code(200);
        header('X-Robots-Tag: noindex');
        echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Em preparação</title><link rel="stylesheet" href="'.esc(BASE_URL).'/pages/contratar/style.css"><div class="login"><h1>'.esc($site['titulo']).'</h1><p>Estamos preparando nossa página de hospedagens. Volte em breve.</p><a href="'.esc(ADMIN_BASE_URL).'">Acesso do estabelecimento →</a></div></html>';
        exit;
    }
    $preview=true;
}
$mediaDir=hpmRuntimeDir().'/media/'.$db->query('SELECT DATABASE()')->fetchColumn();
if (!$panel) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $account = &$_SESSION['tutores'][$hotelKey];
    $account ??= ['csrf'=>bin2hex(random_bytes(32))];
    $tutorId = $account['id'] ?? null;
}
if (isset($_GET['imagem'])) {
    $file=(string)$_GET['imagem'];
    $linked=rows('SELECT id FROM fotos WHERE arquivo=? UNION SELECT id FROM site WHERE logo=? UNION SELECT id FROM banners WHERE arquivo=?',[$file,$file,$file]);
    if (!$panel && $tutorId && !$linked) $linked=rows('SELECT id FROM pets WHERE foto=? AND tutor_id=?',[$file,$tutorId]);
    if ($panel && !$linked && ($demo || ($_SESSION['usuario']['nivel_acesso']??'')==='admin')) {
        $draft=json_decode(rows('SELECT rascunho FROM site WHERE id=1')[0]['rascunho']??'{}',true);
        if (($draft['logo']??null)===$file) $linked=true;
    }
    if ($panel && !$linked) $linked=rows('SELECT id FROM pets WHERE foto=?',[$file]);
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D',$file,$match) || !is_file("$mediaDir/$file")
        || !$linked) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/'.($match[1]==='jpg'?'jpeg':$match[1]));
    readfile("$mediaDir/$file");
    exit;
}
if (!$panel && isset($_GET['pagar'])) {
    http_response_code(410);
    exit("Este link foi encerrado. Entre em contato com o hotel.");
}
$species=rows('SELECT * FROM especies ORDER BY id');
$hours=rows('SELECT * FROM horarios ORDER BY dia_semana');
$services=rows('SELECT * FROM servicos ORDER BY id');
$photos=rows('SELECT * FROM fotos ORDER BY ordem,id');
