<?php
declare(strict_types=1);

if (!defined('ROOT') || !$panel) exit;
require_once ROOT . '/config/forms.php';
require_once ROOT . '/config/documentos.php';
require_once ROOT.'/config/availability.php';
require_once __DIR__.'/loja.php';
function saveHotel(PDO $db, string $today): void {
    global $hours;
    $action=field('action');
    $id=(int)field('id');
    if ($action==='descartar_site' || $action==='ocultar_site') {
        rows($action==='descartar_site' ? 'UPDATE site SET rascunho=NULL WHERE id=1' : 'UPDATE site SET publicado=0 WHERE id=1');
        return;
    }
    if (salvarLoja($action,$id)) return;
    $fields=[
        'tutores'=>['nome','cpf','email','telefone','nascimento'],
        'pets'=>['nome','tutor_id','especie_id','sexo','raca','nascimento','racao','tutor_fornece_racao','alergias','doencas','cuidados','observacoes'],
        'servicos'=>['nome','descricao','preco','ativo','no_carrinho'],
        'especies'=>['nome','atende','vagas','diaria'],
        'site'=>['titulo','apresentacao','endereco','whatsapp','cor_primaria','cor_secundaria'],
    ];
    if (isset($fields[$action])) {
        $values=[];
        foreach ($fields[$action] as $key) {
            $values[$key]=field($key)==='' ? null : field($key);
        }
        if ($action==='servicos') {
            ensure(in_array(field('no_carrinho'),['0','1'],true),'Escolha se deseja oferecer o serviço no carrinho.');
            foreach (['preco'] as $campo) {
                if ($values[$campo]===null) continue;
                $values[$campo]=str_replace(',','.',$values[$campo]);
                ensure((bool)preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$values[$campo]),'Informe preços válidos com até duas casas decimais.');
            }
        }
        if ($action==='especies') {
            if (field('atende')==='1') valorLoja('diaria');
        }
        if ($action==='site') {
            $id=1;
            foreach (['cor_primaria','cor_secundaria'] as $cor) {
                ensure((bool)preg_match('/^#[0-9a-f]{6}$/iD',(string)$values[$cor]),'Confira as cores do site.');
            }
            ensure(in_array(field('modo_site'),['rascunho','publicar'],true),'Escolha salvar ou publicar.');
            ensure($values['titulo']!==null && mb_strlen($values['titulo'])<=160 && mb_strlen($values['endereco']??'')<=255,'Confira o nome e o endereço do hotel.');
            $old=rows('SELECT logo,rascunho FROM site WHERE id=1 FOR UPDATE')[0];
            $draft=json_decode($old['rascunho']??'null',true,16,JSON_THROW_ON_ERROR);
            $values['logo']=$draft['logo']??$old['logo'];
            if (!empty($_FILES['logo']['name'])) $values['logo']=uploadImage('logo');
        }
        if ($action==='tutores') {
            ensure((bool)filter_var($values['email'], FILTER_VALIDATE_EMAIL),'E-mail inválido.');
            $values['cpf']=soDigitos((string)$values['cpf']);
            $values['telefone']=soDigitos((string)$values['telefone']);
            ensure(cpfValido($values['cpf']),'CPF inválido. Confira os números.');
            ensure(telefoneValido($values['telefone']),'Informe um telefone válido com DDD.');
        }
        if ($action==='site' && $values['whatsapp']!==null) {
            $values['whatsapp']=soDigitos($values['whatsapp']);
            ensure(whatsappValido($values['whatsapp']),'Informe o WhatsApp com DDI, DDD e número.');
        }
        if ($action==='pets' && !empty($_FILES['foto']['name'])) $values['foto']=uploadImage('foto');
        if ($action==='pets') ensure(!$values['nascimento'] || $values['nascimento']<=$today,'Nascimento inválido.');
        if ($action==='site') {
            if (field('modo_site')==='rascunho') {
                rows('UPDATE site SET rascunho=? WHERE id=1',[json_encode($values,JSON_THROW_ON_ERROR)]);
                return;
            }
            $values['publicado']=1;
            $values['rascunho']=null;
        }
        $set=implode('=?,',array_keys($values)).'=?';
        if ($id) {
            rows("UPDATE $action SET $set WHERE id=?",[...array_values($values),$id]);
        } else {
            rows("INSERT INTO $action SET $set",array_values($values));
        }
        return;
    }
    switch ($action) {
        case 'horarios':
            foreach ($hours as $h) {
                $day=$h['dia_semana'];
                $mode=field("modo$day");
                rows('UPDATE horarios SET modo=?, abertura=?, fechamento=? WHERE dia_semana=?',
                    [$mode,$mode==='horario'?field("abre$day"):null,$mode==='horario'?field("fecha$day"):null,$day]);
            }
            break;
        case 'foto':
            rows('INSERT INTO fotos(arquivo,legenda) VALUES(?,?)',[uploadImage('foto'),field('legenda')]);
            break;
        case 'remover':
            rows('DELETE FROM fotos WHERE id=?',[$id]);
            break;
        case 'reservar':
            $start=field('entrada');
            $end=field('saida');
            ensure($start>=$today && $end>$start && strtotime($end)<=strtotime("$start +1 year"),'Escolha um período válido de até um ano.');
            $ids=array_unique(array_map('intval',(array)($_POST['pets']??[])));
            ensure(count($ids)>0,'Selecione ao menos um pet.');
            rows("INSERT INTO reservas(tutor_id,entrada,saida,estado,observacoes) VALUES(?,?,?,'confirmada',?)",
                [field('tutor_id'),$start,$end,field('observacoes')]);
            $reservation=$db->lastInsertId();
            $noites=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
            $total=0;
            foreach ($ids as $petId) {
                $pet=rows('SELECT p.*,e.diaria FROM pets p JOIN especies e ON e.id=p.especie_id WHERE p.id=? AND p.tutor_id=? AND e.atende=1 FOR UPDATE',[$petId,field('tutor_id')])[0]??null;
                ensure((bool)$pet,'Confira o tutor e as espécies atendidas.');
                $tarifa=tarifas(['id'=>$pet['especie_id'],'diaria'=>$pet['diaria']],$noites,true);
                $total+=$tarifa['valor'];
                rows('INSERT INTO reserva_pets VALUES(?,?,?,?,?,?)',[$reservation,$pet['tutor_id'],$petId,$pet['especie_id'],$pet['diaria'],$pet['tutor_fornece_racao']]);
            }
            rows('UPDATE reservas SET total_centavos=? WHERE id=?',[$total,$reservation]);
            break;
        case 'estado':
            $r=rows('SELECT * FROM reservas WHERE id=? FOR UPDATE',[$id])[0]??null;
            $next=field('estado');
            $allowed=['solicitada'=>['confirmada','cancelada'],'confirmada'=>['hospedado','cancelada'],'hospedado'=>['concluida']];
            ensure(in_array($next,$allowed[$r['estado']??'']??[],true),'Transição não permitida.');
            if ($next==='hospedado') ensure($r['entrada']<=$today && $today<$r['saida'],'Check-in fora da estadia.');
            $time=date('Y-m-d H:i:s');
            rows('UPDATE reservas SET estado=?,check_in=?,check_out=? WHERE id=?',[$next,$next==='hospedado'?$time:$r['check_in'],$next==='concluida'?$time:null,$id]);
            break;
        default: throw new DomainException('Operação desconhecida.');
    }
}
