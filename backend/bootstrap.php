<?php
/**
 * INABA (إنابة) — Application Bootstrap
 * Initializes core classes, session, helpers, and localization in predictable order.
 */

// 1. Error reporting configuration based on environment
$appConfig = require __DIR__ . '/config/app.php';
if (!empty($appConfig['app_debug'])) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Set application default timezone
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Riyadh');

// Composer Autoloader
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
}

// 2. Load Core Classes
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/Localization.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/DateHelper.php';

// 3. Load Repositories & Services
require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/repositories/RoleRepository.php';
require_once __DIR__ . '/repositories/BeneficiaryRepository.php';
require_once __DIR__ . '/repositories/RequestStatusHistoryRepository.php';
require_once __DIR__ . '/repositories/RequestDocumentRepository.php';
require_once __DIR__ . '/repositories/RequestRepository.php';
require_once __DIR__ . '/repositories/PaymentRepository.php';
require_once __DIR__ . '/repositories/AdminDashboardRepository.php';
require_once __DIR__ . '/repositories/AdminUserRepository.php';
require_once __DIR__ . '/repositories/AdminPerformerRepository.php';
require_once __DIR__ . '/repositories/AdminRequestRepository.php';
require_once __DIR__ . '/repositories/AdminAssignmentRepository.php';
require_once __DIR__ . '/repositories/AdminPaymentRepository.php';
require_once __DIR__ . '/repositories/AdminCertificateRepository.php';
require_once __DIR__ . '/repositories/AdminNotificationRepository.php';
require_once __DIR__ . '/repositories/UserNotificationRepository.php';
require_once __DIR__ . '/repositories/AdminAuditLogRepository.php';
require_once __DIR__ . '/repositories/PerformerDashboardRepository.php';
require_once __DIR__ . '/repositories/PerformerAssignmentRepository.php';
require_once __DIR__ . '/repositories/PerformerAchievementsRepository.php';
require_once __DIR__ . '/repositories/AdminContactMessageRepository.php';
require_once __DIR__ . '/repositories/UserProfileRepository.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/services/RequestDocumentService.php';
require_once __DIR__ . '/services/RequesterService.php';
require_once __DIR__ . '/services/AdminDashboardService.php';
require_once __DIR__ . '/services/AdminUserService.php';
require_once __DIR__ . '/services/AdminPerformerService.php';
require_once __DIR__ . '/services/AdminRequestService.php';
require_once __DIR__ . '/services/AdminAssignmentService.php';
require_once __DIR__ . '/services/AdminPaymentService.php';
require_once __DIR__ . '/services/AdminCertificateService.php';
require_once __DIR__ . '/services/AdminNotificationService.php';
require_once __DIR__ . '/services/UserNotificationService.php';
require_once __DIR__ . '/services/AdminContactMessageService.php';
require_once __DIR__ . '/services/AdminAuditLogService.php';
require_once __DIR__ . '/services/PerformerDashboardService.php';
require_once __DIR__ . '/services/PerformerAssignmentService.php';
require_once __DIR__ . '/services/PerformerAchievementsService.php';
require_once __DIR__ . '/services/UserProfileService.php';

// 4. Load Middleware
require_once __DIR__ . '/middleware/RequireGuest.php';
require_once __DIR__ . '/middleware/RequireAuth.php';
require_once __DIR__ . '/middleware/RequireRole.php';
require_once __DIR__ . '/middleware/RequirePerformer.php';

// 5. Load Helper Functions
require_once __DIR__ . '/helpers/functions.php';

// 6. Initialize Safe Session Foundation
Session::start();

// 7. Initialize Bilingual Localization State
Localization::init();

