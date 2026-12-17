<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;
function openDialog(string $action,string $title): void { ?>
<dialog id="<?=$action?>"><form method="post">
<?php fields($action) ?>
<h2><?=$title?></h2>
<b class="target"></b>
<?php }
function closeDialog(string $label): void { ?>
<div class="actions"><button type="button" data-close>Voltar</button><button class="primary"><?=$label?></button></div>
</form></dialog>
<?php }
openDialog('hotel','Cadastro do hotel'); ?>
<label>Nome do estabelecimento<input name="nome" required maxlength="150"></label>
<label>Endereço do site (URL)<div class="domain"><input required name="subdominio" maxlength="63" pattern="[a-z0-9][a-z0-9\-]*" placeholder="quintalfeliz"><span>.hotelpetmix.com.br</span></div></label>
<label>Responsável<input name="responsavel" required maxlength="150"></label>
<label>E-mail<input name="email" type="email" required maxlength="254"></label>
<label>Telefone com DDD<input name="telefone" type="tel"></label>
<label>CPF ou CNPJ<input name="documento" maxlength="18"></label>
<small>O endereço fica reservado no cadastro. A liberação do site depende do pagamento e da implantação do banco do hotel.</small>
<?php closeDialog('Salvar hotel');
openDialog('assinatura','Nova assinatura'); ?>
<label>Estabelecimento<select name="hotel_id" required>
<option value="">Selecione um hotel sem contrato</option>
<?php foreach ($hotels as $h): if (!$h['contrato'] && $h['estado']!=='cancelado'): ?>
<option value="<?=$h['id']?>"><?=h($h['nome'])?> · <?=h($h['subdominio'])?></option>
<?php endif; endforeach ?></select></label>
<label>Plano<select name="plano_id" required>
<?php foreach (queryCentral('SELECT * FROM planos WHERE ativo=1 ORDER BY nome') as $plan): ?>
<option value="<?=$plan['id']?>"><?=h($plan['nome'])?> · <?=reais($plan['mensalidade'])?> <?=$plan['meses']===1?'/ mês':'/ '.$plan['meses'].' meses'?></option>
<?php endforeach ?></select></label>
<label>Primeiro vencimento<input type="date" name="vencimento" required value="<?=$today?>"></label>
<small>O contrato inicia pendente e passa a ativo após a primeira confirmação de pagamento.</small>
<?php closeDialog('Criar assinatura');
openDialog('pagamento','Registrar cobrança manual'); ?>
<label>Contrato<select required name="assinatura_id">
<option value="">Selecione uma assinatura</option>
<?php foreach ($contracts as $c): if ($c['estado']!=='cancelada'): ?>
<option value="<?=$c['id']?>" data-due="<?=h($c['proximo_vencimento'])?>">#<?=$c['id']?> · <?=h($c['nome'])?> · <?=reais($c['valor_mensal'])?></option>
<?php endif; endforeach ?></select></label>
<label>Vencimento<input type="date" name="competencia" readonly></label>
<label>Referência única<input name="referencia" maxlength="160" required placeholder="Identificador da cobrança ou do Pix"></label>
<small>A cobrança será registrada como pendente. Não envia boleto, mensagem ou solicitação bancária.</small>
<?php closeDialog('Registrar cobrança');
openDialog('baixar','Atualizar pagamento'); ?>
<label>Situação<select name="estado" required>
<option value="confirmado">Confirmar recebimento</option><option value="recusado">Recusado</option>
<option value="cancelado">Cancelar cobrança</option><option value="estornado">Registrar estorno integral</option>
</select></label>
<label id="datePaid">Data do recebimento<input name="recebido" type="date" value="<?=$today?>" max="<?=$today?>"></label>
<p id="impact"></p>
<?php closeDialog('Confirmar alteração');
openDialog('cancelar','Cancelar assinatura?'); ?>
<p>Isso encerra o contrato, cancela cobranças pendentes e suspende o acesso do hotel. Os dados e o histórico de pagamentos são mantidos.</p>
<?php closeDialog('Cancelar assinatura');
openDialog('acesso','Alterar acesso do hotel'); ?>
<input type="hidden" name="estado">
<p id="accessMessage"></p>
<?php closeDialog('Confirmar') ?>
