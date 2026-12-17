<?php
if (!defined('ROOT') || !isset($site)) exit;
$banners=rows('SELECT * FROM banners WHERE ativo=1 AND (inicio IS NULL OR inicio<=?) AND (fim IS NULL OR fim>=?) ORDER BY ordem,id',[$today,$today]);
$pacotes=rows('SELECT p.*, e.nome, e.diaria, e.diaria_cartao FROM promocoes p JOIN especies e ON e.id=p.especie_id WHERE p.ativo=1 AND e.atende=1 ORDER BY p.noites,e.nome');
if ($banners): ?>
<div class="wrap showcase" aria-label="Destaques do hotel">
<?php foreach ($banners as $i=>$b):
$url=destinoBanner($b['destino'])?$b['destino']:'';
if(str_starts_with($url,'/')) $url=rtrim($publicUrl,'/').$url;
?>
<article class="sale-slide" <?=$i?'hidden':''?>>
<div><h2><?=esc($b['titulo'])?></h2><p><?=esc($b['descricao'])?></p>
<?php if ($url): ?><a class="btn" href="<?=esc($url)?>" <?=str_starts_with($b['destino'],'https://')?'rel="noopener noreferrer" target="_blank"':''?>><?=esc($b['botao']?:'Saiba mais')?> →</a><?php endif ?></div>
<?php if ($b['arquivo']): ?><img src="?imagem=<?=esc($b['arquivo'])?>" alt="<?=esc($b['titulo'])?>"><?php endif ?>
</article>
<?php endforeach ?>
<?php if(count($banners)>1): ?><div class="slide-controls"><button type="button" aria-label="Anterior">‹</button><span aria-live="polite">1 / <?=count($banners)?></span><button type="button" aria-label="Próximo">›</button></div><?php endif ?>
</div>
<?php endif; if ($pacotes): ?>
<section class="wrap offers" id="promocoes"><h2>Pacotes de hospedagem</h2><div class="cards">
<?php foreach ($pacotes as $p): $n=$p['noites'];
if ($p['pix'] >= $p['diaria']*$n && $p['cartao'] >= ($p['diaria_cartao']??$p['diaria'])*$n) continue; ?>
<article><small><?=esc($p['nome'])?></small><h3><?=$n?> <?=$n===1?'diária':'diárias'?> por pet</h3>
<b><?=brl(min($p['pix'],$p['diaria']*$n))?> no Pix</b>
<p><?=brl(min($p['cartao'],($p['diaria_cartao']??$p['diaria'])*$n))?> no cartão</p>
<a href="#agenda" data-package="<?=$n?>" data-species="<?=$p['especie_id']?>">Escolher entrada →</a></article>
<?php endforeach ?></div></section>
<?php endif ?>
