-- =====================================================
-- MRO-131 - Mapeia CALIBRATED TOOLS REQUIRED na importacao
--
-- Adiciona ao mapeamento da aba TASK (map_id 1):
--   coluna 58 (CALIBRATED TOOLS REQUIRED, Y/N)
--   -> mro_tasks.is_calibrated_tool (BOOLEAN_YN)
--
-- Regra: Y/S -> true, N/vazio -> false.
-- =====================================================

-- 1) Mapeamento da coluna 58
INSERT INTO mro_import_columns (map_id, excel_header_name, db_column_name, conversion_rule, is_active)
SELECT 1, '58', 'is_calibrated_tool', 'BOOLEAN_YN', true
WHERE NOT EXISTS (
    SELECT 1 FROM mro_import_columns
    WHERE map_id = 1 AND excel_header_name = '58'
);

-- 2) Conferencia (opcional)
SELECT excel_header_name, db_column_name, conversion_rule, is_active
FROM mro_import_columns
WHERE map_id = 1
ORDER BY excel_header_name::int;
