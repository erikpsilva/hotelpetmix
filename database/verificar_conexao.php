<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../config/database.php';

foreach (hpmLocal() ? ['central'] : ['central', 'modelo'] as $role) {
    try {
        $db = hpmConnect($role);
        $name = $db->query('SELECT DATABASE()')->fetchColumn();
        $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $expected = $role === 'central' ? ['hoteis','planos','assinaturas'] : ['reservas','pets','pernoites'];
        if (array_diff($expected, $tables)) throw new RuntimeException('Estrutura incompleta.');
        echo (hpmLocal() ? 'local' : 'production')." $role $name OK (".count($tables)." tabelas)\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "Falha ao verificar $role. Confira credenciais, conexão e estrutura. Código ".$e->getCode()."\n");
        exit(1);
    }
}
