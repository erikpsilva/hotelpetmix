<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
define('ROOT',dirname(__DIR__));
require ROOT.'/config/database.php';
require ROOT.'/config/forms.php';
require ROOT.'/config/loja.php';
require ROOT.'/config/carteira.php';

function rows(string $sql,array $args=[]): array {
    global $db;
    $st=$db->prepare($sql);
    $st->execute($args);
    return $st->columnCount()?$st->fetchAll():[];
}

function repassarTarifa(array $m): void {
    global $db,$conta;
    if (!$conta['wallet'] || $m['estado']!=='disponivel') return;
    if ($m['repasse_id']) {
        if ($m['repasse']==='pendente') {
            $status=apiHotel('/transfers/'.rawurlencode($m['repasse_id']))['status'];
            $result=match($status){'DONE'=>'pago','FAILED','CANCELLED'=>'revisar',default=>'pendente'};
            rows('UPDATE carteira SET repasse=? WHERE id=?',[$result,$m['id']]);
        }
        return;
    }
    $valor=$m['tipo']==='saque'?$m['taxa']:($m['taxa']-($m['custo_gateway']??$m['taxa']));
    if ($valor<=0) return;
    // Gravar a intenção antes do POST para não repetir uma transferência após timeout.
    $claim=$db->prepare("UPDATE carteira SET repasse='revisar' WHERE id=? AND estado='disponivel' AND repasse IS NULL");
    $claim->execute([$m['id']]);
    if (!$claim->rowCount()) return;
    $transfer=apiHotel('/transfers',['walletId'=>$conta['wallet'],'value'=>$valor/100,'externalReference'=>'tarifa-'.$m['referencia']]);
    ensure(!empty($transfer['id']),'Verifique a transferência da tarifa.');
    rows('UPDATE carteira SET repasse_id=?,repasse=? WHERE id=?',[$transfer['id'],$transfer['status']==='DONE'?'pago':'pendente',$m['id']]);
}

$central=getDbConnection();
$demo=false;
$dir=dirname(ROOT,2).'/hotelpetmix-runtime/secrets';
$failed=0;
foreach($central->query("SELECT chave_banco FROM hoteis WHERE estado='ativo'")->fetchAll(PDO::FETCH_COLUMN) as $key) {
    if(!preg_match('/^[a-f0-9]{32}$/D',$key)) continue;
    $hotelKey='hpm'.$key;
    if (!is_file("$dir/recebimentos/$hotelKey.json")) continue;
    try {
        $conta=contaHotel();
        ensure(isset($conta['key']),'Configuração inválida.');
        $db=new PDO("mysql:host=127.0.0.1;port=3306;dbname=$hotelKey;charset=utf8mb4",substr($hotelKey,0,32),file_get_contents("$dir/$key"),
            [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        $ids=rows("SELECT id FROM carteira WHERE ambiente=? AND externo IS NOT NULL AND estado NOT IN ('cancelado','estornado') ORDER BY id",[$conta['modo']]);
        foreach($ids as $item) {
            try {
                $db->beginTransaction();
                $m=rows('SELECT * FROM carteira WHERE id=? FOR UPDATE',[$item['id']])[0];
                sincronizarMovimento($m);
                $db->commit();
                if(in_array($m['tipo']==='saque'?'--repassar-tarifas':'--repassar-margens',$argv,true)) repassarTarifa(rows('SELECT * FROM carteira WHERE id=?',[$item['id']])[0]);
            } catch(Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                fwrite(STDERR,"Conferir movimento #".$item['id']." em $hotelKey.\n");
                $failed++;
            }
        }
    } catch(Throwable $e) {
        fwrite(STDERR,"Falha ao conectar $hotelKey.\n");
        $failed++;
    }
}
exit($failed?1:0);
