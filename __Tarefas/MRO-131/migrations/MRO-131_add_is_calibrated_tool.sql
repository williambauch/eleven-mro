-- =====================================================
-- MRO-131 - Adiciona is_calibrated_tool em mro_tasks
--
-- Regra de negocio (MRO-131): flag que indica se a task
-- requer ferramenta calibrada. Origem: coluna
-- "CALIBRATED TOOLS REQUIRED" (Y/N) do Excel do
-- Primavera (coluna 58 da aba TASK).
-- =====================================================

-- 1) Adiciona a coluna (se ainda nao existir)
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'mro_tasks' AND column_name = 'is_calibrated_tool'
    ) THEN
        ALTER TABLE mro_tasks
            ADD COLUMN is_calibrated_tool boolean NOT NULL DEFAULT false;
    END IF;
END $$;

-- 2) Comentario da coluna
COMMENT ON COLUMN mro_tasks.is_calibrated_tool IS
    'Indica se a tarefa requer ferramenta calibrada (CALIBRATED TOOLS REQUIRED do Primavera P6).';

-- 3) Conferencia (opcional)
SELECT column_name, data_type, column_default
FROM information_schema.columns
WHERE table_name = 'mro_tasks' AND column_name = 'is_calibrated_tool';
