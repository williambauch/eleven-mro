# MRO-131 item 11 - Lista de campos para o select do campo `task_list_layout`

> Uso: montar na IDE do ScriptCase o **campo Multi Select** (separado por vírgula)
> do form baseado em `sec_users` que edita `task_list_layout`.
>
> **id = nome do campo na aplicação** (valor salvo no banco)
> **descricao = label em tela** (exibido no Multi Select)
>
> A lista contempla TODOS os campos do SELECT principal da grid
> (`tasks/grid_public_mro_tasks/sql/schema.sql`) + os campos VIRTUAIS
> criados na IDE (que não existem no SELECT).

## Campos REAIS (existem no SQL principal da grid - colunas)

| id (valor salvo)      | descricao (label)              |
|-----------------------|--------------------------------|
| task_id               | Task Id                        |
| wbs_id                | WBS Id                         |
| task_code             | Task Code                      |
| task_name             | Task Name                      |
| task_type             | Task Type                      |
| is_nrc                | Is NRC                         |
| parent_task_id        | Parent Task Id                 |
| root_task_id          | Root Task Id                   |
| ata_chapter           | ATA Chapter                    |
| jic_number            | JIC Number                     |
| zone                  | Zone                           |
| requires_rii          | Requires RII                   |
| is_ojt_eligible       | Is OJT Eligible                |
| status_code           | Status Code                    |
| target_start          | Target Start                   |
| target_end            | Target End                     |
| actual_start          | Actual Start                   |
| actual_end            | Actual End                     |
| created_at            | Created At                     |
| updated_at            | Updated At                     |
| target_duration_hours | Target Duration Hours          |
| skill_code            | Skill Code                     |
| is_blocked_material   | Is Blocked Material            |
| is_blocked_tool       | Is Blocked Tool                |
| is_blocked_labor      | Is Blocked Labor               |
| is_critical_path      | Critical Path                  |
| baseline_start        | Baseline Start                 |
| baseline_end          | Baseline End                   |
| amm_reference         | AMM Reference                  |
| access_panel          | Access Panel                   |
| estimated_hours       | Estimated Hours                |
| instruction_text      | Instruction Text               |
| safety_warnings       | Safety Warnings                |
| tools_required        | Tools Required                 |
| deferment_status      | Deferment Status               |
| deferment_reason      | Deferment Reason               |
| nrc_status            | NRC Status                     |
| project_id            | Project Id                     |
| origin_document       | Origin Document                |
| document_reference    | Document Reference             |
| mpd_reference         | MPD Reference                  |
| budgeted_labor_hours  | Budgeted Labor Hours           |
| p6_actual_hours       | P6 Actual Hours                |
| consumed_hours        | Consumed Hours                 |
| resource_list         | Resource List                  |
| phase_code            | Phase Code                     |
| baseline_phase_code   | Baseline Phase Code            |
| frequency             | Frequency                      |
| access_panels         | Access Panels                  |
| zone_area             | Zone Area                      |
| is_rii                | Is RII                         |
| is_oa                 | Is OA                          |
| oa_hours              | OA Hours                       |
| oa_material_cost      | OA Material Cost               |
| oa_batch_id           | OA Batch Id                    |
| estimated_material_cost | Estimated Material Cost      |
| created_by            | Created By                     |
| corrective_action     | Corrective Action              |
| is_milestone          | Is Milestone                   |
| is_blocked_predecessor| Is Blocked Predecessor         |
| is_predecessor_manual | Is Predecessor Manual          |
| pending_id            | Pending Id                     |
| provider_pack_status  | Provider Pack Status           |
| task_description      | Task Description (code - name) |
| tem_provedoria        | Provedoria                     |

## Campos VIRTUAIS (não existem no SELECT - criados na IDE)

| id (valor salvo)      | descricao (label)          |
|-----------------------|----------------------------|
| status_badge          | Status                     |
| btn_mat               | Blocked Material           |
| btn_fer               | Blocked Tool               |
| btn_mao               | Blocked Labor              |
| btn_predecessor       | Blocked Predecessor        |

## LISTA PADRAO (quando usuário não tem preferência salva - reuniao 21/08)

```
task_id, task_description, status_badge, btn_mat, btn_fer, btn_mao,
btn_predecessor, tem_provedoria, provider_pack_status, is_critical_path,
is_rii, requires_rii, nr
```

> Observação: a reunião citou "temp_provisoria" mas o campo real no schema é
> `tem_provedoria` (validado na grid). Usar `tem_provedoria`.

