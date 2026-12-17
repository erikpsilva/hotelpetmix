<?php
declare(strict_types=1);
if (!defined('ROOT') || !$editing) exit;
$id=(int)($_GET['pet']??0);
$pet=array_column($pets,null,'id')[$id]??[];
if ($id && !$pet) { echo '<p>Pet indisponível.</p>'; return; }
$value=fn($name)=>$_POST[$name]??$pet[$name]??'';
$chosen=(int)($value('especie_id')?:$selected);
?>
<section class="profile">
<?php if ($trip && !$matching): ?><p>Cadastre seu pet para continuar. A ficha ficará salva na sua conta.</p><?php endif ?>
<div class="line"><h2><?=$id?'Ficha do pet':'Novo pet'?></h2><a href="<?=$trip && !$matching ? esc($agenda) : pageLink()?>">Voltar</a></div>
<form method="post" enctype="multipart/form-data">
<?php hiddenAction('pet')?><input type="hidden" name="id" value="<?=$id?>">
<div class="pair">
<label>Nome do pet<input name="nome" required maxlength="100" value="<?=esc($value('nome'))?>"></label>
<label>Espécie<select required name="especie_id"><option value="">Selecione</option>
<?php foreach ($species as $e): if ($trip && !$id && $e['id']!==$selected) continue; if (!$e['atende'] && $e['id']!==($pet['especie_id']??null)) continue; ?>
<option value="<?=$e['id']?>" <?=$e['id']===$chosen?'selected':''?>><?=esc($e['nome'])?></option>
<?php endforeach ?></select></label>
<label>Sexo<select name="sexo" required><?php foreach (['desconhecido'=>'Não sei','macho'=>'Macho','femea'=>'Fêmea'] as $k=>$label): ?>
<option value="<?=$k?>" <?=$value('sexo')===$k?'selected':''?>><?=$label?></option><?php endforeach ?></select></label>
<label>Raça<input name="raca" maxlength="100" value="<?=esc($value('raca'))?>"></label>
<label>Nascimento<input name="nascimento" type="date" max="<?=$today?>" value="<?=esc($value('nascimento'))?>"></label>
<label>Foto opcional · até 2 MB<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
</div>
<h3>Alimentação e cuidados</h3>
<div class="pair">
<label>Ração habitual<input name="racao" maxlength="255" value="<?=esc($value('racao'))?>"></label>
<label>Vai levar a ração?<select name="fornece"><option value="0">Não</option><option value="1" <?=($_POST['fornece']??$pet['tutor_fornece_racao']??0)?'selected':''?>>Sim</option></select></label>
<?php foreach (['alergias'=>'Alergias','doencas'=>'Doenças','cuidados'=>'Cuidados especiais','observacoes'=>'Outras observações'] as $k=>$label): ?>
<label><?=$label?><textarea name="<?=$k?>" maxlength="2000"><?=esc($value($k))?></textarea></label>
<?php endforeach ?></div>
<button class="btn"><?=$trip?'Salvar e voltar à reserva':'Salvar ficha'?></button>
</form></section>
