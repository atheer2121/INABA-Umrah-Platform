<?php
/**
 * INABA (إنابة) — Shared Dynamic Footer Component
 * Rendered across bilingual pages with localized navigation, legal links, and scripts.
 */
?>
  <!-- Site Footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">

        <!-- Footer Brand -->
        <div class="footer-brand">
          <a href="<?= url('index.php') ?>" class="brand-link" style="margin-bottom:1rem;" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
            <span class="brand-emblem" aria-hidden="true">
              <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo" loading="lazy" decoding="async">
            </span>
            <span class="brand-text">
              <span class="brand-name" style="color:#FFFFFF;"><?= e(__('brand_name', __('app_name'))) ?></span>
            </span>
          </a>
          <p class="footer-desc">
            <?= e(__('footer_desc')) ?>
          </p>
        </div>

        <!-- Col 1: Main Navigation -->
        <div class="footer-col footer-col-nav">
          <h4><?= e(__('footer_nav_heading')) ?></h4>
          <ul class="footer-links">
            <li><a href="<?= url('index.php') ?>" class="footer-link"><?= e(__('nav_home')) ?></a></li>
            <li><a href="<?= url('about.php') ?>" class="footer-link"><?= e(__('nav_about')) ?></a></li>
            <li><a href="<?= url('how-it-works.php') ?>" class="footer-link"><?= e(__('nav_how_it_works')) ?></a></li>
            <li><a href="<?= url('faq.php') ?>" class="footer-link"><?= e(__('nav_faq')) ?></a></li>
            <li><a href="<?= url('contact.php') ?>" class="footer-link"><?= e(__('nav_contact')) ?></a></li>
          </ul>
        </div>

        <!-- Col 2: Services & Actions -->
        <div class="footer-col footer-col-serv">
          <h4><?= e(__('footer_services_heading')) ?></h4>
          <ul class="footer-links">
            <li><a href="<?= url('requester/new-request.php') ?>" class="footer-link"><?= e(__('nav_request')) ?></a></li>
            <li><a href="<?= url('verify-certificate.php') ?>" class="footer-link"><?= e(__('nav_verify_certificate')) ?></a></li>
            <li><a href="<?= url('download-app.php') ?>" class="footer-link" style="display:inline-flex; align-items:center; gap:0.4rem; color:var(--accent-gold);">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                <line x1="12" y1="18" x2="12.01" y2="18"></line>
              </svg>
              <span><?= e(__('nav_download_app')) ?> (APK)</span>
            </a></li>
            <li><a href="<?= url('auth/login.php') ?>" class="footer-link"><?= e(__('nav_login')) ?></a></li>
            <li><a href="<?= url('auth/register.php') ?>" class="footer-link"><?= e(__('footer_link_apply_perf')) ?></a></li>
          </ul>
        </div>

        <!-- Col 3: Legal & Governance -->
        <div class="footer-col footer-col-legal">
          <h4><?= e(__('footer_legal_heading')) ?></h4>
          <ul class="footer-links">
            <li><a href="<?= url('terms.php') ?>" class="footer-link"><?= e(__('footer_link_terms')) ?></a></li>
            <li><a href="<?= url('privacy.php') ?>" class="footer-link"><?= e(__('footer_link_privacy')) ?></a></li>
          </ul>
        </div>

      </div>

      <div class="footer-bottom" style="justify-content:center; text-align:center;">
        <span><?= e(__('footer_copyright')) ?></span>
      </div>
    </div>
  </footer>

  <script src="<?= asset_url('js/forms.js') ?>"></script>
  <script src="<?= asset_url('js/app.js') ?>"></script>
</body>

</html>
