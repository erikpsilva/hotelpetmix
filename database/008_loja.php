<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
function instalarLoja(PDO $db): void {
    foreach(explode(';',file_get_contents(__DIR__.'/008_loja.sql')) as $sql) {
        if(trim($sql)!=='') $db->exec($sql);
    }
}
function migrarLoja(PDO $db): void {
    $bases=['hotelpetmix_modelo','hpmdemo'];
    foreach($db->query('SELECT chave_banco FROM hotelpetmix.hoteis WHERE chave_banco IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $key) {
        if(!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new RuntimeException('Identificador inválido.');
        $bases[]='hpm'.$key;
    }
    try {
        foreach($bases as $base) {
            $check=$db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema=? AND table_name='reservas'");
            $check->execute([$base]);
            if(!$check->fetchColumn()) continue;
            $db->exec("USE $base");
            instalarLoja($db);
            if($base==='hotelpetmix_modelo') continue;
            $user=substr($base,0,32);
            foreach(['promocoes','banners','carteira'] as $table) {
                $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON $base.$table TO '$user'@'localhost'");
            }
        }
    } finally { $db->exec('USE hotelpetmix'); }
    echo "008 - Preços, promoções, banners e carteira instalados.\n";
}
