-- ============================================================================
-- MRO-133: provider_divergence_note (Nota de divergência da provedoria)
--
-- Campo de texto livre onde a PROVEDORIA descreve o problema/divergência
-- encontrado durante a separação dos materiais (Obj 02). A PROGRAMAÇÃO lê
-- esta nota para saber qual material está divergente e qual o problema,
-- antes de corrigir os materiais e rodar a Regra Mestra de Liberação.
--
-- Preenchido em: grid_provedoria_release > form_provider_divergence_note
-- Lido em:        grid_public_mro_task_materials / form_public_mro_tasks
--
-- Semântica: campo de histórico - NAO e limpo na saida da fila (como o
-- provider_pack_status), preservando o motivo da divergencia.
-- ============================================================================

ALTER TABLE "public".mro_tasks
    ADD COLUMN IF NOT EXISTS provider_divergence_note text;

COMMENT ON COLUMN "public".mro_tasks.provider_divergence_note IS
    'Nota de divergencia/falta de material registrada pela provedoria na separacao (Obj 02). Texto livre descrito no momento do envio para a programacao. A programacao le esta nota para corrigir os materiais. Nunca e limpo na saida da fila - preserva o historico do motivo.';
