-- ============================================================================
-- MRO-133: provider_pack_status (Status do pacote da Provedoria)
--
-- Campo FORTE de andamento da provedoria na mro_tasks. Diferente da flag
-- is_blocked_material (que pode ser alternada manualmente pelo btn_mat), este
-- campo so muda por fluxo oficial:
--   - Bip de Saida (blank_mro_provedoria_bip): PENDING/IN_PROGRESS/PARTIAL_OK/
--     PARTIAL_DIVERGENCE/COMPLETED
--   - Regra Mestra de Liberacao (programacao): limpa (NULL) ao re-liberar
--   - Liberacao TOTAL/PARCIAL (grid_provedoria_release): limpa (NULL)
--
-- Valores:
--   NULL               = sem pacote da provedoria (task normal)
--   PENDING            = entrou na fila da provedoria (aguarda separacao)
--   IN_PROGRESS        = separacao em andamento (1o material bipado)
--   PARTIAL_OK         = Obj 01: parcial sem divergencia (caixa verde)
--   PARTIAL_DIVERGENCE = Obj 02: parcial com divergencia/falta (caixa vermelha,
--                        aguarda conferencia da programacao - TRAVA o bip)
--   COMPLETED          = 100% separado, pacote pronto (aguarda liberacao)
-- ============================================================================

ALTER TABLE "public".mro_tasks
    ADD COLUMN IF NOT EXISTS provider_pack_status varchar(30);

COMMENT ON COLUMN "public".mro_tasks.provider_pack_status IS
    'Status do pacote da provedoria (PENDING/IN_PROGRESS/PARTIAL_OK/PARTIAL_DIVERGENCE/COMPLETED).';

-- ============================================================================
-- BACKFILL dos dados atuais (dev)
--   - PENDING_PROVIDER  -> PENDING (aguarda separacao)
--   - RELEASE_PARTIAL   -> PARTIAL_DIVERGENCE se caixa vermelha (is_blocked_material
--                          = true), senao PARTIAL_OK (caixa verde)
-- ============================================================================
UPDATE "public".mro_tasks
   SET provider_pack_status = 'PENDING'
 WHERE status_code = 'PENDING_PROVIDER'
   AND (provider_pack_status IS NULL OR provider_pack_status = '');

UPDATE "public".mro_tasks
   SET provider_pack_status = CASE
         WHEN is_blocked_material IS TRUE THEN 'PARTIAL_DIVERGENCE'
         ELSE 'PARTIAL_OK'
       END
 WHERE status_code = 'RELEASE_PARTIAL'
   AND (provider_pack_status IS NULL OR provider_pack_status = '');
