<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($panel) || $subdomain!==null) { http_response_code(404); exit; }

require_once ROOT.'/config/forms.php';
require_once ROOT.'/config/preferencias.php';
require __DIR__.'/preferencias.php';
require __DIR__.'/actions.php';
require __DIR__.'/administradores_acoes.php';
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
date_default_timezone_set('America/Sao_Paulo');
session_start();
validateHotelSession();
$db=getDbConnection();
$prefs=preferenciasPlataforma($db);
if (isset($_SESSION['central_atividade']) && time()-$_SESSION['central_atividade'] >= $prefs['sessao']*60) {
    unset($_SESSION['usuario'],$_SESSION['central_token'],$_SESSION['central_atividade']);
    $_SESSION['central_flash']='Sessão expirada. Entre novamente.';
}
$today=date('Y-m-d');
$token=$_SESSION['central_token']??=bin2hex(random_bytes(32));
$url=ADMIN_BASE_URL.'/central';
// Inativo ou excluído perde o acesso já na próxima página.
$admin=firstRow("SELECT id,nome_completo FROM admin_usuarios WHERE id=? AND nivel_acesso='admin' AND ativo=1 AND excluido_em IS NULL",[$_SESSION['usuario']['id']??0]);
if ($admin) $_SESSION['central_atividade']=time();
$setup=hpmLocal() && !$admin && PHP_SAPI==='cli-server' && $_SERVER['REMOTE_ADDR']==='127.0.0.1'
    && $_SERVER['HTTP_HOST']==='127.0.0.1:8764' && !firstRow("SELECT id FROM admin_usuarios WHERE nivel_acesso='admin' LIMIT 1");
$pages=['inicio'=>['Visão geral','house'],'hoteis'=>['Hotéis','hotel'],'assinaturas'=>['Assinaturas','file-contract'],
    'pagamentos'=>['Pagamentos','credit-card'],'faturamento'=>['Faturamento','chart-column'],'historico'=>['Histórico','clock-rotate-left'],
    'administradores'=>['Administradores','user-shield'],'configuracoes'=>['Configurações','gear'],'meusdados'=>['Meus dados','id-card']];
