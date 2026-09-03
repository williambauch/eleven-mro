# MRO-133 - Fluxo de Liberação de Tarefas (Regra Mestra, Provedoria e Liberação Parcial)

**Status: CONCLUIDO**

## Descricao da tarefa

Implementar o fluxo de liberação de tarefas definido na reuniao "Provedoria & Estoque" (27/08), envolvendo Planejamento, Provedoria e Manutencao:

1) **Regra Mestra de Liberação** (PROGRAMADOR): o programador clica em "Liberar Execucao" (btn_liberar_para_execucao). O sistema verifica material bloqueante (`is_blocking_task = true`) e material pendente de separacao pela provedoria:
   - Se NAO ha material bloqueante: task passa direto para RELEASED e cria os assignments de todas as SKILLs da JIC.
   - Se SIM: task passa para PENDING_PROVIDER e entra na fila da Provedoria, sem criar assignments.

2) **Enquanto PENDING_PROVIDER**, a Provedoria podera:
   - A) Bipar todos os materiais e liberar totalmente (RELEASED + assignments de todas as SKILLs).
   - B) Liberar parcialmente (RELEASE_PARTIAL + assignments de todas as SKILLs), com dois objetivos:
     - **Objetivo 01 - Adiantar o trabalho da mecanica**: caixa ("Blocked Material") permanece VERDE e `provider_pack_status = 'PARTIAL_OK'`.
     - **Objetivo 02 - Divergencia ou falta de material**: provedoria separa o disponivel e finaliza o pacote parcial com divergencia. O sistema registra `provider_pack_status = PARTIAL_DIVERGENCE` e acende a caixa VERMELHA como aviso para PROGRAMACAO. O status da JIC nao e alterado neste momento. A JIC e encaminhada a programacao pela grid (botao "Enviar para Programacao" / state_divergence), mudando para DIVERGENCE_PROVIDER. A partir dai SOMENTE a programacao pode destravar: corrige os materiais, confere a caixa (verde) e roda a Regra Mestra de Liberacao.

3) Na separacao (terminal Bip de Saida), a provedoria escolhe como finalizar o pacote:
   - **Finalizar Separacao (Pacote Completo)** - 100% dos materiais bipados.
   - **Finalizar Parcial (adiantar p/ mecanica)** - Objetivo 01 (caixa VERDE).
   - **Finalizar Parcial (divergencia / falta material)** - Objetivo 02 (caixa VERMELHA).

Criterios de aceite:
- Liberacao parcial nao exige 100% dos materiais; liberacao completa exige 100% separado.
- Bip NAO altera o status_code (apenas sinaliza a divergencia via `provider_pack_status` + caixa vermelha).
- `provider_pack_status` e campo forte de andamento do pacote; nunca e limpo na saida (vira historico).
- `provider_divergence_note` registra a nota de divergencia da provedoria (texto livre, lido pela programacao).
- Todo evento relevante registrado em `mro_task_history` (auditoria).

## Sumario das alteracoes implementadas

## _Bibliotecas_Internas

### mro_engine.php — motor central de liberacao (MRO-133)

**`mro_engine.php`**
- `fn_liberar_task_para_execucao` lê o estado atual do `provider_pack_status` (campo forte) para decidir o fluxo.
- Regra de negocio: liberacao TOTAL pela provedoria exige 100% dos materiais separados (trava real, validada tambem na grid e no motor); liberacao PARCIAL nao exige.
- Regra de negocio: origem PLANEJADOR resolvendo divergencia (PARTIAL_DIVERGENCE/DIVERGENCE_PROVIDER) com material bloqueante devolve a JIC a provedoria com `PROVIDER_CONTINUE` (preserva RELEASE_PARTIAL se ja possui assignments); sem material libera RELEASED com `RESOLVED_BY_PROG`.
- Regra de negocio: provedoria PARCIAL registra `provider_pack_status = PARTIAL_OK`; parcial NAO força caixa vermelha (a cor e decidida somente pelo bip).
- Regra de negocio: `provider_pack_status` NUNCA e limpo na saida da fila (vira historico do pacote); `is_blocked_material = false` na liberacao total e na resolucao da programacao.
- Registra auditoria em `mro_task_history`: RELEASE_PARTIAL, RELEASED_BY_PROVEDORIA, RESOLVED_TO_PROVIDER, RESOLVED_BY_PROG, PENDING_PROVIDER.
- Cria assignments por skill (fn_criar_assignments_por_skill) somente em RELEASED ou RELEASE_PARTIAL (nunca em PENDING_PROVIDER).

