/**
 * INABA (إنابة) — Generic Forms & Validation Utility
 * Phase WEB-1: Accessible Arabic-first Form Helpers (Frontend Only)
 * Note: No backend connections, fetch, or local storage of sensitive data.
 */

window.InabaForms = (function () {
  'use strict';

  /**
   * Set field error state with Arabic accessible message
   */
  function setFieldError(input, message) {
    if (!input) return;
    input.classList.add('is-invalid');
    input.setAttribute('aria-invalid', 'true');

    const formGroup = input.closest('.form-group') || input.parentElement;
    if (formGroup) {
      formGroup.classList.add('has-error');
      let errorElem = formGroup.querySelector('.form-error-msg');
      if (!errorElem) {
        errorElem = document.createElement('span');
        errorElem.className = 'form-error-msg';
        formGroup.appendChild(errorElem);
      }
      errorElem.textContent = message;
      errorElem.style.display = 'block';
    }
  }

  /**
   * Clear field error state
   */
  function clearFieldError(input) {
    if (!input) return;
    input.classList.remove('is-invalid');
    input.removeAttribute('aria-invalid');

    const formGroup = input.closest('.form-group') || input.parentElement;
    if (formGroup) {
      formGroup.classList.remove('has-error');
      const errorElem = formGroup.querySelector('.form-error-msg');
      if (errorElem) {
        errorElem.textContent = '';
        errorElem.style.display = 'none';
      }
    }
  }

  /**
   * Basic validation for email pattern
   */
  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  /**
   * Basic validation for phone pattern (Saudi/Generic International)
   */
  function isValidPhone(phone) {
    return /^(05\d{8}|(\+|00)[1-9]\d{7,14})$/.test(phone.replace(/[\s-]/g, ''));
  }

  /**
   * Setup auto-clearing on input change
   */
  function attachAutoClear(form) {
    if (!form) return;
    form.querySelectorAll('input, select, textarea').forEach(field => {
      field.addEventListener('input', () => clearFieldError(field));
      field.addEventListener('change', () => clearFieldError(field));
    });
  }

  return {
    setFieldError,
    clearFieldError,
    isValidEmail,
    isValidPhone,
    attachAutoClear
  };
})();
