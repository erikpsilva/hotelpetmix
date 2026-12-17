<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function gruposConfiguracao(): array
{
    return [
        'geral'=>['Geral','sliders','Identificação da empresa e contato no rodapé do site.'],
        'tarifas'=>['Tarifas dos hotéis','percent','Valores para novas cobranças e saques. As antecipações estão disponíveis apenas na simulação local.'],
        'planos'=>['Planos e preços','tags','Valores para novas assinaturas. Contratos existentes mantêm o preço acordado.'],
        'metodos'=>['Métodos de pagamento','credit-card','Escolha o ambiente do Asaas, a simulação local e a cobrança manual.'],
        'assinaturas'=>['Assinaturas e inadimplência','calendar-days','Defina quando acompanhar vencimentos e revisar atrasos.'],
        'emails'=>['E-mails e notificações','envelope','Prepare o remetente e escolha os avisos que pretende enviar.'],
        'seguranca'=>['Segurança','shield-halved','Controle o acesso à central administrativa.'],
        'backups'=>['Backups','database','Planeje as cópias da central, dos hotéis e das imagens.'],
        'manutencao'=>['Manutenção e migrações','screwdriver-wrench','Pause novas contratações sem interromper o acesso dos hotéis.'],
        'integracoes'=>['Integrações','plug','Conecte o rodapé da página de vendas à sua loja e ao suporte.'],
    ];
}

function salvarPreferencias(string $grupo): string
{
    $ranges = ['aviso'=>[1,60], 'tolerancia'=>[0,90], 'sessao'=>[5,480],
        'porta'=>[1,65535], 'retencao'=>[1,365], 'prazo'=>[5,120]];
    $options = ['tls'=>['STARTTLS','TLS'], 'frequencia'=>['Diária','Semanal'],
        'gateway'=>['Não definido','Asaas','Mercado Pago','Outro']];
    $groups = [
        'tarifas'=>array_keys(TARIFAS_PADRAO),
        'geral'=>['empresa','suporte'], 'metodos'=>['gateway','prazo'],
        'assinaturas'=>['aviso','tolerancia'], 'seguranca'=>['sessao'],
        'emails'=>['remetente','email','smtp','porta','tls','boas_vindas','cobrancas','reservas'],
        'backups'=>['frequencia','retencao','horario'], 'manutencao'=>['pausa','mensagem'],
        'integracoes'=>['loja','whatsapp']
    ];
    ensure(isset($groups[$grupo]), 'Seção inválida.');
    $data=[];
    foreach ($groups[$grupo] as $key) {
        $value=field($key);
        if ($grupo==='tarifas') {
            $value=str_replace(',','.',$value);
            ensure((bool)preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$value) && (float)$value<100,'Informe uma tarifa de 0 a 99,99.');
        } elseif (isset($ranges[$key])) {
            [$min,$max]=$ranges[$key];
            ensure(ctype_digit($value) && $value >= $min && $value <= $max, "Use um valor de $min a $max.");
            $value=(int)$value;
        } elseif (isset($options[$key])) {
            ensure(in_array($value,$options[$key],true),'Escolha uma opção válida.');
        } elseif (in_array($key,['boas_vindas','cobrancas','reservas','pausa'],true)) {
            $value=(int)($value==='1');
        } else {
            ensure(mb_strlen($value)<=240 && !preg_match('/[[:cntrl:]]/',$value),'Confira o tamanho e os caracteres dos campos.');
            if (in_array($key,['empresa','mensagem','remetente'],true)) ensure($value!=='','Preencha os campos obrigatórios.');
            if ($key==='horario') ensure((bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$value),'Horário inválido.');
            if ($value!=='' && in_array($key,['email','suporte'],true)) ensure((bool)filter_var($value,FILTER_VALIDATE_EMAIL),'E-mail inválido.');
            if ($key==='smtp' && $value!=='') ensure((bool)filter_var($value,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME),'Servidor SMTP inválido.');
            if ($key==='loja' && $value!=='') ensure(filter_var($value,FILTER_VALIDATE_URL) && str_starts_with($value,'https://') && !isset(parse_url($value)['user']),'Use uma URL HTTPS pública da loja.');
            if ($key==='whatsapp' && $value!=='') {
                $value=soDigitos($value);
                ensure(whatsappValido($value),'Use o número com DDI e DDD.');
            }
        }
        $data[$key]=$value;
    }
    queryCentral('INSERT INTO configuracoes(grupo,valores) VALUES (?,?) ON DUPLICATE KEY UPDATE valores=VALUES(valores)',
        [$grupo,json_encode($data,JSON_THROW_ON_ERROR)]);
    $title=gruposConfiguracao()[$grupo][0];
    recordAction('configuracoes',0,$title.' · preferências atualizadas');
    return in_array($grupo,['emails','backups'],true) ? 'Preferências salvas. A automação ainda não está conectada.' : 'Configurações salvas.';
}

function salvarPlanoCentral(int $id): string
{
    global $db;
    $nome=requiredField('nome');
    $preco=str_replace(',','.',requiredField('mensalidade'));
    ensure(mb_strlen($nome)<=100 && preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$preco) && (float)$preco>0,'Confira o nome e o preço do plano.');
    $ativo=(int)(field('ativo')==='1');
    if ($id>0) {
        ensure((bool)firstRow('SELECT id FROM planos WHERE id=? FOR UPDATE',[$id]),'Plano não encontrado.');
        queryCentral('UPDATE planos SET nome=?,mensalidade=?,ativo=? WHERE id=?',[$nome,$preco,$ativo,$id]);
    } else {
        $codigo=requiredField('codigo');
        ensure((bool)preg_match('/^[a-z0-9][a-z0-9-]{0,39}$/D',$codigo),'Use letras minúsculas, números e hífens no código.');
        ensure(!firstRow('SELECT id FROM planos WHERE codigo=?',[$codigo]),'Código de plano já utilizado.');
        queryCentral('INSERT INTO planos(codigo,nome,mensalidade,ativo,pagamento_demo) VALUES (?,?,?,?,0)',[$codigo,$nome,$preco,$ativo]);
        $id=(int)$db->lastInsertId();
    }
    recordAction('plano',$id,$nome.' · '.reais($preco).' · '.($ativo?'ativo':'inativo'));
    return 'Plano salvo. Contratos anteriores foram preservados.';
}
