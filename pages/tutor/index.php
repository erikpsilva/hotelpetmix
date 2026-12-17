<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($account)) exit;
require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/documentos.php';
require_once ROOT.'/config/availability.php';
require __DIR__.'/actions.php';

$selected=(int)($_GET['especie']??0);
$start=(string)($_GET['entrada']??'');
$end=(string)($_GET['saida']??'');
$trip=$selected ? ['especie'=>$selected,'entrada'=>$start,'saida'=>$end] : [];
$cartKey=hash('sha256',http_build_query($trip));
$localPayment=$conta['modo']==='demo';
function pageLink(array $params=[]): string {
    global $tutorUrl,$trip;
    return esc($tutorUrl.'?'.http_build_query($trip+$params));
}
function hiddenAction(string $action): void {
    global $account;
    echo '<input type="hidden" name="csrf" value="'.esc($account['csrf']).'"><input type="hidden" name="action" value="'.esc($action).'">';
}
function petImage(array $pet): void {
    if ($pet['foto']) echo '<img class="avatar" src="?imagem='.esc($pet['foto']).'" alt="">';
    else echo '<i class="fa-solid fa-paw avatar"></i>';
}
function dayBR(string $day): string { return date('d/m/Y',strtotime($day)); }
$error='';
$notice=$account['notice']??'';
unset($account['notice']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        tutorAction();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error='Não foi possível salvar. Confira os dados e tente novamente.';
        if ($e instanceof DomainException) $error=$e->getMessage();
        if ($e instanceof PDOException) {
            $error=match($e->errorInfo[1]??0) {
                1644=>$e->errorInfo[2],
                1062=>field('action')==='cadastro'?'CPF ou e-mail já cadastrado. Entre na sua conta ou fale com o hotel.':'Um dos pets já tem reserva nesse período.',
                1451=>'Não é possível alterar a espécie de um pet com histórico de reservas.',
                default=>$error
            };
        }
        http_response_code(422);
    }
}
$quote=null;
if ($selected) {
    try { $quote=quoteStay($selected,$start,$end); }
    catch (DomainException $e) { $error=$e->getMessage(); }
}
if ($quote && $tutorId && !$error) $account['estadia']=$trip;
if (($account['estadia']['entrada']??$today)<$today) unset($account['estadia']);
$tutor=$tutorId ? rows('SELECT nome,email FROM tutores WHERE id=?',[$tutorId])[0]??null : null;
$pets=$tutor ? rows('SELECT p.*,e.nome especie FROM pets p JOIN especies e ON e.id=p.especie_id WHERE tutor_id=? ORDER BY nome',[$tutorId]) : [];
$matching=array_filter($pets,fn($p)=>$p['especie_id']===$selected);
$activate=isset($_GET['ativar']);
$register=isset($_GET['cadastro']) || ($quote && !$activate && !isset($_GET['entrar']));
$cart=$account['carrinho']??null;
if (($cart['key']??null)!==$cartKey) $cart=null;
$payment=$quote && $tutor && isset($_GET['pagamento']) && $cart && !$error;
if ($payment && (($cart['prices']??null)!==$quote['prices'] || count($cart['ids'])>$quote['free']
    || array_diff($cart['ids'],array_column($matching,'id')))) {
    $payment=false;
    $error='Os dados da hospedagem mudaram. Revise os pets e o total.';
}
$checked=$account['selecionados'][$cartKey]??(count($matching)===1?array_column($matching,'id'):[]);
if ($error && field('action')==='revisar') $checked=array_map('intval',(array)($_POST['pets']??[]));
$editing=isset($_GET['pet']) && $tutor;
$agenda=$publicUrl.($trip?'?'.http_build_query($trip):'').'#agenda';
?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Área do tutor · <?=esc($site['titulo'])?></title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/hotel/site.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/tutor/tutor.css">
</head><body style="--ink:<?=esc($site['cor_primaria']?:'#12483e')?>;--sun:<?=esc($site['cor_secundaria']?:'#ffb755')?>">
<?php if ($demo): ?><div class="notice">Demonstração local · Use apenas dados fictícios</div><?php endif ?>
<header class="wrap"><a class="brand" href="<?=esc($publicUrl)?>"><i class="fa-solid fa-paw"></i><?=esc($site['titulo'])?></a>
<a href="<?=esc($publicUrl)?>">Voltar ao site</a>
<?php if ($tutor): ?><form method="post"><?php hiddenAction('sair')?><button class="link">Sair</button></form><?php endif ?></header>
<main class="wrap">
<?php if ($notice): ?><p role="status"><?=esc($notice)?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=esc($error)?> <?php if ($trip): ?><a href="<?=esc($agenda)?>">Consultar agenda</a><?php endif ?></p><?php endif ?>
<?php if ($quote): ?>
<ol class="steps" aria-label="Etapas da reserva">
<?php foreach (['Seus dados','Pets','Pagamento'] as $i=>$label): $step=!$tutor?0:($payment?2:1); ?>
<li <?=$step===$i?'aria-current="step"':''?>><b><?=$i<$step?'✓':$i+1?></b> <?=$label?></li>
<?php endforeach ?></ol>
<section class="summary">
<div><small><i class="fa-solid fa-cart-shopping"></i> Carrinho · <?=esc($quote['animal']['nome'])?></small>
<h2><?=dayBR($start)?> → <?=dayBR($end)?></h2>
Entrada <?=$quote['windows'][0]?> · Saída <?=$quote['windows'][1]?></div>
<div><b><?=esc(resumoPreco($quote['prices']))?> por pet</b>
<p><?=$quote['days']?> <?=$quote['days']===1?'diária':'diárias'?> <?=$quote['prices']['promocao']?'· Pacote promocional':''?> · <?=$quote['free']?> vaga(s)</p>
<a href="<?=esc($agenda)?>">Alterar datas</a></div>
</section>
<?php endif ?>
<?php if (!$tutor): ?>
<div class="login">
<div class="intro"><small>Área do tutor</small>
<h1><?=$quote?'Sua estadia começa aqui.':'Seu pet, sua rotina.'?></h1>
<p><?=$quote?'Seus dados ficam salvos para as próximas estadias. Se já tem uma conta, escolha Entrar para usar seus pets cadastrados.':'Guarde os cuidados de cada pet e acompanhe suas reservas em um só lugar.'?></p>
<img src="<?=BASE_URL?>/images/hospedes.png" alt=""></div>
<section>
<div class="tabs"><a class="<?=$register?'':'on'?>" href="<?=pageLink(['entrar'=>1])?>">Entrar</a><a class="<?=$register?'on':''?>" href="<?=pageLink(['cadastro'=>1])?>">Criar conta</a></div>
<h2><?=$activate?'Primeiro acesso':($register?'Seus dados':'Boas-vindas!')?></h2>
<form method="post">
<?php hiddenAction($activate?'ativar':($register?'cadastro':'entrar')); if ($activate): ?>
<label>Código fornecido pelo hotel<input name="codigo" required maxlength="32" autocomplete="off"></label>
<?php elseif ($register): ?>
<label>Nome completo<input name="nome" autocomplete="name" required maxlength="150" value="<?=esc(field('nome'))?>"></label>
<div class="pair"><label>CPF<input name="cpf" required inputmode="numeric" maxlength="14" value="<?=esc(field('cpf'))?>"></label>
<label>Nascimento<input type="date" required name="nascimento" min="1900-01-01" max="<?=$today?>" value="<?=esc(field('nascimento'))?>"></label></div>
<label>Telefone com DDD<input name="telefone" type="tel" required autocomplete="tel" value="<?=esc(field('telefone'))?>"></label>
<?php endif ?>
<label>E-mail<input name="email" type="email" required autocomplete="email" value="<?=esc(field('email'))?>"></label>
<label>Senha<?=$register||$activate?' · mínimo de 10 caracteres':''?><input type="password" name="senha" required <?=$register||$activate?'minlength="10" maxlength="72" autocomplete="new-password"':'autocomplete="current-password"'?>></label>
<button class="btn"><?=$activate?'Ativar conta':($register?($trip?'Criar conta e continuar':'Criar conta'):'Entrar')?> →</button>
</form>
<?php if (!$activate): ?><p>Já tem ficha no hotel? <a href="<?=pageLink(['ativar'=>1])?>">Primeiro acesso</a></p><?php endif ?>
</section></div>
<?php elseif ($payment): require __DIR__.'/pagamento.php'; ?>
<?php elseif ($editing || ($quote && !$matching)): $editing=true; require __DIR__.'/pet.php'; ?>
<?php else: ?>
<?php if ($quote): ?>
<section><h2>Quem vai se hospedar?</h2>
<form method="post" id="booking" data-card="<?=$quote['prices']['cartao']?>" data-free="<?=$quote['free']?>"><?php hiddenAction('revisar')?>
<input type="hidden" name="preco_cartao" value="<?=$quote['prices']['cartao']?>"><input type="hidden" name="preco" value="<?=$quote['cents']?>">
<div class="cards"><?php foreach ($matching as $p): ?>
<label class="pet"><?php petImage($p)?><?=esc($p['nome'])?><input type="checkbox" name="pets[]" value="<?=$p['id']?>" <?=in_array($p['id'],$checked,true)?'checked':''?>></label>
<?php endforeach ?></div>
<label>Observações para o hotel<textarea name="observacoes" maxlength="2000"><?=esc($_POST['observacoes']??$cart['notes']??'')?></textarea></label>
<div class="line"><strong id="total" aria-live="polite"></strong><button class="btn">Revisar e pagar →</button></div>
</form>
<a class="outline" href="<?=pageLink(['pet'=>0])?>">+ Cadastrar pet</a></section>
<?php else: ?>
<div class="line"><div><small>Área do tutor</small><h1>Olá, <?=esc(explode(' ',$tutor['nome'])[0])?>!</h1></div><a class="btn" href="<?=esc($agenda)?>">Nova reserva →</a></div>
<?php endif ?>
<?php if (!$trip && isset($account['estadia'])): $saved=$account['estadia']; ?>
<section class="line"><div><b>Hospedagem em andamento</b><p><?=dayBR($saved['entrada'])?> → <?=dayBR($saved['saida'])?> · Ainda sem reserva</p></div>
<a class="btn" href="<?=pageLink($saved)?>">Retomar carrinho →</a>
<form method="post"><?php hiddenAction('limpar_carrinho') ?><button class="link">Limpar carrinho</button></form></section>
<?php endif ?>
<section><div class="line"><h2>Meus pets</h2><a href="<?=pageLink(['pet'=>0])?>">+ Cadastrar pet</a></div>
<?php if (!$pets): ?><p>Cadastre seu pet uma vez e use a ficha nas próximas hospedagens.</p><?php endif ?>
<div class="cards">
<?php foreach ($pets as $pet): ?>
<a class="pet" href="<?=pageLink(['pet'=>$pet['id']])?>"><?php petImage($pet)?><div><?=esc($pet['nome'])?><p><?=esc($pet['especie'])?></p></div><i class="fa-solid fa-pen"></i></a>
<?php endforeach ?></div></section>
<section><h2>Minhas reservas</h2>
<?php
$bookings=rows('SELECT r.*, GROUP_CONCAT(p.nome ORDER BY p.nome SEPARATOR ", ") nomes, COALESCE(r.total_centavos/100,SUM(i.diaria)*DATEDIFF(r.saida,r.entrada)) total
    FROM reservas r JOIN reserva_pets i ON i.reserva_id=r.id JOIN pets p ON p.id=i.pet_id
    WHERE r.tutor_id=? GROUP BY r.id ORDER BY r.id DESC',[$tutorId]);
$labels=['solicitada'=>'Aguardando confirmação','confirmada'=>'Confirmada','hospedado'=>'Em hospedagem','concluida'=>'Concluída','cancelada'=>'Cancelada'];
if (!$bookings): ?><p>Suas solicitações e estadias aparecerão aqui.</p><?php endif ?>
<?php foreach ($bookings as $r):
$bill=rows("SELECT referencia,estado FROM carteira WHERE reserva_id=? AND ambiente=?",[$r['id'],$conta['modo']])[0]??null; ?>
<div class="line reservation"><div><b>#<?=$r['id']?> · <?=esc($r['nomes'])?></b><p><?=dayBR($r['entrada'])?> a <?=dayBR($r['saida'])?> · <?=brl($r['total'])?></p></div>
<div><small><?=$labels[$r['estado']]?></small><?php if ($r['pagamento_demo_centavos']!==null): ?><p>Pagamento simulado · <?=brl($r['pagamento_demo_centavos']/100)?></p><?php endif ?>
<?php if ($bill && !$localPayment): ?><a href="<?=esc($publicUrl.'?pagar='.$bill['referencia'])?>"><?=$bill['estado']==='aberto'?'Pagar reserva':'Ver pagamento'?></a><?php endif ?>
<?php if ($r['estado']==='solicitada'): ?><form method="post" data-confirmar="Cancelar a solicitação?" data-texto="As vagas desse período serão liberadas." data-acao="Cancelar solicitação"><?php hiddenAction('cancelar')?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="link">Cancelar solicitação</button></form><?php endif ?></div>
</div><?php endforeach ?></section>
<?php endif ?>
</main>
<script src="<?=BASE_URL?>/scripts/campos.js"></script>
<script src="<?=BASE_URL?>/scripts/senha.js"></script>
<script src="<?=BASE_URL?>/scripts/modal.js"></script>
<script src="<?=BASE_URL?>/pages/tutor/tutor.js"></script>
</body></html>
