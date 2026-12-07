<?php
/**
 * INABA (إنابة) — Admin Audit Log Service
 * Business service layer managing immutable security and administrative audit history.
 * Handles filter sanitization, dynamic whitelist validation, safe details_json decoding
 * and recursive sensitive-key redaction.
 *
 * CRITICAL SEMANTICS:
 * - Read-only immutability: NO purge, delete, clear, or update operations.
 * - Sensitive keys (passwords, tokens, sessions, identity numbers) are strictly redacted.
 * - Browsing and inspection NEVER recursively generate new audit log records.
 */

class AdminAuditLogService
{
    protected AdminAuditLogRepository $repository;

    public function __construct(?AdminAuditLogRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminAuditLogRepository();
    }

    /**
     * Get underlying repository.
     *
     * @return AdminAuditLogRepository
     */
    public function getRepository(): AdminAuditLogRepository
    {
        return $this->repository;
    }

    /**
     * Retrieve aggregated metrics, filter options, and paginated audit records based on sanitized filters.
     *
     * @param array $rawFilters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getAuditLogsOverview(array $rawFilters = [], int $page = 1, int $perPage = 20): array
    {
        // 1. Fetch dynamic filter options from repository
        $actionTypes = $this->repository->getDistinctActionTypes();
        $targetEntities = $this->repository->getDistinctTargetEntities();
        $roleSnapshots = $this->repository->getDistinctRoleSnapshots();
        $actors = $this->repository->getDistinctActors();

        // 2. Sanitize and validate filters against real dynamic whitelists
        $filters = $this->sanitizeFilters($rawFilters, $actionTypes, $targetEntities, $roleSnapshots);
        $page = max(1, $page);
        $perPage = in_array($perPage, [10, 20, 50], true) ? $perPage : 20;

        // 3. Retrieve metrics and paginated records
        $metrics = $this->repository->getSummaryMetrics();
        $pagination = $this->repository->getAuditLogsPaginated($filters, $page, $perPage);

        return [
            'metrics'        => $metrics,
            'pagination'     => $pagination,
            'filters'        => $filters,
            'filter_options' => [
                'action_types'    => $actionTypes,
                'target_entities' => $targetEntities,
                'role_snapshots'  => $roleSnapshots,
                'actors'          => $actors,
            ],
        ];
    }

    /**
     * Retrieve full details of a single audit event, including recursive sensitive-data redaction
     * and safe target record existence verification.
     *
     * @param int $id
     * @return array|null
     */
    public function getAuditLogDetails(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $record = $this->repository->getAuditLogDetails($id);
        if (!$record) {
            return null;
        }

        // 1. Decode and recursively redact details_json
        $decodedJson = null;
        $isJsonDecodable = false;
        if (!empty($record['details_json'])) {
            $parsed = json_decode($record['details_json'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                $isJsonDecodable = true;
                $decodedJson = self::redactSensitiveData($parsed);
            }
        }

        $record['parsed_details'] = $decodedJson;
        $record['is_json_decodable'] = $isJsonDecodable;
        $record['safe_json_string'] = $isJsonDecodable
            ? json_encode($decodedJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : ($record['details_json'] ?? '');

        // 2. Check if referenced target record currently exists
        $targetExists = false;
        $targetRoute = null;
        if (!empty($record['target_entity']) && !empty($record['target_id'])) {
            $targetId = (int)$record['target_id'];
            $targetExists = $this->repository->checkTargetExists($record['target_entity'], $targetId);
            if ($targetExists) {
                $targetRoute = $this->resolveTargetRoute($record['target_entity'], $targetId);
            }
        }

        $record['target_exists'] = $targetExists;
        $record['target_route'] = $targetRoute;

        return $record;
    }

    /**
     * Centralized defensive predicate to detect sensitive keys.
     * Normalizes camelCase, separators, and matches concept tokens
     * (passwords, tokens, sessions, cookies, secrets, auth headers, identity numbers)
     * while safely avoiding over-redaction of harmless words.
     *
     * @param string $key
     * @return bool
     */
    public static function isSensitiveKey(string $key): bool
    {
        // 1. Convert camelCase / PascalCase to snake_case
        $normalized = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', trim($key)));
        // 2. Normalize hyphens, spaces, and dots to single underscores
        $normalized = str_replace(['-', ' ', '.'], '_', $normalized);
        $normalized = preg_replace('/_+/', '_', $normalized);
        $normalized = trim($normalized, '_');

        if ($normalized === '') {
            return false;
        }

        // 3. Concept-aware substring checks for unambiguous sensitive concepts
        if (
            str_contains($normalized, 'password') ||
            str_contains($normalized, 'passwd') ||
            str_contains($normalized, 'token') ||
            str_contains($normalized, 'csrf') ||
            str_contains($normalized, 'session') ||
            str_contains($normalized, 'cookie') ||
            str_contains($normalized, 'secret') ||
            str_contains($normalized, 'apikey') ||
            str_contains($normalized, 'api_key') ||
            str_contains($normalized, 'identity_number') ||
            str_contains($normalized, 'authorization')
        ) {
            return true;
        }

        // 4. Token-delimited checks for short concepts ('pwd', 'auth') to prevent over-redaction
        $tokens = explode('_', $normalized);
        foreach ($tokens as $token) {
            if ($token === 'pwd' || $token === 'auth') {
                return true;
            }
        }

        return false;
    }

    /**
     * Recursively redact sensitive fields from an array/structure.
     * Traverses associative arrays, indexed arrays, and nested structures.
     * The original sensitive values are replaced with '[REDACTED]'.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function redactSensitiveData(mixed $data): mixed
    {
        if (!is_array($data)) {
            return $data;
        }

        $redacted = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                $redacted[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $redacted[$key] = self::redactSensitiveData($value);
            } else {
                $redacted[$key] = $value;
            }
        }

        return $redacted;
    }

    /**
     * Resolve admin detail route for known target entities.
     * Returns null if no verified Admin detail route exists for the entity.
     *
     * @param string $entity
     * @param int $targetId
     * @return string|null
     */
    protected function resolveTargetRoute(string $entity, int $targetId): ?string
    {
        return match (trim($entity)) {
            'users'                   => url('admin/users/show.php?id=' . $targetId),
            'umrah_requests'          => url('admin/requests/show.php?id=' . $targetId),
            'request_assignments'     => url('admin/assignments/show.php?id=' . $targetId),
            'performer_profiles'      => url('admin/performers/show.php?id=' . $targetId),
            'completion_certificates' => url('admin/certificates/show.php?id=' . $targetId),
            'payments'                => url('admin/payments/show.php?id=' . $targetId),
            default                   => null,
        };
    }

    /**
     * Sanitize and whitelist filter parameters.
     *
     * @param array $raw
     * @param array $validActions
     * @param array $validEntities
     * @param array $validRoles
     * @return array
     */
    protected function sanitizeFilters(array $raw, array $validActions, array $validEntities, array $validRoles): array
    {
        $validDates = ['today', 'last_7_days', 'last_30_days', 'this_month'];
        $validSorts = ['newest', 'oldest', 'action', 'actor'];

        $q = trim((string)($raw['q'] ?? ''));
        $actor = trim((string)($raw['actor'] ?? ''));
        $role = trim((string)($raw['role'] ?? ''));
        $action = trim((string)($raw['action'] ?? ''));
        $entity = trim((string)($raw['entity'] ?? ''));
        $date = trim((string)($raw['date'] ?? ''));
        $sort = trim((string)($raw['sort'] ?? 'newest'));

        return [
            'q'      => $q,
            'actor'  => ($actor === 'unlinked' || ctype_digit($actor)) ? $actor : '',
            'role'   => in_array($role, $validRoles, true) ? $role : '',
            'action' => in_array($action, $validActions, true) ? $action : '',
            'entity' => in_array($entity, $validEntities, true) ? $entity : '',
            'date'   => in_array($date, $validDates, true) ? $date : '',
            'sort'   => in_array($sort, $validSorts, true) ? $sort : 'newest',
        ];
    }
}
