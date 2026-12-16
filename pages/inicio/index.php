<?php
declare(strict_types=1);

require_once ROOT.'/config/preferencias.php';
$db=getDbConnection();
$prefs=preferenciasPlataforma($db);
$offer=$db->query("SELECT nome,mensalidade FROM planos WHERE codigo='completo' AND ativo=1")->fetch();
$plan=$offer['mensalidade']??false;
$escape=static fn($v)=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$price=$plan===false?'Plano indisponível':'R$ '.number_format((float)$plan,2,',','.');
$checkout=BASE_URL.'/contratar';
$features = [
    ['calendar-days', 'Agenda e disponibilidade', 'Defina horários por dia da semana, inclusive plantões de 24 horas. A agenda mostra as vagas de cada espécie no período escolhido.'],
    ['tags', 'Vagas e diárias', 'Escolha os animais que você recebe, limite as vagas por espécie e defina o valor da diária para cada tipo de pet.'],
    ['address-book', 'Cadastro de tutores', 'Encontre cada cliente e todos os pets dele na mesma ficha. O formulário verifica CPF, e-mail, telefone e data de nascimento.'],
    ['paw', 'Cuidados de cada pet', 'Consulte fotos, alimentação, alergias e cuidados especiais antes da chegada. O tutor pode reutilizar a ficha na próxima reserva.'],
    ['palette', 'Site com a sua marca', 'Troque o logo, as cores, os textos e as fotos pelo painel. Divulgue serviços, horários e seu WhatsApp em um endereço próprio.'],
    ['mobile-screen-button', 'Reservas pelo celular', 'O tutor escolhe a espécie, consulta as datas disponíveis e seleciona ou cadastra o pet para fazer a reserva pelo seu site.'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HotelPetMix | Sistema de gestão para hotéis de pets</title>
    <meta name="description" content="Organize reservas, tutores e pets e tenha um site personalizado para seu hotel <?=$offer?'por '.$price.' por mês':'com o HotelPetMix'?>.">
    <link rel="stylesheet" href="./assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="./styles/style.min.css?v=<?= filemtime(ROOT . '/styles/style.min.css') ?>">
    <script defer src="./pages/inicio/home.js"></script>
</head>
<body class="sales" id="topo">
<header>
    <div class="wrap bar">
        <a href="#topo"><img class="brand" src="./images/logo.png" alt="HotelPetMix"></a>
        <nav id="links" aria-label="Principal">
            <a href="#recursos">Recursos</a>
            <a href="#agenda">Como funciona</a>
            <a href="#plano">Plano e preço</a>
            <a href="#duvidas">Dúvidas</a>
        </nav>
        <a class="btn" href="<?=$checkout?>">Contratar agora <i class="fa-solid fa-arrow-right"></i></a>
        <button id="menu" aria-label="Menu" aria-expanded="false" aria-controls="links"><i class="fa-solid fa-bars"></i></button>
    </div>
</header>
<main>
    <section class="hero wrap">
        <div>
            <span class="label"><i class="fa-solid fa-paw"></i> Gestão para hotéis de pets</span>
            <h1>Seu hotel pet<br>mais <em>organizado.</em></h1>
            <p>Controle reservas, vagas e diárias, conheça cada pet e tenha um site com a sua marca. Tudo em um só lugar.</p>
            <div class="price"><?php if ($offer): ?>Por apenas <strong><?=$price?></strong> /mês<?php else: ?>Contratações indisponíveis<?php endif ?></div>
            <div class="actions">
                <a class="btn" href="<?=$checkout?>">Contrate a plataforma <i class="fa-solid fa-arrow-right"></i></a>
                <a href="#agenda"><i class="fa-regular fa-circle-play"></i> Ver como funciona</a>
            </div>
        </div>
        <div class="art" aria-hidden="true">
            <div class="portrait"><img src="./images/hospedes.png" alt="" fetchpriority="high"></div>
            <i class="fa-solid fa-paw paw"></i>
            <svg viewBox="0 0 80 70" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"><path d="M23 58 Q-6 6 15 7 Q28 5 33 29 Q58 -9 69 13 Q79 31 23 58Z"/></svg>
            <div class="note first"><i class="fa-solid fa-check"></i><div>Reserva confirmada<small>Mel • 3 diárias</small></div></div>
            <div class="note last"><i class="fa-solid fa-calendar-days"></i><div>Agenda de hoje<small>8 hóspedes • 2 vagas</small></div></div>
        </div>
    </section>
    <section id="recursos" class="band">
        <div class="wrap">
            <span class="eyebrow">Recursos da plataforma</span>
            <h2>Do primeiro contato ao check-out</h2>
            <div class="grid">
                <?php foreach ($features as [$icon, $title, $description]): ?>
                    <article>
                        <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
                        <h3><?= $title ?></h3>
                        <p><?= $description ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <section class="wrap split" id="agenda">
        <div>
            <span class="eyebrow">Como funciona</span>
            <h2>Uma agenda para cada espécie</h2>
            <p>Você define quantos hóspedes pode receber. O tutor vê as vagas antes de criar uma conta.</p>
            <p>Experimente trocar a espécie e escolher um dia nesta demonstração.</p>
        </div>
        <div class="demo">
            <small>Exemplo de disponibilidade</small>
            <h3>Janeiro de 2027</h3>
            <div class="species">
                <button aria-pressed="true">Cachorros</button>
                <button aria-pressed="false">Gatos</button>
                <button aria-pressed="false">Coelhos</button>
            </div>
            <div class="days">
                <?php foreach (['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'] as $day): ?>
                    <span><?= $day ?></span>
                <?php endforeach; ?>
                <?php for ($date = 10; $date <= 16; $date++): ?>
                    <button><?= $date ?></button>
                <?php endfor; ?>
            </div>
            <output aria-live="polite"></output>
        </div>
    </section>
    <section id="plano">
        <div class="wrap split">
            <div>
                <span class="eyebrow">Plano mensal</span>
                <h2>Seu hotel com endereço próprio na internet</h2>
                <p>Após a confirmação do pagamento, o HotelPetMix cria automaticamente seu painel, sua agenda e seu site. Você escolhe o endereço e personaliza a página pelo painel.</p>
                <b>Exemplo · dogfeliz.hotelpetmix.com.br</b>
            </div>
            <div class="offer">
                <h3><?=$escape($offer['nome']??'Plano indisponível')?></h3>
                <?php if ($offer): ?><div class="price"><strong><?=$price?></strong> /mês</div><?php endif ?>
                <p>Site personalizado, agenda, reservas online e gestão de tutores e pets.</p>
                <a class="btn" href="<?=$checkout?>"><i class="fa-solid fa-arrow-right"></i> Contrate a plataforma</a>
                <small>Cadastre seu hotel e escolha seu endereço aqui mesmo.</small>
            </div>
        </div>
    </section>
    <section class="wrap" id="duvidas">
        <h2>Dúvidas frequentes</h2>
        <details><summary>Preciso saber programar para editar meu site?</summary><p>Não. A página já vem com um modelo pronto. Pelo painel, você inclui sua marca, escolhe cores, publica fotos e textos e informa seu WhatsApp.</p></details>
        <details><summary>Posso receber outros animais além de cães?</summary><p>Sim. Você escolhe as espécies atendidas, como gatos, coelhos ou iguanas, e configura as vagas e os preços de cada uma.</p></details>
        <details><summary>O tutor pode cadastrar mais de um pet?</summary><p>Sim. Cada pet tem uma ficha própria. Se ainda não houver uma ficha, o tutor pode criá-la durante o agendamento.</p></details>
    </section>
</main>
<footer class="wrap bar"><a href="#topo"><img class="brand" src="./images/logo.png" alt="HotelPetMix"></a><div>Um produto <?php if ($prefs['loja']): ?><a href="<?=$escape($prefs['loja'])?>"><?=$escape($prefs['empresa'])?></a><?php else: ?><?=$escape($prefs['empresa'])?><?php endif ?>
<?php if ($prefs['suporte']): ?> · <a href="mailto:<?=$escape($prefs['suporte'])?>">E-mail de suporte</a><?php endif ?>
<?php if ($prefs['whatsapp']): ?> · <a href="https://wa.me/<?=$escape($prefs['whatsapp'])?>">WhatsApp de suporte</a><?php endif ?></div></footer>
</body>
</html>
