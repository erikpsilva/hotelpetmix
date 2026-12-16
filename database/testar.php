<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/provisionar.php';
require __DIR__ . '/../config/database.php';

function verificar(bool $ok, string $msg): void
{
    if (!$ok) {
        throw new RuntimeException($msg);
    }
}
function rejeitar(PDO $pdo, string $sql, array $codes): void
{
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        if (in_array($e->errorInfo[1], $codes, true)) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Aceitou operação proibida: $sql");
}

$secrets = dirname(__DIR__, 3) . '/hotelpetmix-runtime/secrets';
$db = conexaoAdministrativa($secrets);
$created = [];
try {
    foreach ([0, 1] as $i) {
        $slug = 'teste-' . bin2hex(random_bytes(10));
        $db->exec("INSERT INTO hoteis (nome, subdominio, responsavel, email)
            VALUES ('Teste','$slug','Teste','teste@example.invalid')");
        $id = (int) $db->lastInsertId();
        $created[$id] = $slug;
        $db->exec("INSERT INTO assinaturas (hotel_id, plano_id, valor_mensal, estado)
            SELECT $id,id,mensalidade,'ativa' FROM planos WHERE codigo='completo'");
        $subscription = (int) $db->lastInsertId();
        try {
            provisionar($db, $id, $secrets);
            throw new LogicException('Ativou sem pagamento.');
        } catch (RuntimeException $error) {
            verificar(str_contains($error->getMessage(), 'pagamento confirmado'), 'Falha inesperada');
        }
        $db->exec("INSERT INTO pagamentos (assinatura_id, provedor, referencia, valor, estado, confirmado_em)
            VALUES ($subscription,'teste','$slug',29.90,'confirmado',NOW())");
        provisionar($db, $id, $secrets);
        provisionar($db, $id, $secrets);
        $_SERVER['HTTP_HOST'] = "$slug.hotelpetmix.com.br";
        $hotels[$i] = getDbConnection();
        $names[$i] = $hotels[$i]->query('SELECT DATABASE()')->fetchColumn();
        verificar(str_starts_with($names[$i], 'hpm'), 'Base incorreta');
    }
    verificar($names[0] !== $names[1], 'Bancos iguais');
    $_SESSION['usuario'] = ['hotel' => array_values($created)[0]];
    validateHotelSession();
    verificar(!isset($_SESSION['usuario']), 'Sessão compartilhada entre hotéis');
    [$a, $b] = $hotels;
    rejeitar($a, "SELECT * FROM {$names[1]}.tutores", [1142,1044]);
    rejeitar($b, "UPDATE {$names[0]}.site SET titulo='Teste'", [1142,1044]);
    rejeitar($a, 'SELECT * FROM hotelpetmix.hoteis', [1142,1044]);
    rejeitar($a, 'DELETE FROM pernoites', [1142]);
    $a->exec("UPDATE especies SET vagas=1, diaria=60, atende=1 WHERE id=1");
    $a->exec("INSERT INTO tutores(nome,cpf,email,nascimento,telefone)
        VALUES ('A','00000000191','a@example.invalid','1990-01-01','11900000000'),
        ('B','00000000272','b@example.invalid','1990-01-01','11900000000')");
    rejeitar($a, "UPDATE tutores SET cpf='00000000190' WHERE id=1", [1644]);
    rejeitar($a, "UPDATE tutores SET nascimento='2100-01-01' WHERE id=1", [1644]);
    rejeitar($a, "UPDATE tutores SET email='invalido' WHERE id=1", [3819,4025]);
    rejeitar($a, "UPDATE tutores SET telefone='123' WHERE id=1", [3819,4025]);
    verificar(!$b->query('SELECT COUNT(*) FROM tutores')->fetchColumn(), 'Dados misturados');
    $a->exec("INSERT INTO pets(tutor_id,especie_id,nome,sexo) VALUES (1,1,'A','femea'),(1,1,'B','macho'),(2,1,'C','macho')");
    $a->exec("INSERT INTO reservas(tutor_id,entrada,saida) VALUES
        (1,'2030-01-02','2030-01-05'),(1,'2030-01-01','2030-01-03'),(1,'2030-01-05','2030-01-06')");
    rejeitar($a, 'INSERT INTO reserva_pets VALUES(1,1,3,1,60,NULL)', [1452]);
    $a->exec('INSERT INTO reserva_pets VALUES(1,1,1,1,60,NULL)');
    rejeitar($a, 'UPDATE especies SET atende=0,vagas=0 WHERE id=1', [1644]);
    rejeitar($a, 'INSERT INTO reserva_pets VALUES(2,1,2,1,60,NULL)', [1644]);
    verificar($a->query('SELECT COUNT(*) FROM pernoites')->fetchColumn() === 3, 'Ocupação parcial');
    $a->exec('INSERT INTO reserva_pets VALUES(3,1,2,1,60,NULL)');
    $a->exec("UPDATE reservas SET estado='cancelada' WHERE id=1");
    $a->exec('INSERT INTO reserva_pets VALUES(2,1,2,1,60,NULL)');
    verificar($a->query('SELECT COUNT(*) FROM pernoites')->fetchColumn() === 3, 'Cancelamento');
    echo "OK: pagamento, isolamento, titularidade, lotação, saída e cancelamento.\n";
} finally {
    foreach ($created as $id => $slug) {
        $key = $db->query("SELECT chave_banco FROM hoteis WHERE id=$id AND subdominio='$slug'")->fetchColumn();
        if ($key && preg_match('/^[a-f0-9]{32}$/D', $key)) {
            $user = substr('hpm' . $key, 0, 32);
            $db->exec("DROP DATABASE IF EXISTS hpm$key");
            $db->exec("DROP USER IF EXISTS '$user'@'localhost'");
            if (is_file("$secrets/$key")) {
                unlink("$secrets/$key");
            }
        }
        $db->exec("DELETE FROM pagamentos WHERE provedor='teste' AND referencia='$slug'");
        $db->exec("DELETE FROM assinaturas WHERE hotel_id=$id");
        $db->exec("DELETE FROM hoteis WHERE id=$id AND subdominio='$slug'");
    }
}
