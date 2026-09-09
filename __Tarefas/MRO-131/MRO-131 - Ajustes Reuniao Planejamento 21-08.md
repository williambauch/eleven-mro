# MRO-131 - Ajustes Reuniao Planejamento (21/08) - Leonel, Danilo, Debora e Bruno

**Status: EM ANDAMENTO**

## Descricao da tarefa

Ajustes levantados na reunião de Planejamento de 21/08 (Leonel, Danilo, Debora e Bruno):

## Cadastro do Projeto
1) No cadastro do Projeto o campo "Status do Projeto" ser uma lista PLANNING, EXECUTION, COMPLETED.
2) WO = Conferir se a Work Order está configurada como um bloqueio de número único, com limite de 4 caracteres, contendo um ponto no meio. Após o ponto, devem ser permitidos somente 2 números, seguindo o formato Número.Ano (01.26).
3) Cap HH limite = O limite deve aceitar somente números inteiros; valores decimais não são permitidos.

## Importacao do Excel do Primavera
4) Lista parcial de ajustes (Task Type, WBS_ID, Ferramenta calibrável, Skill Code) — **COMPLETO**. Task Type, WBS_ID, Skill Code Primary e Ferramenta Calibrável implementados e validados em reimportacao.

## Cadastro da tarefa
5) Estimated Hours x Budgeted Labor Hours — **COMPLETO**. HH unificado em `budgeted_labor_hours`; `estimated_hours` descontinuado da logica e telas.
6) Base Phase Code editável a qualquer momento — **COMPLETO**.

## Lista de Tarefa
7) Exibir soma de Consumed Hours (Actual Labor Units) — **COMPLETO**. Grid passa a oferecer colunas "P6 Actual Labor Units" (p6_actual_hours) e "MRO Actual Labor Units" (consumed_hours).
8) Limitar caracteres do campo Task Name — **COMPLETO**. Configurado na IDE: 60 caracteres a exibir no grid.

## Gantt
9) Rever ordenacao do Phase Code (formato "Numero - Descricao") — **COMPLETO**. Fases sem cadastro agrupadas em grupo unico "Fases Sem Cadastro" (visual roxo + aviso), fases cadastradas ordenadas por sort_order.
10) Comportamento incorreto de fallback de datas no Gantt (barra vira milestone) — **COMPLETO**. Normalizacao de datas no datasource: `is_milestone` da tabela e o unico fator de milestone; datas inconsistentes (fim vazio/igual/anterior ao inicio) geram barra de 1 dia.

## Para avaliacao
11) Layout de colunas por usuario na lista de tarefas — **COMPLETO**. Campo `sec_users.task_list_layout` + metodo `mCarregarLayoutColunas` (init_off p/ reais + display p/ todos) + view `v_mro_task_layout_campos` para o Multi Select na IDE. Validado na app espelho (fallback e layout personalizado por usuario).

## Sumario das alteracoes implementadas

## form_public_mro_projects

### Item 1 - Status do Projeto como lista fixa (PLANNING, EXECUTION, COMPLETED)

- Campo `project_status` configurado na IDE como lista fixa com PLANNING, EXECUTION e COMPLETED (antes era texto livre).
- Regra de negocio: somente os 3 valores da lista sao aceitos no cadastro do projeto.
- Normalizacao dos dados existentes: `IN PROGRESS` e `ACTIVE` -> `EXECUTION`; `PLANNED` -> `PLANNING`.
- Adicionado CHECK `chk_mro_projects_project_status` garantindo no banco somente PLANNING/EXECUTION/COMPLETED.
- Regra de negocio: valor padrao da coluna permanece PLANNING.
- Aplicada no banco — base ficou com PLANNING (16) e EXECUTION (6), sem valores fora da lista.

### Item 2 - Work Order validada no formato Numero.Ano (NN.NN) e unica entre projetos

