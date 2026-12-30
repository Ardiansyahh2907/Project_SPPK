
<?php

use App\Controllers\UserController;
use App\Controllers\KpiController;
use App\Controllers\EmployeeController;
use App\Controllers\AssessmentController;
use App\Controllers\FeedbackController;
use App\Controllers\DivisionController;
use App\Controllers\PeriodController;
use App\Controllers\EmployeeTargetController;
use App\Controllers\ActivityLogController;
use App\Controllers\SelfAssessmentController;

use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\LoginRateLimiter;

return function (
    string $method,
    string $uri,
    UserController $userController,
    KpiController $kpiController,
    EmployeeController $employeeController,
    AssessmentController $assessmentController,
    FeedbackController $feedbackController,
    DivisionController $divisionController,
    PeriodController $periodController,
    EmployeeTargetController $targetController,
    ActivityLogController $activityLogController,
    SelfAssessmentController $selfAssessmentController,
    array $input
): array {

    // =====================================================
    // MIDDLEWARE INITIALIZATION
    // =====================================================

    $authMiddleware = new AuthMiddleware();
    $roleMiddleware = new RoleMiddleware();

    $user = $_SESSION['user'] ?? null;
    $role = $user['role'] ?? null;
    $userId = isset($user['id']) ? (int) $user['id'] : 0;

    // =====================================================
    // RESPONSE HELPER
    // =====================================================

    $response = static function (
        int $status,
        string $message,
        $data = null
    ): array {
        return [
            'status' => $status,
            'message' => $message,
            'data' => $data
        ];
    };

    // =====================================================
    // CORS PREFLIGHT
    // =====================================================

    if ($method === 'OPTIONS') {
        return $response(200, 'Preflight request berhasil.');
    }

    // =====================================================
    // LOGIN
    // =====================================================

    if ($method === 'POST' && $uri === '/api/login') {
        // Rate limit percobaan login yang gagal:
        // maks. 5 kali per IP+email dan 20 kali per IP dalam 15 menit.
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $loginEmail = is_string($input['email'] ?? null)
            ? strtolower(trim($input['email']))
            : '';

        $pairLimiter = new LoginRateLimiter(5, 900);
        $ipLimiter = new LoginRateLimiter(20, 900);
        $pairKey = 'pair|' . $clientIp . '|' . $loginEmail;
        $ipKey = 'ip|' . $clientIp;

        $retryAfter = $pairLimiter->tooManyAttempts($pairKey)
            ?? $ipLimiter->tooManyAttempts($ipKey);

        if ($retryAfter !== null) {
            header('Retry-After: ' . $retryAfter);

            return $response(
                429,
                'Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam ' .
                $retryAfter . ' detik.'
            );
        }

        $result = $userController->login($input);

        if ($result['status'] === 401) {
            $pairLimiter->hit($pairKey);
            $ipLimiter->hit($ipKey);
        }

        if ($result['status'] === 200) {
            $pairLimiter->clear($pairKey);
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $result['data']['id'],
                'name' => $result['data']['name'],
                'email' => $result['data']['email'],
                'role_id' => $result['data']['role_id'],
                'role' => $result['data']['role_name']
            ];
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $result['data']['csrf_token'] = $_SESSION['csrf_token'];

            try {
                $activityLogController->record(
                    (int) $result['data']['id'],
                    'LOGIN',
                    'Pengguna berhasil login ke sistem.',
                    $_SERVER['REMOTE_ADDR'] ?? null
                );
            } catch (\Throwable $e) {
                error_log('[ACTIVITY LOG] ' . $e->getMessage());
            }
        }

        return $result;
    }

    // =====================================================
    // AUTHENTICATION MIDDLEWARE
    // =====================================================

    $authResult = $authMiddleware->handle();

    if ($authResult['status'] !== 200) {
        return $response(
            $authResult['status'],
            $authResult['message']
        );
    }

    $user = $authResult['data'];
    $role = $user['role'];
    $userId = (int) $user['id'];

    // =====================================================
    // CSRF MIDDLEWARE (POST, PUT, PATCH, DELETE)
    // =====================================================

    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($sentToken) ||
            $sentToken === '' ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $sentToken)
        ) {
            return $response(
                403,
                'Token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.'
            );
        }
    }

    // =====================================================
    // ROLE MIDDLEWARE
    // =====================================================

    $employeeAccess = $roleMiddleware->handle([
        'Employee'
    ]);

    $managementAccess = $roleMiddleware->handle([
        'HR',
        'Super Admin'
    ]);

    $adminAccess = $roleMiddleware->handle([
        'Super Admin'
    ]);

    $isEmployee = $employeeAccess['status'] === 200;
    $isManagement = $managementAccess['status'] === 200;
    $isAdmin = $adminAccess['status'] === 200;

    // =====================================================
    // ACTIVITY LOG HELPER
    // =====================================================

    $recordActivity = static function (
        string $activity,
        ?string $details = null
    ) use ($activityLogController, $userId): void {
        try {
            $activityLogController->record(
                $userId > 0 ? $userId : null,
                $activity,
                $details,
                $_SERVER['REMOTE_ADDR'] ?? null
            );
        } catch (\Throwable $e) {
            error_log('[ACTIVITY LOG] ' . $e->getMessage());
        }
    };

    // =====================================================
    // EXECUTE ACTION + RECORD ACTIVITY
    // =====================================================

    $runWithActivity = static function (
        callable $action,
        string $activity,
        ?string $details = null
    ) use ($recordActivity): array {

        $result = $action();

        if (
            isset($result['status']) &&
            $result['status'] >= 200 &&
            $result['status'] < 300
        ) {
            $recordActivity($activity, $details);
        }

        return $result;
    };

    // =====================================================
    // SESSION
    // =====================================================

    if ($method === 'GET' && $uri === '/api/me') {
        return $response(
            200,
            'Session pengguna aktif.',
            $user
        );
    }

    // =====================================================
    // LOGOUT
    // =====================================================

    if ($method === 'POST' && $uri === '/api/logout') {
        $recordActivity(
            'LOGOUT',
            'Pengguna berhasil logout dari sistem.'
        );

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        return $response(200, 'Logout berhasil.');
    }

    // =====================================================
    // PROFILE
    // =====================================================

    if ($method === 'GET' && $uri === '/api/profil') {
        return $userController->profile($userId);
    }

    // =====================================================
    // PROFILE: UPDATE
    // =====================================================

    if ($method === 'PUT' && $uri === '/api/profil') {
        $result = $userController->updateProfile($userId, $input);

        if ($result['status'] === 200) {
            $_SESSION['user']['name'] = $input['name'];
            $_SESSION['user']['email'] = strtolower(trim($input['email'] ?? ''));
        }

        return $runWithActivity(
            fn() => $result,
            'UPDATE_PROFILE',
            'Memperbarui profil pengguna.'
        );
    }

    // =====================================================
    // PASSWORD: CHANGE
    // =====================================================

    if ($method === 'PUT' && $uri === '/api/password') {
        return $runWithActivity(
            fn() => $userController->changePassword($userId, $input),
            'CHANGE_PASSWORD',
            'Mengubah password pengguna.'
        );
    }

    // =====================================================
    // EMPLOYEE: PERSONAL KPI
    // =====================================================

    if ($method === 'GET' && $uri === '/api/kpi') {
        if (!$isEmployee) {
            return $response(
                403,
                'Endpoint KPI pribadi hanya untuk Employee.'
            );
        }

        return $kpiController->index($userId);
    }

    // =====================================================
    // EMPLOYEE: UPDATE KPI PROGRESS
    // =====================================================

    if (
        $method === 'POST' &&
        preg_match('#^/api/kpi/(\d+)/progres$#', $uri, $matches)
    ) {
        if (!$isEmployee) {
            return $response(
                403,
                'Hanya Employee yang dapat memperbarui progres KPI.'
            );
        }

        return $runWithActivity(
            fn() => $kpiController->updateProgress(
                (int) $matches[1],
                $userId,
                $input
            ),
            'UPDATE_KPI_PROGRESS',
            'Memperbarui progres KPI target ID: ' . $matches[1]
        );
    }

    // =====================================================
    // EMPLOYEE MANAGEMENT: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/karyawan') {
        if (!$isManagement) {
            return $response(
                403,
                'Anda tidak memiliki akses ke data seluruh karyawan.'
            );
        }

        return $employeeController->index();
    }

    // =====================================================
    // EMPLOYEE MANAGEMENT: DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/karyawan/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses detail karyawan ditolak.');
        }

        return $employeeController->show((int) $matches[1]);
    }

    // =====================================================
    // EMPLOYEE MANAGEMENT: CREATE
    // =====================================================

    if ($method === 'POST' && $uri === '/api/karyawan') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat karyawan ditolak.');
        }

        return $runWithActivity(
            fn() => $employeeController->store($input),
            'CREATE_EMPLOYEE',
            'Menambahkan data karyawan.'
        );
    }

    // =====================================================
    // EMPLOYEE MANAGEMENT: UPDATE
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/karyawan/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah karyawan ditolak.');
        }

        return $runWithActivity(
            fn() => $employeeController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_EMPLOYEE',
            'Memperbarui data karyawan ID: ' . $matches[1]
        );
    }

    // =====================================================
    // EMPLOYEE MANAGEMENT: DELETE
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/karyawan/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus karyawan.'
            );
        }

        return $runWithActivity(
            fn() => $employeeController->destroy(
                (int) $matches[1]
            ),
            'DELETE_EMPLOYEE',
            'Menghapus data karyawan ID: ' . $matches[1]
        );
    }

    // =====================================================
    // KPI MANAGEMENT: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/kpis') {
        if (!$isManagement) {
            return $response(403, 'Akses data KPI ditolak.');
        }

        return $kpiController->manageIndex();
    }

    // =====================================================
    // KPI MANAGEMENT: DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/kpis/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses detail KPI ditolak.');
        }

        return $kpiController->show((int) $matches[1]);
    }

    // =====================================================
    // KPI MANAGEMENT: CREATE
    // =====================================================

    if ($method === 'POST' && $uri === '/api/kpis') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat KPI ditolak.');
        }

        return $runWithActivity(
            fn() => $kpiController->store($input),
            'CREATE_KPI',
            'Menambahkan KPI baru.'
        );
    }

    // =====================================================
    // KPI MANAGEMENT: UPDATE
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/kpis/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah KPI ditolak.');
        }

        return $runWithActivity(
            fn() => $kpiController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_KPI',
            'Memperbarui KPI ID: ' . $matches[1]
        );
    }

    // =====================================================
    // KPI MANAGEMENT: DELETE
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/kpis/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus KPI.'
            );
        }

        return $runWithActivity(
            fn() => $kpiController->destroy(
                (int) $matches[1]
            ),
            'DELETE_KPI',
            'Menghapus KPI ID: ' . $matches[1]
        );
    }

    // =====================================================
    // USER LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/users') {
        if (!$isManagement) {
            return $response(403, 'Akses ditolak.');
        }

        return $userController->index();
    }

    // =====================================================
    // ROLE LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/roles') {
        if (!$isManagement) {
            return $response(403, 'Akses ditolak.');
        }

        return $userController->roles();
    }

    // =====================================================
    // CREATE USER
    // =====================================================

    if ($method === 'POST' && $uri === '/api/users') {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat membuat akun.'
            );
        }

        return $runWithActivity(
            fn() => $userController->store($input),
            'CREATE_USER',
            'Membuat akun pengguna baru.'
        );
    }

    // =====================================================
    // UPDATE USER
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/users/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat mengubah akun.'
            );
        }

        return $runWithActivity(
            fn() => $userController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_USER',
            'Memperbarui akun pengguna ID: ' . $matches[1]
        );
    }

    // =====================================================
    // DELETE USER
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/users/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus akun.'
            );
        }

        $targetId = (int) $matches[1];

        if ($targetId === $userId) {
            return $response(
                403,
                'Anda tidak dapat menghapus akun yang sedang digunakan.'
            );
        }

        return $runWithActivity(
            fn() => $userController->destroy($targetId),
            'DELETE_USER',
            'Menghapus akun pengguna ID: ' . $targetId
        );
    }

    // =====================================================
    // DIVISION: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/divisions') {
        if (!$isManagement) {
            return $response(403, 'Akses data divisi ditolak.');
        }

        return $divisionController->index();
    }

    // =====================================================
    // DIVISION: DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/divisions/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses detail divisi ditolak.');
        }

        return $divisionController->show((int) $matches[1]);
    }

    // =====================================================
    // DIVISION: CREATE
    // =====================================================

    if ($method === 'POST' && $uri === '/api/divisions') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat divisi ditolak.');
        }

        return $runWithActivity(
            fn() => $divisionController->store($input),
            'CREATE_DIVISION',
            'Menambahkan divisi baru.'
        );
    }

    // =====================================================
    // DIVISION: UPDATE
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/divisions/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah divisi ditolak.');
        }

        return $runWithActivity(
            fn() => $divisionController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_DIVISION',
            'Memperbarui divisi ID: ' . $matches[1]
        );
    }

    // =====================================================
    // DIVISION: DELETE
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/divisions/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus divisi.'
            );
        }

        return $runWithActivity(
            fn() => $divisionController->destroy(
                (int) $matches[1]
            ),
            'DELETE_DIVISION',
            'Menghapus divisi ID: ' . $matches[1]
        );
    }

    // =====================================================
    // PERIOD: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/periods') {
        // Semua pengguna login boleh membaca daftar periode (read-only).
        return $periodController->index();
    }

    // =====================================================
    // PERIOD: DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/periods/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses detail periode ditolak.');
        }

        return $periodController->show((int) $matches[1]);
    }

    // =====================================================
    // PERIOD: CREATE
    // =====================================================

    if ($method === 'POST' && $uri === '/api/periods') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat periode ditolak.');
        }

        return $runWithActivity(
            fn() => $periodController->store($input),
            'CREATE_PERIOD',
            'Menambahkan periode penilaian.'
        );
    }

    // =====================================================
    // PERIOD: UPDATE
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/periods/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah periode ditolak.');
        }

        return $runWithActivity(
            fn() => $periodController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_PERIOD',
            'Memperbarui periode ID: ' . $matches[1]
        );
    }

    // =====================================================
    // PERIOD: DELETE
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/periods/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus periode.'
            );
        }

        return $runWithActivity(
            fn() => $periodController->destroy(
                (int) $matches[1]
            ),
            'DELETE_PERIOD',
            'Menghapus periode ID: ' . $matches[1]
        );
    }

    // =====================================================
    // EMPLOYEE TARGET: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/employee-targets') {
        if (!$isManagement) {
            return $response(403, 'Akses data target ditolak.');
        }

        return $targetController->index();
    }

    // =====================================================
    // EMPLOYEE TARGET: DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/employee-targets/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses detail target ditolak.');
        }

        return $targetController->show((int) $matches[1]);
    }

    // =====================================================
    // EMPLOYEE TARGET: CREATE
    // =====================================================

    if ($method === 'POST' && $uri === '/api/employee-targets') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat target ditolak.');
        }

        return $runWithActivity(
            fn() => $targetController->store($input),
            'CREATE_EMPLOYEE_TARGET',
            'Menambahkan target karyawan.'
        );
    }

    // =====================================================
    // EMPLOYEE TARGET: UPDATE
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/employee-targets/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah target ditolak.');
        }

        return $runWithActivity(
            fn() => $targetController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_EMPLOYEE_TARGET',
            'Memperbarui target karyawan ID: ' . $matches[1]
        );
    }

    // =====================================================
    // EMPLOYEE TARGET: DELETE
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/employee-targets/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus target.'
            );
        }

        return $runWithActivity(
            fn() => $targetController->destroy(
                (int) $matches[1]
            ),
            'DELETE_EMPLOYEE_TARGET',
            'Menghapus target karyawan ID: ' . $matches[1]
        );
    }

    // =====================================================
    // ASSESSMENT LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/assessments') {
        if ($isManagement) {
            return $assessmentController->index();
        }

        return $assessmentController->indexForEmployee($userId);
    }

    // =====================================================
    // CREATE ASSESSMENT
    // =====================================================

    if ($method === 'POST' && $uri === '/api/assessments') {
        if (!$isManagement) {
            return $response(403, 'Akses membuat penilaian ditolak.');
        }

        return $runWithActivity(
            fn() => $assessmentController->store(
                $input,
                $userId
            ),
            'CREATE_ASSESSMENT',
            'Membuat penilaian kinerja baru.'
        );
    }

    // =====================================================
    // ASSESSMENT DETAIL
    // =====================================================

    if (
        $method === 'GET' &&
        preg_match('#^/api/assessments/(\d+)$#', $uri, $matches)
    ) {
        $assessmentId = (int) $matches[1];

        return $assessmentController->show(
            $assessmentId,
            $isManagement ? null : $userId
        );
    }

    // =====================================================
    // UPDATE ASSESSMENT NOTES (DRAFT ONLY)
    // =====================================================

    if (
        $method === 'PUT' &&
        preg_match('#^/api/assessments/(\d+)$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengubah penilaian ditolak.');
        }

        return $runWithActivity(
            fn() => $assessmentController->update(
                (int) $matches[1],
                $input
            ),
            'UPDATE_ASSESSMENT',
            'Memperbarui catatan penilaian ID: ' . $matches[1]
        );
    }

    // =====================================================
    // DELETE ASSESSMENT (DRAFT ONLY, SUPER ADMIN)
    // =====================================================

    if (
        $method === 'DELETE' &&
        preg_match('#^/api/assessments/(\d+)$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat menghapus penilaian.'
            );
        }

        return $runWithActivity(
            fn() => $assessmentController->destroy(
                (int) $matches[1]
            ),
            'DELETE_ASSESSMENT',
            'Menghapus penilaian ID: ' . $matches[1]
        );
    }

    // =====================================================
    // SAVE ASSESSMENT DETAILS
    // =====================================================

    if (
        $method === 'POST' &&
        preg_match('#^/api/assessments/(\d+)/details$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses menyimpan rincian ditolak.');
        }

        return $runWithActivity(
            fn() => $assessmentController->saveDetails(
                (int) $matches[1],
                $input
            ),
            'UPDATE_ASSESSMENT_DETAILS',
            'Memperbarui rincian penilaian ID: ' . $matches[1]
        );
    }

    // =====================================================
    // SUBMIT ASSESSMENT
    // =====================================================

    if (
        $method === 'POST' &&
        preg_match('#^/api/assessments/(\d+)/submit$#', $uri, $matches)
    ) {
        if (!$isManagement) {
            return $response(403, 'Akses mengirim penilaian ditolak.');
        }

        return $runWithActivity(
            fn() => $assessmentController->submit(
                (int) $matches[1]
            ),
            'SUBMIT_ASSESSMENT',
            'Mengirim penilaian ID: ' . $matches[1]
        );
    }

    // =====================================================
    // FINALIZE ASSESSMENT
    // =====================================================

    if (
        $method === 'POST' &&
        preg_match('#^/api/assessments/(\d+)/finalize$#', $uri, $matches)
    ) {
        if (!$isAdmin) {
            return $response(
                403,
                'Hanya Super Admin yang dapat memfinalisasi penilaian.'
            );
        }

        return $runWithActivity(
            fn() => $assessmentController->finalize(
                (int) $matches[1]
            ),
            'FINALIZE_ASSESSMENT',
            'Memfinalisasi penilaian ID: ' . $matches[1]
        );
    }

    // =====================================================
    // FEEDBACK LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/feedback') {
        return $feedbackController->index(
            $userId,
            $role
        );
    }

    // =====================================================
    // CREATE FEEDBACK
    // =====================================================

    if ($method === 'POST' && $uri === '/api/feedback') {
        if (!$isManagement) {
            return $response(
                403,
                'Hanya HR dan Super Admin yang dapat memberikan feedback.'
            );
        }

        return $runWithActivity(
            fn() => $feedbackController->store(
                $input,
                $userId
            ),
            'CREATE_FEEDBACK',
            'Memberikan feedback kepada karyawan.'
        );
    }

    // =====================================================
    // SELF ASSESSMENT: LIST
    // =====================================================

    if ($method === 'GET' && $uri === '/api/self-assessments') {
        return $selfAssessmentController->index($userId, $role);
    }

    // =====================================================
    // SELF ASSESSMENT: CREATE (EMPLOYEE)
    // =====================================================

    if ($method === 'POST' && $uri === '/api/self-assessments') {
        if (!$isEmployee) {
            return $response(
                403,
                'Hanya Employee yang dapat mengirim self assessment.'
            );
        }

        return $runWithActivity(
            fn() => $selfAssessmentController->store(
                $input,
                $userId
            ),
            'CREATE_SELF_ASSESSMENT',
            'Mengirim self assessment.'
        );
    }

    // =====================================================
    // ACTIVITY LOGS
    // =====================================================

    if ($method === 'GET' && $uri === '/api/activity-logs') {
        if (!$isManagement) {
            return $response(
                403,
                'Hanya HR dan Super Admin yang dapat melihat activity logs.'
            );
        }

        return $activityLogController->index();
    }


    // =====================================================
    // ROUTE NOT FOUND
    // (Route /api/upload dinonaktifkan karena tidak dipakai frontend.)
    // =====================================================

    return $response(
        404,
        'Endpoint tidak ditemukan.'
    );
};
