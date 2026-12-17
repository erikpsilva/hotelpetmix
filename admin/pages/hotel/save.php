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
    if (salvarLoja($action,$id)) return;
    $fields=[
        'tutores'=>['nome','cpf','email','telefone','nascimento'],
        'pets'=>['nome','tutor_id','especie_id','sexo','raca','nascimento','racao','tutor_fornece_racao','alergias','doencas','cuidados','observacoes'],
        'financeiro'=>['tipo','descricao','valor','vencimento','reserva_id'],
        'servicos'=>['nome','descricao','preco','preco_cartao','ativo','no_carrinho'],
        'especies'=>['nome','atende','vagas','diaria','diaria_cartao'],
        'site'=>['titulo','apresentacao','endereco','whatsapp','cor_primaria','cor_secundaria','publicado'],
    ];
    if (isset($fields[$action])) {
        $values=[];
        foreach ($fields[$action] as $key) {
            $values[$key]=field($key)==='' ? null : field($key);
        }
        if ($action==='servicos') {
            ensure(in_array(field('no_carrinho'),['0','1'],true),'Escolha se deseja oferecer o serviço no carrinho.');
            foreach (['preco','preco_cartao'] as $campo) {
                if ($values[$campo]===null) continue;
                $values[$campo]=str_replace(',','.',$values[$campo]);
                ensure((bool)preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$values[$campo]),'Informe preços válidos com até duas casas decimais.');
            }
        }
        if ($action==='especies') {
            if (field('atende')==='1') valorLoja('diaria');
            if (field('diaria_cartao')!=='') valorLoja('diaria_cartao');
        }
        if ($action==='site') {
            $id=1;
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
        if ($action==='financeiro') {
            ensure(in_array($values['tipo'], ['receita','despesa'], true), 'Selecione crédito ou débito.');
            ensure(is_numeric($values['valor']) && (float)$values['valor'] > 0, 'Informe um valor positivo.');
            if ($id) throw new DomainException('Lançamento já registrado.');
            $values['quitado_em']=field('pago')==='1'?date('Y-m-d H:i:s'):null;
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
        case 'quitar':
            rows('UPDATE financeiro SET quitado_em=? WHERE id=? AND quitado_em IS NULL',[date('Y-m-d H:i:s'),$id]);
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
            $metodo=field('metodo')?:'pix';
            ensure(in_array($metodo,['pix','cartao'],true),'Método inválido.');
            $noites=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
            $total=0;
            foreach ($ids as $petId) {
                $pet=rows('SELECT p.*,e.diaria,e.diaria_cartao FROM pets p JOIN especies e ON e.id=p.especie_id WHERE p.id=? AND p.tutor_id=? AND e.atende=1 FOR UPDATE',[$petId,field('tutor_id')])[0]??null;
                ensure((bool)$pet,'Confira o tutor e as espécies atendidas.');
                $tarifa=tarifas(['id'=>$pet['especie_id'],'diaria'=>$pet['diaria'],'diaria_cartao'=>$pet['diaria_cartao']],$noites,true);
                $total+=$tarifa[$metodo];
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
            if ($next==='cancelada') cancelarCobranca($id);
            if (in_array($next,['confirmada','hospedado'],true)) ensure(!rows("SELECT id FROM carteira WHERE reserva_id=? AND estado NOT IN ('disponivel','pendente')",[$id]),'Confira o pagamento da reserva antes de avançar.');
            $time=date('Y-m-d H:i:s');
            rows('UPDATE reservas SET estado=?,check_in=?,check_out=? WHERE id=?',[$next,$next==='hospedado'?$time:$r['check_in'],$next==='concluida'?$time:null,$id]);
            break;
        default: throw new DomainException('Operação desconhecida.');
    }
}
