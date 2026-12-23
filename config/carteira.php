<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
require_once __DIR__.'/asaas.php';
require_once __DIR__.'/forms.php';
require_once __DIR__.'/tarifas.php';
require_once __DIR__.'/saque_sandbox.php';

// O livro interno nunca compartilha saldo com demo, subcontas ou produção.
const INTERNA='interno_sandbox';
function carteiraInterna(int $hotel): array {
    $cfg=asaasConfig('homologacao');
    ensure($hotel>0 && str_starts_with($cfg['key']??'','$aact_hmlg_'),'Sandbox indisponível.');
    $saques=is_readable(hpmRuntimeDir().'/secrets/saque-sandbox.json');
    return ['modo'=>INTERNA,'hotel'=>$hotel,'wallet'=>null,'saques'=>$saques];
}
function referenciaInterna(int $hotel,string $ref): string {
    ensure($hotel>0 && preg_match('/^[a-f0-9]{48}$/D',$ref),'Referência de carteira inválida.');
    return "hpm-$hotel-$ref";
}
function tarifaSaque():int {
    global $conta;
    return $conta['modo']===INTERNA?100:tarifasHotel()['tar_saque'];
}
function contaHotel(?string $chaveBanco=null): array {
    global $hotelKey,$demo;
    $local=hpmLocal() && PHP_SAPI==='cli-server' && ($_SERVER['REMOTE_ADDR']??'')==='127.0.0.1'
        && ($_SERVER['HTTP_HOST']??'')==='127.0.0.1:8764';
    $file=hpmRuntimeDir()."/secrets/recebimentos/$hotelKey.json";
    if (!$demo) {
        $central=getDbConnection(true);
        $settings = $central->query("SELECT valores FROM configuracoes WHERE grupo='asaas'")->fetchColumn();
        $mode = json_decode($settings ?: '{}', true)['ambiente'] ?? 'homologacao';
        if (is_file($file)) {
            $cfg=json_decode(file_get_contents($file),true,16,JSON_THROW_ON_ERROR);
            if (!empty($cfg[$mode]['api_key']) || isset($cfg['api_key']) || $mode!=='homologacao') return credenciaisCarteira($cfg,$mode);
        }
        if ($mode==='homologacao' && str_starts_with(asaasConfig($mode)['key']??'','$aact_hmlg_')) {
            $lookup=$central->prepare("SELECT id,chave_banco FROM hoteis WHERE estado='ativo' AND ".
                ($chaveBanco===null?'subdominio=?':'chave_banco=?'));
            $lookup->execute([$chaveBanco??hotelSubdomain()]);
            $hotel=$lookup->fetch();
            if ($hotel && hpmDbConfig('hotel',$hotel['chave_banco'])['name']===$hotelKey) return carteiraInterna((int)$hotel['id']);
        }
    }
    return ['modo'=>$local?'demo':'offline','saques'=>$local];
}
function credenciaisCarteira(array $file, string $mode): array {
    $offline = ['modo'=>'offline','saques'=>false];
    if (!isset(ASAAS_AMBIENTES[$mode])) return $offline;
    $cfg = $file[$mode] ?? (($file['ambiente'] ?? '') === $mode ? $file : []);
    $key = $cfg['api_key'] ?? '';
    if (!is_string($key) || strlen($key)<20 || !str_starts_with($key, ASAAS_AMBIENTES[$mode]['prefixo'])) return $offline;
    if ($mode==='producao' && PHP_SAPI!=='cli' && (hpmLocal() || empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off')) return $offline;
    foreach (asaasCredenciais() as $central) {
        if (hash_equals($central['key'], $key)) return $offline;
    }
    $wallet = $cfg['wallet_plataforma'] ?? null;
    return ['modo'=>$mode,'key'=>$key,'wallet'=>$wallet,'webhook_token'=>$cfg['webhook_token']??'',
        'saques'=>($cfg['saques']??false)===true && !empty($wallet)];
}

function apiHotel(string $path,?array $data=null): array {
    global $conta;
    try {
        if ($conta['modo']===INTERNA) {
            $cfg=asaasConfig('homologacao');
            ensure(str_starts_with($cfg['key']??'','$aact_hmlg_'),'Sandbox indisponível.');
            if ($data!==null) {
                ensure(in_array($path,['/customers','/payments','/transfers'],true),'Operação inválida.');
                if ($path==='/payments') $data['externalReference']=referenciaInterna($conta['hotel'],$data['externalReference']);
            } else ensure((bool)preg_match('~^/(payments|transfers)/[a-zA-Z0-9_-]+$~D',$path),'Consulta inválida.');
            return asaas('homologacao',$data?'POST':'GET',$path,$data);
        }
        ensure(isset($conta['key']),'Conta do estabelecimento indisponível.');
        return asaasHttp(['url'=>ASAAS_AMBIENTES[$conta['modo']]['url'],'key'=>$conta['key']],$data?'POST':'GET',$path,$data);
    } catch (AsaasErro $e) {
        throw new DomainException('Não foi possível confirmar a operação com o Asaas. Confira o extrato antes de tentar novamente.',0,$e);
    }
}
function saldoHotel(bool $lock=false): array {
    global $conta;
    if ($lock) rows('SELECT id FROM site WHERE id=1 FOR UPDATE');
    if ($conta['modo']==='demo') {
        rows("UPDATE carteira SET estado='disponivel' WHERE ambiente='demo' AND estado='pendente' AND tipo<>'saque' AND liberar_em<=?",[date('Y-m-d')]);
    }
    $mov=rows("SELECT * FROM carteira WHERE ambiente=? ORDER BY id DESC".($lock?' FOR UPDATE':''),[$conta['modo']]);
    $saldo=$pendente=$bloqueado=$reservado=0;
    foreach ($mov as $m) {
        $valor=(int)$m['bruto']; $taxa=(int)$m['taxa'];
        if ($m['tipo']==='saque') {
            if ($m['estado']==='disponivel') $saldo-=$valor+$taxa;
            if (in_array($m['estado'],['processando','pendente','bloqueado'],true)) $reservado+=$valor+$taxa;
        } elseif ($m['estado']==='disponivel') $saldo+=$valor-$taxa;
        elseif ($m['estado']==='pendente') $pendente+=$valor-$taxa;
        elseif ($m['estado']==='bloqueado') $bloqueado+=$valor-$taxa;
    }
    // Saldo acumulado por ordem de lançamento, considerando o estado atual.
    $running=0;
    for($i=count($mov)-1;$i>=0;$i--) {
        $item=$mov[$i];
        if ($item['estado']==='disponivel') {
            $running+=($item['tipo']==='saque'?-$item['bruto']:$item['bruto'])-$item['taxa'];
        }
        $mov[$i]['acumulado']=$running;
    }
    $saldo-=$reservado;
    $bloqueado+=$reservado;
    return compact('saldo','pendente','bloqueado','mov');
}
function cobrarHotel(string $tipo,string $descricao,int $valor,string $metodo,?int $reserva=null,?string $nome=null): string {
    global $conta;
    ensure($conta['modo']!=='offline' && in_array($metodo,['pix','cartao'],true) && $valor>0,'Escolha uma forma de pagamento válida.');
    $ref=bin2hex(random_bytes(24));
    $pago=$tipo==='reserva' && $conta['modo']==='demo';
    $dias=$metodo==='pix'?0:prazoHotel();
    $taxa=tarifaRecebimento($valor,$dias,tarifasHotel());
    ensure($valor>$taxa,'O valor precisa superar a tarifa de recebimento.');
    $estado=$pago?($dias?'pendente':'disponivel'):'aberto';
    rows('INSERT INTO carteira(referencia,ambiente,tipo,descricao,bruto,metodo,reserva_id,pessoa,estado,taxa,prazo_dias,liberar_em) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
        [$ref,$conta['modo'],$tipo,$descricao,$valor,$metodo,$reserva,$nome,$estado,$taxa,$dias,$pago?previsaoDemo($dias):null]);
    return $ref;
}
function sincronizarMovimento(array $m): void {
    global $conta;
    if (!$m['externo'] || $m['ambiente']!==$conta['modo']) return;
    $saque=$m['tipo']==='saque';
    $obj=apiHotel(($saque?'/transfers/':'/payments/').rawurlencode($m['externo']));
    if ($conta['modo']===INTERNA) {
        $ref=referenciaInterna($conta['hotel'],$m['referencia']);
        $externa=$obj['externalReference']??'';
        if ($saque) $externa=preg_replace('/-[a-zA-Z0-9_-]{27}$/D','',$externa);
        ensure($externa===$ref,'Movimento de outra carteira.');
    }
    ensure($obj['id']===$m['externo'] && centavos($obj['value'])===$m['bruto'],'Confira a transação no Asaas.');
    $status=$obj['status'];
    if (!$saque) {
        ensure(($obj['billingType']??'')===($m['metodo']==='pix'?'PIX':'CREDIT_CARD'),'Método recebido diferente do contratado.');
    }
    if ($saque) {
        $state=match($status){'DONE'=>'disponivel','FAILED','CANCELLED'=>'cancelado',default=>'pendente'};
        $fee=$m['taxa'];
        $cost=isset($obj['transferFee'])?centavos($obj['transferFee']):null;
    } else {
        $state=match($status){
            'RECEIVED'=>'disponivel','CONFIRMED'=>'pendente','REFUNDED'=>'estornado',
            'PENDING','OVERDUE'=>'aberto',default=>'bloqueado'};
        if ($state==='disponivel' || $state==='pendente') ensure(is_numeric($obj['netValue']??null),'Valor líquido ainda indisponível.');
        $cost=max(0,$m['bruto']-centavos($obj['netValue']??$obj['value']));
        $fee=$m['prazo_dias']===null?$cost:$m['taxa'];
    }
    rows('UPDATE carteira SET estado=?,taxa=?,custo_gateway=? WHERE id=? AND externo=?',[$state,$fee,$cost??null,$m['id'],$m['externo']]);
}
function sacarHotel(): void {
    global $conta,$db,$demo;
    ensure(!empty($conta['saques']),'Saques não habilitados para esta conta.');
    $valor=valorLoja('valor');
    $tipo=field('tipo_chave'); $key=field('chave');
    if ($tipo==='CPF'||$tipo==='CNPJ') $key=soDigitos($key);
    $ok=match($tipo){
        'CPF'=>cpfValido($key),'CNPJ'=>cnpjValido($key),'EMAIL'=>filter_var($key,FILTER_VALIDATE_EMAIL),
        'PHONE'=>preg_match('/^\+55[1-9]\d{9,10}$/D',$key),
        'EVP'=>preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/iD',$key),default=>false};
    ensure((bool)$ok,'Confira a chave Pix e o tipo selecionado.');
    $ref=field('operacao');
    ensure(preg_match('/^[a-f0-9]{48}$/D',$ref) && hash_equals($_SESSION['saque_hotel']??'', $ref),'Atualize o extrato para continuar.');
    $sim=$conta['modo']==='demo';
    if (!$sim) {
        $user=rows('SELECT senha FROM admin_usuarios WHERE id=? AND nivel_acesso="admin"',[$_SESSION['usuario']['id']])[0]??[];
        ensure(password_verify((string)($_POST['senha']??''),$user['senha']??''),'Confirme a senha do administrador.');
    }
    $taxa=tarifaSaque();
    ensure(field('taxa_saque')===(string)$taxa,'A tarifa mudou. Atualize a página e confira o valor.');
    ensure(saldoHotel(true)['saldo']>=$valor+$taxa,'Saldo insuficiente para o saque e a tarifa.');
    rows("INSERT INTO carteira(referencia,ambiente,tipo,descricao,pessoa,metodo,bruto,taxa,estado) VALUES(?,?,'saque','Saque Pix',?,'pix',?,?,?)",
        [$ref,$conta['modo'],$tipo.' ••••'.mb_substr($key,-4),$valor,$taxa,$sim?'disponivel':'processando']);
    unset($_SESSION['saque_hotel']);
    if (!$sim) {
        // Persistir o bloqueio antes de transmitir. Uma resposta incerta exige conciliação.
        $externa=$ref;
        if ($conta['modo']===INTERNA) {
            $externa=assinarSaque(referenciaInterna($conta['hotel'],$ref),$valor,$key,time()+600,configSaqueSandbox()['assinatura']);
        }
        $db->commit();
        try {
            $obj=apiHotel('/transfers',['value'=>$valor/100,'pixAddressKey'=>$key,'pixAddressKeyType'=>$tipo,'externalReference'=>$externa]);
        } catch (DomainException $e) {
            $cause=$e->getPrevious();
            if ($cause instanceof AsaasErro && in_array($cause->status,[400,401,403,422],true)) {
                rows("UPDATE carteira SET estado='cancelado' WHERE referencia=? AND estado='processando' AND externo IS NULL",[$ref]);
                throw new DomainException('Saque recusado pelo Asaas. O saldo e a tarifa foram liberados.',0,$cause);
            }
            throw $e;
        }
        ensure(!empty($obj['id']),'Transferência sem confirmação. Confira no Asaas.');
        rows("UPDATE carteira SET externo=?,estado='pendente' WHERE referencia=? AND externo IS NULL",[$obj['id'],$ref]);
        $db->beginTransaction();
    }
}
