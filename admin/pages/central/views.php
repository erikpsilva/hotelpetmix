<?php
declare(strict_types=1);
if (!defined('ROOT') || empty($admin)) exit;

function metric(string $label,string $value,string $icon,string $to): void { ?>
<a href="<?=h(linkTo($to))?>"><span><i class="fa-solid fa-<?=$icon?>"></i></span><div><?=$label?><strong><?=$value?></strong></div></a>
<?php }
function tableStart(string $title,array $headings,string $action=''): void { ?>
<section><div class="heading"><h2><?=$title?></h2><?=$action?></div>
<div class="tools"><input type="search" placeholder="Buscar na lista" aria-label="Buscar na lista">
<select aria-label="Filtrar situação"><option value="">Todas as situações</option></select></div>
<div class="scroll"><table><thead><tr><?php foreach ($headings as $heading): ?><th><?=$heading?></th><?php endforeach ?></tr></thead><tbody>
<?php }
function tableEnd(): void { ?>
</tbody></table></div><p class="empty">Nenhum registro encontrado.</p></section>
<?php }
function button(string $dialog,string $label,array $params=[]): string {
    return '<button data-open="'.$dialog.'" data-values="'.h(json_encode($params,JSON_THROW_ON_ERROR)).'">'.$label.'</button>';
}
$received=$refunds=0;
foreach ($cash as $entry) {
    $cents=(int)round($entry['valor']*100);
    if ($cents>0) $received+=$cents; else $refunds-=$cents;
}
$activeHotels=count(array_filter($hotels,fn($hotel)=>$hotel['estado']==='ativo'));
$recurring=0;
$pending=[];
$overdue=[];
foreach ($contracts as $contract) {
    if ($contract['estado']==='cancelada') continue;
    $due=$contract['proximo_vencimento'];
    if (!$contract['simulado'] && $contract['estado']==='ativa') $recurring+=(int)round($contract['valor_mensal']*100/$contract['meses']);
    if ($contract['estado']==='atrasada' || ($due && $due<$today)) $overdue[]=$contract;
    elseif ($due && $due<=date('Y-m-d',strtotime('+'.$prefs['aviso'].' days'))) $pending[]=$contract;
}
$ready=array_filter($hotels,fn($hotel)=>$hotel['estado']==='pendente' && $hotel['assinatura']==='ativa');
$months=['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
$period=$months[(int)substr($month,5)-1].'/'.substr($month,0,4);
if ($page==='inicio'): ?>
<div class="banner"><div><small>HOTELPETMIX · GESTÃO COMERCIAL</small>
<h1>Olá, <?=h(explode(' ',$admin['nome_completo'])[0])?>!</h1>
<p><?=count($hotels)?> hotéis cadastrados · <?=count($ready)?> aguardando implantação</p></div>
<img src="<?=BASE_URL?>/images/hospedes.png" alt=""></div>
<?php if ($activationQueue): ?>
<section><h2>Ativações pendentes</h2>
<p>Confira o banco, o DNS e o certificado de cada endereço em <a href="https://painel.kinghost.com.br/subdominios.php?id_dominio=1009122" target="_blank" rel="noopener noreferrer">Subdomínios da KingHost</a>. Aguarde a propagação do DNS. O certificado curinga cobre os novos hotéis. Atualize esta página para verificar a ativação.</p>
<?php foreach ($activationQueue as $slug): ?><p><?=h($slug)?>.hotelpetmix.com.br</p><?php endforeach ?>
</section>
<?php endif ?>
<div class="stats">
<?php metric('Hotéis ativos',(string)$activeHotels,'hotel','hoteis');
metric('Receita mensal equivalente',reais($recurring/100),'arrows-rotate','assinaturas');
metric('Contratos em atraso',(string)count($overdue),'clock','assinaturas');
metric('Líquido · '.$period,reais(($received-$refunds)/100),'wallet','faturamento'); ?>
</div>
<div class="columns">
<section><div class="heading"><h2>Recebimentos líquidos</h2><a href="<?=h(linkTo('faturamento'))?>">Relatório →</a></div>
<?php
$from=date('Y-m-d',strtotime("$start -5 months"));
$series=queryCentral("SELECT periodo,SUM(valor) FROM (
    SELECT DATE_FORMAT(confirmado_em,'%Y-%m') periodo,valor FROM pagamentos WHERE provedor NOT IN ('simulado','asaas-homologacao') AND confirmado_em>=? AND confirmado_em<? AND estado IN ('confirmado','estornado')
    UNION ALL SELECT DATE_FORMAT(estornado_em,'%Y-%m'),-valor FROM pagamentos WHERE provedor NOT IN ('simulado','asaas-homologacao') AND estornado_em>=? AND estornado_em<? AND estado='estornado'
    ) fluxo GROUP BY periodo",[$from,$end,$from,$end])->fetchAll(PDO::FETCH_KEY_PAIR);
$scale=max([1,...array_map('abs',array_values($series))]);
?>
<div class="chart">
<?php for ($i=0;$i<6;$i++):
    $stamp=strtotime("$from +$i months");
    $value=(float)($series[date('Y-m',$stamp)]??0); ?>
<div><b><?=reais($value)?></b><div class="bar <?=$value<0?'negative':''?>" style="height:<?=max(2,round(abs($value)*125/$scale))?>px"></div><small><?=$months[(int)date('n',$stamp)-1]?></small></div>
<?php endfor ?>
</div><small>Seis meses até <?=$period?> · recebimentos menos estornos</small>
</section>
<section><div class="heading"><h2>Acompanhamento</h2></div>
<?php foreach ([['Contratos em atraso',count($overdue),'assinaturas'],['Vencimentos em até '.$prefs['aviso'].($prefs['aviso']===1?' dia':' dias'),count($pending),'assinaturas'],['Cobranças pendentes',count(array_filter($payments,fn($p)=>$p['estado']==='pendente')),'pagamentos'],['Hotéis suspensos',count(array_filter($hotels,fn($h)=>$h['estado']==='suspenso')),'hoteis']] as [$label,$total,$target]): ?>
<a class="follow" href="<?=h(linkTo($target))?>"><?=$label?><b><?=$total?> →</b></a>
<?php endforeach ?></section>
</div>
<?php if ($ready): ?>
<section><h2>Implantação pendente</h2><p>Estes hotéis têm assinatura ativa, mas ainda não têm acesso liberado. Contratações pelo site entram na fila automática. Contratos manuais exigem implantação separada.</p>
<?php foreach ($ready as $item): ?>
<a class="follow" href="<?=h(linkTo('hoteis').'&hotel='.$item['id'])?>">#<?=$item['id']?> · <?=h($item['nome'])?><b>Abrir →</b></a>
<?php endforeach ?></section>
<?php endif ?>
<?php if (!$hotels): ?>
<section><h2>Cadastre o primeiro hotel</h2><p>Comece pelos dados do responsável e pelo endereço do estabelecimento. Depois, crie a assinatura e registre a primeira cobrança.</p>
<button class="primary" data-open="hotel">Cadastrar hotel</button></section>
<?php endif; endif;
if (in_array($page,['hoteis','assinaturas','pagamentos'],true) && isset($_GET['hotel'])):
    $hotelId=(int)$_GET['hotel'];
    $hotels=array_filter($hotels,fn($h)=>$h['id']===$hotelId);
    $payments=array_filter($payments,fn($p)=>$p['hotel_id']===$hotelId);
    $contracts=array_filter($contracts,fn($c)=>$c['hotel_id']===$hotelId);
?>
<section class="scope"><b><?=h(array_values($hotels)[0]['nome']??'Hotel não encontrado')?></b>
<?php foreach (['hoteis','assinaturas','pagamentos'] as $target): ?>
<a href="<?=h(linkTo($target).'&hotel='.$hotelId)?>"><?=$pages[$target][0]?></a>
<?php endforeach ?><a href="<?=h(linkTo($page))?>">Limpar filtro ×</a></section>
<?php endif;
if ($page==='hoteis'):
tableStart('Estabelecimentos',['Hotel','Responsável','Acesso','Contrato','Ações']);
foreach ($hotels as $hotel):
$id=$hotel['id']; ?>
<tr><td><b><?=h($hotel['nome'])?></b><small>#<?=$id?> · <?=h($hotel['subdominio'])?>.hotelpetmix.com.br</small></td>
<td><?=h($hotel['responsavel'])?><small><?=h($hotel['email'])?></small></td>
<td><?=badge($hotel['estado'])?></td><td><?=h($hotel['assinatura']??'Sem assinatura')?></td>
<td><a class="drill" href="<?=h(linkTo('assinaturas').'&hotel='.$id)?>">Contratos →</a> <?=button('hotel','Editar',array_intersect_key($hotel,array_flip(['id','nome','subdominio','responsavel','email','telefone','documento'])))?>
<?php if (!$hotel['contrato'] && $hotel['estado']!=='cancelado') echo button('assinatura','Assinar',['hotel_id'=>$id]);
if (in_array($hotel['estado'],['ativo','suspenso'])) echo button('acesso',$hotel['estado']==='ativo'?'Suspender':'Reativar',['id'=>$id,'estado'=>$hotel['estado']==='ativo'?'suspenso':'ativo','alvo'=>$hotel['nome']]);
if ($hotel['estado']==='pendente' && $hotel['assinatura']==='ativa'): ?><small><?=match ($hotel['implantacao']) {
    'paga'=>'Ativação automática em andamento',
    'falha'=>'Falha na ativação',
    default=>'Implantação pendente'
}?></small>
<?php if ($hotel['implantacao']==='falha'): ?>
<form method="post"><?php fields('retomar',$id) ?><button>Retomar ativação</button></form>
<?php endif ?><?php endif ?></td></tr>
<?php endforeach; tableEnd();
elseif ($page==='assinaturas'):
tableStart('Assinaturas',['Hotel','Plano','Valor por ciclo','Vencimento ou fim','Situação','Ações'],button('assinatura','+ Nova assinatura'));
foreach ($contracts as $c):
$status=$c['estado']!=='cancelada' && $c['proximo_vencimento'] && $c['proximo_vencimento']<$today?'atrasada':$c['estado']; ?>
<tr><td><b><?=h($c['nome'])?></b><small>Contrato #<?=$c['id']?></small></td><td><?=h($c['plano'])?><?=$c['simulado']?' · Teste':''?></td><td><?=reais($c['valor_mensal'])?><small><?=$c['meses']===1?'Mensal':$c['meses'].' meses · '.reais($c['valor_mensal']/$c['meses']).'/mês'?></small></td>
<td><?=dataBR($c['estado']==='cancelada'?$c['fim']:$c['proximo_vencimento'])?></td><td><?=badge($status)?><?php if ($status==='atrasada' && $c['proximo_vencimento'] && $c['proximo_vencimento']<date('Y-m-d',strtotime('-'.$prefs['tolerancia'].' days'))): ?><small>Revisar acesso</small><?php endif ?></td><td>
<?php if ($c['estado']!=='cancelada'):
echo button('pagamento','Registrar cobrança',['assinatura_id'=>$c['id']]);
echo button('cancelar','Cancelar',['id'=>$c['id'],'alvo'=>$c['nome']]);
endif ?></td></tr>
<?php endforeach; tableEnd();
elseif ($page==='pagamentos' || ($page==='inicio' && $hotels)):
if ($page==='pagamentos' && pagamentoDemoLocal()):
    $demoAtivo=(bool)queryCentral("SELECT pagamento_demo FROM planos WHERE codigo='completo'")->fetchColumn(); ?>
<section class="demo-pay">
<div><small><i class="fa-solid fa-flask"></i> TESTE LOCAL</small>
<h2>Pagamento demo <span><?=$demoAtivo?'Ativo':'Inativo'?></span></h2>
<p>Simule uma compra pelo botão Contratar. A aprovação cria um hotel de teste com painel e banco próprios, sem cobrança nem receita real.</p></div>
<form method="post"><?php fields('pagamento_demo') ?>
<button name="ativo" value="<?=$demoAtivo?'0':'1'?>"><?=$demoAtivo?'Desativar':'Ativar'?> demo</button>
<?php if ($demoAtivo): ?><a class="primary" href="<?=h(BASE_URL)?>/contratar">Contratar →</a><?php endif ?>
</form></section>
<?php endif;
tableStart($page==='inicio'?'Últimos pagamentos':'Pagamentos',['Hotel','Referência','Vencimento','Valor','Situação','Recebido em','Ações'],button('pagamento','+ Nova cobrança'));
foreach ($page==='inicio'?array_slice($payments,0,5):$payments as $p): ?>
<tr><td><?=h($p['nome'])?></td><td><?=h($p['referencia'])?><small><?=h($p['provedor'])?></small></td>
<td><?=dataBR($p['competencia'])?></td><td><?=reais($p['valor'])?></td><td><?=badge($p['estado'])?></td><td><?=dataBR($p['confirmado_em'])?></td><td>
<?php if ($p['provedor']==='manual' && in_array($p['estado'],['pendente','confirmado'])) {
    echo button('baixar',$p['estado']==='pendente'?'Atualizar':'Estornar',['id'=>$p['id'],'alvo'=>$p['nome'].' · '.$p['referencia'].' · '.reais($p['valor']),'estado'=>$p['estado']==='pendente'?'confirmado':'estornado']);
} ?></td></tr>
<?php endforeach; tableEnd();
elseif ($page==='faturamento'): ?>
<div class="stats">
<?php metric('Recebido · '.$period,reais($received/100),'arrow-down','faturamento');
metric('Estornos · '.$period,reais($refunds/100),'arrow-up','faturamento');
metric('Líquido · '.$period,reais(($received-$refunds)/100),'wallet','faturamento');
metric('Recorrência atual',reais($recurring/100),'arrows-rotate','assinaturas'); ?>
</div>
<small>Simulações não entram nos valores deste relatório. O líquido considera entradas e estornos na data de cada movimento, sem descontar taxas ou despesas. A recorrência soma os valores mensais equivalentes dos contratos ativos hoje, inclusive os com vencimento em atraso.</small>
<?php tableStart('Movimentos · '.$period,['Data','Hotel','Referência','Tipo','Valor'],'<a class="outline" href="'.h(linkTo($page).'&csv=1').'">Exportar mês em CSV</a>');
foreach ($cash as $r): ?>
<tr><td><?=dataBR($r['data_mov'])?></td><td><?=h($r['nome'])?></td><td><?=h($r['referencia'])?></td><td><?=badge($r['tipo'])?></td><td><?=reais($r['valor'])?></td></tr>
<?php endforeach; tableEnd();
elseif ($page==='historico'):
tableStart('Alterações da equipe',['Data e hora','Administrador','Ação','Registro','Detalhes']);
foreach (queryCentral('SELECT c.*,u.nome_completo FROM historico_central c JOIN admin_usuarios u ON u.id=c.administrador_id ORDER BY c.id DESC') as $log): ?>
<tr><td><?=date('d/m/Y H:i',strtotime($log['criado_em']))?></td><td><?=h($log['nome_completo'])?></td><td><?=badge($log['acao'])?></td><td>#<?=$log['registro_id']?></td><td><?=h($log['detalhe'])?></td></tr>
<?php endforeach; tableEnd(); endif ?>
