<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
define('ROOT',dirname(__DIR__));
require ROOT.'/config/forms.php';
require ROOT.'/config/loja.php';
require ROOT.'/config/asaas_contratacao.php';
require ROOT.'/config/carteira.php';
function checkPayment(bool $ok):void { if (!$ok) throw new RuntimeException('Teste de isolamento falhou.'); }
foreach (['pix'=>'PIX','cartao'=>'CREDIT_CARD'] as $forma=>$tipo) {
    $order=['asaas_cliente'=>'cus_test','asaas_assinatura'=>'sub_test','asaas_cobranca'=>'pay_test','valor'=>'29.90','forma'=>$forma];
    $payment=['customer'=>'cus_test','subscription'=>'sub_test','id'=>'pay_test','value'=>29.90,'status'=>'CONFIRMED','billingType'=>$tipo];
    asaasValidarCobranca($order,$payment);
    foreach(array_keys($payment) as $field) {
        $invalid=$payment;
        $invalid[$field]=$field==='value'?20:'wrong';
        try { asaasValidarCobranca($order,$invalid); throw new RuntimeException("Divergência aceita em $field"); }
        catch(DomainException) {}
    }
}
$pix=['billingType'=>'PIX'];
$boleto=['billingType'=>'BOLETO'];
asaasExigirPix($pix,$pix);
foreach ([[$boleto,$pix],[$pix,$boleto],[$boleto,$boleto],[$pix,[]]] as [$subscription,$invoice]) {
    try { asaasExigirPix($subscription,$invoice); throw new RuntimeException('Método divergente aceito como Pix.'); }
    catch (DomainException) {}
}
$cfg=[];
foreach(ASAAS_AMBIENTES as $mode=>$info) {
    $cfg[$mode]=['api_key'=>$info['prefixo'].str_repeat('x',32),'saques'=>true,'wallet_plataforma'=>'test'];
}
foreach(ASAAS_AMBIENTES as $mode=>$info) {
    $chosen=credenciaisCarteira($cfg,$mode);
    checkPayment($chosen['modo']===$mode && $chosen['saques'] && $chosen['key']===$cfg[$mode]['api_key']);
    $other=$cfg;
    unset($other[$mode]);
    checkPayment(credenciaisCarteira($other,$mode)['modo']==='offline');
    unset($other);
}
checkPayment(!credenciaisCarteira(['homologacao'=>['api_key'=>$cfg['homologacao']['api_key'],'saques'=>true]],'homologacao')['saques']);
checkPayment(credenciaisCarteira(['homologacao'=>$cfg['producao']],'homologacao')['modo']==='offline');
function rows(string $sql,array $params=[]):array {
    global $extrato;
    checkPayment(str_contains($sql,'WHERE ambiente=?'));
    if ($params[0]===INTERNA) return $extrato;
    $credit=$params[0]==='producao'?10000:5000;
    return [
        ['tipo'=>'saque','bruto'=>1000,'taxa'=>100,'estado'=>'disponivel'],
        ['tipo'=>'link','bruto'=>$credit,'taxa'=>200,'estado'=>'disponivel']
    ];
}
foreach (['producao'=>8700,'homologacao'=>3700] as $mode=>$expected) {
    $conta=['modo'=>$mode];
    checkPayment(saldoHotel()['saldo']===$expected);
}
$conta=['modo'=>INTERNA,'hotel'=>1];
checkPayment(tarifaSaque()===100);
$ref=bin2hex(random_bytes(24));
checkPayment(referenciaInterna(1,$ref)!==referenciaInterna(2,$ref));
$secret=bin2hex(random_bytes(32));
checkPayment(strlen(assinarSaque(referenciaInterna(999999999999999999,$ref),100,'qa@example.com',time()+600,$secret))<=100);
$base=referenciaInterna(1,$ref);
$now=time();
$pix=['value'=>10,'bankAccount'=>['pixAddressKey'=>'qa@example.com'],'type'=>'BANK_ACCOUNT','operationType'=>'PIX',
    'externalReference'=>assinarSaque($base,1000,'qa@example.com',$now+600,$secret)];
checkPayment(validarPixSandbox($pix,$secret,$now)===$base);
foreach ([['value'=>10.01],['operationType'=>'TED'],['type'=>'ASAAS_ACCOUNT'],['bankAccount'=>['pixAddressKey'=>'outro@example.com']],
    ['externalReference'=>str_replace('hpm-1-','hpm-2-',$pix['externalReference'])],['isAutomaticTransfer'=>true]] as $change) {
    checkPayment(validarPixSandbox($change+$pix,$secret,$now)===null);
}
checkPayment(validarPixSandbox($pix,$secret,$now+601)===null);
checkPayment(validarPixSandbox($pix,'outra-chave',$now)===null);
$dir=sys_get_temp_dir().'/hpm-'.bin2hex(random_bytes(12));
try {
    checkPayment(vincularSaque($dir,$base,'primeira'));
    checkPayment(vincularSaque($dir,$base,'primeira'));
    checkPayment(!vincularSaque($dir,$base,'segunda'));
} finally {
    unlink($dir.'/'.hash('sha256',$base));
    rmdir($dir);
}
$extrato=[
    ['tipo'=>'saque','bruto'=>500,'taxa'=>100,'estado'=>'processando'],
    ['tipo'=>'saque','bruto'=>1000,'taxa'=>100,'estado'=>'disponivel'],
    ['tipo'=>'link','bruto'=>5000,'taxa'=>250,'estado'=>'disponivel'],
];
foreach(['processando'=>[3050,600],'pendente'=>[3050,600],'cancelado'=>[3650,0],'disponivel'=>[3050,0]] as $estado=>$totais){
    $extrato[0]['estado']=$estado;
    $resumo=saldoHotel();
    checkPayment([$resumo['saldo'],$resumo['bloqueado']]===$totais);
}
checkPayment($resumo['mov'][0]['acumulado']===3050);
$extrato[2]['estado']='estornado';
checkPayment(saldoHotel()['saldo']===-1700);
echo "Validação de cobranças, ambiente, saques e saldos OK. Nenhuma chamada externa.\n";
