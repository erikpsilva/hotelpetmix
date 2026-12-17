<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/demo.php';

function concluirMigracoes(PDO $db, string $dir): void
{
    // A central pode ser instalada antes do preenchimento do CPF do administrador.
    if ($db->query("SHOW COLUMNS FROM hotelpetmix.admin_usuarios LIKE 'cpf'")->fetch()['Null'] === 'NO') {
        $db->exec("ALTER TABLE hotelpetmix.admin_usuarios MODIFY cpf VARCHAR(11) NULL");
    }
    $db->exec("ALTER TABLE hotelpetmix.planos ADD COLUMN IF NOT EXISTS pagamento_demo BOOLEAN NOT NULL DEFAULT TRUE");
    echo "003 - Configuração de pagamento demo verificada.\n";
    $db->exec(file_get_contents(__DIR__ . '/configuracoes.sql'));
    echo "004 - Configurações da central verificadas.\n";
    $db->exec(file_get_contents(__DIR__ . '/asaas.sql'));
    $segredoAsaas = $dir . '/asaas.json';
    echo "005 - Pagamento Asaas verificado. Ambiente inicial: homologação.\n";
    if (!is_file($segredoAsaas)) {
        echo "      Para cobrar, copie database/runtime/asaas.exemplo.json para $segredoAsaas e preencha as chaves.\n";
    }
    require_once __DIR__.'/006_reservas.php';
    migrarCheckoutTutor($db);
    $db->exec(file_get_contents(__DIR__ . '/administradores.sql'));
    echo "007 - Gestão de administradores da central verificada.\n";
    migrarLoja($db);
    $db->exec(file_get_contents(__DIR__.'/009_pacotes.sql'));
    echo "009 - Pacotes de assinatura verificados.\n";
    require_once __DIR__.'/010_tarifas.php';
    migrarTarifas($db);
    if (getenv('HPM_ADMIN_PASSWORD') === false) {
        echo "002 - Cadastro opcional da central disponível em database/admin.ps1.\n";
        return;
    }
    require_once __DIR__ . '/../config/primeiro_admin.php';
    $criado = criarPrimeiroAdmin(conexaoAdministrativa($dir),
        (string)getenv('HPM_ADMIN_NAME'), getenv('HPM_ADMIN_EMAIL') ?: 'erikprimao@gmail.com',
        (string)getenv('HPM_ADMIN_CPF'), (string)getenv('HPM_ADMIN_PASSWORD'));
    echo $criado ? "002 - Administrador geral criado.\n" : "002 - Administrador existente preservado.\n";
}

function salvarSegredo(string $path, string $value): void
{
    $file = fopen($path, 'xb');
    if (!$file || fwrite($file, $value) !== strlen($value)) {
        throw new RuntimeException('Falha ao criar ' . basename($path));
    }
    fclose($file);
}

function conferirInstalacao(PDO $db, string $dir): void
{
    foreach (['hotelpetmix' => 'schema.sql', 'hotelpetmix_modelo' => 'hotel.sql', 'hpmdemo' => 'hotel.sql'] as $base => $file) {
        $sql = file_get_contents(__DIR__ . '/' . $file);
        preg_match_all('/CREATE TABLE IF NOT EXISTS `?(\w+)/i', $sql, $tables);
        $actual = $db->query("SHOW TABLES FROM $base")->fetchAll(PDO::FETCH_COLUMN);
        if (array_diff($tables[1], $actual)) {
            throw new RuntimeException("Estrutura incompleta em $base.");
        }
        if ($base !== 'hotelpetmix') {
            preg_match_all('/CREATE TRIGGER IF NOT EXISTS (\w+)/i', $sql, $triggers);
            $found = $db->query("SHOW TRIGGERS FROM $base")->fetchAll(PDO::FETCH_COLUMN);
            if (array_diff($triggers[1], $found) || !$db->query("SHOW CREATE PROCEDURE $base.validar_tutor")->fetch()) {
                throw new RuntimeException("Rotinas incompletas em $base.");
            }
        }
    }
    foreach (['hotelpetmix' => 'app-password', 'hpmdemo' => 'demo-password'] as $user => $file) {
        $conn = new PDO("mysql:host=127.0.0.1;port=3306;dbname=$user", $user, trim(file_get_contents("$dir/$file")));
        $conn->query($user === 'hpmdemo' ? 'SELECT id FROM site' : 'SELECT id FROM planos');
    }
    conexaoAdministrativa($dir)->query('SELECT id FROM contratacoes LIMIT 1');
}

