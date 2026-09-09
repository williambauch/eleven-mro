SELECT
    task_id AS task_id,
    wbs_id AS wbs_id,
    task_code AS task_code,
    task_name AS task_name,
    task_type AS task_type,
    is_nrc AS is_nrc,
    parent_task_id AS parent_task_id,
    root_task_id AS root_task_id,
    ata_chapter AS ata_chapter,
    jic_number AS jic_number,
    zone AS zone,
    requires_rii AS requires_rii,
    is_ojt_eligible AS is_ojt_eligible,
    status_code AS status_code,
    target_start AS target_start,
    target_end AS target_end,
    actual_start AS actual_start,
    actual_end AS actual_end,
    created_at AS created_at,
    updated_at AS updated_at,
    target_duration_hours AS target_duration_hours,
    skill_code AS skill_code,
    is_blocked_material AS is_blocked_material,
    is_blocked_tool AS is_blocked_tool,
    is_blocked_labor AS is_blocked_labor,
    is_critical_path AS is_critical_path,
    baseline_start AS baseline_start,
    baseline_end AS baseline_end,
    amm_reference AS amm_reference,
    access_panel AS access_panel,
    budgeted_labor_hours AS estimated_hours,
    instruction_text AS instruction_text,
    safety_warnings AS safety_warnings,
    tools_required AS tools_required,
    deferment_status AS deferment_status,
    deferment_reason AS deferment_reason,
    nrc_status AS nrc_status,
    project_id AS project_id,
    origin_document AS origin_document,
    document_reference AS document_reference,
    mpd_reference AS mpd_reference,
    budgeted_labor_hours AS budgeted_labor_hours,
    p6_actual_hours AS p6_actual_hours,
    COALESCE((
        SELECT SUM(a.actual_qty_hours)
        FROM mro_task_assignments a
        WHERE a.task_id = mro_tasks.task_id
    ), 0) AS consumed_hours,
    resource_list AS resource_list,
    phase_code AS phase_code,
    baseline_phase_code AS baseline_phase_code,
    frequency AS frequency,
    access_panels AS access_panels,
    zone_area AS zone_area,
    is_rii AS is_rii,
    is_oa AS is_oa,
    oa_hours AS oa_hours,
    oa_material_cost AS oa_material_cost,
    oa_batch_id AS oa_batch_id,
    estimated_material_cost AS estimated_material_cost,
    created_by AS created_by,
    corrective_action AS corrective_action,
    is_milestone AS is_milestone,
    is_blocked_predecessor AS is_blocked_predecessor,
    is_predecessor_manual AS is_predecessor_manual,
    pending_id AS pending_id,
    provider_pack_status AS provider_pack_status,
    CONCAT(task_code, ' - ', task_name) AS task_description,
    EXISTS (
        SELECT 1
        FROM mro_task_materials tm
        JOIN mro_materials m
            ON m.material_id = tm.material_id
        WHERE tm.task_id = mro_tasks.task_id
          AND (
              m.is_blocking_task IS TRUE
              OR m.is_blocking_task IS NULL
          )
    ) AS tem_provedoria
FROM public.mro_tasks;
