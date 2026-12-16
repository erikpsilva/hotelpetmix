<?php

if (PHP_VERSION_ID < 80300) {
    http_response_code(503);
    exit('O HotelPetMix requer PHP 8.3 ou superior.');
}

define('ROOT', __DIR__);

require_once ROOT . '/config/database.php';
$subdomain = hotelSubdomain();
if ($subdomain !== null || $_SERVER['HTTP_HOST'] === 'admin.hotelpetmix.com.br') {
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
$route = explode("/", $_GET['url'] ?? 'inicio');

// Filtra caracteres perigosos da rota principal
$mainRoute = preg_replace('/[^a-zA-Z0-9_-]/', '', $route[0]);

$demo = PHP_SAPI === 'cli-server' && $_SERVER['REMOTE_ADDR'] === '127.0.0.1'
    && $_SERVER['HTTP_HOST'] === '127.0.0.1:8764'
    && in_array($_SERVER['REQUEST_URI'] ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '', ['/demo','/admin/demo'], true);
$panel = $mainRoute === 'admin';
if ($demo || ($subdomain !== null && ($mainRoute === 'inicio' || ($panel && ($route[1] ?? '') === 'inicio')))) {
    require ROOT . '/config/hotel.php';
    require ROOT . ($panel ? '/admin/pages/hotel/index.php' : '/pages/hotel/index.php');
    exit;
}
if ($mainRoute === 'hotel' || ($panel && ($route[1] ?? '') === 'hotel')) {
    http_response_code(404);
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