try {
    umask(0077);
    $dir = dirname(__DIR__, 3) . '/hotelpetmix-runtime/secrets';
    $db = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4',
        getenv('HPM_INSTALL_USER') ?: 'root', getenv('HPM_INSTALL_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if (!$db->query("SELECT GET_LOCK('hotelpetmix:migrate',5)")->fetchColumn()) {
        throw new RuntimeException('Outra instalação está em andamento.');
    }
    $bases = $db->query("SELECT schema_name FROM information_schema.schemata
        WHERE schema_name IN ('hotelpetmix','hotelpetmix_modelo','hpmdemo')")->fetchAll(PDO::FETCH_COLUMN);
    $users = $db->query("SELECT User FROM mysql.user WHERE Host='localhost'
        AND User IN ('hotelpetmix','hpmdemo','hpm_ativador')")->fetchAll(PDO::FETCH_COLUMN);
    $files = array_filter(['app-password','demo-password','xampp.cnf'], fn($f) => file_exists("$dir/$f"));
    if ($bases || $users || $files) {
        if (count($bases) !== 3 || count($users) !== 3 || count($files) !== 3) {
            throw new RuntimeException('Instalação parcial ou nomes em uso. Confira bancos, usuários e arquivos em secrets. Nada foi sobrescrito.');
        }
        conferirInstalacao($db, $dir);
        echo "001 - Instalação existente verificada.\n";
        concluirMigracoes($db, $dir);
        exit;
    }

    if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
        throw new RuntimeException('Não foi possível criar a pasta de credenciais.');
    }
    $app = bin2hex(random_bytes(32));
    $demo = bin2hex(random_bytes(32));
    $worker = bin2hex(random_bytes(32));
    salvarSegredo("$dir/app-password", $app);
    salvarSegredo("$dir/demo-password", $demo);
    salvarSegredo("$dir/xampp.cnf", "[client]\nhost=127.0.0.1\nport=3306\nuser=hpm_ativador\npassword=$worker\n");

    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec('CREATE DATABASE hotelpetmix_modelo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db->exec('USE hotelpetmix_modelo');
    instalarEstrutura($db);
    instalarDemo($db, $demo);

    $db->exec("CREATE USER 'hotelpetmix'@'localhost' IDENTIFIED BY '$app'");
    $db->exec("CREATE USER 'hpm_ativador'@'localhost' IDENTIFIED BY '$worker'");
    foreach (['hotelpetmix', 'hpm_ativador'] as $user) {
        $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON hotelpetmix.* TO '$user'@'localhost'");
    }
    $db->exec("GRANT CREATE USER ON *.* TO 'hpm_ativador'@'localhost'");
    // Cada sublinhado representa exatamente um caractere na regra de banco do MariaDB.
    $pattern = 'hpm' . str_repeat('_', 32);
    $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,DROP,ALTER,INDEX,REFERENCES,TRIGGER,CREATE ROUTINE,EXECUTE
        ON `$pattern`.* TO 'hpm_ativador'@'localhost' WITH GRANT OPTION");
    conferirInstalacao($db, $dir);
    echo "001 - hotelpetmix, hotelpetmix_modelo e hpmdemo instalados e verificados.\n";
    concluirMigracoes($db, $dir);
} catch (Throwable $e) {
    $message = $e instanceof PDOException
        ? 'Erro SQL ' . ($e->errorInfo[1] ?? $e->getCode()) . '. Confira a conexão, as permissões e a estrutura local.'
        : $e->getMessage();
    fwrite(STDERR, "Migração interrompida. $message\n");
    exit(1);
}