---

## Almoxarifado/grid_provedoria_release

### Botao de barra de acao com 3 estados (Liberacao Completa / Parcial / Enviar p/ Programacao)

**`button/barra_acao/btn_barra_liberacao.scriptcase`**
- Botao AJAX com 3 estados: `state_released` (Liberacao Completa), `state_partial` (Liberacao Parcial), `state_divergence` (Enviar para Programacao).

**`events/onRecord`**
- Regra de negocio: `DIVERGENCE_PROVIDER` -> botao OCULTO (JIC ja enviada, somente acompanhamento).
- Regra de negocio: `PARTIAL_DIVERGENCE` -> `state_divergence` (Enviar p/ Programacao).
- Regra de negocio: predecessora bloqueada (manual/automatica) -> botao OCULTO (liberacao impedida).
- Regra de negocio: `PENDING_PROVIDER + PARTIAL_OK` -> `state_partial` (Liberacao Parcial).
- Regra de negocio: `COMPLETED` -> `state_released` (Liberacao Completa).
- Regra de negocio: demais (PENDING/IN_PROGRESS/RELEASE_PARTIAL sem COMPLETED) -> botao desabilitado.
- Icones de material/predecessora com titulos e cores (verde/vermelho) e badge de status.

**`events_ajax/actbtn_btn_barra_liberacao_onClick`**
- Regra de negocio: `state_divergence` conta separados; se houve material separado cria assignments + registra RELEASE_PARTIAL momentaneo; muda status para DIVERGENCE_PROVIDER + auditoria TO_DIVERGENCE_PROVIDER.
- Regra de negocio: trava de re-envio (ja em DIVERGENCE_PROVIDER nao re-envia).
- Regra de negocio: liberacao TOTAL exige 0 pendentes de separacao (mensagem "Separacao Incompleta"); PARCIAL cria assignments e mantem JIC aguardando material.

**`sql/schema.sql`**
- SELECT inclui `provider_pack_status`, `total_separar`, `separados` e `pct_separado` (com mesmo criterio do Gated Process).
- Regra de negocio: fila exibe tasks com status PENDING_PROVIDER / RELEASE_PARTIAL / DIVERGENCE_PROVIDER.

### Botao "Nota" (form_provider_divergence_note)

**`button/barra_acao/btn_divergence_note.scriptcase`**
- Botao LINK "Nota" (roxa) por linha, abre o form_provider_divergence_note para a provedoria registrar a nota de divergencia.

---

## Almoxarifado/blank_mro_provedoria_bip

### Terminal de bip com 3 tipos de finalizacao de pacote

**`events/onExecute`**
- Acoes: LOAD_JIC (bip da JIC), LOAD_JIC_ID, SEPARAR (bip do material), FINALIZAR / FINALIZAR_PARTIAL_OK / FINALIZAR_PARTIAL_DIVERG.
- Regra de negocio: bip aceita JICs em PENDING_PROVIDER ou RELEASE_PARTIAL, sem bloqueio e com `provider_pack_status` em PENDING/IN_PROGRESS/PARTIAL_OK/COMPLETED/PROVIDER_CONTINUE (nao aceita PARTIAL_DIVERGENCE/DIVERGENCE_PROVIDER).
- Regra de negocio: diagnostico em camadas quando a JIC nao entra na fila (divergencia aguardando programacao, bloqueio de material, status nao liberado, multiplos projetos).
- Regra de negocio: no PRIMEIRO material separado da JIC marca o pacote como IN_PROGRESS (antes PENDING/NULL).
- Regra de negocio: FINALIZAR (pacote completo) exige 100% separado (trava de integridade).
- Regra de negocio: FINALIZAR_PARTIAL_OK -> `PARTIAL_OK` + caixa verde (sem divergencia); FINALIZAR_PARTIAL_DIVERG -> `PARTIAL_DIVERGENCE` + caixa vermelha; FINALIZAR -> `COMPLETED` + caixa verde.
- Regra de negocio: o bip NAO altera o status_code — apenas registra a decisao do pacote no `provider_pack_status` e no `mro_task_history` (PACK_FINALIZED / PACK_PARTIAL_OK / PACK_PARTIAL_DIVERGENCE).
- MRO-133: resposta JSON de sucesso inclui `proxima_acao` orientando o provedor a concluir na grid_provedoria_release (Liberacao Completa / Parcial / Enviar p/ Programacao), exibida em box azul destacado no terminal.
- Mensagem do Obj 01 corrigida (nao diz mais que o trabalho "ja foi adiantado" antes do clique na grid).

