<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function pacotesPublicos(PDO $db): array {
    $plans=[];
    foreach ($db->query("SELECT id,codigo,nome,mensalidade,meses,pagamento_demo,ativo FROM planos
        WHERE (codigo='completo' AND meses=1) OR (codigo='semestral' AND meses=6) OR (codigo='anual' AND meses=12) ORDER BY meses") as $p) {
        $n=(int)$p['meses'];
        $p['periodo']=match($n){1=>'Mensal',6=>'Semestral',12=>'Anual'};
        $p['ciclo']=$n===1?'por mês':"a cada $n meses";
        $p['total']='R$ '.number_format((float)$p['mensalidade'],2,',','.');
        $p['media']='R$ '.number_format($p['mensalidade']/$n,2,',','.');
        $plans[$p['codigo']]=$p;
    }
    return $plans;
}
