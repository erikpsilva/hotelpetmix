<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($showCart)) exit;
$prices=$quote['prices'];
$extrasCatalog=extrasDisponiveis($services);
$selectedExtras=$account['extrasDraft'][$cartKey]??array_keys($cart['extras']??[]);
if (field('action')==='revisar') $selectedExtras=(array)($_POST['extras']??[]);
$different=$prices['pix']!==$prices['cartao'];
$daysLabel=$quote['days'].($quote['days']===1?' diária':' diárias');
$notes=$_POST['observacoes']??$account['rascunho'][$cartKey]??$cart['notes']??'';
?>
<header class="cart-head">
<a class="brand" href="<?=esc($publicUrl)?>"><?php if ($site['logo']): ?><img src="?imagem=<?=esc($site['logo'])?>" alt="<?=esc($site['titulo'])?>"><?php else: ?><i class="fa-solid fa-paw"></i><?=esc($site['titulo'])?><?php endif ?></a>
<nav><a href="<?=esc($agenda)?>">Hospedagem</a>
<?php if (array_filter($services,fn($s)=>$s['ativo'])): ?><a href="<?=esc($publicUrl)?>#servicos">Serviços <i class="fa-solid fa-chevron-down"></i></a><?php endif ?>
<a href="#como">Como funciona</a><a href="<?=esc($publicUrl)?>#contato">Contato</a></nav>
<div class="cart-tools"><a href="<?=esc($publicUrl)?>">Voltar ao site <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
<details><summary aria-label="Minha conta"><i class="fa-regular fa-user"></i> <i class="fa-solid fa-chevron-down"></i></summary>
<div><a href="<?=esc($tutorUrl)?>">Área do tutor</a><form method="post"><?php hiddenAction('sair')?><button class="link">Sair</button></form></div></details></div>
</header>
<main class="cart-shell">
<div class="cart-hero">
<i class="fa-solid fa-paw"></i><i class="fa-solid fa-paw"></i>
<img src="<?=BASE_URL?>/pages/tutor/mala.webp" alt="">
<svg viewBox="0 0 1140 255" preserveAspectRatio="none" aria-hidden="true">
<path fill="#ffb72e" d="M985 255Q1075 230 1105 165Q1120 130 1140 115V255Z"/>
<path stroke="#ffbd38" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" fill="none" d="M380 63l4-13M398 73l14-12M405 91l13-1M668 101l-10-12M647 121q-8-4-17 1M649 138l-12 5M971 100C925 30 977 30 971 69C1003 25 1023 67 971 100Z"/>
</svg>
<div><span>Carrinho de reserva</span><h1>Quase lá!</h1>Revise sua reserva e finalize<br>a hospedagem do seu pet.</div>
</div>
<ol class="steps" aria-label="Etapas da reserva">
<li><b><i class="fa-solid fa-check"></i></b> Seus dados</li><li aria-current="step"><b>2</b> Pets e reserva</li><li><b>3</b> Pagamento</li>
</ol>
<?php if ($notice): ?><p role="status"><?=esc($notice)?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=esc($error)?></p><?php endif ?>
<form method="post" id="booking" data-card="<?=$prices['cartao']?>" data-free="<?=$quote['free']?>">
<?php hiddenAction('revisar')?>
<input type="hidden" name="preco_cartao" value="<?=$prices['cartao']?>"><input type="hidden" name="preco" value="<?=$prices['pix']?>">
<section class="cart-body">
<div class="stay">
<i class="fa-regular fa-calendar-days"></i>
<div>Período da hospedagem<strong><?=dayBR($start)?> — <?=dayBR($end)?></strong>
<span>Entrada: <?=$quote['windows'][0]?> &nbsp; • &nbsp; Saída: <?=$quote['windows'][1]?></span></div>
<div><span><i class="fa-solid fa-bed"></i> <?=$daysLabel?> • <?=$quote['free']?> vaga(s)</span>
<a href="<?=esc($agenda)?>"><i class="fa-regular fa-calendar"></i> Alterar datas</a></div></div>
<h2><i class="fa-solid fa-paw"></i> Pets da reserva</h2>
<?php if ($prices['promocao']): ?><p>Pacote promocional aplicado</p><?php endif ?>
<?php foreach ($matching as $p): ?>
<div class="pet-item">
<?php petImage($p)?>
<div class="pet-name"><strong><?=esc($p['nome'])?></strong><small><i class="fa-solid fa-paw"></i> <?=esc($p['especie'])?></small></div>
<div class="pet-value"><strong><?=$different?'Pix ':''?><?=brl($prices['pix']/100)?></strong>
<?php if ($different): ?>Cartão <?=brl($prices['cartao']/100)?><br><?php endif ?>(<?=$daysLabel?>)</div>
<div class="item-tools">
<label><input type="checkbox" name="pets[]" value="<?=$p['id']?>" <?=in_array($p['id'],$checked,true)?'checked':''?> aria-label="Incluir <?=esc($p['nome'])?> na reserva">
<i class="fa-solid fa-trash-can" title="Retirar da reserva"></i><i class="fa-solid fa-plus" title="Incluir na reserva"></i></label>
<button type="submit" name="ficha" value="<?=$p['id']?>" aria-label="Editar <?=esc($p['nome'])?>"><i class="fa-solid fa-pen"></i></button></div>
</div>
<?php endforeach ?>
<button class="add-pet" type="submit" name="ficha" value="0"><i class="fa-solid fa-plus"></i><span><strong>Adicionar outro pet</strong>Inclua mais pets na mesma reserva.</span><i class="fa-solid fa-paw"></i></button>
<?php if ($extrasCatalog): ?>
<div class="extras-block">
<h2><i class="fa-solid fa-bell-concierge"></i> Serviços extras</h2>
<p>Escolha os cuidados de cada pet. Cada serviço é cobrado uma vez por estadia.</p>
<?php foreach ($matching as $p): ?>
<fieldset data-extras-pet="<?=$p['id']?>"><legend><?=esc($p['nome'])?></legend>
<?php foreach ($extrasCatalog as $serviceId=>$extra): $key=$p['id'].':'.$serviceId; ?>
<label class="extra-choice">
<input type="checkbox" name="extras[]" value="<?=$key?>" data-pix="<?=$extra['pix']?>" data-card="<?=$extra['cartao']?>" <?=in_array($key,$selectedExtras,true)?'checked':''?>>
<span><?=esc($extra['nome'])?><span><?=esc(resumoPreco($extra))?></span></span>
</label>
<?php endforeach ?></fieldset>
<?php endforeach ?>
</div>
<?php endif ?>
<label class="notes"><i class="fa-regular fa-file-lines"></i> Observações para o hotel<textarea name="observacoes" maxlength="2000" placeholder="Ex.: alimentação, medicação, rotina, cuidados especiais..."><?=esc($notes)?></textarea></label>
</section>
<aside>
<section class="cart-summary">
<h2><i class="fa-solid fa-cart-shopping"></i> Resumo da reserva</h2>
<div aria-live="polite"><div class="subtotal"><span><b id="quantity"></b> (<?=$daysLabel?>)</span><b id="subtotal"></b></div>
<div id="extra-summary"></div>
<div class="grand"><b>Total da reserva</b><strong id="total"></strong></div>
<div class="card-price" hidden>No cartão <b id="card-total"></b></div>
<p id="cart-warning" hidden></p></div>
<button type="submit" class="review"><i class="fa-solid fa-lock"></i> Revisar e pagar <i class="fa-solid fa-arrow-right"></i></button>
<a href="<?=esc($agenda)?>"><i class="fa-solid fa-arrow-left"></i> Voltar e editar</a>
</section>
<div class="safe"><img src="<?=BASE_URL?>/pages/tutor/terrier.webp" alt=""><i class="fa-regular fa-heart"></i>
<h2><i class="fa-solid fa-shield-heart"></i> Reserva segura</h2>
<ul><li>Vagas verificadas</li><li>Valores por pet</li><li>Revisão antes do pagamento</li></ul></div>
</aside>
</form>
<div id="como">
<?php foreach ([['calendar','Reserva online','Escolha as datas'],['shield-halved','Confira as vagas','Por tipo de pet'],['heart','Cuidados especiais','Informe a rotina'],['paw','Tudo pronto','Revise e finalize']] as [$icon,$title,$text]): ?>
<div><i class="fa-solid fa-<?=$icon?>"></i><span><b><?=$title?></b><?=$text?></span></div>
<?php endforeach ?></div>
</main>
<svg class="cart-wave" viewBox="0 0 1200 110" preserveAspectRatio="none" aria-hidden="true"><path fill="var(--ink)" d="M0 40C230 12 216 124 712 100V110H0Z"/><path fill="#ffbd45" d="M600 110C855 -4 888 139 1030 40Q1100 3 1200 0V110Z"/></svg>
