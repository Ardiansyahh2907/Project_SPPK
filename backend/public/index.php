<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Cors;
use App\Database;

// Repositories
use App\Repositories\UserRepository;
use App\Repositories\KpiRepository;
use App\Repositories\EmployeeRepository;
use App\Repositories\AssessmentRepository;
use App\Repositories\FeedbackRepository;
use App\Repositories\DivisionRepository;
use App\Repositories\PeriodRepository;
use App\Repositories\EmployeeTargetRepository;
use App\Repositories\ActivityLogRepository;

// Services
use App\Services\UserService;
use App\Services\KpiService;
use App\Services\EmployeeService;
use App\Services\AssessmentService;
use App\Services\FeedbackService;
use App\Services\DivisionService;
use App\Services\PeriodService;
use App\Services\EmployeeTargetService;
use App\Services\ActivityLogService;
use App\Services\UploadService;


// Controllers
use App\Controllers\UserController;
use App\Controllers\KpiController;
use App\Controllers\EmployeeController;
use App\Controllers\AssessmentController;
use App\Controllers\FeedbackController;
use App\Controllers\DivisionController;
use App\Controllers\PeriodController;
use App\Controllers\EmployeeTargetController;
use App\Controllers\ActivityLogController;
use App\Controllers\UploadController;
use App\Controllers\SelfAssessmentController;

use App\Repositories\SelfAssessmentRepository;
use App\Services\SelfAssessmentService;

header('Content-Type: application/json; charset=utf-8');

Cors::handle();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function sendResponse(array $response): void
{
    http_response_code($response['status']);

    echo json_encode(
        $response,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}

try {
    $connection = Database::connect();

    // =====================================================
    // USER
    // =====================================================

    $userRepository = new UserRepository($connection);

    $userService = new UserService(
        $userRepository
    );

    $userController = new UserController(
        $userService,
        $userRepository
    );

    // =====================================================
    // KPI
    // =====================================================

    $kpiRepository = new KpiRepository($connection);

    $kpiService = new KpiService(
        $kpiRepository
    );

    $kpiController = new KpiController(
        $kpiService
    );

    // =====================================================
    // EMPLOYEE
    // =====================================================

    $employeeRepository = new EmployeeRepository($connection);

    $employeeService = new EmployeeService(
        $employeeRepository
    );

    $employeeController = new EmployeeController(
        $employeeService
    );

    // =====================================================
    // ASSESSMENT
    // =====================================================

    $assessmentRepository = new AssessmentRepository($connection);

    $assessmentService = new AssessmentService(
        $assessmentRepository
    );

    $assessmentController = new AssessmentController(
        $assessmentService
    );

    // =====================================================
    // FEEDBACK
    // =====================================================

    $feedbackRepository = new FeedbackRepository($connection);

    $feedbackService = new FeedbackService(
        $feedbackRepository
    );

    $feedbackController = new FeedbackController(
        $feedbackService
    );

    // =====================================================
    // DIVISION
    // =====================================================

    $divisionRepository = new DivisionRepository($connection);

    $divisionService = new DivisionService(
        $divisionRepository
    );

    $divisionController = new DivisionController(
        $divisionService
    );

    // =====================================================
    // PERIOD
    // =====================================================

    $periodRepository = new PeriodRepository($connection);

    $periodService = new PeriodService(
        $periodRepository
    );

    $periodController = new PeriodController(
        $periodService
    );

    // =====================================================
    // EMPLOYEE TARGET
    // =====================================================

    $targetRepository = new EmployeeTargetRepository($connection);

    $targetService = new EmployeeTargetService(
        $targetRepository
    );

    $targetController = new EmployeeTargetController(
        $targetService
    );

    // =====================================================
    // ACTIVITY LOGS
    // =====================================================

    $activityLogRepository = new ActivityLogRepository(
        $connection
    );

    $activityLogService = new ActivityLogService(
        $activityLogRepository
    );

    $activityLogController = new ActivityLogController(
        $activityLogService
    );

    // =====================================================
    // UPLOAD
    // =====================================================

    $uploadService = new UploadService();

    $uploadController = new UploadController(
        $uploadService
    );

    // =====================================================
    // SELF ASSESSMENT
    // =====================================================

    $selfAssessmentRepository = new SelfAssessmentRepository(
        $connection
    );

    $selfAssessmentService = new SelfAssessmentService(
        $selfAssessmentRepository
    );

    $selfAssessmentController = new SelfAssessmentController(
        $selfAssessmentService
    );

    // =====================================================
    // REQUEST
    // =====================================================

    $method = $_SERVER['REQUEST_METHOD'];

    $uri = parse_url(
        $_SERVER['REQUEST_URI'],
        PHP_URL_PATH
    );

    $rawInput = file_get_contents('php://input');

    $input = json_decode($rawInput, true);

    if (!is_array($input)) {
        $input = [];
    }

    // =====================================================
    // ROUTES
    // =====================================================

    $routes = require dirname(__DIR__) . '/routes/api.php';

    $response = $routes(
        $method,
        $uri,
        $userController,
        $kpiController,
        $employeeController,
        $assessmentController,
        $feedbackController,
        $divisionController,
        $periodController,
        $targetController,
        $activityLogController,
        $uploadController,
        $selfAssessmentController,
        $input
    );

    sendResponse($response);

} catch (Throwable $e) {
    error_log(
        '[SPPK API] ' .
        $e->getMessage() .
        ' in ' .
        $e->getFile() .
        ':' .
        $e->getLine()
    );

    sendResponse([
        'status' => 500,
        'message' => 'Terjadi kesalahan pada server.',
        'data' => null
    ]);
}
