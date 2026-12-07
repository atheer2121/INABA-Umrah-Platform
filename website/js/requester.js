/**
 * INABA (إنابة) — Requester Portal Scripts
 * Phase PHP-2A: Client interactions, tabs, wizard navigation, and responsive drawer.
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile Sidebar Drawer Toggle & Body Scroll Lock
  const sidebar = document.getElementById('reqSidebar');
  const toggleBtn = document.getElementById('reqMenuToggle');
  const backdrop = document.getElementById('reqDrawerBackdrop');

  function openDrawer() {
    if (sidebar) sidebar.classList.add('open');
    if (backdrop) backdrop.classList.add('active');
    document.body.classList.add('req-drawer-open');
  }

  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('active');
    document.body.classList.remove('req-drawer-open');
  }

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      if (sidebar.classList.contains('open')) {
        closeDrawer();
      } else {
        openDrawer();
      }
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeDrawer);
  }

  // Escape key closes mobile drawer
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) {
      closeDrawer();
    }
  });

  // 1b. Dark / Light Theme Toggle
  const themeToggleBtn = document.getElementById('themeToggleBtn');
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

  // 1c. Topbar Dropdowns (Language & Profile)
  const langWrapper = document.getElementById('reqLangDropdownWrapper');
  const langTrigger = document.getElementById('reqLangDropdownTrigger');
  const profileWrapper = document.getElementById('reqProfileDropdownWrapper');
  const profileTrigger = document.getElementById('reqProfileDropdownTrigger');

  function closeDropdown(wrapper, trigger) {
    if (wrapper) wrapper.classList.remove('open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
  }

  function openDropdown(wrapper, trigger) {
    if (wrapper) wrapper.classList.add('open');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
  }

  function toggleDropdown(wrapper, trigger, otherWrapper, otherTrigger) {
    if (!wrapper || !trigger) return;
    const isOpen = wrapper.classList.contains('open');
    if (isOpen) {
      closeDropdown(wrapper, trigger);
    } else {
      if (otherWrapper && otherTrigger) {
        closeDropdown(otherWrapper, otherTrigger);
      }
      openDropdown(wrapper, trigger);
    }
  }

  if (langTrigger && langWrapper) {
    langTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      toggleDropdown(langWrapper, langTrigger, profileWrapper, profileTrigger);
    });
  }

  if (profileTrigger && profileWrapper) {
    profileTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      toggleDropdown(profileWrapper, profileTrigger, langWrapper, langTrigger);
    });
  }

  // Close dropdowns when clicking outside
  document.addEventListener('click', function (e) {
    if (langWrapper && !langWrapper.contains(e.target)) {
      closeDropdown(langWrapper, langTrigger);
    }
    if (profileWrapper && !profileWrapper.contains(e.target)) {
      closeDropdown(profileWrapper, profileTrigger);
    }
  });

  // Close dropdowns on Escape key
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (langWrapper && langWrapper.classList.contains('open')) {
        closeDropdown(langWrapper, langTrigger);
      }
      if (profileWrapper && profileWrapper.classList.contains('open')) {
        closeDropdown(profileWrapper, profileTrigger);
      }
    }
  });

  // 2. Request Details Tab Navigation with Full ARIA & Keyboard Accessibility
  const tabButtons = document.querySelectorAll('.req-tab-btn');
  const tabPanels = document.querySelectorAll('.req-tab-panel');

  if (tabButtons.length > 0) {
    const isRtl = document.documentElement.getAttribute('dir') === 'rtl';

    function activateTab(btn) {
      if (!btn) return;
      const targetTabId = btn.getAttribute('data-tab');

      tabButtons.forEach(b => {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
        b.setAttribute('tabindex', '-1');
      });

      tabPanels.forEach(p => {
        p.classList.remove('active');
      });

      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
      btn.setAttribute('tabindex', '0');
      btn.focus();

      const activePanel = document.getElementById(targetTabId);
      if (activePanel) {
        activePanel.classList.add('active');
      }
    }

    tabButtons.forEach((btn, index) => {
      btn.addEventListener('click', function () {
        activateTab(this);
      });

      btn.addEventListener('keydown', function (e) {
        let targetIndex = null;
        const total = tabButtons.length;

        if (e.key === 'ArrowRight') {
          e.preventDefault();
          targetIndex = isRtl ? (index - 1 + total) % total : (index + 1) % total;
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          targetIndex = isRtl ? (index + 1) % total : (index - 1 + total) % total;
        } else if (e.key === 'Home') {
          e.preventDefault();
          targetIndex = 0;
        } else if (e.key === 'End') {
          e.preventDefault();
          targetIndex = total - 1;
        }

        if (targetIndex !== null) {
          activateTab(tabButtons[targetIndex]);
        }
      });
    });

    // Check URL parameter for initial tab selection (e.g., ?tab=payment)
    try {
      const urlParams = new URLSearchParams(window.location.search);
      const requestedTab = urlParams.get('tab');
      if (requestedTab) {
        const capitalized = requestedTab.charAt(0).toUpperCase() + requestedTab.slice(1);
        const matchBtn = document.querySelector('.req-tab-btn[data-tab="tab' + capitalized + '"]');
        if (matchBtn) {
          activateTab(matchBtn);
        }
      }
    } catch (e) {}
  }

  // 3. Multi-Step Wizard (New Request Flow)
  const wizardForm = document.getElementById('newRequestForm');
  if (wizardForm) {
    let currentStep = parseInt(wizardForm.getAttribute('data-initial-step')) || 1;
    const totalSteps = 5;

    const stepIndicators = document.querySelectorAll('.req-wizard-step');
    const stepPanels = document.querySelectorAll('.req-wizard-panel');
    const prevBtn = document.getElementById('wizardPrevBtn');
    const nextBtn = document.getElementById('wizardNextBtn');
    const submitBtn = document.getElementById('wizardSubmitBtn');

    function updateWizardUI() {
      stepPanels.forEach(panel => {
        panel.classList.toggle('active', parseInt(panel.getAttribute('data-step')) === currentStep);
      });

      stepIndicators.forEach(indicator => {
        const stepNum = parseInt(indicator.getAttribute('data-step'));
        indicator.classList.remove('active', 'completed');
        if (stepNum === currentStep) {
          indicator.classList.add('active');
          indicator.setAttribute('aria-current', 'step');
        } else if (stepNum < currentStep) {
          indicator.classList.add('completed');
          indicator.removeAttribute('aria-current');
        } else {
          indicator.removeAttribute('aria-current');
        }
      });

      if (prevBtn) {
        prevBtn.style.display = currentStep === 1 ? 'none' : 'inline-flex';
      }

      if (nextBtn) {
        nextBtn.style.display = currentStep === totalSteps ? 'none' : 'inline-flex';
      }

      if (submitBtn) {
        submitBtn.style.display = currentStep === totalSteps ? 'inline-flex' : 'none';
      }

      // If on step 5, populate summary
      if (currentStep === 5) {
        populateSummary();
      }
    }

    const btnModeExisting = document.getElementById('btnModeExisting');
    const btnModeNew = document.getElementById('btnModeNew');
    const btnEmptySwitchToNew = document.getElementById('btnEmptySwitchToNew');
    const panelExisting = document.getElementById('panelExistingBeneficiary');
    const panelNew = document.getElementById('panelNewBeneficiary');
    const modeInput = document.getElementById('beneficiary_mode');

    function setBeneficiaryMode(mode) {
      if (modeInput) modeInput.value = mode;
      if (mode === 'existing') {
        btnModeExisting?.classList.add('btn-primary');
        btnModeExisting?.classList.remove('btn-outline');
        btnModeNew?.classList.add('btn-outline');
        btnModeNew?.classList.remove('btn-primary');
        if (panelExisting) panelExisting.style.display = 'block';
        if (panelNew) panelNew.style.display = 'none';
      } else {
        btnModeNew?.classList.add('btn-primary');
        btnModeNew?.classList.remove('btn-outline');
        btnModeExisting?.classList.add('btn-outline');
        btnModeExisting?.classList.remove('btn-primary');
        if (panelExisting) panelExisting.style.display = 'none';
        if (panelNew) panelNew.style.display = 'block';
      }
      updateDocNotices();
    }

    if (btnModeExisting) {
      btnModeExisting.addEventListener('click', function () { setBeneficiaryMode('existing'); });
    }
    if (btnModeNew) {
      btnModeNew.addEventListener('click', function () { setBeneficiaryMode('new'); });
    }
    if (btnEmptySwitchToNew) {
      btnEmptySwitchToNew.addEventListener('click', function () { setBeneficiaryMode('new'); });
    }

    const savedBCards = document.querySelectorAll('.req-saved-b-card');
    savedBCards.forEach(card => {
      const radio = card.querySelector('input[type="radio"]');
      if (radio) {
        radio.addEventListener('change', function () {
          savedBCards.forEach(c => {
            c.style.borderColor = 'var(--border-color, #DEE6E2)';
            c.style.background = 'var(--bg-surface, #FFFFFF)';
          });
          card.style.borderColor = 'var(--primary, #0E4D34)';
          card.style.background = 'var(--primary-light, #F2F8F5)';
          updateDocNotices();
        });
      }
    });

    function formatFileSize(bytes) {
      if (bytes < 1024) return bytes + ' B';
      if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
      return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    function validateCurrentStep() {
      if (currentStep === 1) {
        // Step 1 is read-only requester profile; always valid
        return true;
      }

      if (currentStep === 2) {
        const mode = modeInput?.value || 'existing';
        if (mode === 'existing') {
          const selectedRadio = document.querySelector('input[name="beneficiary_id"]:checked');
          if (!selectedRadio) {
            return false;
          }
          return true;
        } else {
          const bName = document.getElementById('beneficiary_name');
          const bCountry = document.getElementById('beneficiary_country');
          const bCondition = document.querySelector('input[name="beneficiary_condition"]:checked');

          if (!bName || !bName.value.trim()) {
            bName?.focus();
            return false;
          }
          if (!bCondition) {
            return false;
          }
          if (!bCountry || !bCountry.value.trim()) {
            bCountry?.focus();
            return false;
          }
          return true;
        }
      }

      if (currentStep === 3) {
        const rel = document.getElementById('relationship_to_beneficiary');
        const allowedRels = ['son_daughter', 'parent', 'brother_sister', 'spouse', 'relative', 'agent'];
        if (!rel || !rel.value.trim() || !allowedRels.includes(rel.value.trim())) {
          rel?.focus();
          return false;
        }

        const dateInput = document.getElementById('preferred_date');
        if (dateInput) {
          const val = dateInput.value.trim();
          if (!val) {
            dateInput.focus();
            return false;
          }
          const today = new Date().toISOString().split('T')[0];
          if (val < today) {
            dateInput.focus();
            return false;
          }
        } else {
          const period = document.getElementById('preferred_period');
          const allowedPeriods = ['asap', 'this_month', 'next_month', 'ramadan'];
          if (period && period.value.trim() && !allowedPeriods.includes(period.value.trim())) {
            period?.focus();
            return false;
          }
        }

        const reason = document.getElementById('proxy_reason');
        if (!reason || reason.value.trim().length < 10) {
          reason?.focus();
          return false;
        }

        const pledge = document.getElementById('pledge_single_beneficiary');
        if (!pledge || !pledge.checked) {
          pledge?.focus();
          return false;
        }

        return true;
      }

      if (currentStep === 4) {
        const mode = modeInput?.value || 'existing';
        let cond = 'deceased';
        if (mode === 'existing') {
          const selectedRadio = document.querySelector('input[name="beneficiary_id"]:checked');
          if (selectedRadio) {
            cond = selectedRadio.getAttribute('data-condition') || 'deceased';
          }
        } else {
          const selected = document.querySelector('input[name="beneficiary_condition"]:checked');
          if (selected) {
            cond = selected.value;
          }
        }

        const isAr = (document.documentElement.lang === 'ar');
        if (cond === 'deceased') {
          const fileInput = document.getElementById('doc_death_certificate');
          if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert(isAr ? 'يرجى إرفاق شهادة الوفاة قبل الانتقال للخطوة التالية.' : 'Please attach the death certificate before proceeding.');
            fileInput?.focus();
            return false;
          }
        } else {
          const fileInput = document.getElementById('doc_medical_report');
          if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert(isAr ? 'يرجى إرفاق التقرير الطبي قبل الانتقال للخطوة التالية.' : 'Please attach the medical report before proceeding.');
            fileInput?.focus();
            return false;
          }
        }
        return true;
      }

      return true;
    }

    function populateSummary() {
      const mode = modeInput?.value || 'existing';
      let bName = '—', bCondLabel = '—', bCountry = '—', bCity = '', bCondKey = 'deceased';

      if (mode === 'existing') {
        const selectedRadio = document.querySelector('input[name="beneficiary_id"]:checked');
        if (selectedRadio) {
          bName = selectedRadio.getAttribute('data-name') || '—';
          bCondLabel = selectedRadio.getAttribute('data-condition-label') || '—';
          bCondKey = selectedRadio.getAttribute('data-condition') || 'deceased';
          bCountry = selectedRadio.getAttribute('data-country') || '—';
          bCity = selectedRadio.getAttribute('data-city') || '';
        }
      } else {
        bName = document.getElementById('beneficiary_name')?.value || '—';
        const bCondChecked = document.querySelector('input[name="beneficiary_condition"]:checked');
        bCondLabel = bCondChecked ? (bCondChecked.getAttribute('data-label') || bCondChecked.value) : '—';
        bCondKey = bCondChecked ? bCondChecked.value : 'deceased';
        bCountry = document.getElementById('beneficiary_country')?.value || '—';
        bCity = document.getElementById('beneficiary_city')?.value || '';
      }

      const relSelect = document.getElementById('relationship_to_beneficiary');
      const relLabel = relSelect && relSelect.selectedIndex >= 0 ? relSelect.options[relSelect.selectedIndex].text : '—';

      const dateInput = document.getElementById('preferred_date');
      const periodSelect = document.getElementById('preferred_period');
      const periodLabel = (dateInput && dateInput.value.trim()) ? dateInput.value.trim() : (periodSelect && periodSelect.selectedIndex >= 0 ? periodSelect.options[periodSelect.selectedIndex].text : '—');

      const reason = document.getElementById('proxy_reason')?.value || '—';
      const supplications = document.getElementById('special_supplications')?.value || '—';

      const setEl = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
      };

      // 1. Requester section
      setEl('summary_req_name', document.getElementById('req_info_name')?.value || '—');
      setEl('summary_req_email', document.getElementById('req_info_email')?.value || '—');
      setEl('summary_req_phone', document.getElementById('req_info_phone')?.value || '—');
      setEl('summary_req_identity', document.getElementById('req_info_identity')?.value || '—');

      // 2. Beneficiary section
      setEl('summary_b_name', bName);
      setEl('summary_b_condition', bCondLabel);
      setEl('summary_b_country', bCountry + (bCity !== '—' && bCity ? ' / ' + bCity : ''));

      // 3. Request details section
      setEl('summary_relationship', relLabel);
      setEl('summary_period', periodLabel);
      setEl('summary_reason', reason);
      setEl('summary_supplications', supplications);

      // 4. Populate Step 5 Attached Documents Summary safely using pure DOM nodes
      const docsSummaryList = document.getElementById('summary_documents_list');
      if (docsSummaryList) {
        docsSummaryList.textContent = '';
        const isAr = (document.documentElement.lang === 'ar');

        const docItems = [
          {
            id: bCondKey === 'deceased' ? 'doc_death_certificate' : 'doc_medical_report',
            label: bCondKey === 'deceased' ? (isAr ? 'شهادة الوفاة' : 'Death Certificate') : (isAr ? 'تقرير إثبات العجز الصحي' : 'Medical Inability Report'),
            icon: bCondKey === 'deceased' ? '🕌' : '🏥',
            required: true
          },
          {
            id: 'doc_beneficiary_id',
            label: isAr ? 'إثبات هوية المستفيد' : 'Beneficiary Identity Document',
            icon: '🪪',
            required: false
          },
          {
            id: 'doc_other',
            label: isAr ? 'مستند إضافي / داعم' : 'Additional Supporting Document',
            icon: '📁',
            required: false
          }
        ];

        let attachedCount = 0;
        docItems.forEach(item => {
          const input = document.getElementById(item.id);
          if (input && input.files && input.files.length > 0) {
            attachedCount++;
            const file = input.files[0];
            const card = document.createElement('div');
            card.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:0.75rem; background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #DEE6E2); border-radius:8px; padding:0.65rem 0.95rem;';

            const leftCol = document.createElement('div');
            leftCol.style.cssText = 'display:flex; align-items:center; gap:0.65rem; min-width:0;';

            const iconSpan = document.createElement('span');
            iconSpan.style.cssText = 'font-size:1.15rem; flex-shrink:0;';
            iconSpan.textContent = item.icon;

            const textWrap = document.createElement('div');
            textWrap.style.cssText = 'min-width:0;';

            const labelEl = document.createElement('strong');
            labelEl.style.cssText = 'color:var(--text-main); font-size:0.9rem; display:block;';
            labelEl.textContent = item.label;

            const nameEl = document.createElement('span');
            nameEl.style.cssText = 'color:var(--text-muted); font-size:0.8rem; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;';
            nameEl.textContent = file.name;

            textWrap.appendChild(labelEl);
            textWrap.appendChild(nameEl);
            leftCol.appendChild(iconSpan);
            leftCol.appendChild(textWrap);

            const badgeEl = document.createElement('span');
            badgeEl.className = 'badge badge-success';
            badgeEl.style.cssText = 'font-size:0.75rem; flex-shrink:0;';
            badgeEl.textContent = formatFileSize(file.size);

            card.appendChild(leftCol);
            card.appendChild(badgeEl);
            docsSummaryList.appendChild(card);
          }
        });

        if (attachedCount === 0) {
          const emptyP = document.createElement('p');
          emptyP.style.cssText = 'margin:0; font-size:0.88rem; color:var(--text-muted);';
          emptyP.textContent = isAr ? 'لم يتم إرفاق أي مستندات حتى الآن.' : 'No documents attached yet.';
          docsSummaryList.appendChild(emptyP);
        }
      }
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        if (!validateCurrentStep()) {
          return;
        }
        if (currentStep < totalSteps) {
          currentStep++;
          updateWizardUI();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        if (currentStep > 1) {
          currentStep--;
          updateWizardUI();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    }

    // Dynamic Document Notice and Card toggling based on Beneficiary Condition
    const conditionRadios = document.querySelectorAll('input[name="beneficiary_condition"]');
    const noticeDeceased = document.getElementById('noticeDocDeceased');
    const noticeUnable = document.getElementById('noticeDocUnable');
    const wrapDeathCert = document.getElementById('doc_death_certificate_wrap');
    const wrapMedicalReport = document.getElementById('doc_medical_report_wrap');

    function updateDocNotices() {
      const mode = modeInput?.value || 'existing';
      let cond = 'deceased';

      if (mode === 'existing') {
        const selectedRadio = document.querySelector('input[name="beneficiary_id"]:checked');
        if (selectedRadio) {
          cond = selectedRadio.getAttribute('data-condition') || 'deceased';
        }
      } else {
        const selected = document.querySelector('input[name="beneficiary_condition"]:checked');
        if (selected) {
          cond = selected.value;
        }
      }

      if (cond === 'deceased') {
        if (noticeDeceased) noticeDeceased.style.display = 'block';
        if (noticeUnable) noticeUnable.style.display = 'none';
        if (wrapDeathCert) wrapDeathCert.style.display = 'block';
        if (wrapMedicalReport) {
          wrapMedicalReport.style.display = 'none';
          const inputMed = document.getElementById('doc_medical_report');
          if (inputMed) inputMed.value = '';
          const prevMed = document.getElementById('preview_medical_report');
          if (prevMed) prevMed.style.display = 'none';
        }
      } else {
        if (noticeDeceased) noticeDeceased.style.display = 'none';
        if (noticeUnable) noticeUnable.style.display = 'block';
        if (wrapMedicalReport) wrapMedicalReport.style.display = 'block';
        if (wrapDeathCert) {
          wrapDeathCert.style.display = 'none';
          const inputDeath = document.getElementById('doc_death_certificate');
          if (inputDeath) inputDeath.value = '';
          const prevDeath = document.getElementById('preview_death_certificate');
          if (prevDeath) prevDeath.style.display = 'none';
        }
      }
    }

    conditionRadios.forEach(radio => {
      radio.addEventListener('change', updateDocNotices);
    });

    // File Input Preview and Client Validation Handlers
    const docInputs = [
      { id: 'doc_death_certificate', previewId: 'preview_death_certificate' },
      { id: 'doc_medical_report', previewId: 'preview_medical_report' },
      { id: 'doc_beneficiary_id', previewId: 'preview_beneficiary_id' },
      { id: 'doc_other', previewId: 'preview_other' }
    ];

    const maxFileSize = 5 * 1024 * 1024; // 5 MB
    const allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    docInputs.forEach(item => {
      const input = document.getElementById(item.id);
      const prev = document.getElementById(item.previewId);

      if (input && prev) {
        input.addEventListener('change', function () {
          if (this.files && this.files.length > 0) {
            const file = this.files[0];
            const ext = file.name.split('.').pop().toLowerCase();
            const isAr = (document.documentElement.lang === 'ar');

            if (!allowedExts.includes(ext)) {
              alert(isAr ? 'صيغة الملف غير مدعومة. يسمح فقط بملفات PDF والصور (JPG, PNG, WEBP).' : 'Unsupported file format. Only PDF and images (JPG, PNG, WEBP) are allowed.');
              this.value = '';
              prev.style.display = 'none';
              return;
            }

            if (file.size > maxFileSize) {
              alert(isAr ? 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).' : 'File size exceeds maximum allowed limit (5 MB).');
              this.value = '';
              prev.style.display = 'none';
              return;
            }

            const nameEl = prev.querySelector('.req-preview-name');
            const sizeEl = prev.querySelector('.req-preview-size');
            if (nameEl) nameEl.textContent = file.name;
            if (sizeEl) sizeEl.textContent = formatFileSize(file.size);
            prev.style.display = 'flex';
          } else {
            prev.style.display = 'none';
          }
        });
      }
    });

    // Remove file button handlers
    document.querySelectorAll('.req-btn-remove-doc').forEach(btn => {
      btn.addEventListener('click', function () {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        if (input) {
          input.value = '';
          const preview = document.getElementById('preview_' + targetId.replace('doc_', ''));
          if (preview) preview.style.display = 'none';
        }
      });
    });

    // Enter key navigation guard: prevent accidental submission on text inputs in steps 1-4
    wizardForm.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        const target = e.target;
        if (target && target.tagName === 'INPUT' && target.type !== 'submit') {
          e.preventDefault();
          if (currentStep < totalSteps) {
            nextBtn?.click();
          }
        }
      }
    });

    // Double submission prevention: disable button and show loading state
    wizardForm.addEventListener('submit', function (e) {
      if (submitBtn) {
        if (submitBtn.disabled) {
          e.preventDefault();
          return;
        }
        submitBtn.disabled = true;
        const submittingText = submitBtn.getAttribute('data-submitting-text') || '...';
        submitBtn.textContent = '⏳ ' + submittingText;
      }
    });

    // Initial setup
    updateWizardUI();
    updateDocNotices();
  }

  // 4. My Requests List: Server-Side Status Filter, Client-Side Search & Sorting
  const searchInput = document.getElementById('reqSearchInput');
  const statusSelect = document.getElementById('reqStatusSelect');
  const sortSelect = document.getElementById('reqSortSelect');
  const clearBtn = document.getElementById('reqSearchClearBtn');
  const countBadge = document.getElementById('reqCountBadge');
  const noResultsState = document.getElementById('reqNoResultsState');
  const resetBtn = document.getElementById('reqResetFiltersBtn');
  const tableBody = document.getElementById('reqTableBody');
  const mobileCardsWrap = document.getElementById('reqMobileCards');

  // Allowed statuses matching backend validation exactly (canonical statuses + quick groups)
  const allowedStatuses = [
    'active',
    'needs_attention',
    'closed',
    'new',
    'under_review',
    'approved',
    'performer_assigned',
    'in_progress',
    'documentation_review',
    'completed',
    'needs_update',
    'rejected',
    'cancelled'
  ];

  // 4a. Server-Side Status Filter: Navigate with safe ?status= parameter
  if (statusSelect) {
    statusSelect.addEventListener('change', function () {
      const selectedStatus = this.value.trim();
      const currentUrl = new URL(window.location.href);

      if (selectedStatus && allowedStatuses.includes(selectedStatus)) {
        currentUrl.searchParams.set('status', selectedStatus);
      } else {
        currentUrl.searchParams.delete('status');
      }
      currentUrl.searchParams.delete('page');

      window.location.href = currentUrl.toString();
    });
  }

  // 4b. Server-Side Sort Select: Navigate with ?sort= parameter
  if (sortSelect) {
    sortSelect.addEventListener('change', function () {
      const selectedSort = this.value.trim();
      const currentUrl = new URL(window.location.href);

      if (selectedSort === 'oldest') {
        currentUrl.searchParams.set('sort', 'oldest');
      } else {
        currentUrl.searchParams.delete('sort');
      }
      currentUrl.searchParams.delete('page');

      window.location.href = currentUrl.toString();
    });
  }

  // 4c. Search Input Clear & Reset Buttons
  if (clearBtn && searchInput) {
    clearBtn.addEventListener('click', function () {
      searchInput.value = '';
      const currentUrl = new URL(window.location.href);
      if (currentUrl.searchParams.has('q')) {
        currentUrl.searchParams.delete('q');
        currentUrl.searchParams.delete('page');
        window.location.href = currentUrl.toString();
      } else {
        clearBtn.style.display = 'none';
        searchInput.focus();
      }
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      const currentUrl = new URL(window.location.href);
      currentUrl.search = '';
      window.location.href = currentUrl.pathname;
    });
  }

  // 7. Requester Profile & Account Management
  const editProfileBtn = document.getElementById('editProfileBtn');
  const cancelProfileBtn = document.getElementById('cancelProfileBtn');
  const profileDisplayView = document.getElementById('profileDisplayView');
  const profileEditForm = document.getElementById('profileEditForm');
  const fullNameInput = document.getElementById('fullNameInput');

  if (editProfileBtn && profileDisplayView && profileEditForm) {
    editProfileBtn.addEventListener('click', function () {
      const isEditing = profileEditForm.style.display !== 'none';
      if (isEditing) {
        profileEditForm.style.display = 'none';
        profileDisplayView.style.display = 'flex';
      } else {
        profileDisplayView.style.display = 'none';
        profileEditForm.style.display = 'flex';
        if (fullNameInput) fullNameInput.focus();
      }
    });

    if (cancelProfileBtn) {
      cancelProfileBtn.addEventListener('click', function () {
        profileEditForm.style.display = 'none';
        profileDisplayView.style.display = 'flex';
      });
    }
  }

  const togglePasswordBtn = document.getElementById('togglePasswordBtn');
  const cancelPasswordBtn = document.getElementById('cancelPasswordBtn');
  const passwordChangeForm = document.getElementById('passwordChangeForm');
  const currentPasswordInput = document.getElementById('currentPasswordInput');

  if (togglePasswordBtn && passwordChangeForm) {
    togglePasswordBtn.addEventListener('click', function () {
      const isVisible = passwordChangeForm.style.display !== 'none';
      if (isVisible) {
        passwordChangeForm.style.display = 'none';
      } else {
        passwordChangeForm.style.display = 'flex';
        if (currentPasswordInput) currentPasswordInput.focus();
      }
    });

    if (cancelPasswordBtn) {
      cancelPasswordBtn.addEventListener('click', function () {
        passwordChangeForm.style.display = 'none';
      });
    }
  }

  // Photo Upload & Preview Modal
  const openPhotoModalBtn = document.getElementById('openPhotoModalBtn');
  const photoModalBackdrop = document.getElementById('photoModalBackdrop');
  const closePhotoModalBtn = document.getElementById('closePhotoModalBtn');
  const cancelPhotoModalBtn = document.getElementById('cancelPhotoModalBtn');
  const profilePhotoInput = document.getElementById('profilePhotoInput');
  const photoPreviewImg = document.getElementById('photoPreviewImg');
  const photoPreviewInitials = document.getElementById('photoPreviewInitials');
  const photoPreviewNote = document.getElementById('photoPreviewNote');
  const savePhotoBtn = document.getElementById('savePhotoBtn');

  function openPhotoModal() {
    if (!photoModalBackdrop) return;
    photoModalBackdrop.style.display = 'flex';
    photoModalBackdrop.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closePhotoModal() {
    if (!photoModalBackdrop) return;
    photoModalBackdrop.style.display = 'none';
    photoModalBackdrop.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  if (openPhotoModalBtn) {
    openPhotoModalBtn.addEventListener('click', openPhotoModal);
  }

  if (closePhotoModalBtn) {
    closePhotoModalBtn.addEventListener('click', closePhotoModal);
  }

  if (cancelPhotoModalBtn) {
    cancelPhotoModalBtn.addEventListener('click', closePhotoModal);
  }

  if (photoModalBackdrop) {
    photoModalBackdrop.addEventListener('click', function (e) {
      if (e.target === photoModalBackdrop) {
        closePhotoModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && photoModalBackdrop.style.display === 'flex') {
        closePhotoModal();
      }
    });
  }

  // Client-Side Image File Validation & Preview
  if (profilePhotoInput) {
    profilePhotoInput.addEventListener('change', function () {
      const file = this.files && this.files[0];
      if (!file) {
        if (savePhotoBtn) savePhotoBtn.disabled = true;
        return;
      }

      const curLang = document.documentElement.lang || 'ar';
      const errSizeMap = {
        ar: 'حجم الصورة يتجاوز الحد الأقصى المسموح به وهو 2 ميجابايت.',
        ur: 'تصویر کا سائز 2MB کی زیادہ سے زیادہ حد سے تجاوز کر گیا ہے۔',
        id: 'Ukuran gambar melebihi batas maksimum 2MB.',
        en: 'Image size exceeds maximum limit of 2MB.'
      };
      const errFormatMap = {
        ar: 'صيغة الصورة غير مدعومة. الصيغ المسموحة هي JPG و PNG و WEBP فقط.',
        ur: 'تصویر کی فارمیٹ غیر معاون ہے۔ صرف JPG، PNG اور WEBP فارمیٹس کی اجازت ہے۔',
        id: 'Format gambar tidak didukung. Format yang diizinkan hanya JPG, PNG, dan WEBP.',
        en: 'Unsupported image format. Allowed formats are JPG, PNG, WEBP.'
      };

      // Max size: 2MB (2 * 1024 * 1024 bytes)
      const maxSize = 2 * 1024 * 1024;
      if (file.size > maxSize) {
        alert(errSizeMap[curLang] || errSizeMap.en);
        this.value = '';
        if (savePhotoBtn) savePhotoBtn.disabled = true;
        if (photoPreviewNote) photoPreviewNote.style.display = 'none';
        return;
      }

      // MIME validation
      const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!validTypes.includes(file.type)) {
        alert(errFormatMap[curLang] || errFormatMap.en);
        this.value = '';
        if (savePhotoBtn) savePhotoBtn.disabled = true;
        if (photoPreviewNote) photoPreviewNote.style.display = 'none';
        return;
      }

      // FileReader preview
      const reader = new FileReader();
      reader.onload = function (e) {
        if (photoPreviewImg) {
          photoPreviewImg.src = e.target.result;
          photoPreviewImg.style.display = 'block';
        }
        if (photoPreviewInitials) {
          photoPreviewInitials.style.display = 'none';
        }
        if (photoPreviewNote) {
          photoPreviewNote.style.display = 'block';
        }
        if (savePhotoBtn) {
          savePhotoBtn.disabled = false;
        }
      };
      reader.readAsDataURL(file);
    });
  }
});


