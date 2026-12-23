<?php

if (PHP_VERSION_ID < 80300) {
    http_response_code(503);
    exit('O HotelPetMix requer PHP 8.3 ou superior.');
}

define('ROOT', __DIR__);

require_once ROOT . '/config/database.php';
if (!hpmLocal()) ini_set('display_errors', '0');
$subdomain = hotelSubdomain();
if (defined('LOCAL_HOTEL')) {
    define('BASE_URL', 'http://127.0.0.1:8764/h/'.LOCAL_HOTEL);
} elseif ($subdomain !== null || $_SERVER['HTTP_HOST'] === 'admin.hotelpetmix.com.br') {
    define('BASE_URL', 'https://' . $_SERVER['HTTP_HOST']);
} elseif (PHP_SAPI === 'cli-server') {
    define('BASE_URL', 'http://127.0.0.1:8764');
} elseif (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
    define('BASE_URL', 'http://localhost/hotelpetmix');
} else {
    define('BASE_URL', 'https://hotelpetmix.com.br');
}

define('ADMIN_BASE_URL', BASE_URL . '/admin');

// Captura a rota da URL (parâmetro 'url') e divide por "/"
$route = explode('/', trim((string)($_GET['url'] ?? ''), '/') ?: 'inicio');

// Filtra caracteres perigosos da rota principal
$mainRoute = preg_replace('/[^a-zA-Z0-9_-]/', '', $route[0]);

$demo = hpmLocal() && PHP_SAPI === 'cli-server' && $_SERVER['REMOTE_ADDR'] === '127.0.0.1'
    && $_SERVER['HTTP_HOST'] === '127.0.0.1:8764'
    && in_array($_SERVER['REQUEST_URI'] ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '', ['/demo','/demo/tutor','/admin/demo'], true);
$tutorPage = ($demo && ($route[1] ?? '') === 'tutor') || ($subdomain !== null && $mainRoute === 'tutor');
$panel = $mainRoute === 'admin';
if ($subdomain!==null && $panel && in_array($route[1]??'', ['', 'login'],true)) {
    require ROOT.'/admin/pages/login/hotel.php';
    exit;
}
if ($demo || $tutorPage || ($subdomain !== null && ($mainRoute === 'inicio' || ($panel && ($route[1] ?? '') === 'inicio')))) {
    require ROOT . '/config/hotel.php';
    if ($tutorPage) { require ROOT . '/pages/tutor/index.php'; exit; }
    require ROOT . ($panel ? '/admin/pages/hotel/index.php' : '/pages/hotel/index.php');
    exit;
}
if (in_array($mainRoute,['hotel','tutor'],true) || ($panel && ($route[1] ?? '') === 'hotel')) {
    http_response_code(404);
    exit;
}

if ($subdomain === null && (
    ($panel && in_array($route[1] ?? '', ['', 'login', 'inicio', 'central'], true))
    || ($_SERVER['HTTP_HOST'] === 'admin.hotelpetmix.com.br' && $mainRoute === 'inicio')
)) {
    require ROOT . '/admin/pages/central/index.php';
    exit;
}

// Verifica se é uma rota do admin
if ($mainRoute === 'admin') {
    $subRoute = isset($route[1]) && $route[1] !== '' ? preg_replace('/[^a-zA-Z0-9_-]/', '', $route[1]) : 'login';
    $basePathAdmin = ROOT . '/admin/pages/';

    if (file_exists("{$basePathAdmin}{$subRoute}/index.php")) {
        include "{$basePathAdmin}{$subRoute}/index.php";
    } else {
        include "{$basePathAdmin}login/index.php";
    }
} else {
    $basePathPages = ROOT . '/pages/';

    if (file_exists("{$basePathPages}{$mainRoute}/index.php")) {
        include "{$basePathPages}{$mainRoute}/index.php";
    } else {
        include "{$basePathPages}inicio/index.php";
    }
}
?>
