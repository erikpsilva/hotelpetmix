ALTER TABLE pagamentos
    ADD COLUMN competencia DATE NULL,
    ADD COLUMN estornado_em DATETIME NULL,
    ADD INDEX recebimentos (confirmado_em),
    ADD INDEX estornos (estornado_em);

CREATE TABLE IF NOT EXISTS historico_central (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    administrador_id INT NOT NULL,
    acao VARCHAR(40) NOT NULL,
    registro_id BIGINT UNSIGNED NOT NULL,
    detalhe VARCHAR(255) NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (administrador_id) REFERENCES admin_usuarios(id)
);
