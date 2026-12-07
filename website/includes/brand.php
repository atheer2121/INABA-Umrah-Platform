<?php
/**
 * INABA (إنابة) — Official Centralized Website Brand Component
 * Official Website Logo: inaba-logo-official.webp
 * Rules:
 * 1. Single Localized Platform Name: Exactly ONE name displayed according to active locale.
 * 2. Absolutely NO secondary English/gold "INABA" subtitle beneath the brand name.
 * 3. Dynamic RTL/LTR alignment.
 * 4. High-quality responsive image sizing with object-fit: contain.
 *
 * Configurable parameters (optional before inclusion):
 * - $brandLinkUrl : string target url (defaults to url('index.php'))
 * - $brandContext : string ('public-header', 'public-footer', 'auth', 'requester', 'performer', 'admin', 'drawer')
 * - $brandIsLink  : bool (defaults to true)
 */

$brandTargetUrl    = $brandLinkUrl ?? url('index.php');
$brandIsLinked     = $brandIsLink ?? true;
$brandContextClass = $brandContext ?? 'public-header';
$brandName         = __('brand_name', __('app_name', 'إنابة'));
$brandLogoUrl      = asset_url('images/inaba-logo-official.webp');
?>
<?php if ($brandIsLinked): ?>
<a href="<?= e($brandTargetUrl) ?>" class="brand-link brand-context-<?= e($brandContextClass) ?>" aria-label="<?= e($brandName) ?>">
<?php else: ?>
<div class="brand-link brand-context-<?= e($brandContextClass) ?>" aria-label="<?= e($brandName) ?>">
<?php endif; ?>
  <span class="brand-emblem" aria-hidden="true">
    <img src="<?= e($brandLogoUrl) ?>" alt="<?= e($brandName) ?>" class="brand-official-logo" loading="eager" decoding="async">
  </span>
  <span class="brand-text">
    <span class="brand-name"><?= e($brandName) ?></span>
  </span>
<?php if ($brandIsLinked): ?>
</a>
<?php else: ?>
</div>
<?php endif; ?>
