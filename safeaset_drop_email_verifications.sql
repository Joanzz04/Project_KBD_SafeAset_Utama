-- SafeAsset: hapus tabel email_verifications (tidak dipakai lagi).
-- Registrasi kini memakai persetujuan admin, bukan tautan verifikasi email.
-- Jalankan sebagai user DDL (root), BUKAN safeaset_app:
--   sudo mysql safeaset_db < safeaset_drop_email_verifications.sql

DROP TABLE IF EXISTS email_verifications;
