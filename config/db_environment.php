<?php
declare(strict_types=1);

// A escolha é feita pelo servidor, nunca pelo Host ou por parâmetros HTTP.
function hpmLocal(): bool
{
    $env = getenv('HOTELPETMIX_ENV');
    if ($env === false) {
        return PHP_OS_FAMILY === 'Windows';
    }
    return match ($env) {
        'local' => true,
        'production' => false,
        default => throw new RuntimeException('HOTELPETMIX_ENV inválido.'),
    };
}

function hpmRuntimeDir(): string
{
    return dirname(__DIR__, hpmLocal() ? 3 : 2).'/hotelpetmix-runtime';
}

function hpmDbConfig(string $role, ?string $key = null): array
{
    $local = hpmLocal();
    $dir = hpmRuntimeDir().'/secrets';
    $config = [];
    if (!$local) {
        $file = getenv('HOTELPETMIX_DB_FILE') ?: dirname(__DIR__, 2).'/hotelpetmix-db.json';
        if (is_readable($file)) {
            $config = json_decode(file_get_contents($file), true);
            if (!is_array($config)) throw new RuntimeException('Arquivo de banco inválido.');
        }
    }
    $host = getenv('HOTELPETMIX_DB_HOST') ?: ($local ? '127.0.0.1' : 'mysql74-farm2.uni5.net');
    $port = getenv('HOTELPETMIX_DB_PORT') ?: '3306';
    if (!preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || !ctype_digit($port) || $port < 1 || $port > 65535) {
        throw new RuntimeException('Servidor de banco inválido.');
    }
    $shared = $local ? null : (getenv('HOTELPETMIX_SHARED_DB_PASSWORD') ?: ($config['senha_compartilhada'] ?? null));
    if ($role === 'central') {
        $name = 'hotelpetmix';
        $user = getenv('HOTELPETMIX_DB_USER') ?: $name;
        $password = getenv('HOTELPETMIX_DB_PASSWORD') ?: ($config['central'] ?? $shared);
        if ($local && !$password && is_readable("$dir/app-password")) {
            $password = trim(file_get_contents("$dir/app-password"));
        }
    } elseif ($role === 'modelo') {
        $name = $local ? 'hotelpetmix_modelo' : 'hotelpetmix01';
        $user = getenv('HOTELPETMIX_MODEL_USER') ?: $name;
        $password = getenv('HOTELPETMIX_MODEL_PASSWORD') ?: ($config['modelo'] ?? $shared);
    } elseif ($role === 'hotel' && preg_match('/^[a-f0-9]{32}$/D', $key ?? '')) {
        if ($local) {
            $name = 'hpm'.$key;
            $user = substr($name, 0, 32);
            $password = is_readable("$dir/$key") ? file_get_contents("$dir/$key") : null;
        } else {
            require_once __DIR__.'/hospedagem.php';
            $hotels = ($config['hoteis'] ?? []) + basesReservadas();
            $name = $hotels[$key]['banco'] ?? '';
            if (!preg_match('/^hotelpetmix[0-9]{2,}$/D', $name) || (int)substr($name, strlen('hotelpetmix')) < 2
                || count(array_keys(array_column($hotels, 'banco'), $name, true)) !== 1) {
                throw new RuntimeException('Banco do hotel ausente, reservado ou duplicado.');
            }
            $user = $name;
            $password = $hotels[$key]['senha'] ?? null;
        }
    } else {
        throw new RuntimeException('Destino de banco inválido.');
    }
    if (!is_string($password) || $password === '') throw new RuntimeException('Credencial de banco ausente.');
    return compact('host','port','name','user','password');
}

function hpmConnect(string $role, ?string $key = null): PDO
{
    $c = hpmDbConfig($role, $key);
    return new PDO(
        "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
        $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]
    );
}
