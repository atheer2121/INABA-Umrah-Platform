<?php
/**
 * INABA (إنابة) — PerformerAchievementsService
 * Service layer coordinating data hydration and presentation logic for Performer Achievements.
 * Aggregates real metrics, formats completed Umrah history, and integrates certificate status.
 */

class PerformerAchievementsService
{
    private PerformerAchievementsRepository $repository;

    public function __construct(?PerformerAchievementsRepository $repository = null)
    {
        $this->repository = $repository ?? new PerformerAchievementsRepository();
    }

    /**
     * Build the complete data array for the Performer Achievements view.
     *
     * @param int $userId Authenticated performer user ID
     * @param int $page Current pagination page
     * @param int $perPage Items per page
     * @return array
     */
    public function getAchievementsPageData(int $userId, int $page = 1, int $perPage = 10): array
    {
        // 1. Fetch real aggregate metrics
        $rawMetrics = $this->repository->getAchievementMetrics($userId);

        $completedUmrahsCount = $rawMetrics['completed_umrahs'];
        $completedStepsCount  = $rawMetrics['completed_steps'];
        $verifiedEvidenceCount = $rawMetrics['verified_evidences'];
        $certificatesCount    = $rawMetrics['certificates_issued'];

        // Shape 4 KPI cards
        $metrics = [
            'completed_umrahs' => [
                'count' => $completedUmrahsCount,
                'label' => __('perf_achieve_metric_completed_umrahs', 'العمرات المنجزة'),
                'note'  => strtr(__('perf_achieve_metric_completed_umrahs_desc', ':count عمرة تم أداؤها واعتمادها بالكامل'), [':count' => (string)$completedUmrahsCount]),
                'icon'  => 'check-circle',
                'tint'  => 'green',
            ],
            'completed_steps' => [
                'count' => $completedStepsCount,
                'label' => __('perf_achieve_metric_completed_stages', 'مراحل المناسك المكتملة'),
                'note'  => strtr(__('perf_achieve_metric_completed_stages_desc', ':count مرحلة منسك تم إتمامها ميدانياً'), [':count' => (string)$completedStepsCount]),
                'icon'  => 'layers',
                'tint'  => 'teal',
            ],
            'verified_evidences' => [
                'count' => $verifiedEvidenceCount,
                'label' => __('perf_achieve_metric_verified_evidence', 'الأدلة المعتمدة'),
                'note'  => strtr(__('perf_achieve_metric_verified_evidence_desc', ':count توثيقاً مرئياً تم تدقيقه واعتماده'), [':count' => (string)$verifiedEvidenceCount]),
                'icon'  => 'camera',
                'tint'  => 'purple',
            ],
            'certificates_issued' => [
                'count' => $certificatesCount,
                'label' => __('perf_achieve_metric_certificates', 'الشهادات الصادرة'),
                'note'  => strtr(__('perf_achieve_metric_certificates_desc', ':count شهادة إتمام معتمدة وموثقة'), [':count' => (string)$certificatesCount]),
                'icon'  => 'award',
                'tint'  => 'amber',
            ],
        ];

        // 2. Fetch paginated completed Umrahs
        $completedData = $this->repository->getCompletedUmrahs($userId, $page, $perPage);

        // 3. Enrich items with certificate states and localized labels
        $enrichedItems = [];
        $locale = current_locale();

        foreach ($completedData['items'] as $item) {
            $hasCertificate = !empty($item['certificate_id']);
            $certNumber     = $item['certificate_number'] ?? null;
            $completedDate  = !empty($item['completed_at']) 
                ? date('Y-m-d', strtotime($item['completed_at'])) 
                : (!empty($item['assigned_at']) ? date('Y-m-d', strtotime($item['assigned_at'])) : '—');

            $certStatus = [
                'has_certificate'   => $hasCertificate,
                'certificate_id'    => $item['certificate_id'] ?? null,
                'certificate_number'=> $certNumber,
                'issued_at'         => !empty($item['certificate_issued_at']) ? date('Y-m-d', strtotime($item['certificate_issued_at'])) : null,
                'pdf_path'          => $item['certificate_pdf_path'] ?? null,
                'label'             => $hasCertificate 
                    ? __('perf_achieve_cert_available', 'الشهادة متاحة') 
                    : __('perf_achieve_cert_pending', 'بانتظار إصدار الشهادة'),
                'class'             => $hasCertificate ? 'perf-cert-badge-active' : 'perf-cert-badge-pending',
            ];

            $item['cert_status']    = $certStatus;
            $item['completed_date'] = $completedDate;
            $enrichedItems[] = $item;
        }

        return [
            'metrics'     => $metrics,
            'history'     => [
                'items'       => $enrichedItems,
                'total'       => $completedData['total'],
                'page'        => $completedData['page'],
                'per_page'    => $completedData['per_page'],
                'total_pages' => $completedData['total_pages'],
            ],
        ];
    }
}