**`methods/mValidarWorkOrder.php`**
- Novo metodo central de validacao da WO, retorna array `ok`/`msg` para reaproveitamento nos eventos.
- Regra de negocio: campo nao obrigatorio (vazio e aceito); formato `NN.NN` (ex.: 01.26) validado por regex `^\d{2}\.\d{2}$`.
- Regra de negocio: unicidade — WO nao pode estar em uso por outro projeto (ignora o proprio registro na edicao via `project_id`).

**`events/onValidate`**
- Chama `mValidarWorkOrder()` no submit; se invalido, exibe `sc_error_message` e aborta com `sc_error_exit`.

**`events_ajax/work_order_onChange`**
- Chama `mValidarWorkOrder()` no change Ajax do campo; se invalido, exibe `sc_ajax_message` e retorna (sem seguir o fluxo).

### Item 3 - Cap HH limite aceita somente numeros inteiros

- Campo `cap_hh_limit` configurado na IDE para aceitar somente numeros inteiros.
- Regra de negocio: valores decimais nao sao permitidos no limite de Cap HH.

---

## ctrl_import_excel

### Botao de instrucoes da importacao P6

**`button/btn_instrucoes`**
- Novo botao "Instrucoes de Importacao" (mesmo padrao visual da control_import_empenhos).
- Documenta o comportamento atual: 4 abas lidas do .xls (TASK, RSRC, TASKRSRC, TASKPRED), mapeamento coluna Excel -> campo do sistema, regras de conversao (status, datas, decimais, RII, zonas), auto-cadastros (skills/ferramentas/zonas) e upsert na reimportacao.
- Sem link de modelo de planilha (ainda nao existe).

### Bug 1 - assignments criados sem project_id

**`events/onValidateSuccess`**
- INSERT da Fase 4 (mao de obra) nao incluia `project_id` -> assignments nasciam com NULL e ficavam indistinguiveis por projeto.
- Corrigido: adicionado `project_id` na lista de colunas do INSERT e no SELECT (origem `tr.project_id`).
- Limpeza/backfill: DELETE dos 241 assignments do projeto 26 (importacao de teste, NOT_STARTED e sem timesheet); backfill (UPDATE) dos demais sem project_id (projetos 21-24, ~3850 registros NOT_STARTED) preenchendo via task.

### Regra de negocio - assignments somente na liberacao da Programacao

**`events/onValidateSuccess`**
- Bloco de geracao automatica de assignments (mao de obra) **comentado/desativado** na Fase 4, com explicacao de como reativar.
- Regra de negocio: assignments nao sao criados na importacao; serao criados quando a tarefa passar pela regra mestra de liberacao feita pelo grupo de PROGRAMACAO.
- Roteamento de ferramentas (mro_task_tools) permanece ativo.
- Removidos os 241 assignments criados no projeto 26 durante os testes (NOT_STARTED e sem timesheet).

### Bug 2 - dependencias (TASKPRED) nao importadas

**`events/onValidateSuccess`**
- Chave do upsert de `mro_task_dependencies` estava `['task_id', 'pred_task_id']` (colunas inexistentes) -> todas as linhas eram puladas (0 dependencias).
- Corrigido: chave real `['predecessor_task_id', 'successor_task_id']`; tabela nao possui `project_id` e passou a ser excluida do filtro/INSERT de projeto.
- Guardas contra WHERE/campos vazios.
- Validado em reimportacao: 111 dependencias gravadas, batendo exato com as 111 linhas validas da aba TASKPRED do arquivo de exemplo (FS/SS com lag).

### created_by padronizado em mro_task_dependencies

- Coluna `created_by` nao tinha default -> registros da importacao ficavam NULL.
- UPDATE dos NULL para 'Sistema' + ALTER TABLE SET DEFAULT 'Sistema' (mesmo padrao de mro_tasks).

### Item 4 - WBS_ID importado (com WBS coringa PENDENTE DE REVISAO)

