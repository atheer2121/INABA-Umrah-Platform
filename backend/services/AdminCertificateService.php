<?php
/**
 * INABA (إنابة) — Admin Certificate Service
 * Orchestrates business logic, filter sanitization, whitelisting,
 * metric aggregation, and read-only certificate detail retrieval.
 */

class AdminCertificateService
{
    private AdminCertificateRepository $repository;

    public function __construct(?AdminCertificateRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminCertificateRepository();
    }

    /**
     * Determine if a native server-side PDF generator library is installed and available.
     * Canonical PDF engine for INABA R9 is modern mPDF 8.x (\Mpdf\Mpdf).
     *
     * @return bool
     */
    public static function isPdfGeneratorAvailable(): bool
    {
        return class_exists(\Mpdf\Mpdf::class);
    }

    /**
     * Determine if a QR matrix image generator library is installed and available.
     *
     * @return bool
     */
    public static function isQrGeneratorAvailable(): bool
    {
        return class_exists('Endroid\QrCode\QrCode') || class_exists('BaconQrCode\Writer');
    }

    /**
     * Generate genuine server-side PDF completion certificate artifact using modern mPDF 8.x.
     * Stores relative path in website/uploads/certificates/ with random unguessable filename.
     * Uses protected non-public temp directory for working files.
     *
     * @param array $certData
     * @return array ['success' => bool, 'relative_path' => ?string, 'absolute_path' => ?string, 'filename' => ?string, 'error' => ?string]
     */
    public function generatePdfCertificate(array $certData): array
    {
        if (!self::isPdfGeneratorAvailable()) {
            return [
                'success' => false,
                'error'   => 'Canonical PDF engine (\Mpdf\Mpdf) is not available on this server.',
            ];
        }

        $uploadDir = uploads_path('certificates');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        // Configure protected non-public temp directory for mPDF working files
        $tempDir = dirname(__DIR__) . '/temp/mpdf';
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $filename = 'cert_' . bin2hex(random_bytes(16)) . '.pdf';
        $absolutePath = $uploadDir . '/' . $filename;
        $relativePath = 'uploads/certificates/' . $filename;

        $html = $this->buildCertificateHtml($certData);

        $prevErrorLevel = error_reporting();
        error_reporting($prevErrorLevel & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode'             => 'utf-8',
                'format'           => 'A4',
                'margin_left'      => 10,
                'margin_right'     => 10,
                'margin_top'       => 10,
                'margin_bottom'    => 10,
                'autoScriptToLang' => true,
                'autoLangToFont'   => true,
                'tempDir'          => $tempDir,
            ]);

            $mpdf->setAutoTopMargin = false;
            $mpdf->setAutoBottomMargin = false;
            $mpdf->SetHTMLHeader('');
            $mpdf->SetHTMLFooter('');

