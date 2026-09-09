-- =============================================
-- MRO-131 item 11 (FASE 2): Layout de colunas por usuario na lista de tarefas
--
-- Cria o campo public.sec_users.task_list_layout (varchar) que armazena a
-- configuracao de layout de colunas de CADA usuario para a grid de tarefas
-- (grid_public_mro_tasks).
--
-- Regra de negocio:
--   - Valor: lista de nomes de campos (reais do SQL principal + virtuais da
--     IDE) separados por virgula, ex.:
--       'task_id, task_description, status_badge, nr'
--   - Ordem da lista define a ordem das colunas (FASE 3 - reordenacao).
--   - Usuario sem valor (NULL/vazio) usa a LISTA PADRAO definida no metodo
--     mCarregarLayoutColunas().
--   - Editado via form separado baseado em sec_users expondo SOMENTE este
--     campo (campo Multi Select separado por virgula - configurado na IDE).
-- =============================================

ALTER TABLE public.sec_users
    ADD COLUMN IF NOT EXISTS task_list_layout character varying(500);

COMMENT ON COLUMN public.sec_users.task_list_layout IS
    'Layout de colunas do usuario na grid_public_mro_tasks (lista de nomes de campos separados por virgula; vazio = lista padrao)';