**`events/onValidateSuccess`**
- Nova regra `LOOKUP_WBS`: WBS Code do P6 (ex.: SHL01/26.WS.DGX) vinculado pelo sufixo que casa com o wbs_code global (ex.: WS.DGX), pegando o mais especifico.
- Regra de negocio: sem correspondencia -> task vinculada ao WBS coringa `PR` (PENDENTE DE REVISAO), nunca fica sem WBS. WBS vazio no Excel tambem vai para o coringa.
- Mapeamento no mro_import_columns: coluna 2 (WBS Code) -> `wbs_id` (LOOKUP_WBS) e coluna 23 (Resource ID) -> `skill_code` (LOOKUP_SKILL).
- Criado WBS NIVEL coringa: `wbs_code = 'PR'`, nome PENDENTE DE REVISAO, sort_order 999.

### Item 4 - Skill Code Primary importado

**`events/onValidateSuccess`**
- Nova regra `LOOKUP_SKILL`: Resource ID do P6 (col 23, ex.: E4) validado em mro_skills (upper).
- Regra de negocio: skill sem cadastro -> campo vazio (NULL).

### Item 4 - Task Type importado (lista oficial do Leonel)

- mro_task_types passa a conter SOMENTE a lista oficial do Leonel (16 tipos: OPC, FNC, VCK, GVI, DET, SDI, CPCP, LUB, SVC, RST, DIS, STO, AD, MOD, EXEC, PDGX).
- Removidos NRC/OA/RET (nao estao na lista; sem FK, tasks antigas preservam o valor gravado). RST adota nome da lista (Restoration).
- Mapeamento no mro_import_columns: coluna 34 (Task Type) -> `task_type` (LOOKUP_TASK_TYPE).

**`events/onValidateSuccess`**
- Nova regra `LOOKUP_TASK_TYPE`: codigo do P6 validado em mro_task_types (upper).
- Regra de negocio: sem correspondencia na lista oficial -> campo vazio (NULL).

### Item 4 - Ferramenta Calibrável (is_calibrated_tool)

- Adiciona coluna `is_calibrated_tool boolean NOT NULL DEFAULT false` em mro_tasks.
- Mapeamento no mro_import_columns: coluna 58 (CALIBRATED TOOLS REQUIRED, Y/N) -> `is_calibrated_tool` (BOOLEAN_YN).

**`events/onValidateSuccess`**
- Nova regra `BOOLEAN_YN`: Y/S -> true; N/vazio -> false.

### Validacao da reimportacao (projeto 26 - TECOTECO01)
- Reimportacao da planilha de exemplo validada apos os ajustes de WBS/Skill/Task Type: tasks 246, task_resources 559, dependencias 111, assignments 0 (regra liberacao).
- WBS: 198 tasks vinculadas direto (WS.TC 155, TA.TATM 26, WS.DGX 16, WS.CE 1) + 48 no coringa PR (NR.* sem correspondencia). Nenhuma task sem WBS.
- Skill: 231 tasks com skill_code (A4/E4/S4/M4/I4) + 15 sem (sem Resource ID na planilha).
- Task Type: 169 tasks preenchidas (EXEC 143, GVI 26) + 77 vazias (FT/PR e sem valor - sem correspondencia na lista oficial).
- is_calibrated_tool: 76 tasks true (Y do Excel) + 170 false (N 106 + vazio 64), batendo exato com a coluna 58 da planilha.

---

## blank_pdf_pack_jic

### Capa do PDF JIC usa is_calibrated_tool no campo "Ferramentas Calibráveis"

**`methods/mCarregarDadosTask`**
- SELECT trocou `(SELECT COUNT(*) FROM mro_task_tools ...) AS has_tools` por `CASE WHEN t.is_calibrated_tool IS true THEN 1 ELSE 0 END AS is_calibrated_tool`.
- Array de dados: chave `has_tools` substituida por `is_calibrated_tool`.

**`methods/mGerarPagina1JIC`**
- Campo "Were Calibrating Tools Used? (YES/NO)" da capa JIC padrao agora usa `$data['is_calibrated_tool']` (antes `has_tools`).

