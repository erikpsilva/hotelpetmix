<?php
declare(strict_types=1);

require_once __DIR__.'/tarifas.php';

function preferenciasPlataforma(PDO $db): array
{
    $values = [
        'empresa'=>'MultiMix Store', 'suporte'=>'', 'whatsapp'=>'', 'loja'=>'',
        'aviso'=>7, 'tolerancia'=>5, 'sessao'=>60, 'pausa'=>0,
        'mensagem'=>'Estamos em manutenção. Tente contratar novamente em alguns minutos.',
        'remetente'=>'HotelPetMix', 'email'=>'', 'smtp'=>'', 'porta'=>587, 'tls'=>'STARTTLS',
        'boas_vindas'=>1, 'cobrancas'=>1, 'reservas'=>1,
        'frequencia'=>'Diária', 'retencao'=>30, 'horario'=>'03:00',
        'gateway'=>'Não definido', 'prazo'=>30,
        // Ambiente do Asaas: começa em homologação (sandbox); a produção é ativada na central.
        'ambiente'=>'homologacao'
    ];
    foreach ($db->query('SELECT valores FROM configuracoes') as $row) {
        $values = array_replace($values, json_decode($row['valores'], true, 16, JSON_THROW_ON_ERROR));
    }
    return $values + TARIFAS_PADRAO;
}
