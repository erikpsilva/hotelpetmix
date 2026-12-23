<?php
declare(strict_types=1);
if (!defined('ROOT') || !isset($db)) exit;
if (session_status()!==PHP_SESSION_ACTIVE) session_start();
$token=hash_hmac('sha256', $hotelKey.'|agenda', $_SESSION['hotel_token']??=bin2hex(random_bytes(32)));
$write=$demo;
if (!$demo) {
    $user=rows('SELECT nivel_acesso,senha FROM admin_usuarios WHERE id=?',[$_SESSION['usuario']['id']])[0]??null;
    if (!$user || !hash_equals(hash('sha256',$user['senha']),$_SESSION['hotel_versao']??'')) {
        unset($_SESSION['usuario'],$_SESSION['hotel_versao']);
        header('Location: '.ADMIN_BASE_URL.'/',true,303);
        exit;
    }
    unset($user['senha']);
    $write=$user['nivel_acesso']==='admin';
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    if (!$write || !hash_equals($token,(string)($_POST['csrf']??''))) {
        http_response_code(403);
        exit(json_encode(['error'=>'Sem permissão ou sessão expirada.']));
    }
    require __DIR__.'/save.php';
    try {
        $db->beginTransaction();
        if (field('action')==='convite') {
            $id=(int)field('id');
            ensure((bool)rows('SELECT id FROM tutores WHERE id=? AND senha_hash IS NULL FOR UPDATE',[$id]),'Conta indisponível para convite.');
            $code=bin2hex(random_bytes(16));
            rows('DELETE FROM convites_tutor WHERE tutor_id=?',[$id]);
            rows('INSERT INTO convites_tutor VALUES(?,?,NOW()+INTERVAL 24 HOUR)',[$id,hash('sha256',$code)]);
            $db->commit();
            echo json_encode(['code'=>$code]);
            exit;
        }
        saveHotel($db,$today);
        $db->commit();
        echo '{}';
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $message=$e instanceof DomainException ? $e->getMessage() : 'Confira os campos e tente novamente.';
        if ($e instanceof PDOException) {
            $message=match ($e->errorInfo[1]??0) {
                1644=>$e->errorInfo[2],
                1062=>'Cadastro duplicado ou pet já reservado neste período.',
                1451=>'Este registro possui vínculos que impedem a alteração.',
                3819=>'Dados inválidos. Confira valores, horários e formatos.',
                default=>$message
            };
        }
        http_response_code(422);
        echo json_encode(['error'=>$message]);
    }
    exit;
}
$draft=$write ? json_decode(rows('SELECT rascunho FROM site WHERE id=1')[0]['rascunho']??'null',true,16,JSON_THROW_ON_ERROR) : null;
$data=[
    'draft'=>$draft,
    'promocoes'=>rows('SELECT * FROM promocoes ORDER BY especie_id,noites'),
    'banners'=>rows('SELECT * FROM banners ORDER BY ordem,id'),
    'publicUrl'=>$publicUrl,
    'site'=>$site,'today'=>$today,'write'=>$write,'token'=>$token,'week'=>$week,
    'especies'=>$species,'horarios'=>$hours,'servicos'=>$services,'fotos'=>$photos,
    'tutores'=>rows('SELECT id,nome,cpf,email,telefone,nascimento,senha_hash IS NOT NULL AS tem_conta FROM tutores ORDER BY nome'),
    'pets'=>rows('SELECT * FROM pets ORDER BY nome'),
    'reservas'=>rows('SELECT r.*,t.nome tutor FROM reservas r JOIN tutores t ON r.tutor_id=t.id ORDER BY entrada DESC'),
    'itens'=>rows('SELECT rp.*,p.nome FROM reserva_pets rp JOIN pets p ON p.id=rp.pet_id'),
    'noites'=>rows('SELECT dia,especie_id,COUNT(*) total FROM pernoites GROUP BY dia,especie_id'),
];
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="<?=ADMIN_BASE_URL?>/pages/hotel/tema.js"></script>
<title>Painel | <?=esc($site['titulo'])?></title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=ADMIN_BASE_URL?>/pages/hotel/panel.css?v=<?=filemtime(__DIR__ . '/panel.css')?>">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/exemplo/preview.css?v=<?=filemtime(ROOT.'/pages/exemplo/preview.css')?>">
<script src="<?=BASE_URL?>/pages/exemplo/preview.js?v=<?=filemtime(ROOT.'/pages/exemplo/preview.js')?>"></script>
</head><body>
<aside><img class="logo" src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix">
<div class="hotel"><i class="fa-solid fa-house"></i><div><b><?=esc($site['titulo'])?></b><small><?=$demo?'Demonstração local':'Meu estabelecimento'?></small></div></div>
<nav></nav>
<a href="<?=esc($publicUrl)?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Ver meu site</a>
<?php if (!$demo): ?><a href="<?=ADMIN_BASE_URL?>/meusdados">Minha conta</a><a href="<?=ADMIN_BASE_URL?>/logout">Sair</a><?php endif ?>
</aside>
<main>
<header><button id="menu" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
<b id="title"></b><span class="spacer"></span>
<a class="outline" href="<?=esc($publicUrl)?>" target="_blank"><i class="fa-solid fa-globe"></i> Ver site</a>
<button class="primary" data-new="reservar"><i class="fa-solid fa-plus"></i> Nova reserva</button>
</header>
<div id="content"></div></main>
<dialog><form enctype="multipart/form-data"><div id="formBody"></div><p role="alert"></p><div class="actions"><button type="button" id="close">Voltar</button><button type="submit" id="draft" hidden>Salvar rascunho</button><button type="submit" class="primary" id="save">Salvar</button></div></form></dialog>
<script id="state" type="application/json"><?=json_encode($data, JSON_HEX_TAG|JSON_THROW_ON_ERROR)?></script>
<script src="<?=BASE_URL?>/scripts/campos.js"></script>
<script src="<?=BASE_URL?>/scripts/senha.js"></script>
<script src="<?=BASE_URL?>/scripts/modal.js"></script>
<script src="<?=ADMIN_BASE_URL?>/pages/hotel/loja.js?v=<?=filemtime(__DIR__.'/loja.js')?>"></script>
<script src="<?=ADMIN_BASE_URL?>/pages/hotel/panel.js?v=<?=filemtime(__DIR__ . '/panel.js')?>"></script>
</body></html>
