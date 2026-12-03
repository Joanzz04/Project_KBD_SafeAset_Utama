-- =============================================================================
-- SAFEASET — TABEL PENGAJUAN SELLER
-- Jalankan sebagai root / admin MySQL, SEKALI saja:
--   sudo mysql safeaset_db < safeaset_seller_applications.sql
--
-- Script ini:
-- 1. Membuat tabel seller_applications.
-- 2. Memberi hak SELECT/INSERT/UPDATE/DELETE kepada user aplikasi safeaset_app.
--
-- Catatan: UNIQUE pada pending_user_id memaksa maksimal satu pengajuan PENDING
-- per user. Pengajuan lama yang sudah APPROVED/REJECTED tidak menghalangi.
-- =============================================================================

CREATE TABLE IF NOT EXISTS seller_applications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    status ENUM('PENDING', 'APPROVED', 'REJECTED') DEFAULT 'PENDING',
    note TEXT NULL COMMENT 'Alasan/catatan dari pemohon',
    review_note TEXT NULL COMMENT 'Alasan keputusan admin',
    reviewed_by BIGINT NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    pending_user_id BIGINT GENERATED ALWAYS AS (
        CASE WHEN status = 'PENDING' THEN user_id ELSE NULL END
    ) STORED,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_seller_app_pending (pending_user_id),
    KEY idx_seller_app_user (user_id),
    KEY idx_seller_app_status_created (status, created_at)
) ENGINE=InnoDB;

GRANT SELECT, INSERT, UPDATE, DELETE
    ON safeaset_db.seller_applications
    TO 'safeaset_app'@'localhost';

FLUSH PRIVILEGES;