            $mpdf->WriteHTML($html);
            $mpdf->Output($absolutePath, \Mpdf\Output\Destination::FILE);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => 'mPDF generation error: ' . $e->getMessage(),
            ];
        } finally {
            error_reporting($prevErrorLevel);
        }

        if (!is_file($absolutePath) || filesize($absolutePath) === 0) {
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
            return [
                'success' => false,
                'error'   => 'Generated PDF file is missing or empty.',
            ];
        }

        return [
            'success'       => true,
            'relative_path' => $relativePath,
            'absolute_path' => $absolutePath,
            'filename'      => $filename,
        ];
    }

    /**
     * Build rich bilingual HTML layout for mPDF rendering in A4 Portrait format.
     * Safe fields only: No PII, no reviewer internal ID, no performer contact info, no GPS.
     *
     * @param array $certData
     * @return string
     */
    public function buildCertificateHtml(array $certData): string
    {
        $certNumber = htmlspecialchars((string)($certData['certificate_number'] ?? ''), ENT_QUOTES, 'UTF-8');
        $reqNumber = htmlspecialchars((string)($certData['request_number'] ?? ''), ENT_QUOTES, 'UTF-8');
        $beneficiaryName = htmlspecialchars((string)($certData['beneficiary_name'] ?? '—'), ENT_QUOTES, 'UTF-8');
        $completionDate = htmlspecialchars((string)($certData['completion_date'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8');
        $issuedAt = htmlspecialchars((string)($certData['issued_at'] ?? date('Y-m-d H:i:s')), ENT_QUOTES, 'UTF-8');
        $verificationHash = htmlspecialchars((string)($certData['verification_hash'] ?? ''), ENT_QUOTES, 'UTF-8');
        $verificationUrl = htmlspecialchars((string)($certData['verification_url'] ?? ''), ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page {
    margin-top: 10mm;
    margin-bottom: 10mm;
    margin-left: 10mm;
    margin-right: 10mm;
    header: html_blank;
    footer: html_blank;
  }
  body {
    font-family: sans-serif;
    color: #1e293b;
    margin: 0;
    padding: 0;
  }
  .cert-wrapper {
    border: 6px double #C59B27;
    padding: 12px;
    background-color: #ffffff;
    box-sizing: border-box;
  }
  .cert-inner-frame {
    border: 1.5px solid #0E4D34;
    padding: 16px 20px;
    background: #ffffff;
    text-align: center;
  }
  .bismillah {
    font-size: 15px;
    color: #0E4D34;
    font-weight: bold;
    margin-bottom: 4px;
    text-align: center;
  }
  .platform-brand {
    font-size: 11px;
    font-weight: bold;
    color: #8C6D15;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
    text-align: center;
  }
  .brand-divider {
    height: 2px;
    width: 120px;
    background-color: #C59B27;
    margin: 0 auto 10px auto;
  }
  .title-ar {
    font-size: 22px;
    font-weight: bold;
    color: #0E4D34;
    margin: 2px 0 2px 0;
    text-align: center;
  }
  .title-en {
    font-size: 10.5px;
    font-weight: bold;
    color: #8C6D15;
    letter-spacing: 1.5px;
    margin: 0 0 10px 0;
    text-align: center;
  }
  .cert-num-badge {
    background-color: #FAF6EB;
    border: 1px solid #C59B27;
    color: #8C6D15;
    font-size: 11px;
    font-weight: bold;
    padding: 3px 14px;
    display: inline-block;
    border-radius: 4px;
    direction: ltr;
    margin-bottom: 10px;
  }
  .statement-ar {
    font-size: 12px;
    line-height: 1.7;
    color: #1e293b;
    margin: 6px 12px 10px 12px;
    direction: rtl;
    text-align: center;
  }
  .beneficiary-box {
    background-color: #FAF6EB;
    border: 2px solid #C59B27;
    border-radius: 6px;
    padding: 10px 16px;
    margin: 6px auto 10px auto;
    max-width: 500px;
    text-align: center;
  }
  .beneficiary-name {
    font-size: 20px;
    font-weight: bold;
    color: #0E4D34;
  }
  .beneficiary-label {
    font-size: 9.5px;
    color: #8C6D15;
    font-weight: bold;
    margin-top: 3px;
  }
  .statement-en {
    font-size: 10px;
    line-height: 1.45;
    color: #475569;
    margin: 0 12px 12px 12px;
    direction: ltr;
    text-align: center;
  }
  .meta-table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0 14px 0;
  }
  .meta-cell {
    width: 50%;
    padding: 7px 10px;
    text-align: center;
    border: 1px solid #e2e8f0;
    background: #ffffff;
  }
  .meta-cell-label {
    font-size: 9px;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 2px;
  }
  .meta-cell-val {
    font-size: 11.5px;
    font-weight: bold;
    color: #0E4D34;
    direction: ltr;
  }
  .footer-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed #C59B27;
  }
  .seal-cell {
    width: 26%;
    text-align: center;
    vertical-align: middle;
  }
  .seal-circle {
    border: 2px dashed #C59B27;
    border-radius: 36px;
    width: 72px;
    height: 72px;
    margin: 0 auto;
    padding-top: 12px;
    color: #0E4D34;
    background: #FAF6EB;
    box-sizing: border-box;
  }
  .seal-top {
    font-size: 8px;
    font-weight: bold;
    color: #8C6D15;
  }
  .seal-mid {
    font-size: 8.5px;
    font-weight: bold;
    color: #0E4D34;
    margin: 2px 0;
  }
  .seal-bot {
    font-size: 6.5px;
    font-weight: bold;
    color: #8C6D15;
    letter-spacing: 0.5px;
  }
  .verify-cell {
    width: 74%;
    text-align: right;
    vertical-align: middle;
    padding-right: 12px;
    direction: rtl;
  }
  .verify-title {
    font-size: 9.5px;
    font-weight: bold;
    color: #0E4D34;
    margin-bottom: 3px;
  }
  .token-container {
    margin: 3px 0;
  }
  .token-box {
    font-family: monospace;
    font-size: 7.5px;
    color: #0f172a;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    padding: 4px 6px;
    border-radius: 3px;
    direction: ltr;
    display: block;
    word-break: break-all;
    word-wrap: break-word;
  }
  .legal-note {
    font-size: 7.5px;
    color: #64748b;
    margin-top: 3px;
    line-height: 1.35;
  }
</style>
</head>
<body>
<div class="cert-wrapper">
  <div class="cert-inner-frame">
    
    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</div>
    <div class="platform-brand">مَنَصَّةُ إِنابَة الرَّقْمِيَّة — INABA DIGITAL PLATFORM</div>
    <div class="brand-divider"></div>
    
    <div class="title-ar">شَهَادَةُ إِتْمَامِ مَنَاسِكِ عُمْرَةٍ بِالإِنَابَة</div>
    <div class="title-en">CERTIFICATE OF UMRAH BY PROXY COMPLETION</div>
    
    <div class="cert-num-badge">' . $certNumber . '</div>

    <div class="statement-ar">
      تَشْهَدُ مَنَصَّةُ إِنابَة الرَّقْمِيَّة بِأَنَّ المَنَاسِكَ المَيْدَانِيَّةَ لِعُمْرَةِ الإِنَابَةِ قَدْ تَمَّ أَدَاؤُهَا كَامِلَةً بِمَرَاحِلِهَا الشَّرْعِيَّةِ المُعْتَمَدَةِ (الإِحْرَام، الطَّوَاف، السَّعْي، الحَلْق أَو التَّقْصِير) وَفْقَ الضَّوَابِطِ وَالأَحْكَامِ الشَّرْعِيَّةِ المَرْعِيَّةِ عَنِ المُسْتَفِيدِ المَذْكُورِ أَدْنَاه:
    </div>

    <div class="beneficiary-box">
      <div class="beneficiary-name">' . $beneficiaryName . '</div>
      <div class="beneficiary-label">المُسْتَفِيدُ مِنَ العُمْرَةِ المُبَارَكَةِ / Beneficiary Name</div>
    </div>

    <div class="statement-en">
      INABA Digital Platform certifies that the Umrah by proxy rituals have been faithfully completed and documented on the ground across all canonical stages (Ihram, Tawaf, Sa\'i, and Halq/Taqsir) on behalf of the aforementioned beneficiary.
    </div>

    <table class="meta-table">
      <tr>
        <td class="meta-cell">
          <div class="meta-cell-label">رقم الطلب / Request Number</div>
          <div class="meta-cell-val">' . $reqNumber . '</div>
        </td>
        <td class="meta-cell">
          <div class="meta-cell-label">رقم الشهادة / Certificate Number</div>
          <div class="meta-cell-val">' . $certNumber . '</div>
        </td>
      </tr>
      <tr>
        <td class="meta-cell">
          <div class="meta-cell-label">تاريخ الإتمام الميداني / Completion Date</div>
          <div class="meta-cell-val">' . $completionDate . '</div>
        </td>
        <td class="meta-cell">
          <div class="meta-cell-label">تاريخ اعتماد الوثيقة / Issued Date</div>
          <div class="meta-cell-val">' . substr($issuedAt, 0, 10) . '</div>
        </td>
      </tr>
    </table>

    <table class="footer-table">
      <tr>
        <td class="seal-cell">
          <div class="seal-circle">
            <div class="seal-top">مَنَصَّة إِنابَة</div>
            <div class="seal-mid">مُعْتَمَد ومُوَثَّق</div>
            <div class="seal-bot">PLATFORM VERIFIED</div>
          </div>
        </td>
        <td class="verify-cell">
          <div class="verify-title">التحقق الرقمي الرسمي والاعتماد / Official Platform Verification</div>
          <div class="token-container">
            <div class="token-box">' . $verificationHash . '</div>
          </div>
          <div class="legal-note">
            وثيقة رقمية معتمدة صادرة إلكترونياً عن منصة إنابة الرقمية لتوثيق مناسك العمرة بالإنابة. يمكن التحقق الفوري من صحة هذه الوثيقة وتفاصيلها الميدانية عبر بوابة التحقق الإلكترونية لمنصة إنابة باستخدام رمز التحقق أعلاه.
          </div>
        </td>
      </tr>
    </table>

  </div>
</div>
</body>
</html>';
    }


    /**
     * Retrieve complete overview for certificates list page:
     * real summary metrics, issuers filter list, and paginated certificates.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getCertificatesOverview(array $filters, int $page = 1, int $perPage = 20): array
    {
        // 1. Sanitize & Whitelist Filters
        $sanitizedFilters = [
            'q'              => trim((string)($filters['q'] ?? '')),
            'date'           => $this->whitelistDateFilter((string)($filters['date'] ?? '')),
            'issuer'         => trim((string)($filters['issuer'] ?? '')),
            'request_status' => $this->whitelistRequestStatusFilter((string)($filters['request_status'] ?? '')),
            'sort'           => $this->whitelistSortFilter((string)($filters['sort'] ?? 'newest')),
        ];

        // 2. Validate Pagination
        $page = max(1, (int)$page);
        $perPage = in_array((int)$perPage, [10, 20, 50], true) ? (int)$perPage : 20;

        // 3. Retrieve Data
        $metrics = $this->repository->getSummaryMetrics();
        $issuers = $this->repository->getIssuersFilterList();
        $pagination = $this->repository->getPaginatedCertificates($sanitizedFilters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'issuers'    => $issuers,
            'pagination' => $pagination,
            'filters'    => $sanitizedFilters,
        ];
    }

    /**
     * Retrieve full certificate details by ID.
     *
     * @param int $id
     * @return array|null
     */
    public function getCertificateDetails(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->getCertificateDetails($id);
    }

    /**
     * Retrieve certificate by public verification token or certificate number.
     *
     * @param string $token
     * @return array|null
     */
    public function getCertificateByToken(string $token): ?array
    {
        return $this->repository->getCertificateByToken($token);
    }

    /**
     * Retrieve certificate for authenticated requester ownership check.
     *
     * @param int $certificateId
     * @param int $requesterId
     * @return array|null
     */
    public function getCertificateForRequester(int $certificateId, int $requesterId): ?array
    {
        return $this->repository->getCertificateForRequester($certificateId, $requesterId);
    }

    /**
     * Retrieve certificate by request ID for authenticated requester.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array|null
     */
    public function getCertificateByRequestIdForRequester(int $requestId, int $requesterId): ?array
    {
        return $this->repository->getCertificateByRequestIdForRequester($requestId, $requesterId);
    }


    /**
     * Whitelist date filter values.
     *
     * @param string $val
     * @return string
     */
    private function whitelistDateFilter(string $val): string
    {
        $allowed = ['today', 'last_7_days', 'last_30_days', 'this_month'];
        return in_array($val, $allowed, true) ? $val : '';
    }

    /**
     * Whitelist request status filter values based on canonical schema ENUM.
     *
     * @param string $val
     * @return string
     */
    private function whitelistRequestStatusFilter(string $val): string
    {
        $allowed = [
            'new',
            'under_review',
            'approved',
            'rejected',
            'needs_update',
            'performer_assigned',
            'in_progress',
            'documentation_review',
            'completed',
            'cancelled'
        ];
        return in_array($val, $allowed, true) ? $val : '';
    }

    /**
     * Whitelist sorting values.
     *
     * @param string $val
     * @return string
     */
    private function whitelistSortFilter(string $val): string
    {
        $allowed = ['newest', 'oldest', 'cert_num_asc', 'cert_num_desc'];
        return in_array($val, $allowed, true) ? $val : 'newest';
    }
}
