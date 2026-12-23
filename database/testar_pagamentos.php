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
    checkPayment(str_contains($sql,'WHERE ambiente=?'));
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
echo "Validação de cobranças, ambiente, saques e saldos OK. Nenhuma chamada externa.\n";
