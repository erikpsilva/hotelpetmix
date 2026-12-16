<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function tutorRedirect(string $notice, array $query=[]): never
{
    global $tutorUrl,$account;
    $account['notice']=$notice;
    header('Location: '.$tutorUrl.($query?'?'.http_build_query($query):''),true,303);
    exit;
}

function tutorAction(): void
{
    global $account,$db,$today,$tutorId,$trip,$selected,$start,$end,$mediaDir;
    ensure(hash_equals($account['csrf'],field('csrf')), 'Sessão expirada. Recarregue a página.');
    $action=field('action');
    if ($action==='sair') {
        $account=['csrf'=>bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        tutorRedirect('Você saiu da conta.');
    }
    if (in_array($action,['entrar','cadastro','ativar'],true) && !$tutorId) {
        $email=mb_strtolower(field('email'));
        $password=$_POST['senha']??'';
        ensure(is_string($password) && filter_var($email,FILTER_VALIDATE_EMAIL),'Confira o e-mail.');
        $key=hash('sha256',$_SERVER['REMOTE_ADDR'].'|'.$email);
        rows('DELETE FROM acesso_tutor WHERE expira<NOW() LIMIT 100');
        rows('INSERT INTO acesso_tutor VALUES(?,1,NOW()+INTERVAL 15 MINUTE) ON DUPLICATE KEY UPDATE tentativas=tentativas+1',[$key]);
        ensure(rows('SELECT tentativas FROM acesso_tutor WHERE chave=?',[$key])[0]['tentativas']<=8,'Tente novamente em 15 minutos.');
        if ($action==='ativar') {
            ensure(strlen($password)>=10 && strlen($password)<=72,'A senha deve ter de 10 a 72 bytes.');
            $db->beginTransaction();
            $invite=rows('SELECT t.id FROM tutores t JOIN convites_tutor c ON c.tutor_id=t.id
                WHERE t.email=? AND t.senha_hash IS NULL AND c.codigo_hash=? AND c.expira>NOW() FOR UPDATE',
                [$email,hash('sha256',field('codigo'))])[0]??null;
            ensure((bool)$invite,'Confira o e-mail e o código ou peça um novo convite ao hotel.');
            $id=$invite['id'];
            rows('UPDATE tutores SET senha_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
            rows('DELETE FROM convites_tutor WHERE tutor_id=?',[$id]);
            $db->commit();
        } elseif ($action==='cadastro') {
            ensure(strlen($password)>=10 && strlen($password)<=72,'A senha deve ter de 10 a 72 bytes.');
            ensure(mb_strlen(field('nome'))>=2 && validDay(field('nascimento')) && field('nascimento')<=$today,'Confira o nome e o nascimento.');
            $cpf=preg_replace('/\D/','',field('cpf'));
            $phone=preg_replace('/\D/','',field('telefone'));
            ensure(cpfValido($cpf),'CPF inválido. Confira os números.');
            ensure(telefoneValido($phone),'Informe um telefone válido com DDD.');
            rows('INSERT INTO tutores(nome,cpf,telefone,email,nascimento,senha_hash) VALUES(?,?,?,?,?,?)',
                [field('nome'),$cpf,$phone,$email,field('nascimento'),password_hash($password,PASSWORD_DEFAULT)]);
            $id=(int)$db->lastInsertId();
        } else {
            $user=rows('SELECT id,senha_hash FROM tutores WHERE email=?',[$email])[0]??null;
            ensure($user && $user['senha_hash'] && password_verify($password,$user['senha_hash']),'E-mail ou senha inválidos.');
            $id=$user['id'];
        }
        rows('DELETE FROM acesso_tutor WHERE chave=?',[$key]);
        session_regenerate_id(true);
        $account=['id'=>$id,'csrf'=>bin2hex(random_bytes(32))];
        tutorRedirect($action==='cadastro'?'Sua conta foi criada.':'Você entrou na conta.',$trip);
    }
    ensure((bool)$tutorId,'Entre para continuar.');
    $db->beginTransaction();
    if ($action==='pet') {
        $petId=(int)field('id');
        $old=$petId ? rows('SELECT * FROM pets WHERE id=? AND tutor_id=? FOR UPDATE',[$petId,$tutorId])[0]??null : null;
        ensure(!$petId || $old,'Pet indisponível.');
        $speciesId=(int)field('especie_id');
        ensure($speciesId>0 && ($speciesId===($old['especie_id']??null) || rows('SELECT id FROM especies WHERE id=? AND atende=1',[$speciesId])),'Confira a espécie.');
        ensure(field('nome')!=='' && in_array(field('sexo'),['macho','femea','desconhecido'],true),'Preencha nome e sexo.');
        $birth=field('nascimento');
        ensure(!$birth || (validDay($birth) && $birth<=$today),'Nascimento inválido.');
        $photo=$old['foto']??null;
        if (!empty($_FILES['foto']['name'])) $photo=uploadImage('foto');
        $values=[field('nome'),$speciesId,field('sexo'),field('raca'),$birth?:null,field('racao'),
            (int)(field('fornece')==='1'),field('alergias'),field('doencas'),field('cuidados'),field('observacoes'),$photo];
        $set='nome=?,especie_id=?,sexo=?,raca=?,nascimento=?,racao=?,tutor_fornece_racao=?,alergias=?,doencas=?,cuidados=?,observacoes=?,foto=?';
        if ($petId) rows("UPDATE pets SET $set WHERE id=? AND tutor_id=?",[...$values,$petId,$tutorId]);
        else rows("INSERT INTO pets SET $set,tutor_id=?",[...$values,$tutorId]);
        $message='Ficha salva. '.($trip?'Escolha os pets da reserva.':'');
    } elseif ($action==='reservar') {
        $id=reserveStay($tutorId,(array)($_POST['pets']??[]),$selected,$start,$end,(int)field('preco'),field('observacoes'));
        $message="Solicitação #$id enviada. As vagas estão separadas enquanto o hotel confirma.";
        $trip=[];
    } elseif ($action==='cancelar') {
        $r=rows('SELECT estado FROM reservas WHERE id=? AND tutor_id=? FOR UPDATE',[field('id'),$tutorId])[0]??null;
        ensure(($r['estado']??null)==='solicitada','A reserva já foi processada. Entre em contato com o hotel.');
        rows("UPDATE reservas SET estado='cancelada' WHERE id=? AND tutor_id=?",[field('id'),$tutorId]);
        $message='Solicitação cancelada.';
    } else throw new DomainException('Ação inválida.');
    $db->commit();
    tutorRedirect($message,$trip);
}
