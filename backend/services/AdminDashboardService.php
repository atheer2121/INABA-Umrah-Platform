<?php
/**
 * INABA (إنابة) — Admin Dashboard Service
 * Orchestrates business operations and aggregate metrics retrieval for the Admin Dashboard.
 */

class AdminDashboardService
{
    protected AdminDashboardRepository $repository;

    public function __construct(?AdminDashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminDashboardRepository();
    }

    /**
     * Retrieve complete structured dashboard data package.
     *
     * @return array
     */
    public function getDashboardData(): array
    {
        // 1. Core Metrics
        $totalUsers = $this->repository->getTotalUsersCount();
        $performerSummary = $this->repository->getPerformerApplicationsSummary();
        $requestsSummary = $this->repository->getUmrahRequestsSummary();
        $assignmentsSummary = $this->repository->getAssignmentsSummary();
        $paymentsSummary = $this->repository->getCompletedPaymentsSummary();
        $certificatesCount = $this->repository->getCompletionCertificatesCount();

        // 2. Umrah Request Status Breakdown
        $rawStatusDist = $this->repository->getRequestStatusDistribution();
        $totalRequests = $requestsSummary['total'];
        $statusDistribution = [];

        foreach ($rawStatusDist as $item) {
            $status = $item['current_status'];
            $count = (int)$item['count'];
            $pct = $totalRequests > 0 ? round(($count / $totalRequests) * 100, 1) : 0;
            $statusDistribution[] = [
                'status'     => $status,
                'label'      => request_status_name($status),
                'badge'      => request_status_badge_class($status),
                'count'      => $count,
                'percentage' => $pct,
            ];
        }

        // 3. Request 30-Day Trend Timeline
        $dailyCountsMap = $this->repository->getRequestDailyCounts(30);
        $trendTimeline = [];
        $maxTrendCount = 0;

        for ($i = 29; $i >= 0; $i--) {
            $timestamp = strtotime("-{$i} days");
            $dateKey = date('Y-m-d', $timestamp);
            $dayLabel = date('d M', $timestamp);
            $count = $dailyCountsMap[$dateKey] ?? 0;
            if ($count > $maxTrendCount) {
                $maxTrendCount = $count;
            }
            $trendTimeline[] = [
                'date'  => $dateKey,
                'label' => $dayLabel,
                'count' => $count,
            ];
        }

        // 4. Recent Lists
        $recentRequests = $this->repository->getRecentUmrahRequests(5);
        $recentPerformers = $this->repository->getRecentPerformerApplications(5);

        return [
            'metrics' => [
                'total_users' => [
                    'value'     => $totalUsers,
                    'formatted' => number_format($totalUsers),
                ],
                'performer_applications' => [
                    'total'          => $performerSummary['total'],
                    'pending_review' => $performerSummary['pending_review'],
                    'formatted'      => number_format($performerSummary['total']),
                ],
                'active_requests' => [
                    'value'     => $requestsSummary['active'],
                    'total'     => $requestsSummary['total'],
                    'formatted' => number_format($requestsSummary['active']),
                ],
                'assignments' => [
                    'total'     => $assignmentsSummary['total'],
                    'active'    => $assignmentsSummary['active'],
                    'formatted' => number_format($assignmentsSummary['total']),
                ],
                'completed_payments' => (function() use ($paymentsSummary) {
                    $total = $paymentsSummary['total_count'];
                    $currencies = $paymentsSummary['currencies'];
                    $note = null;

                    if ($total > 0 && !empty($currencies)) {
                        if (count($currencies) === 1) {
                            $single = $currencies[0];
                            $code = $single['currency'];
                            $label = ($code === 'SAR') ? __('admin_currency_sar', 'SAR') : $code;
                            $note = number_format($single['total_amount'], 2) . ' ' . $label;
                        } else {
                            $parts = [];
                            foreach ($currencies as $c) {
                                $code = $c['currency'];
                                $label = ($code === 'SAR') ? __('admin_currency_sar', 'SAR') : $code;
                                $parts[] = number_format($c['total_amount'], 2) . ' ' . $label;
                            }
                            $note = implode(' | ', $parts);
                        }
                    }

                    return [
                        'count'      => $total,
                        'formatted'  => number_format($total),
                        'note'       => $note,
                        'currencies' => $currencies,
                    ];
                })(),
                'completion_certificates' => [
                    'value'     => $certificatesCount,
                    'formatted' => number_format($certificatesCount),
                ],
            ],
            'status_distribution' => [
                'items' => $statusDistribution,
                'total' => $totalRequests,
            ],
            'request_trend' => [
                'timeline'  => $trendTimeline,
                'max_count' => $maxTrendCount,
            ],
            'recent_requests'              => $recentRequests,
            'recent_performer_applications' => $recentPerformers,
        ];
    }
}
