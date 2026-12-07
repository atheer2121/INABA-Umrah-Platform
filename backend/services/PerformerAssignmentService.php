<?php
/**
 * INABA (إنابة) — Performer Assignment Service
 * Phase P2: My Assignments Service Layer
 * Coordinates business logic, input sanitization, whitelist validation,
 * and delegates to PerformerAssignmentRepository.
 */

class PerformerAssignmentService
{
    private PerformerAssignmentRepository $repository;

    public function __construct(?PerformerAssignmentRepository $repository = null)
    {
        $this->repository = $repository ?? new PerformerAssignmentRepository();
    }

    /**
     * Retrieve filtered and paginated assignments for the authenticated performer.
     *
     * @param int $performerId
     * @param array $rawFilters
     * @return array
     */
    public function getAssignmentsList(int $performerId, array $rawFilters): array
    {
        // 1. Sanitize & Whitelist Filters
        $sanitizedFilters = [
            'q'                 => trim((string)($rawFilters['q'] ?? '')),
            'assignment_status' => trim((string)($rawFilters['assignment_status'] ?? '')),
            'request_status'    => trim((string)($rawFilters['request_status'] ?? '')),
            'date'              => trim((string)($rawFilters['date'] ?? 'all')),
            'sort'              => trim((string)($rawFilters['sort'] ?? 'newest')),
        ];

        // Allowed assignment statuses whitelist
        $allowedAssignStatuses = ['assigned', 'accepted', 'declined', 'in_progress', 'completed', 'reassigned', 'cancelled'];
        if ($sanitizedFilters['assignment_status'] !== '' && !in_array($sanitizedFilters['assignment_status'], $allowedAssignStatuses, true)) {
            $sanitizedFilters['assignment_status'] = '';
        }

        // Allowed request statuses whitelist
        $allowedReqStatuses = ['new', 'under_review', 'approved', 'rejected', 'needs_update', 'performer_assigned', 'in_progress', 'documentation_review', 'completed', 'cancelled'];
        if ($sanitizedFilters['request_status'] !== '' && !in_array($sanitizedFilters['request_status'], $allowedReqStatuses, true)) {
            $sanitizedFilters['request_status'] = '';
        }

        // Date whitelist
        $allowedDates = ['all', 'today', 'last_7_days', 'last_30_days'];
        if (!in_array($sanitizedFilters['date'], $allowedDates, true)) {
            $sanitizedFilters['date'] = 'all';
        }

        // Sort whitelist
        $allowedSorts = ['newest', 'oldest'];
        if (!in_array($sanitizedFilters['sort'], $allowedSorts, true)) {
            $sanitizedFilters['sort'] = 'newest';
        }

        // Pagination
        $page = max(1, (int)($rawFilters['page'] ?? 1));
        $perPageRaw = (int)($rawFilters['per_page'] ?? 10);
        $perPage = in_array($perPageRaw, [10, 20, 50], true) ? $perPageRaw : 10;

        $pagination = $this->repository->getPaginatedAssignments($performerId, $sanitizedFilters, $page, $perPage);

        return [
            'filters'    => $sanitizedFilters,
            'pagination' => $pagination,
        ];
    }

    /**
     * Resolve the authorized assignment ID corresponding to an Umrah request ID for a performer.
     *
     * @param int $requestId
     * @param int $performerId
     * @return int|null
     */
    public function resolveAssignmentIdByRequestId(int $requestId, int $performerId): ?int
    {
        return $this->repository->findAssignmentIdByRequestId($requestId, $performerId);
    }

