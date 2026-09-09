-- =====================================================
-- MRO-131 - Item 01: Status do Projeto como lista fixa
-- Lista: PLANNING, EXECUTION, COMPLETED
--
-- 1) Normaliza os dados existentes (valores legados):
--      IN PROGRESS -> EXECUTION
--      ACTIVE       -> EXECUTION
--      PLANNED      -> PLANNING
-- 2) Adiciona CHECK constraint garantindo que somente
--    os 3 valores da lista sejam gravados no banco.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT project_status, COUNT(*) AS qtd
FROM mro_projects
GROUP BY project_status
ORDER BY 2 DESC;

-- 2) Normalizacao dos dados existentes
UPDATE mro_projects SET project_status = 'EXECUTION'
WHERE project_status IN ('IN PROGRESS', 'ACTIVE');

UPDATE mro_projects SET project_status = 'PLANNING'
WHERE project_status = 'PLANNED';

-- 3) Conferencia depois (opcional)
SELECT project_status, COUNT(*) AS qtd
FROM mro_projects
GROUP BY project_status
ORDER BY 2 DESC;

-- 4) Trava de integridade: somente os valores da lista
ALTER TABLE mro_projects
    ADD CONSTRAINT chk_mro_projects_project_status
    CHECK (project_status IN ('PLANNING', 'EXECUTION', 'COMPLETED'));

-- 5) Documentacao da coluna
COMMENT ON COLUMN mro_projects.project_status IS
    'Status do projeto. Lista fixa: PLANNING (planejamento), EXECUTION (execucao), COMPLETED (concluido). Valor padrao: PLANNING.';
