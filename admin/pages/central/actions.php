<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function queryCentral(string $sql, array $params=[]): PDOStatement
{
    global $db;
    $statement=$db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function firstRow(string $sql, array $params=[]): array
{
    return queryCentral($sql,$params)->fetch() ?: [];
}

function requiredField(string $key): string
{
    $value=field($key);
    ensure($value!=='','Preencha os campos obrigatórios.');
    return $value;
}

function dateField(string $key): string
{
    $value=requiredField($key);
    ensure(preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value) && date('Y-m-d',strtotime($value))===$value,'Data inválida.');
    return $value;
}

function authenticateCentral(bool $setup): void
{
    global $db;
    $email=mb_strtolower(requiredField('email'));
    ensure((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Confira o e-mail.');
    $password=trim((string)($_POST['senha']??''));
    if ($setup) {
        $cpf=preg_replace('/\D/','',requiredField('cpf'));
        ensure(strlen($cpf)===11 && count(array_unique(str_split($cpf)))>1,'CPF inválido.');
        for ($i=9;$i<=10;$i++) {
            $sum=0;
            for ($j=0;$j<$i;$j++) $sum+=(int)$cpf[$j]*($i+1-$j);
            ensure((($sum*10)%11)%10===(int)$cpf[$i],'Dígitos do CPF inválidos.');
        }
        ensure(strlen($password)>=12 && strlen($password)<=72 && $password===field('confirmar'),'Confira as senhas. Use pelo menos 12 caracteres e até 72 bytes.');
        ensure((int)queryCentral("SELECT GET_LOCK('hotelpetmix:primeiro_admin',5)")->fetchColumn()===1,'Tente novamente.');
        try {
            ensure(!firstRow("SELECT id FROM admin_usuarios WHERE nivel_acesso='admin' LIMIT 1"),'Já existe um administrador.');
            queryCentral("INSERT INTO admin_usuarios(nome_completo,email,cpf,senha,nivel_acesso) VALUES (?,?,?,?,'admin')",
                [requiredField('nome'),$email,$cpf,password_hash($password,PASSWORD_DEFAULT)]);
        } finally {
            queryCentral("SELECT RELEASE_LOCK('hotelpetmix:primeiro_admin')");
        }
    }
    $user=firstRow("SELECT id,nome_completo,email,cpf,senha,nivel_acesso FROM admin_usuarios WHERE email=? AND nivel_acesso='admin'",[$email]);
    ensure($user && password_verify($password,$user['senha']),'E-mail ou senha inválidos.');
    unset($user['senha']);
    session_regenerate_id(true);
    $_SESSION['usuario']=$user+['hotel'=>''];
    unset($_SESSION['central_token']);
}

function recordAction(string $action, int $id, string $detail): void
{
    global $admin;
    queryCentral('INSERT INTO historico_central(administrador_id,acao,registro_id,detalhe) VALUES(?,?,?,?)',
        [$admin['id'],$action,$id,mb_substr($detail,0,255)]);
}

function saveCentral(string $action): string
{
    global $db,$today;
    $id=(int)field('id');
    switch ($action) {
        case 'hotel':
            $email=requiredField('email');
            ensure((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Confira o e-mail do hotel.');
            $phone=preg_replace('/\D/','',field('telefone'));
            $document=preg_replace('/\D/','',field('documento'));
            ensure(!$phone || (strlen($phone)>=10 && strlen($phone)<=15),'Informe um telefone com DDD.');
            ensure(!$document || in_array(strlen($document),[11,14],true),'Informe CPF ou CNPJ.');
            $values=[requiredField('nome'),requiredField('responsavel'),$email,$phone?:null,$document?:null];
            if ($id) {
                ensure((bool)firstRow('SELECT id FROM hoteis WHERE id=? FOR UPDATE',[$id]),'Hotel não encontrado.');
                queryCentral('UPDATE hoteis SET nome=?,responsavel=?,email=?,telefone=?,documento=? WHERE id=?',[...$values,$id]);
            } else {
                $slug=strtolower(requiredField('subdominio'));
                ensure(preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/D',$slug)===1,'Use letras sem acentos, números e hífen no endereço.');
                ensure(!firstRow("SELECT id FROM contratacoes WHERE subdominio=? AND expira>NOW() FOR UPDATE",[$slug]),'Endereço reservado em uma contratação.');
                queryCentral('INSERT INTO hoteis(nome,responsavel,email,telefone,documento,subdominio) VALUES (?,?,?,?,?,?)',[...$values,$slug]);
                $id=(int)$db->lastInsertId();
            }
            recordAction($action,$id,'Cadastro de '.field('nome'));
            return 'Hotel salvo.';
        case 'retomar':
            $retry=queryCentral("UPDATE contratacoes SET estado='paga',proxima_tentativa=NOW(),tentativas=0
                WHERE hotel_id=? AND estado='falha'",[$id]);
            ensure($retry->rowCount()===1,'Esta ativação já foi retomada ou está indisponível.');
            recordAction($action,$id,'Nova tentativa de implantação');
            return 'Ativação reenviada à fila.';
        case 'acesso':
            $hotel=firstRow('SELECT * FROM hoteis WHERE id=? FOR UPDATE',[$id]);
            $next=field('estado');
            ensure($hotel && (($next==='suspenso' && $hotel['estado']==='ativo') ||
                ($next==='ativo' && $hotel['estado']==='suspenso' && $hotel['chave_banco'] && $hotel['ativado_em'])),'Esse hotel ainda não pode mudar de situação.');
            if ($next==='ativo') {
                ensure((bool)firstRow("SELECT a.id FROM assinaturas a JOIN pagamentos p ON p.assinatura_id=a.id
                    WHERE a.hotel_id=? AND a.estado='ativa' AND p.estado='confirmado' AND a.proximo_vencimento>=? FOR UPDATE",[$id,$today]),'Exige assinatura ativa, pagamento confirmado e vencimento em dia.');
            }
            queryCentral('UPDATE hoteis SET estado=? WHERE id=?',[$next,$id]);
            recordAction($action,$id,$hotel['nome'].' · '.$next);
            return 'Acesso atualizado.';
        case 'assinatura':
            $hotelId=(int)field('hotel_id');
            $hotel=firstRow("SELECT nome FROM hoteis WHERE id=? AND estado<>'cancelado' FOR UPDATE",[$hotelId]);
            ensure((bool)$hotel,'Selecione um hotel.');
            ensure(!firstRow("SELECT id FROM assinaturas WHERE hotel_id=? AND estado<>'cancelada' FOR UPDATE",[$hotelId]),'Já existe um contrato aberto para o hotel.');
            $plan=firstRow('SELECT id,mensalidade FROM planos WHERE id=? AND ativo=1',[field('plano_id')]);
            ensure((bool)$plan,'Plano indisponível.');
            $due=dateField('vencimento');
            queryCentral('INSERT INTO assinaturas(hotel_id,plano_id,valor_mensal,proximo_vencimento) VALUES (?,?,?,?)',
                [$hotelId,$plan['id'],$plan['mensalidade'],$due]);
            recordAction($action,(int)$db->lastInsertId(),'Contrato criado · '.$hotel['nome']);
            return 'Assinatura pendente. Registre o primeiro pagamento para ativá-la.';
        case 'cancelar':
            $contract=firstRow("SELECT * FROM assinaturas WHERE id=? AND estado<>'cancelada' FOR UPDATE",[$id]);
            ensure((bool)$contract,'Contrato indisponível.');
            queryCentral("UPDATE assinaturas SET estado='cancelada',fim=? WHERE id=?",[$today,$id]);
            queryCentral("UPDATE pagamentos SET estado='cancelado' WHERE assinatura_id=? AND estado='pendente'",[$id]);
            queryCentral("UPDATE hoteis SET estado='suspenso' WHERE id=? AND estado='ativo'",[$contract['hotel_id']]);
            recordAction($action,$id,'Assinatura encerrada');
            return 'Assinatura cancelada e cobranças pendentes encerradas.';
        case 'pagamento':
            $contract=firstRow("SELECT * FROM assinaturas WHERE id=? AND estado<>'cancelada' FOR UPDATE",[field('assinatura_id')]);
            ensure($contract && $contract['proximo_vencimento'],'Selecione uma assinatura com vencimento.');
            ensure(!firstRow("SELECT id FROM pagamentos WHERE assinatura_id=? AND estado='pendente' FOR UPDATE",[$contract['id']]),'Há uma cobrança pendente. Abra o pagamento existente.');
            ensure($contract['proximo_vencimento']===field('competencia'),'O vencimento mudou. Confira a assinatura.');
            queryCentral("INSERT INTO pagamentos(assinatura_id,provedor,referencia,valor,competencia) VALUES (?,'manual',?,?,?)",
                [$contract['id'],requiredField('referencia'),$contract['valor_mensal'],$contract['proximo_vencimento']]);
            $id=(int)$db->lastInsertId();
            recordAction($action,$id,'Cobrança manual · '.field('referencia'));
            return 'Cobrança registrada. Confirme somente após receber o valor.';
        case 'baixar':
            $payment=firstRow("SELECT * FROM pagamentos WHERE id=? AND provedor='manual' FOR UPDATE",[$id]);
            $next=field('estado');
            ensure($payment && (($payment['estado']==='pendente' && in_array($next,['confirmado','recusado','cancelado'],true)) ||
                ($payment['estado']==='confirmado' && $next==='estornado')),'Pagamento já processado ou controlado pelo provedor.');
            $contract=firstRow('SELECT * FROM assinaturas WHERE id=? FOR UPDATE',[$payment['assinatura_id']]);
            if ($next==='confirmado') {
                $paid=dateField('recebido');
                ensure($paid<=$today && (!$contract['inicio'] || $paid>=$contract['inicio']),'Confira a data de recebimento.');
                ensure($contract['estado']!=='cancelada' && $payment['competencia']===$contract['proximo_vencimento'],'Cobrança desatualizada.');
                queryCentral("UPDATE pagamentos SET estado='confirmado',confirmado_em=? WHERE id=?",[$paid.' '.date('H:i:s'),$id]);
                queryCentral("UPDATE assinaturas SET estado='ativa',inicio=COALESCE(inicio,?),proximo_vencimento=DATE_ADD(proximo_vencimento,INTERVAL 1 MONTH) WHERE id=?",[$paid,$contract['id']]);
            } elseif ($next==='estornado') {
                queryCentral("UPDATE pagamentos SET estado='estornado',estornado_em=NOW() WHERE id=?",[$id]);
                $latest=firstRow("SELECT id FROM pagamentos WHERE assinatura_id=? AND estado='confirmado' AND competencia>? LIMIT 1",[$contract['id'],$payment['competencia']]);
                if (!$latest && $contract['estado']!=='cancelada') {
                    queryCentral("UPDATE assinaturas SET estado='atrasada',proximo_vencimento=? WHERE id=?",[$payment['competencia'],$contract['id']]);
                    queryCentral("UPDATE pagamentos SET estado='cancelado' WHERE assinatura_id=? AND estado='pendente'",[$contract['id']]);
                }
            } else {
                queryCentral('UPDATE pagamentos SET estado=? WHERE id=?',[$next,$id]);
            }
            recordAction($action,$id,$payment['referencia'].' · '.$next);
            return 'Pagamento atualizado. Nenhuma transação bancária foi executada.';
        default: throw new DomainException('Operação inválida.');
    }
}
