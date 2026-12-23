<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
require_once __DIR__.'/asaas.php';
require_once __DIR__.'/tarifas.php';

// Uma credencial por estabelecimento. Nunca usar o token das assinaturas.
function contaHotel(): array {
    global $hotelKey,$demo;
    $local=hpmLocal() && PHP_SAPI==='cli-server' && ($_SERVER['REMOTE_ADDR']??'')==='127.0.0.1'
        && ($_SERVER['HTTP_HOST']??'')==='127.0.0.1:8764';
    $file=hpmRuntimeDir()."/secrets/recebimentos/$hotelKey.json";
    if (!$demo && is_file($file)) {
        $settings = getDbConnection(true)->query("SELECT valores FROM configuracoes WHERE grupo='asaas'")->fetchColumn();
        $mode = json_decode($settings ?: '{}', true)['ambiente'] ?? 'homologacao';
        return credenciaisCarteira(json_decode(file_get_contents($file),true) ?: [], $mode);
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
    ensure(isset($conta['key']),'Conta do estabelecimento indisponível.');
    try {
        return asaasHttp(['url'=>ASAAS_AMBIENTES[$conta['modo']]['url'],'key'=>$conta['key']],$data?'POST':'GET',$path,$data);
    } catch (AsaasErro $e) {
        throw new DomainException('Não foi possível confirmar a operação com o Asaas. Confira o extrato antes de tentar novamente.');
    }
}
function saldoHotel(bool $lock=false): array {
    global $conta;
    if ($lock) rows('SELECT id FROM site WHERE id=1 FOR UPDATE');
    if ($conta['modo']==='demo') {
        rows("UPDATE carteira SET estado='disponivel' WHERE ambiente='demo' AND estado='pendente' AND tipo<>'saque' AND liberar_em<=?",[date('Y-m-d')]);
    }
    $mov=rows("SELECT * FROM carteira WHERE ambiente=? ORDER BY id DESC".($lock?' FOR UPDATE':''),[$conta['modo']]);
    $saldo=$pendente=$bloqueado=0;
    foreach ($mov as $m) {
        $valor=(int)$m['bruto']; $taxa=(int)$m['taxa'];
        if ($m['tipo']==='saque') {
            if ($m['estado']==='disponivel') $saldo-=$valor+$taxa;
            if (in_array($m['estado'],['processando','pendente','bloqueado'],true)) $bloqueado+=$valor+$taxa;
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
    $saldo-=$bloqueado;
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
    ensure($obj['id']===$m['externo'] && centavos($obj['value'])===$m['bruto'],'Confira a transação no Asaas.');
    $status=$obj['status'];
    if (!$saque) {
        ensure(($obj['billingType']??'')===($m['metodo']==='pix'?'PIX':'CREDIT_CARD'),'Método recebido diferente do contratado.');
    }
    if ($saque) {
        $state=match($status){'DONE'=>'disponivel','FAILED','CANCELLED'=>'cancelado',default=>'pendente'};
        $fee=$m['taxa'];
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
    $taxa=tarifasHotel()['tar_saque'];
    ensure(field('taxa_saque')===(string)$taxa,'A tarifa mudou. Atualize a página e confira o valor.');
    ensure(saldoHotel(true)['saldo']>=$valor+$taxa,'Saldo insuficiente para o saque e a tarifa.');
    rows("INSERT INTO carteira(referencia,ambiente,tipo,descricao,pessoa,metodo,bruto,taxa,estado) VALUES(?,?,'saque','Saque Pix',?,'pix',?,?,?)",
        [$ref,$conta['modo'],$tipo.' ••••'.mb_substr($key,-4),$valor,$taxa,$sim?'disponivel':'processando']);
    unset($_SESSION['saque_hotel']);
    if (!$sim) {
        // Persistir o bloqueio antes de transmitir. Uma resposta incerta exige conciliação.
        $db->commit();
        $obj=apiHotel('/transfers',['value'=>$valor/100,'pixAddressKey'=>$key,'pixAddressKeyType'=>$tipo,'externalReference'=>$ref]);
        ensure(!empty($obj['id']),'Transferência sem confirmação. Confira no Asaas.');
        rows("UPDATE carteira SET externo=?,estado='pendente' WHERE referencia=?",[$obj['id'],$ref]);
        $db->beginTransaction();
    }
}
