<?php
declare(strict_types=1);

if (!defined('ROOT')) exit;
require_once ROOT.'/config/documentos.php';
require_once ROOT.'/config/asaas_contratacao.php';

function checkoutQuery(string $sql, array $params=[]): PDOStatement
{
    global $db;
    $query=$db->prepare($sql);
    $query->execute($params);
    return $query;
}

function validSlug(string $slug): bool
{
    return preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/D',$slug)===1
        && !in_array($slug,['www','admin','api','mail','app','login','ftp'],true);
}

function freeSlug(string $slug): bool
{
    global $sessionKey;
    return validSlug($slug) && !checkoutQuery(
        "SELECT id FROM hoteis WHERE subdominio=?
        UNION ALL SELECT id FROM contratacoes WHERE subdominio=? AND sessao<>?
        AND (hotel_id IS NOT NULL OR expira>NOW()) LIMIT 1",[$slug,$slug,$sessionKey]
    )->fetchColumn();
}

function validCpf(string $cpf): bool
{
    if (strlen($cpf)!==11 || count(array_unique(str_split($cpf)))===1) return false;
    for ($i=9;$i<=10;$i++) {
        $sum=0;
        for ($j=0;$j<$i;$j++) $sum+=(int)$cpf[$j]*($i+1-$j);
        if ((($sum*10)%11)%10!==(int)$cpf[$i]) return false;
    }
    return true;
}

