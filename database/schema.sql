-- ============================================================================
-- Banco de dados: hotelpetmix
-- Central da plataforma. Cada estabelecimento recebe uma base hotel.sql.
-- Uso: mysql -u root < database/schema.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `hotelpetmix`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `hotelpetmix`;

CREATE TABLE IF NOT EXISTS `admin_usuarios` (
    `id`            INT      NOT NULL AUTO_INCREMENT,
    `nome_completo` VARCHAR(150) NOT NULL,
    `email`         VARCHAR(150) NOT NULL,
    `cpf`           VARCHAR(11)  NULL,
    `nivel_acesso`  ENUM('admin','editor','leitor') NOT NULL DEFAULT 'leitor',
    `ativo`         BOOLEAN      NOT NULL DEFAULT TRUE,
    `ultimo_acesso` DATETIME     NULL,
    `excluido_em`   DATETIME     NULL,
    `senha`         VARCHAR(255) NOT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`),
    UNIQUE KEY `cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    nome VARCHAR(100) NOT NULL,
    mensalidade DECIMAL(10,2) NOT NULL CHECK (mensalidade > 0),
    pagamento_demo BOOLEAN NOT NULL DEFAULT TRUE,
    ativo BOOLEAN NOT NULL DEFAULT TRUE
);

INSERT INTO planos (codigo, nome, mensalidade)
SELECT 'completo', 'HotelPetMix completo', 29.90
WHERE NOT EXISTS (SELECT 1 FROM planos WHERE codigo = 'completo');

CREATE TABLE IF NOT EXISTS hoteis (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    subdominio VARCHAR(63) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    responsavel VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    documento VARCHAR(14),
    telefone VARCHAR(15),
    estado ENUM('pendente','ativo','suspenso','cancelado') NOT NULL DEFAULT 'pendente',
    chave_banco CHAR(32) CHARACTER SET ascii UNIQUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativado_em DATETIME,
    CHECK (subdominio REGEXP '^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$'),
    CHECK (subdominio NOT IN ('www','admin','api','mail','app','login','ftp')),
    CHECK (documento REGEXP '^([0-9]{11}|[0-9]{14})$'),
    CHECK (estado <> 'ativo' OR (chave_banco IS NOT NULL AND ativado_em IS NOT NULL))
);

CREATE TABLE IF NOT EXISTS assinaturas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id BIGINT UNSIGNED NOT NULL,
    plano_id INT UNSIGNED NOT NULL,
    valor_mensal DECIMAL(10,2) NOT NULL CHECK (valor_mensal > 0),
    estado ENUM('pendente','ativa','atrasada','cancelada') NOT NULL DEFAULT 'pendente',
    inicio DATE,
    proximo_vencimento DATE,
    fim DATE,
    referencia_externa VARCHAR(160) UNIQUE,
    hotel_ativo BIGINT UNSIGNED GENERATED ALWAYS AS (IF(estado='ativa',hotel_id,NULL)) STORED UNIQUE,
    FOREIGN KEY (hotel_id) REFERENCES hoteis(id),
    FOREIGN KEY (plano_id) REFERENCES planos(id),
    CHECK (fim IS NULL OR fim >= inicio)
);

CREATE TABLE IF NOT EXISTS pagamentos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assinatura_id BIGINT UNSIGNED NOT NULL,
    provedor VARCHAR(60) NOT NULL,
    referencia VARCHAR(160) NOT NULL,
    valor DECIMAL(10,2) NOT NULL CHECK (valor > 0),
    estado ENUM('pendente','confirmado','recusado','estornado','cancelado') NOT NULL DEFAULT 'pendente',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmado_em DATETIME,
    competencia DATE,
    estornado_em DATETIME,
    INDEX recebimentos (confirmado_em),
    INDEX estornos (estornado_em),
    UNIQUE (provedor, referencia),
    FOREIGN KEY (assinatura_id) REFERENCES assinaturas(id),
    CHECK (estado <> 'confirmado' OR confirmado_em IS NOT NULL)
);

CREATE TABLE IF NOT EXISTS eventos_pagamento (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pagamento_id BIGINT UNSIGNED NOT NULL,
    provedor VARCHAR(60) NOT NULL,
    evento_externo VARCHAR(160) NOT NULL,
    recebido_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processado_em DATETIME,
    UNIQUE (provedor, evento_externo),
    FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id)
);

CREATE TABLE IF NOT EXISTS historico_central (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    administrador_id INT NOT NULL,
    acao VARCHAR(40) NOT NULL,
    registro_id BIGINT UNSIGNED NOT NULL,
    detalhe VARCHAR(255) NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (administrador_id) REFERENCES admin_usuarios(id)
);

CREATE TABLE IF NOT EXISTS contratacoes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sessao CHAR(64) NOT NULL UNIQUE,
    subdominio VARCHAR(63) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    hotel VARCHAR(150) NOT NULL,
    responsavel VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    telefone VARCHAR(15) NOT NULL,
    cpf CHAR(11) NOT NULL,
    senha_hash VARCHAR(255),
    plano_id INT UNSIGNED NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma ENUM('cartao','pix'),
    asaas_ambiente ENUM('homologacao','producao'),
    asaas_cliente VARCHAR(40),
    asaas_assinatura VARCHAR(40) UNIQUE,
    asaas_cobranca VARCHAR(40) UNIQUE,
    pix_copia_cola TEXT,
    pix_qr MEDIUMTEXT,
    consultado_em DATETIME,
    estado ENUM('aguardando','recusada','paga','pronta','falha') NOT NULL DEFAULT 'aguardando',
    expira DATETIME NOT NULL,
    hotel_id BIGINT UNSIGNED UNIQUE,
    pagamento_id BIGINT UNSIGNED UNIQUE,
    proxima_tentativa DATETIME,
    tentativas INT UNSIGNED DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (estado,proxima_tentativa),
    FOREIGN KEY (hotel_id) REFERENCES hoteis(id),
    FOREIGN KEY (plano_id) REFERENCES planos(id),
    FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id)
);
