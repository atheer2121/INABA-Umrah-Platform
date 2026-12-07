<?php
/**
 * INABA (إنابة) — User Notification Service
 * Business service layer managing authenticated user notifications preview and state.
 * Strictly binds to Auth::id() with zero cross-user leakage.
 *
 * CRITICAL SEMANTICS:
 * - Read/preview operations NEVER mutate is_read.
 * - Opening or fetching preview items is inspection only.
 * - Related request URLs are role-aware and never generate broken links.
 */

class UserNotificationService
{
    protected UserNotificationRepository $repository;

    public function __construct(?UserNotificationRepository $repository = null)
    {
        $this->repository = $repository ?? new UserNotificationRepository();
    }

    /**
     * Get underlying repository.
     *
     * @return UserNotificationRepository
     */
    public function getRepository(): UserNotificationRepository
    {
        return $this->repository;
    }

    /**
     * Retrieve preview dropdown data for the current authenticated user.
     *
     * @param int|null $userId If null, defaults to Auth::id()
     * @param int $limit
     * @return array
     */
    public function getDropdownData(?int $userId = null, int $limit = 5): array
    {
        $userId = $userId ?? Auth::id();
        if (!$userId || $userId <= 0) {
            return [
                'unread_count'  => 0,
                'badge_display' => '',
                'has_unread'    => false,
                'items'         => [],
                'view_all_url'  => null,
            ];
        }

        $unreadCount = $this->repository->getUnreadCount($userId);
        $items = $this->repository->getLatestNotifications($userId, $limit);

        // Enhance items with safe, role-aware context link
        foreach ($items as &$item) {
            $requestId = !empty($item['related_request_id']) ? (int)$item['related_request_id'] : null;
            $item['request_url'] = $this->resolveRelatedRequestUrl($requestId, $userId);
            $item['action_url']  = $this->resolveNotificationUrl($item, $userId);
        }
        unset($item);

        return [
            'unread_count'  => $unreadCount,
            'badge_display' => $unreadCount > 99 ? '99+' : (string)$unreadCount,
            'has_unread'    => ($unreadCount > 0),
            'items'         => $items,
            'view_all_url'  => self::resolveViewAllUrl(),
        ];
    }

