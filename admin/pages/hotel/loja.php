<?php
declare(strict_types=1);
if (!defined('ROOT') || !$panel) exit;

function salvarLoja(string $action,int $id): bool {
    global $conta;
    switch ($action) {
        case 'recebimento':
            $prazo=field('prazo_cartao');
            ensure($conta['modo']==='demo' && in_array($prazo,['32','15','2'],true),'Prazo indisponível para esta conta.');
            rows('UPDATE site SET prazo_cartao=? WHERE id=1',[$prazo]);
            return true;
        case 'promocoes':
            $animal=rows('SELECT * FROM especies WHERE id=? AND atende=1 FOR UPDATE',[field('especie_id')])[0]??null;
            $n=filter_var(field('noites'),FILTER_VALIDATE_INT);
            ensure($animal && $n>=1 && $n<=366,'Escolha uma espécie atendida e de 1 a 366 diárias.');
            $pix=valorLoja('pix'); $card=valorLoja('cartao');
            ensure($pix<=centavos($animal['diaria'])*$n && $card<=centavos($animal['diaria_cartao']??$animal['diaria'])*$n,'O pacote não pode superar o preço normal das diárias.');
            ensure(!rows('SELECT id FROM promocoes WHERE especie_id=? AND noites=? AND id<>?',[$animal['id'],$n,$id]),'Já existe um pacote para essa duração. Edite o existente.');
            $set='especie_id=?,noites=?,pix=?,cartao=?,ativo=?';
            $args=[$animal['id'],$n,$pix/100,$card/100,(int)(field('ativo')==='1')];
            if ($id) rows("UPDATE promocoes SET $set WHERE id=?",[...$args,$id]);
            else rows("INSERT INTO promocoes SET $set",$args);
            return true;
        case 'banners':
            $url=field('destino');
            ensure(destinoBanner($url) && strlen($url)<=1000,'Use #agenda, um caminho iniciado por / ou uma URL HTTPS.');
            ensure(field('titulo')!=='' && mb_strlen(field('titulo'))<=120 && mb_strlen(field('descricao'))<=400 && mb_strlen(field('botao'))<=60,'Confira o título, a descrição e o botão.');
            $from=field('inicio')?:null; $to=field('fim')?:null;
            ensure((!$from || validDay($from)) && (!$to || validDay($to)) && (!$from || !$to || $from<=$to),'Confira as datas do banner.');
            $file=$id?(rows('SELECT arquivo FROM banners WHERE id=?',[$id])[0]['arquivo']??null):null;
            if (!empty($_FILES['imagem']['name'])) $file=uploadImage('imagem');
            $set='titulo=?,descricao=?,botao=?,destino=?,arquivo=?,inicio=?,fim=?,ordem=?,ativo=?';
            $args=[field('titulo'),field('descricao'),field('botao'),$url,$file,$from,$to,(int)field('ordem'),(int)(field('ativo')==='1')];
            if ($id) rows("UPDATE banners SET $set WHERE id=?",[...$args,$id]);
            else rows("INSERT INTO banners SET $set",$args);
            return true;
        case 'links':
            ensure(field('descricao')!=='' && mb_strlen(field('descricao'))<=180,'Informe a descrição em até 180 caracteres.');
            cobrarHotel('link',field('descricao'),valorLoja('valor'),field('metodo'));
            return true;
        case 'desativar_link':
            rows("UPDATE carteira SET estado='cancelado' WHERE id=? AND tipo='link' AND ambiente=? AND estado='aberto' AND externo IS NULL",[$id,$conta['modo']]);
            return true;
        case 'sincronizar':
            $m=rows('SELECT * FROM carteira WHERE id=? AND ambiente=? FOR UPDATE',[$id,$conta['modo']])[0]??null;
            ensure($m && $m['externo'],'Movimento indisponível.');
            sincronizarMovimento($m);
            return true;
        case 'saque':
            sacarHotel();
            return true;
    }
    return false;
}
