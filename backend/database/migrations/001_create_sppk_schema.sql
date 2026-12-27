-- CREATE TABLE IF NOT EXISTS roles (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
--     name VARCHAR(50) NOT NULL UNIQUE,
--     description VARCHAR(255) NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 2. TABLE USERS
-- -- Menyimpan akun pengguna sistem.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS users (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
--     role_id BIGINT UNSIGNED NOT NULL,

--     name VARCHAR(100) NOT NULL,
--     email VARCHAR(150) NOT NULL UNIQUE,
--     password VARCHAR(255) NOT NULL,

--     status ENUM('active', 'inactive')
--         NOT NULL DEFAULT 'active',

--     last_login DATETIME NULL,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT fk_users_roles
--         FOREIGN KEY (role_id)
--         REFERENCES roles(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 3. TABLE DIVISIONS
-- -- Menyimpan data divisi perusahaan.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS divisions (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     name VARCHAR(100) NOT NULL UNIQUE,
--     description TEXT NULL,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 4. TABLE EMPLOYEES
-- -- Menyimpan profil karyawan.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS employees (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     user_id BIGINT UNSIGNED NULL UNIQUE,
--     division_id BIGINT UNSIGNED NULL,

--     employee_code VARCHAR(30) NOT NULL UNIQUE,
--     name VARCHAR(100) NOT NULL,
--     position VARCHAR(100) NOT NULL,

--     email VARCHAR(150) NULL,
--     phone VARCHAR(25) NULL,
--     hire_date DATE NULL,

--     status ENUM('active', 'inactive')
--         NOT NULL DEFAULT 'active',

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT fk_employees_users
--         FOREIGN KEY (user_id)
--         REFERENCES users(id)
--         ON UPDATE CASCADE
--         ON DELETE SET NULL,

--     CONSTRAINT fk_employees_divisions
--         FOREIGN KEY (division_id)
--         REFERENCES divisions(id)
--         ON UPDATE CASCADE
--         ON DELETE SET NULL
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 5. TABLE PERIODS
-- -- Menyimpan periode penilaian kinerja.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS periods (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     name VARCHAR(100) NOT NULL,

--     start_date DATE NOT NULL,
--     end_date DATE NOT NULL,

--     status ENUM('planned', 'active', 'completed')
--         NOT NULL DEFAULT 'planned',

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT chk_period_dates
--         CHECK (end_date >= start_date)
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 6. TABLE KPIS
-- -- Menyimpan indikator kinerja utama.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS kpis (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     division_id BIGINT UNSIGNED NULL,

--     name VARCHAR(150) NOT NULL,
--     description TEXT NULL,
--     measurement_unit VARCHAR(50) NULL,

--     weight DECIMAL(5,2) NOT NULL DEFAULT 0,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT fk_kpis_divisions
--         FOREIGN KEY (division_id)
--         REFERENCES divisions(id)
--         ON UPDATE CASCADE
--         ON DELETE SET NULL
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 7. TABLE EMPLOYEE_TARGETS
-- -- Menghubungkan karyawan, KPI, dan periode.
-- -- Menyimpan target serta progres karyawan.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS employee_targets (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     employee_id BIGINT UNSIGNED NOT NULL,
--     kpi_id BIGINT UNSIGNED NOT NULL,
--     period_id BIGINT UNSIGNED NOT NULL,

--     target_value DECIMAL(12,2) NOT NULL,
--     actual_value DECIMAL(12,2) NULL,

--     description TEXT NULL,

--     status ENUM('pending', 'in_progress', 'completed')
--         NOT NULL DEFAULT 'pending',

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT uq_employee_kpi_period
--         UNIQUE (employee_id, kpi_id, period_id),

--     CONSTRAINT fk_targets_employees
--         FOREIGN KEY (employee_id)
--         REFERENCES employees(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_targets_kpis
--         FOREIGN KEY (kpi_id)
--         REFERENCES kpis(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_targets_periods
--         FOREIGN KEY (period_id)
--         REFERENCES periods(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 8. TABLE ASSESSMENTS
-- -- Menyimpan hasil penilaian kinerja karyawan.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS assessments (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     employee_id BIGINT UNSIGNED NOT NULL,
--     period_id BIGINT UNSIGNED NOT NULL,
--     assessor_user_id BIGINT UNSIGNED NOT NULL,

--     total_score DECIMAL(6,2) NULL,
--     notes TEXT NULL,

--     status ENUM('draft', 'submitted', 'finalized')
--         NOT NULL DEFAULT 'draft',

--     assessed_at DATETIME NULL,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT uq_assessment_employee_period
--         UNIQUE (employee_id, period_id),

--     CONSTRAINT fk_assessments_employees
--         FOREIGN KEY (employee_id)
--         REFERENCES employees(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_assessments_periods
--         FOREIGN KEY (period_id)
--         REFERENCES periods(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_assessments_assessor
--         FOREIGN KEY (assessor_user_id)
--         REFERENCES users(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 9. TABLE ASSESSMENT_DETAILS
-- -- Menyimpan rincian skor setiap target penilaian.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS assessment_details (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     assessment_id BIGINT UNSIGNED NOT NULL,
--     employee_target_id BIGINT UNSIGNED NOT NULL,

--     score DECIMAL(6,2) NOT NULL,
--     notes TEXT NULL,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT uq_assessment_target
--         UNIQUE (assessment_id, employee_target_id),

--     CONSTRAINT fk_details_assessments
--         FOREIGN KEY (assessment_id)
--         REFERENCES assessments(id)
--         ON UPDATE CASCADE
--         ON DELETE CASCADE,

--     CONSTRAINT fk_details_targets
--         FOREIGN KEY (employee_target_id)
--         REFERENCES employee_targets(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 10. TABLE FEEDBACK
-- -- Menyimpan feedback untuk karyawan.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS feedback (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     employee_id BIGINT UNSIGNED NOT NULL,
--     sender_user_id BIGINT UNSIGNED NOT NULL,
--     assessment_id BIGINT UNSIGNED NULL,

--     message TEXT NOT NULL,

--     feedback_type ENUM('positive', 'improvement', 'general')
--         NOT NULL DEFAULT 'general',

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--         ON UPDATE CURRENT_TIMESTAMP,

--     CONSTRAINT fk_feedback_employees
--         FOREIGN KEY (employee_id)
--         REFERENCES employees(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_feedback_sender
--         FOREIGN KEY (sender_user_id)
--         REFERENCES users(id)
--         ON UPDATE CASCADE
--         ON DELETE RESTRICT,

--     CONSTRAINT fk_feedback_assessments
--         FOREIGN KEY (assessment_id)
--         REFERENCES assessments(id)
--         ON UPDATE CASCADE
--         ON DELETE SET NULL
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- 11. TABLE ACTIVITY_LOGS
-- -- Menyimpan riwayat aktivitas pengguna.
-- -- =====================================================

-- CREATE TABLE IF NOT EXISTS activity_logs (
--     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

--     user_id BIGINT UNSIGNED NULL,

--     activity VARCHAR(255) NOT NULL,
--     details TEXT NULL,
--     ip_address VARCHAR(45) NULL,

--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

--     CONSTRAINT fk_activity_logs_users
--         FOREIGN KEY (user_id)
--         REFERENCES users(id)
--         ON UPDATE CASCADE
--         ON DELETE SET NULL
-- ) ENGINE=InnoDB;


-- -- =====================================================
-- -- INITIAL DATA: ROLES
-- -- Tidak membuat role duplikat.
-- -- =====================================================

-- INSERT INTO roles (name, description) VALUES
-- (
--     'Employee',
--     'Karyawan yang melihat target dan hasil penilaian'
-- ),
-- (
--     'HR',
--     'Mengelola karyawan, KPI, target, penilaian, dan feedback'
-- ),
-- (
--     'Super Admin',
--     'Mengelola akun, role, dan konfigurasi sistem'
-- )
-- ON DUPLICATE KEY UPDATE
--     description = VALUES(description);


-- -- =====================================================
-- -- END OF MIGRATION 001
-- -- =====================================================