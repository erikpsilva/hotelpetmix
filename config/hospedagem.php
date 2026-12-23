<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
require_once __DIR__.'/db_environment.php';
require_once __DIR__.'/preferencias.php';

require_once __DIR__.'/kinghost.php';

function pedidoAutomatico(int $id):bool {
    $f=hpmRuntimeDir().'/inicio-automatico';
    return !hpmLocal() && is_file($f) && (int)file_get_contents($f)>0 && $id>=(int)file_get_contents($f);
}

function basesReservadas(): array {
    $file=hpmRuntimeDir().'/hospedagem.json';
    return is_readable($file) ? json_decode(file_get_contents($file),true,16,JSON_THROW_ON_ERROR) : [];
}

// Bases vazias reservadas no painel KingHost, vinculadas a um endereço e ambiente.
function ativarHospedagem(PDO $db,int $pedido): bool {
    if (hpmLocal() || $db->inTransaction()) return false;
    $dir=hpmRuntimeDir();
    try {
        $db->beginTransaction();
        $q=$db->prepare("SELECT c.* FROM contratacoes c JOIN hoteis h ON h.id=c.hotel_id
            JOIN pagamentos p ON p.id=c.pagamento_id JOIN assinaturas a ON a.id=p.assinatura_id
            WHERE c.id=? AND c.estado='paga' AND h.estado='pendente' AND h.chave_banco IS NULL
            AND h.subdominio=c.subdominio AND a.hotel_id=h.id AND a.plano_id=c.plano_id
            AND a.estado='ativa' AND p.estado='confirmado' AND p.valor=c.valor
            AND p.provedor=IF(c.asaas_ambiente='homologacao','asaas-homologacao','asaas') FOR UPDATE");
        $q->execute([$pedido]);
        $o=$q->fetch();
        if (!$o || !$o['senha_hash'] || $o['asaas_ambiente']!==preferenciasPlataforma($db)['ambiente']) return false;
        if (pedidoAutomatico($pedido)) kingReservar($o);
        foreach (basesReservadas() as $key=>$slot) {
            if ($slot['ambiente']!==$o['asaas_ambiente'] || $slot['slug']!==$o['subdominio']) continue;
            if ($slot['ambiente']==='homologacao' && !str_starts_with($slot['slug'],'teste-')) continue;
            if (isset($slot['pedido']) && (int)$slot['pedido']!==$pedido) continue;
            if (!kingHttps($slot['slug'])) return false;
            $tenant=hpmConnect('hotel',$key);
            $tenant->exec('CREATE TABLE IF NOT EXISTS hpm_instalacao(id TINYINT PRIMARY KEY,pedido BIGINT NOT NULL)');
            $tenant->prepare('INSERT IGNORE INTO hpm_instalacao VALUES(1,?)')->execute([$pedido]);
            if ((int)$tenant->query('SELECT pedido FROM hpm_instalacao WHERE id=1')->fetchColumn()!==$pedido) throw new RuntimeException('Base ocupada');
            [$tables,$triggers]=explode('DELIMITER $$',file_get_contents("$dir/hotel.sql"));
            $sql=array_merge(explode(';',$tables),explode('$$',explode('DELIMITER ;',$triggers)[0]),explode(';',file_get_contents("$dir/008_loja.sql")));
            foreach ($sql as $i=>$statement) if (trim($statement)!=='') $tenant->exec($statement);
            $tenant->beginTransaction();
            $tenant->prepare('INSERT IGNORE INTO site(titulo) VALUES(?)')->execute([$o['hotel']]);
            $tenant->prepare("INSERT IGNORE INTO admin_usuarios(nome_completo,email,cpf,senha,nivel_acesso) VALUES(?,?,?,?,'admin')")
                ->execute([$o['responsavel'],$o['email'],$o['cpf'],$o['senha_hash']]);
            $check=$tenant->query('SELECT email,senha,nivel_acesso FROM admin_usuarios')->fetchAll();
            if (count($check)!==1 || $check[0]['email']!==$o['email'] || $check[0]['senha']!==$o['senha_hash'] || $check[0]['nivel_acesso']!=='admin') throw new RuntimeException('Administrador divergente');
            $tenant->commit();
            $db->prepare("UPDATE hoteis SET chave_banco=?,estado='ativo',ativado_em=NOW() WHERE id=?")->execute([$key,$o['hotel_id']]);
            $db->prepare("UPDATE contratacoes SET estado='pronta',senha_hash=NULL,proxima_tentativa=NULL WHERE id=?")->execute([$pedido]);
            $db->commit();
            try {
                if ($o['asaas_ambiente']!=='producao' || !preferenciasPlataforma($db)['boas_vindas']) return true;
                require_once __DIR__.'/avisos.php';
                $url='https://'.$o['subdominio'].'.hotelpetmix.com.br';
                if (!enviarAvisoHotel($o['email'],'Seu hotel está pronto',
                    "Bem-vindo ao HotelPetMix! Acesse $url/admin/ com o e-mail e a senha da contratação. Configure diárias, horários e vagas antes de publicar seu site em $url/.")) {
                    error_log('Falha no aviso de ativação do pedido '.$pedido);
                }
            } catch(Throwable $mailError) {
                error_log('Aviso não enviado para o pedido '.$pedido);
            }
            return true;
        }
    } catch(Throwable $e) {
        if (isset($tenant) && $tenant->inTransaction()) $tenant->rollBack();
        error_log('Ativação '.$pedido.' etapa '.($i??0).' código '.($e->errorInfo[1]??$e->getCode()));
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
    return false;
}
