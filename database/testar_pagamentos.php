<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
define('ROOT',dirname(__DIR__));
require ROOT.'/config/forms.php';
require ROOT.'/config/loja.php';
require ROOT.'/config/asaas_contratacao.php';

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
echo "Validação de assinaturas Pix e cartão OK. Nenhuma chamada externa.\n";
