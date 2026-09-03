-- ============================================================================
-- MRO-133: Status DIVERGENCE_PROVIDER (task aguardando programação)
--
-- A task entra neste status quando a provedoria finaliza a separação com
-- divergência/falta de material (Obj 02). A partir daí SOMENTE a programação
-- pode destravar via "Regra Mestra de Liberação" (btn_liberar_para_execucao).
--
-- Saídas (pela programação):
--   - com material bloqueante -> PENDING_PROVIDER/RELEASE_PARTIAL
--     + provider_pack_status = PROVIDER_CONTINUE (volta pro bip)
--   - sem material            -> RELEASED + provider_pack_status = RESOLVED_BY_PROG
-- ============================================================================

INSERT INTO "public".mro_sys_status (status_code, module, label_ptbr, kanban_color, icon, display_order)
VALUES ('DIVERGENCE_PROVIDER', 'TASKS', 'Divergência Provedoria', '#dc3545', 'fas fa-triangle-exclamation', 17)
ON CONFLICT (status_code) DO UPDATE SET
    module         = EXCLUDED.module,
    label_ptbr     = EXCLUDED.label_ptbr,
    kanban_color   = EXCLUDED.kanban_color,
    icon           = EXCLUDED.icon,
    display_order  = EXCLUDED.display_order;