**`methods/mGerarPagina1NR`**
- Variavel `$var_has_tools = (int)$data['is_calibrated_tool']` (flag da task no lugar da contagem de ferramentas vinculadas).
- Regra de negocio: o sim/nao de ferramentas calibraveis da capa reflete o flag `is_calibrated_tool` da task (origem: coluna CALIBRATED TOOLS REQUIRED da importacao P6), nao mais a existencia de ferramentas em mro_task_tools.

**Validacao:** PDF de teste gerado com sucesso apos a alteracao.

---

## form_public_mro_task_resources

### Item 5 - Recalculo de HH grava em budgeted_labor_hours

**`methods/mRecalcularEstimatedHours`**
- Metodo passa a somar as `budgeted_hours` dos recursos LABOR (join com mro_resources filtrando resource_type = 'LABOR') e gravar o total em `mro_tasks.budgeted_labor_hours` (antes gravava em estimated_hours). Nome do metodo mantido por compatibilidade.
- Retorno formatado com `number_format($var_total, 2, ',', '')` - sempre 2 casas decimais (ex.: 1 -> "1,00", 3.5 -> "3,50") para o sc_master_value exibir no form mestre sem perder formatacao.

**`events/onAfterInsert`, `events/onAfterUpdate`, `events/onAfterDelete`**
- Chamada `sc_master_value("budgeted_labor_hours", ...)` no lugar de "estimated_hours".
- Regra de negocio: ao adicionar/editar/remover skill (mao de obra) da tarefa, o campo Budgeted Labor Hours do cadastro e recalculado pela soma das horas dos LABOR.

### Validacao (teste E2E task 90A149 - TECOTECO01)
- ADD skill S4 (2,00h): budget 1,00 -> 3,00 (banco confere).
- EDIT skill S4 p/ 2,50h: budget 3,00 -> 3,50 (banco confere).
- REMOVE skill S4: budget 3,50 -> 1,00 (banco confere).
- ADD skill A4 (1,25h): budget 1,00 -> 2,25 - soma decimal correta.
- Campo exibido no form mestre como "Budgeted Labor Hours" com 2 casas decimais (revalidado apos ajuste do retorno).
- Obs.: campo Budgeted Hours do form de recursos aceita no maximo 2 casas decimais (alinhado aos dados P6).

---

## form_public_mro_tasks

### Item 5 - HH unificado em budgeted_labor_hours (estimated_hours descontinuado)

- Preenche `budgeted_labor_hours` de todas as tasks com a soma das `budgeted_hours` dos LABOR de mro_task_resources.
- Tasks sem LABOR alocado ficam com o campo vazio (NULL).
- Regra de transicao: onde budgeted_labor_hours ficou vazio mas estimated_hours > 0, copia o valor legado - nenhuma task perde horas.
- Validado: 18.357 tasks com budgeted_labor_hours > 0 e 0 tasks orfas (com horas antigas sem HH).

**`button/btn_enviar_prog`**
- Validacao de envio p/ Programacao passa a exigir `budgeted_labor_hours` > 0 (antes estimated_hours).

**`_Bibliotecas_Internas/mro_engine.php` e `Timesheet/ctrl_abertura_nrc/methods/fn_calcular_oa_nrc`**
- Motor O&A/CAP e liberacao passam a ler/somar `budgeted_labor_hours` (HH unificado). `estimated_material_cost` (custo de material) permanece inalterado.

**Schemas/PDFs/grids (alias de exibicao)**
- `tasks/grid_public_mro_tasks`, `Almoxarifado/grid_provedoria_release`, `Over And Above/grid_mro_tasks_oa_details`, `Timesheet/grid_mro_timesheet_consolidado`, `reports/*` (jobcard, pdf_jec, pdf_jic, pdf_jobcard, pdf_pack_jic, pdf_pack_universal, pdf_jic_print, blank_pdf_pack_jic) e `Kanban/blank_modelo_teste`: campos de horas passam a ler `budgeted_labor_hours` (com alias de exibicao para nao quebrar layout/IDE).

