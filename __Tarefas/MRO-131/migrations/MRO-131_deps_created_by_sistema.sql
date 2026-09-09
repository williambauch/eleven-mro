-- =====================================================
-- MRO-131 - Padroniza created_by em mro_task_dependencies
--
-- A tabela mro_task_dependencies nao possuia default em
-- created_by, deixando NULL os registros criados pela
-- importacao P6. Padroniza com 'Sistema' (mesmo default
-- usado em mro_tasks) para rastrear a origem dos dados.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT created_by, COUNT(*) AS qtd
FROM mro_task_dependencies
GROUP BY created_by;

-- 2) Atualiza os registros existentes sem origem (NULL)
UPDATE mro_task_dependencies
SET created_by = 'Sistema'
WHERE created_by IS NULL;

-- 3) Adiciona default na coluna (padrao de mro_tasks)
ALTER TABLE mro_task_dependencies
    ALTER COLUMN created_by SET DEFAULT 'Sistema'::character varying;

-- 4) Conferencia depois (opcional)
SELECT created_by, COUNT(*) AS qtd
FROM mro_task_dependencies
GROUP BY created_by;
