<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($site)) exit;
$available=array_filter($species,fn($e)=>$e['atende']);
$offers=array_filter($services,fn($s)=>$s['ativo']);
$cover=$photos?'?imagem='.$photos[0]['arquivo']:BASE_URL.'/images/quintal.png';
$number=$site['whatsapp'];
$contact=$number?'https://wa.me/'.$number:'#contato';
$selected=(int)($_GET['especie']??0);
$start=(string)($_GET['entrada']??$today);
$end=(string)($_GET['saida']??date('Y-m-d',strtotime('+1 day')));
$result='';
$request='';
function validDay(string $date): bool {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) && date('Y-m-d',strtotime($date))===$date;
}
if ($selected) {
    $result='Confira a espécie e escolha datas válidas de até um ano.';
    foreach ($available as $e) {
        if ($e['id']!==$selected || !validDay($start) || !validDay($end) || $start<$today || $end<=$start || strtotime($end)>strtotime("$start +1 year")) continue;
        $max=rows('SELECT COUNT(*) n FROM pernoites WHERE especie_id=? AND dia>=? AND dia<? GROUP BY dia ORDER BY n DESC LIMIT 1',[$selected,$start,$end])[0]['n']??0;
        $free=$e['vagas']-$max;
        $days=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
        $result=$free>0 ? "$free ".($free===1?'vaga disponível':'vagas disponíveis')." · $days ".($days===1?'noite':'noites').' · '.brl($days*$e['diaria']).' por pet':'Sem vagas nesse período. Tente outras datas.';
        if ($free>0 && $number) $request=$contact.'?text='.rawurlencode('Olá! Gostaria de reservar uma vaga para '.$e['nome'].' de '.date('d/m/Y',strtotime($start)).' a '.date('d/m/Y',strtotime($end)).'.');
    }
}
function brand(array $site): void { ?>
<a class="brand" href="#inicio"><?php if ($site['logo']): ?><img src="?imagem=<?=esc($site['logo'])?>" alt="<?=esc($site['titulo'])?>"><?php else: ?><i class="fa-solid fa-paw"></i> <?=esc($site['titulo'])?><?php endif ?></a>
<?php } ?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=esc($site['titulo'])?> | Hospedagem para pets</title>
<meta name="description" content="<?=esc($site['apresentacao'])?>">
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/hotel/site.css">
</head><body id="inicio" style="--ink:<?=esc($site['cor_primaria']?:'#12483e')?>;--sun:<?=esc($site['cor_secundaria']?:'#ffb755')?>">
<?php if ($demo || $preview): ?><div class="notice"><?=$demo?'Demonstração local':'Prévia privada'?> · <a href="<?=esc($adminUrl)?>#site">Editar no painel</a></div><?php endif ?>
<header class="wrap"><?php brand($site) ?>
<nav><?php if ($offers): ?><a href="#servicos">Serviços</a><?php endif ?><a href="#agenda">Disponibilidade</a><a href="#contato">Contato</a></nav>
<a class="btn" href="#agenda">Agendar <i class="fa-solid fa-arrow-right"></i></a></header>
<main>
<section class="hero wrap">
<div>
<?php if ($site['endereco']): ?><small><i class="fa-solid fa-location-dot"></i> <?=esc($site['endereco'])?></small><?php endif ?>
<h1>Férias para você.<br><em>Para o seu pet também.</em></h1>
<p><?=nl2br(esc($site['apresentacao']))?></p>
<div class="links"><a class="btn" href="#agenda">Consultar vagas <i class="fa-solid fa-calendar-days"></i></a>
<?php if ($number): ?><a href="<?=esc($contact)?>"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><?php else: ?><a href="#contato">Ver horários →</a><?php endif ?></div>
</div>
<div class="picture"><img src="<?=esc($cover)?>" alt="<?=esc($photos[0]['legenda']??'Cão brincando no jardim')?>"><span><i class="fa-solid fa-paw"></i></span>
<svg viewBox="0 0 90 65" aria-hidden="true"><path d="M12 57L3 28M34 44L32 6M54 49L76 19"/></svg>
</div>
</section>
<section class="wrap booking" id="agenda">
<h2>Quando seu pet vem?</h2>
<?php if ($available): ?>
<form action="<?=esc($publicUrl)?>#agenda">
<label>Qual é o seu pet?<select name="especie" required><option value="">Escolha a espécie</option>
<?php foreach ($available as $e): ?><option value="<?=$e['id']?>" <?=$selected===$e['id']?'selected':''?>><?=esc($e['nome'])?> · <?=brl($e['diaria'])?>/noite</option><?php endforeach ?>
</select></label>
<label>Entrada<input type="date" name="entrada" min="<?=$today?>" value="<?=esc($start)?>" required></label>
<label>Saída<input type="date" name="saida" min="<?=date('Y-m-d',strtotime('+1 day'))?>" value="<?=esc($end)?>" required></label>
<button class="btn"><i class="fa-solid fa-magnifying-glass"></i> Ver disponibilidade</button>
</form>
<?php if ($result): ?><div class="answer" role="status"><?=esc($result)?><?php if ($request): ?> <a class="btn" href="<?=esc($request)?>">Solicitar pelo WhatsApp</a><?php endif ?></div><?php endif ?>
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
<div><?php brand($site) ?><p><?=esc($site['endereco'])?></p>
<?php if ($number): ?><a class="btn" href="<?=esc($contact)?>"><i class="fa-brands fa-whatsapp"></i> Fale pelo WhatsApp</a><?php endif ?>
<p>Site criado com HotelPetMix</p></div>
<div><h3>Horários de atendimento</h3>
<?php foreach ($hours as $i=>$h): ?><div class="row"><?=$week[$i]?><b><?=$h['modo']==='horario'?substr($h['abertura'],0,5).' às '.substr($h['fechamento'],0,5):($h['modo']==='24h'?'24 horas':'Fechado')?></b></div><?php endforeach ?>
</div></div></footer>
<script>
const start=document.querySelector('[name=entrada]'),end=document.querySelector('[name=saida]');
if(start)start.onchange=()=>{
 if(!start.value)return;
 end.min=new Date(start.valueAsNumber+86400000).toISOString().slice(0,10);
 if(end.value<end.min)end.value=end.min;
};
document.querySelector('form')?.addEventListener('change',()=>document.querySelector('.answer')?.remove());
</script></body></html>
