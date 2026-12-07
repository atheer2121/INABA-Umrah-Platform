<?php
/**
 * INABA (إنابة) — Requester Service
 * Orchestrates business operations for the requester domain including atomic request creation,
 * dashboard metrics, and ownership-enforced request inspection.
 */

class RequesterService
{
    protected BeneficiaryRepository $beneficiaryRepo;
    protected RequestRepository $requestRepo;
    protected RequestStatusHistoryRepository $statusHistoryRepo;
    protected RequestDocumentRepository $documentRepo;
    protected RequestDocumentService $documentService;
    protected PaymentRepository $paymentRepo;

    public function __construct(
        ?BeneficiaryRepository $beneficiaryRepo = null,
        ?RequestRepository $requestRepo = null,
        ?RequestStatusHistoryRepository $statusHistoryRepo = null,
        ?RequestDocumentRepository $documentRepo = null,
        ?RequestDocumentService $documentService = null,
        ?PaymentRepository $paymentRepo = null
    ) {
        $this->beneficiaryRepo = $beneficiaryRepo ?? new BeneficiaryRepository();
        $this->requestRepo = $requestRepo ?? new RequestRepository();
        $this->statusHistoryRepo = $statusHistoryRepo ?? new RequestStatusHistoryRepository();
        $this->documentRepo = $documentRepo ?? new RequestDocumentRepository();
        $this->documentService = $documentService ?? new RequestDocumentService($this->documentRepo);
        $this->paymentRepo = $paymentRepo ?? new PaymentRepository();
    }

