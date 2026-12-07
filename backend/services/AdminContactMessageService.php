<?php
/**
 * INABA (إنابة) — Admin Contact Message Service
 * Business logic layer for contact message submissions and inbox administration.
 */

class AdminContactMessageService
{
    private AdminContactMessageRepository $repository;

    public function __construct(?AdminContactMessageRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminContactMessageRepository();
    }

    /**
     * Get repository instance.
     */
    public function getRepository(): AdminContactMessageRepository
    {
        return $this->repository;
    }

    /**
     * Validate and submit a contact message from public or authenticated user.
     *
     * @param array $input Raw form data
     * @return array ['success' => bool, 'errors' => array, 'message_number' => string, 'feedback' => string]
     */
    public function submitContactForm(array $input): array
    {
        $fullName = trim((string)($input['full_name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $subject = trim((string)($input['subject'] ?? ''));
        $message = trim((string)($input['message'] ?? ''));

        $errors = [];

        // Validation: Full Name
        if ($fullName === '') {
            $errors['full_name'] = __('validation_required', 'هذا الحقل مطلوب.');
        } elseif (mb_strlen($fullName) < 3) {
            $errors['full_name'] = __('contact_err_name_short', 'يرجى إدخال اسم ثلاثي أو اسم لا يقل عن 3 أحرف.');
        } elseif (mb_strlen($fullName) > 120) {
            $errors['full_name'] = __('contact_err_name_long', 'الاسم طويل جداً.');
        }

        // Validation: Email
        if ($email === '') {
            $errors['email'] = __('validation_required', 'هذا الحقل مطلوب.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('validation_invalid_email', 'صيغة البريد الإلكتروني غير صحيحة.');
        } elseif (mb_strlen($email) > 120) {
            $errors['email'] = __('contact_err_email_long', 'البريد الإلكتروني طويل جداً.');
        }

        // Validation: Subject
        $validSubjects = ['general', 'how_to_use', 'lifecycle', 'privacy', 'support'];
        if ($subject === '' || !in_array($subject, $validSubjects, true)) {
            $errors['subject'] = __('contact_err_subject_required', 'يرجى اختيار موضوع الاستفسار من القائمة.');
        }

        // Validation: Message
        if ($message === '') {
            $errors['message'] = __('validation_required', 'هذا الحقل مطلوب.');
        } elseif (mb_strlen($message) < 10) {
            $errors['message'] = __('contact_err_message_short', 'يرجى كتابة تفاصيل الاستفسار (10 أحرف كحد أدنى).');
        } elseif (mb_strlen($message) > 5000) {
            $errors['message'] = __('contact_err_message_long', 'نص الرسالة طويل جداً.');
        }

        if (!empty($errors)) {
            return [
                'success'        => false,
                'errors'         => $errors,
                'message_number' => '',
                'feedback'       => '',
            ];
        }

        // Spam & Duplicate Prevention (60-second window)
        if ($this->repository->isDuplicateSubmission($email, $message, 60)) {
            return [
                'success'        => false,
                'errors'         => [
                    'general' => __('contact_err_duplicate_rate_limit', 'تم استلام رسالة مماثلة مؤخراً. يرجى الانتظار قليلاً قبل إعادة الإرسال.'),
                ],
                'message_number' => '',
                'feedback'       => '',
            ];
        }

        // Extract metadata
        $userId = function_exists('auth_id') ? auth_id() : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $result = $this->repository->createMessage([
            'full_name'  => $fullName,
            'email'      => $email,
            'subject'    => $subject,
            'message'    => $message,
            'user_id'    => $userId,
            'ip'         => $ip,
            'user_agent' => $ua,
        ]);

        if ($result['success']) {
            try {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsNewContactMessage(
                    (int)($result['id'] ?? 0),
                    $result['message_number'],
                    $fullName,
                    $subject
                );
            } catch (\Throwable $e) {
                // Non-blocking notification failure logging
                error_log('[INABA Contact Message Notif Warning] ' . $e->getMessage());
            }

            return [
                'success'        => true,
                'errors'         => [],
                'message_number' => $result['message_number'],
                'feedback'       => strtr(__('contact_success_feedback', 'شكراً لتواصلك معنا! تم تسجيل رسالتك بنجاح برقم مرجعي (:ref) وسيقوم فريق الدعم بالرد عليك قريباً.'), [
                    ':ref' => $result['message_number'],
                ]),
            ];
        }

        return [
            'success'        => false,
            'errors'         => [
                'general' => __('contact_err_db_failed', 'حدث خطأ أثناء حفظ رسالتك. يرجى المحاولة مرة أخرى لاحقاً.'),
            ],
            'message_number' => '',
            'feedback'       => '',
        ];
    }

    /**
     * Get inbox overview (metrics, filters, and paginated items).
     */
    public function getInboxOverview(array $filters, int $page = 1, int $perPage = 15): array
    {
        $metrics = $this->repository->getMetrics();
        $pagination = $this->repository->getPaginatedMessages($filters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'pagination' => $pagination,
        ];
    }

    /**
     * Get single message details for viewing.
     * Optionally marks 'new' messages as 'read'.
     */
    public function getMessageDetails(int $id, int $adminId, bool $markAsRead = true): ?array
    {
        $msg = $this->repository->getMessageById($id);
        if (!$msg) {
            return null;
        }

        if ($markAsRead && $msg['status'] === 'new') {
            $this->repository->markAsReadIfNew($id, $adminId);
            $this->repository->insertAudit($adminId, 'read_contact_message', $id, [
                'message_number' => $msg['message_number'],
                'previous_state' => 'new',
                'new_state'      => 'read',
            ]);
            $msg['status'] = 'read';
        }

        return $msg;
    }

    /**
     * Update message status with audit log.
     */
    public function changeStatus(int $id, string $newStatus, int $adminId, ?string $notes = null): array
    {
        $msg = $this->repository->getMessageById($id);
        if (!$msg) {
            return ['success' => false, 'error' => __('admin_msg_not_found', 'الرسالة غير موجودة.')];
        }

        $prevStatus = $msg['status'];
        $ok = $this->repository->updateStatus($id, $newStatus, $adminId, $notes);

        if ($ok) {
            $this->repository->insertAudit($adminId, 'update_contact_message_status', $id, [
                'message_number' => $msg['message_number'],
                'previous_state' => $prevStatus,
                'new_state'      => $newStatus,
                'admin_notes'    => $notes,
            ]);

            return ['success' => true, 'error' => null];
        }

        return ['success' => false, 'error' => __('admin_msg_update_failed', 'فشل تحديث حالة الرسالة.')];
    }

    /**
     * Get unread count for sidebar badge.
     */
    public function getUnreadCount(): int
    {
        return $this->repository->getUnreadCount();
    }
}
