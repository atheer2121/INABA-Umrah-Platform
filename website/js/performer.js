/**
 * INABA (إنابة) — Performer Portal Client Logic
 * Handles drawer toggling, theme switching, dropdowns, and modal views.
 */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. Mobile Drawer Elements
  const mobileToggleBtn = document.getElementById('perfMobileToggleBtn');
  const drawerCloseBtn  = document.getElementById('perfDrawerCloseBtn');
  const sidebar         = document.getElementById('perfSidebar');
  const backdrop        = document.getElementById('perfDrawerBackdrop');

  function openDrawer() {
    if (sidebar) sidebar.classList.add('active');
    if (backdrop) backdrop.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('active');
    if (backdrop) backdrop.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (mobileToggleBtn) {
    mobileToggleBtn.addEventListener('click', openDrawer);
  }

  if (drawerCloseBtn) {
    drawerCloseBtn.addEventListener('click', closeDrawer);
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeDrawer);
  }

  // 2. Profile Dropdown Elements
  const profileTrigger = document.getElementById('perfProfileTrigger');
  const profileDropdown = document.getElementById('perfProfileDropdown');

  if (profileTrigger && profileDropdown) {
    profileTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      profileDropdown.classList.toggle('active');
    });

    document.addEventListener('click', function (e) {
      if (!profileDropdown.contains(e.target) && !profileTrigger.contains(e.target)) {
        profileDropdown.classList.remove('active');
      }
    });
  }

  // 2b. Language Dropdown Elements
  const langTrigger = document.getElementById('perfLangDropdownTrigger');
  const langDropdown = document.getElementById('perfLangDropdownMenu');

  if (langTrigger && langDropdown) {
    langTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      langDropdown.classList.toggle('active');
      if (profileDropdown) profileDropdown.classList.remove('active');
    });

    document.addEventListener('click', function (e) {
      if (!langDropdown.contains(e.target) && !langTrigger.contains(e.target)) {
        langDropdown.classList.remove('active');
      }
    });
  }

  // 3. Dark Mode Toggle
  const themeToggleBtn = document.getElementById('perfThemeToggleBtn');
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', function () {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      const newTheme = (currentTheme === 'dark') ? 'light' : 'dark';

      document.documentElement.setAttribute('data-theme', newTheme);
      try {
        localStorage.setItem('inaba_theme', newTheme);
      } catch (e) {}
    });
  }

  // 4. Assignment Details Modal
  const modalBackdrop = document.getElementById('perfAssignmentModal');
  const modalCloseBtn = document.getElementById('perfModalCloseBtn');
  const modalFooterCloseBtn = document.getElementById('perfModalFooterCloseBtn');

  function closeModal() {
    if (modalBackdrop) {
      modalBackdrop.classList.remove('active');
      document.body.style.overflow = '';
    }
  }

  if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
  if (modalFooterCloseBtn) modalFooterCloseBtn.addEventListener('click', closeModal);
  if (modalBackdrop) {
    modalBackdrop.addEventListener('click', function (e) {
      if (e.target === modalBackdrop) closeModal();
    });
  }

  // Details button click handler
  const detailButtons = document.querySelectorAll('.perf-trigger-details');
  detailButtons.forEach(btn => {
    btn.addEventListener('click', function () {
      const dataStr = this.getAttribute('data-assignment');
      if (!dataStr) return;

      try {
        const item = JSON.parse(dataStr);

        // Populate modal fields
        const elReqNum = document.getElementById('modalReqNumber');
        const elStatus = document.getElementById('modalStatus');
        const elBeneficiary = document.getElementById('modalBeneficiary');
        const elRequester = document.getElementById('modalRequester');
        const elDate = document.getElementById('modalAssignedDate');
        const elReason = document.getElementById('modalProxyReason');
        const elSupplications = document.getElementById('modalSupplications');

        if (elReqNum) elReqNum.textContent = item.request_number || '—';
        if (elStatus) elStatus.textContent = item.status_name || item.assignment_status || '—';
        if (elBeneficiary) elBeneficiary.textContent = (item.beneficiary_name || '—') + (item.condition_name ? ' (' + item.condition_name + ')' : '');
        if (elRequester) elRequester.textContent = item.requester_name || '—';
        if (elDate) elDate.textContent = item.assigned_at || '—';
        if (elReason) elReason.textContent = item.proxy_reason || '—';
        if (elSupplications) elSupplications.textContent = item.special_supplications || '—';

        if (modalBackdrop) {
          modalBackdrop.classList.add('active');
          document.body.style.overflow = 'hidden';
        }
      } catch (err) {
        console.error('Failed to parse assignment data', err);
      }
    });
  });

  // 5. Global Escape Key Handler
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeDrawer();
      closeModal();
      if (profileDropdown) profileDropdown.classList.remove('active');
    }
  });

  // 7. Confirmation Modal for Assignment Actions (Accept / Decline)
  const confirmModal = document.getElementById('perfConfirmModal');
  const confirmCloseBtn = document.getElementById('perfConfirmCloseBtn');
  const confirmCancelBtn = document.getElementById('perfConfirmCancelBtn');
  const confirmProceedBtn = document.getElementById('perfConfirmProceedBtn');
  const confirmTitleEl = document.getElementById('perfConfirmModalTitle');
  const confirmMsgEl = document.getElementById('perfConfirmModalMsg');
  let pendingFormToSubmit = null;

  function closeConfirmModal() {
    if (confirmModal) {
      confirmModal.classList.remove('active');
      document.body.style.overflow = '';
      pendingFormToSubmit = null;
      if (confirmProceedBtn) {
        confirmProceedBtn.disabled = false;
        confirmProceedBtn.style.opacity = '1';
        confirmProceedBtn.textContent = confirmProceedBtn.getAttribute('data-original-text') || 'تأكيد';
      }
    }
  }

  if (confirmCloseBtn) confirmCloseBtn.addEventListener('click', closeConfirmModal);
  if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', closeConfirmModal);
  if (confirmModal) {
    confirmModal.addEventListener('click', function (e) {
      if (e.target === confirmModal) closeConfirmModal();
    });
  }

  if (confirmProceedBtn) {
    confirmProceedBtn.setAttribute('data-original-text', confirmProceedBtn.textContent.trim());
    confirmProceedBtn.addEventListener('click', function () {
      if (pendingFormToSubmit) {
        confirmProceedBtn.disabled = true;
        confirmProceedBtn.style.opacity = '0.6';
        confirmProceedBtn.textContent = '...';
        pendingFormToSubmit.submit();
      }
    });
  }

  const actionTriggers = document.querySelectorAll('.perf-action-trigger');
  actionTriggers.forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const form = this.closest('form');
      if (!form) return;

      const title = this.getAttribute('data-confirm-title') || '';
      const msg   = this.getAttribute('data-confirm-msg') || '';
      const isDanger = this.getAttribute('data-is-danger') === 'true';

      if (confirmTitleEl) confirmTitleEl.textContent = title;
      if (confirmMsgEl) confirmMsgEl.textContent = msg;

      if (confirmProceedBtn) {
        if (isDanger) {
          confirmProceedBtn.style.backgroundColor = '#EF4444';
          confirmProceedBtn.style.color = '#FFFFFF';
        } else {
          confirmProceedBtn.style.backgroundColor = '#10B981';
          confirmProceedBtn.style.color = '#FFFFFF';
        }
      }

      pendingFormToSubmit = form;
      if (confirmModal) {
        confirmModal.classList.add('active');
        document.body.style.overflow = 'hidden';
      }
    });
  });
});
