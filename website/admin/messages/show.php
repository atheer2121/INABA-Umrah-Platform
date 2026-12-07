<?php
/**
 * INABA (إنابة) — Admin Message Details & Management
 * View, audit, track status, and manage incoming contact inquiries.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin Authorization Guard
RequireRole::handle('admin');

$currentAdminId = Auth::id() ?? 0;
$messageId = (int)($_GET['id'] ?? 0);

$messageService = new AdminContactMessageService();

// POST Action Handler (PRG Pattern + CSRF Guard)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.'));
        header('Location: ' . url('admin/messages/show.php?id=' . $messageId));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));

    if ($action === 'update_status') {
        $newStatus = trim((string)($_POST['status'] ?? ''));
        $notes = trim((string)($_POST['admin_notes'] ?? ''));

        $allowedStatuses = ['new', 'read', 'pending', 'processed'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            Session::flash('error', __('messages_err_invalid_status', 'الحالة المحددة غير صالحة.'));
            header('Location: ' . url('admin/messages/show.php?id=' . $messageId));
            exit;
        }

        $res = $messageService->changeStatus($messageId, $newStatus, $currentAdminId, $notes ?: null);
        if ($res['success']) {
            Session::flash('success', __('messages_status_update_success', 'تم تحديث حالة الرسالة وحفظ الملاحظات بنجاح.'));
        } else {
            Session::flash('error', $res['error'] ?? __('messages_status_update_failed', 'تعذر تحديث حالة الرسالة.'));
        }

        header('Location: ' . url('admin/messages/show.php?id=' . $messageId));
        exit;
    }
}

// Fetch Message Details (Marks 'new' message as 'read' automatically on viewing)
$message = $messageService->getMessageDetails($messageId, $currentAdminId, true);

// Flash Notifications
$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = $message ? ($message['message_number'] . ' — ' . __('admin_messages_title', 'صندوق الرسائل')) : __('admin_messages_title', 'صندوق الرسائل');
$topbarTitle = __('admin_messages_title', 'صندوق الرسائل');
$locale      = current_locale();
$dir         = current_direction();

/**
 * Helper for status badge styling classes
 */
function contact_msg_badge_class(string $status): string
{
    return match ($status) {
        'new'       => 'badge-info',
        'pending'   => 'badge-warning',
        'processed' => 'badge-success',
        default     => 'badge-secondary',
    };
}

/**
 * Helper for localized subject title
 */
function contact_msg_subject_name(string $subj): string
{
    $key1 = 'contact_subj_' . $subj;
    $translated1 = __($key1);
    if ($translated1 !== $key1) {
        return $translated1;
    }
    $key2 = 'contact_subject_' . $subj;
    $translated2 = __($key2);
    return ($translated2 !== $key2) ? $translated2 : $subj;
}

/**
 * Helper for localized status name
 */
