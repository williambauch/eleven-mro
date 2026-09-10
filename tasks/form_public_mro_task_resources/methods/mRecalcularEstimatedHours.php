<?php

function mRecalcularEstimatedHours($var_task_id)
{
    // mRecalcularEstimatedHours
        // MRO-131: Soma as horas orcadas (budgeted_hours) dos recursos LABOR da
        // task e grava o total em mro_tasks.budgeted_labor_hours (HH unificado -
        // estimated_hours descontinuado). Nome do metodo mantido por compatibilidade.
        // Retorna o total (float) para o chamador usar no sc_master_value.

            $var_task_id = (int)$var_task_id;

            if ($var_task_id <= 0) {
                return 0;
            }

            // Soma apenas recursos LABOR (mao de obra), ignorando NONLABOR/materiais
            $var_sql = "SELECT COALESCE(SUM(tr.budgeted_hours), 0)
                        FROM mro_task_resources tr
                        JOIN mro_resources r ON r.resource_code = tr.resource_code
                        WHERE tr.task_id = " . $var_task_id . "
                          AND r.resource_type = 'LABOR'";
            sc_lookup(rs_soma, $var_sql);

            if ({rs_soma} === false) {
                sc_log_add("recalc_budgeted_labor", "Erro ao somar horas da task " . $var_task_id);
                return 0;
            }

            $var_total = (float){rs_soma[0][0]};

            $var_update = "UPDATE mro_tasks
                           SET budgeted_labor_hours = " . $var_total . "
                           WHERE task_id = " . $var_task_id;
            sc_log_add("recalc_budgeted_labor", "task " . $var_task_id . " = " . $var_total . "h");
            sc_exec_sql($var_update);

            // Retorna com separador decimal pt-BR (virgula) e sempre 2 casas
            // decimais (ex.: 1 -> "1,00", 3.5 -> "3,50") para o sc_master_value
            // exibir no form mestre sem perder a formatacao.
            return number_format($var_total, 2, ',', '');
}
