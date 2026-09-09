<?php
function fn_calcular_oa_nrc($v_task_id, $v_projeto_atual, $debug = false) {
    
    $log = "=== INICIANDO DEBUG DO MOTOR O&A ===\n";
    $log .= "Task ID: $v_task_id | Projeto ID: $v_projeto_atual\n";

    if (empty($v_task_id) || empty($v_projeto_atual)) {
        $log .= "ERRO FATAL: Parâmetros vazios. Abortando.\n";
        if ($debug) { echo "<pre>$log</pre>"; die(); }
        return false;
    }

    // ====================================================================
    // PASSO 0: SINCRONIZAR CUSTOS REAIS DE MATERIAIS
    // Soma tudo que está empenhado (Ignorando material do CLIENTE)
    // ====================================================================
    $sql_sum_mat = "SELECT COALESCE(SUM(total_cost), 0) FROM mro_task_materials 
                    WHERE task_id = $v_task_id AND material_source != 'CLIENTE'";
    sc_lookup(rs_sum, $sql_sum_mat);
    $novo_custo_material = (float) {rs_sum[0][0]};
    
    // Atualiza a capa da tarefa com o custo real de materiais
    sc_exec_sql("UPDATE mro_tasks SET estimated_material_cost = $novo_custo_material WHERE task_id = $v_task_id");
    $log .= "Sincronização: Custo total de materiais atualizado para $novo_custo_material\n";

    // ====================================================================
    // PASSO 1: CARREGA AS REGRAS DO CONTRATO
    // ====================================================================
    $sql_contrato = "SELECT is_cap_zero, cap_hh_limit, cap_material_type, cap_material_limit 
                     FROM mro_projects WHERE project_id = " . $v_projeto_atual;
    sc_lookup(rs_cap, $sql_contrato);

    if (empty({rs_cap})) {
        $log .= "ERRO FATAL: Projeto não encontrado ou sem regras de contrato. Abortando.\n";
        if ($debug) { echo "<pre>$log</pre>"; die(); }
        return false; 
    }

    $is_cap_zero   = ({rs_cap[0][0]} == 't' || {rs_cap[0][0]} == 'true' || {rs_cap[0][0]} == 1);
    $cap_hh_limit  = (float) {rs_cap[0][1]};
    $cap_mat_type  = {rs_cap[0][2]}; 
    $cap_mat_limit = (float) {rs_cap[0][3]};

    $log .= "Contrato -> Cap Zero: " . ($is_cap_zero ? 'SIM' : 'NAO') . " | Limite HH: $cap_hh_limit | Tipo Mat: $cap_mat_type | Limite Mat: $cap_mat_limit\n";

    $hh_oa_final  = 0;
    $mat_oa_final = 0;

    // Busca os valores atualizados e o Status da NRC atual
    // MRO-131: HH unificado em budgeted_labor_hours (estimated_hours descontinuado)
    $sql_totais = "SELECT COALESCE(budgeted_labor_hours, 0), COALESCE(estimated_material_cost, 0), status_code 
                   FROM mro_tasks WHERE task_id = " . $v_task_id;
    sc_lookup(rs_totais_nrc, $sql_totais);
    
    if (empty({rs_totais_nrc})) {
        return false; 
    }
                              
    $hh_nrc_atual  = (float) {rs_totais_nrc[0][0]};
    $mat_nrc_atual = (float) {rs_totais_nrc[0][1]};
    $status_atual  = {rs_totais_nrc[0][2]};

    $log .= "Valores NRC Atual -> HH: $hh_nrc_atual | Material: $mat_nrc_atual | Status: $status_atual\n";

    // ====================================================================
    // PASSO 2: O MOTOR DE DECISÃO DE CAP
    // ====================================================================
    if ($is_cap_zero) {
        $log .= "Cálculo: Entrou na regra de CAP ZERO.\n";
        $hh_oa_final  = $hh_nrc_atual;
        $mat_oa_final = $mat_nrc_atual;
        
    } else {
        $log .= "Cálculo: Entrou na regra de Transbordo.\n";
        
        // Acumulado HH
        // MRO-131: HH unificado em budgeted_labor_hours
        $sql_hh_acumulado = "SELECT COALESCE(SUM(budgeted_labor_hours), 0) FROM mro_tasks 
                             WHERE project_id = $v_projeto_atual AND task_id <> $v_task_id 
                             AND is_nrc = true AND status_code IN ('RELEASED', 'PENDING_OA', 'APPROVED', 'COMPLETED', 'CLOSED')";
        sc_lookup(rs_hh_acum, $sql_hh_acumulado);
        
        $hh_acumulado = (float) {rs_hh_acum[0][0]};
        $hh_disponiveis = $cap_hh_limit - $hh_acumulado;
        if ($hh_disponiveis < 0) $hh_disponiveis = 0;
        
        if ($hh_nrc_atual > $hh_disponiveis) {
            $hh_oa_final = $hh_nrc_atual - $hh_disponiveis;
        }

        // Acumulado Materiais
        if ($cap_mat_type == 'PACKAGE') {
            $sql_mat_acum = "SELECT COALESCE(SUM(estimated_material_cost), 0) FROM mro_tasks 
                             WHERE project_id = $v_projeto_atual AND task_id <> $v_task_id 
                             AND is_nrc = true AND status_code IN ('RELEASED', 'PENDING_OA', 'APPROVED', 'COMPLETED', 'CLOSED')";
            sc_lookup(rs_mat_acum, $sql_mat_acum);
            
            $mat_acumulado = (float) {rs_mat_acum[0][0]};
            $mat_disponivel = $cap_mat_limit - $mat_acumulado;
            if ($mat_disponivel < 0) $mat_disponivel = 0;
            
            if ($mat_nrc_atual > $mat_disponivel) {
                $mat_oa_final = $mat_nrc_atual - $mat_disponivel;
            }
            
        } elseif ($cap_mat_type == 'LINE_ITEM') {
            // Ignora os materiais do cliente na linha também
            $sql_items = "SELECT tm.material_id, tm.total_cost FROM mro_task_materials tm
                          WHERE tm.task_id = $v_task_id AND tm.material_source != 'CLIENTE'";
            sc_lookup(rs_items, $sql_items);
            
            if (!empty({rs_items})) {
                foreach ({rs_items} as $item) {
                    $custo_linha = (float) $item[1];
                    if ($custo_linha > $cap_mat_limit) {
                        $mat_oa_final += ($custo_linha - $cap_mat_limit);
                    }
                }
            }
        }
    }

    // ====================================================================
    // PASSO 3: LÓGICA DE WORKFLOW (DOWNGRADE & UPGRADE DE STATUS)
    // ====================================================================
    $novo_status = $status_atual;

    if ($hh_oa_final > 0 || $mat_oa_final > 0) {
        
        // ESTOUROU O CAP: Precisa de Batch e aprovação do Cliente
        sc_lookup(rs_batch, "SELECT batch_id FROM mro_oa_batches WHERE project_id = $v_projeto_atual AND status = 'DRAFT'");
        if (!empty({rs_batch})) {
            $v_batch_id = {rs_batch[0][0]};
        } else {
            sc_exec_sql("INSERT INTO mro_oa_batches (project_id, status) VALUES ($v_projeto_atual, 'DRAFT')");
            sc_lookup(rs_new_batch, "SELECT MAX(batch_id) FROM mro_oa_batches WHERE project_id = $v_projeto_atual");
            $v_batch_id = {rs_new_batch[0][0]};
        }
        
        // Proteção: Se a tarefa já estava rodando, e os custos aumentaram, bloqueia ela!
        if (in_array($status_atual, ['RELEASED', 'APPROVED', 'COMPLETED'])) {
            $novo_status = 'PENDING_OA';
            $msg = "Revisão Automática: Custo atualizado excedeu o CAP do contrato. Tarefa bloqueada para re-aprovação do cliente.";
            // MRO-117: Registra em mro_task_history
            sc_exec_sql("INSERT INTO mro_task_history (task_id, action_taken, user_login, remarks) 
                         VALUES ($v_task_id, 'OA_REVISION', 'mro_engine', '$msg')");
        } elseif ($status_atual != 'DRAFT') {
            // Se estava em PENDING_ENG ou PENDING_PROG, pula pra PENDING_OA
            $novo_status = 'PENDING_OA'; 
            
            // MRO-117: Adiciona log de auditoria no mro_task_history
            $msg = "Revisao Automatica: Custo ultrapassou o limite do CAP do contrato. Encaminhado para aprovacao do cliente.";
            sc_exec_sql("INSERT INTO mro_task_history (task_id, action_taken, user_login, remarks)
                         VALUES ($v_task_id, 'OA_REVISION', 'mro_engine', '$msg')");
        }

        sc_exec_sql("UPDATE mro_tasks 
                     SET oa_hours = $hh_oa_final, oa_material_cost = $mat_oa_final, oa_batch_id = $v_batch_id, 
                         status_code = '$novo_status', is_oa = true 
                     WHERE task_id = $v_task_id");

    } else {
        // NÃO ESTOUROU O CAP (Dentro do orçamento)

        // MRO-117: Se veio da Programação (PENDING_PROG), libera direto.
        // Raciocinio: O programador validou a NRC e o motor O&A rodou.
        // Se o custo está dentro do CAP do contrato, não precisa de aprovacao do cliente.
        // A NRC vai direto pra RELEASED (aprovacao automatica).
        if ($status_atual == 'PENDING_PROG') {
            $novo_status = 'RELEASED';
            // MRO-117: Registra aprovacao automatica em mro_task_history
            $msg = "Aprovação Automática: Custo 100% coberto pelo CAP do contrato. NRC liberada.";
            sc_exec_sql("INSERT INTO mro_task_history (task_id, action_taken, user_login, remarks) 
                         VALUES ($v_task_id, 'AUTO_APPROVE', 'mro_engine', '$msg')");
        }

        // Se a tarefa estava bloqueada aguardando o cliente (PENDING_OA), e o custo baixou, aprova automático!
        if ($status_atual == 'PENDING_OA') {
            $novo_status = 'RELEASED';
            // MRO-117: Registra aprovacao automatica em mro_task_history
            $msg = "Aprovação Automática: Custo atualizado agora está 100% coberto pelo CAP do contrato.";
            sc_exec_sql("INSERT INTO mro_task_history (task_id, action_taken, user_login, remarks) 
                         VALUES ($v_task_id, 'AUTO_APPROVE', 'mro_engine', '$msg')");
        }

        // MRO-122: Ao liberar automaticamente (dentro do CAP), cria os assignments
        // por skill (LABOR) antes de mudar para RELEASED. Sem isso, a NRC ficava
        // RELEASED sem equipe alocada e ninguem conseguia criar os slots depois.
        if ($novo_status == 'RELEASED') {
            fn_criar_assignments_por_skill($v_task_id, $v_projeto_atual);
        }

        sc_exec_sql("UPDATE mro_tasks 
                     SET oa_hours = 0, oa_material_cost = 0, oa_batch_id = NULL, 
                         status_code = '$novo_status', is_oa = false 
                     WHERE task_id = $v_task_id");
    }

    if ($debug) {
        sc_error_message("<div style='text-align:left; font-family:monospace; font-size:13px;'>" . nl2br($log) . "</div>");
        sc_error_exit(); 
    }

    return true;
}

// ====================================================================
// MRO-122: CRIA OS ASSIGNMENTS POR SKILL (LABOR) PARA UMA NRC/TASK
// ====================================================================
// Usado pelo motor O&A antes de liberar automaticamente (RELEASED).
// Replica a logica do btn_liberar_para_execucao para que a NRC aprovada
// automaticamente nao fique sem equipe alocada.
// Protecao: ignora skills que ja possuem assignment (evita duplicidade).
function fn_criar_assignments_por_skill($v_task_id, $v_projeto_atual)
{
    // 0. Busca apenas o skill_code da task para o fallback de skill.
    // As horas dos assignments vêm exclusivamente de budgeted_hours.
    sc_lookup(rs_tk, "SELECT skill_code
                      FROM mro_tasks WHERE task_id = " . (int)$v_task_id);
    $var_skill_task = !empty({rs_tk}) ? {rs_tk[0][0]} : '';

    // 1. Busca os recursos do tipo LABOR (Mao de Obra) alocados na tarefa
    $sql_resources = "SELECT DISTINCT tr.resource_code, tr.budgeted_hours
                      FROM mro_task_resources tr
                      JOIN mro_resources r ON tr.resource_code = r.resource_code
                      WHERE tr.task_id = " . (int)$v_task_id . "
                      AND r.resource_type = 'LABOR'";
    sc_lookup(rs_res, $sql_resources);

    if (!empty({rs_res})) {

        foreach ({rs_res} as $res) {
            $v_res_code = addslashes($res[0]);
            // Usa exclusivamente as horas orcadas do recurso.
            // Zero informado permanece zero; nao usar estimated_hours como fallback.
            $v_hours    = !empty($res[1]) ? (float)$res[1] : 0;

            // Busca o skill_id da especialidade
            sc_lookup(rs_sid, "SELECT skill_id FROM mro_skills WHERE skill_code = '$v_res_code'");
            $v_skill_id = !empty({rs_sid}) ? (int){rs_sid[0][0]} : "NULL";

            // Evita duplicidade: so cria o slot se ainda nao existir para a skill
            $var_check = "SELECT 1 FROM mro_task_assignments 
                          WHERE task_id = " . (int)$v_task_id . " AND skill_id = " . $v_skill_id;
            sc_lookup(rs_dup, $var_check);

            if (empty({rs_dup})) {
                $sql_ins = "INSERT INTO mro_task_assignments 
                            (task_id, skill_id, planned_skill_id, status_code, planned_qty_hours, project_id) 
                            VALUES (" . (int)$v_task_id . ", " . $v_skill_id . ", " . $v_skill_id . ", 'NOT_STARTED', " . $v_hours . ", " . (int)$v_projeto_atual . ")";
                sc_exec_sql($sql_ins);
            }
        }

    } else {
        // 2. Fallback: sem recursos LABOR, cria uma alocacao generica
        // com o skill_code da propria task e zero horas orcadas.
        $v_skill_code = addslashes($var_skill_task);

        if (!empty($v_skill_code)) {
            sc_lookup(rs_sid2, "SELECT skill_id FROM mro_skills WHERE skill_code = '$v_skill_code'");
            $v_skill_id2 = !empty({rs_sid2}) ? (int){rs_sid2[0][0]} : "NULL";

            $var_check2 = "SELECT 1 FROM mro_task_assignments 
                           WHERE task_id = " . (int)$v_task_id . " AND skill_id = " . $v_skill_id2;
            sc_lookup(rs_dup2, $var_check2);

            if (empty({rs_dup2})) {
                $sql_ins2 = "INSERT INTO mro_task_assignments 
                             (task_id, skill_id, planned_skill_id, status_code, planned_qty_hours, project_id) 
                             VALUES (" . (int)$v_task_id . ", " . $v_skill_id2 . ", " . $v_skill_id2 . ", 'NOT_STARTED', 0, " . (int)$v_projeto_atual . ")";
                sc_exec_sql($sql_ins2);
            }
        }
    }

    return true;
}

// ====================================================================
// MRO-126: LIBERA UMA TASK PARA EXECUCAO (GATED PROCESS / PLANEJADOR)
// ====================================================================
// Centraliza a logica que antes vivia duplicada no btn_liberar_para_execucao
// (grid_public_mro_tasks). Agora tambem e usada pela provedoria
// (grid_mro_material_release). Recebe a origem para diferenciar o audit log.
//
// Parametros:
//   $v_task_id           - ID da tarefa (linha da grid)
//   $v_projeto_atual     - project_id da tarefa
//   $v_status            - status_code atual da tarefa
//   $v_is_blocked_pred   - flag de bloqueio por predecessora ('t'/'f'/bool)
//   $v_origem            - 'PLANEJADOR' (grid geral) ou 'PROVEDORIA' (gated process)
//   $v_tipo_liberacao    - 'TOTAL' (RELEASED) ou 'PARCIAL' (RELEASE_PARTIAL) — MRO-133
//                          usado somente quando origem PROVEDORIA
function fn_liberar_task_para_execucao($v_task_id, $v_projeto_atual, $v_status, $v_is_blocked_pred = false, $v_origem = 'PLANEJADOR', $v_tipo_liberacao = 'TOTAL')
{
    $v_task_id         = (int)$v_task_id;
    $v_projeto_atual   = (int)$v_projeto_atual;
    $v_origem          = addslashes($v_origem);
    $v_tipo_liberacao  = strtoupper(addslashes($v_tipo_liberacao));
    $var_user_logado   = [usr_login];

    // ====================================================================
    // MRO-133: busca o estado atual do pacote da provedoria (campo forte)
    // ====================================================================
    sc_lookup(rs_pack_atual, "SELECT COALESCE(provider_pack_status, '') FROM mro_tasks WHERE task_id = " . $v_task_id);
    $var_pack_atual = !empty({rs_pack_atual}) ? trim({rs_pack_atual[0][0]}) : '';

    // ====================================================================
    // 1. BLOQUEIO POR PREDECESSORA
    // ====================================================================
    if ($v_is_blocked_pred == 't' || $v_is_blocked_pred === true || $v_is_blocked_pred == 1) {
        sc_error_message("A tarefa ID $v_task_id não pode ser liberada porque possui dependência de uma tarefa predecessora que ainda não foi concluída.");
        sc_error_exit();
    }

    // ====================================================================
    // 2. CRITICA DE STATUS: so libera nos status planejados
    //    MRO-133: provedoria libera de PENDING_PROVIDER (total) ou
    //    RELEASE_PARTIAL (parcial/complemento) — nao sao status de planejamento.
    //    MRO-133: programação resolvendo PARTIAL_DIVERGENCE / DIVERGENCE_PROVIDER
    //    aceita a fila da provedoria.
    // ====================================================================
    if ($v_origem == 'PROVEDORIA') {
        if (!in_array($v_status, array('PENDING_PROVIDER', 'RELEASE_PARTIAL'))) {
            sc_error_message("A tarefa ID $v_task_id não pode ser liberada pela provedoria no status atual (" . $v_status . ").");
            sc_error_exit();
        }
        // JIC aguardando conferência da programação não pode ser liberada pela provedoria
        if ($var_pack_atual == 'PARTIAL_DIVERGENCE' || $v_status == 'DIVERGENCE_PROVIDER') {
            sc_error_message("A tarefa ID $v_task_id está aguardando conferência da programação (divergência de material). Liberação bloqueada até a programação resolver.");
            sc_error_exit();
        }
        // MRO-133: LIBERAÇÃO COMPLETA (TOTAL) pela provedoria exige 100% dos
        // materiais separados no bip. A liberação PARCIAL NAO exige (é justamente
        // para liberar com separacao parcial). Origem PLANEJADOR nao passa aqui
        // (programacao pode liberar sem passar pelo bip).
        if ($v_tipo_liberacao == 'TOTAL') {
            sc_lookup(rs_pend_mats, "SELECT COUNT(*)
                                     FROM mro_task_materials tm
                                     JOIN mro_materials m ON m.material_id = tm.material_id
                                     WHERE tm.task_id = $v_task_id
                                       AND tm.is_applied IS NOT TRUE
                                       AND (m.is_blocking_task IS TRUE OR m.is_blocking_task IS NULL)
                                       AND COALESCE(tm.committed_qty, 0) >= tm.planned_qty
                                       AND tm.separated_at IS NULL");

            $var_pend_mats = !empty({rs_pend_mats}) ? (int){rs_pend_mats[0][0]} : 0;

            if ($var_pend_mats > 0) {
                sc_error_message("Liberação completa bloqueada: a JIC ID $v_task_id ainda possui $var_pend_mats material(is) pendente(s) de separação. Separe todos os materiais no Bip de Saída antes de liberar.");
                sc_error_exit();
            }
        }
    } elseif ($var_pack_atual == 'PARTIAL_DIVERGENCE' || $v_status == 'DIVERGENCE_PROVIDER') {
        // Programação resolvendo a divergência: aceita a fila da provedoria
        if (!in_array($v_status, array('PENDING_PROVIDER', 'RELEASE_PARTIAL', 'DIVERGENCE_PROVIDER'))) {
            sc_error_message("A tarefa ID $v_task_id não pode ser liberada no status atual (" . $v_status . ").");
            sc_error_exit();
        }
    } elseif (!in_array($v_status, array('PLANNING', 'NOT_STARTED', 'PLANNED', 'APPROVED'))) {
        sc_error_message("A tarefa ID $v_task_id não pode ser liberada no status atual (" . $v_status . ").");
        sc_error_exit();
    }

    // ====================================================================
    // 2.1 MRO-126: COMPLETA DADOS BASICOS DA TASK ANTES DA LIBERACAO
    //      Se budgeted_labor_hours estiver vazio, soma budgeted_hours (LABOR).
    //      Se skill_code estiver vazio, usa o primeiro recurso LABOR
    //      com skill cadastrada, respeitando a ordem da alocacao.
    //      MRO-131: HH unificado em budgeted_labor_hours.
    // ====================================================================
    sc_lookup(rs_dados_task, "SELECT task_code,
                    budgeted_labor_hours,
                    skill_code
                    FROM mro_tasks
                    WHERE task_id = " . $v_task_id);

    $var_task_code = !empty({rs_dados_task}) ? {rs_dados_task[0][0]} : $v_task_id;
    $var_estimated_hours = !empty({rs_dados_task}) ? {rs_dados_task[0][1]} : null;
    $var_skill_code = !empty({rs_dados_task}) ? trim({rs_dados_task[0][2]}) : '';

    if ($var_estimated_hours === null || $var_estimated_hours === '') {
        // Soma apenas os recursos LABOR (mao de obra) - ignora NONLABOR/materiais
        sc_lookup(rs_horas_task, "SELECT COALESCE(SUM(tr.budgeted_hours), 0)
                                  FROM mro_task_resources tr
                                  JOIN mro_resources r ON r.resource_code = tr.resource_code
                                  WHERE tr.task_id = " . $v_task_id . "
                                    AND r.resource_type = 'LABOR'");

        $var_horas_recalculadas = !empty({rs_horas_task}) ? (float){rs_horas_task[0][0]} : 0;

        sc_exec_sql("UPDATE mro_tasks
                     SET budgeted_labor_hours = " . $var_horas_recalculadas . "
                     WHERE task_id = " . $v_task_id);
    }

    if ($var_skill_code === '') {
        sc_lookup(rs_skill_primary, "SELECT tr.resource_code
                                    FROM mro_task_resources tr
                                    JOIN mro_resources r ON r.resource_code = tr.resource_code
                                    JOIN mro_skills s ON s.skill_code = tr.resource_code
                                    WHERE tr.task_id = " . $v_task_id . "
                                      AND r.resource_type = 'LABOR'
                                    ORDER BY tr.allocation_id ASC
                                    LIMIT 1");

        if (!empty({rs_skill_primary})) {
            $var_skill_code = addslashes({rs_skill_primary[0][0]});
            sc_exec_sql("UPDATE mro_tasks
                         SET skill_code = '$var_skill_code'
                         WHERE task_id = " . $v_task_id);
        }
    }

    // ====================================================================
    // 2.2 MRO-126: VALIDA SKILL / MAO DE OBRA (Gated Process)
    //      A task so pode ser liberada se tiver ao menos uma skill
    //      liberavel: recurso LABOR com match em mro_skills OU
    //      skill_code da propria task que exista em mro_skills.
    //      Evita task RELEASED sem slots de trabalho (fantasma).
    // ====================================================================
    sc_lookup(rs_liberavel, "SELECT t.task_code,
                    CASE WHEN
                        EXISTS (SELECT 1
                                FROM mro_task_resources tr
                                JOIN mro_resources r ON tr.resource_code = r.resource_code
                                JOIN mro_skills s ON s.skill_code = tr.resource_code
                                WHERE tr.task_id = t.task_id AND r.resource_type = 'LABOR')
                        OR EXISTS (SELECT 1 FROM mro_skills s WHERE s.skill_code = t.skill_code)
                    THEN 1 ELSE 0 END
                    FROM mro_tasks t WHERE t.task_id = " . $v_task_id);

    $var_task_code = !empty({rs_liberavel}) ? {rs_liberavel[0][0]} : $var_task_code;
    $var_liberavel = !empty({rs_liberavel}) ? (int){rs_liberavel[0][1]} : 0;

    if ($var_liberavel != 1) {
        sc_error_message("Liberação bloqueada: a tarefa ID $v_task_id ($var_task_code) não possui skill/recursos de mão de obra definidos. Atribua a skill antes de liberar.");
        sc_error_exit();
    }

    // ====================================================================
    // 2.3 MRO-126: DETECTA SE A TASK TEM MATERIAL BLOQUEANTE
    //      Somente material is_blocking_task = true (nao aplicado) conta.
    //      Se origem PLANEJADOR e tem material -> PENDING_PROVIDER.
    //      Se origem PROVEDORIA ou nao tem material -> RELEASED.
    // ====================================================================
    sc_lookup(rs_tem_material, "SELECT COUNT(*)
                                FROM mro_task_materials tm
                                JOIN mro_materials m ON m.material_id = tm.material_id
                                WHERE tm.task_id = $v_task_id
                                  AND (m.is_blocking_task IS TRUE OR m.is_blocking_task IS NULL)");

    $var_tem_material = (!empty({rs_tem_material}) && (int){rs_tem_material[0][0]} > 0);

    // ====================================================================
    // 3. ATUALIZA O STATUS (PENDING_PROVIDER, RELEASE_PARTIAL ou RELEASED)
    //    MRO-133: provedoria pode liberar TOTAL (RELEASED) ou PARCIAL
    //    (RELEASE_PARTIAL — cria assignments mas JIC continua aguardando material).
    //    MRO-133: programação resolvendo divergência (PARTIAL_DIVERGENCE ou
    //    status DIVERGENCE_PROVIDER):
    //      - com material bloqueante -> devolve p/ provedoria (PROVIDER_CONTINUE)
    //      - sem material            -> RELEASED (RESOLVED_BY_PROG)
    // ====================================================================
    $var_novo_status = 'RELEASED';
    $var_status_msg  = 'Task liberada para execucao (btn_liberar_para_execucao): ' . $v_status . ' -> RELEASED';
    $var_em_divergencia = ($var_pack_atual == 'PARTIAL_DIVERGENCE' || $v_status == 'DIVERGENCE_PROVIDER');

    if ($v_origem == 'PLANEJADOR' && $var_em_divergencia) {
        // Programação resolvendo a divergência da provedoria
        if ($var_tem_material) {
            // Ainda tem material bloqueante: devolve para a provedoria continuar bipando.
            // Se o status atual era RELEASE_PARTIAL ou a JIC já possui assignments,
            // volta RELEASE_PARTIAL (preserva o contexto de liberação parcial);
            // senão volta PENDING_PROVIDER.
            sc_lookup(rs_assign_exist, "SELECT 1 FROM mro_task_assignments WHERE task_id = $v_task_id LIMIT 1");
            $var_tem_assign = !empty({rs_assign_exist});
            $var_volta_status = ($v_status == 'RELEASE_PARTIAL' || $var_tem_assign) ? 'RELEASE_PARTIAL' : 'PENDING_PROVIDER';
            $var_novo_status = $var_volta_status;
            $var_status_msg  = 'Programacao resolveu divergencia mas ainda ha material bloqueante - devolvido a provedoria para continuar (' . $var_volta_status . ' / PROVIDER_CONTINUE)';
        } else {
            // Sem material: libera de vez
            $var_novo_status = 'RELEASED';
            $var_status_msg  = 'Programacao resolveu divergencia de material - liberado para execucao (RELEASED): ' . $v_status . ' -> RELEASED';
        }
    } elseif ($v_origem == 'PLANEJADOR' && $var_tem_material) {
        // JIC COM material bloqueante: vai para a fila da provedoria (sem assignments)
        $var_novo_status = 'PENDING_PROVIDER';
        $var_status_msg  = 'Task com material bloqueante - aguardando liberacao da provedoria (btn_liberar_para_execucao): ' . $v_status . ' -> PENDING_PROVIDER';
    } elseif ($v_origem == 'PROVEDORIA' && $v_tipo_liberacao == 'PARCIAL') {
        // Liberacao parcial pela provedoria: cria assignments, mas a JIC continua
        // aguardando o restante do material
        $var_novo_status = 'RELEASE_PARTIAL';
        $var_status_msg  = 'Release parcial pela provedoria (btn_barra_liberacao): ' . $v_status . ' -> RELEASE_PARTIAL (assignments criados, material ainda pendente)';
    }

    sc_exec_sql("UPDATE mro_tasks SET status_code = '$var_novo_status' WHERE task_id = $v_task_id");

    // ====================================================================
    // 3.1 MRO-133: ATUALIZA provider_pack_status (campo forte do pacote)
    //   Regras:
    //   - Programacao resolve PARTIAL_DIVERGENCE com material -> PROVIDER_CONTINUE
    //   - Programacao resolve PARTIAL_DIVERGENCE sem material -> RESOLVED_BY_PROG
    //   - Provedoria PARCIAL -> PARTIAL_OK (verde)
    //   - Provedoria TOTAL  -> preserva o estado final da bipagem
    //   (o campo NUNCA e limpo na saida - vira historico do pacote)
    // ====================================================================
    if ($v_origem == 'PLANEJADOR' && $var_em_divergencia) {
        if ($var_tem_material) {
            sc_exec_sql("UPDATE mro_tasks SET provider_pack_status = 'PROVIDER_CONTINUE' WHERE task_id = $v_task_id");
        } else {
            sc_exec_sql("UPDATE mro_tasks SET provider_pack_status = 'RESOLVED_BY_PROG' WHERE task_id = $v_task_id");
        }
    } elseif ($v_origem == 'PROVEDORIA' && $v_tipo_liberacao == 'PARCIAL') {
        sc_exec_sql("UPDATE mro_tasks SET provider_pack_status = 'PARTIAL_OK' WHERE task_id = $v_task_id");
    }

    // ====================================================================
    // 4. AUDIT LOG (diferencia a origem, o tipo e o destino)
    //    MRO-133: parcial mantem is_blocked_material = true (icone vermelho
    //    acende); total desmarca (libera material). Programacao resolvendo
    //    divergencia: verde (conferiu) + action RESOLVED.
    // ====================================================================
    if ($v_origem == 'PROVEDORIA') {
        if ($var_novo_status == 'RELEASE_PARTIAL') {
            // Liberacao parcial: assignments criados, mas JIC continua na provedoria
            // MRO-133: NAO seta is_blocked_material aqui — o estado da caixa
            // (verde/vermelho) e decidido SOMENTE pelo bip de saida:
            //   PARTIAL_OK         -> verde (Obj 01 - adiantar mecanica)
            //   PARTIAL_DIVERGENCE -> vermelho (Obj 02 - divergencia)
            $v_action  = 'RELEASE_PARTIAL';
            $v_remarks = 'Release parcial: assignments criados, JIC aguardando material restante';
        } else {
            // Liberacao total: desmarca o bloqueio de material
            $v_action  = 'RELEASED_BY_PROVEDORIA';
            $v_remarks = 'Gated Process: 100% dos materiais disponiveis no estoque fisico - liberado para o hangar (grid_provedoria_release)';
            sc_exec_sql("UPDATE mro_tasks SET is_blocked_material = false WHERE task_id = $v_task_id");
        }
    } elseif ($var_em_divergencia && $v_origem == 'PLANEJADOR') {
        // Programacao resolveu a divergencia
        if ($var_novo_status == 'RELEASED') {
            $v_action  = 'RESOLVED_BY_PROG';
            $v_remarks = 'Programacao resolveu divergencia de material sem pendencia - liberado para execucao (RELEASED)';
        } else {
            $v_action  = 'RESOLVED_TO_PROVIDER';
            $v_remarks = 'Programacao resolveu divergencia mas ainda ha material bloqueante - devolvido a provedoria para continuar (PROVIDER_CONTINUE)';
        }
        sc_exec_sql("UPDATE mro_tasks SET is_blocked_material = false WHERE task_id = $v_task_id");
    } elseif ($var_novo_status == 'PENDING_PROVIDER') {
        $v_action  = 'PENDING_PROVIDER';
        $v_remarks = $var_status_msg;
    } else {
        $v_action  = 'RELEASED';
        $v_remarks = $var_status_msg;
    }
    sc_exec_sql("INSERT INTO mro_task_history (task_id, action_taken, user_login, remarks)
                 VALUES ($v_task_id, '$v_action', '$var_user_logado', '$v_remarks')");

    // ====================================================================
    // 5. CRIA OS ASSIGNMENTS POR SKILL (LABOR do P6)
    //    SOMENTE quando for para RELEASED final ou RELEASE_PARTIAL — NUNCA
    //    em PENDING_PROVIDER (evita slot fantasma na fila da provedoria).
    //    MRO-133: o release parcial TAMBEM cria os assignments (todas as skills).
    // ====================================================================
    if ($var_novo_status == 'RELEASED' || $var_novo_status == 'RELEASE_PARTIAL') {
        fn_criar_assignments_por_skill($v_task_id, $v_projeto_atual);
    }

    return true;
}

// FIM 

?>