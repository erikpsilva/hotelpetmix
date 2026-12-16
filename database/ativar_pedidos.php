<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') exit;
require __DIR__.'/provisionar.php';
require __DIR__.'/../config/asaas_contratacao.php';
$secrets=dirname(__DIR__,3).'/hotelpetmix-runtime/secrets';
$mutex=fopen($secrets.'/ativacoes.lock','c');
if (!$mutex || !flock($mutex,LOCK_EX|LOCK_NB)) exit;

$db=null;
$limpezaAsaas=0;
while (true) {
    try {
        $db??=conexaoAdministrativa($secrets);
        // Pedidos com cobrança no Asaas são conferidos antes de sair (um Pix pode ter sido pago no último minuto).
        $db->exec("DELETE FROM contratacoes WHERE hotel_id IS NULL AND asaas_assinatura IS NULL AND expira<=NOW() LIMIT 100");
        if (asaasAlgumConfigurado() && time()-$limpezaAsaas>=60) {
            $limpezaAsaas=time();
            asaasLimparExpirados($db);
        }
        $job=$db->query("SELECT hotel_id,tentativas FROM contratacoes
            WHERE estado='paga' AND proxima_tentativa<=NOW() ORDER BY proxima_tentativa LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$job) {
            sleep(3);
            continue;
        }
        $id=(int)$job['hotel_id'];
        try {
            provisionar($db,$id,$secrets);
        } catch (Throwable $error) {
            error_log('HotelPetMix: falha na ativação do hotel '.$id.' ('.$error->getCode().')');
            $db->prepare("UPDATE contratacoes SET estado=?, tentativas=tentativas+1,
                proxima_tentativa=DATE_ADD(NOW(),INTERVAL 15 SECOND)
                WHERE hotel_id=? AND estado='paga'")->execute([$job['tentativas']>=2?'falha':'paga',$id]);
        }
    } catch (Throwable $error) {
        error_log('HotelPetMix: fila de ativações indisponível ('.$error->getCode().')');
        $db=null;
        sleep(15);
    }
}
