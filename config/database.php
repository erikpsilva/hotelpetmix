<?php

declare(strict_types=1);

function pagamentoDemoLocal(): bool
{
    if (defined('LOCAL_HOTEL') || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) return false;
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
    $password = getenv('HOTELPETMIX_DB_PASSWORD');
    $localSecret = dirname(__DIR__, 3) . '/hotelpetmix-runtime/secrets/app-password';
    if ($password === false && is_readable($localSecret)) {
        $password = trim((string) file_get_contents($localSecret));
    }

    try {
        if (!$password) {
            throw new RuntimeException('Configuração do banco ausente.');
        }

        $host = getenv('HOTELPETMIX_DB_HOST') ?: '127.0.0.1';
        $port = getenv('HOTELPETMIX_DB_PORT') ?: '3306';

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];
        $central = new PDO(
            "mysql:host={$host};port={$port};dbname=hotelpetmix;charset=utf8mb4",
            getenv('HOTELPETMIX_DB_USER') ?: 'hotelpetmix',
            $password,
            $options
        );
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
        $name = 'hpm' . $key;
        $secret = dirname($localSecret) . '/' . $key;
        if (!is_readable($secret)) {
            throw new RuntimeException('Credencial ausente.');
        }
        return new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            substr($name, 0, 32),
            file_get_contents($secret),
            $options
        );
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
