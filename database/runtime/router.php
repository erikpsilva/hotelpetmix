<?php
declare(strict_types=1);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($_SERVER['HTTP_HOST'] !== '127.0.0.1:8764' || str_contains($path, '..') || str_contains($path, '\\')) {
    http_response_code(400);
    exit;
}
if (preg_match('~^/(?:admin/)?(?:assets|images|styles|pages|scripts|includes)/[a-zA-Z0-9_./-]+\.(?:png|jpg|jpeg|webp|svg|css|js|woff2?|ttf|ico)$~D', $path)
    || preg_match('~^/admin/services/[a-z_]+\.php$~D', $path)) {
    return false;
}
if (str_contains($path, '.') && $path !== '/index.php' || preg_match('~^/(config|database|node_modules)(/|$)~', $path)) {
    http_response_code(404);
    exit;
}
$_GET['url'] = in_array($path, ['/', '/index.php'], true) ? 'inicio' : trim($path, '/');
require __DIR__ . '/../htdocs/hotelpetmix/index.php';
