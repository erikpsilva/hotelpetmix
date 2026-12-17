<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/provisionar.php';

function instalarDemo(PDO $db, string $password): void
{
    $db->exec('CREATE DATABASE hpmdemo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db->exec('USE hpmdemo');
    instalarEstrutura($db);
    $db->exec("CREATE USER 'hpmdemo'@'localhost' IDENTIFIED BY '$password'");
    $db->exec("GRANT SELECT ON hpmdemo.* TO 'hpmdemo'@'localhost'");
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table !== 'pernoites') {
            $db->exec("GRANT INSERT,UPDATE,DELETE ON hpmdemo.$table TO 'hpmdemo'@'localhost'");
        }
    }
    $db->exec("INSERT INTO site(titulo,apresentacao,cor_primaria,cor_secundaria,endereco,publicado)
    VALUES ('Quintal Feliz','Um refúgio com jardim, brincadeiras e atenção individual para o seu pet aproveitar cada dia enquanto você viaja.','#12483e','#ffb755','Atibaia, SP',1)");
    $db->exec("UPDATE horarios SET modo='horario', abertura='08:00', fechamento='18:00' WHERE dia_semana<=6");
    $db->exec("UPDATE especies SET atende=1,vagas=IF(id=1,8,4),diaria=IF(id=1,95,75) WHERE id<=2");
    $db->exec("INSERT INTO servicos(nome,descricao,preco) VALUES
    ('Hospedagem','Quartos aconchegantes, passeios e uma rotina adaptada aos hábitos de cada hóspede.',75),
    ('Creche durante o dia','Atividades em pequenos grupos e tempo para descansar depois das brincadeiras.',55),
    ('Banho de despedida','Um banho antes da volta para casa, com produtos próprios para cada pelagem.',45)");
    $db->exec("INSERT INTO tutores(nome,cpf,email,nascimento,telefone) VALUES
    ('Camila Alves','00000000191','a@example.invalid','1991-04-21','11000000000'),
    ('Bruno Lima','00000000272','b@example.invalid','1994-06-28','11000000000')");
    foreach (['Mel','Tobias','Luna','Bento','Pipoca','Nina','Fred','Amora','Theo'] as $i=>$nome) {
        $tutor = 1+$i%2;
        $species = $i%3===2 ? 2 : 1;
        $sex = in_array($i,[0,2,4,5,7]) ? 'femea':'macho';
        $db->exec("INSERT INTO pets(tutor_id,especie_id,nome,sexo) VALUES ($tutor,$species,'$nome','$sex')");
        $start = [-2,0,0,-3,-1,0,1,2,3][$i];
        $end = [0,4,3,2,4,2,5,6,6][$i];
        $state = $start<0 ? 'hospedado' : ($i===5 ? 'solicitada':'confirmada');
        $db->exec("INSERT INTO reservas(tutor_id,entrada,saida,estado) VALUES ($tutor,CURDATE()+INTERVAL $start DAY,CURDATE()+INTERVAL $end DAY,'confirmada')");
        $pet = $i+1;
        $db->exec("INSERT INTO reserva_pets VALUES ($pet,$tutor,$pet,$species,IF($species=1,95,75),NULL)");
        $db->exec("UPDATE reservas SET estado='$state',check_in=IF('$state'='hospedado',entrada,NULL) WHERE id=$pet");
    }
    $db->exec("INSERT INTO financeiro(tipo,descricao,valor,vencimento,quitado_em) VALUES
    ('receita','Hospedagens da semana',1425,CURDATE(),NOW()),('despesa','Material de limpeza',120,CURDATE(),NOW()),
    ('receita','Diárias de Mel',190,CURDATE(),NULL)");
    simularCarteiraDemo($db);
}

function simularCarteiraDemo(PDO $db): void
{
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'hpmdemo') {
        throw new LogicException('Use apenas o banco da demonstração.');
    }
    if ($db->query("SELECT 1 FROM carteira WHERE ambiente='demo' LIMIT 1")->fetchColumn()) return;

    // Valores em centavos. Movimentos fictícios sem cobrança ou transferência externa.
    $db->exec("INSERT INTO carteira
        (referencia,ambiente,tipo,descricao,pessoa,metodo,bruto,taxa,estado) VALUES
        (LEFT(SHA2('hpmdemo-link-1',256),48),'demo','link','Link de teste','Camila Alves','pix',10000,0,'disponivel'),
        (LEFT(SHA2('hpmdemo-saque-1',256),48),'demo','saque','Saque de teste',NULL,'pix',1000,100,'disponivel'),
        (LEFT(SHA2('hpmdemo-saque-2',256),48),'demo','saque','Saque de teste',NULL,'pix',2000,100,'disponivel'),
        (LEFT(SHA2('hpmdemo-reserva-1',256),48),'demo','reserva','Pacote de 5 diárias de teste','Bruno Lima','cartao',45000,0,'disponivel')");
}

if (realpath($argv[0]) === __FILE__) {
    require __DIR__ . '/migrate.php';
}
