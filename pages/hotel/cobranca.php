<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($account)) exit;
require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/documentos.php';
header('Referrer-Policy: no-referrer');
$ref=(string)$_GET['pagar'];
$charge=rows('SELECT * FROM carteira WHERE referencia=? AND ambiente=? AND tipo<>?',[$ref,$conta['modo'],'saque'])[0]??null;
if (!$charge || !preg_match('/^[a-f0-9]{48}$/D',$ref)) {http_response_code(404);exit('Link não encontrado.');}
$payer=null;
if ($charge['reserva_id']) {
    $payer=rows('SELECT t.nome,t.cpf,t.email FROM reservas r JOIN tutores t ON t.id=r.tutor_id WHERE r.id=? AND r.tutor_id=?',[$charge['reserva_id'],$tutorId])[0]??null;
    if (!$payer) {http_response_code(403);exit('Entre na conta da reserva.');}
}
$isDemo=$conta['modo']==='demo';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        ensure(hash_equals($account['csrf'],field('csrf')),'Atualize a página e tente novamente.');
        $db->beginTransaction();
        $charge=rows('SELECT * FROM carteira WHERE id=? FOR UPDATE',[$charge['id']])[0];
        if ($charge['externo']) {
            sincronizarMovimento($charge);
            $db->commit();
        } else {
            ensure($charge['estado']==='aberto','Esta cobrança já foi processada.');
            $name=$payer['nome']??field('nome');
            ensure(mb_strlen($name)>=2 && mb_strlen($name)<=150,'Informe seu nome.');
            if ($isDemo) {
                $data=previsaoDemo((int)$charge['prazo_dias']);
                rows("UPDATE carteira SET estado=?,liberar_em=?,pessoa=? WHERE id=?",[$data?'pendente':'disponivel',$data,$name,$charge['id']]);
                $db->commit();
            } else {
                $cpf=$payer['cpf']??soDigitos(field('cpf'));
                $email=$payer['email']??field('email');
                ensure(cpfValido($cpf) && filter_var($email,FILTER_VALIDATE_EMAIL),'Confira o CPF e o e-mail.');
                rows("UPDATE carteira SET estado='processando',pessoa=? WHERE id=?",[$name,$charge['id']]);
                $db->commit();
                $client=apiHotel('/customers',['name'=>$name,'cpfCnpj'=>$cpf,'email'=>$email,'notificationDisabled'=>true]);
                ensure(!empty($client['id']),'Cadastro pendente de conferência.');
                $invoice=apiHotel('/payments',['customer'=>$client['id'],'billingType'=>$charge['metodo']==='pix'?'PIX':'CREDIT_CARD',
                    'description'=>$charge['descricao'],'value'=>$charge['bruto']/100,'dueDate'=>$today,'externalReference'=>$ref]);
                $url=$invoice['invoiceUrl']??'';
                ensure(!empty($invoice['id']) && preg_match('~^https://([a-z0-9-]+\.)*asaas\.com/~i',$url),'Confira a fatura no Asaas.');
                rows("UPDATE carteira SET externo=?,fatura=?,estado=IF(estado='processando','aberto',estado) WHERE id=? AND (externo IS NULL OR externo=?)",[$invoice['id'],$url,$charge['id'],$invoice['id']]);
                header('Location: '.$url,true,303);exit;
            }
        }
        header('Location: '.$publicUrl.'?pagar='.$ref,true,303);exit;
    } catch (Throwable $e) {
        if($db->inTransaction()) $db->rollBack();
        $error=$e instanceof DomainException?$e->getMessage():'Confira a situação da cobrança com o hotel.';
        $charge=rows('SELECT * FROM carteira WHERE id=?',[$charge['id']])[0];
    }
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pagamento · <?=esc($site['titulo'])?></title>
<link rel="stylesheet" href="<?=BASE_URL?>/pages/contratar/style.css"></head><body>
<div class="login"><section><small><?=esc($site['titulo'])?> · <?=esc($conta['modo'])?></small>
<h1><?=esc($charge['descricao'])?></h1><h2><?=brl($charge['bruto']/100)?> · <?=$charge['metodo']==='pix'?'Pix':'Cartão de crédito'?></h2>
<?php if ($conta['modo']===INTERNA): ?><p>Sandbox HotelPetMix · Use apenas dados fictícios. Nenhum valor real será cobrado.</p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=esc($error)?></p><?php endif ?>
<?php if ($charge['estado']==='aberto'): ?>
<form method="post"><input type="hidden" name="csrf" value="<?=esc($account['csrf'])?>">
<?php if ($charge['fatura']): ?>
<a class="primary" href="<?=esc($charge['fatura'])?>">Abrir fatura Asaas →</a><button>Já paguei · verificar</button>
<?php else: ?>
<?php if (!$payer): ?><label>Nome completo<input name="nome" required maxlength="150"></label>
<?php if (!$isDemo): ?><label>CPF<input name="cpf" required></label><label>E-mail<input type="email" name="email" required></label><?php endif; endif ?>
<p><?=$isDemo?'Simulação local sem cobrança. Use dados fictícios.':'O pagamento será finalizado na página do Asaas.'?></p>
<button class="primary"><?=$isDemo?'Simular pagamento':'Ir para o Asaas'?> →</button>
<?php endif ?></form>
<?php else: ?><p><?=esc(['disponivel'=>'Pagamento recebido','pendente'=>'Pagamento confirmado, aguardando liberação','estornado'=>'Pagamento estornado','cancelado'=>'Cobrança cancelada'][$charge['estado']]??'Em análise. Consulte o hotel.')?></p><?php endif ?>
<a href="<?=esc($payer?$tutorUrl:$publicUrl)?>">Voltar →</a></section></div></body></html>
