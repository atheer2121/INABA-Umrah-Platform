/**
 * INABA (إنابة) — Admin Portal Client Interactions
 * Controls mobile off-canvas drawer, accessible dropdowns,
 * keyboard navigation, and light/dark theme toggling.
 */

document.addEventListener('DOMContentLoaded', function() {
  'use strict';

  // 1. Mobile Off-Canvas Drawer Management
  var menuToggleBtn = document.getElementById('adminMenuToggle');
  var drawerCloseBtn = document.getElementById('adminDrawerCloseBtn');
  var sidebar = document.getElementById('adminSidebar');
  var drawerBackdrop = document.getElementById('adminDrawerBackdrop');

  function openDrawer() {
    if (sidebar) sidebar.classList.add('open');
    if (drawerBackdrop) drawerBackdrop.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('open');
    if (drawerBackdrop) drawerBackdrop.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (menuToggleBtn) {
    menuToggleBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      openDrawer();
    });
  }

  if (drawerCloseBtn) {
    drawerCloseBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      closeDrawer();
    });
  }

  if (drawerBackdrop) {
    drawerBackdrop.addEventListener('click', function() {
      closeDrawer();
    });
  }

  // 2. Dropdown Menus (Language & Profile)
  var langTrigger = document.getElementById('adminLangDropdownTrigger');
  var langMenu = document.getElementById('adminLangDropdownMenu');
  var profileTrigger = document.getElementById('adminProfileDropdownTrigger');
  var profileMenu = document.getElementById('adminProfileDropdownMenu');

  function closeAllDropdowns() {
    if (langMenu) langMenu.classList.remove('active');
    if (langTrigger) langTrigger.setAttribute('aria-expanded', 'false');

    if (profileMenu) profileMenu.classList.remove('active');
    if (profileTrigger) profileTrigger.setAttribute('aria-expanded', 'false');
  }

  function toggleDropdown(trigger, menu) {
    if (!trigger || !menu) return;
    var isOpen = menu.classList.contains('active');
    closeAllDropdowns();
    if (!isOpen) {
      menu.classList.add('active');
      trigger.setAttribute('aria-expanded', 'true');
    }
  }

  if (langTrigger && langMenu) {
    langTrigger.addEventListener('click', function(e) {
      e.stopPropagation();
      toggleDropdown(langTrigger, langMenu);
    });
  }

  if (profileTrigger && profileMenu) {
    profileTrigger.addEventListener('click', function(e) {
      e.stopPropagation();
      toggleDropdown(profileTrigger, profileMenu);
    });
  }

  // Close dropdowns on outside click
  document.addEventListener('click', function(e) {
    var target = e.target;
    var isInsideLang = target.closest('#adminLangDropdownWrapper');
    var isInsideProfile = target.closest('#adminProfileDropdownWrapper');

    if (!isInsideLang && !isInsideProfile) {
      closeAllDropdowns();
    }
  });

  // 3. Escape Key Closes Open Menus and Drawer
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      closeAllDropdowns();
      closeDrawer();
    }
  });

  // 4. Dark / Light Theme Toggle
  var themeToggleBtn = document.getElementById('adminThemeToggleBtn');
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', function() {
      var currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      var newTheme = currentTheme === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', newTheme);
      try {
        localStorage.setItem('inaba_theme', newTheme);
      } catch (err) {}
    });
  }
});
