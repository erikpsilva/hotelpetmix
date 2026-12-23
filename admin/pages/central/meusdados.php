<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;

$eu=firstRow('SELECT nome_completo,email,cpf,nivel_acesso,ultimo_acesso,created_at FROM admin_usuarios WHERE id=?',[(int)$admin['id']]);
// Depois de um erro, mostra o que a pessoa digitou em vez do valor salvo.
$valor=fn(string $campo,string $coluna)=>$error ? field($campo) : (string)($eu[$coluna]??'');
?>
<section class="pref-body meus-dados">
<div class="pref-top"><i class="fa-solid fa-id-card" aria-hidden="true"></i>
<div><small>CENTRAL · SUA CONTA</small><h1><?=h($eu['nome_completo'])?></h1></div></div>
<p>Administrador geral desde <?=dataBR($eu['created_at'])?><?=$eu['ultimo_acesso']?' · Último acesso em '.date('d/m/Y \à\s H:i',strtotime($eu['ultimo_acesso'])):''?>.</p>
<form method="post" autocomplete="off"><?php fields('meus_dados') ?>
<h2>Dados pessoais</h2>
<div class="pref-grid">
<label>Nome completo<input name="nome" required minlength="3" maxlength="150" autocomplete="name" value="<?=h($valor('nome','nome_completo'))?>"></label>
<label>E-mail de acesso<input name="email" type="email" required maxlength="150" autocomplete="email" value="<?=h($valor('email','email'))?>"></label>
<label>CPF<input name="cpf" value="<?=h($valor('cpf','cpf'))?>"></label>
</div>
<h2>Trocar senha <small>(opcional)</small></h2>
<div class="pref-grid">
<label>Nova senha<input type="password" name="nova_senha" minlength="8" maxlength="72" autocomplete="new-password"></label>
<label>Repita a nova senha<input type="password" name="confirmar_senha" minlength="8" maxlength="72" autocomplete="new-password"></label>
</div>
<small>Deixe em branco para manter a senha atual. A nova senha precisa ter pelo menos 8 caracteres e no máximo 72 bytes.</small>
<div class="pref-actions meus-dados-confirmar">
<label>Senha atual, para confirmar<input type="password" name="senha_atual" required autocomplete="current-password"></label>
<button class="primary">Salvar meus dados</button>
</div>
</form>
</section>
