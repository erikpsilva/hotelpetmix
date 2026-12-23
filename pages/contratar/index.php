<?php
declare(strict_types=1);

if (!defined('ROOT') || $subdomain!==null || $_SERVER['HTTP_HOST']==='admin.hotelpetmix.com.br') {
    http_response_code(404);
    exit;
}
require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/hospedagem.php';
require __DIR__.'/checkout.php';
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
session_start();
$local=pagamentoDemoLocal();
$db=getDbConnection();
require_once ROOT.'/config/preferencias.php';
$prefs=preferenciasPlataforma($db);
require_once ROOT.'/config/pacotes.php';
$catalog=pacotesPublicos($db);
$offers=array_filter($catalog,fn($p)=>$p['ativo']);
$requested=field('plano') ?: (is_string($_GET['plano']??null)?$_GET['plano']:'');
$plan=$requested===''?reset($offers):($offers[$requested]??false);
$simulation=$local && !$prefs['pausa'] && !empty($catalog['completo']['pagamento_demo']) && (bool)$offers;
// Com o Asaas configurado (credenciais + provedor Asaas na central), a cobrança real substitui a demo.
$sandbox = !hpmLocal() && asaasAmbienteAtivo($prefs)==='homologacao';
if ($sandbox) {
    // Na hospedagem, somente a central autenticada pode iniciar testes.
    $adminTeste = ($_SESSION['usuario']['hotel'] ?? null)===''
        && time()-($_SESSION['central_atividade']??0)<(int)$prefs['sessao']*60
        && checkoutQuery("SELECT id FROM admin_usuarios WHERE id=? AND ativo=1 AND excluido_em IS NULL AND nivel_acesso='admin'",[$_SESSION['usuario']['id']??0])->fetchColumn();
    if ($adminTeste) $prefs['pausa']=0;
}
$online=(bool)$offers && (!$sandbox || $adminTeste) && asaasDisponivel($prefs);
if ($online) $simulation=false;
$_SESSION['checkout']??=['key'=>bin2hex(random_bytes(32)),'csrf'=>bin2hex(random_bytes(32))];
$sessionKey=hash('sha256',($sandbox?'sandbox-':'').$_SESSION['checkout']['key']);
$csrf=hash_hmac('sha256',asaasAmbienteAtivo($prefs),$_SESSION['checkout']['csrf']);
$url=BASE_URL.'/contratar';
function out(mixed $s):string { return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function orderForm():void {
    global $csrf,$order;
    echo '<input type="hidden" name="csrf" value="'.out($csrf).'"><input type="hidden" name="pedido" value="'.(int)($order['id']??0).'">';
}
function saved(string $name):string {
    global $order;
    return out($_POST[$name]??$order[$name]??'');
}
if (isset($_GET['verificar']) && ($simulation || $online)) {
    header('Content-Type: application/json');
    $slug=strtolower((string)$_GET['verificar']);
    try {
        $livre=freeSlug($slug) && (hpmLocal() || kingDisponivel($slug,asaasAmbienteAtivo($prefs)));
        echo json_encode(['livre'=>$livre]);
    } catch (Throwable $e) {
        http_response_code(503);
        echo json_encode(['livre'=>false]);
    }
    exit;
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $acao=field('acao');
        ensure(($online && in_array($acao,['dados','pix','cartao','trocar','cancelar','retomar','novo'],true))
            || ($local && ($simulation || in_array($acao,['retomar','novo','cancelar'],true))),
            $online || $local ? 'Esta forma de pagamento não está disponível agora.' : 'Contratação indisponível no momento.');
        handleCheckout(field('acao'));
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        $error=$exception instanceof DomainException || $exception instanceof AsaasErro ? $exception->getMessage() : 'Não foi possível salvar. Confira os dados e tente novamente.';
        if ($exception instanceof PDOException && ($exception->errorInfo[1]??0)===1062) $error='O endereço acabou de ser reservado. Escolha outro.';
        http_response_code(422);
    }
}
$order=checkoutQuery('SELECT id,plano_id,estado,hotel,responsavel,cpf,email,telefone,subdominio,valor,hotel_id,expira,forma,asaas_ambiente,pix_copia_cola,pix_qr FROM contratacoes
    WHERE sessao=? AND (hotel_id IS NOT NULL OR expira>NOW())',[$sessionKey])->fetch()?:null;
if ($order && $order['estado']==='paga' && $online && ativarHospedagem($db,(int)$order['id'])) $order['estado']='pronta';
$step=!$order?1:($order['hotel_id']?3:((isset($_GET['editar'])||field('acao')==='dados')?1:2));
if ($order && ($step!==1 || $requested==='')) {
    $plan=array_column($catalog,null,'id')[$order['plano_id']]??false;
}
if ($step===1 && (!$plan || !$plan['ativo'])) $plan=reset($offers);
$price=number_format((float)($step===1 ? ($plan['mensalidade']??0) : $order['valor']),2,',','.');
$pending=$step===3 && $order['estado']==='paga';
// Pix aguardando: a página consulta aqui e o servidor confere a cobrança no Asaas.
if ($order && $order['asaas_ambiente'] && $order['asaas_ambiente']!==asaasAmbienteAtivo($prefs) && !$order['hotel_id']) {
    http_response_code(409);
    exit('O ambiente de pagamento mudou. Consulte o suporte antes de refazer o pagamento.');
}
if (isset($_GET['status']) && $online && $step===2 && $order['forma']==='pix') {
    header('Content-Type: application/json');
    try {
        $db->beginTransaction();
        $pago=asaasConsultarPix($db,checkoutQuery('SELECT * FROM contratacoes WHERE id=? FOR UPDATE',[$order['id']])->fetch());
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        $pago=false;
    }
    exit(json_encode(['pendente'=>!$pago]));
}
if ($pending && isset($_GET['status'])) {
    header('Content-Type: application/json');
    exit('{"pendente":true}');
}
if (isset($_GET['status'])) {
    header('Content-Type: application/json');
    exit('{"pendente":false}');
}
?>
<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contratar | HotelPetMix</title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/contratar/style.css">
<script defer src="<?=BASE_URL?>/scripts/campos.js"></script>
<script defer src="<?=BASE_URL?>/scripts/senha.js"></script>
<script defer src="<?=BASE_URL?>/pages/contratar/checkout.js"></script>
</head><body>
<header><a href="<?=BASE_URL?>/"><img src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix"></a><a href="<?=BASE_URL?>/">← Voltar ao site</a></header>
<main>
<aside>
<span id="plan-title"><?=out($plan['periodo']??'Plano indisponível')?></span>
<h2>Seu hotel, do seu jeito.</h2>
<?php if ($plan || $order): ?><p class="price" id="plan-price"><b>R$ <?=$price?></b> <?=out($plan['ciclo'])?></p><?php endif ?>
<ul><li>Site com seu endereço e sua marca</li><li>Agenda, reservas e diárias</li><li>Cadastro de tutores e pets</li><li>Painel de gestão do hotel</li></ul>
<img src="<?=BASE_URL?>/images/hospedes.png" alt="">
</aside>
<section>
<ol><?php foreach (['Cadastro','Pagamento','Acesso'] as $i=>$label): ?>
<li class="<?=$step>=$i+1?'on':''?>" <?=$step===$i+1?'aria-current="step"':''?>><b><?=$i+1?></b><?=$label?></li>
<?php endforeach ?></ol>
<?php if ($sandbox && $online): ?><p class="notice"><strong>Sandbox do Asaas</strong> · Use somente dados fictícios. Nenhum valor real será cobrado.</p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=out($error)?></p><?php endif ?>
<?php if (!$simulation && !$online && ($step!==3 || !$local)): ?>
<h1>Contratação indisponível</h1><p><?=$prefs['pausa']?out($prefs['mensagem']):($local && $plan?'Ative o pagamento demo na central em Pagamentos para testar a contratação.':'O pagamento online ainda não está habilitado neste ambiente.')?></p>
<?php elseif ($step===1): ?>
<h1>Vamos criar seu hotel</h1>
<p><?=$online?'Preencha os dados do responsável. Na próxima etapa você paga com Pix ou cartão.':'Use dados fictícios nesta demonstração local. Nenhum valor será cobrado.'?></p>
<form method="post" action="<?=$url?>">
<?php orderForm() ?>
<fieldset class="packages"><legend>Escolha seu plano</legend>
<?php foreach ($offers as $p): ?>
<label><input type="radio" required name="plano" value="<?=$p['codigo']?>" <?=$plan['id']===$p['id']?'checked':''?>>
<span><b><?=$p['periodo']?></b><small><?=$p['total']?> <?=$p['ciclo']?></small></span>
<strong><?=$p['media']?>/mês</strong></label>
<?php endforeach ?>
</fieldset>
<label>Nome do hotel<input required name="hotel" maxlength="150" minlength="2" placeholder="Quintal Feliz" value="<?=saved('hotel')?>"></label>
<label>Endereço do site (URL)<div class="domain"><input name="subdominio" required maxlength="63" pattern="[a-z0-9][a-z0-9\-]*" placeholder="quintalfeliz" value="<?=saved('subdominio')?>"><span>.hotelpetmix.com.br</span></div></label>
<small id="available" aria-live="polite">Use letras sem acento, números e hífens internos.</small>
<h3>Acesso do responsável</h3>
<label>Nome completo<input name="responsavel" required maxlength="150" autocomplete="name" value="<?=saved('responsavel')?>"></label>
<div class="pair">
<label>CPF<input name="cpf" required maxlength="14" inputmode="numeric" value="<?=saved('cpf')?>"></label>
<label>Telefone com DDD<input type="tel" name="telefone" required maxlength="20" value="<?=saved('telefone')?>"></label>
</div>
<label>E-mail para entrar no painel<input type="email" name="email" required maxlength="254" autocomplete="email" value="<?=saved('email')?>"></label>
<div class="pair">
<label>Crie uma senha<input type="password" name="senha" autocomplete="new-password" required minlength="12" maxlength="72"></label>
<label>Repita a senha<input type="password" name="confirmacao" autocomplete="new-password" required minlength="12" maxlength="72"></label>
</div>
<small>Use pelo menos 12 caracteres. Guarde a senha para acessar o painel.</small>
<button class="primary" name="acao" value="dados">Revisar contratação →</button>
</form>
<?php elseif ($step===2 && $online): ?>
<h1>Pagamento</h1>
<p>Endereço reservado até <?=date('d/m \à\s H:i',strtotime($order['expira']))?>.</p>
<div class="info"><h3><?=out($order['hotel'])?></h3>
<b><?=out($order['subdominio'])?>.hotelpetmix.com.br</b>
<p><?=out($order['responsavel'])?><br><?=out($order['email'])?></p>
<a href="<?=$url?>?editar=1">Editar dados</a></div>
<div class="total"><b><?=$plan['periodo']?> · <?=$plan['meses']===1?'1 mês':$plan['meses'].' meses'?></b><strong>R$ <?=$price?></strong></div>
<?php if (($order['asaas_ambiente']??asaasAmbienteAtivo($prefs))==='homologacao'): ?><p class="notice"><i class="fa-solid fa-flask"></i> <strong>Homologação</strong> · Sandbox do Asaas. Nenhuma cobrança real será feita.</p><?php endif ?>
<?php if ($order['forma']==='pix' && $order['pix_copia_cola']): ?>
<div class="pix" id="waiting" role="status">
<?php if ($order['pix_qr']): ?><img alt="QR Code do Pix" src="data:image/png;base64,<?=out($order['pix_qr'])?>"><?php endif ?>
<label>Pix copia e cola<textarea readonly id="pixCode" rows="3"><?=out($order['pix_copia_cola'])?></textarea></label>
<button type="button" class="copy" data-copy="#pixCode"><i class="fa-regular fa-copy"></i> Copiar código</button>
<p><i class="fa-solid fa-spinner fa-spin"></i> Aguardando o pagamento. A confirmação aparece aqui automaticamente.</p>
</div>
<form method="post"><?php orderForm() ?><div class="total"><button name="acao" value="trocar">Pagar com cartão</button><button name="acao" value="cancelar">Cancelar pedido</button></div></form>
<?php else: $cardTab=field('acao')==='cartao'; ?>
<div class="metodos">
<input type="radio" name="metodo" id="metodoPix" <?=$cardTab?'':'checked'?>><label for="metodoPix"><i class="fa-brands fa-pix"></i> Pix</label>
<input type="radio" name="metodo" id="metodoCartao" <?=$cardTab?'checked':''?>><label for="metodoCartao"><i class="fa-regular fa-credit-card"></i> Cartão de crédito</label>
<div class="painel painel-pix">
<p>Gere o QR Code e pague pelo app do seu banco. A confirmação é automática e o seu hotel é criado em seguida.</p>
<form method="post"><?php orderForm() ?><button class="primary" name="acao" value="pix">Gerar Pix de R$ <?=$price?> →</button></form>
<small>A renovação por Pix ocorre <?=$plan['meses']===1?'todo mês':$plan['ciclo']?>. E-mail de cobrança · <?=out($order['email'])?>.</small>
</div>
<div class="painel painel-cartao">
<form method="post"><?php orderForm() ?>
<label>Nome impresso no cartão<input name="titular" required maxlength="100" autocomplete="cc-name"></label>
<label>Número do cartão<input name="numero" data-campo="cartao" required autocomplete="cc-number"></label>
<div class="pair"><label>Validade<input name="validade" data-campo="validade" required placeholder="MM/AA" autocomplete="cc-exp"></label>
<label>Código de segurança<input name="cvv" data-campo="cvv" required autocomplete="cc-csc"></label></div>
<label>CPF ou CNPJ do titular<input name="cpf_titular" data-campo="documento" required value="<?=out($order['cpf'])?>"></label>
<div class="pair"><label>CEP da fatura<input name="cep" required autocomplete="postal-code"></label>
<label>Número do endereço<input name="numero_endereco" required maxlength="10"></label></div>
<button class="primary" name="acao" value="cartao">Pagar R$ <?=$price?> no cartão →</button>
<small><i class="fa-solid fa-lock"></i> Cobrança recorrente <?=$plan['ciclo']?> neste cartão. Os dados seguem direto para o Asaas e não ficam guardados no HotelPetMix.</small>
</form>
</div>
</div>
<form method="post"><?php orderForm() ?><div class="total"><span></span><button name="acao" value="cancelar">Cancelar pedido</button></div></form>
<?php endif ?>
<?php elseif ($step===2): ?>
<h1>Revise sua contratação</h1>
<p>Endereço reservado até <?=date('H:i',strtotime($order['expira']))?>.</p>
<div class="info"><h3><?=out($order['hotel'])?></h3>
<b><?=out($order['subdominio'])?>.hotelpetmix.com.br</b>
<p><?=out($order['responsavel'])?><br><?=out($order['email'])?></p>
<a href="<?=$url?>?editar=1">Editar dados</a></div>
<div class="total"><b><?=$plan['periodo']?> · <?=$plan['meses']===1?'1 mês':$plan['meses'].' meses'?></b><strong>R$ <?=$price?></strong></div>
<p class="notice"><i class="fa-solid fa-circle-info"></i> <strong>Pagamento demo</strong> · Nenhuma cobrança real será feita.</p>
<?php if ($order['estado']==='recusada'): ?><p role="alert">Pagamento recusado na simulação. Você pode tentar novamente.</p><?php endif ?>
<form method="post"><?php orderForm() ?>
<button class="primary" name="acao" value="aprovar">Contratar · Simular R$ <?=$price?> →</button>
<div class="total"><button name="acao" value="recusar">Simular recusa</button><button name="acao" value="cancelar">Cancelar pedido</button></div>
</form>
<?php elseif ($sandbox && !pedidoAutomatico((int)$order['id']) && $order['estado']!=='pronta' && $order['asaas_ambiente']==='homologacao' && $order['hotel_id']): ?>
<h1>Pagamento de teste confirmado</h1><p>O Asaas confirmou o pagamento no sandbox. Nenhum hotel de produção será liberado.</p>
<form method="post"><?php orderForm() ?><button class="primary" name="acao" value="novo">Novo teste</button></form>
<?php elseif ($pending): ?>
<h1>Estamos preparando seu hotel</h1>
<p><?=$order['forma']?'Pagamento aprovado.':'Pagamento simulado aprovado.'?> Estamos preparando o banco, o site e o certificado HTTPS. Você pode fechar esta página. Não é necessário pagar novamente.</p>
<div class="info" id="waiting" role="status"><i class="fa-solid fa-paw"></i> Ativação em andamento…</div>
<a href="<?=$url?>">Atualizar andamento</a>
<?php elseif ($order['estado']==='falha'): ?>
<h1>Ativação pendente</h1><p>Seu pagamento<?=$order['forma']?'':' simulado'?> já foi registrado. Retome a criação do painel sem repetir o pagamento.</p>
<form method="post"><?php orderForm() ?><button class="primary" name="acao" value="retomar">Retomar ativação</button></form>
<?php else: $address=$local?'http://127.0.0.1:8764/h/'.$order['subdominio']:'https://'.$order['subdominio'].'.hotelpetmix.com.br'; ?>
<h1><?=$sandbox?'Seu hotel de teste está pronto!':'Seu hotel está pronto!'?></h1>
<p><?=$order['forma']?'Pagamento confirmado.':'O pagamento foi simulado.'?> Use o e-mail e a senha do cadastro para entrar.</p>
<div class="info"><h3><?=out($order['hotel'])?></h3>
<b><?=out($order['email'])?></b><p>Endereço escolhido<br><?=out($order['subdominio'])?>.hotelpetmix.com.br</p>
<?php if ($local): ?><small>Neste ambiente local o endereço funciona em 127.0.0.1:8764/h/<?=out($order['subdominio'])?>.</small><?php endif ?></div>
<p>Comece por Vagas e diárias. Configure os horários e personalize a página em Meu site antes de publicar.</p>
<a class="primary" href="<?=out($address)?>/admin">Acessar meu painel →</a>
<form method="post" class="total"><?php orderForm() ?><a href="<?=out($address)?>/">Ver minha página</a><button name="acao" value="novo">Contratar outro hotel</button></form>
<?php endif ?>
</section>
</main></body></html>
