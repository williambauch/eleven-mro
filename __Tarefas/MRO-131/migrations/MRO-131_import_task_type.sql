-- =====================================================
-- MRO-131 - Mapeia Task Type na importacao P6 (aba TASK)
--
-- Adiciona ao mapeamento da aba TASK (map_id 1):
--   coluna 34 (Task Type) -> mro_tasks.task_type (LOOKUP_TASK_TYPE)
--
-- Regra de negocio (MRO-131): o codigo do P6 precisa
-- existir em mro_task_types (lista oficial do Leonel).
-- Se nao existir correspondencia, o campo fica vazio
-- (NULL) na task.
-- =====================================================

-- 1) Task Type: coluna 34 do Excel -> task_type
INSERT INTO mro_import_columns (map_id, excel_header_name, db_column_name, conversion_rule, is_active)
SELECT 1, '34', 'task_type', 'LOOKUP_TASK_TYPE', true
WHERE NOT EXISTS (
    SELECT 1 FROM mro_import_columns
    WHERE map_id = 1 AND excel_header_name = '34'
);

-- 2) Conferencia (opcional)
SELECT excel_header_name, db_column_name, conversion_rule, is_active
FROM mro_import_columns
WHERE map_id = 1
ORDER BY excel_header_name::int;
