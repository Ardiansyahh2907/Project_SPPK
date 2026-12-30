<?php

/**
 * Seeder data awal SPPK.
 * Jalankan setelah `php database/migrate.php`:
 *   php database/seed.php
 *
 * Semua akun yang dibuat memakai password default: password123
 * Seeder ini hanya untuk local/development dan ditolak saat APP_ENV=production.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;
use App\Env;

// Cegah akun demo (password123) dibuat di production.
if (Env::isProduction()) {
    fwrite(STDERR, 'Seeder demo tidak dapat dijalankan saat APP_ENV=production.' . PHP_EOL);
    exit(1);
}

try {
    $connection = Database::connect();
    $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $roles = [];
    foreach ($connection->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC) as $role) {
        $roles[$role['name']] = (int) $role['id'];
    }

    foreach (['Super Admin', 'HR', 'Employee'] as $requiredRole) {
        if (!isset($roles[$requiredRole])) {
            throw new RuntimeException(
                "Role {$requiredRole} tidak ditemukan. Jalankan migrasi terlebih dahulu."
            );
        }
    }

    $defaultPassword = password_hash('password123', PASSWORD_DEFAULT);

    // =====================================================
    // 1. USERS
    // =====================================================

    $userSql = "
        INSERT INTO users (role_id, name, email, password, status)
        SELECT :role_id, :name, :email, :password, 'active'
        FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = :email_check)
    ";

    $userStatement = $connection->prepare($userSql);

    $users = [
        ['email' => 'admin@sppk.id', 'name' => 'Super Admin SPPK', 'role' => 'Super Admin'],
        ['email' => 'hr@sppk.id', 'name' => 'HR SPPK', 'role' => 'HR'],
        ['email' => 'budi@sppk.id', 'name' => 'Budi Santoso', 'role' => 'Employee'],
        ['email' => 'siti@sppk.id', 'name' => 'Siti Aisyah', 'role' => 'Employee']
    ];

    foreach ($users as $user) {
        $userStatement->execute([
            'role_id' => $roles[$user['role']],
            'name' => $user['name'],
            'email' => $user['email'],
            'password' => $defaultPassword,
            'email_check' => $user['email']
        ]);
    }

    $findUser = $connection->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");

    $getUserId = static function (string $email) use ($findUser): int {
        $findUser->execute(['email' => $email]);
        return (int) $findUser->fetchColumn();
    };

    // =====================================================
    // 2. DIVISIONS
    // =====================================================

    $divisionStatement = $connection->prepare("
        INSERT INTO divisions (name, description)
        SELECT :name, :description
        FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM divisions WHERE name = :name_check)
    ");

    $divisions = [
        ['name' => 'IT', 'description' => 'Divisi teknologi informasi dan pengembangan produk.'],
        ['name' => 'Marketing', 'description' => 'Divisi pemasaran dan pertumbuhan pengguna.'],
        ['name' => 'Finance', 'description' => 'Divisi keuangan dan pelaporan.'],
        ['name' => 'HR', 'description' => 'Divisi sumber daya manusia.']
    ];

    foreach ($divisions as $division) {
        $divisionStatement->execute([
            'name' => $division['name'],
            'description' => $division['description'],
            'name_check' => $division['name']
        ]);
    }

    $findDivision = $connection->prepare("SELECT id FROM divisions WHERE name = :name LIMIT 1");

    $getDivisionId = static function (string $name) use ($findDivision): int {
        $findDivision->execute(['name' => $name]);
        return (int) $findDivision->fetchColumn();
    };

    // =====================================================
    // 3. EMPLOYEES
    // =====================================================

    $employeeStatement = $connection->prepare("
        INSERT INTO employees (
            user_id, division_id, employee_code, name, position,
            email, phone, hire_date, status
        )
        SELECT :user_id, :division_id, :employee_code, :name, :position,
               :email, :phone, :hire_date, 'active'
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM employees WHERE employee_code = :employee_code_check
        )
    ");

    $employees = [
        [
            'employee_code' => 'EMP001',
            'name' => 'Budi Santoso',
            'position' => 'Backend Developer',
            'email' => 'budi@sppk.id',
            'phone' => '081234567801',
            'hire_date' => '2024-01-15',
            'division' => 'IT',
            'user_email' => 'budi@sppk.id'
        ],
        [
            'employee_code' => 'EMP002',
            'name' => 'Siti Aisyah',
            'position' => 'Marketing Specialist',
            'email' => 'siti@sppk.id',
            'phone' => '081234567802',
            'hire_date' => '2024-03-01',
            'division' => 'Marketing',
            'user_email' => 'siti@sppk.id'
        ],
        [
            'employee_code' => 'EMP003',
            'name' => 'Ahmad Rizky',
            'position' => 'Frontend Developer',
            'email' => 'ahmad@sppk.id',
            'phone' => '081234567803',
            'hire_date' => '2024-06-10',
            'division' => 'IT',
            'user_email' => null
        ],
        [
            'employee_code' => 'EMP004',
            'name' => 'Dewi Anggraini',
            'position' => 'HR Specialist',
            'email' => 'dewi@sppk.id',
            'phone' => '081234567804',
            'hire_date' => '2023-11-20',
            'division' => 'HR',
            'user_email' => null
        ]
    ];

    foreach ($employees as $employee) {
        $employeeStatement->execute([
            'user_id' => $employee['user_email'] !== null
                ? $getUserId($employee['user_email'])
                : null,
            'division_id' => $getDivisionId($employee['division']),
            'employee_code' => $employee['employee_code'],
            'name' => $employee['name'],
            'position' => $employee['position'],
            'email' => $employee['email'],
            'phone' => $employee['phone'],
            'hire_date' => $employee['hire_date'],
            'employee_code_check' => $employee['employee_code']
        ]);
    }

    $findEmployee = $connection->prepare("SELECT id FROM employees WHERE employee_code = :code LIMIT 1");

    $getEmployeeId = static function (string $code) use ($findEmployee): int {
        $findEmployee->execute(['code' => $code]);
        return (int) $findEmployee->fetchColumn();
    };

    // =====================================================
    // 4. PERIODS
    // =====================================================

    $periodStatement = $connection->prepare("
        INSERT INTO periods (name, start_date, end_date, status)
        SELECT :name, :start_date, :end_date, :status
        FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM periods WHERE name = :name_check)
    ");

    $periods = [
        [
            'name' => 'Desember 2026',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'active'
        ],
        [
            'name' => 'Januari 2027',
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-31',
            'status' => 'planned'
        ]
    ];

    foreach ($periods as $period) {
        $periodStatement->execute([
            'name' => $period['name'],
            'start_date' => $period['start_date'],
            'end_date' => $period['end_date'],
            'status' => $period['status'],
            'name_check' => $period['name']
        ]);
    }

    $findPeriod = $connection->prepare("SELECT id, status FROM periods WHERE name = :name LIMIT 1");

    $getPeriod = static function (string $name) use ($findPeriod): array {
        $findPeriod->execute(['name' => $name]);
        return $findPeriod->fetch(PDO::FETCH_ASSOC);
    };

    $activePeriod = $getPeriod('Desember 2026');

    // =====================================================
    // 5. KPIs
    // =====================================================

    $kpiStatement = $connection->prepare("
        INSERT INTO kpis (division_id, name, description, measurement_unit, weight)
        SELECT :division_id, :name, :description, :measurement_unit, :weight
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM kpis WHERE name = :name_check AND division_id = :division_check
        )
    ");

    $kpis = [
        [
            'division' => 'IT',
            'name' => 'Penyelesaian Tugas',
            'description' => 'Jumlah tugas pengembangan yang diselesaikan tepat waktu.',
            'measurement_unit' => 'tugas',
            'weight' => 60
        ],
        [
            'division' => 'IT',
            'name' => 'Kualitas Kerja',
            'description' => 'Skor kualitas kode dan hasil review pekerjaan.',
            'measurement_unit' => 'poin',
            'weight' => 40
        ],
        [
            'division' => 'Marketing',
            'name' => 'Jumlah Kampanye',
            'description' => 'Jumlah kampanye pemasaran yang dijalankan.',
            'measurement_unit' => 'kampanye',
            'weight' => 50
        ],
        [
            'division' => 'Marketing',
            'name' => 'Leads Masuk',
            'description' => 'Jumlah leads baru yang dihasilkan dari kampanye.',
            'measurement_unit' => 'leads',
            'weight' => 50
        ]
    ];

    foreach ($kpis as $kpi) {
        $divisionId = $getDivisionId($kpi['division']);

        $kpiStatement->execute([
            'division_id' => $divisionId,
            'name' => $kpi['name'],
            'description' => $kpi['description'],
            'measurement_unit' => $kpi['measurement_unit'],
            'weight' => $kpi['weight'],
            'name_check' => $kpi['name'],
            'division_check' => $divisionId
        ]);
    }

    $findKpi = $connection->prepare("SELECT id FROM kpis WHERE name = :name LIMIT 1");

    $getKpiId = static function (string $name) use ($findKpi): int {
        $findKpi->execute(['name' => $name]);
        return (int) $findKpi->fetchColumn();
    };

    // =====================================================
    // 6. EMPLOYEE TARGETS (PERIODE AKTIF)
    // =====================================================

    $targetStatement = $connection->prepare("
        INSERT INTO employee_targets (
            employee_id, kpi_id, period_id, target_value, actual_value,
            description, status
        )
        SELECT :employee_id, :kpi_id, :period_id, :target_value, :actual_value,
               :description, :status
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM employee_targets
            WHERE employee_id = :employee_check
              AND kpi_id = :kpi_check
              AND period_id = :period_check
        )
    ");

    $targets = [
        [
            'employee' => 'EMP001',
            'kpi' => 'Penyelesaian Tugas',
            'target_value' => 10,
            'actual_value' => 7,
            'description' => 'Menyelesaikan 10 tiket pengembangan pada periode aktif.',
            'status' => 'in_progress'
        ],
        [
            'employee' => 'EMP001',
            'kpi' => 'Kualitas Kerja',
            'target_value' => 20,
            'actual_value' => 20,
            'description' => 'Mempertahankan skor review kualitas minimal 20 poin.',
            'status' => 'completed'
        ],
        [
            'employee' => 'EMP002',
            'kpi' => 'Jumlah Kampanye',
            'target_value' => 5,
            'actual_value' => 2,
            'description' => 'Menjalankan 5 kampanye pemasaran.',
            'status' => 'in_progress'
        ],
        [
            'employee' => 'EMP002',
            'kpi' => 'Leads Masuk',
            'target_value' => 40,
            'actual_value' => 0,
            'description' => 'Menghasilkan 40 leads baru.',
            'status' => 'pending'
        ],
        [
            'employee' => 'EMP003',
            'kpi' => 'Penyelesaian Tugas',
            'target_value' => 8,
            'actual_value' => 4,
            'description' => 'Menyelesaikan 8 tiket pengembangan antarmuka.',
            'status' => 'in_progress'
        ],
        [
            'employee' => 'EMP003',
            'kpi' => 'Kualitas Kerja',
            'target_value' => 15,
            'actual_value' => null,
            'description' => 'Mencapai 15 poin kualitas kerja.',
            'status' => 'pending'
        ]
    ];

    foreach ($targets as $target) {
        $employeeId = $getEmployeeId($target['employee']);
        $kpiId = $getKpiId($target['kpi']);

        $targetStatement->execute([
            'employee_id' => $employeeId,
            'kpi_id' => $kpiId,
            'period_id' => (int) $activePeriod['id'],
            'target_value' => $target['target_value'],
            'actual_value' => $target['actual_value'],
            'description' => $target['description'],
            'status' => $target['status'],
            'employee_check' => $employeeId,
            'kpi_check' => $kpiId,
            'period_check' => (int) $activePeriod['id']
        ]);
    }

    // =====================================================
    // 7. FEEDBACK CONTOH
    // =====================================================

    $feedbackCount = (int) $connection->query("SELECT COUNT(*) FROM feedback")->fetchColumn();

    if ($feedbackCount === 0) {
        $feedbackStatement = $connection->prepare("
            INSERT INTO feedback (employee_id, sender_user_id, message, feedback_type)
            VALUES (:employee_id, :sender_user_id, :message, :feedback_type)
        ");

        $feedbackStatement->execute([
            'employee_id' => $getEmployeeId('EMP001'),
            'sender_user_id' => $getUserId('hr@sppk.id'),
            'message' => 'Progres pekerjaan sudah baik. Pertahankan konsistensi dan mulai selesaikan target yang tersisa.',
            'feedback_type' => 'positive'
        ]);

        $feedbackStatement->execute([
            'employee_id' => $getEmployeeId('EMP002'),
            'sender_user_id' => $getUserId('hr@sppk.id'),
            'message' => 'Tingkatkan jumlah leads pada minggu berikutnya agar target periode tercapai.',
            'feedback_type' => 'improvement'
        ]);
    }

    echo "[OK] Seeder selesai dijalankan." . PHP_EOL;
    echo "Akun demo (password: password123):" . PHP_EOL;
    echo "  - admin@sppk.id (Super Admin)" . PHP_EOL;
    echo "  - hr@sppk.id (HR)" . PHP_EOL;
    echo "  - budi@sppk.id (Employee, terhubung ke EMP001)" . PHP_EOL;
    echo "  - siti@sppk.id (Employee, terhubung ke EMP002)" . PHP_EOL;

} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . PHP_EOL;
    exit(1);
}
