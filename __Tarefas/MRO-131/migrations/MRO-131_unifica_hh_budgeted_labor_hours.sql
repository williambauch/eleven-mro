-- =====================================================
-- MRO-131 - Item 05: Unifica HH em budgeted_labor_hours
--
-- Regra de negocio: o campo de horas de mao de obra da
-- task passa a ser UNICO: budgeted_labor_hours.
-- estimated_hours foi descontinuado da logica/telas
-- (coluna mantida no banco por seguranca/historico).
--
-- Este script preenche budgeted_labor_hours com a soma
-- das horas orcadas (budgeted_hours) dos recursos LABOR
-- de mro_task_resources, para TODAS as tasks (rotinas
-- importadas e NRCs manuais).
--
-- Tasks SEM recursos LABOR alocados ficam com o campo
-- vazio (NULL) - regra definida.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT
    COUNT(*) AS total_tasks,
    COUNT(budgeted_labor_hours) FILTER (WHERE budgeted_labor_hours > 0) AS com_budget,
    COUNT(estimated_hours) FILTER (WHERE estimated_hours > 0) AS com_estimated
FROM mro_tasks;

-- 2) Preenche budgeted_labor_hours a partir dos LABOR alocados.
--    So atualiza quando ha labors; sem labors permanece o valor atual.
UPDATE mro_tasks t
SET budgeted_labor_hours = sub.total_labor
FROM (
    SELECT tr.task_id,
           COALESCE(SUM(tr.budgeted_hours), 0) AS total_labor
    FROM mro_task_resources tr
    JOIN mro_resources r ON r.resource_code = tr.resource_code
    WHERE r.resource_type = 'LABOR'
    GROUP BY tr.task_id
    HAVING COALESCE(SUM(tr.budgeted_hours), 0) > 0
) sub
WHERE sub.task_id = t.task_id;

-- 3) Zera budgeted_labor_hours nas tasks que ficaram sem LABOR
--    (regra: sem labors alocados -> vazio), preservando as que ja tinham
--    valor proprio vindo do P6 mas nao possuem labors? NAO - regra definida:
--    sem labors fica vazio.
UPDATE mro_tasks t
SET budgeted_labor_hours = NULL
WHERE NOT EXISTS (
    SELECT 1
    FROM mro_task_resources tr
    JOIN mro_resources r ON r.resource_code = tr.resource_code
    WHERE tr.task_id = t.task_id
      AND r.resource_type = 'LABOR'
);

-- 4) Conferencia depois (opcional)
SELECT
    COUNT(*) AS total_tasks,
    COUNT(budgeted_labor_hours) FILTER (WHERE budgeted_labor_hours > 0) AS com_budget,
    ROUND(AVG(budgeted_labor_hours) FILTER (WHERE budgeted_labor_hours > 0), 2) AS media_budget
FROM mro_tasks;
