<?php
/**
 * INABA (إنابة) — PerformerDashboardService
 * Service layer coordinating data hydration and business logic for Performer Dashboard.
 * Formats metrics, recent assignments, upcoming steps, and profile summary.
 */

class PerformerDashboardService
{
    private PerformerDashboardRepository $repository;

    public function __construct(?PerformerDashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new PerformerDashboardRepository();
    }

    /**
     * Build the complete data array for the Performer Dashboard view.
     *
     * @param int $userId Authenticated performer user ID
     * @return array
     */
    public function getDashboardData(int $userId): array
    {
        // 1. Fetch profile
        $profile = $this->repository->getPerformerProfile($userId);

        // 2. Fetch metrics
        $rawMetrics = $this->repository->getAssignmentMetrics($userId);

        // Shape 5 metric cards with localized descriptions
        $totalCount      = $rawMetrics['total'];
        $assignedCount   = $rawMetrics['assigned'];
        $acceptedCount   = $rawMetrics['accepted'];
        $inProgressCount = $rawMetrics['in_progress'];
        $completedCount  = $rawMetrics['completed'];

        $metrics = [
            'total' => [
                'count' => $totalCount,
                'label' => __('perf_metric_total', 'إجمالي الإسنادات'),
                'note'  => __('perf_metric_total_desc', 'جميع الإسنادات المسندة إليك'),
                'icon'  => 'layers',
                'tint'  => 'teal',
            ],
            'assigned' => [
                'count' => $assignedCount,
                'label' => __('perf_metric_assigned', 'بانتظار الاستجابة'),
                'note'  => strtr(__('perf_metric_assigned_desc', ':count إسناد بانتظار الاستجابة'), [':count' => (string)$assignedCount]),
                'icon'  => 'clock',
                'tint'  => 'amber',
            ],
            'accepted' => [
                'count' => $acceptedCount,
                'label' => __('perf_metric_accepted', 'المهام المقبولة'),
                'note'  => strtr(__('perf_metric_accepted_desc', ':count إسناد مقبول'), [':count' => (string)$acceptedCount]),
                'icon'  => 'user-check',
                'tint'  => 'purple',
            ],
            'in_progress' => [
                'count' => $inProgressCount,
                'label' => __('perf_metric_in_progress', 'قيد التنفيذ'),
                'note'  => strtr(__('perf_metric_in_progress_desc', ':count إسناد قيد التنفيذ'), [':count' => (string)$inProgressCount]),
                'icon'  => 'gear',
                'tint'  => 'blue',
            ],
            'completed' => [
                'count' => $completedCount,
                'label' => __('perf_metric_completed', 'المهام المكتملة'),
                'note'  => strtr(__('perf_metric_completed_desc', ':count إسناد مكتمل'), [':count' => (string)$completedCount]),
                'icon'  => 'check-circle',
                'tint'  => 'green',
            ],
        ];

        // 3. Fetch recent assignments (up to 5)
        $recentAssignments = $this->repository->getRecentAssignments($userId, 5);

        // 4. Fetch upcoming tasks (from canonical ritual steps progress)
        $upcomingTasks = $this->repository->getUpcomingTasks($userId, 4);

        return [
            'profile'            => $profile,
            'metrics'            => $metrics,
            'recent_assignments' => $recentAssignments,
            'upcoming_tasks'     => $upcomingTasks,
        ];
    }

    /**
     * Retrieve single assignment details safely.
     *
     * @param int $assignmentId
     * @param int $userId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId, int $userId): ?array
    {
        return $this->repository->getAssignmentDetails($assignmentId, $userId);
    }
}
