<?php
declare(strict_types=1);
if (!defined('ROOT') || $subdomain!==null || $_SERVER['HTTP_HOST']==='admin.hotelpetmix.com.br') {
    http_response_code(404);
    exit;
}
header('X-Frame-Options: SAMEORIGIN');
if (($route[1]??'')==='site') {
    // Dados fictícios, sem sessão, credenciais ou conexão com bancos de hotéis.
    $example=true;
    $demo=$preview=false;
    $publicUrl=BASE_URL.'/exemplo/site';
    $tutorUrl='#agenda';
    $site=['titulo'=>'Quintal Feliz','apresentacao'=>'Um quintal para correr, cantinhos para descansar e companhia o dia todo. Recebemos cães e gatos com carinho, no ritmo de cada um.',
        'endereco'=>'Vila Mariana, São Paulo','logo'=>null,'whatsapp'=>null,'cor_primaria'=>'#12483e','cor_secundaria'=>'#ffb755'];
    $photos=[];
    $species=[
        1=>['id'=>1,'nome'=>'Cachorro','diaria'=>100,'vagas'=>8,'atende'=>1],
        2=>['id'=>2,'nome'=>'Gato','diaria'=>75,'vagas'=>4,'atende'=>1]
    ];
    $services=[
        ['ativo'=>1,'nome'=>'Hospedagem','descricao'=>'Uma noite de descanso com passeios e brincadeiras durante o dia.','preco'=>100],
        ['ativo'=>1,'nome'=>'Creche','descricao'=>'Um dia de atividades em pequenos grupos, com pausas para o descanso.','preco'=>55],
        ['ativo'=>1,'nome'=>'Banho de despedida','descricao'=>'Banho e escovação antes da volta para casa.','preco'=>45]
    ];
    date_default_timezone_set('America/Sao_Paulo');
    $today=date('Y-m-d');
    $week=['Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'];
    $hours=array_map(fn($day)=>['dia_semana'=>$day,'modo'=>'horario','abertura'=>'08:00:00','fechamento'=>'19:00:00'],range(1,7));
    function esc($value):string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
    function brl($value):string { return 'R$ '.number_format($value,2,',','.'); }
    require ROOT.'/pages/hotel/index.php';
    exit;
}
?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Veja como fica o site do seu hotel | HotelPetMix</title>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?=BASE_URL?>/pages/exemplo/preview.css?v=<?=filemtime(__DIR__.'/preview.css')?>">
</head><body class="showroom">
<header><a href="<?=BASE_URL?>/"><img src="<?=BASE_URL?>/images/logo.png" alt="HotelPetMix"></a>
<a href="<?=BASE_URL?>/#plano">Ver planos <i class="fa-solid fa-arrow-right"></i></a></header>
<main class="studio">
<div class="settings">
<small>INCLUÍDO EM TODOS OS PLANOS</small>
<h1>Seu hotel, sua marca.</h1>
<p>Experimente sua logo e suas cores no site que você recebe ao contratar o HotelPetMix.</p>
<label>Nome do hotel<input name="titulo" maxlength="160" value="Quintal Feliz"></label>
<label>Sua logomarca<input name="logo" type="file" accept="image/jpeg,image/png,image/webp"></label>
<div class="paints"><label>Principal<input type="color" name="cor_primaria" value="#12483e"></label>
<label>Destaque<input type="color" name="cor_secundaria" value="#ffb755"></label></div>
<div class="presets"></div>
<button type="button" class="restore">Restaurar exemplo</button>
<p class="hint">A imagem fica só neste navegador. A agenda é fictícia e não aceita reservas.</p>
</div>
<div class="viewer"></div>
</main>
<script src="<?=BASE_URL?>/pages/exemplo/preview.js?v=<?=filemtime(__DIR__.'/preview.js')?>"></script>
<script>montarPrevia(document.querySelector('.studio'), '<?=BASE_URL?>/exemplo/site', true)</script>
</body></html>
