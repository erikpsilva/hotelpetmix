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
