<?php
// saves the admin settings page
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_settings');
$s = new SettingClass(); $op = post_str('op', 20);
if ($op === 'business') {
    $email = post_str('business_email', 190);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { action_done(false, 'Enter a valid business email.', 'admin_settings'); }
    $phoneIn = post_str('business_phone', 30);
    if ($phoneIn !== '' && normalise_gh_phone($phoneIn) === null) { action_done(false, 'Enter a valid Ghana phone number for receipts, e.g. 024 123 4567.', 'admin_settings'); }
    if ($phoneIn !== '') { $_POST['business_phone'] = normalise_gh_phone($phoneIn); }
    $s->set('business_name', post_str('business_name', 80) ?: 'POOKIES'); $s->set('business_email', $email); $s->set('business_phone', post_str('business_phone', 30));
    $s->set('insight_min_orders', (string) max(1, post_int('insight_min_orders', 10))); $s->set('view_event_retention_days', (string) max(7, post_int('retention', 180)));
    admin_log('settings_business'); action_done(true, 'Settings saved.', 'admin_settings');
}
if ($op === 'demo_generate') {
    try { $r = (new DemoDataController())->generate(14, 70); admin_log('demo_generate'); action_done(true, "Demo data created: {$r['customers']} demo customers and {$r['orders']} demo orders. Everything is labelled and can be removed below.", 'admin_settings'); }
    catch (Throwable $e) { log_error('demo: ' . $e->getMessage()); action_done(false, 'Demo data could not be created: ' . $e->getMessage(), 'admin_settings'); }
}
if ($op === 'demo_purge') {
    try { $r = (new DemoDataController())->purge(); admin_log('demo_purge'); action_done(true, "Removed {$r['customers']} demo customers and {$r['orders']} demo orders.", 'admin_settings'); }
    catch (Throwable $e) { action_done(false, 'Could not remove demo data.', 'admin_settings'); }
}
if ($op === 'purge_views') {
    $days = max(7, (int) setting('view_event_retention_days', '180'));
    $n = db_class::connect()->prepare('DELETE FROM pookies_product_view_events WHERE viewed_at < DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)'); $n->execute();
    admin_log('purge_views'); action_done(true, 'Removed ' . $n->rowCount() . ' old product view records.', 'admin_settings');
}
action_done(false, 'Unknown action.', 'admin_settings');
