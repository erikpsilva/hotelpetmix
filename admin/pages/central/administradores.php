<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;

$equipe=queryCentral("SELECT id,nome_completo,email,cpf,nivel_acesso,ativo,ultimo_acesso,created_at FROM admin_usuarios
    WHERE excluido_em IS NULL ORDER BY ativo DESC,nome_completo")->fetchAll();
$cpfVisivel=fn(?string $cpf)=>$cpf ? substr($cpf,0,3).'.***.***-'.substr($cpf,-2) : '—';
?>
<section><div class="heading"><h2>Administradores da plataforma</h2></div>
<p class="admin-intro">Quem está aqui entra na central com acesso total. Inativar bloqueia o acesso na hora e mantém o cadastro. Excluir remove a pessoa da lista; quem já fez alterações fica só com o nome no histórico.</p>
<div class="tools"><input type="search" placeholder="Buscar por nome ou e-mail" aria-label="Buscar administradores">
<select aria-label="Filtrar situação"><option value="">Todas as situações</option></select></div>
<div class="scroll"><table><thead><tr><th>Nome</th><th>E-mail</th><th>CPF</th><th>Situação</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($equipe as $pessoa): $eu=(int)$pessoa['id']===(int)$admin['id']; ?>
<tr>
<td><b><?=h($pessoa['nome_completo'])?></b><?php if ($eu): ?> <small class="eu">Você</small><?php endif ?><small>Desde <?=dataBR($pessoa['created_at'])?></small></td>
<td><?=h($pessoa['email'])?></td>
<td><?=h($cpfVisivel($pessoa['cpf']))?></td>
<td><?=badge($pessoa['ativo']?'ativo':'inativo')?></td>
<td><?=$pessoa['ultimo_acesso']?date('d/m/Y H:i',strtotime($pessoa['ultimo_acesso'])):'Nunca entrou'?></td>
<td class="admin-acoes">
<?php if ($eu): ?>
<a href="<?=h(linkTo('meusdados'))?>">Meus dados</a>
<?php else: ?>
<form method="post"><?php fields('admin_situacao',(int)$pessoa['id']) ?>
<button name="ativo" value="<?=$pessoa['ativo']?'0':'1'?>"
 data-confirmar="<?=$pessoa['ativo']?'Inativar':'Reativar'?> <?=h($pessoa['nome_completo'])?>?"
 data-texto="<?=$pessoa['ativo']?'A pessoa perde o acesso à central imediatamente.':'A pessoa volta a entrar na central com acesso total.'?>"
 data-acao="<?=$pessoa['ativo']?'Inativar':'Reativar'?>"><?=$pessoa['ativo']?'Inativar':'Reativar'?></button></form>
<form method="post"><?php fields('admin_excluir',(int)$pessoa['id']) ?>
<button class="perigo" data-confirmar="Excluir <?=h($pessoa['nome_completo'])?>?" data-texto="Esta ação não pode ser desfeita." data-acao="Excluir">Excluir</button></form>
<?php endif ?>
</td></tr>
<?php endforeach ?>
</tbody></table></div><p class="empty">Nenhum administrador encontrado.</p></section>

<dialog id="administrador"><form method="post">
<?php fields('administrador') ?>
<h2>Novo administrador</h2>
<b class="target"></b>
<label>Nome completo<input name="nome" required minlength="3" maxlength="150" autocomplete="off"></label>
<label>E-mail de acesso<input name="email" type="email" required maxlength="150" autocomplete="off"></label>
<label>CPF (opcional)<input name="cpf" autocomplete="off"></label>
<label>Senha inicial<input type="password" name="senha" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label>Repita a senha<input type="password" name="confirmar" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<small>Use pelo menos 8 caracteres e no máximo 72 bytes. Entregue a senha pessoalmente ou por um canal seguro. A pessoa pode trocá-la em Meus dados depois de entrar.</small>
<div class="actions"><button type="button" data-close>Voltar</button><button class="primary">Cadastrar administrador</button></div>
</form></dialog>
