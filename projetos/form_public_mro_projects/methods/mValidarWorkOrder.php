<?php

function mValidarWorkOrder()
{
    // ====================================================================
    // MRO-131 - Item 02: Valida a Work Order do projeto.
    // Regra: formato Número.Ano (NN.NN - ex.: 01.26).
    //   - Nao obrigatoria (vazio e aceito);
    //   - Deve conter 2 numeros antes e 2 depois do ponto;
    //   - Deve ser unica entre os projetos (ignora o proprio registro).
    // Retorna array: array('ok' => bool, 'msg' => string)
    // ====================================================================

        $var_result = array('ok' => true, 'msg' => '');

        $var_wo = trim((string){work_order});

        // Campo nao obrigatorio: vazio passa direto
        if ($var_wo === '') {
            return $var_result;
        }

        // Formato NN.NN (ex.: 01.26)
        if (!preg_match('/^\d{2}\.\d{2}$/', $var_wo)) {
            $var_result['ok']  = false;
            $var_result['msg'] = "Work Order invalida. Use o formato Número.Ano (ex.: 01.26).";
            return $var_result;
        }

        // Unicidade: nao pode existir outra WO igual em outro projeto
        $var_wo_esc = addslashes($var_wo);
        $var_id_atual = (int){project_id};

        $var_sql = "SELECT project_id
                    FROM mro_projects
                    WHERE work_order = '" . $var_wo_esc . "'
                      AND project_id <> " . $var_id_atual;
        sc_lookup(rs_wo_existente, $var_sql);

        if ({rs_wo_existente} === false) {
            $var_result['ok']  = false;
            $var_result['msg'] = "Erro ao consultar a Work Order. Tente novamente.";
            return $var_result;
        }

        if (!empty({rs_wo_existente})) {
            $var_result['ok']  = false;
            $var_result['msg'] = "Esta Work Order ja esta em uso por outro projeto.";
            return $var_result;
        }

        return $var_result;
}
