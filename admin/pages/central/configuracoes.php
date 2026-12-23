<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;

require_once __DIR__.'/campos_configuracoes.php';
require_once ROOT.'/config/asaas_contratacao.php';
[$heading,$icon,$intro]=$groups[$tab];
$draft=in_array($tab,['emails','backups'],true);
?>
<div class="prefs">
<form class="pref-select" method="get"><input type="hidden" name="secao" value="configuracoes"><input type="hidden" name="mes" value="<?=$month?>">
<label>Configurações<select name="aba" onchange="this.form.submit()">
<?php foreach ($groups as $key=>[$label]): ?><option value="<?=$key?>" <?=$key===$tab?'selected':''?>><?=h($label)?></option><?php endforeach ?>
</select></label></form>
<div class="pref-menu" role="navigation" aria-label="Configurações da plataforma">
<?php foreach ($groups as $key=>[$label,$symbol]): ?>
<a href="<?=h(linkTo('configuracoes').'&aba='.$key)?>" <?=$key===$tab?'aria-current="page"':''?>>
<i class="fa-solid fa-<?=$symbol?>" aria-hidden="true"></i><?=h($label)?></a>
<?php endforeach ?>
</div>
<section class="pref-body">
<div class="pref-top"><i class="fa-solid fa-<?=$icon?>" aria-hidden="true"></i>
<div><small>HOTELPETMIX · PLATAFORMA</small><h1><?=h($heading)?></h1></div></div>
<p><?=h($intro)?></p>
<?php if ($tab==='planos'):
    foreach (queryCentral("SELECT * FROM planos ORDER BY codigo='completo' DESC,nome") as $item) planoForm($item);
    planoForm([]);
