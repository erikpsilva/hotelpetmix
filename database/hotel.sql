CREATE TABLE IF NOT EXISTS `admin_usuarios` (
    `id`            INT      NOT NULL AUTO_INCREMENT,
    `nome_completo` VARCHAR(150) NOT NULL,
    `email`         VARCHAR(150) NOT NULL,
    `cpf`           VARCHAR(11)  NOT NULL,
    `nivel_acesso`  ENUM('admin','editor','leitor') NOT NULL DEFAULT 'leitor',
    `senha`         VARCHAR(255) NOT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`),
    UNIQUE KEY `cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site (
    id TINYINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    titulo VARCHAR(160) NOT NULL,
    apresentacao TEXT,
    logo VARCHAR(512),
    cor_primaria CHAR(7) CHECK (cor_primaria REGEXP '^#[0-9a-fA-F]{6}$'),
    cor_secundaria CHAR(7) CHECK (cor_secundaria REGEXP '^#[0-9a-fA-F]{6}$'),
    whatsapp VARCHAR(15) CHECK (whatsapp REGEXP '^[0-9]{10,15}$'),
    endereco VARCHAR(255),
    fuso VARCHAR(64) NOT NULL DEFAULT 'America/Sao_Paulo',
    publicado BOOLEAN NOT NULL DEFAULT FALSE
);

CREATE TABLE IF NOT EXISTS fotos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    arquivo VARCHAR(512) NOT NULL,
    legenda VARCHAR(255),
    ordem SMALLINT UNSIGNED DEFAULT 0
);

CREATE TABLE IF NOT EXISTS servicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10,2) CHECK (preco >= 0),
    ativo BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS horarios (
    dia_semana TINYINT UNSIGNED PRIMARY KEY COMMENT '1 segunda a 7 domingo',
    modo ENUM('fechado','horario','24h') NOT NULL DEFAULT 'fechado',
    abertura TIME,
    fechamento TIME,
    CHECK (dia_semana BETWEEN 1 AND 7),
    CHECK ((modo='horario' AND abertura IS NOT NULL AND fechamento IS NOT NULL
        AND abertura >= '00:00:00' AND fechamento <= '24:00:00' AND abertura < fechamento)
        OR (modo<>'horario' AND abertura IS NULL AND fechamento IS NULL))
);

INSERT INTO horarios (dia_semana) VALUES (1),(2),(3),(4),(5),(6),(7)
ON DUPLICATE KEY UPDATE dia_semana=horarios.dia_semana;

CREATE TABLE IF NOT EXISTS especies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL UNIQUE,
    atende BOOLEAN NOT NULL DEFAULT FALSE,
    vagas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    diaria DECIMAL(10,2),
    CHECK (diaria >= 0),
    CHECK (atende IN (0,1) AND (atende=0 OR (vagas>0 AND diaria IS NOT NULL)))
);

INSERT INTO especies (nome) VALUES ('Cachorro'),('Gato'),('Coelho'),('Tartaruga'),('Cobra'),('Iguana')
ON DUPLICATE KEY UPDATE nome=especies.nome;

CREATE TABLE IF NOT EXISTS tutores (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE CHECK (cpf REGEXP '^[0-9]{11}$'),
    email VARCHAR(254) NOT NULL UNIQUE CHECK (email REGEXP '^[^ @]+@[^ @]+[.][^ @]+$'),
    nascimento DATE NOT NULL,
    telefone VARCHAR(15) NOT NULL CHECK (telefone REGEXP '^[0-9]{10,15}$'),
    senha_hash VARCHAR(255),
    cadastrado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tutor_id BIGINT UNSIGNED NOT NULL,
    especie_id INT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    sexo ENUM('macho','femea','desconhecido') NOT NULL,
    foto VARCHAR(512),
    raca VARCHAR(100),
    nascimento DATE,
    racao VARCHAR(255),
    tutor_fornece_racao BOOLEAN,
    doencas TEXT,
    alergias TEXT,
    cuidados TEXT,
    observacoes TEXT,
    UNIQUE (id,tutor_id,especie_id),
    FOREIGN KEY (tutor_id) REFERENCES tutores(id),
    FOREIGN KEY (especie_id) REFERENCES especies(id)
);

