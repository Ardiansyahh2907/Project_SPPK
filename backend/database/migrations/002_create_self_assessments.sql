-- =====================================================
-- TABLE SELF_ASSESSMENTS
-- Menyimpan penilaian mandiri karyawan terhadap target KPI.
-- =====================================================

CREATE TABLE IF NOT EXISTS self_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    employee_id BIGINT UNSIGNED NOT NULL,
    employee_target_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,

    rating TINYINT UNSIGNED NOT NULL,
    notes TEXT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_self_assessment_rating
        CHECK (rating BETWEEN 1 AND 5),

    CONSTRAINT fk_self_assessments_employees
        FOREIGN KEY (employee_id)
        REFERENCES employees(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_self_assessments_targets
        FOREIGN KEY (employee_target_id)
        REFERENCES employee_targets(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_self_assessments_periods
        FOREIGN KEY (period_id)
        REFERENCES periods(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- END OF MIGRATION 002
-- =====================================================
