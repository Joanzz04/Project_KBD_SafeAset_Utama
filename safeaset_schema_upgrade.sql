-- SafeAsset: upgrade skema untuk integrasi fitur KYC Seller + Agent.
-- Jalankan sebagai user DDL (root / safeaset_user), BUKAN safeaset_app.
--   sudo mysql safeaset_db < safeaset_schema_upgrade.sql
-- Aman dijalankan ulang: memakai IF NOT EXISTS dan guard NOT EXISTS.
--
-- Setelah script ini, `php artisan migrate` TIDAK perlu dijalankan lagi karena
-- kelima migrasi baru sudah dicatat sebagai "Ran" di tabel migrations.

-- 1. users: kolom wajib ganti password (akun Agent buatan admin).
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0
    AFTER status;

-- 2. seller_applications: alasan penolakan terpisah dari catatan pemohon.
ALTER TABLE seller_applications
    ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL
    AFTER status;

-- 3. bank_accounts: nama pemilik rekening + kolom TEXT untuk nilai terenkripsi.
ALTER TABLE bank_accounts
    ADD COLUMN IF NOT EXISTS account_holder_name TEXT NULL
    AFTER bank_name;

ALTER TABLE bank_accounts
    MODIFY bank_name TEXT NOT NULL,
    MODIFY masked_number TEXT NOT NULL;

-- 4. transaction_logs.transaction_id sudah nullable di DB ini; pastikan tetap.
ALTER TABLE transaction_logs
    MODIFY transaction_id BIGINT NULL;

-- 5. Catat migrasi baru sebagai sudah jalan (batch terakhir + 1).
SET @next_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);

INSERT INTO migrations (migration, batch)
SELECT '2026_11_29_000001_add_must_change_password_to_users', @next_batch
WHERE NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_11_29_000001_add_must_change_password_to_users'
);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_03_000001_create_seller_applications_table', @next_batch
WHERE NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_03_000001_create_seller_applications_table'
);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_03_000002_add_account_holder_name_to_bank_accounts_table', @next_batch
WHERE NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_03_000002_add_account_holder_name_to_bank_accounts_table'
);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_03_000003_encrypt_bank_name_and_masked_number_columns', @next_batch
WHERE NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_03_000003_encrypt_bank_name_and_masked_number_columns'
);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_03_114012_make_transaction_logs_transaction_id_nullable', @next_batch
WHERE NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_03_114012_make_transaction_logs_transaction_id_nullable'
);

-- 6. Beri hak DML ke user aplikasi untuk kolom/tabel baru (tabel sudah ada).
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.seller_applications TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.bank_accounts       TO 'safeaset_app'@'localhost';
FLUSH PRIVILEGES;
