<?php
/**
 * barcodeJIC — Biblioteca interna para montar e ler o codigo de barras do Pack JIC.
 *
 * Padrao do projeto (igual mro_engine.php): funcoes globais soltas, sem classe.
 * Apos vincular esta lib na aplicacao (checkbox de biblioteca interna na IDE),
 * as funcoes ficam disponiveis em qualquer evento:
 *
 *   $data['barcode'] = fn_montar_barcode($task_id);
 *   $var_partes      = fn_ler_barcode($data['barcode']);
 *
 * Regras do cliente (MRO-125), validadas com exemplos reais:
 *
 * ROTINA (R) — 41 caracteres:
 *   Pos 01     = "R"
 *   Pos 02-16  = Zeros (15 posicoes)
 *   Pos 17-22  = JIC (6 digitos, LPAD com zeros)
 *   Pos 23-25  = "000" (sequencial fixo para rotina)
 *   Pos 26-29  = project_id (4 digitos, LPAD com zeros)
 *   Pos 30-35  = Zeros (6 posicoes)
 *   Pos 36-37  = skill_code (2 digitos, fallback "XX")
 *   Pos 38     = "I"
 *   Pos 39-41  = "000"
 *   Exemplo: R0000000000000003700210002945000000A4I000
 *
 * N- (NRC nivel 1) — 41 caracteres:
 *   Pos 01     = "N"
 *   Pos 02-16  = Zeros (15 posicoes)
 *   Pos 17-22  = JIC (6 digitos, LPAD com zeros)
 *   Pos 23-25  = "000" (fixo, igual rotina)
 *   Pos 26-29  = project_id (4 digitos, LPAD com zeros)
 *   Pos 30-35  = Zeros (6 posicoes)
 *   Pos 36-37  = skill_code (2 digitos, fallback "XX")
 *   Pos 38     = "I"
 *   Pos 39-41  = Sequencial NRC (3 digitos)
 *   Exemplo: N0000000000000003700210002945000000A4I001
 *
 * NN- (NRC nivel 2) — 40 caracteres:
 *   Pos 01     = "N"
 *   Pos 02-11  = Zeros (10 posicoes)
 *   Pos 12     = "N"
 *   Pos 13-18  = JIC (6 digitos, LPAD com zeros)
 *   Pos 19-21  = Sequencial NN (3 digitos)
 *   Pos 22-24  = "000" (fixo)
 *   Pos 25-28  = project_id (4 digitos, LPAD com zeros)
 *   Pos 29-34  = Zeros (6 posicoes)
 *   Pos 35-36  = skill_code (2 digitos, fallback "XX")
 *   Pos 37     = "I"
 *   Pos 38-40  = Sequencial NN (3 digitos)
 *   Exemplo: N0000000000N14A0810010002885000000S4I001
 *
 * NNN (NRC nivel 3) — 40 caracteres:
 *   Pos 01     = "N"
 *   Pos 02-07  = Zeros (6 posicoes)
 *   Pos 08-09  = "NN"
 *   Pos 10-15  = JIC (6 digitos, LPAD com zeros)
 *   Pos 16-18  = Seq N1 (3 digitos)
 *   Pos 19-21  = Seq N2 (3 digitos)
 *   Pos 22-24  = "000" (fixo)
 *   Pos 25-28  = project_id (4 digitos, LPAD com zeros)
 *   Pos 29-34  = Zeros (6 posicoes)
 *   Pos 35-36  = skill_code (2 digitos, fallback "XX")
 *   Pos 37     = "I"
 *   Pos 38-40  = Seq N3 (3 digitos)
 *   Exemplo: N000000NN1314140080010002885000000P4I001
 *
 * LIMITACAO CONHECIDA DO LAYOUT (MRO-133) — barcode NN:
 * O barcode NN guarda o seq_NN (filho) 2x, mas NAO carrega o seq_N- da
 * task pai. Ex.: as tasks NN370021002001 e NN370021003001 possuem o mesmo
 * JIC e, se mesmo projeto/skill, geram o MESMO barcode (o seq do pai "002"
 * vs "003" nao e impresso). Portanto, para NN, o barcode sozinho NAO basta
 * para reconstruir o task_code — e preciso cruzar com o banco via
 * parent_task_id (achar a N- pai pelo JIC e conferir o filho NN pelo seq
 * final do task_code). A funcao fn_barcode_buscar_task resolve isso como
 * regra padrao (sempre busca por parent_task_id quando tipo=NN).
 * OBS: tasks NN importadas do P6 podem nao ter parent_task_id; nesse caso
 * a busca faz fallback por prefixo NN{jic}%{seq_nn} no mesmo projeto.
 */

