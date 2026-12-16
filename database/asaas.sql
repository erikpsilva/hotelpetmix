-- 005 · Pagamento pelo Asaas (Pix e cartão) na contratação, com ambientes de homologação e produção.
-- Seguro para reexecutar no MariaDB. O ambiente ativo fica em configuracoes (grupo asaas); sem registro, vale homologação.
-- As chaves nunca ficam no banco: hotelpetmix-runtime/secrets/asaas.json (modelo em database/runtime/asaas.exemplo.json).
ALTER TABLE hotelpetmix.contratacoes
    ADD COLUMN IF NOT EXISTS forma ENUM('cartao','pix') NULL AFTER valor,
    ADD COLUMN IF NOT EXISTS asaas_ambiente ENUM('homologacao','producao') NULL AFTER forma,
    ADD COLUMN IF NOT EXISTS asaas_cliente VARCHAR(40) NULL AFTER forma,
    ADD COLUMN IF NOT EXISTS asaas_assinatura VARCHAR(40) NULL UNIQUE AFTER asaas_cliente,
    ADD COLUMN IF NOT EXISTS asaas_cobranca VARCHAR(40) NULL UNIQUE AFTER asaas_assinatura,
    ADD COLUMN IF NOT EXISTS pix_copia_cola TEXT NULL AFTER asaas_cobranca,
    ADD COLUMN IF NOT EXISTS pix_qr MEDIUMTEXT NULL AFTER pix_copia_cola,
    ADD COLUMN IF NOT EXISTS consultado_em DATETIME NULL AFTER pix_qr;