else:
    if ($tab==='metodos'):
        $demoOn=(bool)queryCentral("SELECT pagamento_demo FROM planos WHERE codigo='completo'")->fetchColumn(); ?>
        <?php $ambAtivo=asaasAmbienteAtivo($prefs); $credenciais=asaasCredenciais(); $asaasLigado=$prefs['gateway']==='Asaas'; ?>
        <div class="pref-asaas">
        <div class="pref-asaas-top"><div><b>Asaas · Pix e cartão</b>
        <small><?=$asaasLigado?'Asaas selecionado. Confira abaixo o ambiente e a disponibilidade.':'Desligado. Escolha Asaas em “Provedor de pagamento” abaixo e salve.'?></small></div>
        <span class="pref-badge pref-badge-<?=$ambAtivo?>"><?=h(ASAAS_AMBIENTES[$ambAtivo]['nome'])?></span></div>
        <?php if ($ambAtivo==='homologacao' && !hpmLocal()): ?>
        <p>Sandbox restrito à central. Use dados fictícios e um subdomínio iniciado por teste-.</p>
        <?php if ($asaasLigado && strlen(asaasConfig($ambAtivo)['webhook_token']??'')>=16): ?><a href="<?=h(BASE_URL)?>/contratar">Testar contratação</a><?php else: ?><p>Configure a chave e o webhook do sandbox para testar.</p><?php endif ?>
        <?php elseif (!empty($prefs['pausa'])): ?><p>As novas contratações estão pausadas em Manutenção e migrações.</p><?php endif ?>
        <div class="pref-amb">
        <?php foreach (ASAAS_AMBIENTES as $chave=>$info): $c=$credenciais[$chave]; $ok=$c['key']!==''; ?>
        <form method="post" class="pref-amb-item<?=$chave===$ambAtivo?' on':''?>"><?php fields('asaas_ambiente') ?>
        <b><?=h($info['nome'])?></b>
        <small><?=$chave==='homologacao'?'Sandbox do Asaas. Nenhum dinheiro real e fora do faturamento.':'Cobrança real no cartão e no Pix dos clientes.'?></small>
        <ul>
        <li class="<?=$ok?'ok':'falta'?>"><i class="fa-solid fa-<?=$ok?'circle-check':'circle-xmark'?>"></i> Chave de API · <?=$ok?'configurada':h($c['erro'])?></li>
        <li class="<?=strlen($c['webhook_token'])>=16?'ok':'falta'?>"><i class="fa-solid fa-<?=strlen($c['webhook_token'])>=16?'circle-check':'circle-xmark'?>"></i> Token do webhook · <?=strlen($c['webhook_token'])>=16?'configurado':'não cadastrado'?></li>
        </ul>
        <?php if ($chave===$ambAtivo): ?><em><i class="fa-solid fa-check"></i> <?=$chave==='homologacao'?'Sandbox ativo':'Produção ativa'?></em>
        <?php else: ?><button name="ambiente" value="<?=$chave?>" <?=$chave==='producao'?'data-confirmar="Ativar a produção?" data-texto="As próximas contratações serão cobradas de verdade no cartão e no Pix." data-acao="Ativar produção"':''?> <?=$chave==='producao'&&(!$ok||strlen($c['webhook_token'])<16)?'disabled':''?>><?=$chave==='homologacao'?'Ativar sandbox':'Desativar sandbox e usar produção'?></button><?php endif ?>
        </form>
        <?php endforeach ?>
        </div>
        <small>As chaves ficam só no servidor, em <code>hotelpetmix-runtime/secrets/asaas.json</code>, nunca no painel ou no Git. Webhook nas duas contas do Asaas: <code>https://hotelpetmix.com.br/asaas/webhook</code>. A seleção vale para novas assinaturas e carteiras. Sem credenciais próprias do ambiente selecionado, o hotel fica sem pagamentos online. Os saldos são separados.</small>
        </div>
        <div class="pref-info"><b>Cobrança manual</b><a href="<?=h(linkTo('pagamentos'))?>">Abrir pagamentos →</a></div>
        <?php if (pagamentoDemoLocal()): ?>
        <form method="post" class="pref-info"><?php fields('pagamento_demo') ?>
        <div><b>Pagamento demo · <?=$demoOn?'Ativo':'Inativo'?></b><small>Somente local. Cria um hotel sem cobrar.</small></div>
        <button name="ativo" value="<?=$demoOn?'0':'1'?>"><?=$demoOn?'Desativar':'Ativar'?> demo</button></form>
        <?php endif ?>
    <?php endif ?>
    <form method="post"><?php fields('configuracoes') ?><input type="hidden" name="grupo" value="<?=$tab?>">
    <?php if ($draft): ?><div class="pref-warn"><b>Automação pendente</b><br><?=$tab==='emails'?'O envio de e-mails ainda não foi conectado. Salvar não envia mensagens.':'Ainda não há rotina de cópias automáticas. Salvar a política não cria nem remove arquivos.'?></div><?php endif ?>
    <div class="pref-grid">
    <?php switch ($tab):
        case 'tarifas':
            foreach (['tar_pix'=>'Pix por recebimento (R$)','tar_saque'=>'Saque Pix (R$)','tar_fixo'=>'Parcela fixa do cartão (R$)',
                'tar_32'=>'Cartão em 32 dias (%)','tar_15'=>'Cartão em 15 dias (%)','tar_2'=>'Cartão em até 2 dias úteis (%)'] as $key=>$label)
                entrada($key,$label,'number','required min="0" max="99.99" step="0.01"');
            break;
        case 'geral':
            entrada('empresa','Empresa responsável','text','required maxlength="100"');
            entrada('suporte','E-mail público de suporte','email','placeholder="suporte@exemplo.com.br"');
            break;
        case 'metodos':
            entrada('prazo','Reserva do subdomínio (minutos)','number','min="5" max="120" required');
            escolha('gateway','Provedor de pagamento',['Não definido','Asaas','Mercado Pago','Outro']); ?>
            <small class="pref-wide">Com Asaas, o site cobra por Pix e cartão no ambiente escolhido acima. Mercado Pago e Outro ainda não estão conectados.</small>
            <?php break;
        case 'assinaturas':
            entrada('aviso','Antecedência do aviso (dias)','number','min="1" max="60" required');
            entrada('tolerancia','Tolerância após vencer (dias)','number','min="0" max="90" required'); ?>
            <small class="pref-wide">A visão geral destaca os vencimentos próximos. Após a tolerância, a lista de assinaturas indica “Revisar acesso”. A suspensão continua manual.</small>
            <?php break;
        case 'emails':
            entrada('remetente','Nome do remetente','text','required');
            entrada('email','E-mail do remetente','email');
            entrada('smtp','Servidor SMTP','text','placeholder="smtp.exemplo.com.br"');
            entrada('porta','Porta SMTP','number','min="1" max="65535" required');
            escolha('tls','Criptografia',['STARTTLS','TLS']); ?>
            <h2 class="pref-wide">Notificações previstas</h2>
            <?php foreach (['boas_vindas'=>'Boas-vindas','cobrancas'=>'Avisos de cobrança','reservas'=>'Novas reservas'] as $k=>$l) marcar($k,$l,(bool)$prefs[$k]);
            break;
        case 'seguranca':
            entrada('sessao','Limite de inatividade (minutos)','number','min="5" max="480" required'); ?>
            <small class="pref-wide">Após esse período sem acessar a central, o administrador precisa entrar novamente. O servidor pode encerrar a sessão antes desse limite.</small>
            <div class="pref-info pref-wide"><b>Registro de ações</b><a href="<?=h(linkTo('historico'))?>">Ver histórico →</a></div>
            <?php break;
        case 'backups':
            escolha('frequencia','Periodicidade',['Diária','Semanal']);
            entrada('horario','Horário de Brasília','time','required');
            entrada('retencao','Retenção (dias)','number','min="1" max="365" required');
            break;
        case 'manutencao':
            marcar('pausa','Pausar novas contratações',(bool)$prefs['pausa']);
            ?><div class="pref-wide"><?php entrada('mensagem','Mensagem durante a pausa','text','required maxlength="240"') ?></div>
            <div class="pref-info pref-wide"><div><b>Migração 004 · Configurações</b><small>Para atualizar a central, execute no servidor, na raiz do projeto.</small></div><code>php database/migrate.php</code></div>
            <a class="pref-wide" href="<?=h(linkTo('hoteis'))?>">Ver hotéis e ativações →</a>
            <?php break;
        case 'integracoes':
            entrada('loja','Site da loja','url','placeholder="https://..."');
            entrada('whatsapp','WhatsApp de suporte com DDI','tel','placeholder="+55 (11) 99999-9999"'); ?>
            <small class="pref-wide">Deixe em branco para ocultar o link. Contratar continua levando ao cadastro e pagamento pelo site.</small>
            <?php break;
    endswitch ?>
    </div>
    <div class="pref-actions">
    <?php $stamp=queryCentral('SELECT atualizado_em FROM configuracoes WHERE grupo=?',[$tab])->fetchColumn(); ?>
    <small><?=$stamp?'Salvo em '.date('d/m/Y · H:i',strtotime($stamp)):'Sem alterações salvas'?></small>
    <button class="primary"><?=$draft?'Salvar preferências':'Salvar alterações'?></button>
    </div></form>
<?php endif ?>
</section>
</div>
