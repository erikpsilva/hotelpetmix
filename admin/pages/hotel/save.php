<?php
declare(strict_types=1);

if (!defined('ROOT') || !$panel) exit;
function field(string $name): string {
    return trim((string)($_POST[$name] ?? ''));
}
function ensure(bool $condition,string $message): void {
    if (!$condition) throw new DomainException($message);
}
function uploadImage(string $key): string {
    global $mediaDir;
    $file=$_FILES[$key]??[];
    ensure(($file['error']??1)===UPLOAD_ERR_OK && $file['size']<=5000000,'Envie uma imagem de até 5 MB ou o limite do servidor.');
    $info=@getimagesize($file['tmp_name']);
    $extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']??'']??null;
    ensure($extension!==null && $info[0]*$info[1]<=24000000,'Use JPG, PNG ou WebP de até 24 megapixels.');
    if (!is_dir($mediaDir)) mkdir($mediaDir,0700,true);
    $name=bin2hex(random_bytes(16)).'.'.$extension;
    ensure(move_uploaded_file($file['tmp_name'],"$mediaDir/$name"),'Falha ao salvar imagem.');
    return $name;
}
function saveHotel(PDO $db, string $today): void {
    global $hours;
    $action=field('action');
    $id=(int)field('id');
    $fields=[
        'tutores'=>['nome','cpf','email','telefone','nascimento'],
        'pets'=>['nome','tutor_id','especie_id','sexo','raca','nascimento','racao','tutor_fornece_racao','alergias','doencas','cuidados','observacoes'],
        'financeiro'=>['tipo','descricao','valor','vencimento','reserva_id'],
        'servicos'=>['nome','descricao','preco','ativo'],
        'especies'=>['nome','atende','vagas','diaria'],
        'site'=>['titulo','apresentacao','endereco','whatsapp','cor_primaria','cor_secundaria','publicado'],
    ];
    if (isset($fields[$action])) {
        $values=[];
        foreach ($fields[$action] as $key) {
            $values[$key]=field($key)==='' ? null : field($key);
        }
        if ($action==='site') {
            $id=1;
            if (!empty($_FILES['logo']['name'])) $values['logo']=uploadImage('logo');
        }
        if ($action==='tutores') ensure((bool)filter_var($values['email'], FILTER_VALIDATE_EMAIL),'E-mail inválido.');
        if ($action==='pets' && !empty($_FILES['foto']['name'])) $values['foto']=uploadImage('foto');
        if ($action==='pets') ensure(!$values['nascimento'] || $values['nascimento']<=$today,'Nascimento inválido.');
        if ($action==='financeiro') {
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
            foreach ($ids as $petId) {
                $pet=rows('SELECT p.*,e.diaria FROM pets p JOIN especies e ON e.id=p.especie_id WHERE p.id=? AND p.tutor_id=? AND e.atende=1 FOR UPDATE',[$petId,field('tutor_id')])[0]??null;
                ensure((bool)$pet,'Confira o tutor e as espécies atendidas.');
                rows('INSERT INTO reserva_pets VALUES(?,?,?,?,?,?)',[$reservation,$pet['tutor_id'],$petId,$pet['especie_id'],$pet['diaria'],$pet['tutor_fornece_racao']]);
            }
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
