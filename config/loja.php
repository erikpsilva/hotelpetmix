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
    $promo=rows('SELECT pix FROM promocoes WHERE especie_id=? AND noites=? AND ativo=1'.($lock?' FOR UPDATE':''),[$animal['id'],$days])[0]??null;
    $base=centavos($animal['diaria'])*$days;
    return ['valor'=>$promo?min($base,centavos($promo['pix'])):$base,
        'promocao'=>$promo && centavos($promo['pix'])<$base];
}
function resumoPreco(array $p): string {
    return brl($p['valor']/100);
}
function destinoBanner(string $url): bool {
    if ($url==='') return true;
    if (preg_match('~^#[a-zA-Z0-9_-]+$~D',$url)) return true;
    if (preg_match('~^/(?!/)[a-zA-Z0-9_./?&=#%-]*$~D',$url) && !str_contains($url,'..')) return true;
    return str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL) && !isset(parse_url($url)['user']);
}
function extrasDisponiveis(array $services): array {
    $list=[];
    foreach ($services as $s) {
        $enabled=$s['no_carrinho']??(mb_strtolower(trim($s['nome']))!=='hospedagem');
        if (!$s['ativo'] || !$enabled || $s['preco']===null) continue;
        $list[$s['id']]=['nome'=>$s['nome'],'valor'=>centavos($s['preco'])];
    }
    return $list;
}

// Cada par pet/serviço representa uma unidade por estadia.
function cotarExtras(array $selected,array $pets,bool $lock=false): array {
    if (!$selected) return [];
    $catalog=extrasDisponiveis(rows('SELECT * FROM servicos ORDER BY id'.($lock?' FOR UPDATE':'')));
    $items=[];
    foreach ($selected as $key) {
        ensure(is_string($key) && preg_match('/^([1-9]\d*):([1-9]\d*)$/D',$key,$match)
            && in_array((int)$match[1],$pets,true) && isset($catalog[$match[2]]),
            'Confira os serviços e os pets selecionados.');
        $items[$key]=['pet'=>(int)$match[1]]+$catalog[$match[2]];
    }
    return $items;
}

function totalReserva(array $cart): int {
    return count($cart['ids'])*$cart['prices']['valor']+array_sum(array_column($cart['extras']??[],'valor'));
}
