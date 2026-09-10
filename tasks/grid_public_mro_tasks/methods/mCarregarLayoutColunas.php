<?php

function mCarregarLayoutColunas($var_modo)
{
    // ============================================================================
    // MRO-131 - Item 11 (FASE 2): Layout de colunas por usuario na lista de tarefas.
    //
    // A configuracao de colunas de CADA usuario fica em sec_users.task_list_layout
    // (varchar, lista de nomes de campos separados por virgula). O usuario edita
    // via form separado (Multi Select) que expoe somente este campo.
    //
    // LISTA PADRAO (quando usuario nao tem preferencia salva) - reuniao 21/08:
    //   task_id, task_description, status_badge, btn_mat, btn_fer, btn_mao,
    //   btn_predecessor, tem_provedoria, provider_pack_status, is_critical_path,
    //   is_rii, requires_rii, nr
    //
    // DIVISAO DE RESPONSABILIDADE DAS MACROS (definicao do projeto):
    //   - Campos REAIS (colunas do schema.sql): TODOS iniciam ocultos na carga
    //     com UMA chamada sc_field_init_off(campo1, campo2, ...) no
    //     onApplicationInit (modo 'init').
    //   - Campos VIRTUAIS (nao existem no SELECT: btn_*, nr, status_badge):
    //     controlados com sc_field_display no onScriptInit (modo 'display').
    //   - O display liga ('on') os campos (reais ocultados pelo init_off e
    //     virtuais) que estao na lista do usuario (var_padrao ou task_list_layout).
    //   - task_description e SEMPRE visivel (nao entra no init_off; display 'on').
    //
    // Retorna: array de strings com os nomes dos campos visiveis (ordem = posicao).
    // ============================================================================

        // =====================================================================
        // 1. LISTA PADRAO - usada quando usuario nao tem layout - FALLBACK
        // =====================================================================
        $var_padrao = array(
            'task_id', 'task_description', 'status_badge', 'btn_mat', 'btn_fer',
            'btn_mao', 'btn_predecessor', 'tem_provedoria', 'provider_pack_status',
            'is_critical_path', 'is_rii', 'requires_rii', 'nr'
        );

        // =====================================================================
        // 2. LE A LISTA DO USUARIO em sec_users.task_list_layout (config salva)
        // =====================================================================
        $var_visiveis = $var_padrao; // default = padrao

        $var_login = [usr_login]; // usuario logado (global ScriptCase)

        if (!empty($var_login)) {
            $var_sql = "SELECT task_list_layout
                        FROM public.sec_users
                        WHERE login = '" . addslashes($var_login) . "'";
            sc_lookup(rs_layout, $var_sql);

            if ({rs_layout} !== false && !empty({rs_layout})) {
                $var_layout_raw = trim({rs_layout[0][0]});
                if ($var_layout_raw != '') {
                    $var_lista_user = explode(',', $var_layout_raw);
                    $var_visiveis = array();
                    foreach ($var_lista_user as $var_campo_raw) {
                        $var_campo = trim($var_campo_raw);
                        if ($var_campo != '') {
                            $var_visiveis[] = $var_campo;
                        }
                    }
                    if (empty($var_visiveis)) {
                        $var_visiveis = $var_padrao; // config vazia -> padrao
                    }
                }
            }
        }

        // =====================================================================
        // 3. MODO INIT (onApplicationInit) - sc_field_init_off(campo1, campo2, ...)
        //    UMA chamada unica: TODOS os campos REAIS iniciam ocultos na carga.
        //    task_description NAO entra (sempre visivel).
        // =====================================================================
        if ($var_modo == 'init') {
            sc_field_init_off(
                'task_id', 'wbs_id', 'task_code', 'task_name', 'task_type', 'is_nrc', 'parent_task_id', 'root_task_id',
                'ata_chapter', 'jic_number', 'zone', 'requires_rii', 'is_ojt_eligible', 'status_code', 'target_start', 'target_end',
                'actual_start', 'actual_end', 'created_at', 'updated_at', 'target_duration_hours', 'skill_code', 'is_blocked_material', 'is_blocked_tool',
                'is_blocked_labor', 'is_critical_path', 'baseline_start', 'baseline_end', 'amm_reference', 'access_panel', 'estimated_hours', 'instruction_text',
                'safety_warnings', 'tools_required', 'deferment_status', 'deferment_reason', 'nrc_status', 'project_id', 'origin_document', 'document_reference',
                'mpd_reference', 'budgeted_labor_hours', 'p6_actual_hours', 'resource_list', 'phase_code', 'baseline_phase_code', 'frequency', 'access_panels',
                'zone_area', 'is_rii', 'is_oa', 'oa_hours', 'oa_material_cost', 'oa_batch_id', 'estimated_material_cost', 'created_by',
                'corrective_action', 'is_milestone', 'is_blocked_predecessor', 'is_predecessor_manual', 'pending_id', 'provider_pack_status', 'tem_provedoria',
                'consumed_hours'
            );
        }

        // =====================================================================
        // 4. MODO DISPLAY (onScriptInit) - sc_field_display (chaves)
        //    Liga ('on') os campos da lista do usuario (reais que o init_off
        //    ocultou + virtuais). task_description fica sempre 'on'.
        // =====================================================================
        if ($var_modo != 'init') {

            // Campo SEMPRE visivel: task_description
            sc_field_display({task_description}, 'on');

            // Demais campos (reais + virtuais) conforme a lista do usuario
            $var_st = in_array('task_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({task_id}, $var_st);

            $var_st = in_array('wbs_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({wbs_id}, $var_st);

            $var_st = in_array('task_code', $var_visiveis) ? 'on' : 'off';
            sc_field_display({task_code}, $var_st);

            $var_st = in_array('task_name', $var_visiveis) ? 'on' : 'off';
            sc_field_display({task_name}, $var_st);

            $var_st = in_array('task_type', $var_visiveis) ? 'on' : 'off';
            sc_field_display({task_type}, $var_st);

            $var_st = in_array('is_nrc', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_nrc}, $var_st);

            $var_st = in_array('parent_task_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({parent_task_id}, $var_st);

            $var_st = in_array('root_task_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({root_task_id}, $var_st);

            $var_st = in_array('ata_chapter', $var_visiveis) ? 'on' : 'off';
            sc_field_display({ata_chapter}, $var_st);

            $var_st = in_array('jic_number', $var_visiveis) ? 'on' : 'off';
            sc_field_display({jic_number}, $var_st);

            $var_st = in_array('zone', $var_visiveis) ? 'on' : 'off';
            sc_field_display({zone}, $var_st);

            $var_st = in_array('requires_rii', $var_visiveis) ? 'on' : 'off';
            sc_field_display({requires_rii}, $var_st);

            $var_st = in_array('is_ojt_eligible', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_ojt_eligible}, $var_st);

            $var_st = in_array('status_code', $var_visiveis) ? 'on' : 'off';
            sc_field_display({status_code}, $var_st);

            $var_st = in_array('target_start', $var_visiveis) ? 'on' : 'off';
            sc_field_display({target_start}, $var_st);

            $var_st = in_array('target_end', $var_visiveis) ? 'on' : 'off';
            sc_field_display({target_end}, $var_st);

            $var_st = in_array('actual_start', $var_visiveis) ? 'on' : 'off';
            sc_field_display({actual_start}, $var_st);

            $var_st = in_array('actual_end', $var_visiveis) ? 'on' : 'off';
            sc_field_display({actual_end}, $var_st);

            $var_st = in_array('created_at', $var_visiveis) ? 'on' : 'off';
            sc_field_display({created_at}, $var_st);

            $var_st = in_array('updated_at', $var_visiveis) ? 'on' : 'off';
            sc_field_display({updated_at}, $var_st);

            $var_st = in_array('target_duration_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({target_duration_hours}, $var_st);

            $var_st = in_array('skill_code', $var_visiveis) ? 'on' : 'off';
            sc_field_display({skill_code}, $var_st);

            $var_st = in_array('is_blocked_material', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_blocked_material}, $var_st);

            $var_st = in_array('is_blocked_tool', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_blocked_tool}, $var_st);

            $var_st = in_array('is_blocked_labor', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_blocked_labor}, $var_st);

            $var_st = in_array('is_critical_path', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_critical_path}, $var_st);

            $var_st = in_array('baseline_start', $var_visiveis) ? 'on' : 'off';
            sc_field_display({baseline_start}, $var_st);

            $var_st = in_array('baseline_end', $var_visiveis) ? 'on' : 'off';
            sc_field_display({baseline_end}, $var_st);

            $var_st = in_array('amm_reference', $var_visiveis) ? 'on' : 'off';
            sc_field_display({amm_reference}, $var_st);

            $var_st = in_array('access_panel', $var_visiveis) ? 'on' : 'off';
            sc_field_display({access_panel}, $var_st);

            $var_st = in_array('estimated_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({estimated_hours}, $var_st);

            $var_st = in_array('instruction_text', $var_visiveis) ? 'on' : 'off';
            sc_field_display({instruction_text}, $var_st);

            $var_st = in_array('safety_warnings', $var_visiveis) ? 'on' : 'off';
            sc_field_display({safety_warnings}, $var_st);

            $var_st = in_array('tools_required', $var_visiveis) ? 'on' : 'off';
            sc_field_display({tools_required}, $var_st);

            $var_st = in_array('deferment_status', $var_visiveis) ? 'on' : 'off';
            sc_field_display({deferment_status}, $var_st);

            $var_st = in_array('deferment_reason', $var_visiveis) ? 'on' : 'off';
            sc_field_display({deferment_reason}, $var_st);

            $var_st = in_array('nrc_status', $var_visiveis) ? 'on' : 'off';
            sc_field_display({nrc_status}, $var_st);

            $var_st = in_array('project_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({project_id}, $var_st);

            $var_st = in_array('origin_document', $var_visiveis) ? 'on' : 'off';
            sc_field_display({origin_document}, $var_st);

            $var_st = in_array('document_reference', $var_visiveis) ? 'on' : 'off';
            sc_field_display({document_reference}, $var_st);

            $var_st = in_array('mpd_reference', $var_visiveis) ? 'on' : 'off';
            sc_field_display({mpd_reference}, $var_st);

            $var_st = in_array('budgeted_labor_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({budgeted_labor_hours}, $var_st);

            $var_st = in_array('p6_actual_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({p6_actual_hours}, $var_st);

            $var_st = in_array('resource_list', $var_visiveis) ? 'on' : 'off';
            sc_field_display({resource_list}, $var_st);

            $var_st = in_array('phase_code', $var_visiveis) ? 'on' : 'off';
            sc_field_display({phase_code}, $var_st);

            $var_st = in_array('baseline_phase_code', $var_visiveis) ? 'on' : 'off';
            sc_field_display({baseline_phase_code}, $var_st);

            $var_st = in_array('frequency', $var_visiveis) ? 'on' : 'off';
            sc_field_display({frequency}, $var_st);

            $var_st = in_array('access_panels', $var_visiveis) ? 'on' : 'off';
            sc_field_display({access_panels}, $var_st);

            $var_st = in_array('zone_area', $var_visiveis) ? 'on' : 'off';
            sc_field_display({zone_area}, $var_st);

            $var_st = in_array('is_rii', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_rii}, $var_st);

            $var_st = in_array('is_oa', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_oa}, $var_st);

            $var_st = in_array('oa_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({oa_hours}, $var_st);

            $var_st = in_array('oa_material_cost', $var_visiveis) ? 'on' : 'off';
            sc_field_display({oa_material_cost}, $var_st);

            $var_st = in_array('oa_batch_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({oa_batch_id}, $var_st);

            $var_st = in_array('estimated_material_cost', $var_visiveis) ? 'on' : 'off';
            sc_field_display({estimated_material_cost}, $var_st);

            $var_st = in_array('created_by', $var_visiveis) ? 'on' : 'off';
            sc_field_display({created_by}, $var_st);

            $var_st = in_array('corrective_action', $var_visiveis) ? 'on' : 'off';
            sc_field_display({corrective_action}, $var_st);

            $var_st = in_array('is_milestone', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_milestone}, $var_st);

            $var_st = in_array('is_blocked_predecessor', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_blocked_predecessor}, $var_st);

            $var_st = in_array('is_predecessor_manual', $var_visiveis) ? 'on' : 'off';
            sc_field_display({is_predecessor_manual}, $var_st);

            $var_st = in_array('pending_id', $var_visiveis) ? 'on' : 'off';
            sc_field_display({pending_id}, $var_st);

            $var_st = in_array('provider_pack_status', $var_visiveis) ? 'on' : 'off';
            sc_field_display({provider_pack_status}, $var_st);

            $var_st = in_array('tem_provedoria', $var_visiveis) ? 'on' : 'off';
            sc_field_display({tem_provedoria}, $var_st);

            $var_st = in_array('btn_fer', $var_visiveis) ? 'on' : 'off';
            sc_field_display({btn_fer}, $var_st);

            $var_st = in_array('btn_mao', $var_visiveis) ? 'on' : 'off';
            sc_field_display({btn_mao}, $var_st);

            $var_st = in_array('btn_mat', $var_visiveis) ? 'on' : 'off';
            sc_field_display({btn_mat}, $var_st);

            $var_st = in_array('btn_predecessor', $var_visiveis) ? 'on' : 'off';
            sc_field_display({btn_predecessor}, $var_st);

            $var_st = in_array('nr', $var_visiveis) ? 'on' : 'off';
            sc_field_display({nr}, $var_st);

            $var_st = in_array('status_badge', $var_visiveis) ? 'on' : 'off';
            sc_field_display({status_badge}, $var_st);

            // consumed_hours (MRO Actual Labor Units) - campo real do schema que
            // nao consta no config.json mas existe como coluna na grid real
            $var_st = in_array('consumed_hours', $var_visiveis) ? 'on' : 'off';
            sc_field_display({consumed_hours}, $var_st);

        }

        return $var_visiveis;
}
