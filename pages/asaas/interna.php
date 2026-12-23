<?php
declare(strict_types=1);
if (!defined('ROOT') || ($amb??null)!=='homologacao' || !isset($item,$transfer)) exit;
require_once ROOT.'/config/loja.php';
require_once ROOT.'/config/carteira.php';

function rows(string $sql,array $args=[]):array {
    global $db;
    $st=asaasSql($db,$sql,$args);
    return $st->columnCount()?$st->fetchAll():[];
}

// O evento autenticado apenas indica onde procurar. Revalidar na API antes da baixa.
if (!preg_match('/^hpm-([1-9][0-9]{0,17})-([a-f0-9]{48})(?:-[a-zA-Z0-9_-]{27})?$/D',$item['externalReference'],$parts)
    || !is_string($item['id']??null) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$item['id'])) {
    webhookResposta(400,'Referência inválida.');
}
try {
    $key=asaasSql(getDbConnection(true),"SELECT chave_banco FROM hoteis WHERE id=? AND estado IN ('ativo','suspenso')",[$parts[1]])->fetchColumn();
    if (!$key) webhookResposta(200,'Hotel não localizado neste ambiente.');
    $conta=carteiraInterna((int)$parts[1]);
    $db=hpmConnect('hotel',$key);
    $db->beginTransaction();
    $m=rows('SELECT * FROM carteira WHERE ambiente=? AND referencia=? FOR UPDATE',[INTERNA,$parts[2]])[0]??null;
    if ($m && ($m['tipo']==='saque')===$transfer) {
        if (!$m['externo'] && $m['estado']==='processando') {
            // Uma tentativa recusada com a mesma referência não pode liberar outro saque.
            if ($transfer) {
                $path=hpmRuntimeDir().'/saques-sandbox/'.hash('sha256',referenciaInterna((int)$parts[1],$parts[2]));
                if (!is_readable($path) || file_get_contents($path)!==$item['id']) {
                    $db->rollBack();
                    webhookResposta(200,'Saque sem vínculo confirmado.');
                }
            }
            $m['externo']=$item['id'];
            rows('UPDATE carteira SET externo=? WHERE id=?',[$m['externo'],$m['id']]);
        }
        if ($m['externo']===$item['id']) sincronizarMovimento($m);
    }
    $db->commit();
    webhookResposta(200,'Processado.');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    webhookResposta(500,'Conciliação pendente.');
}