### Item 6 - Base Phase Code editavel a qualquer momento

**`events/onLoad`**
- Removido codigo que deixava o campo `baseline_phase_code` readonly/bloqueado para edicao.
- Regra de negocio: o campo Base Phase Code pode ser editado a qualquer momento no cadastro da tarefa (antes ficava restrito a determinadas condicoes).
- Campo mantido como SELECT com lookup em `mro_project_phases` (configuracao da IDE).

---

## grid_public_mro_tasks

### Item 7 - Colunas de horas consumidas (P6 Actual e MRO Actual Labor Units)

**`sql/schema.sql`**
- Campo `p6_actual_hours` ja existia no schema (origem: coluna "(*)Actual Labor Units(h)" da importacao P6).
- Adicionado campo calculado `consumed_hours` = soma de `mro_task_assignments.actual_qty_hours` da task (subquery COALESCE(SUM(...),0)).
- Regra de negocio: `p6_actual_hours` e o espelho do Primavera (nao e atualizado por rotina do MRO - somente importacao); `consumed_hours` reflete as horas reais apontadas pelos mecanicos no MRO (alimentado pelo fechamento de timesheet -> actual_qty_hours, via aplicacao control_pause_task, sem trigger).
- Decisao de arquitetura: mantido subselect no schema (volume atual ~4k assignments e paginacao tornam barato); nao criada coluna denormalizada com trigger (risco de dessincronizacao). Recomendado criar indice em mro_task_assignments(task_id) se necessario.

**Configuracao na IDE**
- Ambos os campos ficam disponiveis como coluna opcional no recurso "Colunas" da grid (usuario pode adicionar/remover): label "P6 Actual Labor Units" (p6_actual_hours) e "MRO Actual Labor Units" (consumed_hours).
- Validacao: subquery testada com dados reais (ex.: task 370026 com 427,35h consumidas vs p6_actual_hours 0,00).

### Item 8 - Limite de caracteres do Task Name no grid

- Configurado na IDE (grid_public_mro_tasks): campo Task Name com "Qtde de caracteres a exibir = 60" (Quantidade de bytes a exibir).
- Regra de negocio: limita o texto exibido na coluna para reduzir a altura das linhas e tornar a grid mais compacta.
- Obs.: configuracao de apresentacao da IDE (nao aparece no config.json de mapeamento).

### Item 11 - Layout de colunas por usuario na lista de tarefas

- Proposta: campo `sec_users.task_list_layout` (varchar) guarda a lista de colunas que o usuario quer ver (nomes reais dos campos + virtuais, separados por virgula). Sem valor, usa a lista padrao da reuniao (13 campos). O usuario edita via form separado baseado em sec_users expondo SOMENTE esse campo (Multi Select).

**`migrations/enviar_para_publicar/MRO-131_task_list_layout.sql`** — **PENDENTE de rodar em producao**
- `ALTER TABLE public.sec_users ADD COLUMN IF NOT EXISTS task_list_layout varchar(500)` + COMMENT.

- View `v_mro_task_layout_campos` com os campos disponiveis para o Multi Select (id = nome do campo na aplicacao, descricao = label em tela). A IDE nao interpreta `SELECT ... FROM (VALUES...)` direto no campo - por isso a view.
- Na IDE: `SELECT id, descricao FROM public.v_mro_task_layout_campos ORDER BY descricao`.