/**
 * fn_montar_barcode — Monta o codigo de barras conforme o tipo da task.
 * Busca os dados da tarefa no banco a partir do task_id.
 *
 * @param int $task_id  ID da tarefa em mro_tasks
 * @return string|false Barcode montado conforme regras do cliente,
 *                      ou false se a tarefa nao for encontrada
 */
function fn_montar_barcode($task_id)
{
    $task_id = (int)$task_id;

    if ($task_id <= 0) {
        return false;
    }

    // =========================================================
    // PASSO 0: Buscar dados minimos da task no banco
    // =========================================================
    $var_sql_bc = "SELECT t.task_code, t.skill_code, t.project_id
                   FROM mro_tasks t
                   WHERE t.task_id = " . $task_id;
    sc_lookup(ds_bc, $var_sql_bc);

    if ({ds_bc} === false || empty({ds_bc})) {
        return false;
    }

    $data = array(
        'task_code'   => {ds_bc[0][0]},
        'skill_code'  => {ds_bc[0][1]},
        'project_id'  => {ds_bc[0][2]},
    );

    // =========================================================
    // PASSO 1: Detectar o tipo da tarefa pelo task_code
    // =========================================================
    // O task_code e a fonte mais confiavel para detectar o tipo,
    // pois o flag is_nrc nem sempre esta consistente no banco.
    //
    // Formatos conhecidos de task_code:
    //   Rotina:  "370021"              (apenas o numero JIC)
    //   N-:      "N370021001"          (N + JIC + sequencial 3 digitos)
    //            "NR370021-01"         (NR + JIC + hifen + sequencial 2 digitos)
    //   NN:      "NN14A081001001"      (NN + JIC + seq NN + seq N)
    //   NNN:     "NNN131414008001001"  (NNN + JIC + seq N1 + seq N2 + seq N3)

    $var_task_code = trim($data['task_code']);
    $var_tipo = 'R'; // padrao: rotina

    if (substr($var_task_code, 0, 3) === 'NNN') {
        $var_tipo = 'NNN';
    } elseif (substr($var_task_code, 0, 2) === 'NN') {
        $var_tipo = 'NN';
    } elseif (substr($var_task_code, 0, 1) === 'N' && strlen($var_task_code) > 1) {
        $var_tipo = 'N';
    }

    // =========================================================
    // PASSO 2: Extrair JIC e sequenciais do task_code
    // =========================================================
    // O JIC e o numero da rotina mae (6 digitos).
    // Os sequenciais identificam cada nivel de NRC.

    $var_jic = '';
    $var_seq1 = '000'; // sequencial principal (N-, NN ou NNN conforme o tipo)
    $var_seq2 = '000'; // sequencial secundario (usado no NNN)
    $var_seq3 = '000'; // sequencial terciario (usado no NNN)

    switch ($var_tipo) {
        case 'R':
            // Rotina: task_code e o proprio JIC
            // Ex: "370021" ou "14A081"
            $var_jic = $var_task_code;
            break;

        case 'N':
            // N-: dois formatos possiveis
            if (substr($var_task_code, 0, 2) === 'NR') {
                // Formato "NR370021-01": remove "NR", separa pelo hifen
                $var_sem_prefixo = substr($var_task_code, 2);
                $var_partes = explode('-', $var_sem_prefixo);
                $var_jic = $var_partes[0];
                $var_seq1 = isset($var_partes[1]) ? str_pad($var_partes[1], 3, '0', STR_PAD_LEFT) : '001';
            } else {
                // Formato "N370021001": N + JIC(6) + seq(3)
                $var_sem_prefixo = substr($var_task_code, 1);
                $var_jic = substr($var_sem_prefixo, 0, -3);
                $var_seq1 = substr($var_sem_prefixo, -3);
            }
            break;

        case 'NN':
            // NN: "NN14A081001001" → NN + JIC(6) + seq_Npai(3) + seq_NN(3)
            // O barcode NN imprime 2x o seq PROPRIO do NN (ultimo grupo do
            // task_code). O seq da N- pai (grupo do meio) NAO e impresso —
            // se imprimisse, irmaos NN do mesmo pai teriam barcode identico.
            $var_sem_prefixo = substr($var_task_code, 2);
            $var_jic  = substr($var_sem_prefixo, 0, -6);
            $var_seq1 = substr($var_sem_prefixo, -3); // seq proprio do NN
            // seq2 (seq da N- pai) nao aparece no barcode NN, fica "000" fixo
            break;

        case 'NNN':
            // NNN: "NNN131414008001001" → NNN + JIC(6) + seq1(3) + seq2(3) + seq3(3)
            $var_sem_prefixo = substr($var_task_code, 3);
            $var_jic  = substr($var_sem_prefixo, 0, -9);
            $var_seq1 = substr($var_sem_prefixo, -9, 3);
            $var_seq2 = substr($var_sem_prefixo, -6, 3);
            $var_seq3 = substr($var_sem_prefixo, -3);
            break;
    }

    // Garante que o JIC tenha 6 posicoes (LPAD com zeros)
    // JICs alfanumericos como "14A081" sao preservados, apenas completados
    $var_jic = str_pad($var_jic, 6, '0', STR_PAD_LEFT);

    // =========================================================
    // PASSO 3: Obter project_id (4 digitos) e skill_code (2 digitos)
    // =========================================================
    // project_id: LPAD com zeros para 4 posicoes
    $var_project_id = isset($data['project_id']) ? (int)$data['project_id'] : 0;
    $var_projeto = str_pad($var_project_id, 4, '0', STR_PAD_LEFT);

    // skill_code: usa o valor do banco, fallback "XX" quando NULL/vazio
    $var_skill = isset($data['skill_code']) ? trim($data['skill_code']) : '';
    if (empty($var_skill)) {
        $var_skill = 'XX';
    }
    // Garante 2 posicoes
    $var_skill = str_pad(substr($var_skill, 0, 2), 2, '0', STR_PAD_LEFT);

    // =========================================================
    // PASSO 4: Montar o barcode conforme o tipo
    // =========================================================
    // Layouts validados com os exemplos reais do cliente.
    // Rotina e N- tem 41 caracteres; NN e NNN tem 40 caracteres.

    $var_barcode = '';

    switch ($var_tipo) {
        case 'R':
            // R + 15 zeros + JIC(6) + "000" + projeto(4) + 6 zeros + skill(2) + "I" + "000"
            // Total: 1+15+6+3+4+6+2+1+3 = 41 caracteres
            $var_barcode = 'R'
                . str_repeat('0', 15)       // pos 02-16
                . $var_jic                   // pos 17-22
                . '000'                      // pos 23-25 (sequencial fixo rotina)
                . $var_projeto               // pos 26-29
                . str_repeat('0', 6)         // pos 30-35
                . $var_skill                 // pos 36-37
                . 'I'                        // pos 38
                . '000';                     // pos 39-41
            break;

        case 'N':
            // N + 15 zeros + JIC(6) + "000" + projeto(4) + 6 zeros + skill(2) + "I" + seq1(3)
            // Total: 1+15+6+3+4+6+2+1+3 = 41 caracteres
            // O sequencial NRC aparece apenas no final (pos 39-41), pos 23-25 e "000" fixo
            $var_barcode = 'N'
                . str_repeat('0', 15)       // pos 02-16
                . $var_jic                   // pos 17-22
                . '000'                      // pos 23-25 (fixo, igual rotina)
                . $var_projeto               // pos 26-29
                . str_repeat('0', 6)         // pos 30-35
                . $var_skill                 // pos 36-37
                . 'I'                        // pos 38
                . $var_seq1;                 // pos 39-41
            break;

        case 'NN':
            // N + 10 zeros + "N" + JIC(6) + seq_NN(3) + "000" + projeto(4) + 6 zeros + skill(2) + "I" + seq_NN(3)
            // Total: 1+10+1+6+3+3+4+6+2+1+3 = 40 caracteres
            $var_barcode = 'N'
                . str_repeat('0', 10)       // pos 02-11
                . 'N'                        // pos 12
                . $var_jic                   // pos 13-18
                . $var_seq1                  // pos 19-21 (seq NN)
                . '000'                      // pos 22-24 (fixo)
                . $var_projeto               // pos 25-28
                . str_repeat('0', 6)         // pos 29-34
                . $var_skill                 // pos 35-36
                . 'I'                        // pos 37
                . $var_seq1;                 // pos 38-40 (seq NN)
            break;

        case 'NNN':
            // N + 6 zeros + "NN" + JIC(6) + seq1(3) + seq2(3) + "000" + projeto(4) + 6 zeros + skill(2) + "I" + seq3(3)
            // Total: 1+6+2+6+3+3+3+4+6+2+1+3 = 40 caracteres
            $var_barcode = 'N'
                . str_repeat('0', 6)        // pos 02-07
                . 'NN'                       // pos 08-09
                . $var_jic                   // pos 10-15
                . $var_seq1                  // pos 16-18
                . $var_seq2                  // pos 19-21
                . '000'                      // pos 22-24 (fixo)
                . $var_projeto               // pos 25-28
                . str_repeat('0', 6)         // pos 29-34
                . $var_skill                 // pos 35-36
                . 'I'                        // pos 37
                . $var_seq3;                 // pos 38-40
            break;
    }

    return $var_barcode;
}

