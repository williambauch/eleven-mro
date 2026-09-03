-- ============================================================================
-- MRO-133: Atualiza documentacao do provider_pack_status
--
-- Novo valor PROVIDER_CONTINUE:
--   Programacao devolve a task para a provedoria continuar bipando apos
--   resolver a divergencia (ainda ha material bloqueante). O status_code e
--   PRESERVADO (PENDING_PROVIDER ou RELEASE_PARTIAL).
--
-- Novo valor RESOLVED_BY_PROG:
--   Programacao resolveu a divergencia SEM material bloqueante -> RELEASED.
--   Marca o fim da bipagem com resolucao pela programacao.
--
-- Regra: o campo NUNCA e limpo na saida da fila - vira historico do pacote.
-- ============================================================================

COMMENT ON COLUMN "public".mro_tasks.provider_pack_status IS
    'Status do pacote da provedoria. Campo forte: so muda por fluxo oficial, nunca manualmente. Valores: PENDING (entrou na fila), IN_PROGRESS (bipando), PARTIAL_OK (parcial Obj 01 - verde), PARTIAL_DIVERGENCE (parcial Obj 02 - vermelho, aguarda envio p/ programacao), COMPLETED (100% bipado, aguarda grid), PROVIDER_CONTINUE (programacao devolveu p/ continuar bipando, status_code preservado), RESOLVED_BY_PROG (programacao resolveu e liberou RELEASED). Nunca e limpo na saida da fila - preserva o historico do pacote.';
