<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($site)) exit;
$example=$example??false;
$available=array_filter($species,fn($e)=>$e['atende']);
$offers=array_filter($services,fn($s)=>$s['ativo']);
$cover=$photos?'?imagem='.$photos[0]['arquivo']:BASE_URL.'/images/quintal.png';
$number=$site['whatsapp'];
$contact=$number?'https://wa.me/'.$number:'#contato';
$selected=(int)($_GET['especie']??0);
$start=(string)($_GET['entrada']??'');
$end=(string)($_GET['saida']??'');
require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/availability.php';
$horarioHoje=array_column($hours,null,'dia_semana')[date('N')]??null;
$minEntrada=aceitaEntradaHoje($horarioHoje)?$today:date('Y-m-d',strtotime("$today +1 day"));
$minSaida=date('Y-m-d',strtotime("$minEntrada +1 day"));
$limite=$minEntrada===$today && $horarioHoje['modo']==='horario'
    ? strtotime($today.' '.$horarioHoje['fechamento']) : strtotime('tomorrow');
$atualizarEm=max(1,$limite-time()+1);
if (isset($_GET['limites'])) {
    header('Content-Type: application/json');
    echo json_encode(compact('today','minEntrada','minSaida','atualizarEm'));
    exit;
}
if (isset($_GET['mes'])) {
    $first = (string)$_GET['mes'].'-01';
    header('Content-Type: application/json');
    if (!validDay($first)) { http_response_code(400); exit; }
    $counts = $example ? [] : rows('SELECT dia, COUNT(*) total FROM pernoites WHERE especie_id=? AND dia BETWEEN ? AND LAST_DAY(?) GROUP BY dia',[$selected,$first,$first]);
    echo json_encode(array_column($counts,'total','dia'));
    exit;
}
$result='';
$request='';
$detail='';
if ($example) {
    if (isset($species[$selected]) && validDay($start) && validDay($end) && $start>=$minEntrada && $end>$start) {
        $days=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
        $result=brl($species[$selected]['diaria']*$days).' por pet';
        $detail='Simulação de '.$days.($days===1?' diária':' diárias').' · Nenhuma reserva será criada.';
    } elseif ($selected) $result='Confira as datas da simulação.';
} elseif ($selected) {
    try {
        $quote=quoteStay($selected,$start,$end);
        $free=$quote['free'];
        $days=$quote['days'];
        $result=($quote['prices']['promocao']?'Pacote promocional · ':'').resumoPreco($quote['prices']).' por pet';
        $detail=$days.($days===1?' diária':' diárias').' · '.$free.($free===1?' vaga disponível':' vagas disponíveis');
        $request=$tutorUrl.'?'.http_build_query(['especie'=>$selected,'entrada'=>$start,'saida'=>$end]);
    } catch (DomainException $e) {
        $result=$e->getMessage();
    }
}
if (isset($_GET['cotacao'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(compact('result','detail','request'));
    exit;
}
function brand(array $site): void { ?>
<a class="brand" href="#inicio"><?php if ($site['logo']): ?><img src="?imagem=<?=esc($site['logo'])?>" alt="<?=esc($site['titulo'])?>"><?php else: ?><i class="fa-solid fa-paw"></i> <?=esc($site['titulo'])?><?php endif ?></a>
<?php } ?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=esc($site['titulo'])?> | Hospedagem para pets</title>
<meta name="description" content="<?=esc($site['apresentacao'])?>">
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/hotel/site.css?v=<?=filemtime(__DIR__ . '/site.css')?>">
</head><body id="inicio" style="--ink:<?=esc($site['cor_primaria']?:'#12483e')?>;--sun:<?=esc($site['cor_secundaria']?:'#ffb755')?>">
<?php if ($demo || $preview): ?><div class="notice"><?=$demo?'Demonstração local':'Prévia privada'?> · <a href="<?=esc($adminUrl)?>#site">Editar no painel</a></div><?php endif ?>
<?php if ($example): ?><div class="notice">Hotel de exemplo · Simulação sem reservas</div><?php endif ?>
<header class="wrap"><?php brand($site) ?>
<nav><?php if ($offers): ?><a href="#servicos">Serviços</a><?php endif ?><a href="#agenda">Disponibilidade</a><a href="#contato">Contato</a></nav>
<a class="account" href="<?=esc($tutorUrl)?>"><i class="fa-regular fa-user"></i> <?=$example?'Simular estadia':'Área do tutor'?></a><a class="btn" href="#agenda">Agendar <i class="fa-solid fa-arrow-right"></i></a></header>
<main>
<section class="hero wrap">
<div>
<small data-address <?=$site['endereco']?'':'hidden'?>><i class="fa-solid fa-location-dot"></i> <span><?=esc($site['endereco'])?></span></small>
<h1>Férias para você.<br><em>Para o seu pet também.</em></h1>
<p data-about><?=nl2br(esc($site['apresentacao']))?></p>
<div class="links"><a class="btn" href="#agenda">Consultar vagas <i class="fa-solid fa-calendar-days"></i></a>
<?php if ($number): ?><a href="<?=esc($contact)?>"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><?php else: ?><a href="#contato">Ver horários →</a><?php endif ?></div>
</div>
<div class="picture"><img src="<?=esc($cover)?>" alt="<?=esc($photos[0]['legenda']??'Cão brincando no jardim')?>"><span><i class="fa-solid fa-paw"></i></span>
<svg viewBox="0 0 90 65" aria-hidden="true"><path d="M12 57L3 28M34 44L32 6M54 49L76 19"/></svg>
</div>
</section>
<?php if (!$example) require __DIR__.'/vitrine.php'; ?>
<section class="wrap booking" id="agenda">
<h2>Quando seu pet vem?</h2>
<?php if ($available): ?>
<form action="<?=esc($publicUrl)?>#agenda">
<label>Qual é o seu pet?<select name="especie" required><option value="">Escolha a espécie</option>
<?php foreach ($available as $e): ?><option data-vagas="<?=$e['vagas']?>" value="<?=$e['id']?>" <?=$selected===$e['id']?'selected':''?>><?=esc($e['nome'])?> · <?=brl($e['diaria'])?> por diária</option><?php endforeach ?>
</select></label>
<label>Entrada<input type="date" name="entrada" min="<?=$minEntrada?>" value="<?=esc($start >= $minEntrada ? $start : '')?>" required></label>
<label>Saída<input type="date" name="saida" min="<?=$minSaida?>" value="<?=esc($start >= $minEntrada ? $end : '')?>" required></label>
<button class="btn"><i class="fa-solid fa-magnifying-glass"></i> Ver disponibilidade</button>
</form>
<div id="calendar" hidden data-today="<?=$today?>" data-refresh="<?=$atualizarEm?>" data-closed="<?=esc(implode(',',array_column(array_filter($hours,fn($h)=>$h['modo']==='fechado'),'dia_semana')))?>">
<div class="row"><button type="button" aria-label="Mês anterior">‹</button><b></b><button type="button" aria-label="Próximo mês">›</button></div>
<div class="range-guide"><p aria-live="polite"></p><button type="button" class="clear-range" hidden>Limpar datas</button></div>
<div class="days"></div>
<p id="closed-today" role="status" <?=$minEntrada===$today?'hidden':''?>>Hoje não há mais entradas. Escolha uma data disponível a partir de amanhã.</p>
<small>Vagas por noite · Dias fechados permitem pernoite, sem entrada nem saída.</small>
</div>
<?php if ($result): ?><div class="answer" role="status"><div><?=esc($result)?><?php if ($detail): ?><div class="calculation"><?=esc($detail)?></div><?php endif ?></div><?php if ($request): ?> <a class="btn" href="<?=esc($request)?>">Ir para o checkout →</a><?php endif ?></div><?php endif ?>
<?php else: ?><p>Agenda ainda não aberta.</p><?php endif ?>
</section>
<?php if ($offers): ?>
<section class="wrap block" id="servicos"><small>Serviços</small><h2>Para cada rotina, um cuidado</h2>
<div class="cards">
<?php foreach (array_values($offers) as $i=>$s): ?><article>
<i class="fa-solid fa-<?= ['house','sun','heart'][$i%3] ?>"></i>
<h3><?=esc($s['nome'])?></h3><p><?=esc($s['descricao'])?></p>
<b><?=$s['preco']===null?'Sob consulta':brl($s['preco'])?></b>
</article><?php endforeach ?>
</div></section>
<?php endif ?>
<?php if (count($photos)>1): ?><section class="wrap block"><h2>Conheça o espaço</h2><div class="cards">
<?php foreach (array_slice($photos,1) as $photo): ?><figure><img loading="lazy" src="?imagem=<?=esc($photo['arquivo'])?>" alt="<?=esc($photo['legenda'])?>"><figcaption><?=esc($photo['legenda'])?></figcaption></figure><?php endforeach ?>
</div></section><?php endif ?>
</main>
<footer id="contato"><div class="wrap">
<div><?php brand($site) ?><p data-location><?=esc($site['endereco'])?></p>
<?php if ($number): ?><a class="btn" href="<?=esc($contact)?>"><i class="fa-brands fa-whatsapp"></i> Fale pelo WhatsApp</a><?php endif ?>
<p>Site criado com HotelPetMix</p></div>
<div><h3>Horários de atendimento</h3>
<?php foreach ($hours as $i=>$h): ?><div class="row"><?=$week[$i]?><b><?=$h['modo']==='horario'?substr($h['abertura'],0,5).' às '.substr($h['fechamento'],0,5):($h['modo']==='24h'?'24 horas':'Fechado')?></b></div><?php endforeach ?>
</div></div></footer>
<script src="<?=BASE_URL?>/pages/hotel/calendar.js?v=<?=filemtime(__DIR__.'/calendar.js')?>"></script></body></html>