/**
 * fn_ler_barcode — Le/decodifica um barcode de 40/41 caracteres e retorna
 * os componentes essenciais (tipo, jic, sequenciais, project).
 *
 * @param string $barcode  Codigo de barras (R/N/NN/NNN)
 * @return array|false     Array associativo com os componentes:
 *                         tipo (R|N|NN|NNN), jic, seq1, seq2, seq3,
 *                         project_id, skill, tamanho, task_code.
 *                         task_code e montado para R/N/NNN e fica vazio
 *                         para NN (ambiguidade do layout — exige banco,
 *                         ver fn_barcode_buscar_task).
 *                         Retorna false se o codigo for invalido.
 */
function fn_ler_barcode($barcode)
{
    $var_barcode = trim($barcode);
    $var_len = strlen($var_barcode);

    // Validacoes basicas de tamanho (R/N- = 41, NN/NNN = 40)
    if ($var_len !== 40 && $var_len !== 41) {
        return false;
    }

    $var_tipo = 'R';
    $var_seg = array();

    // =========================================================
    // Detecta o tipo e extrai os segmentos por posicao fixa
    // =========================================================
    if ($var_len === 41) {
        // 41 chars: ROTINA ou NRC N- (mesma estrutura com prefixo diferente)
        $var_tipo = ($var_barcode[0] === 'N') ? 'N' : 'R';
        $var_seg = array(
            'jic'        => substr($var_barcode, 16, 6),   // pos 17-22
            'project_id' => (int)ltrim(substr($var_barcode, 25, 4), '0'), // pos 26-29
            'skill'      => substr($var_barcode, 35, 2),   // pos 36-37
            'seq1'       => substr($var_barcode, -3),      // pos 39-41 (000 na rotina)
        );
    } else {
        // 40 chars: verifica se NN ocupa as pos 08-09 (NNN) ou
        // se o segundo N esta na pos 12 (NN)
        if (substr($var_barcode, 7, 2) === 'NN') {
            // NNN — 40 caracteres:
            // N + 6 zeros + NN + JIC(6) + seq1(3) + seq2(3) + 000 + proj(4) + 6 zeros + skill(2) + I + seq3(3)
            $var_tipo = 'NNN';
            $var_seg = array(
                'jic'        => substr($var_barcode, 9, 6),    // pos 10-15
                'seq1'       => substr($var_barcode, 15, 3),   // pos 16-18
                'seq2'       => substr($var_barcode, 18, 3),   // pos 19-21
                'project_id' => (int)ltrim(substr($var_barcode, 24, 4), '0'), // pos 25-28
                'skill'      => substr($var_barcode, 34, 2),   // pos 35-36
                'seq3'       => substr($var_barcode, -3),      // pos 38-40
            );
        } else {
            // NN — 40 caracteres:
            // N + 10 zeros + N + JIC(6) + seq_NN(3) + 000 + proj(4) + 6 zeros + skill(2) + I + seq_NN(3)
            $var_tipo = 'NN';
            $var_seg = array(
                'jic'        => substr($var_barcode, 12, 6),   // pos 13-18
                'seq1'       => substr($var_barcode, 18, 3),   // pos 19-21 (seq NN)
                'project_id' => (int)ltrim(substr($var_barcode, 24, 4), '0'), // pos 25-28
                'skill'      => substr($var_barcode, 34, 2),   // pos 35-36
                'seq2'       => substr($var_barcode, -3),      // pos 38-40 (seq NN repetido)
            );
        }
    }

    $var_jic = ltrim($var_seg['jic'], '0');
    if ($var_jic === '') {
        $var_jic = $var_seg['jic'];
    }

    // =========================================================
    // Monta o task_code quando o barcode permite (formato canonico
    // de criacao — blank_abertura_nrc):
    //   R   -> jic                    (rotina: o proprio JIC)
    //   N   -> 'N' + jic + seq1       (N370021001)
    //   NN  -> ''  (layout NAO carrega o seq da N- pai — ver doc acima)
    //   NNN -> 'NNN' + jic + seq1 + seq2 + seq3
    // JIC no barcode tem 6 posicoes com LPAD de zeros. Regra de remontagem:
    //   - R  -> usa o JIC LIMPO (ltrim) — o task_code R nao tem padding
    //          (ex.: "MI320" vira "0MI320" no barcode e volta "MI320").
    //   - N/NNN -> usa o JIC BRUTO (6 posicoes) — preserva zeros reais.
    // =========================================================
    $var_task_code_montado = '';
    $var_jic_bruto = $var_seg['jic'];

    switch ($var_tipo) {
        case 'R':
            $var_task_code_montado = $var_jic;
            break;

        case 'N':
            $var_task_code_montado = 'N' . $var_jic_bruto . $var_seg['seq1'];
            break;

        case 'NN':
            // Ambiguidade do layout: exige resolucao no banco
            // (fn_barcode_buscar_task)
            $var_task_code_montado = '';
            break;

        case 'NNN':
            $var_task_code_montado = 'NNN' . $var_jic_bruto
                                    . $var_seg['seq1']
                                    . $var_seg['seq2']
                                    . $var_seg['seq3'];
            break;
    }

    $var_resultado = array(
        'tipo'       => $var_tipo,
        'jic'        => $var_jic,
        'seq1'       => isset($var_seg['seq1']) ? $var_seg['seq1'] : '000',
        'seq2'       => isset($var_seg['seq2']) ? $var_seg['seq2'] : '000',
        'seq3'       => isset($var_seg['seq3']) ? $var_seg['seq3'] : '000',
        'project_id' => isset($var_seg['project_id']) ? $var_seg['project_id'] : 0,
        'skill'      => isset($var_seg['skill']) ? $var_seg['skill'] : '',
        'task_code'  => $var_task_code_montado,
        'tamanho'    => $var_len,
    );

    return $var_resultado;
}

