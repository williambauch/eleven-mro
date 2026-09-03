-- =============================================
-- MRO-133: Novo status RELEASE_PARTIAL
-- Liberacao PARCIAL pela Provedoria (Gated Process):
--   - Cria os assignments de todas as skills da JIC
--   - Mantem is_blocked_material = true (icone vermelho acende)
--   - JIC continua na fila da provedoria aguardando material restante
--   - Apos separar 100%, provedoria faz a liberacao TOTAL (RELEASED)
--
-- Fluxo: PENDING_PROVIDER -> RELEASE_PARTIAL -> RELEASED
-- Idempotente: usa ON CONFLICT (status_code) DO UPDATE.
-- =============================================

INSERT INTO "public".mro_sys_status (status_code, module, label_ptbr, kanban_color, icon, display_order)
VALUES
('RELEASE_PARTIAL', 'TASKS', 'Liberação Parcial', '#fd7e14', 'fas fa-circle-half-stroke', 138)
ON CONFLICT (status_code) DO UPDATE
SET module         = EXCLUDED.module,
    label_ptbr     = EXCLUDED.label_ptbr,
    kanban_color   = EXCLUDED.kanban_color,
    icon           = EXCLUDED.icon,
    display_order  = EXCLUDED.display_order;

-- =============================================
-- Validacao
-- =============================================
-- SELECT status_code, label_ptbr, kanban_color, icon
-- FROM "public".mro_sys_status
-- WHERE status_code = 'RELEASE_PARTIAL';
