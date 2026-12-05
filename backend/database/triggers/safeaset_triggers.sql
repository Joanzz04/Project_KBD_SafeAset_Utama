-- =====================================================================
-- SAFEASET DATABASE TRIGGERS & CONSTRAINTS (PRD v1.1 - Item #8)
-- Disesuaikan dengan struktur database: safeaset_db
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. TRIGGER: EKSKLUSIVITAS ROLE AGENT (FR-B09 & BR-08)
-- ---------------------------------------------------------------------
DELIMITER //

CREATE TRIGGER trg_prevent_agent_buyer_seller_insert
BEFORE INSERT ON user_roles
FOR EACH ROW
BEGIN
    DECLARE v_new_role VARCHAR(50);
    DECLARE v_has_agent INT;
    DECLARE v_has_buyer_seller INT;

    -- Dapatkan nama role yang mau dimasukkan
    SELECT role_name INTO v_new_role FROM roles WHERE id = NEW.role_id;

    -- Cek apakah user sudah punya role AGENT
    SELECT COUNT(*) INTO v_has_agent 
    FROM user_roles ur JOIN roles r ON ur.role_id = r.id 
    WHERE ur.user_id = NEW.user_id AND r.role_name = 'AGENT';

    -- Cek apakah user sudah punya role BUYER atau SELLER
    SELECT COUNT(*) INTO v_has_buyer_seller 
    FROM user_roles ur JOIN roles r ON ur.role_id = r.id 
    WHERE ur.user_id = NEW.user_id AND r.role_name IN ('BUYER', 'SELLER');

    IF v_new_role = 'AGENT' AND v_has_buyer_seller > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: User ini sudah memiliki role BUYER/SELLER, tidak bisa menjadi AGENT.';
    END IF;

    IF v_new_role IN ('BUYER', 'SELLER') AND v_has_agent > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: User ini adalah AGENT eksklusif, tidak bisa memiliki role BUYER/SELLER.';
    END IF;
END;
//

DELIMITER ;

-- ---------------------------------------------------------------------
-- 2. TRIGGER: SATU TRANSAKSI AKTIF PER PROPERTI (BR-02 & FR-E02)
-- ---------------------------------------------------------------------
DELIMITER //

CREATE TRIGGER trg_one_active_transaction_per_property
BEFORE INSERT ON transactions
FOR EACH ROW
BEGIN
    DECLARE v_active_count INT;

    SELECT COUNT(*) INTO v_active_count
    FROM transactions
    WHERE property_id = NEW.property_id 
      AND status IN ('AWAITING_ESCROW', 'ESCROW_FUNDED', 'IN_VERIFICATION', 'DISPUTED');

    IF v_active_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Properti ini sudah memiliki transaksi aktif. Selesaikan atau batalkan transaksi sebelumnya.';
    END IF;
END;
//

DELIMITER ;

-- ---------------------------------------------------------------------
-- 3. TRIGGER: LEDGER APPEND-ONLY (BR-06 & NFR-S07)
-- ---------------------------------------------------------------------
DELIMITER //

CREATE TRIGGER trg_prevent_ledger_update
BEFORE UPDATE ON escrow_ledger
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keamanan: Tabel escrow_ledger bersifat append-only. Data tidak boleh diubah.';
END;
//

CREATE TRIGGER trg_prevent_ledger_delete
BEFORE DELETE ON escrow_ledger
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keamanan: Tabel escrow_ledger bersifat append-only. Data tidak boleh dihapus.';
END;
//

DELIMITER ;

-- ---------------------------------------------------------------------
-- 4. TRIGGER: LOG AUDIT APPEND-ONLY (FR-F02 & NFR-S07)
-- ---------------------------------------------------------------------
DELIMITER //

CREATE TRIGGER trg_prevent_log_update
BEFORE UPDATE ON transaction_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keamanan: Tabel transaction_logs bersifat append-only. Data tidak boleh diubah.';
END;
//

CREATE TRIGGER trg_prevent_log_delete
BEFORE DELETE ON transaction_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keamanan: Tabel transaction_logs bersifat append-only. Data tidak boleh dihapus.';
END;
//

DELIMITER ;