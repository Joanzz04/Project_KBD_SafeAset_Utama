-- =============================================================================
-- SAFEASET — HAK AKSES MINIMUM UNTUK USER APLIKASI
-- Jalankan sebagai root / admin MySQL, SEKALI saja:
--   sudo mysql < safeaset_privileges.sql
--
-- Tujuan:
-- - User runtime aplikasi (safeaset_app) tidak boleh mengubah struktur DB,
--   tidak boleh menghapus user lain, dan tidak boleh mengubah/menghapus audit log.
-- - User migrasi/admin (safeaset_user) tetap dipakai untuk DDL dan seeder.
--
-- GANTI password di bawah sebelum menjalankan, lalu samakan di backend/.env:
--   DB_USERNAME=safeaset_app
--   DB_PASSWORD=<password yang sama>
-- =============================================================================

CREATE USER IF NOT EXISTS 'safeaset_app'@'localhost'
    IDENTIFIED BY 'CHANGE_ME_STRONG_PASSWORD';

-- Tabel operasional: aplikasi butuh baca/tulis penuh.
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.users               TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.roles               TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.user_roles          TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.email_verifications TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.seller_applications TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.bank_accounts       TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.uploaded_files      TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.user_identities     TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.properties          TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.offers              TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.transactions        TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.escrow_accounts     TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.escrow_ledger       TO 'safeaset_app'@'localhost';

-- Tabel framework: session/cache/job perlu UPDATE dan DELETE untuk cleanup.
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.sessions      TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.cache         TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.cache_locks   TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.jobs          TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.job_batches   TO 'safeaset_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON safeaset_db.failed_jobs   TO 'safeaset_app'@'localhost';

-- Audit log: hanya boleh ditambah dan dibaca. Tanpa UPDATE/DELETE/DROP.
GRANT SELECT, INSERT ON safeaset_db.transaction_logs TO 'safeaset_app'@'localhost';

-- Migrations hanya dibaca aplikasi; DDL dijalankan user admin.
GRANT SELECT ON safeaset_db.migrations TO 'safeaset_app'@'localhost';

FLUSH PRIVILEGES;

-- Verifikasi setelah dijalankan:
--   SHOW GRANTS FOR 'safeaset_app'@'localhost';
--   mysql -u safeaset_app -p safeaset_db -e "DELETE FROM transaction_logs WHERE id=1;"
--   -> harus gagal: DELETE command denied
