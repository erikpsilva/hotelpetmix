<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;

function entrada(string $key, string $label, string $type='text', string $attrs=''): void {
    global $prefs,$error;
    $value=$error && field('grupo')!=='' ? field($key) : $prefs[$key];
    ?><label><?=h($label)?><input type="<?=$type?>" name="<?=$key?>" value="<?=h($value)?>" <?=$attrs?>></label><?php
}
function escolha(string $key,string $label,array $options): void {
    global $prefs;
    ?><label><?=h($label)?><select name="<?=$key?>"><?php foreach ($options as $option): ?>
    <option <?=$prefs[$key]===$option?'selected':''?>><?=h($option)?></option><?php endforeach ?></select></label><?php
}
function marcar(string $key,string $label,bool $checked): void {
    ?><label class="pref-check"><input type="checkbox" name="<?=$key?>" value="1" <?=$checked?'checked':''?>><?=h($label)?></label><?php
}
function planoForm(array $item): void {
    $novo=!isset($item['id']); ?>
    <details class="pref-plan" <?=$novo?'':'open'?>>
    <summary><?=$novo?'+ Criar plano':h($item['nome'])?> <small><?=$novo?'Para contratos manuais':(in_array($item['codigo'],['completo','semestral','anual'],true)?'Site e contratos manuais':'Contrato manual').' · '.($item['ativo']?'Ativo':'Inativo')?></small></summary>
    <form method="post"><?php fields('plano',(int)($item['id']??0)) ?>
    <div class="pref-grid">
    <?php if ($novo): ?><label>Código único<input required name="codigo" maxlength="40" placeholder="ex. parceiro"></label><?php endif ?>
    <label>Nome do plano<input name="nome" required maxlength="100" value="<?=h($item['nome']??'')?>"></label>
    <label>Valor por <?=$item['meses']??1?> mês<?=($item['meses']??1)>1?'es':''?> (R$)<input name="mensalidade" required inputmode="decimal" placeholder="29,90" value="<?=$novo?'':number_format((float)$item['mensalidade'],2,',','')?>"></label>
    </div>
    <div class="pref-actions"><?php marcar('ativo','Disponível para contratação',$novo || (bool)$item['ativo']) ?>
    <button class="primary"><?=$novo?'Criar plano':'Salvar plano'?></button></div>
    </form></details><?php
}
