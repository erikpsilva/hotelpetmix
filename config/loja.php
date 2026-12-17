<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function centavos(mixed $valor): int {
    return (int)round((float)$valor*100);
}
function valorLoja(string $campo): int {
    $v=str_replace(',','.',field($campo));
    ensure(preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$v) && centavos($v)>0,'Informe um valor positivo com até duas casas decimais.');
    return centavos($v);
}
function tarifas(array $animal,int $days,bool $lock=false): array {
    $promo=rows('SELECT pix,cartao FROM promocoes WHERE especie_id=? AND noites=? AND ativo=1'.($lock?' FOR UPDATE':''),[$animal['id'],$days])[0]??null;
    $pix=centavos($animal['diaria'])*$days;
    $card=centavos($animal['diaria_cartao']??$animal['diaria'])*$days;
    return ['pix'=>$promo?min($pix,centavos($promo['pix'])):$pix,
        'cartao'=>$promo?min($card,centavos($promo['cartao'])):$card,
        'promocao'=>$promo && (centavos($promo['pix'])<$pix || centavos($promo['cartao'])<$card)];
}
function resumoPreco(array $p): string {
    return 'Pix '.brl($p['pix']/100).' · Cartão '.brl($p['cartao']/100);
}
function destinoBanner(string $url): bool {
    if ($url==='') return true;
    if (preg_match('~^#[a-zA-Z0-9_-]+$~D',$url)) return true;
    if (preg_match('~^/(?!/)[a-zA-Z0-9_./?&=#%-]*$~D',$url) && !str_contains($url,'..')) return true;
    return str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL) && !isset(parse_url($url)['user']);
}
function cancelarCobranca(int $id): void {
    $payment=rows('SELECT * FROM carteira WHERE reserva_id=? FOR UPDATE',[$id])[0]??null;
    if (!$payment) return;
    ensure($payment['ambiente']==='demo' || in_array($payment['estado'],['aberto','cancelado','estornado'],true),'Resolva a cobrança no Asaas e sincronize antes de cancelar.');
    rows("UPDATE carteira SET estado=IF(estado IN ('pendente','disponivel'),'estornado','cancelado') WHERE reserva_id=? AND (estado IN ('aberto','disponivel') OR (ambiente='demo' AND estado='pendente'))",[$id]);
}
