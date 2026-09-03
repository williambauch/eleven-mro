-- ============================================================================
-- ROLLBACK do teste de bipagem da JIC 379037 (task 19525)
-- MRO-133 - Provedoria - Bip de Saida
--
-- Restaura o estado ANTES do teste (dia 01/09/2026):
--   * Separacoes: 3 materiais originais (021200-24903, BACS38K1, BACS38K6)
--     + desfaz as 3 novas do teste (ALCOOL ISOPROPILICO, 220550/440, BACS38K7)
--   * provider_pack_status = 'PENDING' (valor do backfill da migration)
--   * is_blocked_material = false (caixa verde)
--   * status_code = 'PENDING_PROVIDER'
--   * Remove os logs de auditoria criados pelo teste
--     (PACK_PARTIAL_OK log 208 e PACK_PARTIAL_DIVERGENCE log 209)
--
-- OBS: este script e DESTRUTIVO apenas para os dados do teste. Nao altera
-- outros materiais nem historico anterior a 2026-09-01.
-- ============================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- 1. DESFAZ AS SEPARACOES CRIADAS NO TESTE (separated_at/separated_by -> NULL)
--    Materiais bipados durante o teste em 01/09/2026:
--      3117 = ALCOOL ISOPROPILICO
--      3113 = 220550/440
--      3039 = BACS38K7
-- ---------------------------------------------------------------------------
UPDATE "public".mro_task_materials
   SET separated_at = NULL,
       separated_by = NULL
 WHERE task_material_id IN (3117, 3113, 3039)
   AND task_id = 19525;

-- ---------------------------------------------------------------------------
-- 2. RESTAURA A TASK AO ESTADO ANTERIOR AO TESTE
--    provider_pack_status = PENDING (backfill), caixa verde, PENDING_PROVIDER
-- ---------------------------------------------------------------------------
UPDATE "public".mro_tasks
   SET provider_pack_status = 'PENDING',
       is_blocked_material  = false,
       status_code          = 'PENDING_PROVIDER'
 WHERE task_id = 19525;

-- ---------------------------------------------------------------------------
-- 3. REMOVE OS LOGS DE AUDITORIA CRIADOS PELO TESTE
--    (somente as acoes do teste em 01/09/2026; preserva o PENDING_PROVIDER
--    legitimo de 21/08/2026)
-- ---------------------------------------------------------------------------
DELETE FROM "public".mro_task_history
 WHERE task_id = 19525
   AND action_taken IN ('PACK_PARTIAL_OK', 'PACK_PARTIAL_DIVERGENCE')
   AND action_date >= '2026-09-01';

COMMIT;

-- ---------------------------------------------------------------------------
-- VERIFICACAO POS-ROLLBACK (executar apos o COMMIT se quiser conferir)
-- ---------------------------------------------------------------------------
-- SELECT task_id, status_code, is_blocked_material, provider_pack_status
--   FROM "public".mro_tasks WHERE task_id = 19525;
--
-- SELECT tm.task_material_id, m.part_number, tm.separated_at
--   FROM "public".mro_task_materials tm
--   JOIN "public".mro_materials m ON m.material_id = tm.material_id
--  WHERE tm.task_id = 19525 AND tm.separated_at IS NOT NULL
--  ORDER BY m.part_number;
--
-- SELECT log_id, action_taken, action_date FROM "public".mro_task_history
--  WHERE task_id = 19525 ORDER BY action_date DESC;
