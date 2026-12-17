<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;

function migrarCheckoutTutor(PDO $db): void
{
    $bases=['hpmdemo','hotelpetmix_modelo'];
    foreach ($db->query('SELECT chave_banco FROM hotelpetmix.hoteis WHERE chave_banco IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $key) {
        if (!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new RuntimeException('Identificador de hotel inválido.');
        $bases[]='hpm'.$key;
    }
    $exists=$db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema=? AND table_name='reservas'");
    foreach ($bases as $base) {
        $exists->execute([$base]);
        if (!$exists->fetchColumn()) continue;
        $db->exec("ALTER TABLE `$base`.reservas ADD COLUMN IF NOT EXISTS pagamento_demo_centavos BIGINT UNSIGNED NULL");
    }
    echo "006 - Checkout de hospedagens verificado.\n";
}
