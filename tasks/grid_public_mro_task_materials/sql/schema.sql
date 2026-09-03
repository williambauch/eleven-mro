SELECT
    tm.task_material_id AS task_material_id,
    tm.task_id AS task_id,
    tm.material_id AS material_id,
    m.part_number AS part_number,
    m.description AS description,
    m.product_code AS product_code,
    m.is_blocking_task AS is_blocking_task,
    CONCAT(m.part_number, ' - ', m.description) AS material_descricao,
    tm.planned_qty AS planned_qty,
    COALESCE(tm.committed_qty, 0) AS committed_qty,
    tm.is_applied AS is_applied,
    tm.applied_qty AS applied_qty,
    tm.batch_sn AS batch_sn,
    tm.committed_unit_cost AS committed_unit_cost,
    tm.committed_total_cost AS committed_total_cost,
    tm.material_source AS material_source,
    tm.unit_cost AS unit_cost,
    tm.total_cost AS total_cost,
    tm.separated_at AS separated_at,
    tm.separated_by AS separated_by,
    (tm.separated_at IS NOT NULL) AS is_separated,
    -- MRO-133: campo virtual de SITUAÇÃO do material para a programação entender
    -- o que já foi bipado e o que precisa de ação:
    --   JA_BIPADO      = já separado pela provedoria (separated_at preenchido)
    --   NAO_BLOQUEANTE = não bloqueia a task (is_blocking_task = false) — não bipa
    --   APLICADO       = já aplicado (is_applied = true) — não bipa
    --   SEM_SALDO      = sem saldo empenhado p/ cobrir o planejado (committed < planned)
    --   PRECISA_BIPAR  = elegível e aguardando separação
    CASE
        WHEN tm.separated_at IS NOT NULL THEN 'JA_BIPADO'
        WHEN m.is_blocking_task IS NOT TRUE THEN 'NAO_BLOQUEANTE'
        WHEN tm.is_applied IS TRUE THEN 'APLICADO'
        WHEN COALESCE(tm.committed_qty, 0) < tm.planned_qty THEN 'SEM_SALDO'
        ELSE 'PRECISA_BIPAR'
    END AS situacao
FROM
    "public".mro_task_materials tm
JOIN
    "public".mro_materials m ON m.material_id = tm.material_id
WHERE tm.task_id = [task_id]
ORDER BY (tm.separated_at IS NOT NULL) DESC, m.part_number ASC