**`events/onExecute` (HTML/JS do terminal)**
- 3 botoes de finalizar com confirmacao; funcao `mostrarBotoesFinalizar(tudoSeparado, jaTeveParcial)`.
- Regra de negocio: quando a JIC ja teve parcial (RELEASE_PARTIAL/PROVIDER_CONTINUE) o botao "Parcial Obj 01 (adiantar)" fica oculto — so o "Parcial Obj 02 (divergencia)" aparece.

### Item 02 - aceitar barcode do Pack JIC (identifica JIC e Projeto automaticamente)

**`events/onExecute` (acao LOAD_JIC)**
- Deteccao de barcode do Pack (40/41 chars iniciando com R/N): decodifica via lib barcodeJIC e identifica JIC + Projeto automaticamente, sem lista de escolha.
- Regra de negocio: barcode `OK` -> valida a elegibilidade da task (mesmo criterio da fila) e carrega os materiais; `AMBIGUO` -> mensagem clara orientando procurar o Planejamento (nunca carrega task errada); `NAO_ENCONTRADO`/`INVALIDO` -> mensagem orientativa.
- Campo JIC aceita numero curto (fluxo original) ou barcode completo do Pack.
- Placeholder do campo atualizado: "Bipe o codigo da JIC ou o codigo de barras do Pack...".

**`methods/mCarregarMateriais`**
- Lista materiais com o mesmo criterio do Gated Process (is_applied IS NOT TRUE, bloqueante, committed >= planned).
- Retorna `status_code`, `provider_pack_status`, `tudo_separado` e `ja_teve_parcial` (RELEASE_PARTIAL ou PROVIDER_CONTINUE) para o JS decidir os botoes.

---

## _Bibliotecas_Internas (barcodeJIC)

### Lib barcodeJIC autossuficiente (montar, ler e buscar task por barcode)

**`barcodeJIC.php`**
- `fn_montar_barcode` corrigida: barcode NN imprime 2x o seq PROPRIO do NN (ultimo grupo do task_code), nao o seq da N- pai (grupo do meio) — antes gerava barcode identico entre irmaos.
- `fn_ler_barcode` agora tambem monta o `task_code`: R usa o JIC limpo (sem padding); N/NNN usam o JIC bruto (preserva zeros); NN fica vazio (ambiguidade do layout exige banco).
- Nova `fn_barcode_buscar_task`: retorno rico (`OK`/`AMBIGUO`/`NAO_ENCONTRADO`/`INVALIDO`) — nunca chuta. NN resolve por `parent_task_id`; NN sem vinculo (P6) lista candidatos e retorna `AMBIGUO` em vez de devolver task errada.
- Limitação de layout documentada no cabecalho: o barcode NN nao carrega o seq da N- pai; tasks NN importadas do P6 podem nao ter `parent_task_id`.

---

## reports/blank_audit_barcode (NOVA app - auditoria)

### Auditoria de roundtrip da lib barcodeJIC (mantida para auditorias futuras)

**`events/onExecute`**
- Amostra aleatoria de ate 200 tasks por formato (R/N/NN/NNN via `ORDER BY random()`), validando o roundtrip `task_id -> barcode -> decode -> task_id`.
- Exibe resumo por tipo (OK/Ambig/Falhas) e detalha os nao resolvidos (AMBIGUO laranja, falhas vermelho).
- Validacao em larga escala encontrou e corrigiu o bug de montagem do barcode NN e a remontagem do R com JIC de 5 chars.
- Resultado da auditoria em 03/09: R 200/200 OK, N 100% (nao amostrado na ultima rodada), NN 38 OK + 28 AMBIGUO (sem falha de roundtrip), NNN 4/4 OK.

---

## Almoxarifado/form_provider_divergence_note (NOVA app)

### Formulario de nota de divergencia da provedoria

**`config.json` / `sql/schema.sql`**
- Nova app (Form) sobre mro_tasks (task_id + provider_divergence_note), aberta pela grid via botao "Nota".

**`events/onScriptInit`**
- Exibe o contexto da JIC (task_code/task_name) no titulo do form.

**`events/onBeforeUpdate`**
- Auditoria: registra em `mro_task_history` se a nota foi INSERIDA (PROVIDER_DIVERGENCE_NOTE) ou ATUALIZADA (PROVIDER_DIVERGENCE_NOTE_UPD).
- Regra de negocio: NAO grava o texto completo da nota no historico (evita erro de aspas e poluicao) — o texto fica somente no campo da task.

---

## tasks/grid_public_mro_tasks

