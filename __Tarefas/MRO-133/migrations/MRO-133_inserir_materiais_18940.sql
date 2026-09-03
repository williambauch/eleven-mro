-- ============================================================
-- INSERT de 4 materiais para a task 18.940 (370853 - CLEAN AREAS
-- ABOVE CEILING, SIDEWALLS AND RETURN AIR GRILLES IN FORWARD
-- PASSENGER COMPARTMENT DRY AREA STA 360 TO 663.75) - teste MRO-133
-- Materials de aplicacao/reposicao (nao consumo descartavel)
-- committed_qty = planned_qty para entrarem na separacao
-- ============================================================

BEGIN;

INSERT INTO "public".mro_task_materials
    (task_id, material_id, planned_qty, is_applied, committed_qty, material_source, unit_cost, total_cost)
SELECT 18940, 4776, 1, false, 1, 'DIGEX', 17272.47, 17272.47
WHERE NOT EXISTS (SELECT 1 FROM mro_task_materials WHERE task_id = 18940 AND material_id = 4776);

INSERT INTO "public".mro_task_materials
    (task_id, material_id, planned_qty, is_applied, committed_qty, material_source, unit_cost, total_cost)
SELECT 18940, 5135, 1, false, 1, 'DIGEX', 6799.62, 6799.62
WHERE NOT EXISTS (SELECT 1 FROM mro_task_materials WHERE task_id = 18940 AND material_id = 5135);

INSERT INTO "public".mro_task_materials
    (task_id, material_id, planned_qty, is_applied, committed_qty, material_source, unit_cost, total_cost)
SELECT 18940, 5134, 1, false, 1, 'DIGEX', 6258.48, 6258.48
WHERE NOT EXISTS (SELECT 1 FROM mro_task_materials WHERE task_id = 18940 AND material_id = 5134);

INSERT INTO "public".mro_task_materials
    (task_id, material_id, planned_qty, is_applied, committed_qty, material_source, unit_cost, total_cost)
SELECT 18940, 4674, 1, false, 1, 'DIGEX', 16528.17, 16528.17
WHERE NOT EXISTS (SELECT 1 FROM mro_task_materials WHERE task_id = 18940 AND material_id = 4674);

COMMIT;

-- Verificacao:


 SELECT tm.task_material_id, m.part_number, m.description, tm.planned_qty, tm.committed_qty
 FROM mro_task_materials tm JOIN mro_materials m ON m.material_id = tm.material_id
 WHERE tm.task_id = 18940;
