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
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $query=$db->prepare("SELECT id,nome_completo,email,cpf,nivel_acesso,senha FROM admin_usuarios WHERE email=?");
    $query->execute([field('email')]);
    $user=$query->fetch();
    if ($user && hash_equals($token,field('csrf')) && password_verify(field('senha'),$user['senha'])) {
        session_regenerate_id(true);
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
<h1><?=htmlspecialchars($title)?></h1><p>Entre no painel do seu hotel.</p>
<?php if ($error): ?><div role="alert"><?=$error?></div><?php endif ?>
<form method="post"><input type="hidden" name="csrf" value="<?=$token?>">
<label>E-mail<input name="email" type="email" required autocomplete="username"></label>
<label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
<button class="primary">Entrar no painel →</button></form>
</div></body></html>
