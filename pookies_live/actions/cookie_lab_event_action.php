<?php
// logs what people pick / remove in the cookie lab so we can see it in analytics
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cookie_lab');
rate_limit_or_fail('lab_events', 300, 600, 'cookie_lab');
$events = json_decode((string) ($_POST['events'] ?? '[]'), true);
if (is_array($events)) {
    $lab = new CookieLabController();
    foreach (array_slice($events, 0, 30) as $ev) {
        if (!is_array($ev)) { continue; }
        $lab->logEvent((string) ($ev['type'] ?? ''), isset($ev['product_id']) ? (int) $ev['product_id'] : null, isset($ev['size_id']) ? (int) $ev['size_id'] : null, null, current_user_id(), visitor_id());
    }
}
json_out(['ok' => true]);
