<?php
// footer + the js files
if (empty($isAdminPage)): ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <img src="<?= e(asset('images/logo-light.png')) ?>" alt="POOKIES" width="150" height="24">
      <p class="muted-light">Freshly baked cookies, delivered across Accra.</p>
    </div>
    <div>
      <h4>Shop</h4>
      <a href="<?= e(route('all_products')) ?>">All cookies</a>
      <a href="<?= e(route('cookie_lab')) ?>">The Cookie Lab</a>
      <a href="<?= e(route('flavour_finder')) ?>">Flavour Finder</a>
    </div>
    <div>
      <h4>Contact</h4>
      <?php $bizEmail = setting('business_email'); $bizPhone = setting('business_phone'); ?>
      <?php if ($bizEmail): ?><a href="mailto:<?= e($bizEmail) ?>"><?= e($bizEmail) ?></a><?php endif; ?>
      <?php if ($bizPhone && $bizPhone !== '+233000000000'): ?><a href="tel:<?= e($bizPhone) ?>"><?= e($bizPhone) ?></a><?php endif; ?>
      <?php foreach (['SOCIAL_INSTAGRAM' => 'Instagram', 'SOCIAL_TIKTOK' => 'TikTok', 'SOCIAL_FACEBOOK' => 'Facebook'] as $k => $l): if (env($k) && str_starts_with((string) env($k), 'http')): ?><a href="<?= e(env($k)) ?>" target="_blank" rel="noopener"><?= $l ?></a><?php endif; endforeach; ?>
      <span class="muted-light small">Delivering across Accra</span>
    </div>
    <div>
      <h4>Account</h4>
      <a href="<?= e(route('my_account')) ?>">My account</a>
      <a href="<?= e(route('my_orders')) ?>">My orders</a>
      <a href="<?= e(route('my_taste_profile')) ?>">Taste Profile</a>
    </div>
  </div>
  <div class="container footer-base">&copy; <?= date('Y') ?> POOKIES. All rights reserved. &middot; <a href="<?= e(route('credits')) ?>">Photo credits</a></div>
</footer>
<?php endif; ?>
<script<?= nonce_attr() ?>>window.POOKIES_RULES = <?= input_rules_json() ?>;</script>
<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<script src="<?= e(asset('js/autofill.js')) ?>" defer></script>
<script src="<?= e(asset('js/cart.js')) ?>" defer></script>
<script src="<?= e(asset('js/animations.js')) ?>" defer></script>
<?php if (!empty($isAdminPage)): ?><script src="<?= e(asset('js/admin_ui.js')) ?>" defer></script><?php endif; ?>
<?php if (!empty($isAdminPage) && in_array($current_page ?? '', ['admin_dashboard', 'admin_sales', 'admin_product_performance', 'admin_cookie_lab_insights', 'admin_customer_insights', 'admin_taste_analytics', 'admin_business_insights'], true)): ?>
<script type="application/json" id="cookie-thumbs"><?= json_encode((new ProductController())->thumbMap(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
<script src="<?= e(asset('js/admin_thumbs.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