/**
 * fn_barcode_buscar_task — Localiza o task_id real no banco a partir do barcode.
 *
 * Regra (MRO-133): o barcode NN nao carrega o seq da N- pai; por isso, para
 * tipo NN a busca resolve em cascata:
 *   1. REGRA OFICIAL — pelo parentesco via parent_task_id:
 *      a. Acha a N- pai (task_code 'N' + jic) pelo project_id do barcode.
 *      b. Busca o filho NN daquele pai cujo task_code termine no seq_NN.
 *   2. NN SEM parent_task_id (importadas do P6): a lib NAO chuta — retorna
 *      AMBIGUO com a lista de candidatos quando mais de um casa, pois o
 *      seq impresso no barcode NN nao diferencia irmaos P6 entre si.
 * Para R/N/NNN usa o task_code montado em fn_ler_barcode.
 *
 * @param string $barcode  Codigo de barras (R/N/NN/NNN)
 * @return array  Estrutura com status e dados:
 *   OK            -> ['status'=>'OK', 'task_id'=>int, 'task_code'=>string]
 *   AMBIGUO       -> ['status'=>'AMBIGUO', 'candidatos'=>[[task_id, task_code],...],
 *                     'motivo'=>'...'] (NN sem vinculo com mais de uma task casando)
 *   NAO_ENCONTRADO-> ['status'=>'NAO_ENCONTRADO', 'motivo'=>'...']
 *   INVALIDO      -> ['status'=>'INVALIDO', 'motivo'=>'...'] (barcode invalido)
 */