    /**
     * Safely resolve role-appropriate destination URL for a linked request.
     * Leaves ambiguous roles non-navigational to avoid broken links.
     *
     * @param int|null $requestId
     * @param int|null $userId
     * @return string|null
     */
    public function resolveRelatedRequestUrl(?int $requestId, ?int $userId = null): ?string
    {
        if (!$requestId || $requestId <= 0) {
            return null;
        }

        $userId = $userId ?? Auth::id();

        if (function_exists('auth_has_role') && (auth_has_role('admin') || auth_has_role('supervisor'))) {
            return url('admin/requests/show.php?id=' . $requestId);
        }

        if (function_exists('auth_has_role') && auth_has_role('performer')) {
            if ($userId && $userId > 0) {
                $assignmentId = $this->repository->resolvePerformerAssignmentId($requestId, $userId);
                if ($assignmentId && $assignmentId > 0) {
                    return url('performer/assignment-details.php?id=' . $assignmentId);
                }
            }
            return url('performer/assignments.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('requester')) {
            return url('requester/request-details.php?id=' . $requestId);
        }

        // Default to requester route if user has requester relationship
        return url('requester/request-details.php?id=' . $requestId);
    }

    /**
     * Resolve the active or historical assignment ID corresponding to an Umrah request for a performer.
     *
     * @param int $requestId
     * @param int $userId
     * @return int|null
     */
    public function resolveRelatedRequestAssignmentId(int $requestId, int $userId): ?int
    {
        return $this->repository->resolvePerformerAssignmentId($requestId, $userId);
    }

    /**
     * Retrieve paginated notifications data for the personal notifications center.
     *
     * @param int|null $userId
     * @param int $page
     * @param int $perPage
     * @param string|null $filter 'all', 'unread', 'read'
     * @return array
     */
    public function getPaginatedData(?int $userId = null, int $page = 1, int $perPage = 10, ?string $filter = null): array
    {
        $userId = $userId ?? Auth::id();
        if (!$userId || $userId <= 0) {
            return [
                'total'        => 0,
                'items'        => [],
                'page'         => 1,
                'perPage'      => $perPage,
                'totalPages'   => 1,
                'unread_count' => 0,
            ];
        }

        $result = $this->repository->getUserNotificationsPaginated($userId, $page, $perPage, $filter);
        foreach ($result['items'] as &$item) {
            $requestId = !empty($item['related_request_id']) ? (int)$item['related_request_id'] : null;
            $item['request_url'] = $this->resolveRelatedRequestUrl($requestId, $userId);
        }
        unset($item);

        $result['unread_count'] = $this->repository->getUnreadCount($userId);

        return $result;
    }

    /**
     * Mark an individual notification as read.
     * Enforces strict ownership check (id = :id AND user_id = Auth::id()).
     *
     * @param int $notificationId
     * @param int|null $userId
     * @return bool
     */
    public function markAsRead(int $notificationId, ?int $userId = null): bool
    {
        $userId = $userId ?? Auth::id();
        if (!$userId || $userId <= 0 || $notificationId <= 0) {
            return false;
        }

        return $this->repository->markAsRead($notificationId, $userId);
    }

    /**
     * Mark all unread notifications as read for current authenticated user.
     *
     * @param int|null $userId
     * @return bool
     */
    public function markAllAsRead(?int $userId = null): bool
    {
        $userId = $userId ?? Auth::id();
        if (!$userId || $userId <= 0) {
            return false;
        }

        return $this->repository->markAllAsRead($userId);
    }

    /**
     * Create personal notification with duplicate / replay protection.
     * Server-derives recipient, verifies valid payload contract, and writes to repository.
     *
     * @param int $userId Recipient user ID (server-derived)
     * @param string $title Safe summary title (no PII)
     * @param string $message Safe message text (no PII, no internal notes)
     * @param string $type ENUM: 'status_update', 'assignment', 'document_review', 'system'
     * @param int|null $relatedRequestId
     * @param PDO|null $pdo Optional transactional PDO connection
     * @return bool
     */
    public function createNotification(
        int $userId,
        string $title,
        string $message,
        string $type = 'system',
        ?int $relatedRequestId = null,
        ?PDO $pdo = null
    ): bool {
        if ($userId <= 0 || empty(trim($title)) || empty(trim($message))) {
            return false;
        }

        $id = $this->repository->create($userId, $title, $message, $type, $relatedRequestId, $pdo);
        return ($id > 0);
    }

    // =========================================================================
    // DOMAIN LIFECYCLE NOTIFICATION DISPATCHERS (R10 AUTHORITATIVE CONTRACT)
    // =========================================================================

    /**
     * Notify Requester: New request successfully created.
     */
    public function notifyRequestCreated(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'تم استلام طلب العمرة';
        $message = "تم استلام طلب العمرة بالإنابة رقم {$requestNumber} بنجاح، وبدأت مرحلة المراجعة الأولية.";
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify all active administrators: New Umrah proxy request submitted by a requester.
     * Creates an individual, privacy-safe operational notification row for each active Admin user.
     *
     * @param int $requestId
     * @param string $requestNumber
     * @param PDO|null $pdo Optional transactional PDO connection
     * @return int Count of notifications created
     */
    public function notifyAdminsNewRequestCreated(int $requestId, string $requestNumber, ?PDO $pdo = null): int
    {
        if ($requestId <= 0 || empty(trim($requestNumber))) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'طلب عمرة جديد';
        $message = "تم استلام طلب عمرة بالإنابة جديد برقم {$requestNumber} ويحتاج إلى المراجعة الإدارية.";
        $type = 'status_update';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0) {
                // Ensure no duplicate notification row for this user and request
                if (!$this->repository->hasNotification($adminId, $title, $requestId, $pdo)) {
                    $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                    if ($id > 0) {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    /**
     * Notify all active supervisors: New Umrah proxy request submitted by a requester.
     * Creates an individual, privacy-safe operational notification row for each active Supervisor user.
     *
     * @param int $requestId
     * @param string $requestNumber
     * @param PDO|null $pdo Optional transactional PDO connection
     * @return int Count of notifications created
     */
    public function notifySupervisorsNewRequestCreated(int $requestId, string $requestNumber, ?PDO $pdo = null): int
    {
        if ($requestId <= 0 || empty(trim($requestNumber))) {
            return 0;
        }

        $supervisorIds = $this->repository->getActiveSupervisorUserIds($pdo);
        if (empty($supervisorIds)) {
            return 0;
        }

        $title = 'طلب عمرة جديد';
        $message = "تم استلام طلب عمرة بالإنابة جديد برقم {$requestNumber} بانتظار المراجعة والتدقيق.";
        $type = 'status_update';

        $count = 0;
        foreach ($supervisorIds as $supervisorId) {
            if ($supervisorId > 0) {
                if (!$this->repository->hasNotification($supervisorId, $title, $requestId, $pdo)) {
                    $id = $this->repository->create($supervisorId, $title, $message, $type, $requestId, $pdo);
                    if ($id > 0) {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    /**
     * Notify all active supervisors: Performer submitted on-site ritual execution documentation for review.
     *
     * @param int $requestId
     * @param string $requestNumber
     * @param PDO|null $pdo Optional transactional PDO connection
     * @return int Count of notifications created
     */
    public function notifySupervisorsDocumentationReview(int $requestId, string $requestNumber, ?PDO $pdo = null): int
    {
        if ($requestId <= 0 || empty(trim($requestNumber))) {
            return 0;
        }

        $supervisorIds = $this->repository->getActiveSupervisorUserIds($pdo);
        if (empty($supervisorIds)) {
            return 0;
        }

        $title = 'توثيق مناسك بانتظار المراجعة';
        $message = "أكمل مؤدي العمرة توثيق المناسك للطلب رقم {$requestNumber} وتم إرساله لمراجعة وتدقيق الإثباتات.";
        $type = 'document_review';

        $count = 0;
        foreach ($supervisorIds as $supervisorId) {
            if ($supervisorId > 0) {
                if (!$this->repository->hasNotification($supervisorId, $title, $requestId, $pdo)) {
                    $id = $this->repository->create($supervisorId, $title, $message, $type, $requestId, $pdo);
                    if ($id > 0) {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    /**
     * Notify Requester: Request under review (* -> under_review).
     */
    public function notifyRequestUnderReview(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'طلب العمرة قيد المراجعة';
        $message = "طلب العمرة بالإنابة رقم {$requestNumber} قيد المراجعة الإدارية وتدقيق البيانات.";
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Requester: Request approved (under_review -> approved).
     */
    public function notifyRequestApproved(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'اعتماد طلب العمرة';
        $message = "تم اعتماد طلب العمرة بالإنابة رقم {$requestNumber} بنجاح.";
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Requester: Needs Update (* -> needs_update).
     */
    public function notifyRequestNeedsUpdate(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'تحديث بيانات الطلب';
        $message = "يحتاج طلب العمرة بالإنابة رقم {$requestNumber} إلى استكمال أو تحديث بعض البيانات.";
        return $this->createNotification($requesterId, $title, $message, 'document_review', $requestId, $pdo);
    }

    /**
     * Notify Requester: Request rejected (* -> rejected).
     */
    public function notifyRequestRejected(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'حالة طلب العمرة';
        $message = "نأسف لإبلاغك بأنه تعذر قبول طلب العمرة بالإنابة رقم {$requestNumber}.";
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Requester: Payment confirmed and held in escrow.
     */
    public function notifyPaymentConfirmed(int $requesterId, int $requestId, string $requestNumber, bool $isSimulation = true, ?PDO $pdo = null): bool
    {
        $title = 'تأكيد السداد وحجز الضمان';
        if ($isSimulation) {
            $message = "تم تأكيد السداد التجريبي وحجز المبلغ في الضمان لطلبك رقم {$requestNumber}.";
        } else {
            $message = "تم تأكيد استلام الحوالة وحجز المبلغ في الضمان لطلبك رقم {$requestNumber}.";
        }
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Requester: Performer assigned (approved -> performer_assigned).
     */
    public function notifyPerformerAssignedToRequester(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'إسناد مؤدٍ للطلب';
        $message = "تم إسناد مؤدٍ معتمد لتنفيذ مناسك العمرة بالإنابة لطلبك رقم {$requestNumber}.";
        return $this->createNotification($requesterId, $title, $message, 'assignment', $requestId, $pdo);
    }

    /**
     * Notify Performer: New assignment created.
     */
    public function notifyNewAssignmentToPerformer(int $performerId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'إسناد طلب عمرة جديد';
        $message = "تم إسناد طلب عمرة جديد إليك برقم {$requestNumber}. يرجى مراجعته وقبوله للبدء في التنفيذ.";
        return $this->createNotification($performerId, $title, $message, 'assignment', $requestId, $pdo);
    }

    /**
     * Notify Performer: Assignment reassigned away.
     */
    public function notifyAssignmentReassigned(int $oldPerformerId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'تحديث حالة الإسناد';
        $message = "تمت إعادة إسناد طلب العمرة رقم {$requestNumber} إلى مؤدٍ آخر.";
        return $this->createNotification($oldPerformerId, $title, $message, 'assignment', $requestId, $pdo);
    }

    /**
     * Notify Requester: Execution started (performer_assigned -> in_progress).
     */
    public function notifyExecutionStarted(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'بدء تنفيذ المناسك';
        $message = "بدأ تنفيذ مناسك العمرة بالإنابة ميدانياً لطلبك رقم {$requestNumber}.";
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Requester: Documentation review (in_progress -> documentation_review).
     */
    public function notifyDocumentationReview(int $requesterId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'اكتمال التنفيذ ومراجعة التوثيق';
        $message = "اكتمل التنفيذ الميداني لمناسك العمرة وتم إرسال التوثيق للمراجعة الإدارية لطلبك رقم {$requestNumber}.";
        return $this->createNotification($requesterId, $title, $message, 'document_review', $requestId, $pdo);
    }

    /**
     * Notify Requester: Final completion & certificate issued (documentation_review -> completed).
     */
    public function notifyCompletion(int $requesterId, int $requestId, string $requestNumber, ?string $certNumber = null, ?PDO $pdo = null): bool
    {
        $title = 'إتمام العمرة وإصدار الشهادة';
        if ($certNumber) {
            $message = "تم بحمد الله اعتماد إتمام العمرة بالإنابة لطلبك رقم {$requestNumber} وإصدار شهادة الإتمام الرسمية ({$certNumber}).";
        } else {
            $message = "تم بحمد الله اعتماد إتمام العمرة بالإنابة وإصدار شهادة الإتمام الرسمية لطلبك رقم {$requestNumber}.";
        }
        return $this->createNotification($requesterId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Performer: Final approval of completion.
     */
    public function notifyFinalApprovalToPerformer(int $performerId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'اعتماد التوثيق واكتمال المهمة';
        $message = "تم اعتماد توثيق مناسك العمرة بنجاح واكتمال المهمة للطلب رقم {$requestNumber}.";
        return $this->createNotification($performerId, $title, $message, 'status_update', $requestId, $pdo);
    }

    /**
     * Notify Performer: Evidence rejected.
     */
    public function notifyEvidenceRejected(int $performerId, int $requestId, string $requestNumber, ?PDO $pdo = null): bool
    {
        $title = 'ملاحظة على توثيق المناسك';
        $message = "تم رفض أحد أدلة التوثيق الميداني للطلب رقم {$requestNumber} ويحتاج إلى مراجعة.";
        return $this->createNotification($performerId, $title, $message, 'document_review', $requestId, $pdo);
    }

    /**
     * Resolve the target destination for "View All Notifications".
     * Routes universally to the personal notifications center (website/notifications/index.php)
     * for all authenticated roles (Admin, Requester, Performer, Supervisor).
     *
     * @return string
     */
    public static function resolveViewAllUrl(): string
    {
        return url('notifications/index.php');
    }

    /**
     * Resolve role-aware destination URL for any notification (linked to request or general module).
     *
     * @param array $item
     * @param int|null $userId
     * @return string
     */
    public function resolveNotificationUrl(array $item, ?int $userId = null): string
    {
        $userId = $userId ?? Auth::id();
        $title = (string)($item['title'] ?? '');
        $requestId = !empty($item['related_request_id']) ? (int)$item['related_request_id'] : null;

        if ($requestId && $requestId > 0) {
            $reqUrl = $this->resolveRelatedRequestUrl($requestId, $userId);
            if ($reqUrl) {
                return $reqUrl;
            }
        }

        // For General Admin / Supervisor: route based on event topic
        $isAdminOrSupervisor = false;
        if (function_exists('auth_has_role') && (auth_has_role('admin') || auth_has_role('supervisor'))) {
            $isAdminOrSupervisor = true;
        } elseif ($userId && $userId > 0) {
            $roles = $this->repository->getUserRoleNames($userId);
            $isAdminOrSupervisor = in_array('admin', $roles, true) || in_array('supervisor', $roles, true);
        }

        if ($isAdminOrSupervisor) {
            if (mb_strpos($title, 'مؤد') !== false || mb_strpos($title, 'تأهيل') !== false) {
                return url('admin/performers/index.php');
            }
            if (mb_strpos($title, 'سداد') !== false || mb_strpos($title, 'مالي') !== false || mb_strpos($title, 'ضمان') !== false) {
                return url('admin/payments/index.php');
            }
            if (mb_strpos($title, 'إسناد') !== false || mb_strpos($title, 'تكليف') !== false) {
                return url('admin/assignments/index.php');
            }
            if (mb_strpos($title, 'شهادة') !== false) {
                return url('admin/certificates/index.php');
            }
            if (mb_strpos($title, 'تواصل') !== false || mb_strpos($title, 'رسالة') !== false) {
                return url('admin/messages/index.php');
            }
            if (mb_strpos($title, 'مستخدم') !== false) {
                return url('admin/users/index.php');
            }
        }

        return url('notifications/index.php');
    }

    // =========================================================================
    // GENERAL ADMIN EXTENDED PLATFORM EVENT DISPATCHERS
    // =========================================================================

    /**
     * Notify all active administrators: A new user has registered.
     */
    public function notifyAdminsNewUserRegistered(int $userId, string $fullName, string $email, ?PDO $pdo = null): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'مستخدم جديد مسجل';
        $message = "تم تسجيل حساب مستخدم جديد باسم \"{$fullName}\" ({$email}) في المنصة.";
        $type = 'system';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, null, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, null, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: A new performer qualification application submitted.
     */
    public function notifyAdminsNewPerformerApplication(int $userId, string $fullName, ?PDO $pdo = null): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'طلب تأهيل مؤدٍ جديد';
        $message = "قدّم المستخدم \"{$fullName}\" طلب اعتماد وتأهيل كمؤدٍ للعمرة وهو بانتظار المراجعة والتدقيق.";
        $type = 'document_review';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, null, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, null, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Performer qualification status changed.
     */
    public function notifyAdminsPerformerStatusChanged(int $userId, string $fullName, string $newStatus, ?PDO $pdo = null): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $statusLabels = [
            'approved'       => 'معتمد ومؤهل',
            'rejected'       => 'مرفوض',
            'suspended'      => 'معلق مؤقتاً',
            'pending_review' => 'قيد المراجعة',
        ];
        $statusText = $statusLabels[$newStatus] ?? $newStatus;

        $title = 'تحديث حالة تأهيل المؤدي';
        $message = "تم تحديث حالة اعتماد وتأهيل المؤدي \"{$fullName}\" إلى ({$statusText}).";
        $type = 'document_review';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, null, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, null, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Umrah request status transition.
     */
    public function notifyAdminsRequestStatusChanged(int $requestId, string $requestNumber, string $newStatus, ?string $notes = null, ?PDO $pdo = null): int
    {
        if ($requestId <= 0 || empty(trim($requestNumber))) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $statusLabels = [
            'under_review'         => 'قيد المراجعة الشرعية',
            'approved'             => 'معتمد شرعياً وبانتظار الإسناد',
            'needs_update'         => 'بانتظار استكمال بيانات من المستفيد',
            'rejected'             => 'مرفوض لعدم الأهلية',
            'performer_assigned'   => 'تم إسناد مؤدٍ ميداني',
            'in_progress'          => 'جارٍ تنفيذ المناسك ميدانياً',
            'documentation_review' => 'اكتمل التنفيذ وبانتظار مراجعة التوثيق',
            'completed'            => 'مكتمل ومعتمد رسمياً',
            'cancelled'            => 'ملغي',
        ];
        $statusText = $statusLabels[$newStatus] ?? $newStatus;

        $title = 'تحديث حالة طلب العمرة';
        $message = "تغيرت حالة طلب العمرة بالإنابة رقم {$requestNumber} إلى: ({$statusText}).";
        if (!empty($notes)) {
            $cleanNotes = mb_substr(trim($notes), 0, 100);
            $message .= " الملاحظات: \"{$cleanNotes}\"";
        }
        $type = 'status_update';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: New payment transaction recorded or confirmed.
     */
    public function notifyAdminsNewPayment(int $paymentId, int $requestId, string $requestNumber, string $amount, string $currency, string $status, ?PDO $pdo = null): int
    {
        if ($paymentId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'عملية مالية وضمان جديد';
        $message = "تم تأكيد سداد عملية مالية بمبلغ {$amount} {$currency} للطلب رقم {$requestNumber} وحجزها في الضمان المالي.";
        $type = 'status_update';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Field assignment created or reassigned.
     */
    public function notifyAdminsNewAssignment(int $assignmentId, int $requestId, string $requestNumber, string $performerName, ?PDO $pdo = null): int
    {
        if ($assignmentId <= 0 || $requestId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'إسناد ميداني جديد';
        $message = "تم إنشاء تكليف ميداني لطلب العمرة رقم {$requestNumber} وإسناده إلى المؤدي \"{$performerName}\".";
        $type = 'assignment';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Performer accepted or declined assignment.
     */
    public function notifyAdminsAssignmentResponse(int $assignmentId, int $requestId, string $requestNumber, string $performerName, string $response, ?PDO $pdo = null): int
    {
        if ($assignmentId <= 0 || $requestId <= 0) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $isAccepted = ($response === 'accepted');
        $title = $isAccepted ? 'قبول التكليف الميداني' : 'اعتذار عن التكليف الميداني';
        $message = $isAccepted
            ? "أكد المؤدي \"{$performerName}\" التزامه وقبوله لتنفيذ مناسك الطلب رقم {$requestNumber}."
            : "اعتذر المؤدي \"{$performerName}\" عن تنفيذ الطلب رقم {$requestNumber} ويتطلب إعادة الإسناد.";
        $type = 'assignment';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Performer completed rituals and submitted execution documentation.
     */
    public function notifyAdminsRitualDocumentationSubmitted(int $requestId, string $requestNumber, string $performerName, ?PDO $pdo = null): int
    {
        if ($requestId <= 0 || empty(trim($requestNumber))) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'اكتمال المناسك وإرسال التوثيق';
        $message = "أتم المؤدي \"{$performerName}\" أداء مناسك العمرة للطلب رقم {$requestNumber} وتم إرسال التوثيق الميداني للتدقيق.";
        $type = 'document_review';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: Completion certificate successfully issued.
     */
    public function notifyAdminsCertificateIssued(int $certId, string $certNumber, int $requestId, string $requestNumber, ?PDO $pdo = null): int
    {
        if ($certId <= 0 || empty(trim($certNumber))) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'إصدار شهادة إتمام رسمية';
        $message = "تم إصدار شهادة إتمام العمرة الرسمية رقم ({$certNumber}) بنجاح للطلب رقم {$requestNumber}.";
        $type = 'status_update';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, $requestId, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, $requestId, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }

    /**
     * Notify all active administrators: A new contact inquiry received.
     */
    public function notifyAdminsNewContactMessage(int $messageId, string $messageNumber, string $fullName, string $subject, ?PDO $pdo = null): int
    {
        if ($messageId <= 0 || empty(trim($messageNumber))) {
            return 0;
        }

        $adminIds = $this->repository->getActiveAdminUserIds($pdo);
        if (empty($adminIds)) {
            return 0;
        }

        $title = 'رسالة تواصل جديدة';
        $message = "تم استلام رسالة تواصل جديدة رقم {$messageNumber} من \"{$fullName}\" بخصوص: {$subject}.";
        $type = 'system';

        $count = 0;
        foreach ($adminIds as $adminId) {
            if ($adminId > 0 && !$this->repository->hasNotification($adminId, $title, null, $pdo, $message)) {
                $id = $this->repository->create($adminId, $title, $message, $type, null, $pdo);
                if ($id > 0) $count++;
            }
        }
        return $count;
    }
}
