<?php
/**
 * INABA (إنابة) — Admin Notification Service
 * Business service layer managing administrative observability for platform notifications.
 * Handles filter sanitization, whitelist validation, pagination clamping, and detail inspection.
 *
 * CRITICAL SEMANTICS:
 * - Read-only boundary: no mutation of recipient read state.
 * - No fake or synthetic records.
 */

class AdminNotificationService
{
    protected AdminNotificationRepository $repository;

    public function __construct(?AdminNotificationRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminNotificationRepository();
    }

    /**
     * Get underlying repository.
     *
     * @return AdminNotificationRepository
     */
    public function getRepository(): AdminNotificationRepository
    {
        return $this->repository;
    }

    /**
     * Retrieve aggregated metrics and paginated notifications based on sanitized filters.
     *
     * @param array $rawFilters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getNotificationsOverview(array $rawFilters = [], int $page = 1, int $perPage = 20): array
    {
        $filters = $this->sanitizeFilters($rawFilters);
        $page = max(1, $page);
        $perPage = in_array($perPage, [10, 20, 50], true) ? $perPage : 20;

        $metrics = $this->repository->getSummaryMetrics();
        $pagination = $this->repository->getNotificationsPaginated($filters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'pagination' => $pagination,
            'filters'    => $filters,
        ];
    }

    /**
     * Retrieve full details of a specific notification record.
     * Note: Viewing this record does NOT mutate recipient is_read.
     *
     * @param int $id
     * @return array|null
     */
    public function getNotificationDetails(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->getNotificationDetails($id);
    }

    /**
     * Sanitize and whitelist filter parameters.
     *
     * @param array $raw
     * @return array
     */
    protected function sanitizeFilters(array $raw): array
    {
        $validTypes = ['status_update', 'assignment', 'document_review', 'system'];
        $validReadStates = ['unread', 'read', 'all'];
        $validDates = ['today', 'last_7_days', 'last_30_days'];
        $validSorts = ['newest', 'oldest', 'recipient'];

        $q = trim((string)($raw['q'] ?? ''));
        $type = trim((string)($raw['type'] ?? ''));
        $readState = trim((string)($raw['read_state'] ?? ''));
        $date = trim((string)($raw['date'] ?? ''));
        $sort = trim((string)($raw['sort'] ?? 'newest'));

        return [
            'q'          => $q,
            'type'       => in_array($type, $validTypes, true) ? $type : '',
            'read_state' => in_array($readState, $validReadStates, true) ? $readState : '',
            'date'       => in_array($date, $validDates, true) ? $date : '',
            'sort'       => in_array($sort, $validSorts, true) ? $sort : 'newest',
        ];
    }
}
