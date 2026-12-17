ALTER TABLE hotelpetmix.planos ADD COLUMN IF NOT EXISTS meses TINYINT UNSIGNED NOT NULL DEFAULT 1;
INSERT INTO hotelpetmix.planos(codigo,nome,mensalidade,meses,pagamento_demo)
SELECT 'semestral','Semestral',163.90,6,pagamento_demo FROM hotelpetmix.planos WHERE codigo='completo'
AND NOT EXISTS (SELECT 1 FROM hotelpetmix.planos WHERE codigo='semestral');
INSERT INTO hotelpetmix.planos(codigo,nome,mensalidade,meses,pagamento_demo)
SELECT 'anual','Anual',299.90,12,pagamento_demo FROM hotelpetmix.planos WHERE codigo='completo'
AND NOT EXISTS (SELECT 1 FROM hotelpetmix.planos WHERE codigo='anual');