CREATE TABLE IF NOT EXISTS reservas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tutor_id BIGINT UNSIGNED NOT NULL,
    entrada DATE NOT NULL,
    saida DATE NOT NULL,
    estado ENUM('solicitada','confirmada','hospedado','concluida','cancelada') NOT NULL DEFAULT 'solicitada',
    pagamento_demo_centavos BIGINT UNSIGNED NULL,
    check_in DATETIME,
    check_out DATETIME,
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (id,tutor_id),
    INDEX (estado,entrada,saida),
    FOREIGN KEY (tutor_id) REFERENCES tutores(id),
    CHECK (saida > entrada),
    CHECK (check_out IS NULL OR (check_in IS NOT NULL AND check_out >= check_in))
);

CREATE TABLE IF NOT EXISTS reserva_pets (
    reserva_id BIGINT UNSIGNED NOT NULL,
    tutor_id BIGINT UNSIGNED NOT NULL,
    pet_id BIGINT UNSIGNED NOT NULL,
    especie_id INT UNSIGNED NOT NULL,
    diaria DECIMAL(10,2) NOT NULL CHECK (diaria >= 0),
    fornece_racao BOOLEAN,
    PRIMARY KEY (reserva_id,pet_id),
    FOREIGN KEY (reserva_id,tutor_id) REFERENCES reservas(id,tutor_id),
    FOREIGN KEY (pet_id,tutor_id,especie_id) REFERENCES pets(id,tutor_id,especie_id)
);

CREATE TABLE IF NOT EXISTS financeiro (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reserva_id BIGINT UNSIGNED,
    tipo ENUM('receita','despesa') NOT NULL,
    descricao VARCHAR(200) NOT NULL,
    valor DECIMAL(10,2) NOT NULL CHECK (valor > 0),
    vencimento DATE NOT NULL,
    quitado_em DATETIME,
    FOREIGN KEY (reserva_id) REFERENCES reservas(id)
);