function contact_msg_status_name(string $status): string
{
    $key1 = 'admin_msg_status_' . $status;
    $translated1 = __($key1);
    if ($translated1 !== $key1) {
        return $translated1;
    }
    $key2 = 'messages_status_' . $status;
    $translated2 = __($key2);
    return ($translated2 !== $key2) ? $translated2 : $status;
}
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('app_name')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">

  <!-- Prevent Theme Flash -->
  <script>
    (function() {
      try {
        var savedTheme = localStorage.getItem('inaba_theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        } else {
          document.documentElement.setAttribute('data-theme', 'light');
        }
      } catch (e) {}
    })();
  </script>

  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell">
  <!-- Shared Admin Sidebar -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- Breadcrumbs -->
      <nav class="admin-breadcrumb" aria-label="Breadcrumb" style="margin-bottom:1.25rem;">
        <ol class="admin-breadcrumb-list" style="display:flex; align-items:center; gap:0.5rem; list-style:none; padding:0; margin:0; font-size:0.875rem;">
          <li><a href="<?= url('admin/index.php') ?>" style="color:var(--admin-text-muted); text-decoration:none;"><?= e(__('admin_nav_dashboard', 'لوحة التحكم')) ?></a></li>
          <li style="color:var(--admin-text-muted);">/</li>
          <li><a href="<?= url('admin/messages/index.php') ?>" style="color:var(--admin-text-muted); text-decoration:none;"><?= e(__('admin_nav_messages', 'صندوق الرسائل')) ?></a></li>
          <li style="color:var(--admin-text-muted);">/</li>
          <li aria-current="page" style="color:var(--admin-text-main); font-weight:700;"><?= $message ? e($message['message_number']) : __('messages_not_found', 'غير موجودة') ?></li>
        </ol>
      </nav>

      <!-- Flash Notifications -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!$message): ?>
        <!-- Message Not Found State -->
        <div class="admin-empty-table-state admin-details-not-found" style="text-align:center; padding:3rem 1.5rem; background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb);">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color:var(--admin-text-muted); margin-bottom:1rem;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <h3 style="font-size:1.25rem; font-weight:700; margin-bottom:0.5rem;"><?= e(__('messages_not_found', 'الرسالة المطلوبة غير موجودة')) ?></h3>
          <p style="color:var(--admin-text-muted); margin-bottom:1.5rem;"><?= e(__('messages_not_found_desc', 'قد تكون الرسالة حذفت أو أن الرابط غير صحيح.')) ?></p>
          <a href="<?= url('admin/messages/index.php') ?>" class="btn btn-gold">
            <?= e(__('messages_back_to_inbox', 'العودة إلى صندوق الرسائل')) ?>
          </a>
        </div>
      <?php else: ?>
        <?php
          $statusBadge = contact_msg_badge_class($message['status']);
          $statusLabel = contact_msg_status_name($message['status']);
          $subjectLabel = contact_msg_subject_name($message['subject_category']);
          $initials = mb_substr(trim($message['full_name']), 0, 1, 'UTF-8');

          // Mailto parameters for direct email response
          $replySubject = 'Re: [' . $message['message_number'] . '] ' . $subjectLabel;
          $replyBody = "السلام عليكم ورحمة الله وبركاته،\nالأخ/الأخت " . $message['full_name'] . " المحترم/ة،\n\nإشارة إلى استفساركم الوارد عبر منصة إنابة برقم مرجعي (" . $message['message_number'] . ") بخصوص (" . $subjectLabel . "):\n\n";
          $mailtoUrl = 'mailto:' . rawurlencode($message['email']) . '?subject=' . rawurlencode($replySubject) . '&body=' . rawurlencode($replyBody);
        ?>

        <!-- Hero Card -->
        <section class="admin-details-hero-card" style="margin-bottom:1.5rem;">
          <div class="admin-details-hero-start" style="display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;">
            <div class="admin-user-avatar lg" aria-hidden="true" style="width:56px; height:56px; border-radius:50%; background:var(--admin-emerald-primary); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.5rem; font-weight:700; flex-shrink:0;">
              <span><?= e($initials) ?></span>
            </div>
            <div class="admin-details-hero-info" style="flex:1; min-width:260px;">
              <div class="admin-hero-title-row" style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.35rem;">
                <h2 class="admin-details-user-name" style="margin:0; font-size:1.35rem; font-weight:800; color:var(--admin-text-main);">
                  <?= e($message['full_name']) ?>
                </h2>
                <span class="badge <?= e($statusBadge) ?>">
                  <span class="admin-status-dot" aria-hidden="true"></span>
                  <?= e($statusLabel) ?>
                </span>
                <span class="admin-request-code" dir="ltr" style="font-weight:700; font-size:0.88rem;">
                  <?= e($message['message_number']) ?>
                </span>
              </div>
              <div class="admin-details-meta-row" style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; font-size:0.875rem; color:var(--admin-text-muted);">
                <span dir="ltr"><?= e($message['email']) ?></span>
                <span>•</span>
                <span><?= e(format_datetime($message['created_at'])) ?></span>
                <?php if (!empty($message['handled_by_name'])): ?>
                  <span>•</span>
                  <span><?= e(sprintf(__('messages_handled_by_info', 'المشرف المسؤول: %s'), $message['handled_by_name'])) ?></span>
                <?php endif; ?>
              </div>
            </div>
            <div style="display:flex; gap:0.5rem; align-items:center;">
              <a href="<?= url('admin/messages/index.php') ?>" class="btn btn-outline btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-inline-end:0.25rem;">
                  <line x1="19" y1="12" x2="5" y2="12"></line>
                  <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
                </svg>
                <span><?= e(__('messages_btn_back_to_list', 'العودة للقائمة')) ?></span>
              </a>
            </div>
          </div>
        </section>

        <!-- Two Columns Grid -->
        <div class="admin-details-grid" style="display:grid; grid-template-columns: 1fr 340px; gap:1.5rem; align-items:start;">

          <!-- Main Column: Message Content & Details -->
          <div style="display:flex; flex-direction:column; gap:1.5rem;">

            <!-- Message Body Card -->
            <div class="admin-details-card" style="background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb); padding:1.5rem;">
              <div class="admin-details-card-header" style="border-bottom:1px solid var(--admin-border-subtle, #f0f0f0); padding-bottom:1rem; margin-bottom:1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                  </svg>
                  <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--admin-text-main);">
                    <?= e(__('messages_card_content_title', 'نص الرسالة والاستفسار')) ?>
                  </h3>
                </div>
                <span class="badge badge-primary" style="font-size:0.82rem; padding:0.25rem 0.65rem;">
                  <?= e($subjectLabel) ?>
                </span>
              </div>

              <!-- Message Text -->
              <div class="message-content-box" style="background:var(--admin-bg-base, #f8fafc); border:1px solid var(--admin-border-subtle, #e2e8f0); border-radius:8px; padding:1.5rem; line-height:1.8; font-size:0.98rem; color:var(--admin-text-main); white-space:pre-wrap; word-break:break-word;">
                <?= nl2br(e($message['message'])) ?>
              </div>
            </div>

            <!-- Email Response Action Card -->
            <div class="admin-details-card" style="background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb); padding:1.5rem;">
              <div class="admin-details-card-header" style="border-bottom:1px solid var(--admin-border-subtle, #f0f0f0); padding-bottom:1rem; margin-bottom:1.25rem; display:flex; align-items:center; gap:0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                  <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--admin-text-main);">
                  <?= e(__('messages_email_action_title', 'التواصل مع المرسل عبر البريد الإلكتروني')) ?>
                </h3>
              </div>

              <p style="color:var(--admin-text-muted); font-size:0.88rem; line-height:1.6; margin-bottom:1.25rem;">
                <?= e(__('messages_email_action_desc', 'يمكنك فتح عميل البريد الإلكتروني الخاص بك للرد مباشرة على استفسار المرسل مع تضمين الرقم المرجعي تلقائياً في العنوان.')) ?>
              </p>

              <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
                <a href="<?= e($mailtoUrl) ?>" class="btn btn-gold" style="display:inline-flex; align-items:center; gap:0.5rem; text-decoration:none;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                  </svg>
                  <span><?= e(__('messages_btn_send_email', 'مراسلة عبر البريد الإلكتروني')) ?></span>
                </a>
                <span dir="ltr" style="font-size:0.85rem; color:var(--admin-text-muted); background:var(--admin-bg-base, #f8fafc); padding:0.4rem 0.75rem; border-radius:6px; border:1px solid var(--admin-border-subtle, #e2e8f0);">
                  <?= e($message['email']) ?>
                </span>
              </div>
            </div>

            <!-- Administrative Notes / Log Card -->
            <?php if (!empty($message['admin_notes'])): ?>
              <div class="admin-details-card" style="background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb); padding:1.5rem;">
                <div class="admin-details-card-header" style="border-bottom:1px solid var(--admin-border-subtle, #f0f0f0); padding-bottom:1rem; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                  </svg>
                  <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--admin-text-main);">
                    <?= e(__('messages_existing_notes_title', 'آخر الملاحظات الإدارية المسجلة')) ?>
                  </h3>
                </div>
                <div style="background:rgba(217, 119, 6, 0.04); border-inline-start:4px solid #d97706; padding:1rem; border-radius:4px; font-size:0.92rem; color:var(--admin-text-main); line-height:1.6;">
                  <?= nl2br(e($message['admin_notes'])) ?>
                  <?php if (!empty($message['handled_at'])): ?>
                    <div style="margin-top:0.5rem; font-size:0.78rem; color:var(--admin-text-muted);">
                      <?= e(sprintf(__('messages_recorded_at_info', 'تاريخ التسجيل: %s'), format_datetime($message['handled_at']))) ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

          </div>

          <!-- Sidebar Column: Metadata & Status Controls -->
          <div style="display:flex; flex-direction:column; gap:1.5rem;">

            <!-- Status Management Form -->
            <div class="admin-details-card" style="background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb); padding:1.5rem;">
              <div class="admin-details-card-header" style="border-bottom:1px solid var(--admin-border-subtle, #f0f0f0); padding-bottom:1rem; margin-bottom:1.25rem; display:flex; align-items:center; gap:0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--admin-text-main);">
                  <?= e(__('messages_form_update_status_title', 'إدارة حالة الرسالة')) ?>
                </h3>
              </div>

              <form method="POST" action="<?= url('admin/messages/show.php?id=' . (int)$message['id']) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="admin_action" value="update_status">

                <!-- Status Selector -->
                <div style="margin-bottom:1.25rem;">
                  <label for="messageStatusSelect" class="admin-filter-label" style="display:block; margin-bottom:0.4rem; font-weight:700;">
                    <?= e(__('messages_label_current_status', 'الحالة الحالية:')) ?>
                  </label>
                  <select id="messageStatusSelect" name="status" class="admin-select-control" style="width:100%;">
                    <option value="new" <?= $message['status'] === 'new' ? 'selected' : '' ?>><?= e(__('messages_status_new', 'جديدة (غير مقروءة)')) ?></option>
                    <option value="read" <?= $message['status'] === 'read' ? 'selected' : '' ?>><?= e(__('messages_status_read', 'مقروءة')) ?></option>
                    <option value="pending" <?= $message['status'] === 'pending' ? 'selected' : '' ?>><?= e(__('messages_status_pending', 'قيد المتابعة / تتطلب إجراء')) ?></option>
                    <option value="processed" <?= $message['status'] === 'processed' ? 'selected' : '' ?>><?= e(__('messages_status_processed', 'تمت المعالجة والإغلاق')) ?></option>
                  </select>
                </div>

                <!-- Admin Notes Textarea -->
                <div style="margin-bottom:1.25rem;">
                  <label for="adminNotesInput" class="admin-filter-label" style="display:block; margin-bottom:0.4rem; font-weight:700;">
                    <?= e(__('messages_label_admin_notes', 'ملاحظات المشرف / الإجراء المتخذ:')) ?>
                  </label>
                  <textarea id="adminNotesInput" name="admin_notes" rows="4" class="admin-input-control" style="width:100%; resize:vertical;" placeholder="<?= e(__('messages_placeholder_admin_notes', 'أدخل تفاصيل المتابعة أو الإجراء الداخلي...')) ?>"><?= e($message['admin_notes'] ?? '') ?></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-gold" style="width:100%; justify-content:center;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-inline-end:0.35rem;">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                  </svg>
                  <span><?= e(__('messages_btn_save_status', 'حفظ التحديث والملاحظات')) ?></span>
                </button>
              </form>
            </div>

            <!-- Sender Metadata Card -->
            <div class="admin-details-card" style="background:var(--admin-card-bg, #fff); border-radius:12px; border:1px solid var(--admin-card-border, #e5e7eb); padding:1.5rem;">
              <div class="admin-details-card-header" style="border-bottom:1px solid var(--admin-border-subtle, #f0f0f0); padding-bottom:1rem; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--admin-text-main);">
                  <?= e(__('messages_sender_metadata_title', 'بيانات المرسل والمصدر')) ?>
                </h3>
              </div>

              <dl class="admin-info-dl" style="display:flex; flex-direction:column; gap:0.75rem; margin:0;">
                <div class="admin-info-row" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--admin-border-subtle, #f8fafc); padding-bottom:0.5rem;">
                  <dt style="color:var(--admin-text-muted); font-size:0.85rem;"><?= e(__('messages_meta_account_type', 'نوع الحساب')) ?></dt>
                  <dd style="margin:0; font-weight:700; font-size:0.85rem;">
                    <?php if (!empty($message['user_id'])): ?>
                      <a href="<?= url('admin/users/show.php?id=' . (int)$message['user_id']) ?>" style="color:var(--admin-emerald-primary); text-decoration:none; display:inline-flex; align-items:center; gap:0.25rem;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        <span><?= e(__('messages_sender_registered', 'مستخدم مسجل')) ?> (#<?= (int)$message['user_id'] ?>)</span>
                      </a>
                    <?php else: ?>
                      <span class="badge badge-secondary"><?= e(__('messages_sender_guest', 'زائر غير مسجل')) ?></span>
                    <?php endif; ?>
                  </dd>
                </div>

                <div class="admin-info-row" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--admin-border-subtle, #f8fafc); padding-bottom:0.5rem;">
                  <dt style="color:var(--admin-text-muted); font-size:0.85rem;"><?= e(__('messages_meta_ip', 'عنوان IP')) ?></dt>
                  <dd style="margin:0; font-family:monospace; font-size:0.85rem;" dir="ltr"><?= e($message['ip_address'] ?? '127.0.0.1') ?></dd>
                </div>

                <div class="admin-info-row" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--admin-border-subtle, #f8fafc); padding-bottom:0.5rem;">
                  <dt style="color:var(--admin-text-muted); font-size:0.85rem;"><?= e(__('messages_meta_date', 'تاريخ الإرسال')) ?></dt>
                  <dd style="margin:0; font-size:0.85rem;" dir="ltr"><?= e(format_datetime($message['created_at'], 'Y-m-d H:i:s')) ?></dd>
                </div>

                <div class="admin-info-row" style="display:flex; justify-content:space-between; align-items:center;">
                  <dt style="color:var(--admin-text-muted); font-size:0.85rem;"><?= e(__('messages_meta_updated', 'آخر تحديث')) ?></dt>
                  <dd style="margin:0; font-size:0.85rem;" dir="ltr"><?= e(format_datetime($message['updated_at'], 'Y-m-d H:i:s')) ?></dd>
                </div>
              </dl>
            </div>

          </div>

        </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
