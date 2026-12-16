-- ============================================================================
-- Banco de dados: petmix
-- Estrutura de controle de usuarios do painel administrativo.
-- Uso: mysql -u root < database/schema.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `petmix`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `petmix`;

CREATE TABLE IF NOT EXISTS `admin_usuarios` (
    `id`            INT(11)      NOT NULL AUTO_INCREMENT,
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
