<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
require_once ROOT.'/config/documentos.php';

// Administradores da central: cadastro, inativação, exclusão e os próprios dados.
// Regras: ninguém inativa ou exclui a própria conta; inativo ou excluído não entra (o filtro está no login e em $admin).

function dadosAdministrador(int $ignorar): array
{
    $nome=trim(field('nome'));
    $email=mb_strtolower(trim(field('email')));
    $cpf=soDigitos(field('cpf'));
    ensure(mb_strlen($nome)>=3 && mb_strlen($nome)<=150,'Informe o nome completo.');
    ensure(strlen($email)<=150 && (bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Confira o e-mail.');
    ensure($cpf==='' || cpfValido($cpf),'CPF inválido. Confira os números.');
    ensure(!firstRow('SELECT id FROM admin_usuarios WHERE email=? AND id<>?',[$email,$ignorar]),'Este e-mail já pertence a outro administrador.');
    ensure($cpf==='' || !firstRow('SELECT id FROM admin_usuarios WHERE cpf=? AND id<>?',[$cpf,$ignorar]),'Este CPF já pertence a outro administrador.');
    return [$nome,$email,$cpf===''?null:$cpf];
}

function senhaNova(string $campo,string $confirmacao): string
{
    $senha=(string)($_POST[$campo]??'');
    ensure(mb_strlen($senha)>=8 && strlen($senha)<=72 && trim($senha)===$senha && !str_contains($senha,"\0"),
        'Use uma senha com pelo menos 8 caracteres e no máximo 72 bytes, sem espaços nas extremidades.');
    ensure(hash_equals($senha,(string)($_POST[$confirmacao]??'')),'As senhas não conferem.');
    return password_hash($senha,PASSWORD_DEFAULT);
}

function administradorAlvo(int $id): array
{
    global $admin;
    ensure($id!==(int)$admin['id'],'Você não pode alterar a situação da própria conta. Peça a outro administrador.');
    $alvo=firstRow('SELECT id,nome_completo,ativo FROM admin_usuarios WHERE id=? AND excluido_em IS NULL FOR UPDATE',[$id]);
    ensure((bool)$alvo,'Administrador não encontrado.');
    return $alvo;
}

function criarAdministrador(): string
{
    global $db;
    [$nome,$email,$cpf]=dadosAdministrador(0);
    $hash=senhaNova('senha','confirmar');
    queryCentral("INSERT INTO admin_usuarios(nome_completo,email,cpf,senha,nivel_acesso,ativo) VALUES (?,?,?,?,'admin',1)",
        [$nome,$email,$cpf,$hash]);
    $id=(int)$db->lastInsertId();
    recordAction('administrador',$id,'Cadastro de '.$nome);
    return "$nome já pode entrar na central com o e-mail e a senha cadastrados.";
}

function alterarSituacaoAdministrador(int $id,bool $ativo): string
{
    $alvo=administradorAlvo($id);
    queryCentral('UPDATE admin_usuarios SET ativo=? WHERE id=?',[(int)$ativo,$id]);
    recordAction('administrador',$id,($ativo?'Reativação de ':'Inativação de ').$alvo['nome_completo']);
    return $ativo ? $alvo['nome_completo'].' foi reativado.' : $alvo['nome_completo'].' foi inativado e não consegue mais entrar.';
}

function excluirAdministrador(int $id): string
{
    $alvo=administradorAlvo($id);
    $temHistorico=(bool)firstRow('SELECT id FROM historico_central WHERE administrador_id=? LIMIT 1',[$id]);
    if ($temHistorico) {
        // O histórico aponta para este registro: mantém só o nome para a auditoria e apaga o acesso e os dados pessoais.
        queryCentral("UPDATE admin_usuarios SET ativo=0,excluido_em=NOW(),cpf=NULL,email=CONCAT('excluido-',id,'@invalid.local'),senha=? WHERE id=?",
            [password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),$id]);
    } else {
        queryCentral('DELETE FROM admin_usuarios WHERE id=?',[$id]);
    }
    recordAction('administrador',$id,'Exclusão de '.$alvo['nome_completo']);
    return $alvo['nome_completo'].' foi excluído.';
}

function salvarMeusDados(): string
{
    global $admin;
    $id=(int)$admin['id'];
    $atual=firstRow('SELECT senha FROM admin_usuarios WHERE id=? FOR UPDATE',[$id]);
    ensure($atual && password_verify((string)($_POST['senha_atual']??''),$atual['senha']),'Senha atual incorreta. Nada foi alterado.');
    [$nome,$email,$cpf]=dadosAdministrador($id);
    $trocaSenha=(string)($_POST['nova_senha']??'')!=='';
    if ($trocaSenha) {
        queryCentral('UPDATE admin_usuarios SET nome_completo=?,email=?,cpf=?,senha=? WHERE id=?',
            [$nome,$email,$cpf,senhaNova('nova_senha','confirmar_senha'),$id]);
        session_regenerate_id(true);
    } else {
        queryCentral('UPDATE admin_usuarios SET nome_completo=?,email=?,cpf=? WHERE id=?',[$nome,$email,$cpf,$id]);
    }
    $_SESSION['usuario']=array_merge($_SESSION['usuario']??[],['nome_completo'=>$nome,'email'=>$email,'cpf'=>$cpf]);
    recordAction('meus_dados',$id,$trocaSenha?'Dados e senha atualizados':'Dados atualizados');
    return $trocaSenha ? 'Dados e senha atualizados.' : 'Dados atualizados.';
}
