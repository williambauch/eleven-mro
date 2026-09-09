-- =====================================================
-- MRO-131 - Correcao Bug 1: assignments sem project_id
--
-- Contexto: a Fase 4 da importacao P6 (ctrl_import_excel)
-- criava mro_task_assignments SEM preencher project_id.
-- Correcao aplicada no codigo (INSERT agora inclui
-- project_id). Este script trata os dados legados:
--
-- 1) DELETE: remove os 241 assignments do projeto 26
--    (importacao de teste de hoje) que nao possuem
--    timesheet - serao recriados na reimportacao com o
--    project_id correto.
--
-- 2) BACKFILL (UPDATE): preenche o project_id dos demais
--    assignments sem projeto (projetos 21-24, todos
--    NOT_STARTED e sem timesheet) a partir da task.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT COUNT(*) AS sem_projeto_antes FROM mro_task_assignments WHERE project_id IS NULL;

-- 2) DELETE dos assignments da importacao de teste do projeto 26
--    (apenas NOT_STARTED e sem timesheet)
DELETE FROM mro_task_assignments a
WHERE a.project_id IS NULL
  AND a.status_code = 'NOT_STARTED'
  AND NOT EXISTS (SELECT 1 FROM mro_timesheet ts WHERE ts.assignment_id = a.assignment_id)
  AND EXISTS (
      SELECT 1 FROM mro_tasks t
      WHERE t.task_id = a.task_id AND t.project_id = 26
  );

-- 3) Backfill: preenche project_id dos demais assignments sem projeto
--    (projetos 21-24 - todos NOT_STARTED e sem timesheet)
UPDATE mro_task_assignments a
SET project_id = t.project_id
FROM mro_tasks t
WHERE t.task_id = a.task_id
  AND a.project_id IS NULL
  AND a.status_code = 'NOT_STARTED'
  AND NOT EXISTS (SELECT 1 FROM mro_timesheet ts WHERE ts.assignment_id = a.assignment_id);

-- 4) Conferencia depois (opcional)
SELECT COUNT(*) AS sem_projeto_depois FROM mro_task_assignments WHERE project_id IS NULL;
