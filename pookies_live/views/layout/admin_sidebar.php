<?php
// admin sidebar
$adminNav = [
    'Operations' => [
        'admin_dashboard' => 'Overview',
        'admin_orders'    => 'Orders',
        'admin_products'  => 'Products',
        'admin_categories'=> 'Categories',
        'admin_inventory' => 'Inventory',
        'admin_customers' => 'Customers',
    ],
    'Intelligence' => [
        'admin_sales'               => 'Sales Analytics',
        'admin_product_performance' => 'Product Performance',
        'admin_cookie_lab_insights' => 'Cookie Lab Insights',
        'admin_customer_insights'   => 'Customer Insights',
        'admin_taste_analytics'     => 'Taste Profile Analytics',
        'admin_business_insights'   => 'Business Insights',
        'admin_weekly_reports'      => 'Weekly Reports',
    ],
    'Store' => [
        'admin_delivery'    => 'Delivery Management',
        'admin_promotions'  => 'Promotions',
        'admin_reviews'     => 'Reviews',
        'admin_cookie_lab'  => 'Cookie Lab Settings',
        'admin_featured'    => 'Cookie of the Week',
        'admin_notifications' => 'Notifications',
        'admin_settings'    => 'Settings',
    ],
];
// the little icons for each admin page
$adminIcons = [
    'admin_dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'admin_orders' => '<path d="M6 2h12l2 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6z"/><path d="M4 6h16M9 10a3 3 0 0 0 6 0"/>',
    'admin_products' => '<circle cx="12" cy="12" r="9"/><circle cx="9" cy="9" r="1"/><circle cx="15" cy="10" r="1"/><circle cx="10" cy="15" r="1"/><circle cx="15" cy="15" r="1"/>',
    'admin_categories' => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 12l9 4 9-4M3 17l9 4 9-4"/>',
    'admin_inventory' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
    'admin_customers' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M22 21a7 7 0 0 0-4-6.3"/>',
    'admin_sales' => '<path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 5-7"/>',
    'admin_product_performance' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'admin_cookie_lab_insights' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="2"/><circle cx="15.5" cy="8.5" r="2"/><circle cx="8.5" cy="15.5" r="2"/><circle cx="15.5" cy="15.5" r="2"/>',
    'admin_customer_insights' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/><circle cx="11" cy="9" r="2"/><path d="M7.5 14.5a4 4 0 0 1 7 0"/>',
    'admin_taste_analytics' => '<path d="M12 21s-8-4.5-8-11a5 5 0 0 1 8-4 5 5 0 0 1 8 4c0 6.5-8 11-8 11z"/>',
    'admin_business_insights' => '<path d="M9 18h6M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V16h8v-1.3A7 7 0 0 0 12 2z"/>',
    'admin_weekly_reports' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'admin_delivery' => '<path d="M1 6h13v11H1zM14 10h4l3 3v4h-7"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="17.5" cy="18.5" r="2"/>',
    'admin_promotions' => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
    'admin_reviews' => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
    'admin_cookie_lab' => '<path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7 15h10"/>',
    'admin_featured' => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
    'admin_notifications' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
    'admin_settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
];
$adminIcon = fn(string $page): string => '<svg class="admin-ico" viewBox="0 0 24 24" aria-hidden="true">' . ($adminIcons[$page] ?? '<circle cx="12" cy="12" r="3"/>') . '</svg>';
?>
<script<?= nonce_attr() ?>>/* open / close the sidebar like last time before the page shows (no flicker) */try{if(localStorage.getItem('pookies-admin-sidebar')==='collapsed'){document.documentElement.classList.add('sb-collapsed');}}catch(e){}</script>
<div class="admin-shell">
  <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin">
    <div class="admin-brand-row">
    <a class="admin-brand" href="<?= e(route('admin_dashboard')) ?>">
      <img src="<?= e(asset('images/logo-light.png')) ?>" alt="POOKIES" width="120" height="19">
      <span>Admin</span>
    </a>
      <button type="button" class="sb-toggle" data-sb-toggle aria-controls="admin-sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
        <svg class="sb-ico-desk" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/><path d="M15.5 10l-2 2 2 2"/></svg><svg class="sb-ico-phone" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
    <?php foreach ($adminNav as $group => $items): ?>
      <div class="admin-nav-group"><?= e($group) ?></div>
      <?php foreach ($items as $page => $label): ?>
        <a href="<?= e(route($page)) ?>" class="<?= ($current_page ?? '') === $page ? 'active' : '' ?>" title="<?= e($label) ?>"><?= $adminIcon($page) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
<div class="admin-me">
      <span class="admin-me-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($_SESSION['user_name'] ?? 'A'), 0, 1))) ?></span>
      <span class="admin-me-who"><strong><?= e($_SESSION['user_name'] ?? 'Admin') ?></strong><small>Administrator</small></span>
    </div>
    <a class="admin-back" href="<?= e(route('home')) ?>" title="View storefront"><svg class="admin-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><span>View storefront</span></a>
    <form action="<?= e(action_url('logout_action')) ?>" method="post" class="admin-logout" data-confirm="Log out of the POOKIES admin?" data-confirm-ok="Log out"><?= csrf_field() ?>
      <button type="submit" title="Log out"><svg class="admin-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg><span>Log out</span></button>
    </form>
  </aside>