function holdAddress(array $plan, ?array $order): void
{
    global $sessionKey,$prefs;
    ensure(!$order || !$order['hotel_id'],'Este pedido já foi pago.');
    $slug=strtolower(field('subdominio'));
    if (!hpmLocal() && asaasAmbienteAtivo($prefs)==='homologacao') {
        ensure(str_starts_with($slug,'teste-'),'Use um endereço iniciado por teste- no sandbox.');
    }
    $cpf=preg_replace('/\D/','',field('cpf'));
    $phone=preg_replace('/\D/','',field('telefone'));
    $email=mb_strtolower(field('email'));
    ensure(mb_strlen(field('hotel'))>=2 && mb_strlen(field('responsavel'))>=2,'Informe o hotel e o responsável.');
    ensure(validCpf($cpf),'Confira os dígitos do CPF do responsável.');
    ensure(telefoneValido($phone),'Informe um telefone válido com DDD.');
    ensure((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Informe um e-mail válido.');
    ensure(validSlug($slug),'Escolha outro endereço. Use letras sem acento, números e hífens internos.');
    if (!hpmLocal()) ensure(kingPermitido($slug,asaasAmbienteAtivo($prefs)),'Escolha outro endereço para o hotel.');
    ensure(freeSlug($slug),'Endereço já reservado. Tente acrescentar o nome da sua cidade.');
    $password=field('senha');
    ensure(strlen($password)>=12 && strlen($password)<=72 && $password===field('confirmacao'),
        'As senhas devem ser iguais e ter entre 12 e 72 bytes.');
    if (!hpmLocal() && asaasAmbienteAtivo($prefs)==='homologacao') {
        // Serializa as reservas de teste antes de oferecer o pagamento.
        checkoutQuery("SELECT id FROM planos WHERE codigo='completo' FOR UPDATE")->fetchColumn();
        $testes=checkoutQuery("SELECT id FROM contratacoes WHERE sessao LIKE 'test%' AND sessao<>?
            AND ((hotel_id IS NOT NULL AND criado_em>=NOW()-INTERVAL 24 HOUR)
            OR (hotel_id IS NULL AND expira>NOW())) LIMIT 5 FOR UPDATE",[$sessionKey])->fetchAll();
        ensure(count($testes)<5,'Limite de hotéis de teste atingido. Tente mais tarde ou cancele um pedido em aberto.');
    }
    $values=[$slug,field('hotel'),field('responsavel'),$email,$phone,$cpf,password_hash($password,PASSWORD_DEFAULT),$plan['id'],$plan['mensalidade'],$sessionKey];
    $prazo=(int)$prefs['prazo'];
    $set="subdominio=?,hotel=?,responsavel=?,email=?,telefone=?,cpf=?,senha_hash=?,plano_id=?,valor=?,estado='aguardando',expira=NOW()+INTERVAL $prazo MINUTE";
    if ($order) checkoutQuery("UPDATE contratacoes SET $set WHERE sessao=? AND hotel_id IS NULL",$values);
    else checkoutQuery("INSERT INTO contratacoes SET $set,sessao=?",$values);
}

function approveSimulation(array $order): void
{
    global $db;
    $maintenance=checkoutQuery("SELECT valores FROM configuracoes WHERE grupo='manutencao' FOR UPDATE")->fetchColumn();
    ensure(!$maintenance || empty(json_decode($maintenance,true)['pausa']),'Novas contratações estão pausadas.');
    $plan=checkoutQuery("SELECT mensalidade FROM planos WHERE id=? AND ativo=1 AND codigo IN ('completo','semestral','anual') AND EXISTS (SELECT 1 FROM planos p WHERE p.codigo='completo' AND p.pagamento_demo=1) FOR UPDATE",[$order['plano_id']])->fetchColumn();
    ensure($plan!==false && pagamentoDemoLocal(),'Pagamento demo indisponível.');
    ensure($plan===$order['valor'],'O plano mudou. Volte aos dados e revise o preço.');
    ensure(freeSlug($order['subdominio']),'Endereço indisponível. Volte e escolha outro.');
    checkoutQuery('INSERT INTO hoteis(nome,subdominio,responsavel,email,telefone,documento) VALUES (?,?,?,?,?,?)',
        [$order['hotel'],$order['subdominio'],$order['responsavel'],$order['email'],$order['telefone'],$order['cpf']]);
    $hotelId=$db->lastInsertId();
    $ref='simulado-'.$order['id'];
    checkoutQuery("INSERT INTO assinaturas(hotel_id,plano_id,valor_mensal,estado,inicio,proximo_vencimento,referencia_externa)
        VALUES (?,?,?,'ativa',CURDATE(),DATE_ADD(CURDATE(), INTERVAL (SELECT meses FROM planos WHERE id=?) MONTH),?)",
        [$hotelId,$order['plano_id'],$plan,$order['plano_id'],$ref]);
    $contract=$db->lastInsertId();
    checkoutQuery("INSERT INTO pagamentos(assinatura_id,provedor,referencia,valor,competencia,estado,confirmado_em)
        VALUES (?,'simulado',?,?,CURDATE(),'confirmado',NOW())",[$contract,$ref,$plan]);
    $payment=$db->lastInsertId();
    checkoutQuery("INSERT INTO eventos_pagamento(pagamento_id,provedor,evento_externo,processado_em) VALUES (?,'simulado',?,NOW())",[$payment,$ref]);
    checkoutQuery("UPDATE contratacoes SET estado='paga',hotel_id=?,pagamento_id=?,proxima_tentativa=NOW() WHERE id=?",
        [$hotelId,$payment,$order['id']]);
}

function handleCheckout(string $action): void
{
    global $db,$sessionKey,$plan,$csrf;
    ensure(hash_equals($csrf,field('csrf')),'Sessão expirada. Atualize a página.');
    $db->beginTransaction();
    $order=checkoutQuery('SELECT *, expira<=NOW() vencido FROM contratacoes WHERE sessao=? FOR UPDATE',[$sessionKey])->fetch()?:null;
    if (!empty($order['asaas_ambiente']) && !$order['hotel_id']) {
        ensure($order['asaas_ambiente']===asaasAmbienteAtivo($GLOBALS['prefs']), 'O ambiente de pagamento mudou. Confira o pedido.');
    }
    if ($action==='dados') {
        ensure(!$order || (int)field('pedido')===$order['id'],'Atualize a página para retomar o pedido.');
        ensure($plan && field('plano')===$plan['codigo'],'Escolha um plano disponível.');
        // Mudou os dados depois de gerar cobrança: cancela a assinatura no Asaas, a menos que já esteja paga.
        if (!($order && $order['asaas_assinatura'] && asaasDescartarTentativa($db,$order,true))) {
            holdAddress($plan,$order);
            checkoutQuery('UPDATE contratacoes SET asaas_cliente=NULL WHERE sessao=? AND hotel_id IS NULL',[$sessionKey]);
        }
    } else {
        ensure($order && $order['id']===(int)field('pedido'),'Pedido expirado. Comece novamente.');
        if (!$order['hotel_id']) {
            ensure(!$order['vencido'],'O prazo para pagamento terminou. Revise seus dados.');
            if (!hpmLocal() && in_array($action,['pix','cartao'],true)) {
                ensure(pedidoAutomatico((int)$order['id']) && kingDisponivel($order['subdominio'],asaasAmbienteAtivo($GLOBALS['prefs'])), 'Endereço ainda em preparação. Nenhuma cobrança foi iniciada.');
            }
            if ($action==='aprovar') approveSimulation($order);
            elseif ($action==='recusar') checkoutQuery("UPDATE contratacoes SET estado='recusada' WHERE id=?",[$order['id']]);
            elseif ($action==='pix') {
                try {
                    asaasIniciarPix($db,$order,asaasAmbienteAtivo($GLOBALS['prefs']));
                } catch (PixPendente $erro) {
                    // A assinatura já existe no Asaas. Preserve o vínculo para retomar a mesma cobrança.
                    $db->commit();
                    throw $erro;
                }
            }
            elseif ($action==='cartao') asaasPagarCartao($db,$order,[
                'titular'=>field('titular'),'numero'=>field('numero'),'validade'=>field('validade'),'cvv'=>field('cvv'),
                'cpf'=>field('cpf_titular'),'cep'=>field('cep'),'numero_endereco'=>field('numero_endereco')],$_SERVER['REMOTE_ADDR']??'',asaasAmbienteAtivo($GLOBALS['prefs']));
            elseif ($action==='trocar') { if ($order['asaas_assinatura']) asaasDescartarTentativa($db,$order); }
            elseif ($action==='cancelar') {
                if (!($order['asaas_assinatura'] && asaasDescartarTentativa($db,$order))) checkoutQuery('DELETE FROM contratacoes WHERE id=?',[$order['id']]);
            }
            else throw new DomainException('Operação inválida.');
        } elseif ($action==='retomar' && $order['estado']==='falha') {
            checkoutQuery("UPDATE contratacoes SET estado='paga',proxima_tentativa=NOW(),tentativas=0 WHERE id=?",[$order['id']]);
        } elseif ($action==='novo' && ($order['estado']==='pronta' || (!hpmLocal() && $order['asaas_ambiente']==='homologacao' && asaasAmbienteAtivo($GLOBALS['prefs'])==='homologacao'))) {
            unset($_SESSION['checkout']);
        }
    }
    $db->commit();
    header('Location: '.BASE_URL.'/contratar',true,303);
    exit;
}
