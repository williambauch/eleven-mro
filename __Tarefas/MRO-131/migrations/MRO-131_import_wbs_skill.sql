-- =====================================================
-- MRO-131 - Mapeia WBS_ID e Skill Code Primary na
-- importacao P6 (aba TASK, map_id 1)
--
-- Adiciona ao mapeamento da aba TASK:
--   coluna 2  (WBS Code)  -> mro_tasks.wbs_id     (LOOKUP_WBS)
--   coluna 23 (Resource ID / Skill Primary) -> mro_tasks.skill_code (LOOKUP_SKILL)
--
-- Regra de negocio (MRO-131): sem equivalencia. Se o
-- WBS do P6 nao existir no cadastro global (mro_wbs),
-- ou o skill nao existir em mro_skills, o campo fica
-- vazio (NULL) na task.
-- =====================================================

-- 1) WBS_ID: coluna 2 do Excel -> wbs_id
INSERT INTO mro_import_columns (map_id, excel_header_name, db_column_name, conversion_rule, is_active)
SELECT 1, '2', 'wbs_id', 'LOOKUP_WBS', true
WHERE NOT EXISTS (
    SELECT 1 FROM mro_import_columns
    WHERE map_id = 1 AND excel_header_name = '2'
);

-- 2) Skill Code Primary: coluna 23 do Excel -> skill_code
INSERT INTO mro_import_columns (map_id, excel_header_name, db_column_name, conversion_rule, is_active)
SELECT 1, '23', 'skill_code', 'LOOKUP_SKILL', true
WHERE NOT EXISTS (
    SELECT 1 FROM mro_import_columns
    WHERE map_id = 1 AND excel_header_name = '23'
);

-- 3) Conferencia (opcional)
SELECT excel_header_name, db_column_name, conversion_rule, is_active
FROM mro_import_columns
WHERE map_id = 1
ORDER BY excel_header_name::int;