function fn_barcode_buscar_task($barcode)
{
    $var_comp = fn_ler_barcode($barcode);

    if ($var_comp === false) {
        return array('status' => 'INVALIDO', 'motivo' => 'Barcode invalido ou formato nao suportado.');
    }

    // =========================================================
    // Tipos R / N / NNN: task_code montado diretamente
    // =========================================================
    if (!empty($var_comp['task_code'])) {
        $var_sql = "SELECT task_id, task_code FROM mro_tasks
                    WHERE task_code = '" . addslashes($var_comp['task_code']) . "'"
                  . " AND project_id = " . (int)$var_comp['project_id'];
        sc_lookup(rs_bc_task, $var_sql);

        if (!empty({rs_bc_task})) {
            return array(
                'status'    => 'OK',
                'task_id'   => (int){rs_bc_task[0][0]},
                'task_code' => {rs_bc_task[0][1]}
            );
        }
        return array('status' => 'NAO_ENCONTRADO', 'motivo' => 'Nenhuma task com task_code ' . $var_comp['task_code'] . ' no projeto ' . (int)$var_comp['project_id'] . '.');
    }

    // =========================================================
    // Tipo NN: resolve pelo parentesco (parent_task_id); sem pai,
    // lista candidatos em vez de chutar (AMBIGUO)
    // =========================================================
    if ($var_comp['tipo'] == 'NN') {
        $var_jic    = addslashes($var_comp['jic']);
        $var_seq_nn = addslashes($var_comp['seq1']); // seq_NN (filho) no barcode
        $var_proj   = (int)$var_comp['project_id'];

        // 1. REGRA OFICIAL: acha a N- pai (task_code 'N' + jic) no mesmo projeto
        $sql_pai = "SELECT task_id FROM mro_tasks
                    WHERE task_code = 'N" . $var_jic . "'
                      AND project_id = " . $var_proj;
        sc_lookup(rs_bc_pai, $sql_pai);

        if (!empty({rs_bc_pai})) {
            $var_pai_id = (int){rs_bc_pai[0][0]};

            // 2. Busca o filho NN daquele pai cujo task_code termine no seq_NN
            $sql_filho = "SELECT task_id, task_code FROM mro_tasks
                          WHERE parent_task_id = " . $var_pai_id . "
                            AND task_code LIKE 'NN" . $var_jic . "%'
                            AND task_code LIKE '%" . $var_seq_nn . "'
                            AND project_id = " . $var_proj;
            sc_lookup(rs_bc_filho, $sql_filho);

            if (!empty({rs_bc_filho})) {
                if (count({rs_bc_filho}) == 1) {
                    return array(
                        'status'    => 'OK',
                        'task_id'   => (int){rs_bc_filho[0][0]},
                        'task_code' => {rs_bc_filho[0][1]}
                    );
                }
                // Mais de um filho do mesmo pai casa (dado inconsistente): nao chuta
                $var_cands = array();
                foreach ({rs_bc_filho} as $linha_f) {
                    $var_cands[] = array((int)$linha_f[0], $linha_f[1]);
                }
                return array(
                    'status'      => 'AMBIGUO',
                    'candidatos'  => $var_cands,
                    'motivo'      => 'Barcode NN com mais de um filho do mesmo pai N-' . $var_jic . ' casando.'
                );
            }
        }

        // 3. NN SEM parent_task_id (importada do P6): lista todos os candidatos
        //    que casam com prefixo + seq final. Se exatamente 1, resolve; se
        //    mais de 1, retorna AMBIGUO (a lib NAO decide qual e a task certa).
        $sql_fb = "SELECT task_id, task_code FROM mro_tasks
                   WHERE task_code LIKE 'NN" . $var_jic . "%'
                     AND task_code LIKE '%" . $var_seq_nn . "'
                     AND project_id = " . $var_proj
                . " ORDER BY task_id";
        sc_lookup(rs_bc_fb, $sql_fb);

        if (empty({rs_bc_fb})) {
            return array(
                'status' => 'NAO_ENCONTRADO',
                'motivo' => 'Nenhuma task NN com JIC ' . $var_jic . ' e sequencial ' . $var_seq_nn . ' no projeto ' . $var_proj . '.'
            );
        }

        if (count({rs_bc_fb}) == 1) {
            return array(
                'status'    => 'OK',
                'task_id'   => (int){rs_bc_fb[0][0]},
                'task_code' => {rs_bc_fb[0][1]}
            );
        }

        // Ambiguo: lista os candidatos para o consumidor decidir/exibir
        $var_cands_fb = array();
        foreach ({rs_bc_fb} as $linha_fb) {
            $var_cands_fb[] = array((int)$linha_fb[0], $linha_fb[1]);
        }
        return array(
            'status'      => 'AMBIGUO',
            'candidatos'  => $var_cands_fb,
            'motivo'      => 'Barcode NN ambiguo: ' . count({rs_bc_fb}) . ' tasks sem vinculo (parent_task_id) casam com este codigo. Informe o vinculo no sistema ou consulte o Planejamento.'
        );
    }

    return array('status' => 'NAO_ENCONTRADO', 'motivo' => 'Tipo de barcode nao tratado.');
}

//FIM barcodeJIC
?>