**`methods/mCarregarLayoutColunas.php`** (FASE 2)
- `mCarregarLayoutColunas($var_modo)` controla a visibilidade das colunas conforme o usuario.
- Modo `init` (chamado no `events/onApplicationInit`): `sc_field_init_off('campo1', 'campo2', ...)` UNICA chamada com os campos REAIS do schema (oculta na carga). `task_description` NAO entra (sempre visivel). Inclui `consumed_hours` (MRO Actual Labor Units).
- Modo `display` (chamado no `events/onScriptInit`): `sc_field_display({campo}, on/off)` - religa os campos da lista do usuario (reais ocultados pelo init_off + virtuais `btn_*`, `nr`, `status_badge`) e desliga os que nao estao na lista. `task_description` fica sempre 'on'.
- Le `sec_users.task_list_layout` do usuario logado (`[usr_login]`); vazio/NULL -> usa lista padrao (fallback).
- Aprendizados validados em teste (nao repetir): `sc_field_init_off` so atua em campos REAIS (colunas do SQL), parametros com ASPAS; campos VIRTUAIS (botoes/calculados da IDE) so respondem a `sc_field_display`; macro exige campos literais (nao aceita array/string dinamica como argumento unico); onApplicationInit roda 1x/sessao.

**`events/onApplicationInit`** - chama `mCarregarLayoutColunas('init')` (escopo do init_off).
**`events/onScriptInit`** - chama `mCarregarLayoutColunas('display')` no inicio (escopo do display).

**Validacao no navegador (app espelho grid_public_mro_tasks_copy_colunas)**
- Usuario sem `task_list_layout` -> cai no fallback e exibe os 13 campos da lista padrao; extras ocultos.
- Usuario com `task_list_layout` (ex.: william = `created_at, updated_at`) -> exibe somente `task_description` + `created_at` + `updated_at`.
- Coluna `consumed_hours` (MRO Actual Labor Units) NAO aparece quando fora da lista (corrigido: campo existe na grid real mas nao no config.json - adicionado manualmente ao init_off e display).

---

## Tabela de dominio - Capitulos ATA (mro_ata_chapters)

### Carga da lista oficial de ATAs (aba "(1) ATA" do TIPOS DE CAMPOS rev. 02.xlsx)

- Nova tabela de dominio `mro_ata_chapters` com os 71 capitulos ATA da lista do cliente (aba "(1) ATA" do arquivo TIPOS DE CAMPOS rev. 02.xlsx).
- Estrutura: `ata_id` (PK autoincremento serial), `ata_number` (numero do capitulo - NAO e PK, compoe o nome exibido), `ata_name` (descricao), `sort_order` (ordem da lista, 10 em 10), `created_at`.
- Migration com `DROP TABLE IF EXISTS` + `CREATE` + `INSERT` simples (sem ON CONFLICT - tabela recriada do zero).
- Regra de negocio: tabela de DOMINIO/LOOKUP (sem FK em mro_tasks.ata_chapter); alimenta o SELECT do campo `ata_chapter` no cadastro da tarefa.
- Nome composto para exibicao no padrao das fases: `CONCAT(ata_number, ' - ', ata_name)` (ex.: "27 - FLIGHT CONTROLS").

**Configuracao na IDE (form_public_mro_tasks)**
- Campo `ata_chapter` configurado com SELECT na nova tabela:
```sql
SELECT ata_id, concat(ata_number, ' - ', ata_name)
FROM "public".mro_ata_chapters
ORDER BY sort_order
```
- O valor gravado em `mro_tasks.ata_chapter` permanece o codigo em 2 digitos (ex.: "27"); a conversao numero <-> 2 digitos fica a cargo da tela/importacao quando necessario.

---

## blank_gantt

### Item 9 - Ordenacao do Phase Code: fases sem cadastro agrupadas

- View `view_gantt_datasource` passa a agrupar: fase CADASTRADA em `mro_project_phases` mantem grupo proprio por fase (F{projeto}_{fase}, nome "Numero - Descricao", ordenado por `sort_order`); fase SEM cadastro cai em UM grupo unico por projeto (F{projeto}_PENDENTE, nome "Fases Sem Cadastro em mro_project_phases", `phase_sort` 999 para ficar por ultimo).
- Regra de negocio: quando a Digex cadastrar a fase em `mro_project_phases`, a task sai do grupo pendente automaticamente (sem nova alteracao).
- Nova coluna `fase_sem_cadastro` (boolean) para o front aplicar marcador visual.
- View tambem passou a expor `data_inicio_str`/`data_fim_str` (texto `YYYY-MM-DDT00:00:00`) para consumo no JS sem deslocamento de fuso (item 10).