### Checkbox RUN liberado para DIVERGENCE_PROVIDER com caixa verde

**`events/onScriptInit`**
- MRO-133: status `DIVERGENCE_PROVIDER` passa a permitir o checkbox RUN quando a caixa de material esta VERDE (data-material='0') — programador resolve a divergencia rodando a Regra Mestra.
- Regra de negocio: com caixa VERMELHA (data-material='1') o checkbox continua desabilitado pelo bloqueio de material.

### Auditoria manual das travas de material

**`events_ajax/btn_mat_onClick`** (+ fer, + mao, + predecessor seguem mesmo padrao)
- Alterna manualmente o bloqueio de material (is_blocked_material) e registra em `mro_task_history`: BLOCK_MANUAL_MATERIAL / UNBLOCK_MANUAL_MATERIAL.
- Regra de negocio: a acao manual (caixa verde/vermelha) fica auditada com quem e quando.

---

## tasks/grid_public_mro_task_materials

### Permissao de edicao restrita a PROGRAMACAO e PLANEJAMENTO (MRO-133)

**`events/onScriptInit`**
- Regra de negocio: somente usuarios dos grupos PROGRAMACAO ou PLANEJAMENTO podem incluir/editar/excluir materiais (new/update/delete).
- Regra de negocio: demais grupos (provedoria, mecanico, compras, supervisor etc.) continuam vendo os materiais e os badges de situacao, sem botoes de acao.
- Preservada a regra anterior (MRO-121): para quem tem permissao, status RELEASED/IN_PROGRESS/COMPLETED etc. bloqueiam a edicao.

### Badges de situacao do material para a programacao

**`sql/schema.sql`**
- JOIN mro_materials; campo virtual `situacao` via CASE: JA_BIPADO, PRECISA_BIPAR, NAO_BLOQUEANTE, SEM_SALDO, APLICADO.
- SELECT inclui `separated_at`, `separated_by`, `material_descricao`.

**`events/onRecord`**
- Transforma `situacao` em badge colorido (campo `label_situacao`): JA_BIPADO verde (com data/hora pt-BR + quem separou), PRECISA_BIPAR amarelo, NAO_BLOQUEANTE cinza, SEM_SALDO vermelho, APLICADO azul.
- Regra de negocio: a programacao enxerga claramente o que falta bipar vs o que esta divergente/sem saldo antes de corrigir a JIC em DIVERGENCE_PROVIDER.

---

## tasks/form_public_mro_tasks

### Nota de divergencia e regras de edicao por status

**`events/onLoad`**
- `provider_divergence_note` exibida apenas quando preenchida (oculta se vazia).
- Regra de negocio: status DIVERGENCE_PROVIDER (NRC e rotinas) — update liberado SOMENTE para o perfil PROGRAMACAO (corrigir materiais); new/delete desabilitados.
- Regra de negocio: update nao liberado para PENDING_PROVIDER (fila da provedoria).

**`methods/mExibirCardStatus`**
- Card de status inclui os novos estados: RELEASE_PARTIAL -> "Supervisor (distribuir mecanicos) e Provedoria (continuar separacao)"; DIVERGENCE_PROVIDER -> "Programacao (corrigir materiais e liberar)".
- Correcao de fall-through no switch (break ausente em RELEASE_PARTIAL sobrescrevia o grupo).

---

## Migrations (banco de dados)

**`__Tarefas/MRO-133/migrations/`**
- `MRO-133_provider_pack_status.sql` — coluna `provider_pack_status varchar(30)` em mro_tasks + backfill (PENDING_PROVIDER -> PENDING; RELEASE_PARTIAL -> PARTIAL_OK/DIVERGENCE conforme caixa).
- `MRO-133_provider_divergence_note.sql` — coluna `provider_divergence_note text` em mro_tasks (nota da provedoria, nunca limpa).
- `MRO-133_status_release_partial.sql` — status RELEASE_PARTIAL em mro_sys_status (label "Liberacao Parcial", laranja).
- `MRO-133_status_divergence_provider.sql` — status DIVERGENCE_PROVIDER em mro_sys_status (label "Divergencia Provedoria", vermelho).
- `MRO-133_comment_provider_pack_status.sql` — documentacao do campo.
- `MRO-133_inserir_materiais_18940.sql` — INSERT de 4 materiais de teste na task 18.940 (JIC 370853).
- `MRO-133_inserir_materiais_18945.sql` — INSERT de 4 materiais de teste na task 18.945 (JIC 370858).
- `ROLLBACK_teste_bip_jic_379037.sql` — rollback do teste do bip da JIC 379037.

