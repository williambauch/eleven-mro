-- =============================================
-- MRO-131 item 09: view_gantt_datasource - agrupa fases sem cadastro
--
-- Regra de negocio:
--   - Fase CADASTRADA em mro_project_phases: mantem grupo proprio por fase
--     (F{projeto}_{fase}), nome = phase_name ("Numero - Descricao"),
--     ordenado por sort_order.
--   - Fase SEM cadastro (phase_code nao existe em mro_project_phases):
--     TODAS as tasks caem em UM UNICO grupo por projeto
--     (F{projeto}_PENDENTE), nome "Fases sem cadastro (aguardando Digex)",
--     phase_sort = 999 (fica apos as ordenadas).
--   - Nova coluna fase_sem_cadastro (boolean) para o front (blank_gantt)
--     aplicar marcador visual (cor + prefixo) nas linhas PHASE pendentes.
--
-- As fases serao cadastradas pela Digex via form_public_mro_project_phases;
-- quando cadastradas, a task automaticamente sai do grupo PENDENTE e passa
-- a ser agrupada pela fase correta (sem necessidade de nova alteracao).
-- =============================================

create or replace
view public.view_gantt_datasource
as
-- =============================================
-- ATENCAO: usa CREATE OR REPLACE - coluna nova fase_sem_cadastro
-- adicionada SEMPRE no FINAL da lista (apos task_sort_date), pois o
-- Postgres so permite acrescentar colunas no fim via CREATE OR REPLACE.
-- Se o erro 42P16 persistir, rode antes: DROP VIEW view_gantt_datasource;
-- =============================================
select
    'P'::text || p.project_id as id_unico,
    null::text as id_pai,
    p.project_name::character varying as nome_tarefa,
    p.p6_proj_id::character varying as codigo_atividade,
    p.start_date as data_inicio,
    p.end_date as data_fim,
    0 as progresso,
    'PROJECT'::text as tipo,
    null::text as predecessores,
    p.project_id,
    false as is_milestone,
    0 as phase_sort,
    '0001-01-01 00:00:00'::timestamp without time zone as task_sort_date,
    false as fase_sem_cadastro,
    to_char(p.start_date, 'YYYY-MM-DD"T00:00:00"') as data_inicio_str,
    to_char(p.end_date, 'YYYY-MM-DD"T00:00:00"') as data_fim_str
from
    mro_projects p
union all
select
    distinct on
    (t.project_id,
    -- Fase cadastrada agrupa pelo proprio codigo; sem cadastro agrupa em PENDENTE
    case when f.phase_code is not null then t.phase_code else 'PENDENTE' end)
    case
        when f.phase_code is not null then (('F'::text || t.project_id) || '_'::text) || t.phase_code::text
        else (('F'::text || t.project_id) || '_PENDENTE')
    end as id_unico,
    'P'::text || t.project_id as id_pai,
    case
        when f.phase_code is not null then f.phase_name
        else 'Fases Sem Cadastro em mro_project_phases'::character varying
    end as nome_tarefa,
    case
        when f.phase_code is not null then t.phase_code::text
        else 'PENDENTE'
    end as codigo_atividade,
    null::date as data_inicio,
    null::date as data_fim,
    0 as progresso,
    'PHASE'::text as tipo,
    null::text as predecessores,
    t.project_id,
    false as is_milestone,
    coalesce(f.sort_order, 999) as phase_sort,
    '0001-01-02 00:00:00'::timestamp without time zone as task_sort_date,
    case when f.phase_code is null then true else false end as fase_sem_cadastro,
    null::character varying as data_inicio_str,
    null::character varying as data_fim_str
from
    mro_tasks t
left join mro_project_phases f on
    t.phase_code::text = f.phase_code::text
union all
select
    t.task_id::text as id_unico,
    case
        when t.parent_task_id is not null then t.parent_task_id::text
        -- Task sem fase cadastrada aponta para o grupo PENDENTE unico
        when f.phase_code is not null then (('F'::text || t.project_id) || '_'::text) || t.phase_code::text
        else (('F'::text || t.project_id) || '_PENDENTE')
    end as id_pai,
    t.task_name::character varying as nome_tarefa,
    t.task_code::character varying as codigo_atividade,
    coalesce(t.target_start, t.actual_start, t.baseline_start) as data_inicio,
    case
        when t.is_milestone = true then coalesce(t.target_start, t.actual_start, t.baseline_start)
        when t.actual_start is not null and t.target_end is null and t.actual_end is null then t.actual_start
        else coalesce(t.target_end, t.actual_end, t.baseline_end)
    end as data_fim,
    case
        when t.status_code::text = 'COMPLETED'::text then 100
        when t.status_code::text = 'IN_PROGRESS'::text then 50
        else 0
    end as progresso,
    case
        when t.is_nrc = true then 'NRC'::text
        else 'TASK'::text
    end as tipo,
    (
    select
        string_agg(dep.predecessor_task_id || dep.dep_type::text, ','::text) as string_agg
    from
        mro_task_dependencies dep
    where
        dep.successor_task_id = t.task_id) as predecessores,
    t.project_id,
    coalesce(t.is_milestone, false) as is_milestone,
    coalesce(f.sort_order, 999) as phase_sort,
    coalesce(t.target_start, t.actual_start, t.baseline_start, '9999-12-31 00:00:00'::timestamp without time zone) as task_sort_date,
    case when f.phase_code is null then true else false end as fase_sem_cadastro,
    to_char(coalesce(t.target_start, t.actual_start, t.baseline_start), 'YYYY-MM-DD"T00:00:00"') as data_inicio_str,
    to_char(
        case
            when t.is_milestone = true then coalesce(t.target_start, t.actual_start, t.baseline_start)
            when t.actual_start is not null and t.target_end is null and t.actual_end is null then t.actual_start
            else coalesce(t.target_end, t.actual_end, t.baseline_end)
        end, 'YYYY-MM-DD"T00:00:00"') as data_fim_str
from
    mro_tasks t
left join mro_project_phases f on
    t.phase_code::text = f.phase_code::text;

-- =============================================
-- Validacao (apos executar):
-- 1) SELECT id_unico, nome_tarefa, tipo, fase_sem_cadastro
--    FROM view_gantt_datasource
--    WHERE project_id = 26 AND tipo = 'PHASE';
--    Deve retornar 1 linha: F26_PENDENTE / "Fases sem cadastro (aguardando Digex)"
--
-- 2) SELECT id_unico, data_inicio_str, data_fim_str
--    FROM view_gantt_datasource
--    WHERE id_unico IN ('P24', '30166');
--    Projeto (P24) deve vir com T00:00:00 (nao null) e task 30166 com
--    data_fim_str = '2023-06-02T00:00:00' (nao desloca 1 dia no JS).
-- =============================================
