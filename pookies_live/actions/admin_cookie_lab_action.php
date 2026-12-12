<?php
// admin settings for the cookie lab (box sizes, flavours etc)
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_cookie_lab');
$lab = new CookieLabController(); $op = post_str('op', 20); $ok = true; $msg = 'Saved.';
if ($op === 'size') { $r = $lab->saveBoxSize($_POST, post_int('id') ?: null); $ok = $r['ok']; $msg = $ok ? 'Box size saved.' : implode(' ', $r['errors']); }
elseif ($op === 'delete_size') { $msg = 'Box size ' . $lab->deleteBoxSize(post_int('id')) . '.'; }
elseif ($op === 'rules') {
    foreach ((array) ($_POST['rule'] ?? []) as $pid => $row) { $lab->setProductRules((int) $pid, !empty($row['eligible']), is_numeric($row['surcharge'] ?? '') ? (float) $row['surcharge'] : 0.0); }
    $msg = 'Flavour rules saved.';
}
if ($ok) { admin_log('cookie_lab_' . $op, 'cookie_lab'); }
action_done($ok, $msg, 'admin_cookie_lab');
