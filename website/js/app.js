/**
 * INABA (إنابة) — Core Public Website Application Script
 * Phase WEB-1: Shared Navigation, Accordion & Interaction Handlers
 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  // 1. Header Scrolled State
  const siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 20) {
        siteHeader.classList.add('scrolled');
      } else {
        siteHeader.classList.remove('scrolled');
      }
    }, { passive: true });
  }

  // 1b. Dark Mode Theme Switcher
  const themeToggleBtn = document.getElementById('themeToggleBtn');
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      const newTheme = (currentTheme === 'dark') ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', newTheme);
      try {
        localStorage.setItem('inaba_theme', newTheme);
      } catch (e) {}
    });
  }

  // 1c. Header & Auth Dropdowns (Language Globe & Profile Avatar)
  const langWrappers = document.querySelectorAll('.lang-dropdown-wrapper');
  const profileDropdownWrapper = document.getElementById('headerProfileDropdownWrapper');
  const profileDropdownTrigger = document.getElementById('headerProfileDropdownTrigger');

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

  langWrappers.forEach((wrapper) => {
    const trigger = wrapper.querySelector('.lang-globe-btn') || wrapper.querySelector('button');
    if (trigger) {
      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleDropdown(wrapper, trigger, profileDropdownWrapper, profileDropdownTrigger);
      });
    }
  });

  if (profileDropdownWrapper && profileDropdownTrigger) {
    profileDropdownTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      langWrappers.forEach((lw) => {
        const lt = lw.querySelector('.lang-globe-btn') || lw.querySelector('button');
        closeDropdown(lw, lt);
      });
      toggleDropdown(profileDropdownWrapper, profileDropdownTrigger);
    });
  }

  document.addEventListener('click', (e) => {
    langWrappers.forEach((wrapper) => {
      if (!wrapper.contains(e.target)) {
        const trigger = wrapper.querySelector('.lang-globe-btn') || wrapper.querySelector('button');
        closeDropdown(wrapper, trigger);
      }
    });
    if (profileDropdownWrapper && !profileDropdownWrapper.contains(e.target)) {
      closeDropdown(profileDropdownWrapper, profileDropdownTrigger);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      langWrappers.forEach((wrapper) => {
        const trigger = wrapper.querySelector('.lang-globe-btn') || wrapper.querySelector('button');
        closeDropdown(wrapper, trigger);
      });
      if (profileDropdownWrapper && profileDropdownWrapper.classList.contains('open')) {
        closeDropdown(profileDropdownWrapper, profileDropdownTrigger);
      }
    }
  });

  // 2. Mobile Navigation Drawer Toggle
  const mobileToggleBtn = document.getElementById('mobileToggleBtn');
  const mobileNavDrawer = document.getElementById('mobileNavDrawer');
  const drawerCloseBtn = document.getElementById('drawerCloseBtn');

  function openDrawer() {
    if (mobileNavDrawer) {
      mobileNavDrawer.classList.add('open');
      mobileNavDrawer.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeDrawer() {
    if (mobileNavDrawer) {
      mobileNavDrawer.classList.remove('open');
      mobileNavDrawer.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }
  }

  if (mobileToggleBtn) {
    mobileToggleBtn.addEventListener('click', openDrawer);
  }

  if (drawerCloseBtn) {
    drawerCloseBtn.addEventListener('click', closeDrawer);
  }

  if (mobileNavDrawer) {
    mobileNavDrawer.addEventListener('click', (e) => {
      if (e.target === mobileNavDrawer) {
        closeDrawer();
      }
    });
  }

  // Escape key closes mobile drawer
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && mobileNavDrawer && mobileNavDrawer.classList.contains('open')) {
      closeDrawer();
    }
  });

  // 3. FAQ Accordion Interaction
  const accordionItems = document.querySelectorAll('.accordion-item');
  accordionItems.forEach(item => {
    const button = item.querySelector('.accordion-button');
    if (button) {
      button.addEventListener('click', () => {
        const isOpen = item.classList.contains('active');
        // Close siblings for clean accordion behavior
        accordionItems.forEach(otherItem => {
          if (otherItem !== item) {
            otherItem.classList.remove('active');
            const otherBtn = otherItem.querySelector('.accordion-button');
            if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
          }
        });
        if (!isOpen) {
          item.classList.add('active');
          button.setAttribute('aria-expanded', 'true');
        } else {
          item.classList.remove('active');
          button.setAttribute('aria-expanded', 'false');
        }
      });
    }
  });

  // 4. Contact Form Demonstration (Frontend Only — Honest Academic Prototype)
  const contactForm = document.getElementById('contactForm');
  if (contactForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(contactForm);
    contactForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const name = document.getElementById('full_name');
      const email = document.getElementById('email');
      const subject = document.getElementById('subject');
      const message = document.getElementById('message');
      let valid = true;
      const curLang = document.documentElement.lang || 'ar';
      const msgI18n = {
        name: {
          ar: 'يرجى إدخال الاسم الكامل',
          en: 'Please enter your full name',
          ur: 'براہ کرم اپنا پورا نام درج کریں',
          id: 'Silakan masukkan nama lengkap Anda',
        },
        email: {
          ar: 'يرجى إدخال بريد إلكتروني صالح للتواصل',
          en: 'Please enter a valid email address',
          ur: 'براہ کرم ایک درست ای میل پتہ درج کریں',
          id: 'Silakan masukkan alamat email yang valid',
        },
        subject: {
          ar: 'يرجى تحديد موضوع الاستفسار',
          en: 'Please select an inquiry topic',
          ur: 'براہ کرم استفسار کا موضوع منتخب کریں',
          id: 'Silakan pilih topik pertanyaan',
        },
        message: {
          ar: 'يرجى كتابة نص الاستفسار',
          en: 'Please write your inquiry details',
          ur: 'براہ کرم اپنے استفسار کی تفصیلات لکھیں',
          id: 'Silakan tulis detail pertanyaan Anda',
        },
        feedback: {
          ar: '<strong>تفاعل تجريبي:</strong> هذا النموذج مخصص للتفاعل وتجربة الواجهة ضمن النموذج التجريبي للمنصة، وسيتم ربط الإرسال الفعلي في مراحل لاحقة.',
          en: '<strong>Prototype Interaction:</strong> This form is an interactive UI demonstration for the platform prototype. Real transmission will be connected in a later phase.',
          ur: '<strong>تجرباتی تعامل:</strong> یہ فارم پلیٹ فارم پروٹوٹائپ کے انٹرفیس کے تجربے کے لیے ہے۔ حقیقی ترسیل بعد کے مراحل میں منسلک کی جائے گی۔',
          id: '<strong>Interaksi Prototipe:</strong> Formulir ini adalah demonstrasi antarmuka interaktif untuk prototipe platform. Pengiriman aktual akan dihubungkan pada tahap selanjutnya.',
        },
      };

      if (!name || !name.value.trim()) {
        if (name) window.InabaForms.setFieldError(name, msgI18n.name[curLang] || msgI18n.name.en);
        valid = false;
      }
      if (!email || !window.InabaForms.isValidEmail(email.value.trim())) {
        if (email) window.InabaForms.setFieldError(email, msgI18n.email[curLang] || msgI18n.email.en);
        valid = false;
      }
      if (subject && !subject.value.trim()) {
        window.InabaForms.setFieldError(subject, msgI18n.subject[curLang] || msgI18n.subject.en);
        valid = false;
      }
      if (!message || !message.value.trim()) {
        if (message) window.InabaForms.setFieldError(message, msgI18n.message[curLang] || msgI18n.message.en);
        valid = false;
      }

      if (valid) {
        // Genuine submission: remove preventDefault blocker and submit form to backend
        contactForm.submit();
      }
    });
  }

  // 5. Certificate Verification Form
  const verifyForm = document.getElementById('verifyCertificateForm');
  if (verifyForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(verifyForm);
  }
});
