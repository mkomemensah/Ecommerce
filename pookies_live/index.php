<?php
/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - I used AI to help me understand and implement the routing structure of the
 *   application, particularly how incoming requests should be directed to the
 *   appropriate controllers and views.
 * - I also used AI to help me work through the BaseController structure and
 *   understand how common controller functionality could be reused rather than
 *   repeated across different controllers.
 *
 * Independently developed:
 * - Deciding the pages and routes required by the application.
 * - Determining how customers and administrators should navigate the system.
 * - Identifying which controllers should handle particular requests.
 * - Testing navigation and confirming that the correct pages were displayed.
 *
 * Also applies to: controllers/BaseController.php, logout.php
 */












// every page goes through here
// ?page= has to be in the list below so nobody can load random files, then it checks who's allowed and shows the page
require_once __DIR__ . '/core/core.php';
ob_start(); // so pages can still redirect after the header has started

// page => [view file, who can see it, title, layout]
// who: public / guest (logged out only) / auth (customers) / admin
// if the view isn't made yet it shows the coming soon page
$routes = [
    // shop
    'home'                => ['home.php',                 'public', 'Home'],
    'all_products'        => ['all_products.php',         'public', 'Shop all cookies'],
    'single_product'      => ['single_product.php',       'public', 'Cookie'],
    'search_results'      => ['search_results.php',       'public', 'Search'],
    'cookie_of_the_week'  => ['cookie_of_the_week.php',   'public', 'Cookie of the Week'],
    'credits'             => ['credits.php',              'public', 'Photo credits'],
    'cookie_lab'          => ['cookie_lab/builder.php',   'public', 'The Cookie Lab'],
    'cookie_lab_preview'  => ['cookie_lab/preview.php',   'public', 'Review your box'],
    'flavour_finder'      => ['flavour_finder/questionnaire.php',   'public', 'Flavour Finder'],
    'recommendations'     => ['flavour_finder/recommendations.php', 'public', 'Your recommendations'],
    'my_taste_profile'    => ['taste_profile/my_profile.php',       'auth',   'My Taste Profile'],
    // cart & checkout
    'cart'                => ['cart.php',                 'public', 'Your cart'],
    'checkout'            => ['checkout.php',             'auth',   'Checkout'],
    'payment'             => ['payment.php',              'auth',   'Payment'],
    'payment_success'     => ['payment_success.php',      'auth',   'Payment successful'],
    'payment_failed'      => ['payment_failed.php',       'auth',   'Payment failed'],
    'receipt'             => ['receipt.php',              'auth',   'Receipt'],
    'order_confirmation'  => ['order_confirmation.php',   'auth',   'Order confirmed'],
    'order_tracking'      => ['order_tracking.php',       'auth',   'Order tracking'],
    // login / sign up
    'register'            => ['auth/register.php',        'guest',  'Create account'],
    'login'               => ['auth/login.php',           'guest',  'Log in'],
    'forgot_password'     => ['auth/forgot_password.php', 'guest',  'Forgot password'],
    'reset_password'      => ['auth/reset_password.php',  'guest',  'Reset password'],
    // customer account
    'my_account'          => ['account/my_account.php',      'auth', 'My account'],
    'edit_account'        => ['account/edit_account.php',    'auth', 'Edit account'],
    'change_password'     => ['account/change_password.php', 'auth', 'Change password'],
    'my_orders'           => ['account/my_orders.php',       'auth', 'My orders'],
    'order_details'       => ['account/order_details.php',   'auth', 'Order details'],
    'my_reviews'          => ['account/my_reviews.php',      'auth', 'My reviews'],
    'my_receipts'         => ['account/my_receipts.php',     'auth', 'My receipts'],
    // admin (same order as the sidebar)
    'admin_dashboard'          => ['admin/dashboard.php',              'admin', 'Overview'],
    'admin_orders'             => ['admin/orders.php',                 'admin', 'Orders'],
    'admin_products'           => ['admin/product.php',                'admin', 'Products'],
    'admin_categories'         => ['admin/category.php',               'admin', 'Categories & brands'],
    'admin_inventory'          => ['admin/inventory.php',              'admin', 'Inventory'],
    'admin_customers'          => ['admin/customers.php',              'admin', 'Customers'],
    'admin_sales'              => ['admin/sales_analytics.php',        'admin', 'Sales analytics'],
    'admin_product_performance'=> ['admin/product_performance.php',    'admin', 'Product performance'],
    'admin_cookie_lab_insights'=> ['admin/cookie_lab_insights.php',    'admin', 'Cookie Lab insights'],
    'admin_customer_insights'  => ['admin/customer_insights.php',      'admin', 'Customer insights'],
    'admin_taste_analytics'    => ['admin/taste_profiles.php',         'admin', 'Taste Profile analytics'],
    'admin_business_insights'  => ['admin/business_insights.php',      'admin', 'Business Insights'],
    'admin_weekly_reports'     => ['admin/weekly_reports.php',         'admin', 'Weekly reports'],
    'admin_delivery'           => ['admin/delivery.php',               'admin', 'Delivery management'],
    'admin_promotions'         => ['admin/coupons.php',                'admin', 'Promotions'],
    'admin_reviews'            => ['admin/reviews.php',                'admin', 'Reviews'],
    'admin_settings'           => ['admin/settings.php',               'admin', 'Settings'],
    'admin_cookie_lab'         => ['admin/cookie_lab.php',             'admin', 'Cookie Lab settings'],
    'admin_featured'           => ['admin/cookie_of_the_week.php',     'admin', 'Cookie of the Week'],
    'admin_notifications'      => ['admin/notifications.php',          'admin', 'Notifications'],
    // just for me while building
    'system_check'        => ['system_check.php', 'public', 'System check'],
    'self_test'           => ['self_test.php',    'public', 'Self test'],
];

$page = (string) ($_GET['page'] ?? 'home');
if (!preg_match('/^[a-z0-9_]+$/', $page) || !isset($routes[$page])) {
    http_response_code(404);
    $page = '404';
    $route = ['404.php', 'public', 'Page not found'];
} else {
    $route = $routes[$page];
}

[$viewFile, $access, $page_title] = $route;
$isAdminPage = ($access === 'admin');

// who's allowed
if ($access === 'auth')  { require_login(); }
if ($access === 'admin') { require_admin(); }
if ($access === 'guest' && is_logged_in()) { redirect_to(is_admin() ? 'admin_dashboard' : 'my_account'); }
if (in_array($page, ['system_check', 'self_test'], true) && !APP_DEBUG) {
    http_response_code(404);
    $page = '404'; $viewFile = '404.php'; $page_title = 'Page not found'; $isAdminPage = false;
}

$viewPath = BASE_PATH . '/views/' . $viewFile;
$current_page = $page;
if (!is_file($viewPath)) {
    $viewPath = BASE_PATH . '/views/coming_soon.php';
}

// partial = just the bit of the page (e.g. the live order tracker) without the header / footer
if (!empty($_GET['partial']) && $access === 'auth') {
    require $viewPath;
    exit;
}

require BASE_PATH . '/views/layout/header.php';
if ($isAdminPage) {
    require BASE_PATH . '/views/layout/admin_sidebar.php';
    echo '<main class="admin-main" id="main">';
    require $viewPath;
    echo '</main></div>';
} else {
    echo '<main id="main">';
    require $viewPath;
    echo '</main>';
}
require BASE_PATH . '/views/layout/footer.php';
