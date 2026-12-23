<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__.'/008_loja.php';
require_once __DIR__.'/../config/db_environment.php';
function instalarEstrutura(PDO $db): void
{
    [$tables, $triggers] = explode('DELIMITER $$', file_get_contents(__DIR__ . '/hotel.sql'));
    foreach (array_merge(explode(';', $tables), explode('$$', explode('DELIMITER ;', $triggers)[0])) as $statement) {
        if (trim($statement) !== '') {
            $db->exec($statement);
        }
    }
    instalarLoja($db);
}

function provisionar(PDO $db, int $hotelId, string $secrets): void
{
    $lock = 'hotelpetmix:' . $hotelId;
    if (!$db->query("SELECT GET_LOCK('$lock', 5)")->fetchColumn()) {
        throw new RuntimeException('Ativação em andamento.');
    }
    try {
        $query = $db->prepare("SELECT h.nome, h.chave_banco, h.estado
            FROM hoteis h JOIN assinaturas a ON a.hotel_id=h.id
            JOIN pagamentos p ON p.assinatura_id=a.id
            WHERE h.id=? AND h.estado IN ('pendente','ativo')
            AND a.estado='ativa' AND p.estado='confirmado' AND p.valor=a.valor_mensal
            LIMIT 1");
        $query->execute([$hotelId]);
        $hotel = $query->fetch(PDO::FETCH_ASSOC);
        if (!$hotel) {
            throw new RuntimeException('Hotel sem assinatura ativa e pagamento confirmado.');
        }
        $ownerQuery=$db->prepare("SELECT c.id,c.responsavel,c.email,c.cpf,c.senha_hash
            FROM contratacoes c JOIN pagamentos p ON p.id=c.pagamento_id
            JOIN assinaturas a ON a.id=p.assinatura_id
            WHERE c.hotel_id=? AND a.hotel_id=c.hotel_id AND a.estado='ativa' AND p.estado='confirmado'
            AND p.valor=c.valor AND (p.provedor='simulado'
                OR (CAST(p.referencia AS BINARY)=CAST(c.asaas_cobranca AS BINARY) AND CAST(a.referencia_externa AS BINARY)=CAST(c.asaas_assinatura AS BINARY)
                    AND ((p.provedor='asaas' AND c.asaas_ambiente='producao')
                      OR (p.provedor='asaas-homologacao' AND c.asaas_ambiente='homologacao'))))
            AND c.estado IN ('paga','falha')");
        $ownerQuery->execute([$hotelId]);
        $owner=$ownerQuery->fetch(PDO::FETCH_ASSOC);
        if ($owner && !hpmLocal() && $db->query("SELECT 1 FROM contratacoes WHERE hotel_id=$hotelId AND asaas_ambiente='homologacao'")->fetchColumn()) {
            throw new RuntimeException('Pedido de sandbox não ativa hotel em produção.');
        }
        if (!$owner && $db->query("SELECT id FROM contratacoes WHERE hotel_id=$hotelId AND estado<>'pronta'")->fetchColumn()) {
            throw new RuntimeException('Pagamento da contratação indisponível.');
        }
        if (!$owner && $hotel['estado'] === 'ativo') {
            return;
        }
        $key = $hotel['chave_banco'] ?? bin2hex(random_bytes(16));
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new RuntimeException('Identificador inválido.');
        }
        $db->prepare('UPDATE hoteis SET chave_banco=? WHERE id=?')->execute([$key, $hotelId]);
        $name = 'hpm' . $key;
        $user = substr($name, 0, 32);
        $path = "$secrets/$key";
        if (!is_file($path) && file_put_contents($path, bin2hex(random_bytes(32)), LOCK_EX) === false) {
            throw new RuntimeException('Não foi possível criar a credencial.');
        }
        $password = file_get_contents($path);
        if (!$password || !ctype_xdigit($password) || strlen($password)!==64) {
            throw new RuntimeException('Credencial inválida.');
        }
        $db->exec("CREATE DATABASE IF NOT EXISTS $name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->exec("USE $name");
        instalarEstrutura($db);
        $db->prepare('INSERT IGNORE INTO site (titulo) VALUES (?)')->execute([$hotel['nome']]);
        $db->exec("CREATE USER IF NOT EXISTS '$user'@'localhost' IDENTIFIED BY '$password'");
        $db->exec("GRANT SELECT ON $name.* TO '$user'@'localhost'");
        foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if ($table !== 'pernoites') {
                $db->exec("GRANT INSERT,UPDATE,DELETE ON $name.`$table` TO '$user'@'localhost'");
            }
        }
        if ($owner) {
            $tenant = new PDO("mysql:host=127.0.0.1;port=3306;dbname=$name;charset=utf8mb4", $user, $password,
                [PDO::ATTR_EMULATE_PREPARES=>false]);
            $existing=$tenant->prepare('SELECT cpf,nivel_acesso FROM admin_usuarios WHERE email=?');
            $existing->execute([$owner['email']]);
            $admin=$existing->fetch(PDO::FETCH_ASSOC);
            if (!$admin) {
                $tenant->prepare("INSERT INTO admin_usuarios(nome_completo,email,cpf,senha,nivel_acesso) VALUES(?,?,?,?,'admin')")
                    ->execute([$owner['responsavel'],$owner['email'],$owner['cpf'],$owner['senha_hash']]);
            } elseif ($admin['cpf']!==$owner['cpf'] || $admin['nivel_acesso']!=='admin') {
                throw new RuntimeException('Conflito no primeiro administrador.');
            }
        }
        $db->beginTransaction();
        if ($owner) {
            $complete=$db->prepare("UPDATE hotelpetmix.contratacoes c
                JOIN hotelpetmix.pagamentos p ON p.id=c.pagamento_id
                JOIN hotelpetmix.assinaturas a ON a.id=p.assinatura_id
                SET c.estado='pronta',c.senha_hash=NULL,c.proxima_tentativa=NULL
                WHERE c.id=? AND c.hotel_id=a.hotel_id AND p.estado='confirmado' AND a.estado='ativa'
                AND p.valor=c.valor AND c.estado IN ('paga','falha')");
            $complete->execute([$owner['id']]);
            if (!$complete->rowCount()) throw new RuntimeException('Contrato alterado.');
        }
        $activate = $db->prepare("UPDATE hotelpetmix.hoteis h SET estado='ativo', ativado_em=NOW()
            WHERE h.id=? AND h.estado='pendente' AND EXISTS (
                SELECT 1 FROM hotelpetmix.assinaturas a JOIN hotelpetmix.pagamentos p ON p.assinatura_id=a.id
                WHERE a.hotel_id=h.id AND a.estado='ativa' AND p.estado='confirmado' AND p.valor=a.valor_mensal)");
        $activate->execute([$hotelId]);
        if (!$activate->rowCount() && $hotel['estado'] !== 'ativo') {
            throw new RuntimeException('A situação do contrato mudou durante a ativação.');
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        $db->exec('USE hotelpetmix');
        $db->query("SELECT RELEASE_LOCK('$lock')")->fetchColumn();
    }
}

function conexaoAdministrativa(string $secrets): PDO
{
    $config = parse_ini_file("$secrets/xampp.cnf", false, INI_SCANNER_RAW);
    return new PDO('mysql:host=127.0.0.1;port=3306;dbname=hotelpetmix;charset=utf8mb4',
        $config['user'], $config['password'], [PDO::ATTR_EMULATE_PREPARES => false]);
}

if (realpath($argv[0]) === __FILE__) {
    $id = filter_var($argv[1] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        exit("Informe o ID do hotel.\n");
    }
    $secrets = dirname(__DIR__, 3) . '/hotelpetmix-runtime/secrets';
    provisionar(conexaoAdministrativa($secrets), $id, $secrets);
    echo "Hotel ativo.\n";
}