## Como configurar na IDE (select do campo)

> A IDE do ScriptCase **não interpreta** o `SELECT * FROM (VALUES ...)` para ler
> chave/valor de um campo Multi Select / Lookup. Foi criada a VIEW
> `v_mro_task_layout_campos` (migration `MRO-131_view_task_layout_campos.sql`):
>
> ```sql
> -- Na IDE do campo Multi Select / Lookup, usar:
> SELECT id, descricao FROM public.v_mro_task_layout_campos ORDER BY descricao;
> ```
>
> - **`id`** = nome do campo na aplicação (valor salvo em `task_list_layout`)
> - **`descricao`** = label em tela (exibido no Multi Select)
> - O campo `task_list_layout` deve ser **Multi Select** (separado por vírgula).



```sql

SELECT id, descricao
FROM (VALUES
    ('task_id', 'Task Id'),
    ('wbs_id', 'WBS Id'),
    ('task_code', 'Task Code'),
    ('task_name', 'Task Name'),
    ('task_type', 'Task Type'),
    ('is_nrc', 'Is NRC'),
    ('parent_task_id', 'Parent Task Id'),
    ('root_task_id', 'Root Task Id'),
    ('ata_chapter', 'ATA Chapter'),
    ('jic_number', 'JIC Number'),
    ('zone', 'Zone'),
    ('requires_rii', 'Requires RII'),
    ('is_ojt_eligible', 'Is OJT Eligible'),
    ('status_code', 'Status Code'),
    ('target_start', 'Target Start'),
    ('target_end', 'Target End'),
    ('actual_start', 'Actual Start'),
    ('actual_end', 'Actual End'),
    ('created_at', 'Created At'),
    ('updated_at', 'Updated At'),
    ('target_duration_hours', 'Target Duration Hours'),
    ('skill_code', 'Skill Code'),
    ('is_blocked_material', 'Is Blocked Material'),
    ('is_blocked_tool', 'Is Blocked Tool'),
    ('is_blocked_labor', 'Is Blocked Labor'),
    ('is_critical_path', 'Critical Path'),
    ('baseline_start', 'Baseline Start'),
    ('baseline_end', 'Baseline End'),
    ('amm_reference', 'AMM Reference'),
    ('access_panel', 'Access Panel'),
    ('estimated_hours', 'Estimated Hours'),
    ('instruction_text', 'Instruction Text'),
    ('safety_warnings', 'Safety Warnings'),
    ('tools_required', 'Tools Required'),
    ('deferment_status', 'Deferment Status'),
    ('deferment_reason', 'Deferment Reason'),
    ('nrc_status', 'NRC Status'),
    ('project_id', 'Project Id'),
    ('origin_document', 'Origin Document'),
    ('document_reference', 'Document Reference'),
    ('mpd_reference', 'MPD Reference'),
    ('budgeted_labor_hours', 'Budgeted Labor Hours'),
    ('p6_actual_hours', 'P6 Actual Hours'),
    ('consumed_hours', 'Consumed Hours'),
    ('resource_list', 'Resource List'),
    ('phase_code', 'Phase Code'),
    ('baseline_phase_code', 'Baseline Phase Code'),
    ('frequency', 'Frequency'),
    ('access_panels', 'Access Panels'),
    ('zone_area', 'Zone Area'),
    ('is_rii', 'Is RII'),
    ('is_oa', 'Is OA'),
    ('oa_hours', 'OA Hours'),
    ('oa_material_cost', 'OA Material Cost'),
    ('oa_batch_id', 'OA Batch Id'),
    ('estimated_material_cost', 'Estimated Material Cost'),
    ('created_by', 'Created By'),
    ('corrective_action', 'Corrective Action'),
    ('is_milestone', 'Is Milestone'),
    ('is_blocked_predecessor', 'Is Blocked Predecessor'),
    ('is_predecessor_manual', 'Is Predecessor Manual'),
    ('pending_id', 'Pending Id'),
    ('provider_pack_status', 'Provider Pack Status'),
    ('task_description', 'Task Description (code - name)'),
    ('tem_provedoria', 'Provedoria'),
    ('status_badge', 'Status'),
    ('btn_mat', 'Blocked Material (acao)'),
    ('btn_fer', 'Blocked Tool (acao)'),
    ('btn_mao', 'Blocked Labor (acao)'),
    ('btn_predecessor', 'Blocked Predecessor (acao)')
) AS t(id, descricao)
```