**`events/onExecute` (PHP datasource)**
- Linhas PHASE pendentes recebem prefixo de alerta (`\u{26A0}`) no nome e cor roxa (#8e44ad) - distinta do laranja das NRCs.
- Regra de negocio: arrasto horizontal (editar datas) dentro do grupo PENDENTE NAO e mudanca de fase - permite ajustar datas normalmente; fase so e definida ao arrastar para grupo de fase real cadastrada.

**`events/onExecute` (JS - Syncfusion)**
- `queryTaskbarInfo` corrigido: campos custom (Type, FaseSemCadastro) ficam SOMENTE em `taskData` no record interno do Syncfusion (nao copiados ao topo). Helper `lerDadosTask()` normaliza o acesso; sem isso todas as barras caiam no else (azul).
- Cores da hierarquia: PROJECT preto, PHASE cinza, fase pendente roxo, TASK azul, NRC laranja.
- Bloqueio de edicao: linhas PROJECT/PHASE com `pointer-events: none` (nao arrastam); duplo clique em task abre o form completo em modal; duplo clique em fase bloqueado.
- Tooltip customizado em pt-BR (Inicio/Fim/Duracao/Progresso, duracao calculada de inicio-fim quando ausente).
- Botao "Legenda" no header abre modal com legenda de cores e dicas de uso.

### Item 10 - Fallback de datas: barra nunca vira milestone indevido

**`events/onExecute` (PHP datasource)**
- Regra de negocio: `is_milestone` da tabela `mro_tasks` e o UNICO fator que define milestone (o Syncfusion transforma em hexagono quando a duracao e 0 - fim <= inicio).
- Para task comum (is_milestone false): normaliza datas - fim vazio, fim igual ao inicio OU fim ANTERIOR ao inicio (dado inconsistente, ex.: target_end 2022 < target_start 2027) vira sempre barra de 1 dia.
- Task de 1 dia usa `Duration = 1` com `EndDate = StartDate` (em vez de somar +1 dia no fim, que fazia o Syncfusion calcular 2 dias de duracao - ex.: 31/05->31/05 mostrava Fim 01/06 com 2 dias). Campo `duration: 'Duration'` adicionado ao taskFields e `Duration` ao datasource (fluxo normal + GET_DATASOURCE).
- Formato das datas: `YYYY-MM-DDT00:00:00` (hora local explicita) - com `YYYY-MM-DD` puro o JS trata como UTC e desloca 1 dia no fuso -03:00 (fim volta ao dia do inicio e a barra vira milestone).
- `includeWeekend: true` no Gantt: MRO opera 24/7; com o default (false) o Syncfusion pulava fins de semana e as barras terminavam dias depois do previsto.
- Milestone real (is_milestone true) recebe data unica e permanece como marco (nao recebe Duration).
- Bloqueio de edicao por status no backend SAVE_TASK: tasks RELEASED/COMPLETED/CANCELLED nao podem ter datas alteradas pelo Gantt (mesma regra do form_public_mro_tasks) - antes o backend aceitava e burlava a regra.

**`events/onExecute` (JS - Syncfusion)**
- `traduzirDiasTimeline()`: observer traduz os dias da semana da timeline (vinham em ingles S/M/T/W... por ausencia de CLDR pt-BR) para D/S/T/Q/Q/S/S.

**`events/onExecute` (backend SAVE_TASK)**
- Validacao de status adicionada: RELEASED/COMPLETED/CANCELLED retornam erro amigavel ao tentar salvar datas pelo Gantt.

### Logs de debug temporarios

**`events/onExecute` (JS)**
- Flag `GANTT_DEBUG = true` + helper `logGantt()` com prefixo `[Gantt]` em queryTaskbarInfo/actionBegin/actionComplete/dataBound para diagnostico em testes.
- Regra: desligar trocando `GANTT_DEBUG` para `false` quando o Gantt sair da fase de testes.

### Recarga do datasource sem reload ao fechar o modal do form

**`events/onExecute` (PHP backend)**
- Nova acao AJAX `GET_DATASOURCE` (POST `action_gantt=GET_DATASOURCE`): devolve `{status:'success', data:[...]}` com o MESMO SELECT + tratamento de datas do fluxo principal.
- Captura do filtro `glo_project_ids`/`glo_project_id` movida para o TOPO do arquivo (antes do bloco AJAX) - usada tanto no fluxo normal quanto no GET_DATASOURCE.

**`events/onExecute` (JS - Syncfusion)**
- Instancia exposta em `window.ganttChartGlobal` (apos appendTo).
- `fecharModalTask()` nao faz mais `location.reload()`: chama `recarregarDatasourceGantt()` -> fetch GET_DATASOURCE -> `updateDataSource(data)`. Fallback para reload se a resposta falhar ou nao houver instancia.
- **Foco na task editada**: `dataBound` so faz scroll automatico no 1o carregamento (flag `ganttScrollInicialFeito`) - nao rouba o scroll nas atualizacoes via modal. `focarTaskNoGantt(taskId)` rola a timeline ate a data da task + grid vertical ate a linha + destaque amarelo (#fff3cd) por 2s.
- `abrirModalTask(url, taskId)` recebe o task_id (guardado em `taskIdModalAtual`) nos 3 pontos de abertura (dblclick DOM, actionBegin rowEditing, recordDoubleClick).
- Validado: task no fim da timeline (jul/2027) manteve scroll 100% apos fechar o modal (nao volta ao inicio) e ficou visivel com destaque.

### Arrasto da barra para trocar a task de fase

**`events/onExecute` (JS - Syncfusion)**
- `allowTaskbarDragAndDrop: true` habilitado (default false): permite arrastar a barra da task VERTICALMENTE ate outra fase - o Syncfusion muda o ParentId e o backend atualiza o `phase_code` (validando a fase em `mro_project_phases`).
- `allowRowDragAndDrop: false` (mantido): nao permite reordenar linhas livremente na grid.
- Regras mantidas no backend: NRC bloqueada (segue a fase da rotina-mae); grupo PENDENTE e virtual (nao muda fase); fase inexistente e rejeitada; RELEASED/COMPLETED/CANCELLED bloqueados.
- Validado com drag real: task 3 (rotina) movida INDUCTI -> OP/FUNC (fase gravada + auditoria), restaurada depois.

### Legenda do Gantt - explicacao do percentual de progresso

**`events/onExecute` (JS - modal Legenda)**
- Nova secao "Porcentagem de progresso (%)" no botao Legenda: explica que o preenchimento da barra e derivado do Status Code na `view_gantt_datasource` (COMPLETED = 100%, IN_PROGRESS = 50%, demais status = 0%) e nao e editavel manualmente no Gantt.

---

### Validacao dos itens 9 e 10 e melhorias (projetos 2, 24 e 26)
- Barras de 1 dia nao viram mais milestone (ex.: task 29793 AIRCRAFT DOCKING do GOL01/27 com target_end 2022 < 2027 agora e barra normal; 0 milestones indevidos nas 557 taskbars do projeto 24).
- Task de 1 dia mostra Fim na data correta com "Duracao 1 dia" (ex.: task 30119 AIRCRAFT FINAL INSPECTION 15/10/2025 -> 15/10/2025, antes aparecia 2 dias).
- Datas batem com o banco (includeWeekend true; task multi-dia 02/02->11/02 nao pula mais fins de semana).
- Cores/hierarquia/tooltip/bloqueios/legenda (incl. explicacao do % de progresso) validados no navegador; console sem erros JS em multi-projeto (2.241 linhas) e projeto inexistente (mensagem amigavel).
- Recarga do datasource via GET_DATASOURCE ao fechar o modal validada (sem reload, mantem foco/scroll na task editada); drag de mudanca de fase validado (allowTaskbarDragAndDrop).