$groups=gruposConfiguracao();
$tab=is_string($_GET['aba']??null) && isset($groups[$_GET['aba']]) ? $_GET['aba'] : 'geral';
$page=(string)($_GET['secao']??'inicio');
if (!isset($pages[$page])) $page='inicio';
$month=(string)($_GET['mes']??'');
if (!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$month)) $month=date('Y-m');
$start=$month.'-01';
$end=date('Y-m-d',strtotime("$start +1 month"));
function h(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function reais($v): string { return 'R$ '.number_format((float)$v,2,',','.'); }
function dataBR($v): string { return $v?date('d/m/Y',strtotime($v)):'—'; }
function linkTo(string $section): string {
    global $url,$month;
    return $url.'?secao='.$section.'&mes='.$month;
}
function fields(string $action,int $id=0): void {
    global $token;
    echo '<input type="hidden" name="csrf" value="'.$token.'"><input type="hidden" name="acao" value="'.$action.'"><input type="hidden" name="id" value="'.$id.'">';
}
function badge(string $state): string {
    return '<span class="tag '.h($state).'">'.h(ucfirst($state)).'</span>';
}
$error='';
$message=$_SESSION['central_flash']??'';
unset($_SESSION['central_flash']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        ensure(hash_equals($token,field('csrf')),'Sessão expirada. Atualize a página.');
        if (!$admin) {
            authenticateCentral($setup);
            header('Location: '.$url,true,303);
            exit;
        }
        $db->beginTransaction();
        $message=saveCentral(field('acao'));
        $db->commit();
        $_SESSION['central_flash']=$message;
        header('Location: '.linkTo($page).($page==='configuracoes'?'&aba='.$tab:''),true,303);
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error=$e instanceof DomainException?$e->getMessage():'Não foi possível concluir. Confira os dados informados.';
        if ($e instanceof PDOException && ($e->errorInfo[1]??0)===1062) $error='Registro duplicado. Verifique o endereço, o contrato ou a referência.';
        http_response_code(422);
    }
}
if ($admin) {
    $activationQueue=[];
    if (!hpmLocal() && $_SERVER['REQUEST_METHOD']==='GET' && $page==='inicio') {
        require_once ROOT.'/config/hospedagem.php';
        $jobs=queryCentral("SELECT id,subdominio FROM contratacoes WHERE estado='paga' AND asaas_ambiente=? ORDER BY COALESCE(proxima_tentativa,NOW()),id",[$prefs['ambiente']])->fetchAll();
        $checked=false;
        foreach ($jobs as $job) {
            if (!pedidoAutomatico((int)$job['id'])) continue;
            if (!$checked) {
                $checked=true;
                queryCentral("UPDATE contratacoes SET proxima_tentativa=NOW() WHERE id=? AND estado='paga'",[$job['id']]);
                if (ativarHospedagem($db,(int)$job['id'])) continue;
            }
            $activationQueue[]=$job['subdominio'];
        }
    }
    $hotels=queryCentral("SELECT h.id,h.nome,h.responsavel,h.subdominio,h.email,h.telefone,h.documento,h.estado,a.id contrato,a.estado assinatura,c.estado implantacao FROM hoteis h LEFT JOIN contratacoes c ON c.hotel_id=h.id LEFT JOIN assinaturas a ON a.hotel_id=h.id AND a.estado<>'cancelada' ORDER BY h.nome")->fetchAll();
    $contracts=queryCentral("SELECT a.*,h.nome,p.nome plano,p.meses, EXISTS(SELECT 1 FROM pagamentos pg WHERE pg.assinatura_id=a.id AND pg.provedor IN ('simulado','asaas-homologacao')) simulado FROM assinaturas a JOIN hoteis h ON h.id=a.hotel_id JOIN planos p ON p.id=a.plano_id ORDER BY a.estado='cancelada',a.proximo_vencimento")->fetchAll();
    $payments=queryCentral("SELECT p.*,a.hotel_id,h.nome FROM pagamentos p JOIN assinaturas a ON a.id=p.assinatura_id JOIN hoteis h ON h.id=a.hotel_id ORDER BY p.id DESC")->fetchAll();
    $cash=queryCentral("SELECT data_mov,nome,referencia,tipo,valor FROM (
        SELECT confirmado_em data_mov,h.nome,p.referencia,'Recebimento' tipo,p.valor
        FROM pagamentos p JOIN assinaturas a ON a.id=p.assinatura_id JOIN hoteis h ON h.id=a.hotel_id
        WHERE p.provedor NOT IN ('simulado','asaas-homologacao') AND p.estado IN ('confirmado','estornado') AND confirmado_em>=? AND confirmado_em<?
        UNION ALL SELECT estornado_em,h.nome,p.referencia,'Estorno',-p.valor
        FROM pagamentos p JOIN assinaturas a ON a.id=p.assinatura_id JOIN hoteis h ON h.id=a.hotel_id
        WHERE p.provedor NOT IN ('simulado','asaas-homologacao') AND p.estado='estornado' AND estornado_em>=? AND estornado_em<?
        ) movimentos ORDER BY data_mov DESC",[$start,$end,$start,$end])->fetchAll();
    if ($page==='faturamento' && isset($_GET['csv'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=hotelpetmix-$month.csv");
        $out=fopen('php://output','w');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['Data','Hotel','Referência','Movimento','Valor em reais'],';','"','');
        foreach ($cash as $r) {
            $safe=fn($value)=>preg_match('/^[\s]*[=+@-]/',$value)?"'".$value:$value;
            fputcsv($out,[dataBR($r['data_mov']),$safe($r['nome']),$safe($r['referencia']),$r['tipo'],number_format((float)$r['valor'],2,',','')],';','"','');
        }
        exit;
    }
}
?>
<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Central HotelPetMix · <?=h($pages[$page][0])?></title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=ADMIN_BASE_URL?>/pages/hotel/panel.css">
<link rel="stylesheet" href="<?=ADMIN_BASE_URL?>/pages/central/central.css">
<script defer src="<?=BASE_URL?>/scripts/senha.js"></script>
</head><body>
<?php if (!$admin): ?>
<div class="gate">
<img class="logo" src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix">
<section>
<small>ADMINISTRAÇÃO DA PLATAFORMA</small>
<h1><?=$setup?'Primeiro acesso':'Entrar na central'?></h1>
<?php if ($setup): ?><p>Crie sua conta de administrador geral. Esta etapa fica disponível apenas neste computador, enquanto não houver administrador.</p><?php endif ?>
<?php if ($message): ?><p><?=h($message)?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<form method="post"><?php fields('entrar')?>
<?php if ($setup): ?>
<label>Nome completo<input name="nome" required maxlength="150" autocomplete="name" value="<?=h(field('nome'))?>"></label>
<label>CPF<input name="cpf" inputmode="numeric" required maxlength="14" value="<?=h(field('cpf'))?>"></label>
<?php endif ?>
<label>E-mail<input name="email" required type="email" autocomplete="username" value="<?=h(field('email'))?>"></label>
<label>Senha<?=$setup?' · mínimo de 12 caracteres':''?><input type="password" required name="senha" autocomplete="<?=$setup?'new-password':'current-password'?>" <?=$setup?'minlength="12"':''?>></label>
<?php if ($setup): ?><label>Repita a senha<input type="password" required name="confirmar" autocomplete="new-password"></label><?php endif ?>
<button class="primary"><?=$setup?'Criar conta e entrar':'Entrar na central'?> →</button>
</form></section></div>
<?php else: ?>
<aside>
<img class="logo" src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix">
<div class="hotel"><i class="fa-solid fa-shield-halved"></i><div><b>Central da plataforma</b><small><?=h($prefs['empresa'])?></small></div></div>
<nav><?php foreach ($pages as $key=>[$label,$icon]): if ($key==='meusdados') continue; ?>
<a class="<?=$page===$key?'active':''?>" href="<?=h(linkTo($key))?>"><i class="fa-solid fa-<?=$icon?>"></i><?=$label?></a>
<?php endforeach ?></nav>
<a class="identity<?=$page==='meusdados'?' active':''?>" href="<?=h(linkTo('meusdados'))?>" title="Ver e editar meus dados"><b><?=h($admin['nome_completo'])?></b><small>Administrador geral · Meus dados</small></a>
<a href="<?=ADMIN_BASE_URL?>/logout"><i class="fa-solid fa-arrow-right-from-bracket"></i>Sair</a>
</aside>
<main>
<header><button id="menu" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
<b id="title"><?=$pages[$page][0]?></b><span class="spacer"></span>
<?php if (in_array($page,['inicio','faturamento'])): ?>
<form method="get"><input type="hidden" name="secao" value="<?=$page?>"><input type="month" aria-label="Mês de referência" name="mes" value="<?=$month?>" onchange="this.form.submit()"></form>
<?php endif ?>
<?php if ($page==='administradores'): ?><button class="primary" data-open="administrador">+ Novo administrador</button>
<?php elseif ($page!=='meusdados'): ?><button class="primary" data-open="hotel">+ Novo hotel</button><?php endif ?></header>
<div id="content">
<?php if ($error): ?><div role="alert"><?=h($error)?></div><?php endif ?>
<?php if ($message): ?><div role="status"><?=h($message)?></div><?php endif ?>
<?php require __DIR__.'/'.(['configuracoes'=>'configuracoes','administradores'=>'administradores','meusdados'=>'meusdados'][$page]??'views').'.php'; ?>
</div></main>
<?php require __DIR__.'/dialogs.php'; ?>
<script src="<?=BASE_URL?>/scripts/campos.js"></script>
<script src="<?=BASE_URL?>/scripts/modal.js"></script>
<script src="<?=ADMIN_BASE_URL?>/pages/central/central.js"></script>
<?php endif ?>
</body></html>
