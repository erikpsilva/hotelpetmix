<?php
declare(strict_types=1);
if (!defined('ROOT') || !$subdomain) exit;
require_once ROOT.'/config/forms.php';
$db=getDbConnection();
session_start();
validateHotelSession();
header('Cache-Control: no-store');
$token=$_SESSION['login_token']??=bin2hex(random_bytes(32));
$error='';
header('Referrer-Policy: no-referrer');
$reset=isset($_GET['recuperar']) ? (string)$_GET['recuperar'] : null;
if ($reset!==null && $_SERVER['REQUEST_METHOD']==='POST') {
    require_once ROOT.'/config/avisos.php';
    try {
        if (!hash_equals($token,field('csrf'))) throw new DomainException();
        if ($reset==='') {
            recuperarAcesso($db,field('email'),BASE_URL);
            $error='Se o e-mail estiver cadastrado, você receberá um link válido por 20 minutos.';
        } else {
            if (field('senha')!==field('confirmacao') || !trocarSenhaHotel($db,$reset,field('senha'))) throw new DomainException();
            unset($_SESSION['login_token']);
            header('Location: '.ADMIN_BASE_URL.'/?alterada=1',true,303);
            exit;
        }
    } catch(Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error='Confira o link e os dados ou solicite um novo link.';
    }
} else if ($_SERVER['REQUEST_METHOD']==='POST') {
    $query=$db->prepare("SELECT id,nome_completo,email,cpf,nivel_acesso,senha FROM admin_usuarios WHERE email=?");
    $query->execute([field('email')]);
    $user=$query->fetch();
    if ($user && hash_equals($token,field('csrf')) && password_verify(field('senha'),$user['senha'])) {
        session_regenerate_id(true);
        $_SESSION['hotel_versao']=hash('sha256',$user['senha']);
        unset($user['senha'],$_SESSION['login_token'],$_SESSION['hotel_token']);
        $_SESSION['usuario']=$user+['hotel'=>$subdomain];
    } else {
        $error='Confira seu e-mail e senha ou atualize a página.';
    }
}
if (!empty($_SESSION['usuario'])) {
    header('Location: '.ADMIN_BASE_URL.'/inicio',true,303);
    exit;
}
$title=$db->query('SELECT titulo FROM site WHERE id=1')->fetchColumn();
?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Entrar no painel · HotelPetMix</title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/contratar/style.css">
<script defer src="<?=BASE_URL?>/scripts/senha.js"></script>
</head><body><div class="login">
<img src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix">
<h1><?=htmlspecialchars($title)?></h1><p><?=$reset===null?'Entre no painel do seu hotel.':'Recuperar acesso ao painel'?></p>
<?php if ($error): ?><div role="alert"><?=$error?></div><?php endif ?>
<form method="post"><input type="hidden" name="csrf" value="<?=$token?>">
<?php if ($reset!==null && $reset!==''): ?>
<label>Nova senha<input name="senha" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label>Confirme a nova senha<input name="confirmacao" type="password" autocomplete="new-password" required></label>
<button class="primary">Alterar senha</button>
<?php else: ?>
<label>E-mail<input name="email" type="email" required autocomplete="username"></label>
<?php if ($reset===''): ?><button class="primary">Enviar link de recuperação</button>
<?php else: ?>
<label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
<button class="primary">Entrar no painel →</button>
<?php endif; endif ?>
</form>
<a href="<?=ADMIN_BASE_URL?>/<?=$reset===null?'?recuperar=':''?>"><?=$reset===null?'Esqueci minha senha':'Voltar ao login'?></a>
</div></body></html>
