<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($review)) exit;
$prices=$cart['prices']; $qty=count($cart['ids']);
?>
<section class="pay-card">
<div class="line"><h2>Revise sua hospedagem</h2><a href="<?=pageLink()?>">Editar pets e serviços</a></div>
<p><?=esc($tutor['nome'])?> · <?=esc($tutor['email'])?></p>
<?php foreach ($matching as $pet): if (!in_array($pet['id'],$cart['ids'],true)) continue; ?>
<div class="line reservation">
<div class="pay-pet"><?php petImage($pet) ?><div><b><?=esc($pet['nome'])?></b>
<p><?=$quote['days']?> <?=$quote['days']===1?'diária':'diárias'?> <?=$prices['promocao']?'· Pacote promocional':''?></p></div></div>
<b><?=esc(resumoPreco($prices))?></b>
</div>
<?php foreach ($cart['extras']??[] as $x): if ($x['pet']!==$pet['id']) continue; ?>
<div class="line"><span>+ <?=esc($x['nome'])?> · <?=esc($pet['nome'])?></span><b><?=esc(resumoPreco($x))?></b></div>
<?php endforeach ?>
<?php endforeach ?>
<?php if ($cart['notes']!==''): ?><p>Observações · <?=esc($cart['notes'])?></p><?php endif ?>
<div class="line pay-total"><b>Total da reserva</b><strong id="pay-total"><?=brl(totalReserva($cart)/100)?></strong></div>
<form method="post">
<?php hiddenAction('finalizar') ?>
<input type="hidden" name="token" value="<?=esc($cart['token'])?>">
<p>O hotel confirmará sua solicitação. Combine o pagamento diretamente com o estabelecimento.</p>
<button class="btn">Solicitar reserva →</button>
</form>
</section>
