<?php
// admin: settings + system status
require __DIR__ . '/_helpers.php';
$demo = (new DemoDataController())->counts();
$webhook = APP_URL . '/actions/paystack_webhook.php';
$checks = [
    ['Payments', PaymentClass::simulationMode() ? 'Development SIMULATION (no real money). Set PAYMENT_SIMULATION=false and Paystack keys in .env to go live.' : 'Paystack ' . (str_starts_with((string) env('PAYSTACK_SECRET_KEY', ''), 'sk_live') ? 'LIVE' : 'test') . ' mode', !PaymentClass::simulationMode()],
    ['Email (SMTP)', MailerClass::configured() ? 'Configured: ' . e((string) env('MAIL_HOST')) : 'Not configured - receipts and notifications are logged as "not_configured" and not sent.', MailerClass::configured()],
    ['AI insights', BusinessInsightClass::aiEnabled() ? 'Enabled (aggregated metrics only)' : 'Off - rule-based insights only.', true],
    ['PDF engine', class_exists('Dompdf\\Dompdf') || is_file(BASE_PATH . '/vendor/dompdf/dompdf/autoload.inc.php') ? 'Dompdf installed' : 'Built-in PDF writer (install Dompdf via Composer for richer layout).', true],
    ['Site address', e(APP_URL) . (trim((string) env('APP_URL', '')) === '' ? ' (detected automatically)' : ' (set in settings file)'), true],
    ['Settings file', is_readable(dirname(BASE_PATH) . '/pookies.env') ? 'Stored outside the web folder (pookies.env) - safest.' : '.env inside the project, protected by .htaccess. On a shared server, move it to ../pookies.env.', true],
    ['.htaccess protection', (getenv('POOKIES_HTACCESS') === 'on' || ($_SERVER['POOKIES_HTACCESS'] ?? '') === 'on' || ($_SERVER['REDIRECT_POOKIES_HTACCESS'] ?? '') === 'on') ? 'Active - .env, code and database folders are blocked from the web.' : 'NOT ACTIVE - this server ignores .htaccess, so private files may be downloadable. Move .env to ../pookies.env and ask the server admin to enable AllowOverride All.', getenv('POOKIES_HTACCESS') === 'on' || ($_SERVER['POOKIES_HTACCESS'] ?? '') === 'on' || ($_SERVER['REDIRECT_POOKIES_HTACCESS'] ?? '') === 'on'],
    ['Error log', is_writable(BASE_PATH . '/error/error.log') ? 'Writable - errors are recorded privately.' : 'Not writable - make error/error.log writable by the web server so problems are recorded.', is_writable(BASE_PATH . '/error/error.log')],
    ['Debug mode', APP_DEBUG ? 'ON - error details can be shown to visitors. Set APP_DEBUG=false in the settings file before going live.' : 'Off - visitors only ever see friendly error pages.', !APP_DEBUG],
    ['HTTPS', request_is_https() ? 'Secure connection - login cookies are only sent over HTTPS.' : (in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true) ? 'Not used on localhost (fine for your laptop). Use the https:// address on the server.' : 'NOT SECURE - open the site with https:// so passwords and payments are encrypted.'), request_is_https() || in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true)],
    ['Timezone', date_default_timezone_get() . ' - now ' . now_accra()->format('D j M Y, g:i A'), date_default_timezone_get() === 'Africa/Accra'],
];
?>
<div class="admin-head"><h1>Settings</h1></div>
<section class="panel"><h2>System status</h2><table class="data-table"><?php foreach ($checks as [$l, $v, $ok]): ?><tr><td><strong><?= e($l) ?></strong></td><td><?= $l === 'Email (SMTP)' ? $v : e($v) ?></td><td><?= $ok ? '<span class="chip chip-ok">OK</span>' : '<span class="chip chip-warn">Attention</span>' ?></td></tr><?php endforeach; ?></table>
  <p class="small">Paystack webhook URL (add in your Paystack dashboard): <code><?= e($webhook) ?></code></p></section>
<section class="panel"><h2>Business details &amp; rules</h2>
  <?= admin_form_open('admin_settings_action', ['op' => 'business'], 'data-edit') ?>
    <div class="form-row"><div class="form-group"><label>Business name (receipts)</label><input type="text" placeholder="e.g. POOKIES" name="business_name" value="<?= e(setting('business_name', 'POOKIES')) ?>" maxlength="80" required></div><div class="form-group"><label>Business email</label><input type="email" placeholder="e.g. hello@pookies.com" name="business_email" value="<?= e(setting('business_email')) ?>" maxlength="190"></div><div class="form-group"><label>Business phone</label><input type="tel" placeholder="e.g. 024 123 4567" name="business_phone" value="<?= e(setting('business_phone')) ?>" maxlength="30" pattern="<?= GH_PHONE_PATTERN ?>" inputmode="tel"></div></div>
    <div class="form-row"><div class="form-group"><label>Orders before insights count as reliable trends</label><input type="number" min="1" placeholder="e.g. 10" name="insight_min_orders" value="<?= (int) setting('insight_min_orders', '10') ?>" max="1000" step="1"></div><div class="form-group"><label>Keep product-view records for (days)</label><input type="number" min="7" placeholder="e.g. 180" name="retention" value="<?= (int) setting('view_event_retention_days', '180') ?>" max="3650" step="1"></div></div>
    <button class="btn btn-primary btn-small">Save</button></form>
  <?= admin_form_open('admin_settings_action', ['op' => 'purge_views'], 'class="mt"') ?><button class="btn btn-outline btn-small">Purge old product-view records now</button></form>
  <p class="muted small">Lead time, delivery days and zones: <a href="<?= e(route('admin_delivery')) ?>">Delivery management</a>. Weekly report recipient: <a href="<?= e(route('admin_weekly_reports')) ?>">Weekly reports</a>.</p></section>
<section class="panel"><h2>Demo data</h2>
  <p>Currently in the database: <strong><?= (int) $demo['customers'] ?></strong> demo customers and <strong><?= (int) $demo['orders'] ?></strong> demo orders. Demo records are labelled "demo" throughout the admin area and never change stock. Use the "Hide demo data" filter on analytics pages to exclude them.</p>
  <div class="btn-row left"><?= admin_form_open('admin_settings_action', ['op' => 'demo_generate'], 'data-confirm="Create (or recreate) the demo customers and orders?"') ?><button class="btn btn-primary btn-small"><?= $demo['orders'] ? 'Regenerate demo data' : 'Generate demo data' ?></button></form>
    <?php if ($demo['orders'] || $demo['customers']): ?><?= admin_form_open('admin_settings_action', ['op' => 'demo_purge'], 'data-confirm="Delete ALL demo customers and orders?"') ?><button class="btn btn-outline btn-small">Remove all demo data</button></form><?php endif; ?></div></section>