-- Uma linha por pernoite. A saída não ocupa a noite seguinte.
CREATE TABLE IF NOT EXISTS pernoites (
    reserva_id BIGINT UNSIGNED NOT NULL,
    pet_id BIGINT UNSIGNED NOT NULL,
    especie_id INT UNSIGNED NOT NULL,
    dia DATE NOT NULL,
    PRIMARY KEY (pet_id,dia),
    INDEX (especie_id,dia),
    FOREIGN KEY (reserva_id,pet_id) REFERENCES reserva_pets(reserva_id,pet_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS acesso_tutor (
    chave CHAR(64) PRIMARY KEY,
    tentativas INT UNSIGNED NOT NULL DEFAULT 0,
    expira DATETIME NOT NULL,
    INDEX (expira)
);

CREATE TABLE IF NOT EXISTS convites_tutor (
    tutor_id BIGINT UNSIGNED PRIMARY KEY,
    codigo_hash CHAR(64) NOT NULL UNIQUE,
    expira DATETIME NOT NULL,
    FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE
);
DELIMITER $$
CREATE TRIGGER IF NOT EXISTS ocupar_vagas AFTER INSERT ON reserva_pets FOR EACH ROW
BEGIN
    DECLARE inicio, fim DATE;
    DECLARE limite, ocupadas INT;
    DECLARE situacao VARCHAR(20);
    SELECT entrada, saida, estado INTO inicio, fim, situacao FROM reservas WHERE id=NEW.reserva_id FOR UPDATE;
    IF situacao NOT IN ('solicitada','confirmada') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Reserva indisponível para inclusão de pets';
    END IF;
    SELECT IF(atende,vagas,0) INTO limite FROM especies WHERE id=NEW.especie_id FOR UPDATE;
    WHILE inicio < fim DO
        SELECT COUNT(*) INTO ocupadas FROM pernoites WHERE especie_id=NEW.especie_id AND dia=inicio FOR UPDATE;
        IF ocupadas >= limite THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Sem vagas para esta espécie no período';
        END IF;
        INSERT INTO pernoites VALUES (NEW.reserva_id,NEW.pet_id,NEW.especie_id,inicio);
        SET inicio=DATE_ADD(inicio, INTERVAL 1 DAY);
    END WHILE;
END$$

CREATE TRIGGER IF NOT EXISTS proteger_reserva BEFORE UPDATE ON reservas FOR EACH ROW
BEGIN
    IF OLD.entrada<>NEW.entrada OR OLD.saida<>NEW.saida OR OLD.tutor_id<>NEW.tutor_id
       OR (OLD.estado IN ('cancelada','concluida') AND OLD.estado<>NEW.estado) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Crie outra reserva para alterar período, tutor ou reabrir a estadia';
    END IF;
    IF NEW.estado='cancelada' THEN
        DELETE FROM pernoites WHERE reserva_id=OLD.id;
    END IF;
END$$

CREATE TRIGGER IF NOT EXISTS proteger_item BEFORE UPDATE ON reserva_pets FOR EACH ROW
BEGIN
    IF OLD.reserva_id<>NEW.reserva_id OR OLD.pet_id<>NEW.pet_id OR OLD.especie_id<>NEW.especie_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Não é possível transferir uma vaga';
    END IF;
END$$

CREATE TRIGGER IF NOT EXISTS conferir_capacidade BEFORE UPDATE ON especies FOR EACH ROW
BEGIN
    IF NEW.vagas < OLD.vagas AND EXISTS (
        SELECT dia FROM pernoites WHERE especie_id=OLD.id AND dia>=CURRENT_DATE
        GROUP BY dia HAVING COUNT(*)>NEW.vagas FOR UPDATE
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Capacidade inferior às reservas existentes';
    END IF;
END$$
CREATE PROCEDURE IF NOT EXISTS validar_tutor(IN documento CHAR(11), IN data_nascimento DATE)
BEGIN
    DECLARE posicao, soma1, soma2, digito INT DEFAULT 0;
    IF data_nascimento > CURRENT_DATE OR data_nascimento < '1900-01-01' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Data de nascimento inválida';
    END IF;
    IF CHAR_LENGTH(REPLACE(documento,LEFT(documento,1),''))=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='CPF inválido';
    END IF;
    WHILE posicao<9 DO
        SET digito=SUBSTRING(documento,posicao+1,1);
        SET soma1=soma1+digito*(10-posicao), soma2=soma2+digito*(11-posicao);
        SET posicao=posicao+1;
    END WHILE;
    SET digito=MOD(MOD(soma1*10,11),10);
    IF digito<>SUBSTRING(documento,10,1) OR MOD(MOD((soma2+digito*2)*10,11),10)<>RIGHT(documento,1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Dígitos do CPF inválidos';
    END IF;
END$$

CREATE TRIGGER IF NOT EXISTS validar_novo_tutor BEFORE INSERT ON tutores FOR EACH ROW
CALL validar_tutor(NEW.cpf,NEW.nascimento)$$

CREATE TRIGGER IF NOT EXISTS validar_edicao_tutor BEFORE UPDATE ON tutores FOR EACH ROW
CALL validar_tutor(NEW.cpf,NEW.nascimento)$$
CREATE TRIGGER IF NOT EXISTS saida_antecipada AFTER UPDATE ON reservas FOR EACH ROW
BEGIN
    IF NEW.estado='concluida' AND OLD.estado='hospedado' THEN
        DELETE FROM pernoites WHERE reserva_id=NEW.id AND dia>=DATE(NEW.check_out);
    END IF;
END$$
DELIMITER ;