---

## Testes de validacao (projeto MODELO 737NG - GOL)

### Teste A - Task 19.525 (JIC 379037) - ciclo completo
- **Fluxo:** Regra Mestra -> PENDING_PROVIDER -> bip -> liberacao -> RELEASED
- **Assignments criados:** 3
- **Historico:** logs 188 a 226 (auditoria completa)
- **Resultado:** aprovado

### Teste B - Task 18.940 (JIC 370853) - Obj 01 + Obj 02 + completo
- **Fluxo:** PLANNED -> PENDING_PROVIDER -> PARTIAL_OK (1/4) -> RELEASE_PARTIAL (assignments) -> PARTIAL_DIVERGENCE (2/4) -> TO_DIVERGENCE_PROVIDER -> nota de divergencia -> UNBLOCK -> PROVIDER_CONTINUE -> PACK_FINALIZED (4/4) -> RELEASED
- **Historico:** logs 236 a 248
- **Resultado:** aprovado

### Teste C - Task 18.933 (JIC 370860) - Obj 02 + retorno + completo (03/09)
- **Fluxo:** PENDING_PROVIDER -> PARTIAL_OK (1/4) -> RELEASE_PARTIAL -> PARTIAL_DIVERGENCE (2/4) -> TO_DIVERGENCE_PROVIDER -> nota -> PROVIDER_CONTINUE -> bip dos 2 restantes -> PACK_FINALIZED (4/4) -> RELEASED
- **Historico:** logs 227 a 251
- **Aviso "Proxima acao" (MRO-133):** exibido no terminal apos finalizar o pacote completo — orienta a Liberacao Completa na grid
- **Resultado:** aprovado

### Teste D - Item 02: barcode do Pack identifica JIC + Projeto (03/09)
- **Fluxo:** bip do barcode do Pack no blank_mro_provedoria_bip -> identifica JIC e Projeto automaticamente
- **Cenario 1 (R, PENDING_PROVIDER):** barcode `R000...371239...I4I000` -> JIC 371239 | Projeto GOL01/27 carregado com 3 materiais
- **Cenario 2 (modo TEMP, qualquer status):** R (PLANNED), N (PENDING_PROG), NN com pai (DRAFT), NNN (DRAFT) carregados corretamente; NN sem pai ambiguo -> mensagem de AMBIGUO orientando procurar o Planejamento (sem carregar task errada)
- **Resultado:** aprovado (bip restaurado a versao normal apos o teste)

### Validacao no banco
| Metrica | Valor |
|---------|-------|
| Coluna `provider_pack_status` | criada em mro_tasks |
| Coluna `provider_divergence_note` | criada em mro_tasks |
| Status RELEASE_PARTIAL | registrado em mro_sys_status |
| Status DIVERGENCE_PROVIDER | registrado em mro_sys_status |
| Indice unico `uq_mro_task_materials_task_material` | criado (previne duplicatas task+material) |
| Duplicatas de material na task 18.933 | removidas (4 linhas duplicadas excluidas) |

## Seguranca / Permissoes (sec_apps)

**`form_provider_divergence_note`** registrada em `sec_apps` (form) e `sec_groups_apps`.
- Regra de negocio: somente provedoria (via grid_provedoria_release) registra a nota; PROGRAMACAO/PLANEJAMENTO leem.
- Estado atual (dev): apenas Administrador (grupo 1) com acesso `Y` — permissoes de grupos de producao ficam para definicao no deploy.

**`grid_provedoria_release`** e **`blank_mro_provedoria_bip`**: apps pre-existentes (MRO-126), sem alteracao de permissao nesta tarefa.

**`reports/blank_audit_barcode`** (nova): app de auditoria de desenvolvimento — **PENDENTE** decidir se entra no menu/sec_apps ou se fica restrita a dev.

### Pendencias
- **PENDENTE:** revisar se kanban/dashboards incluem DIVERGENCE_PROVIDER.
- **PENDENTE:** revisar os 3 pontos de liberacao sem gate de material (btn_validar_prog_rotina, aprovacao O&A, auto-aprovacao NRC) conforme `_DOCS/checklist_pontos_released_gate_material.md`.
- **PENDENTE:** migration de permissoes do form_provider_divergence_note (padrao MRO-126) para os grupos de provedoria/programacao no deploy — hoje so admin acessa.
- **PENDENTE:** task 29917 (JIC 371239) ficou em PENDING_PROVIDER apos teste do item 02 — decidir se mantem (dado real) ou devolve ao status original.
