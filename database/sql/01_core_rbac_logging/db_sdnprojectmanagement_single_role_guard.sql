-- ============================================================================
-- SQL Server (sqlsrv) Guard — Penjagaan 1 User = 1 Role (1 Role = Banyak Permission)
-- Database: db_sdnprojectmanagement
-- Catatan:
--   - JANGAN jalankan langsung di production sebelum mengecek Step 1!
--   - Step 1 hanya membaca (SELECT) apakah ada user yang memiliki > 1 role.
--   - Step 2 memasang UNIQUE INDEX pada (model_id, model_type) di dbo.model_has_roles
--     sehingga database secara fisik menolak jika 1 user diberi lebih dari 1 role.
--   - dbo.role_has_permissions tetap Many-to-Many (1 role bisa punya banyak permission).
-- ============================================================================

USE [db_sdnprojectmanagement];
GO

-- STEP 1: Cek terlebih dahulu apakah ada user yang saat ini memiliki > 1 role
SELECT
    model_type,
    model_id,
    COUNT(*) AS jumlah_role
FROM dbo.model_has_roles
GROUP BY model_type, model_id
HAVING COUNT(*) > 1;
GO

-- STEP 2: Pasang Unique Index Penjagaan 1 User = 1 Role pada dbo.model_has_roles
-- (Akan berhasil jika hasil STEP 1 kosong / 0 baris)
IF NOT EXISTS (
    SELECT 1
    FROM sys.indexes
    WHERE name = N'UQ_model_has_roles_single_role_per_model'
      AND object_id = OBJECT_ID(N'dbo.model_has_roles')
)
BEGIN
    CREATE UNIQUE NONCLUSTERED INDEX UQ_model_has_roles_single_role_per_model
        ON dbo.model_has_roles (model_id ASC, model_type ASC);
END
GO
