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
    global $account,$db,$today,$tutorId,$trip,$selected,$start,$end,$mediaDir,$cartKey,$localPayment,$conta,$publicUrl;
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
    if ($action==='revisar' && $trip && isset($_POST['ficha'])) {
        $id=(int)field('ficha');
        $owned=array_column(rows('SELECT id FROM pets WHERE tutor_id=? AND especie_id=?',[$tutorId,$selected]),'id');
        ensure(!$id || in_array($id,$owned,true),'Pet indisponível.');
        $account['selecionados']=[$cartKey=>array_values(array_intersect($owned,(array)($_POST['pets']??[])))];
        $account['extrasDraft']=[$cartKey=>array_keys(cotarExtras((array)($_POST['extras']??[]),$account['selecionados'][$cartKey]))];
        $account['rascunho']=[$cartKey=>mb_substr(field('observacoes'),0,2000)];
        tutorRedirect('', $trip+['pet'=>$id]);
    }
    if ($action==='limpar_carrinho') {
        unset($account['extrasDraft'],$account['rascunho'],$account['carrinho'],$account['selecionados'],$account['estadia']);
        tutorRedirect('Carrinho limpo. Seus pets continuam cadastrados.');
    }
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
        if ($trip && !$petId && $selected===$speciesId) {
            $account['selecionados'][$cartKey][]=(int)$db->lastInsertId();
        }
        $message='Ficha salva. '.($trip?'Escolha os pets da reserva.':'');
    } elseif ($action==='revisar') {
        $ids=array_values(array_unique(array_map('intval',(array)($_POST['pets']??[]))));
        $quote=quoteStay($selected,$start,$end);
        ensure($ids && count($ids)<=$quote['free'],'Selecione pelo menos um pet e respeite as vagas disponíveis.');
        $owned=array_column(rows('SELECT id FROM pets WHERE tutor_id=? AND especie_id=?',[$tutorId,$selected]),'id');
        ensure(!array_diff($ids,$owned),'Confira os pets selecionados.');
        ensure((int)field('preco_cartao')===$quote['prices']['cartao'] && (int)field('preco')===$quote['cents'],'O valor mudou. Confira o total atualizado.');
        $extras=cotarExtras((array)($_POST['extras']??[]),$ids);
        $account['selecionados']=[$cartKey=>$ids];
        unset($account['extrasDraft'],$account['rascunho']);
        $account['carrinho']=['key'=>$cartKey,'ids'=>$ids,'extras'=>$extras,'prices'=>$quote['prices'],
            'notes'=>mb_substr(field('observacoes'),0,2000),'token'=>bin2hex(random_bytes(24))];
        $db->commit();
        tutorRedirect('', $trip+['pagamento'=>1]);
    } elseif ($action==='finalizar') {
        $cart=$account['carrinho']??null;
        ensure($cart && $cart['key']===$cartKey && hash_equals($cart['token'],field('token')),'Carrinho expirado. Revise a reserva novamente.');
        $method=field('metodo');
        ensure(in_array($method,['pix','cartao'],true) && isset($cart['prices'][$method]),'Confira a forma de pagamento.');
        $unit=$cart['prices'][$method];
        $id=reserveStay($tutorId,$cart['ids'],$selected,$start,$end,$unit,$cart['notes'],$method);
        $extras=$cart['extras']??[];
        ensure(cotarExtras(array_keys($extras),$cart['ids'],true)===$extras,'Os serviços mudaram. Confira os preços e revise a reserva.');
        $total=totalReserva($cart,$method);
        if ($extras) {
            $snapshot=array_map(fn($x)=>['pet'=>$x['pet'],'nome'=>$x['nome'],'valor'=>$x[$method]],$extras);
            rows('UPDATE reservas SET extras=?,total_centavos=? WHERE id=?',[json_encode($snapshot,JSON_THROW_ON_ERROR),$total,$id]);
        }
        if ($conta['modo']!=='offline') {
            $nome=rows('SELECT nome FROM tutores WHERE id=?',[$tutorId])[0]['nome'];
            $ref=cobrarHotel('reserva',"Hospedagem #$id · $start a $end",$total,$method,$id,$nome);
        }
        if ($localPayment) rows('UPDATE reservas SET pagamento_demo_centavos=? WHERE id=?',[$total,$id]);
        $message="Reserva #$id enviada. ".($localPayment?'Pagamento simulado de '.brl($total/100).'. Nenhuma cobrança real. ':'Pagamento direto com o hotel. ').'Aguarde a confirmação do hotel.';
        $trip=[];
    } elseif ($action==='cancelar') {
        $r=rows('SELECT estado FROM reservas WHERE id=? AND tutor_id=? FOR UPDATE',[field('id'),$tutorId])[0]??null;
        ensure(($r['estado']??null)==='solicitada','A reserva já foi processada. Entre em contato com o hotel.');
        cancelarCobranca((int)field('id'));
        rows("UPDATE reservas SET estado='cancelada' WHERE id=? AND tutor_id=?",[field('id'),$tutorId]);
        $message='Solicitação cancelada.';
    } else throw new DomainException('Ação inválida.');
    $db->commit();
    if ($action==='finalizar') unset($account['extrasDraft'],$account['rascunho'],$account['carrinho'],$account['selecionados'],$account['estadia']);
    if (isset($ref) && !$localPayment) {
        header('Location: '.$publicUrl.'?pagar='.$ref,true,303);exit;
    }
    tutorRedirect($message,$trip);
}