    /**
     * Retrieve complete assignment details for authenticated performer.
     * Includes linked request, beneficiary, privacy-safe requester context, and ritual step progress.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId, int $performerId): ?array
    {
        if ($assignmentId <= 0 || $performerId <= 0) {
            return null;
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return null;
        }

        $requestId = (int)$assignment['request_id'];
        $stepProgress = $this->repository->getStepProgress($requestId, $assignmentId);

        // Auto-seed step progress if assignment is in_progress but step progress rows are missing
        if ($assignment['assignment_status'] === 'in_progress') {
            $hasMissingRows = false;
            foreach ($stepProgress as $sp) {
                if (empty($sp['id'])) {
                    $hasMissingRows = true;
                    break;
                }
            }
            if ($hasMissingRows || empty($stepProgress)) {
                $this->repository->initializeStepProgressInternal($requestId, $assignmentId, $performerId);
                $stepProgress = $this->repository->getStepProgress($requestId, $assignmentId);
            }
        }

        $gate = $this->evaluateExecutionGate($assignment);
        $assignment['is_execution_unlocked'] = $gate['allowed'];
        $assignment['execution_waiting_reason'] = $gate['reason'];
        $assignment['approved_execution_date'] = $gate['approved_date'] ?? ($assignment['approved_execution_date'] ?? null);

        return [
            'assignment'     => $assignment,
            'step_progress'  => $stepProgress,
            'execution_gate' => $gate,
        ];
    }

    /**
     * Evaluate strict date-gated execution authorization based on Asia/Riyadh (Makkah time).
     *
     * Rules:
     * 1. Accepting or declining an assignment is always permitted immediately upon assignment.
     * 2. Grandfathered ongoing executions (already in_progress, documentation_review, or completed)
     *    are never retroactively blocked.
     * 3. Starting or continuing execution prior to the approved execution date is strictly forbidden.
     * 4. If approved_execution_date is null/not set:
     *    - If preferred_date exists, status is awaiting admin confirmation.
     *    - Execution remains strictly locked until an administrator approves a date.
     * 5. On or after the approved execution date (Asia/Riyadh), execution unlocks automatically.
     *
     * @param array $assignment Row containing assignment_status, request_status, approved_execution_date, preferred_date
     * @return array
     */
    public function evaluateExecutionGate(array $assignment): array
    {
        try {
            $riyadhTz = new DateTimeZone('Asia/Riyadh');
            $todayObj = new DateTime('today', $riyadhTz);
            $todayRiyadh = $todayObj->format('Y-m-d');
        } catch (\Throwable $e) {
            $todayRiyadh = gmdate('Y-m-d');
            $riyadhTz = new DateTimeZone('UTC');
            $todayObj = new DateTime('today');
        }

        $assignStatus = (string)($assignment['assignment_status'] ?? '');
        $reqStatus = (string)($assignment['request_status'] ?? '');

        // Rule 1: Grandfather historical assignments that are already in progress or completed
        if (
            in_array($assignStatus, ['in_progress', 'completed'], true) ||
            in_array($reqStatus, ['in_progress', 'documentation_review', 'completed'], true)
        ) {
            return [
                'allowed'        => true,
                'is_unlocked'    => true,
                'reason'         => 'grandfathered_in_progress',
                'approved_date'  => $assignment['approved_execution_date'] ?? null,
                'preferred_date' => $assignment['preferred_date'] ?? null,
                'today_riyadh'   => $todayRiyadh,
                'days_remaining' => 0,
                'error_code'     => null,
            ];
        }

        $approvedDate = !empty($assignment['approved_execution_date']) ? trim((string)$assignment['approved_execution_date']) : null;
        $preferredDate = !empty($assignment['preferred_date']) ? trim((string)$assignment['preferred_date']) : null;

        $supportsColumn = PerformerAssignmentRepository::supportsApprovedExecutionDate();

        $effectiveDate = null;
        $isAuthoritative = false;

        if ($approvedDate !== null) {
            $effectiveDate = $approvedDate;
            $isAuthoritative = true;
        }

        // If no execution date has been set or approved
        if ($effectiveDate === null) {
            return [
                'allowed'        => false,
                'is_unlocked'    => false,
                'reason'         => 'awaiting_admin_confirmation',
                'approved_date'  => null,
                'preferred_date' => $preferredDate,
                'today_riyadh'   => $todayRiyadh,
                'days_remaining' => null,
                'error_code'     => 'perf_err_awaiting_admin_date_confirmation',
            ];
        }

        // Validate date format (YYYY-MM-DD)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            return [
                'allowed'        => false,
                'is_unlocked'    => false,
                'reason'         => 'awaiting_admin_confirmation',
                'approved_date'  => null,
                'preferred_date' => $preferredDate,
                'today_riyadh'   => $todayRiyadh,
                'days_remaining' => null,
                'error_code'     => 'perf_err_awaiting_admin_date_confirmation',
            ];
        }

        $targetObj = new DateTime($effectiveDate, $riyadhTz);
        $diff = $todayObj->diff($targetObj);
        $daysRemaining = (int)$diff->format('%r%a');

        if ($todayRiyadh >= $effectiveDate) {
            return [
                'allowed'          => true,
                'is_unlocked'      => true,
                'reason'           => 'allowed_date_reached',
                'approved_date'    => $isAuthoritative ? $approvedDate : null,
                'provisional_date' => !$isAuthoritative ? $preferredDate : null,
                'effective_date'   => $effectiveDate,
                'preferred_date'   => $preferredDate,
                'today_riyadh'     => $todayRiyadh,
                'days_remaining'   => 0,
                'error_code'       => null,
            ];
        }

        return [
            'allowed'          => false,
            'is_unlocked'      => false,
            'reason'           => 'locked_before_date',
            'approved_date'    => $isAuthoritative ? $approvedDate : null,
            'provisional_date' => !$isAuthoritative ? $preferredDate : null,
            'effective_date'   => $effectiveDate,
            'preferred_date'   => $preferredDate,
            'today_riyadh'     => $todayRiyadh,
            'days_remaining'   => max(0, $daysRemaining),
            'error_code'       => 'perf_err_execution_date_not_reached',
        ];
    }

    /**
     * Accept newly assigned task for authenticated performer.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function acceptAssignment(int $assignmentId, int $performerId): array
    {
        if ($assignmentId <= 0 || $performerId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        return $this->repository->acceptAssignment($assignmentId, $performerId);
    }

    /**
     * Decline newly assigned task for authenticated performer.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function declineAssignment(int $assignmentId, int $performerId): array
    {
        if ($assignmentId <= 0 || $performerId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        return $this->repository->declineAssignment($assignmentId, $performerId);
    }

    /**
     * Maximum allowed evidence upload size (20 MB = 20,971,520 bytes).
     */
    public const MAX_EVIDENCE_SIZE_BYTES = 20971520;

    /**
     * Whitelist of strictly permitted MIME types and schema file_type mappings.
     */
    public const ALLOWED_EVIDENCE_MIMES = [
        'image/jpeg'      => ['ext' => 'jpg',  'type' => 'image'],
        'image/png'       => ['ext' => 'png',  'type' => 'image'],
        'image/webp'      => ['ext' => 'webp', 'type' => 'image'],
        'video/mp4'       => ['ext' => 'mp4',  'type' => 'video'],
        'video/webm'      => ['ext' => 'webm', 'type' => 'video'],
        'video/quicktime' => ['ext' => 'mov',  'type' => 'video'],
        'audio/mpeg'      => ['ext' => 'mp3',  'type' => 'audio'],
        'audio/mp3'       => ['ext' => 'mp3',  'type' => 'audio'],
        'audio/ogg'       => ['ext' => 'ogg',  'type' => 'audio'],
        'audio/wav'       => ['ext' => 'wav',  'type' => 'audio'],
        'audio/x-wav'     => ['ext' => 'wav',  'type' => 'audio'],
        'audio/mp4'       => ['ext' => 'm4a',  'type' => 'audio'],
        'audio/x-m4a'     => ['ext' => 'm4a',  'type' => 'audio'],
    ];

    /**
     * Start execution of accepted Umrah task.
     * Gated by authoritative execution date (Asia/Riyadh).
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function startExecution(int $assignmentId, int $performerId): array
    {
        if ($assignmentId <= 0 || $performerId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return ['success' => false, 'error' => 'perf_err_not_owned'];
        }

        $gate = $this->evaluateExecutionGate($assignment);
        if (!$gate['allowed']) {
            return [
                'success'        => false,
                'error'          => $gate['error_code'] ?? 'perf_err_execution_date_not_reached',
                'gate'           => $gate,
                'approved_date'  => $gate['effective_date'] ?? null,
                'days_remaining' => $gate['days_remaining'] ?? null,
            ];
        }

        return $this->repository->startExecution($assignmentId, $performerId);
    }

    /**
     * Start a pending ritual step. Enforces ritual sequence order and date gating.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function startStep(int $assignmentId, int $performerId, int $stepId): array
    {
        if ($assignmentId <= 0 || $performerId <= 0 || $stepId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return ['success' => false, 'error' => 'perf_err_not_owned'];
        }

        $gate = $this->evaluateExecutionGate($assignment);
        if (!$gate['allowed']) {
            return [
                'success'       => false,
                'error'         => $gate['error_code'] ?? 'perf_err_execution_date_not_reached',
                'gate'          => $gate,
                'approved_date' => $gate['effective_date'] ?? null,
            ];
        }

        return $this->repository->startStep($assignmentId, $performerId, $stepId);
    }

    /**
     * Complete an active ritual step with notes and auto-advance. Enforces date gating.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function completeStep(int $assignmentId, int $performerId, int $stepId, ?string $notes = null): array
    {
        if ($assignmentId <= 0 || $performerId <= 0 || $stepId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return ['success' => false, 'error' => 'perf_err_not_owned'];
        }

        $gate = $this->evaluateExecutionGate($assignment);
        if (!$gate['allowed']) {
            return [
                'success'       => false,
                'error'         => $gate['error_code'] ?? 'perf_err_execution_date_not_reached',
                'gate'          => $gate,
                'approved_date' => $gate['effective_date'] ?? null,
            ];
        }

        return $this->repository->completeStep($assignmentId, $performerId, $stepId, $notes);
    }

    /**
     * Validate an uploaded evidence file in temporary storage without moving it.
     * Enforces is_uploaded_file, real MIME detection, file size, and structural image check.
     *
     * @param array $file $_FILES item
     * @return array ['success' => bool, 'error' => ?string, 'tmp_path' => ?string, 'safe_ext' => ?string, 'file_type' => ?string]
     */
    public function validateEvidenceFileOnly(array $file): array
    {
        if (!isset($file['error']) || !is_int($file['error'])) {
            return ['success' => false, 'error' => 'perf_err_upload_failed', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'perf_err_file_too_large',
                UPLOAD_ERR_NO_FILE                        => 'perf_err_no_file_selected',
                default                                   => 'perf_err_upload_failed',
            };
            return ['success' => false, 'error' => $msg, 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (empty($tmpPath) || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'perf_err_upload_security_failed', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        $fileSize = (int)($file['size'] ?? 0);
        $realSize = @filesize($tmpPath);
        if ($fileSize <= 0 || $realSize === false || $realSize <= 0) {
            return ['success' => false, 'error' => 'perf_err_empty_file', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        if ($realSize > self::MAX_EVIDENCE_SIZE_BYTES) {
            return ['success' => false, 'error' => 'perf_err_file_too_large', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string)$finfo->file($tmpPath));

        if (!isset(self::ALLOWED_EVIDENCE_MIMES[$detectedMime])) {
            return ['success' => false, 'error' => 'perf_err_unsupported_media_type', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
        }

        $mimeInfo = self::ALLOWED_EVIDENCE_MIMES[$detectedMime];
        $safeExt = $mimeInfo['ext'];
        $mediaType = $mimeInfo['type'];

        // Structural image validation for image uploads
        if ($mediaType === 'image') {
            $imageInfo = @getimagesize($tmpPath);
            if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
                return ['success' => false, 'error' => 'perf_err_upload_security_failed', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
            }

            $imageMime = strtolower((string)($imageInfo['mime'] ?? ''));
            if ($imageMime !== $detectedMime) {
                return ['success' => false, 'error' => 'perf_err_upload_security_failed', 'tmp_path' => null, 'safe_ext' => null, 'file_type' => null];
            }
        }

        return [
            'success'   => true,
            'error'     => null,
            'tmp_path'  => $tmpPath,
            'safe_ext'  => $safeExt,
            'file_type' => $mediaType,
        ];
    }

    /**
     * Validate and process an uploaded evidence file.
     * Enforces is_uploaded_file, real MIME detection, file size, random filename, and directory containment.
     *
     * @param array $file $_FILES item
     * @param int $stepId
     * @return array ['success' => bool, 'error' => ?string, 'relative_path' => ?string, 'file_type' => ?string]
     */
    public function validateAndStoreEvidenceFile(array $file, int $stepId): array
    {
        $val = $this->validateEvidenceFileOnly($file);
        if (!$val['success']) {
            return ['success' => false, 'error' => $val['error'], 'relative_path' => null, 'file_type' => null];
        }

        $tmpPath = $val['tmp_path'];
        $safeExt = $val['safe_ext'];
        $mediaType = $val['file_type'];

        // Generate unguessable random filename
        $safeFileName = 'ev_' . $stepId . '_' . bin2hex(random_bytes(10)) . '.' . $safeExt;

        // Target storage path under website/uploads/evidence/
        $storageDir = uploads_path('evidence');

        if (!is_dir($storageDir)) {
            if (!@mkdir($storageDir, 0755, true) && !is_dir($storageDir)) {
                return ['success' => false, 'error' => 'perf_err_storage_dir_unavailable', 'relative_path' => null, 'file_type' => null];
            }
        }

        $targetDiskPath = $storageDir . '/' . $safeFileName;

        if (!@move_uploaded_file($tmpPath, $targetDiskPath)) {
            return ['success' => false, 'error' => 'perf_err_upload_move_failed', 'relative_path' => null, 'file_type' => null];
        }

        @chmod($targetDiskPath, 0644);

        $relativePath = 'uploads/evidence/' . $safeFileName;

        return [
            'success'       => true,
            'error'         => null,
            'relative_path' => $relativePath,
            'file_type'     => $mediaType,
        ];
    }

    /**
     * Upload and record evidence proof for an active step.
     * Enforces strict chronological lifecycle sequence:
     * 1. Validate assignment ownership/status
     * 2. Resolve step_progress row (and require step_status = 'active')
     * 3. Validate file in temporary storage
     * 4. move_uploaded_file() into target directory
     * 5. Insert step_evidences row in database
     * Atomicity guarantee: if DB insert fails, newly moved file is deleted.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @param array $file $_FILES item
     * @param string|null $caption
     * @param string|null $capturedAt
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function uploadEvidence(
        int $assignmentId,
        int $performerId,
        int $stepId,
        array $file,
        ?string $caption = null,
        ?string $capturedAt = null
    ): array {
        if ($assignmentId <= 0 || $performerId <= 0 || $stepId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        // Date-gated authorization policy
        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return ['success' => false, 'error' => 'perf_err_not_owned'];
        }
        $gate = $this->evaluateExecutionGate($assignment);
        if (!$gate['allowed']) {
            return ['success' => false, 'error' => $gate['error_code'] ?? 'perf_err_execution_date_not_reached'];
        }

        // 1 & 2. Validate assignment ownership/status & resolve step_progress row
        $stepValidation = $this->repository->validateActiveStepForEvidence($assignmentId, $performerId, $stepId);
        if (!$stepValidation['success']) {
            return ['success' => false, 'error' => $stepValidation['error']];
        }

        // 3. Validate file before moving
        $fileValidation = $this->validateEvidenceFileOnly($file);
        if (!$fileValidation['success']) {
            return ['success' => false, 'error' => $fileValidation['error']];
        }

        $tmpPath = $fileValidation['tmp_path'];
        $safeExt = $fileValidation['safe_ext'];
        $fileType = $fileValidation['file_type'];

        // 4. move_uploaded_file()
        $safeFileName = 'ev_' . $stepId . '_' . bin2hex(random_bytes(10)) . '.' . $safeExt;
        $storageDir = uploads_path('evidence');

        if (!is_dir($storageDir)) {
            if (!@mkdir($storageDir, 0755, true) && !is_dir($storageDir)) {
                return ['success' => false, 'error' => 'perf_err_storage_dir_unavailable'];
            }
        }

        $targetDiskPath = $storageDir . '/' . $safeFileName;

        if (!@move_uploaded_file($tmpPath, $targetDiskPath)) {
            return ['success' => false, 'error' => 'perf_err_upload_move_failed'];
        }

        @chmod($targetDiskPath, 0644);

        $relativePath = 'uploads/evidence/' . $safeFileName;

        $effectiveCapturedAt = !empty($capturedAt) ? $capturedAt : date('Y-m-d H:i:s');

        // 5. Insert step_evidences row in database
        $dbResult = $this->repository->uploadEvidence(
            $assignmentId,
            $performerId,
            $stepId,
            $relativePath,
            $fileType,
            $caption,
            $effectiveCapturedAt
        );

        if (!$dbResult['success']) {
            // Delete newly moved file if DB insert fails (no orphan files)
            if (is_file($targetDiskPath)) {
                try {
                    unlink($targetDiskPath);
                } catch (\Throwable $e) {
                    error_log('[INABA Evidence Move Cleanup Error] ' . $e->getMessage());
                }
            }
            return ['success' => false, 'error' => $dbResult['error']];
        }

        return [
            'success'       => true,
            'error'         => null,
            'evidence_id'   => $dbResult['evidence_id'] ?? null,
            'file_path'     => $relativePath,
            'file_type'     => $fileType,
            'caption'       => $caption,
            'uploaded_at'   => date('H:i'),
        ];
    }

    /**
     * Replace a rejected evidence file during documentation_review with a new valid file.
     * Enforces:
     * 1. Validate file in temporary storage without moving it
     * 2. Move file to NEW unguessable filename
     * 3. Atomically update existing evidence row via repository under row lock
     * 4. Failure compensation: if DB update fails, delete newly moved file
     * 5. Success cleanup: remove old rejected file safely from disk
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $evidenceId
     * @param array $file $_FILES item
     * @param string|null $caption
     * @param string|null $capturedAt
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function replaceRejectedEvidence(
        int $assignmentId,
        int $performerId,
        int $evidenceId,
        array $file,
        ?string $caption = null,
        ?string $capturedAt = null
    ): array {
        if ($assignmentId <= 0 || $performerId <= 0 || $evidenceId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        // 1. Validate file before moving
        $fileValidation = $this->validateEvidenceFileOnly($file);
        if (!$fileValidation['success']) {
            return ['success' => false, 'error' => $fileValidation['error']];
        }

        $tmpPath = $fileValidation['tmp_path'];
        $safeExt = $fileValidation['safe_ext'];
        $fileType = $fileValidation['file_type'];

        // 2. Target storage path under website/uploads/evidence/
        $safeFileName = 'ev_rep_' . $evidenceId . '_' . bin2hex(random_bytes(10)) . '.' . $safeExt;
        $storageDir = uploads_path('evidence');

        if (!is_dir($storageDir)) {
            if (!@mkdir($storageDir, 0755, true) && !is_dir($storageDir)) {
                return ['success' => false, 'error' => 'perf_err_storage_dir_unavailable'];
            }
        }

        $targetDiskPath = $storageDir . '/' . $safeFileName;

        if (!move_uploaded_file($tmpPath, $targetDiskPath)) {
            return ['success' => false, 'error' => 'perf_err_upload_move_failed'];
        }

        chmod($targetDiskPath, 0644);

        $newRelativePath = 'uploads/evidence/' . $safeFileName;

        // 3. Atomically update existing evidence row
        $dbResult = $this->repository->replaceRejectedEvidence(
            $assignmentId,
            $performerId,
            $evidenceId,
            $newRelativePath,
            $fileType,
            $caption,
            $capturedAt
        );

        if (!$dbResult['success']) {
            // Failure compensation: delete newly moved file without error suppression
            if (is_file($targetDiskPath)) {
                try {
                    unlink($targetDiskPath);
                } catch (\Throwable $e) {
                    error_log('[INABA New File Cleanup Error] ' . $e->getMessage());
                }
            }
            return ['success' => false, 'error' => $dbResult['error']];
        }

        // 4. Safe Old-file cleanup after successful DB persistence
        $oldRelative = $dbResult['old_relative_path'] ?? null;
        if (!empty($oldRelative)) {
            $evidenceRoot = realpath($storageDir);
            $cleanRelative = ltrim((string)$oldRelative, '/\\');
            $oldDiskPath = str_starts_with($cleanRelative, 'uploads/')
                ? uploads_path(substr($cleanRelative, 8))
                : uploads_path($cleanRelative);
            $realOldPath = realpath($oldDiskPath);
            $prefix = $evidenceRoot ? (rtrim($evidenceRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) : null;

            if ($realOldPath && is_file($realOldPath) && $prefix && str_starts_with($realOldPath, $prefix)) {
                try {
                    unlink($realOldPath);
                } catch (\Throwable $e) {
                    error_log('[INABA Old Evidence Cleanup Error] ' . $e->getMessage());
                }
            }
        }

        return ['success' => true, 'error' => null];
    }

    /**
     * Submit completed Umrah execution for supervisory documentation review.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function submitExecutionForReview(int $assignmentId, int $performerId): array
    {
        if ($assignmentId <= 0 || $performerId <= 0) {
            return ['success' => false, 'error' => 'perf_err_invalid_action'];
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId, $performerId);
        if (!$assignment) {
            return ['success' => false, 'error' => 'perf_err_not_owned'];
        }

        $gate = $this->evaluateExecutionGate($assignment);
        if (!$gate['allowed']) {
            return ['success' => false, 'error' => $gate['error_code'] ?? 'perf_err_execution_date_not_reached'];
        }

        return $this->repository->submitExecutionForReview($assignmentId, $performerId);
    }

    /**
     * Retrieve single evidence row for streaming with strict performer ownership check.
     *
     * @param int $evidenceId
     * @param int $performerId
     * @return array|null
     */
    public function getEvidenceForViewing(int $evidenceId, int $performerId): ?array
    {
        if ($evidenceId <= 0 || $performerId <= 0) {
            return null;
        }

        return $this->repository->getEvidenceForViewing($evidenceId, $performerId);
    }

    /**
     * Retrieve complete Evidence Center data bundle (stats, assignments list, and filtered evidence list).
     *
     * @param int $performerId
     * @param array $rawFilters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getEvidenceCenterData(int $performerId, array $rawFilters, int $page = 1, int $perPage = 10): array
    {
        if ($performerId <= 0) {
            return [
                'stats'       => ['total' => 0, 'pending' => 0, 'verified' => 0, 'rejected' => 0],
                'assignments' => [],
                'list'        => ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'total_pages' => 1],
            ];
        }

        // Whitelist and sanitize filters
        $sanitizedFilters = [
            'q'             => trim((string)($rawFilters['q'] ?? '')),
            'assignment_id' => (int)($rawFilters['assignment_id'] ?? 0),
            'step_order'    => (int)($rawFilters['step_order'] ?? 0),
            'status'        => trim((string)($rawFilters['status'] ?? '')),
        ];

        if (!in_array($sanitizedFilters['status'], ['pending', 'verified', 'rejected'], true)) {
            $sanitizedFilters['status'] = '';
        }
        if ($sanitizedFilters['step_order'] < 1 || $sanitizedFilters['step_order'] > 4) {
            $sanitizedFilters['step_order'] = 0;
        }

        $stats       = $this->repository->getEvidenceCenterStats($performerId);
        $assignments = $this->repository->getPerformerEvidenceAssignments($performerId);
        $list        = $this->repository->getEvidenceCenterList($performerId, $sanitizedFilters, $page, $perPage);

        return [
            'stats'       => $stats,
            'assignments' => $assignments,
            'list'        => $list,
            'filters'     => $sanitizedFilters,
        ];
    }
}
