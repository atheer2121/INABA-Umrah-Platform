<?php
/**
 * INABA (إنابة) — Universal Authenticated Account Menu Component
 * 
 * FINAL CONTRACT:
 * - Visible Header Trigger: AVATAR ONLY (~40-44px desktop, ~38-42px mobile).
 *   NO full name, NO role, NO email, NO chevron.
 *   Circular with subtle INABA gold/emerald ring.
 * - Dropdown Menu Structure:
 *   1. Large centered avatar (~80px, gold border, same image as header).
 *   2. الملف الشخصي (Profile) -> current_user_profile_url()
 *   3. If inside a portal: العودة للموقع (Back to Website) -> public_home_url()
 *      If on public website: لوحة التحكم (Dashboard) -> current_user_dashboard_url()
 *   4. Divider
 *   5. تسجيل الخروج (Sign Out) -> POST to url('auth/logout.php') with CSRF token.
 *   NO full name, role, or email summary text inside dropdown.
 * - Mutual exclusion:
 *   Opening Account Menu closes Notification Bell dropdown.
 *   Opening Notification Bell closes Account Menu.
 */

if (!function_exists('auth_check') || !auth_check()) {
    return;
}

$avatarData = auth_user_avatar();
$isPublicSite = !empty($isPublicSiteContext);
$profileUrl = $portalProfileUrl ?? current_user_profile_url();
$dashboardUrl = current_user_dashboard_url();
$homeUrl = public_home_url();
?>
<div class="inaba-account-menu-wrapper" id="inabaAccountMenuWrapper">
  <!-- 1. Header Trigger: AVATAR ONLY -->
  <button type="button" 
          class="inaba-avatar-trigger-btn" 
          id="inabaAccountMenuTrigger" 
          aria-label="<?= e(__('account_menu_profile', 'الملف الشخصي')) ?>" 
          aria-haspopup="menu" 
          aria-expanded="false" 
          title="<?= e($avatarData['name']) ?>">
    <div class="inaba-avatar-ring" aria-hidden="true">
      <?php if ($avatarData['has_photo']): ?>
        <img src="<?= e($avatarData['photo_url']) ?>" alt="" class="inaba-avatar-img">
      <?php else: ?>
        <span class="inaba-avatar-initials"><?= e($avatarData['initials']) ?></span>
      <?php endif; ?>
    </div>
  </button>

  <!-- 2. Account Dropdown Menu -->
  <div class="inaba-account-dropdown-menu" id="inabaAccountDropdownMenu" role="menu" aria-label="<?= e(__('account_menu_profile', 'الملف الشخصي')) ?>">
    <!-- Large Centered Avatar Header (~80px) -->
    <div class="inaba-dropdown-avatar-header">
      <div class="inaba-dropdown-large-avatar" aria-hidden="true">
        <?php if ($avatarData['has_photo']): ?>
          <img src="<?= e($avatarData['photo_url']) ?>" alt="" class="inaba-dropdown-large-img">
        <?php else: ?>
          <span class="inaba-avatar-initials"><?= e($avatarData['initials']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <!-- Dropdown Actions -->
    <div class="inaba-dropdown-actions">
      <!-- 1. Profile Link -->
      <a href="<?= e($profileUrl) ?>" class="inaba-dropdown-item" role="menuitem">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span><?= e(__('account_menu_profile', 'الملف الشخصي')) ?></span>
      </a>

      <?php if ($isPublicSite): ?>
        <!-- 2. Dashboard Link (Public Website Only) -->
        <a href="<?= e($dashboardUrl) ?>" class="inaba-dropdown-item" role="menuitem">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span><?= e(__('account_menu_dashboard', 'لوحة التحكم')) ?></span>
        </a>
      <?php else: ?>
        <!-- 2. Back to Website Link (Portals) -->
        <a href="<?= e($homeUrl) ?>" class="inaba-dropdown-item" role="menuitem">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="2" y1="12" x2="22" y2="12"></line>
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
          </svg>
          <span><?= e(__('account_menu_back_website', 'العودة للموقع')) ?></span>
        </a>
      <?php endif; ?>

      <div class="inaba-dropdown-divider" role="separator"></div>

      <!-- 3. Secure POST Logout Form -->
      <form method="POST" action="<?= url('auth/logout.php') ?>" style="margin: 0;">
        <?= csrf_field() ?>
        <button type="submit" class="inaba-dropdown-item inaba-logout-item" role="menuitem">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span><?= e(__('account_menu_logout', 'تسجيل الخروج')) ?></span>
        </button>
      </form>
    </div>
  </div>
</div>

<script>
(function() {
  var trigger = document.getElementById('inabaAccountMenuTrigger');
  var menu = document.getElementById('inabaAccountDropdownMenu');
  var wrapper = document.getElementById('inabaAccountMenuWrapper');
  if (!trigger || !menu || !wrapper) return;

  function closeAccountMenu() {
    menu.classList.remove('show');
    trigger.setAttribute('aria-expanded', 'false');
  }

  function openAccountMenu() {
    // Coexistence: Close open notification bell menu
    var notifMenu = document.getElementById('headerNotifMenu');
    var notifTrigger = document.getElementById('headerNotifTrigger');
    if (notifMenu && notifMenu.classList.contains('show')) {
      notifMenu.classList.remove('show');
      if (notifTrigger) notifTrigger.setAttribute('aria-expanded', 'false');
    }

    // Close any open language menus
    var langMenus = [
      document.getElementById('adminLangDropdownMenu'),
      document.getElementById('langDropdownMenu'),
      document.getElementById('reqLangDropdownMenu'),
      document.getElementById('perfLangDropdownMenu')
    ];
    langMenus.forEach(function(lm) {
      if (lm && lm.classList.contains('show')) lm.classList.remove('show');
    });

    menu.classList.add('show');
    trigger.setAttribute('aria-expanded', 'true');
  }

  trigger.addEventListener('click', function(e) {
    e.stopPropagation();
    if (menu.classList.contains('show')) {
      closeAccountMenu();
    } else {
      openAccountMenu();
    }
  });

  document.addEventListener('click', function(e) {
    if (!wrapper.contains(e.target)) {
      closeAccountMenu();
    }
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      closeAccountMenu();
    }
  });

  // If notification bell is clicked, close this account menu
  var notifBtn = document.getElementById('headerNotifTrigger');
  if (notifBtn) {
    notifBtn.addEventListener('click', function() {
      closeAccountMenu();
    });
  }
})();
</script>
