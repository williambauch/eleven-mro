-- =====================================================
-- MRO-131 - Item 05: Fallback de transicao do HH
--
-- Complemento do MRO-131_unifica_hh_budgeted_labor_hours.
-- Apos a unificacao, tasks SEM recursos LABOR alocados
-- ficaram com budgeted_labor_hours = NULL. Para nenhuma
-- task perder horas de uma hora para outra, este script
-- copia o valor de estimated_hours (legado) como fallback
-- onde budgeted_labor_hours esta vazio/nulo.
--
-- Regra: budgeted_labor_hours = estimated_hours somente
-- quando budgeted_labor_hours IS NULL/0 E estimated_hours > 0.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT
    COUNT(*) FILTER (WHERE budgeted_labor_hours IS NULL AND COALESCE(estimated_hours,0) > 0) AS vai_receber_fallback
FROM mro_tasks;

-- 2) Fallback: copia estimated_hours onde budgeted_labor_hours esta vazio
UPDATE mro_tasks
SET budgeted_labor_hours = estimated_hours
WHERE (budgeted_labor_hours IS NULL OR budgeted_labor_hours = 0)
  AND COALESCE(estimated_hours, 0) > 0;

-- 3) Conferencia depois (opcional)
SELECT
    COUNT(*) AS total_tasks,
    COUNT(budgeted_labor_hours) FILTER (WHERE budgeted_labor_hours > 0) AS com_budget,
    COUNT(estimated_hours) FILTER (WHERE estimated_hours > 0) AS com_estimated,
    COUNT(*) FILTER (WHERE (budgeted_labor_hours IS NULL OR budgeted_labor_hours = 0)
                      AND COALESCE(estimated_hours,0) > 0) AS ainda_sem_hh
FROM mro_tasks;
