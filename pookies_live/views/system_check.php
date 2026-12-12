<?php
// dev only (APP_DEBUG=true): checks php, extensions, database
$checks = [];
$checks[] = ['PHP version (8.0+ recommended)', PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>=')];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'gd', 'curl'] as $ext) {
    $checks[] = ["PHP extension: $ext", extension_loaded($ext) ? 'loaded' : 'missing', extension_loaded($ext)];
}
$checks[] = ['.env file present', is_file(BASE_PATH . '/.env') ? 'yes' : 'no', is_file(BASE_PATH . '/.env')];
$checks[] = ['error/ log writable', is_writable(BASE_PATH . '/error') ? 'yes' : 'no', is_writable(BASE_PATH . '/error')];
$checks[] = ['uploads/products writable', is_writable(BASE_PATH . '/uploads/products') ? 'yes' : 'no', is_writable(BASE_PATH . '/uploads/products')];
$checks[] = ['Timezone', date_default_timezone_get() . ' (now ' . now_accra()->format('Y-m-d H:i') . ')', date_default_timezone_get() === 'Africa/Accra'];

try {
    $pdo = db_class::connect();
    $checks[] = ['Database connection', DB_NAME . ' @ ' . (DB_SOCKET ?: DB_HOST . ':' . DB_PORT), true];
    $tables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND table_name LIKE 'pookies\\_%'")->fetchColumn();
    $checks[] = ['POOKIES tables imported (expect 50)', (string) $tables, $tables === 50];
    $products = (int) $pdo->query('SELECT COUNT(*) FROM pookies_products')->fetchColumn();
    $checks[] = ['Products seeded (expect 12)', (string) $products, $products > 0];
    $admins = (int) $pdo->query("SELECT COUNT(*) FROM pookies_users WHERE role='admin'")->fetchColumn();
    $checks[] = ['Admin account exists', (string) $admins, $admins > 0];
} catch (Throwable $ex) {
    $checks[] = ['Database connection', 'FAILED - check DB_PORT / DB_SOCKET in .env and that MySQL is running in XAMPP', false];
}
?>
<section class="section">
  <div class="container narrow">
    <h1>System check</h1>
    <p class="muted">Only visible while <code>APP_DEBUG=true</code>.</p>
    <table class="check-table">
      <?php foreach ($checks as [$label, $value, $ok]): ?>
        <tr class="<?= $ok ? 'ok' : 'bad' ?>"><td><?= $ok ? '&#10003;' : '&#10007;' ?></td><td><?= e($label) ?></td><td><?= e($value) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>