    /**
     * Atomically create an umrah request referencing an existing saved beneficiary
     * or creating a new beneficiary, with supporting documents and initial status history log.
     * Implements transactional atomicity with filesystem compensation (zero orphan files, zero orphan rows).
     *
     * @param int $requesterId
     * @param array $beneficiaryPayload Can contain ['mode' => 'existing', 'beneficiary_id' => int] OR ['mode' => 'new', 'full_name' => ...]
     * @param array $requestData
     * @param array $documentsPayload Array of pre-validated document payloads from RequestDocumentService
     * @return array Result array ['success' => bool, 'request_id' => int, 'request_number' => string, 'error' => string]
     */
    public function createRequest(int $requesterId, array $beneficiaryPayload, array $requestData, array $documentsPayload = []): array
    {
        $pdo = Database::getConnection();
        $movedFiles = [];

        try {
            $pdo->beginTransaction();

            $beneficiaryId = null;
            $mode = $beneficiaryPayload['mode'] ?? (isset($beneficiaryPayload['beneficiary_id']) ? 'existing' : 'new');

            if (!in_array($mode, ['existing', 'new'], true)) {
                throw new InvalidArgumentException(__('req_err_invalid_beneficiary_mode', 'نمط تحديد المستفيد غير صالح.'));
            }

            if ($mode === 'existing') {
                $rawId = (int)($beneficiaryPayload['beneficiary_id'] ?? 0);
                if ($rawId <= 0) {
                    throw new InvalidArgumentException(__('req_err_invalid_beneficiary', 'المستفيد المحدد غير صالح.'));
                }

                // Strict Ownership Verification: Verify beneficiary belongs to authenticated requester
                $existing = $this->beneficiaryRepo->findByIdAndRequester($rawId, $requesterId);
                if (!$existing) {
                    throw new InvalidArgumentException(__('req_err_invalid_beneficiary', 'المستفيد المحدد غير مسجل في حسابك.'));
                }

                $beneficiaryId = (int)$existing['id'];
                // Zero BeneficiaryRepository::create() call for existing mode
            } else {
                // New Beneficiary Mode: Create beneficiary record scoped to this requester
                $beneficiaryData = [
                    'requester_id'   => $requesterId,
                    'full_name'      => trim($beneficiaryPayload['full_name'] ?? ''),
                    'condition_type' => trim($beneficiaryPayload['condition_type'] ?? ''),
                    'country'        => trim($beneficiaryPayload['country'] ?? ''),
                    'city'           => !empty($beneficiaryPayload['city']) ? trim($beneficiaryPayload['city']) : null,
                ];

                $beneficiaryId = $this->beneficiaryRepo->create($beneficiaryData);
            }

            // 2. Generate unique tracking code
            $requestNumber = $this->requestRepo->generateRequestNumber();

            // 3. Create Umrah Request
            $requestPayload = [
                'request_number'              => $requestNumber,
                'requester_id'                => $requesterId,
                'beneficiary_id'              => $beneficiaryId,
                'relationship_to_beneficiary' => $requestData['relationship_to_beneficiary'],
                'proxy_reason'                => $requestData['proxy_reason'],
                'preferred_period'            => $requestData['preferred_period'] ?? 'asap',
                'preferred_date'              => !empty($requestData['preferred_date']) ? $requestData['preferred_date'] : null,
                'special_supplications'       => $requestData['special_supplications'] ?? null,
                'pledge_single_beneficiary'   => 1,
                'current_status'              => 'new',
            ];

            $requestId = $this->requestRepo->create($requestPayload);

            // 4. Store Validated Supporting Documents and Insert request_documents rows
            foreach ($documentsPayload as $docItem) {
                $stored = $this->documentService->storeFile($requestId, $docItem['tmp_name'], $docItem['ext']);
                $movedFiles[] = $stored['disk_path'];

                $this->documentRepo->create([
                    'request_id'          => $requestId,
                    'document_type'       => $docItem['document_type'],
                    'file_path'           => $stored['relative_path'],
                    'file_name'           => $docItem['file_name'],
                    'file_size_kb'        => $docItem['file_size_kb'],
                    'mime_type'           => $docItem['mime'],
                    'verification_status' => 'pending',
                ]);
            }

            // 5. Create Initial Status History Record (State Transition: NULL -> new)
            $this->statusHistoryRepo->create([
                'request_id'             => $requestId,
                'old_status'             => null,
                'new_status'             => 'new',
                'changed_by_user_id'     => $requesterId,
                'change_reason_or_notes' => 'تم تقديم طلب العمرة بالإنابة عبر البوابة الإلكترونية مع المستندات المؤيدة / Initial request submitted via portal with supporting documents',
            ]);

            // 6. Dispatch authoritative in-app notification to requester inside transaction
            $userNotifService = new UserNotificationService();
            $userNotifService->notifyRequestCreated($requesterId, $requestId, $requestNumber, $pdo);

            // 7. Dispatch authoritative operational notifications to active admins inside same transaction
            $userNotifService->notifyAdminsNewRequestCreated($requestId, $requestNumber, $pdo);

            // 8. Dispatch authoritative operational notifications to active supervisors inside same transaction
            $userNotifService->notifySupervisorsNewRequestCreated($requestId, $requestNumber, $pdo);

            $pdo->commit();

            return [
                'success'        => true,
                'request_id'     => $requestId,
                'request_number' => $requestNumber,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Filesystem compensation: delete any files moved during this failed transaction
            $this->documentService->cleanupFiles($movedFiles);

            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve aggregated dashboard data for the authenticated requester.
     *
     * @param int $requesterId
     * @return array
     */
    public function getDashboardData(int $requesterId): array
    {
        $counts = $this->requestRepo->getCountsByRequester($requesterId);
        $recentRequests = $this->requestRepo->getRecentByRequester($requesterId, 5);

        return [
            'counts'          => $counts,
            'recent_requests' => $recentRequests,
        ];
    }

    /**
     * List all requests belonging to the authenticated requester.
     *
     * @param int $requesterId
     * @param string|null $statusFilter
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getMyRequests(int $requesterId, ?string $statusFilter = null, int $limit = 50, int $offset = 0): array
    {
        return $this->requestRepo->findByRequester($requesterId, $statusFilter, $limit, $offset);
    }

    /**
     * List paginated requests for the authenticated requester with filters and search.
     *
     * @param int $requesterId
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getMyRequestsPaginated(int $requesterId, array $filters = [], int $page = 1, int $perPage = 20): array
    {
        return $this->requestRepo->getPaginatedByRequester($requesterId, $filters, $page, $perPage);
    }

    /**
     * Retrieve detailed request record with status history, documents, ritual progress, payment, and certificate.
     * Strictly verifies ownership: returns null if the request does not belong to $requesterId.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array|null
     */
    public function getRequestDetails(int $requestId, int $requesterId): ?array
    {
        $request = $this->requestRepo->findRequesterRequest($requestId, $requesterId);
        if (!$request) {
            return null;
        }

        // Fetch related aggregates safely with strict requester ownership
        $history = $this->statusHistoryRepo->getByRequestId($requestId);
        $documents = $this->documentRepo->findByRequestIdAndRequester($requestId, $requesterId);
        $stepProgress = $this->requestRepo->getStepProgress($requestId);
        $evidences = $this->requestRepo->getStepEvidences($requestId);
        $assignment = $this->requestRepo->getAssignment($requestId);
        $payment = $this->requestRepo->getPayment($requestId);
        $certificate = $this->requestRepo->getCertificate($requestId);
        $cancelPolicy = $this->canRequesterCancelRequest($request, $assignment, $payment);
        $paymentEligibility = $this->getPaymentEligibility($requestId, $requesterId);

        return [
            'request'             => $request,
            'history'             => $history,
            'documents'           => $documents,
            'step_progress'       => $stepProgress,
            'evidences'           => $evidences,
            'assignment'          => $assignment,
            'payment'             => $payment,
            'certificate'         => $certificate,
            'cancellation_policy' => $cancelPolicy,
            'payment_eligibility' => $paymentEligibility,
        ];
    }

    /**
     * Retrieve all beneficiaries for an authenticated requester with request counts.
     *
     * @param int $requesterId
     * @return array
     */
    public function getBeneficiaries(int $requesterId): array
    {
        return $this->beneficiaryRepo->findByRequesterWithStats($requesterId);
    }

    /**
     * Retrieve beneficiary details for editing, with historical immutability check.
     * Strictly verifies ownership: returns null if not found or not owned by $requesterId.
     *
     * @param int $beneficiaryId
     * @param int $requesterId
     * @return array|null ['beneficiary' => array, 'request_count' => int, 'is_locked' => bool]
     */
    public function getBeneficiaryForEdit(int $beneficiaryId, int $requesterId): ?array
    {
        $beneficiary = $this->beneficiaryRepo->findByIdAndRequester($beneficiaryId, $requesterId);
        if (!$beneficiary) {
            return null;
        }

        $requestCount = $this->beneficiaryRepo->getRequestCount($beneficiaryId, $requesterId);

        return [
            'beneficiary'   => $beneficiary,
            'request_count' => $requestCount,
            'is_locked'     => ($requestCount > 0),
        ];
    }

    /**
     * Create a standalone beneficiary record scoped to the authenticated requester.
     *
     * @param int $requesterId
     * @param array $data
     * @return array ['success' => bool, 'id' => int|null, 'errors' => array]
     */
    public function createBeneficiary(int $requesterId, array $data): array
    {
        $validator = Validator::make($data);
        $validator->validate([
            'full_name'      => 'required|min:3|max:120',
            'condition_type' => 'required|in:deceased,unable',
            'country'        => 'required|max:80',
            'city'           => 'max:80',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'id'      => null,
                'errors'  => $validator->errors(),
            ];
        }

        try {
            $beneficiaryId = $this->beneficiaryRepo->create([
                'requester_id'   => $requesterId,
                'full_name'      => trim($data['full_name']),
                'condition_type' => trim($data['condition_type']),
                'country'        => trim($data['country']),
                'city'           => !empty($data['city']) ? trim($data['city']) : null,
            ]);

            return [
                'success' => true,
                'id'      => $beneficiaryId,
                'errors'  => [],
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'id'      => null,
                'errors'  => ['general' => [__('req_err_action_failed')]],
            ];
        }
    }

    /**
     * Update an existing beneficiary record scoped to the authenticated requester.
     * Enforces historical integrity: If beneficiary is referenced by existing umrah_requests,
     * identity-critical fields (full_name, condition_type) are strictly immutable.
     *
     * @param int $beneficiaryId
     * @param int $requesterId
     * @param array $data
     * @return array ['success' => bool, 'is_locked' => bool, 'not_found' => bool, 'errors' => array]
     */
    public function updateBeneficiary(int $beneficiaryId, int $requesterId, array $data): array
    {
        $existing = $this->beneficiaryRepo->findByIdAndRequester($beneficiaryId, $requesterId);
        if (!$existing) {
            return [
                'success'   => false,
                'is_locked' => false,
                'not_found' => true,
                'errors'    => ['general' => [__('beneficiary_form_not_found')]],
            ];
        }

        $requestCount = $this->beneficiaryRepo->getRequestCount($beneficiaryId, $requesterId);
        $isLocked = ($requestCount > 0);

        $validator = Validator::make($data);
        $rules = [
            'country' => 'required|max:80',
            'city'    => 'max:80',
        ];

        // If not locked by historical requests, allow editing name & condition
        if (!$isLocked) {
            $rules['full_name'] = 'required|min:3|max:120';
            $rules['condition_type'] = 'required|in:deceased,unable';
        }

        $validator->validate($rules);

        if ($validator->fails()) {
            return [
                'success'   => false,
                'is_locked' => $isLocked,
                'not_found' => false,
                'errors'    => $validator->errors(),
            ];
        }

        $updatePayload = [
            'country' => trim($data['country']),
            'city'    => !empty($data['city']) ? trim($data['city']) : null,
        ];

        if (!$isLocked) {
            $updatePayload['full_name'] = trim($data['full_name']);
            $updatePayload['condition_type'] = trim($data['condition_type']);
        }

        try {
            $this->beneficiaryRepo->update($beneficiaryId, $requesterId, $updatePayload);
            return [
                'success'   => true,
                'is_locked' => $isLocked,
                'not_found' => false,
                'errors'    => [],
            ];
        } catch (Throwable $e) {
            return [
                'success'   => false,
                'is_locked' => $isLocked,
                'not_found' => false,
                'errors'    => ['general' => [__('req_err_action_failed')]],
            ];
        }
    }

    /**
     * Resubmit a request that is currently in 'needs_update' status with corrections
     * and optional replacement documents, returning it to 'under_review'.
     *
     * Enforces:
     * 1. Requester ownership and current status check.
     * 2. Canonical validation of editable request fields.
     * 3. Protection of shared beneficiary identity (no mutations to beneficiaries table).
     * 4. Pre-validation of replacement uploaded files (5MB, MIME, PDF header, image check).
     * 5. Meaningful change detection (at least 1 request field changed OR 1 new file uploaded).
     * 6. Atomic transaction with row locking and optimistic concurrency check.
     * 7. Filesystem compensation cleanup on any database failure.
     * 8. Insertion of new document rows (preserving historical records).
     * 9. Transition from needs_update -> under_review with immutable status history.
     *
     * @param int $requestId
     * @param int $requesterId
     * @param array $formData
     * @param array $filesData
     * @return array
     */
    public function resubmitNeedsUpdateRequest(int $requestId, int $requesterId, array $formData, array $filesData = []): array
    {
        // 1. Initial State & Ownership Check
        $request = $this->requestRepo->findRequesterRequest($requestId, $requesterId);
        if (!$request) {
            return [
                'success'   => false,
                'not_found' => true,
                'error'     => __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'),
            ];
        }

        if ($request['current_status'] !== 'needs_update') {
            return [
                'success'        => false,
                'status_changed' => true,
                'error'          => __('req_err_not_needs_update', 'هذا الطلب ليس في حالة تحتاج استكمال ولا يمكن تصحيحه حالياً.'),
            ];
        }

        // 2. Validate Allowed Request-Specific Fields
        $errors = [];
        $allowedRelationships = ['son_daughter', 'parent', 'brother_sister', 'spouse', 'relative', 'agent'];
        $relationship = trim((string)($formData['relationship_to_beneficiary'] ?? ''));
        if (empty($relationship) || !in_array($relationship, $allowedRelationships, true)) {
            $errors['relationship_to_beneficiary'] = [__('req_err_invalid_relationship', 'يرجى اختيار صلة القرابة من القائمة المعتمدة.')];
        }

        $allowedPeriods = ['asap', 'this_month', 'next_month', 'ramadan'];
        $period = trim((string)($formData['preferred_period'] ?? 'asap'));
        if (empty($period) || !in_array($period, $allowedPeriods, true)) {
            $period = 'asap';
        }

        $proxyReason = trim((string)($formData['proxy_reason'] ?? ''));
        if (empty($proxyReason) || mb_strlen($proxyReason) < 10) {
            $errors['proxy_reason'] = [__('req_err_proxy_reason_min', 'يرجى كتابة مسوغ الإنابة بحد أدنى 10 أحرف.')];
        }

        $supplications = trim((string)($formData['special_supplications'] ?? ''));
        if (!empty($supplications) && mb_strlen($supplications) > 1000) {
            $errors['special_supplications'] = [__('req_err_supplications_max', 'الأدعية المخصصة يجب ألا تتجاوز 1000 حرف.')];
        }

        // 3. Pre-validate Replacement Supporting Documents (if provided)
        $validUploads = [];
        $fileKeyMapping = [
            'doc_death_certificate' => 'death_certificate',
            'doc_medical_report'    => 'medical_report',
            'doc_beneficiary_id'    => 'beneficiary_id',
            'doc_other'             => 'other',
        ];

        foreach ($fileKeyMapping as $inputName => $docType) {
            if (isset($filesData[$inputName]) && is_array($filesData[$inputName]) && $filesData[$inputName]['error'] !== UPLOAD_ERR_NO_FILE) {
                $valResult = $this->documentService->validateUpload($filesData[$inputName], $docType);
                if (!$valResult['success']) {
                    $errors[$inputName] = [$valResult['error']];
                } else {
                    $validUploads[] = $valResult['doc'];
                }
            }
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
            ];
        }

        // 4. Meaningful Change Detection Rule
        // Compare normalized semantic values against stored database records to prevent whitespace-only false positives.
        $origRelationship  = trim((string)($request['relationship_to_beneficiary'] ?? ''));
        $origPeriod        = trim((string)($request['preferred_period'] ?? ''));
        $origProxyReason   = trim((string)($request['proxy_reason'] ?? ''));
        $origSupplications = trim((string)($request['special_supplications'] ?? ''));

        $normRelationship  = trim($relationship);
        $normPeriod        = trim($period);
        $normProxyReason   = trim($proxyReason);
        $normSupplications = trim($supplications);

        $hasFieldChange = (
            $normRelationship !== $origRelationship ||
            $normPeriod !== $origPeriod ||
            $normProxyReason !== $origProxyReason ||
            $normSupplications !== $origSupplications
        );

        $hasDocChange = !empty($validUploads);

        if (!$hasFieldChange && !$hasDocChange) {
            return [
                'success' => false,
                'errors'  => [
                    'general' => [__('req_err_no_changes_detected', 'لم يتم إجراء أي تغيير على بيانات الطلب أو رفع مستندات جديدة. يرجى تعديل البيانات المطلوبة أو رفع مستند مصحح قبل إعادة الإرسال.')],
                ],
            ];
        }

        // 5. Transactional Execution & Concurrency Protection
        $pdo = Database::getConnection();
        $movedFiles = [];

        try {
            $pdo->beginTransaction();

            // Lock request row and verify status within transaction (prevent TOCTOU)
            $locked = $this->requestRepo->findRequesterRequestForUpdate($requestId, $requesterId);
            if (!$locked || $locked['current_status'] !== 'needs_update') {
                throw new RuntimeException(__('req_err_status_changed', 'تغيرت حالة الطلب من قبل الإدارة أثناء المحاولة. يرجى مراجعة التفاصيل الحالية للطلب.'));
            }

            // Update allowed fields and transition status using normalized values
            $allowedData = [
                'relationship_to_beneficiary' => $normRelationship,
                'preferred_period'            => $normPeriod,
                'proxy_reason'                => $normProxyReason,
                'special_supplications'       => $normSupplications !== '' ? $normSupplications : null,
            ];

            $updated = $this->requestRepo->updateRequesterCorrection(
                $requestId,
                $requesterId,
                $allowedData,
                'needs_update',
                'under_review'
            );

            if (!$updated) {
                throw new RuntimeException(__('req_err_status_changed', 'تغيرت حالة الطلب من قبل الإدارة أثناء المحاولة. يرجى مراجعة التفاصيل الحالية للطلب.'));
            }

            // Store new replacement documents and insert request_documents rows (historical rows intact)
            foreach ($validUploads as $docItem) {
                $stored = $this->documentService->storeFile($requestId, $docItem['tmp_name'], $docItem['ext']);
                $movedFiles[] = $stored['disk_path'];

                $this->documentRepo->create([
                    'request_id'          => $requestId,
                    'document_type'       => $docItem['document_type'],
                    'file_path'           => $stored['relative_path'],
                    'file_name'           => $docItem['file_name'],
                    'file_size_kb'        => $docItem['file_size_kb'],
                    'mime_type'           => $docItem['mime'],
                    'verification_status' => 'pending',
                ]);
            }

            // Record immutable state transition in request_status_history
            // The transition itself (needs_update -> under_review) with changed_by_user_id communicates the resubmission
            $this->statusHistoryRepo->create([
                'request_id'             => $requestId,
                'old_status'             => 'needs_update',
                'new_status'             => 'under_review',
                'changed_by_user_id'     => $requesterId,
                'change_reason_or_notes' => null,
            ]);

            // Dispatch authoritative in-app notification to requester inside transaction
            $userNotifService = new UserNotificationService();
            $userNotifService->notifyRequestUnderReview($requesterId, $requestId, $locked['request_number'], $pdo);

            $pdo->commit();

            return [
                'success'        => true,
                'request_id'     => $requestId,
                'request_number' => $locked['request_number'],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Filesystem compensation: delete only files moved during this failed attempt
            $this->documentService->cleanupFiles($movedFiles);

            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'errors'  => ['general' => [$e->getMessage()]],
            ];
        }
    }

    /**
     * Check whether an umrah request is currently cancellable by the authenticated requester.
     * Central authoritative server policy used across views and mutation endpoints.
     *
     * Invariants:
     * 1. Status must be in pre-execution states: ['new', 'under_review', 'needs_update', 'approved'].
     * 2. Must not have an active performer assignment requiring operational cleanup.
     * 3. Must not have an existing payment record requiring financial refund/reversal.
     *
     * @param array $request
     * @param array|null $assignment
     * @param array|null $payment
     * @return array ['can_cancel' => bool, 'reason_key' => ?string]
     */
    public function canRequesterCancelRequest(array $request, ?array $assignment = null, ?array $payment = null): array
    {
        $status = $request['current_status'] ?? '';
        $allowedStatuses = ['new', 'under_review', 'needs_update', 'approved'];

        if (!in_array($status, $allowedStatuses, true)) {
            return [
                'can_cancel' => false,
                'reason_key' => 'req_cancel_err_status_blocked',
            ];
        }

        // Active Assignment Guard
        if (!empty($assignment) && !in_array($assignment['assignment_status'], ['cancelled', 'declined'], true)) {
            return [
                'can_cancel' => false,
                'reason_key' => 'req_cancel_err_assignment_blocked',
            ];
        }

        // Payment Guard: Any payment record prevents self-service cancellation without financial handling
        if (!empty($payment)) {
            return [
                'can_cancel' => false,
                'reason_key' => 'req_cancel_err_payment_blocked',
            ];
        }

        return [
            'can_cancel' => true,
            'reason_key' => null,
        ];
    }

    /**
     * Self-service cancellation of an umrah request by the authenticated requester.
     *
     * Responsibilities:
     * 1. Validate request ID and verify ownership.
     * 2. Validate confirmation checkbox and cancellation reason (min 5, max 500 chars).
     * 3. Begin single transaction and lock request row (SELECT ... FOR UPDATE).
     * 4. Re-check cancellability policy (status, assignment, payment) inside active transaction.
     * 5. Conditionally update current_status to 'cancelled'.
     * 6. Insert immutable status history record with trimmed requester reason.
     * 7. Commit and return result.
     *
     * @param int $requestId
     * @param int $requesterId
     * @param string $reason
     * @param bool $confirmed
     * @return array ['success' => bool, 'request_id' => int, 'request_number' => string, 'error' => ?string, 'errors' => ?array]
     */
    public function cancelRequest(int $requestId, int $requesterId, string $reason, bool $confirmed): array
    {
        $details = $this->getRequestDetails($requestId, $requesterId);
        if (!$details) {
            return [
                'success'   => false,
                'not_found' => true,
                'error'     => __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'),
            ];
        }

        $request = $details['request'];
        $errors = [];

        // Validate explicit confirmation checkbox
        if (!$confirmed) {
            $errors['confirm_cancellation'] = [__('req_cancel_err_confirmation_required', 'يرجى تحديد مربع تأكيد الإلغاء للمتابعة.')];
        }

        // Validate trimmed cancellation reason (required, min 5, max 500)
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5) {
            $errors['cancellation_reason'] = [__('req_cancel_err_reason_min', 'يرجى كتابة سبب الإلغاء بحد أدنى 5 أحرف.')];
        } elseif (mb_strlen($trimmedReason) > 500) {
            $errors['cancellation_reason'] = [__('req_cancel_err_reason_max', 'سبب الإلغاء يجب ألا يتجاوز 500 حرف.')];
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
            ];
        }

        // Pre-check cancellability with current details
        $policy = $this->canRequesterCancelRequest($request, $details['assignment'], $details['payment']);
        if (!$policy['can_cancel']) {
            return [
                'success' => false,
                'error'   => __($policy['reason_key']),
                'errors'  => ['general' => [__($policy['reason_key'])]],
            ];
        }

        // Atomic Transaction Execution with Row Lock
        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            // 1. Lock owned request row (SELECT ... FOR UPDATE)
            $locked = $this->requestRepo->findRequesterRequestForUpdate($requestId, $requesterId);
            if (!$locked) {
                throw new RuntimeException(__('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'));
            }

            // 2. Freshly look up assignment and payment inside transaction to prevent TOCTOU
            $freshAssignment = $this->requestRepo->getAssignment($requestId);
            $freshPayment    = $this->requestRepo->getPayment($requestId);

            // Verify no active or operationally blocking assignment row exists across all historical records
            if ($this->requestRepo->hasBlockingAssignment($requestId)) {
                throw new RuntimeException(__('req_cancel_err_assignment_blocked'));
            }

            // 3. Re-verify cancellability policy with fresh locked state
            $freshPolicy = $this->canRequesterCancelRequest($locked, $freshAssignment, $freshPayment);
            if (!$freshPolicy['can_cancel']) {
                throw new RuntimeException(__($freshPolicy['reason_key']));
            }

            // 4. Conditional atomic status update: current_status -> cancelled
            $updated = $this->requestRepo->cancelRequesterRequest(
                $requestId,
                $requesterId,
                $locked['current_status']
            );

            if (!$updated) {
                throw new RuntimeException(__('req_err_status_changed', 'تغيرت حالة الطلب من قبل الإدارة أثناء المحاولة. يرجى مراجعة التفاصيل الحالية للطلب.'));
            }

            // 5. Insert immutable status history record with requester's raw entered reason
            $this->statusHistoryRepo->create([
                'request_id'             => $requestId,
                'old_status'             => $locked['current_status'],
                'new_status'             => 'cancelled',
                'changed_by_user_id'     => $requesterId,
                'change_reason_or_notes' => $trimmedReason,
            ]);

            $pdo->commit();

            return [
                'success'        => true,
                'request_id'     => $requestId,
                'request_number' => $locked['request_number'],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'errors'  => ['general' => [$e->getMessage()]],
            ];
        }
    }

    /**
     * Centralized payment eligibility policy for authenticated requester.
     * Evaluates ownership, lifecycle state, existing payment, and authoritative amount.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array
     */
    public function getPaymentEligibility(int $requestId, int $requesterId): array
    {
        $request = $this->requestRepo->findRequesterRequest($requestId, $requesterId);
        if (!$request) {
            return [
                'can_pay'    => false,
                'reason_key' => 'req_not_found',
                'request'    => null,
                'payment'    => null,
                'amount'     => '0.00',
                'currency'   => PaymentRepository::STANDARD_CURRENCY,
            ];
        }

        $payment = $this->paymentRepo->findByRequestId($requestId);
        $amount = $this->paymentRepo->getAuthoritativeAmount($requestId);
        $currency = $this->paymentRepo->getAuthoritativeCurrency();

        // 1. Existing Payment Guard
        if ($payment) {
            $status = $payment['payment_status'];
            if (in_array($status, [PaymentRepository::STATUS_PAID_HELD_IN_ESCROW, PaymentRepository::STATUS_RELEASED_TO_PERFORMER], true)) {
                return [
                    'can_pay'        => false,
                    'reason_key'     => 'req_pay_err_already_paid',
                    'request'        => $request,
                    'payment'        => $payment,
                    'amount'         => (string)$payment['amount'],
                    'currency'       => (string)$payment['currency'],
                    'existing_state' => $status,
                ];
            }
            if ($status === PaymentRepository::STATUS_PENDING) {
                return [
                    'can_pay'        => false,
                    'reason_key'     => 'req_pay_err_pending_exists',
                    'request'        => $request,
                    'payment'        => $payment,
                    'amount'         => (string)$payment['amount'],
                    'currency'       => (string)$payment['currency'],
                    'existing_state' => $status,
                ];
            }
            if ($status === PaymentRepository::STATUS_REFUNDED) {
                return [
                    'can_pay'        => false,
                    'reason_key'     => 'req_pay_err_already_refunded',
                    'request'        => $request,
                    'payment'        => $payment,
                    'amount'         => (string)$payment['amount'],
                    'currency'       => (string)$payment['currency'],
                    'existing_state' => $status,
                ];
            }
        }

        // 2. Lifecycle Status Guard
        // Terminal or incompatible states are strictly ineligible
        $currentStatus = $request['current_status'];
        if (in_array($currentStatus, ['cancelled', 'rejected', 'completed'], true)) {
            return [
                'can_pay'    => false,
                'reason_key' => 'req_pay_err_status_' . $currentStatus,
                'request'    => $request,
                'payment'    => null,
                'amount'     => $amount,
                'currency'   => $currency,
            ];
        }

        // Requester payment becomes available ONLY when request status is 'approved'
        if ($currentStatus !== 'approved') {
            return [
                'can_pay'    => false,
                'reason_key' => 'req_pay_err_status_not_approved',
                'request'    => $request,
                'payment'    => null,
                'amount'     => $amount,
                'currency'   => $currency,
            ];
        }

        // 3. Assignment Guard: No existing or blocking performer assignment may exist
        if ($this->requestRepo->hasBlockingAssignment($requestId)) {
            return [
                'can_pay'    => false,
                'reason_key' => 'req_pay_err_assignment_exists',
                'request'    => $request,
                'payment'    => null,
                'amount'     => $amount,
                'currency'   => $currency,
            ];
        }

        // 4. Authoritative Amount Validation
        if ((float)$amount <= 0) {
            return [
                'can_pay'    => false,
                'reason_key' => 'req_pay_err_amount_unavailable',
                'request'    => $request,
                'payment'    => null,
                'amount'     => $amount,
                'currency'   => $currency,
            ];
        }

        return [
            'can_pay'    => true,
            'reason_key' => null,
            'request'    => $request,
            'payment'    => null,
            'amount'     => $amount,
            'currency'   => $currency,
        ];
    }

    /**
     * Initiate payment for an eligible requester request inside an atomic pessimistic transaction.
     * Enforces request row lock (FOR UPDATE), re-validates lifecycle, checks existing payment,
     * generates a unique transaction reference, and writes the payments row.
     *
     * @param int $requestId
     * @param int $requesterId
     * @param string $method 'card_simulation' or 'bank_transfer'
     * @return array
     */
    public function initiatePayment(int $requestId, int $requesterId, string $method): array
    {
        // 1. Method whitelist validation
        $allowedMethods = [
            PaymentRepository::METHOD_CARD_SIMULATION,
            PaymentRepository::METHOD_BANK_TRANSFER,
        ];
        if (!in_array($method, $allowedMethods, true)) {
            return [
                'success' => false,
                'error'   => __('req_pay_err_invalid_method', 'طريقة الدفع المحددة غير مدعومة.'),
            ];
        }

        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            // 2. Lock parent request row (SELECT ... FOR UPDATE)
            $locked = $this->requestRepo->findRequesterRequestForUpdate($requestId, $requesterId);
            if (!$locked) {
                throw new RuntimeException(__('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'));
            }

            // 3. Re-verify lifecycle state under parent lock: must be strictly 'approved'
            if ($locked['current_status'] !== 'approved') {
                throw new RuntimeException(__('req_pay_err_status_not_approved', 'يمكن السداد فقط للطلبات المعتمدة من الإدارة.'));
            }

            // 3b. Verify no blocking performer assignment exists under lock
            if ($this->requestRepo->hasBlockingAssignment($requestId)) {
                throw new RuntimeException(__('req_pay_err_assignment_exists', 'لا يمكن سداد رسوم طلب تم إسناده لمؤدٍ بالفعل.'));
            }

            // 4. Concurrency Guard: Check for duplicate existing payment row under lock
            $existingPayment = $this->paymentRepo->findByRequestIdForUpdate($requestId);
            if ($existingPayment) {
                throw new RuntimeException(__('req_pay_err_already_paid', 'يوجد سجل دفع مسجل مسبقاً لهذا الطلب.'));
            }

            // 5. Retrieve server-authoritative amount & currency
            $amount = $this->paymentRepo->getAuthoritativeAmount($requestId);
            $currency = $this->paymentRepo->getAuthoritativeCurrency();

            if ((float)$amount <= 0) {
                throw new RuntimeException(__('req_pay_err_amount_unavailable', 'مبلغ السداد غير متاح حالياً.'));
            }

            // 5b. Bank transfer configuration guard: bank transfer is deferred and unavailable
            if ($method === PaymentRepository::METHOD_BANK_TRANSFER) {
                $bankConfig = $this->paymentRepo->getBankTransferConfig();
                if (empty($bankConfig)) {
                    throw new RuntimeException(__('req_pay_err_bank_unconfigured', 'بيانات التحويل البنكي غير مهيأة حالياً في النظام.'));
                }
            }

            // 6. Generate cryptographically strong unique transaction reference
            $txRef = $this->paymentRepo->generateTransactionReference($method);

            // 7. Determine initial payment status and timestamps
            if ($method === PaymentRepository::METHOD_CARD_SIMULATION) {
                $status = PaymentRepository::STATUS_PAID_HELD_IN_ESCROW;
                $paidAt = date('Y-m-d H:i:s');
            } else {
                $status = PaymentRepository::STATUS_PENDING;
                $paidAt = null;
            }

            // 8. Insert payment record (strictly schema compliant)
            $paymentId = $this->paymentRepo->insertPayment([
                'request_id'            => $requestId,
                'amount'                => $amount,
                'currency'              => $currency,
                'payment_method'        => $method,
                'transaction_reference' => $txRef,
                'payment_status'        => $status,
                'paid_at'               => $paidAt,
            ]);

            // 9. Dispatch in-app notifications
            $userNotifService = new UserNotificationService();
            if ($status === PaymentRepository::STATUS_PAID_HELD_IN_ESCROW) {
                $userNotifService->notifyPaymentConfirmed($requesterId, $requestId, $locked['request_number'], true, $pdo);
            }
            $userNotifService->notifyAdminsNewPayment(
                $paymentId,
                $requestId,
                $locked['request_number'],
                $amount,
                $currency,
                $status,
                $pdo
            );

            $pdo->commit();

            return [
                'success'               => true,
                'payment_id'            => $paymentId,
                'request_id'            => $requestId,
                'request_number'        => $locked['request_number'],
                'amount'                => $amount,
                'currency'              => $currency,
                'payment_method'        => $method,
                'payment_status'        => $status,
                'transaction_reference' => $txRef,
                'paid_at'               => $paidAt,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }
}



