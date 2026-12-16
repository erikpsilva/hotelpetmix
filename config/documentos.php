<?php
declare(strict_types=1);

// Validação de CPF, CNPJ e telefones usada por todos os formulários. Recebe o valor com ou sem máscara.

function soDigitos(string $valor): string
{
    return preg_replace('/\D/', '', $valor);
}

function cpfValido(string $cpf): bool
{
    $cpf = soDigitos($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) $soma += (int)$cpf[$i] * ($t + 1 - $i);
        if ((($soma * 10) % 11) % 10 !== (int)$cpf[$t]) return false;
    }
    return true;
}

function cnpjValido(string $cnpj): bool
{
    $cnpj = soDigitos($cnpj);
    if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) return false;
    foreach ([12, 13] as $t) {
        $soma = 0;
        $peso = $t - 7;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$cnpj[$i] * $peso--;
            if ($peso < 2) $peso = 9;
        }
        $digito = $soma % 11 < 2 ? 0 : 11 - $soma % 11;
        if ($digito !== (int)$cnpj[$t]) return false;
    }
    return true;
}

function documentoValido(string $documento): bool
{
    $documento = soDigitos($documento);
    return strlen($documento) === 11 ? cpfValido($documento) : cnpjValido($documento);
}

// Telefone brasileiro com DDD: 10 dígitos (fixo) ou 11 começando com 9 (celular).
function telefoneValido(string $telefone): bool
{
    $telefone = soDigitos($telefone);
    return preg_match('/^[1-9]{2}(?:[2-8]\d{7}|9\d{8})$/D', $telefone) === 1;
}

// WhatsApp com DDI, DDD e número, até 15 dígitos (E.164).
function whatsappValido(string $numero): bool
{
    $numero = soDigitos($numero);
    return strlen($numero) >= 12 && strlen($numero) <= 15;
}
