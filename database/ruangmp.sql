-- Database ruangmp: schema + seed data + migration procedure
-- Import this file into the already-created database ruangmp using phpMyAdmin.
-- Re-import is safe for tables and seed rows (CREATE IF NOT EXISTS / INSERT IGNORE).



-- ============================================================
-- SCHEMA: schema/01_users.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(60) NOT NULL,
    display_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'pending',
    verified_by BIGINT UNSIGNED NULL,
    verified_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    last_login_at DATETIME NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    password_changed_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role_status (role, status),
    CONSTRAINT fk_users_verified_by FOREIGN KEY (verified_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_users_role CHECK (role IN ('admin', 'student')),
    CONSTRAINT chk_users_status CHECK (status IN ('pending', 'active', 'rejected', 'inactive')),
    CONSTRAINT chk_users_must_change CHECK (must_change_password IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/02_study_programs.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS study_programs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_study_programs_code (code),
    UNIQUE KEY uq_study_programs_name (name),
    CONSTRAINT chk_study_programs_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/03_members.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    study_program_id BIGINT UNSIGNED NOT NULL,
    nim VARCHAR(30) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    address VARCHAR(500) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_members_user_id (user_id),
    UNIQUE KEY uq_members_nim (nim),
    KEY idx_members_program_name (study_program_id, full_name),
    CONSTRAINT fk_members_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_members_program FOREIGN KEY (study_program_id)
        REFERENCES study_programs (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/04_categories.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    CONSTRAINT chk_categories_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/05_books.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS books (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    book_code VARCHAR(30) NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(180) NOT NULL,
    publisher VARCHAR(180) NULL,
    isbn VARCHAR(20) NULL,
    publication_year SMALLINT UNSIGNED NOT NULL,
    description TEXT NULL,
    cover_path VARCHAR(255) NULL,
    total_stock INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_books_code (book_code),
    KEY idx_books_category_active (category_id, is_active),
    KEY idx_books_title (title),
    KEY idx_books_author (author),
    CONSTRAINT fk_books_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_books_year CHECK (publication_year >= 1000),
    CONSTRAINT chk_books_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/06_loans.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS loans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    loan_code VARCHAR(40) NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    book_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(12) NOT NULL,
    requested_at DATETIME NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    pickup_deadline DATETIME NULL,
    borrowed_at DATETIME NULL,
    due_at DATETIME NULL,
    closed_at DATETIME NULL,
    daily_fine_rate BIGINT UNSIGNED NULL,
    loan_duration_days SMALLINT UNSIGNED NULL,
    rejection_reason VARCHAR(500) NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_loans_code (loan_code),
    KEY idx_loans_member_status (member_id, status),
    KEY idx_loans_member_book_status (member_id, book_id, status),
    KEY idx_loans_book_status_deadline (book_id, status, pickup_deadline),
    KEY idx_loans_status_due (status, due_at),
    KEY idx_loans_requested_at (requested_at),
    KEY idx_loans_borrowed_at (borrowed_at),
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id)
        REFERENCES members (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_loans_book FOREIGN KEY (book_id)
        REFERENCES books (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_loans_approved_by FOREIGN KEY (approved_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_loans_status CHECK (
        status IN ('pending', 'approved', 'rejected', 'borrowed', 'returned', 'cancelled', 'expired')
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/07_loan_extensions.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS loan_extensions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    loan_id BIGINT UNSIGNED NOT NULL,
    previous_due_at DATETIME NOT NULL,
    new_due_at DATETIME NULL,
    reason VARCHAR(500) NOT NULL,
    status VARCHAR(10) NOT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_loan_ext_loan_status (loan_id, status),
    KEY idx_loan_ext_status_created (status, created_at),
    CONSTRAINT fk_loan_ext_loan FOREIGN KEY (loan_id)
        REFERENCES loans (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_loan_ext_reviewed_by FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_loan_ext_status CHECK (status IN ('pending', 'approved', 'rejected'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/08_book_returns.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS book_returns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    loan_id BIGINT UNSIGNED NOT NULL,
    received_by BIGINT UNSIGNED NOT NULL,
    book_condition VARCHAR(10) NOT NULL,
    is_circulatable TINYINT(1) NOT NULL,
    late_days INT UNSIGNED NOT NULL,
    condition_notes VARCHAR(1000) NULL,
    returned_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_book_returns_loan (loan_id),
    KEY idx_book_returns_returned_at (returned_at),
    CONSTRAINT fk_book_returns_loan FOREIGN KEY (loan_id)
        REFERENCES loans (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_book_returns_received_by FOREIGN KEY (received_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_book_returns_condition CHECK (book_condition IN ('good', 'damaged', 'lost')),
    CONSTRAINT chk_book_returns_circulatable CHECK (is_circulatable IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/09_fines.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS fines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    loan_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(10) NOT NULL,
    amount BIGINT UNSIGNED NOT NULL,
    status VARCHAR(8) NOT NULL DEFAULT 'unpaid',
    notes VARCHAR(1000) NULL,
    paid_at DATETIME NULL,
    received_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fines_loan_type (loan_id, type),
    KEY idx_fines_status_created (status, created_at),
    KEY idx_fines_paid_at (paid_at),
    CONSTRAINT fk_fines_loan FOREIGN KEY (loan_id)
        REFERENCES loans (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_fines_received_by FOREIGN KEY (received_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_fines_type CHECK (type IN ('late', 'damage', 'loss')),
    CONSTRAINT chk_fines_amount CHECK (amount > 0),
    CONSTRAINT chk_fines_status CHECK (status IN ('unpaid', 'paid'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/10_notifications.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    event_key VARCHAR(150) NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message VARCHAR(500) NOT NULL,
    action_path VARCHAR(255) NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notifications_user_event (user_id, event_key),
    KEY idx_notifications_user_read_created (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/11_library_settings.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS library_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(60) NOT NULL,
    setting_value VARCHAR(100) NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_library_settings_key (setting_key),
    CONSTRAINT fk_library_settings_updated_by FOREIGN KEY (updated_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SCHEMA: schema/12_audit_logs.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id BIGINT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(60) NULL,
    entity_id BIGINT UNSIGNED NULL,
    old_values LONGTEXT NULL,
    new_values LONGTEXT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_audit_created (created_at),
    KEY idx_audit_actor_created (actor_id, created_at),
    KEY idx_audit_action_created (action, created_at),
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (actor_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED: seeds/01_library_settings.sql
-- ============================================================
INSERT IGNORE INTO library_settings (setting_key, setting_value, updated_by, updated_at) VALUES
('max_active_loans', '3', NULL, UTC_TIMESTAMP()),
('loan_duration_days', '3', NULL, UTC_TIMESTAMP()),
('pickup_deadline_hours', '24', NULL, UTC_TIMESTAMP()),
('daily_fine_amount', '2000', NULL, UTC_TIMESTAMP()),
('max_loan_extensions', '1', NULL, UTC_TIMESTAMP()),
('extension_duration_days', '3', NULL, UTC_TIMESTAMP()),
('block_unpaid_fines', '1', NULL, UTC_TIMESTAMP());


-- ============================================================
-- SEED: seeds/02_default_master.sql
-- ============================================================
INSERT IGNORE INTO study_programs (code, name, is_active, created_at, updated_at) VALUES
('TI', 'Teknik Informatika', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('SI', 'Sistem Informasi', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('MN', 'Manajemen', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('HK', 'Ilmu Hukum', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('AK', 'Akuntansi', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT IGNORE INTO categories (name, description, is_active, created_at, updated_at) VALUES
('Teknologi & Pemrograman', 'Buku ilmu komputer, rekayasa perangkat lunak, dan jaringan.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('Fiksi & Sastra', 'Karya sastra Indonesia, novel, dan kumpulan cerpen.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('Ekonomi & Bisnis', 'Literatur manajemen, akuntansi, kewirausahaan, dan ekonomi.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('Hukum & Sosial', 'Referensi hukum positif, kebijakan publik, dan sosiologi.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('Sains & Matematika', 'Buku teks fisika, statistika, kalkulus, dan ilmu terapan.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
('Referensi & Jurnal', 'Kamus akademik, metodologi penelitian, dan panduan penulisan ilmiah.', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP());


-- ============================================================
-- MIGRATION: stored procedure
-- ============================================================
DELIMITER //
DROP PROCEDURE IF EXISTS purge_old_audit_logs//
CREATE PROCEDURE purge_old_audit_logs()
    SQL SECURITY DEFINER
    DELETE FROM audit_logs
    WHERE created_at < UTC_TIMESTAMP() - INTERVAL 90 DAY
    ORDER BY id ASC
    LIMIT 1000//
DELIMITER ;
