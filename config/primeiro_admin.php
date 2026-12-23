<?php
declare(strict_types=1);

function criarPrimeiroAdmin(PDO $db, string $nome, string $email, string $cpf, #[SensitiveParameter] string $senha): bool
{
    if (!$db->query("SELECT GET_LOCK('hotelpetmix:primeiro_admin',5)")->fetchColumn()) {
        throw new DomainException('Tente novamente.');
    }
    try {
        if ($db->query("SELECT id FROM admin_usuarios WHERE nivel_acesso='admin' LIMIT 1")->fetchColumn()) {
            return false;
        }
        $nome = trim($nome);
        $email = mb_strtolower(trim($email));
        if ($nome === '' || mb_strlen($nome) > 150 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Confira o nome e o e-mail do administrador.');
        }
        $semCpf = PHP_SAPI === 'cli' && trim($cpf) === '';
        $cpf = preg_replace('/[.\s-]/', '', $cpf);
        if (!$semCpf) {
            if (!preg_match('/^[0-9]{11}$/D', $cpf) || count(array_unique(str_split($cpf))) === 1) {
                throw new DomainException('CPF inválido.');
            }
            for ($i = 9; $i <= 10; $i++) {
                $sum = 0;
                for ($j = 0; $j < $i; $j++) $sum += (int)$cpf[$j] * ($i + 1 - $j);
                if ((($sum * 10) % 11) % 10 !== (int)$cpf[$i]) {
                    throw new DomainException('Dígitos do CPF inválidos.');
                }
            }
        }
        if (mb_strlen($senha) < 8 || strlen($senha) > 72 || trim($senha) !== $senha || str_contains($senha, "\0")) {
            throw new DomainException('Use uma senha com pelo menos 8 caracteres e no máximo 72 bytes, sem espaços nas extremidades.');
        }
        $insert = $db->prepare("INSERT INTO admin_usuarios(nome_completo,email,cpf,senha,nivel_acesso) VALUES (?,?,?,?,'admin')");
        $insert->execute([$nome, $email, $cpf === '' ? null : $cpf, password_hash($senha, PASSWORD_DEFAULT)]);
        return true;
    } finally {
        $db->query("SELECT RELEASE_LOCK('hotelpetmix:primeiro_admin')");
    }
}
