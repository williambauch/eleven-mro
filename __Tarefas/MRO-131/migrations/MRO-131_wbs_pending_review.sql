-- =====================================================
-- MRO-131 - WBS coringa "PENDENTE DE REVISAO"
--
-- Regra de negocio (MRO-131): quando o WBS Code do P6
-- nao encontrar correspondencia no cadastro global
-- (mro_wbs), a task recebe o WBS coringa NIVEL
-- "PENDENTE DE REVISAO" (pending review) - nunca fica
-- sem WBS.
--
-- Codigo escolhido: PR (Pending Review). NAO colide com
-- os prefixos usados pelo P6 (WS., TA., NR.) e e curto.
-- =====================================================

-- 1) Insere o WBS coringa (se ainda nao existir)
INSERT INTO mro_wbs (wbs_code, wbs_name, phase_type, wbs_level, parent_wbs_id, sort_order)
SELECT 'PR', 'PENDENTE DE REVISAO', NULL, 'NIVEL', NULL, 999
WHERE NOT EXISTS (
    SELECT 1 FROM mro_wbs WHERE wbs_code = 'PR'
);

-- 2) Conferencia (opcional)
SELECT wbs_id, wbs_code, wbs_name, wbs_level, sort_order
FROM mro_wbs
WHERE wbs_code = 'PR';
