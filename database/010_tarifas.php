<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;

function migrarTarifas(PDO $db): void
{
    if (!defined('ROOT')) define('ROOT', dirname(__DIR__));
    require_once ROOT.'/config/tarifas.php';
    $stmt=$db->prepare("INSERT INTO hotelpetmix.configuracoes(grupo,valores)
        SELECT 'tarifas', ? WHERE NOT EXISTS (
            SELECT 1 FROM hotelpetmix.configuracoes WHERE grupo='tarifas'
        )");
    $stmt->execute([json_encode(TARIFAS_PADRAO, JSON_THROW_ON_ERROR)]);
    $count=$db->query("SELECT COUNT(*) FROM hotelpetmix.planos WHERE
        (codigo='completo' AND meses=1) OR (codigo='semestral' AND meses=6)
        OR (codigo='anual' AND meses=12)")->fetchColumn();
    if ((int)$count!==3) {
        throw new RuntimeException('Confira os códigos e ciclos dos planos. Planos preexistentes não foram sobrescritos.');
    }
    echo "010 - Tarifas e ciclos de assinatura verificados.\n";
}
