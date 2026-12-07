/**
 * INABA (إنابة) — Authentication Frontend Interactivity
 * Phase WEB-1: UI Logic for Login, Registration, and Password Reset
 * Strictly Frontend Only: No fetch(), No LocalStorage for sensitive data.
 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  // 1. Password Visibility Toggle
  document.querySelectorAll('.password-toggle-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const targetId = this.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (input) {
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        this.setAttribute('aria-label', isPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        
        // Update SVG icon path
        const svg = this.querySelector('svg');
        if (svg) {
          if (isPassword) {
            // Eye off icon
            svg.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
          } else {
            // Eye icon
            svg.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
          }
        }
      }
    });
  });

  // 2. Conditional Identity Issuing Country for Passport
  const identityTypeSelect = document.getElementById('identity_type');
  const countryCodeContainer = document.getElementById('countryCodeContainer');
  const countryCodeInput = document.getElementById('identity_issuing_country_code');

  if (identityTypeSelect && countryCodeContainer) {
    function toggleCountryCode() {
      if (identityTypeSelect.value === 'passport') {
        countryCodeContainer.classList.add('is-visible');
        if (countryCodeInput) countryCodeInput.setAttribute('required', 'required');
      } else {
        countryCodeContainer.classList.remove('is-visible');
        if (countryCodeInput) countryCodeInput.removeAttribute('required');
      }
    }
    identityTypeSelect.addEventListener('change', toggleCountryCode);
    toggleCountryCode(); // Initial evaluation
  }

  // 3. Password Strength Meter
  const passwordInput = document.getElementById('password') || document.getElementById('new_password');
  const strengthMeter = document.getElementById('strengthMeter');
  const strengthText = document.getElementById('strengthText');

  if (passwordInput && strengthMeter) {
    passwordInput.addEventListener('input', function () {
      const val = this.value;
      const segments = strengthMeter.querySelectorAll('.strength-segment');
      
      let score = 0;
      if (val.length >= 8) score++;
      if (/[A-Z]/.test(val) || /[a-z]/.test(val)) score++;
      if (/[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      // Reset
      segments.forEach(seg => seg.style.backgroundColor = 'transparent');

      if (val.length === 0) {
        if (strengthText) strengthText.textContent = '';
      } else if (score <= 1) {
        segments[0].style.backgroundColor = 'var(--status-danger)';
        if (strengthText) strengthText.textContent = 'كلمة مرور ضعيفة (يجب ألا تقل عن 8 خانات)';
      } else if (score <= 3) {
        segments[0].style.backgroundColor = '#F59E0B';
        segments[1].style.backgroundColor = '#F59E0B';
        if (strengthText) strengthText.textContent = 'كلمة مرور متوسطة القوة';
      } else {
        segments[0].style.backgroundColor = 'var(--status-success)';
        segments[1].style.backgroundColor = 'var(--status-success)';
        segments[2].style.backgroundColor = 'var(--status-success)';
        if (strengthText) strengthText.textContent = 'كلمة مرور قوية وموثوقة';
      }
    });
  }

  // 4. Attach Form Validation to Forms
  const loginForm = document.getElementById('loginForm');
  if (loginForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(loginForm);
    loginForm.addEventListener('submit', function (e) {
      e.preventDefault();
      let valid = true;
      const identifier = document.getElementById('login_identifier');
      const pass = document.getElementById('password');

      if (!identifier.value.trim()) {
        window.InabaForms.setFieldError(identifier, 'يرجى إدخال البريد الإلكتروني أو رقم الهوية');
        valid = false;
      }
      if (!pass.value) {
        window.InabaForms.setFieldError(pass, 'يرجى إدخال كلمة المرور');
        valid = false;
      }

      if (valid) {
        const feedback = document.getElementById('authFeedback');
        if (feedback) {
          feedback.className = 'alert alert-info';
          feedback.textContent = 'واجهة تجريبية للأسبوع الخامس: التحقق من الحساب وتسجيل الدخول الفعلي سيتم ربطهما عبر الـ REST API في المرحلة القادمة.';
          feedback.style.display = 'block';
        }
      }
    });
  }

  const registerForm = document.getElementById('registerForm');
  if (registerForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(registerForm);
    registerForm.addEventListener('submit', function (e) {
      e.preventDefault();
      let valid = true;
      
      const fullName = document.getElementById('full_name');
      const idType = document.getElementById('identity_type');
      const idNumber = document.getElementById('identity_number');
      const email = document.getElementById('email');
      const phone = document.getElementById('phone_number');
      const pass = document.getElementById('password');
      const passConfirm = document.getElementById('password_confirmation');

      if (!fullName.value.trim()) {
        window.InabaForms.setFieldError(fullName, 'يرجى إدخال الاسم الرباعي كاملاً');
        valid = false;
      }
      if (!idNumber.value.trim()) {
        window.InabaForms.setFieldError(idNumber, 'يرجى إدخال رقم الهوية أو الجواز');
        valid = false;
      }
      if (!window.InabaForms.isValidEmail(email.value.trim())) {
        window.InabaForms.setFieldError(email, 'يرجى إدخال بريد إلكتروني صحيح');
        valid = false;
      }
      if (!window.InabaForms.isValidPhone(phone.value.trim())) {
        window.InabaForms.setFieldError(phone, 'يرجى إدخال رقم جوال صحيح (مثال: 0501234567)');
        valid = false;
      }
      if (pass.value.length < 8) {
        window.InabaForms.setFieldError(pass, 'يجب ألا تقل كلمة المرور عن 8 خانات');
        valid = false;
      }
      if (pass.value !== passConfirm.value) {
        window.InabaForms.setFieldError(passConfirm, 'كلمتا المرور غير متطابقتين');
        valid = false;
      }

      if (valid) {
        const feedback = document.getElementById('authFeedback');
        if (feedback) {
          feedback.className = 'alert alert-success';
          feedback.textContent = 'تم تدقيق النموذج بنجاح في الواجهة الأمامية. سيتم تفعيل إنشاء الحساب وحفظه في قاعدة البيانات عند اكتمال الـ Backend.';
          feedback.style.display = 'block';
        }
      }
    });
  }

  const forgotForm = document.getElementById('forgotPasswordForm');
  if (forgotForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(forgotForm);
    forgotForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const input = document.getElementById('email_or_identity');
      if (!input.value.trim()) {
        window.InabaForms.setFieldError(input, 'يرجى إدخال البريد الإلكتروني أو رقم الهوية المسجل');
      } else {
        const feedback = document.getElementById('authFeedback');
        if (feedback) {
          feedback.className = 'alert alert-info';
          feedback.textContent = 'واجهة أولية: تم استقبال طلب الاستعادة، وسيقوم النظام الفعلي بإرسال رابط الاستعادة عند ربط الـ API.';
          feedback.style.display = 'block';
        }
      }
    });
  }

  const resetForm = document.getElementById('resetPasswordForm');
  if (resetForm && window.InabaForms) {
    window.InabaForms.attachAutoClear(resetForm);
    resetForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const newPass = document.getElementById('new_password');
      const confirmPass = document.getElementById('password_confirmation');
      let valid = true;

      if (newPass.value.length < 8) {
        window.InabaForms.setFieldError(newPass, 'يجب ألا تقل كلمة المرور عن 8 خانات');
        valid = false;
      }
      if (newPass.value !== confirmPass.value) {
        window.InabaForms.setFieldError(confirmPass, 'كلمتا المرور غير متطابقتين');
        valid = false;
      }

      if (valid) {
        const feedback = document.getElementById('authFeedback');
        if (feedback) {
          feedback.className = 'alert alert-success';
          feedback.textContent = 'تم التحقق من تطابق كلمة المرور الجديدة في الواجهة الأمامية بنجاح.';
          feedback.style.display = 'block';
        }
      }
    });
  }
});
