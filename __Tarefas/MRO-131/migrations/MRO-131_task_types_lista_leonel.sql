-- =====================================================
-- MRO-131 - Task Types: adota lista oficial (Leonel)
--
-- Fonte: TIPOS DE CAMPOS rev. 02.xlsx / aba (5)Task Type
--
-- Regra de negocio (MRO-131): mro_task_types passa a
-- conter SOMENTE os tipos da lista enviada pelo Leonel.
-- - Removidos os tipos que NAO estao na lista: NRC, OA, RET
-- - RST adota o nome da lista: "Restoration"
-- - Inseridos os novos tipos da lista
--
-- OBS: mro_tasks.task_type NAO possui FK para mro_task_types
-- (tabela apenas de dominio/lookup do formulario). Tasks
-- antigas com task_type = 'NRC' continuam com o valor
-- gravado, mas o campo deixa de oferecer NRC como opcao.
-- =====================================================

-- 1) Conferencia antes (opcional)
SELECT type_code, type_name FROM mro_task_types ORDER BY type_code;

-- 2) Remove os tipos fora da lista do Leonel
DELETE FROM mro_task_types
WHERE type_code IN ('NRC', 'OA', 'RET');

-- 3) Sincroniza os 16 tipos da lista (upsert: insere novos
--    e atualiza nome dos existentes, ex.: RST -> Restoration)
INSERT INTO mro_task_types (type_code, type_name, is_all_day_default) VALUES
('OPC',  'Operational Check',                   false),
('FNC',  'Functional Check',                    false),
('VCK',  'Visual Check',                        false),
('GVI',  'General Visual Inspection',           false),
('DET',  'Detailed Inspection',                 false),
('SDI',  'Special Detailed Inspection',         false),
('CPCP', 'Corrosion Prevention Control Program',false),
('LUB',  'Lubrication',                         false),
('SVC',  'Servicing',                           false),
('RST',  'Restoration',                         false),
('DIS',  'Discard',                             false),
('STO',  'Storage Tasks',                       false),
('AD',   'Airworthiness Directive',             false),
('MOD',  'Modification',                        false),
('EXEC', 'Execution',                           false),
('PDGX', 'Digex Procedure',                     false)
ON CONFLICT (type_code)
DO UPDATE SET type_name = EXCLUDED.type_name,
              is_all_day_default = EXCLUDED.is_all_day_default;

-- 4) Conferencia depois (opcional)
SELECT type_code, type_name FROM mro_task_types ORDER BY type_code;
