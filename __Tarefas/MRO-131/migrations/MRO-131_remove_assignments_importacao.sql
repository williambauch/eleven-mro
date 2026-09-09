-- =====================================================
-- MRO-131 - Remove assignments gerados na importacao P6
--
-- Regra de negocio (MRO-131): a importacao do Primavera
-- NAO deve mais criar mro_task_assignments. Os assignments
-- serao criados somente quando a tarefa passar pela regra
-- mestra de liberacao executada pelo grupo de PROGRAMACAO.
--
-- Remove os 241 assignments criados no projeto 26 durante
-- os testes de importacao (somente NOT_STARTED e sem
-- timesheet - nenhuma hora apontada).
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT COUNT(*) AS assignments_proj26_antes
FROM mro_task_assignments
WHERE project_id = 26;

-- 2) Delete dos assignments do projeto 26 sem apontamento
DELETE FROM mro_task_assignments
WHERE project_id = 26
  AND status_code = 'NOT_STARTED'
  AND NOT EXISTS (SELECT 1 FROM mro_timesheet ts WHERE ts.assignment_id = mro_task_assignments.assignment_id);

-- 3) Conferencia depois (opcional)
SELECT COUNT(*) AS assignments_proj26_depois
FROM mro_task_assignments
WHERE project_id = 26;
