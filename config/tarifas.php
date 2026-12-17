<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
const TARIFAS_PADRAO = [
    'tar_pix'=>'2.50', 'tar_fixo'=>'0.49', 'tar_32'=>'3.99',
    'tar_15'=>'4.99', 'tar_2'=>'5.99', 'tar_saque'=>'1.00',
];

function tarifasHotel(): array {
    static $tarifas;
    if (isset($tarifas)) return $tarifas;
    $json=getDbConnection(true)->query("SELECT valores FROM configuracoes WHERE grupo='tarifas'")->fetchColumn();
    $valores=($json ? json_decode($json,true,16,JSON_THROW_ON_ERROR) : []) + TARIFAS_PADRAO;
    return $tarifas=array_map('centavos',array_intersect_key($valores,TARIFAS_PADRAO));
}

function prazoHotel(): int {
    global $conta;
    return $conta['modo']==='demo' ? (int)rows('SELECT prazo_cartao FROM site WHERE id=1')[0]['prazo_cartao'] : 32;
}

function tarifaRecebimento(int $valor,int $dias,array $t): int {
    return $dias===0 ? $t['tar_pix'] : $t['tar_fixo']+intdiv($valor*$t['tar_'.$dias]+5000,10000);
}

function previsaoDemo(int $dias): ?string {
    if (!$dias) return null;
    return (new DateTimeImmutable())->modify($dias===2?'+2 weekdays':"+$dias days")->format('Y-m-d');
}
