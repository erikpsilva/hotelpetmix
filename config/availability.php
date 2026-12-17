<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function validDay(string $value): bool
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) && date('Y-m-d', strtotime($value)) === $value;
}

function aceitaEntradaHoje(?array $horario): bool
{
    return $horario && ($horario['modo']==='24h' ||
        ($horario['modo']==='horario' && date('H:i:s') < $horario['fechamento']));
}

function quoteStay(int $id, string $start, string $end, bool $lock = false): array
{
    global $today;
    ensure(validDay($start) && validDay($end) && $start >= $today && $end > $start
        && strtotime($end) <= strtotime("$start +1 year"), 'Escolha um período válido de até um ano.');
    $suffix = $lock ? ' FOR UPDATE' : '';
    $animal = rows("SELECT * FROM especies WHERE id=? AND atende=1$suffix", [$id])[0] ?? null;
    ensure($animal !== null, 'Selecione uma espécie atendida.');
    $schedule = array_column(rows("SELECT * FROM horarios ORDER BY dia_semana$suffix"), null, 'dia_semana');
    $windows = [];
    foreach (['Entrada'=>$start, 'Saída'=>$end] as $label=>$day) {
        $h = $schedule[date('N', strtotime($day))] ?? null;
        ensure($h && $h['modo'] !== 'fechado', "$label indisponível em ".date('d/m', strtotime($day)).'. Escolha um dia de atendimento.');
        ensure($day !== $today || aceitaEntradaHoje($h), 'O atendimento de hoje já terminou.');
        $windows[] = $h['modo'] === '24h' ? '24 horas' : substr($h['abertura'],0,5).'–'.substr($h['fechamento'],0,5);
    }
    $peak = rows('SELECT COUNT(*) n FROM pernoites WHERE especie_id=? AND dia>=? AND dia<? GROUP BY dia ORDER BY n DESC LIMIT 1', [$id,$start,$end])[0]['n'] ?? 0;
    $free = $animal['vagas'] - $peak;
    ensure($free > 0, 'Sem vagas para todas as noites. Escolha outro período.');
    $days = (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
    $prices=tarifas($animal,$days,$lock);
    $cents=$prices['pix'];
    return compact('animal','free','days','cents','windows','prices');
}

function reserveStay(int $owner, array $pets, int $speciesId, string $start, string $end, int $quoted, string $notes, string $method='pix'): int
{
    global $db;
    $pets = array_unique(array_map('intval', $pets));
    sort($pets);
    ensure(count($pets)>0, 'Escolha ao menos um pet.');
    $quote = quoteStay($speciesId, $start, $end, true);
    ensure(count($pets) <= $quote['free'], 'Não há vagas para todos os pets nesse período.');
    ensure($quoted === ($quote['prices'][$method]??null), 'A diária mudou. Confira o novo valor antes de continuar.');
    rows('INSERT INTO reservas(tutor_id,entrada,saida,observacoes) VALUES(?,?,?,?)', [$owner,$start,$end,$notes]);
    $id = (int)$db->lastInsertId();
    foreach ($pets as $pet) {
        $record = rows('SELECT id,tutor_fornece_racao FROM pets WHERE id=? AND tutor_id=? AND especie_id=? FOR UPDATE', [$pet,$owner,$speciesId])[0] ?? null;
        ensure($record !== null, 'Escolha um pet seu da espécie selecionada.');
        rows('INSERT INTO reserva_pets(reserva_id,tutor_id,pet_id,especie_id,diaria,fornece_racao) VALUES (?,?,?,?,?,?)',
            [$id,$owner,$pet,$speciesId,$quote['animal']['diaria'],$record['tutor_fornece_racao']]);
    }
    rows('UPDATE reservas SET total_centavos=? WHERE id=?',[$quoted*count($pets),$id]);
    return $id;
}
