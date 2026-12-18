<?php

declare(strict_types=1);

require_once __DIR__.'/db_environment.php';

function pagamentoDemoLocal(): bool
{
    if (!hpmLocal() || defined('LOCAL_HOTEL') || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) return false;
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    return (PHP_SAPI === 'cli-server' && $host === '127.0.0.1:8764')
        || (PHP_SAPI === 'apache2handler' && $host === 'localhost'
            && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1','::1'], true));
}

function hotelSubdomain(): ?string
{
    if (PHP_SAPI === 'cli-server' && defined('LOCAL_HOTEL')) return LOCAL_HOTEL;
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    if (in_array($host, ['hotelpetmix.com.br', 'www.hotelpetmix.com.br', 'admin.hotelpetmix.com.br',
        'localhost', 'localhost:3000', '127.0.0.1:8764'], true) || PHP_SAPI === 'cli' && !$host) {
        return null;
    }
    if (preg_match('/^([a-z0-9-]{1,63})\.hotelpetmix\.com\.br$/D', $host, $matches)) {
        return $matches[1];
    }
    http_response_code(404);
    exit;
}

function getDbConnection(bool $centralOnly=false): PDO
{
    try {
        $central = hpmConnect('central');
        if ($centralOnly) return $central;
        $slug = hotelSubdomain();
        if ($slug === null) {
            return $central;
        }
        $lookup = $central->prepare("SELECT chave_banco FROM hoteis WHERE subdominio=? AND estado='ativo'");
        $lookup->execute([$slug]);
        $key = $lookup->fetchColumn();
        if (!$key || !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            http_response_code(404);
            exit;
        }
        return hpmConnect('hotel', $key);
    } catch (RuntimeException $exception) {
        if (PHP_SAPI === 'cli') {
            throw $exception;
        }
        error_log('HotelPetMix: falha de conexão. Código ' . $exception->getCode());
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['success' => false, 'message' => 'Banco de dados indisponível.']));
    }
}

function validateHotelSession(): void
{
    if (isset($_SESSION['usuario']) && ($_SESSION['usuario']['hotel'] ?? null) !== (hotelSubdomain() ?? '')) {
        unset($_SESSION['usuario']);
    }
}
