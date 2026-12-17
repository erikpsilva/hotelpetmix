-- 007 · Gestão de administradores da central. Seguro para reexecutar no MariaDB.
-- ativo: inativo não entra na central. excluido_em: exclusão de quem tem histórico (os dados pessoais são anonimizados
-- e o registro permanece só para a auditoria em historico_central).
ALTER TABLE hotelpetmix.admin_usuarios
    ADD COLUMN IF NOT EXISTS ativo BOOLEAN NOT NULL DEFAULT TRUE AFTER nivel_acesso,
    ADD COLUMN IF NOT EXISTS ultimo_acesso DATETIME NULL AFTER ativo,
    ADD COLUMN IF NOT EXISTS excluido_em DATETIME NULL AFTER ultimo_acesso;
