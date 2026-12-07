<?php
/**
 * INABA (إنابة) — Requester Secure Certificate Access & Print View
 * Phase R9: Secure Requester Access + Printable Electronic Completion Certificate
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce authenticated Requester
RequireRole::handle(['requester']);

$currentRequesterId = (int)(Auth::id() ?? 0);
$certId = (int)($_GET['id'] ?? 0);
$requestId = (int)($_GET['request_id'] ?? 0);

$certService = new AdminCertificateService();

if ($certId > 0) {
    $cert = $certService->getCertificateForRequester($certId, $currentRequesterId);
} elseif ($requestId > 0) {
    $cert = $certService->getCertificateByRequestIdForRequester($requestId, $currentRequesterId);
} else {
    $cert = null;
}

if (!$cert || ($cert['request_status'] ?? '') !== 'completed') {
    http_response_code(404);
    $locale = current_locale();
    $dir = current_direction();
    ?>
    <!DOCTYPE html>
    <html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
    <head>
      <meta charset="UTF-8">
      <title><?= e(__('req_cert_not_found', 'الشهادة غير متوفرة')) ?> — <?= e(__('app_name')) ?></title>
      <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
      <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
      <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
      <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
      <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
    </head>
    <body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background:var(--bg-main, #f8fafc); font-family:var(--font-family, sans-serif); margin:0;">
      <div style="text-align:center; max-width:480px; padding:2rem; background:#fff; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.06);">
        <div style="font-size:3rem; margin-bottom:1rem;">⚠️</div>
        <h2 style="color:var(--primary, #0E4D34); margin-bottom:0.5rem; font-size:1.35rem;"><?= e(__('req_cert_not_found', 'الشهادة غير متوفرة')) ?></h2>
        <p style="color:var(--text-secondary, #64748b); font-size:0.92rem; line-height:1.6; margin-bottom:1.5rem;">
          <?= e(__('req_cert_not_found_desc', 'لم تصدر شهادة إتمام رسمية لهذا الطلب بعد أو ليس لديك صلاحية الوصول إليها.')) ?>
        </p>
        <a href="<?= url('requester/index.php') ?>" class="btn btn-primary btn-md">
          <?= e(__('nav_dashboard', 'العودة للوحة التحكم')) ?>
        </a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Check if physical PDF file exists on disk and download requested
$isDownload = isset($_GET['download']) && $_GET['download'] === '1';
if ($isDownload) {
    $pdfRelativePath = $cert['certificate_pdf_path'] ?? '';
    $allowedBaseDir = realpath(__DIR__ . '/../uploads/certificates');
    $fullPath = $pdfRelativePath ? realpath(__DIR__ . '/../' . $pdfRelativePath) : false;

    if (
        $allowedBaseDir &&
        $fullPath &&
        str_starts_with($fullPath, $allowedBaseDir . DIRECTORY_SEPARATOR) &&
        is_file($fullPath) &&
        filesize($fullPath) > 0
    ) {
        $safeCertNumber = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)($cert['certificate_number'] ?? 'INABA_CERT'));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="certificate_' . $safeCertNumber . '.pdf"');
        header('Content-Length: ' . filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Pragma: no-cache');
        readfile($fullPath);
        exit;
    } else {
        // Physical PDF artifact does not exist on disk
        header('Location: ' . url('requester/certificate.php?request_id=' . (int)$cert['request_id']));
        exit;
    }
}

// Determine if genuine physical PDF artifact is present on filesystem
$hasPhysicalPdf = false;
if (!empty($cert['certificate_pdf_path'])) {
    $allowedBaseDir = realpath(__DIR__ . '/../uploads/certificates');
    $checkPath = realpath(__DIR__ . '/../' . $cert['certificate_pdf_path']);
    if (
        $allowedBaseDir &&
        $checkPath &&
        str_starts_with($checkPath, $allowedBaseDir . DIRECTORY_SEPARATOR) &&
        is_file($checkPath) &&
        filesize($checkPath) > 0
    ) {
        $hasPhysicalPdf = true;
    }
}


// Render Printable Electronic Certificate View
$locale = current_locale();
$dir = current_direction();
$verifyUrl = url('verify-certificate.php?token=' . urlencode($cert['verification_hash_qr']));
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(__('req_cert_title', 'شهادة إتمام العمرة')) ?> — <?= e($cert['certificate_number']) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  
  <style>
    :root {
      --cert-gold: #C59B27;
      --cert-gold-dark: #8C6D15;
      --cert-gold-subtle: #FAF6EB;
      --cert-green: #0E4D34;
      --cert-green-dark: #072B1D;
      --cert-text: #1E293B;
    }

    body {
      background: #F1F5F9;
      margin: 0;
      padding: 2rem 1rem;
      font-family: 'Cairo', sans-serif;
      color: var(--cert-text);
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 100vh;
    }

    /* Professional Certificate Action Toolbar Card */
    .cert-toolbar-card {
      width: 100%;
      max-width: 860px;
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2E8F0);
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
      padding: 0.75rem 1.25rem;
      margin-bottom: 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.75rem;
      box-sizing: border-box;
    }

    .cert-toolbar-nav {
      display: flex;
      align-items: center;
    }

    .cert-toolbar-actions {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .cert-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 42px;
      height: 42px;
      padding: 0;
      border-radius: 10px;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      font-family: inherit;
      border: 1px solid transparent;
      line-height: 1;
      box-sizing: border-box;
      position: relative;
    }

    /* Back: Secondary Outlined */
    .cert-btn-back {
      background: transparent;
      border-color: var(--border-color, #CBD5E1);
      color: var(--text-secondary, #475569);
    }
    .cert-btn-back:hover {
      background: var(--bg-hover, #F8FAFC);
      color: var(--text-main, #0F172A);
      border-color: #94A3B8;
    }

    /* Public Verification: Secondary Outlined Emerald */
    .cert-btn-verify {
      background: transparent;
      border-color: #0E4D34;
      color: #0E4D34;
    }
    .cert-btn-verify:hover {
      background: #F0FDF4;
      border-color: #072B1D;
      color: #072B1D;
    }

    /* Download Official PDF: PRIMARY EMERALD / GOLD ACCENT */
    .cert-btn-download {
      background: linear-gradient(135deg, #0E4D34 0%, #15803D 100%);
      color: #FFFFFF !important;
      border: 1px solid #072B1D;
      box-shadow: 0 2px 6px rgba(14, 77, 52, 0.25);
    }
    .cert-btn-download:hover {
      background: linear-gradient(135deg, #072B1D 0%, #0E4D34 100%);
      box-shadow: 0 4px 12px rgba(14, 77, 52, 0.35);
      color: #FFFFFF !important;
      transform: translateY(-1px);
    }

    /* Print Browser: Secondary Gold */
    .cert-btn-print {
      background: var(--cert-gold-subtle, #FAF6EB);
      color: var(--cert-gold-dark, #8C6D15);
      border-color: var(--cert-gold, #C59B27);
    }
    .cert-btn-print:hover {
      background: #F5ECCE;
      color: #6E530A;
      border-color: #8C6D15;
    }

    /* Dark Mode Adaptations */
    [data-theme="dark"] body {
      background: #0B1310;
      color: #E2E8F0;
    }
    [data-theme="dark"] .cert-toolbar-card {
      background: #14201B;
      border-color: #23372F;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
    }
    [data-theme="dark"] .cert-btn-back {
      border-color: #2D443B;
      color: #CBD5E1;
    }
    [data-theme="dark"] .cert-btn-back:hover {
      background: #1B2B24;
      color: #FFFFFF;
    }
    [data-theme="dark"] .cert-btn-verify {
      border-color: #22C55E;
      color: #86EFAC;
    }
    [data-theme="dark"] .cert-btn-verify:hover {
      background: rgba(34, 197, 94, 0.12);
      color: #BBF7D0;
    }
    [data-theme="dark"] .cert-btn-print {
      background: #252219;
      color: #FDE047;
      border-color: #A16207;
    }
    [data-theme="dark"] .cert-btn-print:hover {
      background: #36301C;
    }

    /* Responsive Breakdown */
    @media (max-width: 768px) {
      .cert-toolbar-card {
        padding: 0.85rem;
      }
      .cert-toolbar-actions {
        width: 100%;
        justify-content: flex-start;
      }
    }

    @media (max-width: 480px) {
      .cert-toolbar-card {
        padding: 0.65rem 0.85rem;
        gap: 0.5rem;
      }
      .cert-toolbar-nav {
        flex-shrink: 0;
      }
      .cert-toolbar-actions {
        display: flex;
        align-items: center;
        gap: 0.5rem;
      }
      .cert-btn {
        width: 40px;
        height: 40px;
      }
    }

    .cert-canvas {
      width: 100%;
      max-width: 860px;
      background: #FFFFFF;
      border: 12px double var(--cert-gold);
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
      padding: 3.5rem 3rem;
      position: relative;
      box-sizing: border-box;
      background-image: radial-gradient(circle at center, rgba(197, 155, 39, 0.03) 0%, transparent 70%);
    }

    .cert-corner-ornament {
      position: absolute;
      width: 44px;
      height: 44px;
      border: 3px solid var(--cert-gold);
    }
    .cert-top-left { top: 12px; left: 12px; border-right: none; border-bottom: none; }
    .cert-top-right { top: 12px; right: 12px; border-left: none; border-bottom: none; }
    .cert-bottom-left { bottom: 12px; left: 12px; border-right: none; border-top: none; }
    .cert-bottom-right { bottom: 12px; right: 12px; border-left: none; border-top: none; }

    .cert-header {
      text-align: center;
      margin-bottom: 2rem;
    }

    .cert-bismillah {
      font-family: 'Amiri', serif;
      font-size: 1.65rem;
      color: var(--cert-green);
      margin-bottom: 0.75rem;
    }

    .cert-logo-title {
      font-size: 1.35rem;
      font-weight: 800;
      color: var(--cert-gold);
      letter-spacing: 1px;
      margin-bottom: 0.5rem;
    }

    .cert-main-title {
      font-size: 2rem;
      font-weight: 900;
      color: var(--cert-green);
      margin: 0.5rem 0;
      line-height: 1.3;
    }

    .cert-subtitle {
      font-size: 1rem;
      color: #64748B;
      font-weight: 600;
    }

    .cert-number-badge {
      display: inline-block;
      font-family: monospace;
      font-size: 1rem;
      font-weight: 700;
      color: var(--cert-gold-dark);
      background: var(--cert-gold-subtle);
      border: 1px solid var(--cert-gold);
      padding: 0.35rem 1rem;
      border-radius: 999px;
      margin-top: 0.75rem;
      direction: ltr;
    }

    .cert-body {
      text-align: center;
      font-size: 1.15rem;
      line-height: 2.1;
      margin: 2.5rem 0;
      color: #334155;
    }

    .cert-beneficiary-highlight {
      font-size: 1.55rem;
      font-weight: 800;
      color: var(--cert-green);
      display: block;
      margin: 0.75rem 0;
      font-family: 'Amiri', serif;
    }

    .cert-meta-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
      margin-top: 3rem;
      padding-top: 2rem;
      border-top: 1px dashed #CBD5E1;
    }

    .cert-meta-item {
      text-align: center;
    }

    .cert-meta-label {
      font-size: 0.82rem;
      color: #64748B;
      margin-bottom: 0.35rem;
      font-weight: 600;
    }

    .cert-meta-value {
      font-size: 0.98rem;
      font-weight: 700;
      color: var(--cert-text);
    }

    .cert-seal-box {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .cert-seal {
      width: 84px;
      height: 84px;
      border-radius: 50%;
      border: 3px dashed var(--cert-gold);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: var(--cert-gold-subtle);
      color: var(--cert-gold-dark);
      font-size: 0.75rem;
      font-weight: 800;
      line-height: 1.3;
      text-align: center;
    }

    .cert-qr-box {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.35rem;
    }

    .cert-qr-seal {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: var(--cert-gold-subtle);
      border: 1.5px solid var(--cert-gold);
      margin-bottom: 0.2rem;
    }

    .cert-qr-token {
      font-family: monospace;
      font-size: 0.7rem;
      color: #64748B;
      word-break: break-all;
      max-width: 220px;
      direction: ltr;
    }

    @media print {
      body {
        background: #FFFFFF !important;
        padding: 0 !important;
      }
      .cert-toolbar-card {
        display: none !important;
      }
      .cert-canvas {
        box-shadow: none !important;
        border-radius: 0 !important;
        max-width: 100% !important;
        padding: 2.5rem 2rem !important;
      }
    }
  </style>
</head>
<body>

  <!-- Screen Professional Action Toolbar -->
  <header class="cert-toolbar-card" aria-label="<?= e(__('cert_toolbar_label', 'شريط إجراءات الشهادة')) ?>">
    <div class="cert-toolbar-nav">
      <!-- 1. Back to Request Details (Icon Only) -->
      <a href="<?= url('requester/request-details.php?id=' . (int)$cert['request_id']) ?>" 
         class="cert-btn cert-btn-back" 
         title="<?= e(__('req_cert_back_to_request', 'العودة لتفاصيل الطلب')) ?>" 
         aria-label="<?= e(__('req_cert_back_to_request', 'العودة لتفاصيل الطلب')) ?>">
        <svg class="cert-btn-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
        </svg>
      </a>
    </div>

    <div class="cert-toolbar-actions">
      <!-- 2. Public Verification Link (Icon Only) -->
      <a href="<?= e($verifyUrl) ?>" 
         target="_blank" 
         class="cert-btn cert-btn-verify" 
         rel="noopener noreferrer" 
         title="<?= e(__('req_cert_verify_online', 'التحقق الإلكتروني العام')) ?>" 
         aria-label="<?= e(__('req_cert_verify_online', 'التحقق الإلكتروني العام')) ?>">
        <svg class="cert-btn-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
          <polyline points="9 12 11 14 15 10"></polyline>
        </svg>
      </a>

      <!-- 3. Download Official PDF (Icon Only) -->
      <?php if ($hasPhysicalPdf): ?>
        <a href="<?= url('requester/certificate.php?request_id=' . (int)$cert['request_id'] . '&download=1') ?>" 
           class="cert-btn cert-btn-download" 
           title="<?= e(__('req_cert_btn_download_pdf', 'تحميل ملف PDF')) ?>" 
           aria-label="<?= e(__('req_cert_btn_download_pdf', 'تحميل ملف PDF')) ?>">
          <svg class="cert-btn-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
          </svg>
        </a>
      <?php endif; ?>

      <!-- 4. Print / Save via Browser (Icon Only) -->
      <button type="button" 
              class="cert-btn cert-btn-print" 
              onclick="window.print();" 
              title="<?= e(__('req_cert_btn_print_browser', 'طباعة / حفظ كـ PDF عبر المتصفح')) ?>" 
              aria-label="<?= e(__('req_cert_btn_print_browser', 'طباعة / حفظ كـ PDF عبر المتصفح')) ?>">
        <svg class="cert-btn-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="6 9 6 2 18 2 18 9"></polyline>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
          <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
      </button>
    </div>
  </header>

  <!-- Certificate Canvas -->
  <div class="cert-canvas" id="printableCertificate">
    <div class="cert-corner-ornament cert-top-left" aria-hidden="true"></div>
    <div class="cert-corner-ornament cert-top-right" aria-hidden="true"></div>
    <div class="cert-corner-ornament cert-bottom-left" aria-hidden="true"></div>
    <div class="cert-corner-ornament cert-bottom-right" aria-hidden="true"></div>

    <div class="cert-header">
      <div class="cert-bismillah">بِسْمِ اللَّـهِ الرَّحْمَـٰنِ الرَّحِيمِ</div>
      <div class="cert-logo-title">مَنَصَّةُ إِنابَة (INABA)</div>
      <h1 class="cert-main-title">شَهَادَةُ إِتْمَامِ عُمْرَةٍ بِالإِنَابَة</h1>
      <div class="cert-subtitle">Electronic Umrah Proxy Completion Certificate (Digital / Printable View)</div>
      <div class="cert-number-badge"><?= e($cert['certificate_number']) ?></div>

    </div>

    <div class="cert-body">
      تشهد منصة <strong>إنابة</strong> لخدمات العمرة بالإنابة بأنه قد تم بحمد الله وتوفيقه إتمام وأداء مناسك العمرة كاملة وموثقة وفق الهدي النبوي الشريف، عن:
      <span class="cert-beneficiary-highlight"><?= e($cert['beneficiary_name']) ?></span>
      بناءً على طلب الإنابة رقم (<strong dir="ltr"><?= e($cert['request_number']) ?></strong>) المقدم من:
      <strong><?= e($cert['requester_name']) ?></strong>،
      حيث تم استيفاء أركان الإحرام والطواف والسعي والتحلل الموثقة ميدانياً ومراجعتها وتدقيقها إدارياً.
    </div>

    <div class="cert-meta-grid">
      <div class="cert-meta-item">
        <div class="cert-meta-label">تاريخ إتمام المناسك</div>
        <div class="cert-meta-value"><?= e(!empty($cert['execution_completed_at']) ? format_date($cert['execution_completed_at'], 'Y/m/d') : format_date($cert['issued_at'], 'Y/m/d')) ?></div>
        <div class="cert-meta-label" style="margin-top:0.75rem;">تاريخ اعتماد الشهادة</div>
        <div class="cert-meta-value"><?= e(format_datetime($cert['issued_at'], 'Y/m/d H:i')) ?></div>
      </div>

      <div class="cert-meta-item cert-seal-box">
        <div class="cert-seal">
          <div>منصة إنابة</div>
          <div>معتمد وموثق</div>
          <div style="font-size:0.65rem;">VERIFIED</div>
        </div>
      </div>

      <div class="cert-meta-item cert-qr-box">
        <div class="cert-meta-label">التحقق الإلكتروني المعتمد</div>
        <div class="cert-qr-seal">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C59B27" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            <polyline points="9 12 11 14 15 10"></polyline>
          </svg>
        </div>
        <a href="<?= e($verifyUrl) ?>" target="_blank" style="font-size:0.75rem; color:var(--cert-gold-dark); font-weight:700; text-decoration:none;" rel="noopener noreferrer">
          تحقق من صحة الشهادة عبر المنصة
        </a>
        <div class="cert-qr-token"><?= e(substr($cert['verification_hash_qr'], 0, 16)) ?>...<?= e(substr($cert['verification_hash_qr'], -8)) ?></div>
      </div>
    </div>
  </div>

</body>
</html>
