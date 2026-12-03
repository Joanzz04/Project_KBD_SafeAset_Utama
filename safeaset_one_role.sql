-- =============================================================================
-- SAFEASET — KUNCI SATU USER SATU ROLE
-- Jalankan SEKALI sebagai root / admin MySQL:
--   sudo mysql safeaset_db < safeaset_one_role.sql
--
-- Script ini:
-- 1. Membersihkan baris role ganda (menyisakan role ACTIVE dengan prioritas
--    ADMIN > AGENT > SELLER > BUYER).
-- 2. Mengganti unique(user_id, role_id) menjadi unique(user_id).
--
-- Aman dijalankan setelah data duplikat dibersihkan aplikasi.
-- =============================================================================

-- 1. Hapus role ganda; sisakan satu baris per user.
DELETE ur FROM user_roles ur
JOIN (
    SELECT id FROM (
        SELECT ur.id,
               ROW_NUMBER() OVER (
                   PARTITION BY ur.user_id
                   ORDER BY (ur.status = 'ACTIVE') DESC,
                            COALESCE(NULLIF(FIELD(r.role_name, 'ADMIN', 'AGENT', 'SELLER', 'BUYER'), 0), 99),
                            ur.id
               ) AS rn
        FROM user_roles ur
        JOIN roles r ON r.id = ur.role_id
    ) ranked
    WHERE ranked.rn > 1
) dup ON dup.id = ur.id;

-- 2. Tambah unique user_id lebih dulu, baru lepas index lama.
ALTER TABLE user_roles
    ADD UNIQUE KEY uq_user_roles_user (user_id);

ALTER TABLE user_roles
    DROP INDEX user_id;

-- Verifikasi:
--   SHOW INDEX FROM user_roles;
--   INSERT INTO user_roles (user_id, role_id, status) VALUES (2, 1, 'ACTIVE');
--   -> harus gagal: Duplicate entry ... for key 'uq_user_roles_user'
