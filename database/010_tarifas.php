<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;

function migrarTarifas(PDO $db): void
{
    $count=$db->query("SELECT COUNT(*) FROM hotelpetmix.planos WHERE
        (codigo='completo' AND meses=1) OR (codigo='semestral' AND meses=6)
        OR (codigo='anual' AND meses=12)")->fetchColumn();
    if ((int)$count!==3) {
        throw new RuntimeException('Confira os códigos e ciclos dos planos. Planos preexistentes não foram sobrescritos.');
    }
    echo "010 - Ciclos de assinatura verificados.\n";
}
