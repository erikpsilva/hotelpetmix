<?php
declare(strict_types=1);

if (!defined('ROOT') || $subdomain!==null || $_SERVER['HTTP_HOST']==='admin.hotelpetmix.com.br') {
    http_response_code(404);
    exit;
}
require_once ROOT.'/config/forms.php';
require __DIR__.'/checkout.php';
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
session_start();
$local=pagamentoDemoLocal();
$db=getDbConnection();
$plan=checkoutQuery("SELECT id,nome,mensalidade,pagamento_demo FROM planos WHERE ativo=1 AND codigo='completo'")->fetch();
$simulation=$local && !empty($plan['pagamento_demo']);
$_SESSION['checkout']??=['key'=>bin2hex(random_bytes(32)),'csrf'=>bin2hex(random_bytes(32))];
$sessionKey=hash('sha256',$_SESSION['checkout']['key']);
$csrf=$_SESSION['checkout']['csrf'];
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
if (isset($_GET['verificar']) && $simulation) {
    header('Content-Type: application/json');
    echo json_encode(['livre'=>freeSlug((string)$_GET['verificar'])]);
    exit;
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        ensure($local && ($simulation || in_array(field('acao'),['retomar','novo','cancelar'],true)), 'Pagamento demo indisponível.');
        handleCheckout(field('acao'));
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        $error=$exception instanceof DomainException ? $exception->getMessage() : 'Não foi possível salvar. Confira os dados e tente novamente.';
        if ($exception instanceof PDOException && ($exception->errorInfo[1]??0)===1062) $error='O endereço acabou de ser reservado. Escolha outro.';
        http_response_code(422);
    }
}
$order=checkoutQuery('SELECT id,estado,hotel,responsavel,cpf,email,telefone,subdominio,valor,hotel_id,expira FROM contratacoes
    WHERE sessao=? AND (hotel_id IS NOT NULL OR expira>NOW())',[$sessionKey])->fetch()?:null;
$step=!$order?1:($order['hotel_id']?3:((isset($_GET['editar'])||field('acao')==='dados')?1:2));
$price=number_format((float)($step===1 ? ($plan['mensalidade']??0) : $order['valor']),2,',','.');
$pending=$step===3 && $order['estado']==='paga';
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
<script defer src="<?=BASE_URL?>/pages/contratar/checkout.js"></script>
</head><body>
<header><a href="<?=BASE_URL?>/"><img src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix"></a><a href="<?=BASE_URL?>/">← Voltar ao site</a></header>
<main>
<aside>
<span>PLANO COMPLETO</span>
<h2>Seu hotel, do seu jeito.</h2>
<p class="price"><b>R$ <?=$price?></b> / mês</p>
<ul><li>Site com seu endereço e sua marca</li><li>Agenda, reservas e diárias</li><li>Cadastro de tutores e pets</li><li>Painel de gestão e financeiro</li></ul>
<img src="<?=BASE_URL?>/images/hospedes.png" alt="">
</aside>
<section>
<ol><?php foreach (['Cadastro','Pagamento','Acesso'] as $i=>$label): ?>
<li class="<?=$step>=$i+1?'on':''?>" <?=$step===$i+1?'aria-current="step"':''?>><b><?=$i+1?></b><?=$label?></li>
<?php endforeach ?></ol>
<?php if ($error): ?><p role="alert"><?=out($error)?></p><?php endif ?>
<?php if (!$local || (!$simulation && $step!==3)): ?>
<h1>Contratação indisponível</h1><p><?=$local?'Ative o pagamento demo na central em Pagamentos para testar a contratação.':'O pagamento online ainda não está habilitado neste ambiente.'?></p>
<?php elseif ($step===1): ?>
<h1>Vamos criar seu hotel</h1>
<p>Use dados fictícios nesta demonstração local. Nenhum valor será cobrado.</p>
<form method="post" action="<?=$url?>">
<?php orderForm() ?>
<label>Nome do hotel<input required name="hotel" maxlength="150" minlength="2" placeholder="Quintal Feliz" value="<?=saved('hotel')?>"></label>
<label>Seu endereço<div class="domain"><input name="subdominio" required maxlength="63" pattern="[a-z0-9][a-z0-9\-]*" placeholder="quintalfeliz" value="<?=saved('subdominio')?>"><span>.hotelpetmix.com.br</span></div></label>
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
<?php elseif ($step===2): ?>
<h1>Revise sua contratação</h1>
<p>Endereço reservado por 30 minutos, até <?=date('H:i',strtotime($order['expira']))?>.</p>
<div class="info"><h3><?=out($order['hotel'])?></h3>
<b><?=out($order['subdominio'])?>.hotelpetmix.com.br</b>
<p><?=out($order['responsavel'])?><br><?=out($order['email'])?></p>
<a href="<?=$url?>?editar=1">Editar dados</a></div>
<div class="total"><b>Mensalidade</b><strong>R$ <?=$price?></strong></div>
<p class="notice"><i class="fa-solid fa-circle-info"></i> <strong>Pagamento demo</strong> · Nenhuma cobrança real será feita.</p>
<?php if ($order['estado']==='recusada'): ?><p role="alert">Pagamento recusado na simulação. Você pode tentar novamente.</p><?php endif ?>
<form method="post"><?php orderForm() ?>
<button class="primary" name="acao" value="aprovar">Contratar · Simular R$ <?=$price?> →</button>
<div class="total"><button name="acao" value="recusar">Simular recusa</button><button name="acao" value="cancelar">Cancelar pedido</button></div>
</form>
<?php elseif ($pending): ?>
<h1>Estamos preparando seu hotel</h1>
<p>Pagamento simulado aprovado. Estamos criando seu banco de dados, o site e o acesso ao painel.</p>
<div class="info" id="waiting" role="status"><i class="fa-solid fa-paw"></i> Ativação em andamento…</div>
<a href="<?=$url?>">Atualizar andamento</a>
<?php elseif ($order['estado']==='falha'): ?>
<h1>Ativação pendente</h1><p>Seu pagamento simulado já foi registrado. Retome a criação do painel sem repetir o pagamento.</p>
<form method="post"><?php orderForm() ?><button class="primary" name="acao" value="retomar">Retomar ativação</button></form>
<?php else: $address='http://127.0.0.1:8764/h/'.$order['subdominio']; ?>
<h1>Seu hotel está pronto!</h1>
<p>O pagamento foi simulado. Use o e-mail e a senha do cadastro para entrar.</p>
<div class="info"><h3><?=out($order['hotel'])?></h3>
<b><?=out($order['email'])?></b><p>Endereço escolhido<br><?=out($order['subdominio'])?>.hotelpetmix.com.br</p>
<small>Nesta demonstração o endereço funciona localmente.</small></div>
<p>Comece por Vagas e diárias. Configure os horários e personalize a página em Meu site antes de publicar.</p>
<a class="primary" href="<?=out($address)?>/admin">Acessar meu painel →</a>
<form method="post" class="total"><?php orderForm() ?><a href="<?=out($address)?>/">Ver página local</a><button name="acao" value="novo">Contratar outro hotel</button></form>
<?php endif ?>
</section>
</main></body></html>
