<?php
// admin creates, edits, deletes (safely) or restores a coupon
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_promotions');
$c = new CouponController(); $id = post_int('id') ?: null;
$op = post_str('op', 10);
if ($op === 'delete') {
    $ok = $id && $c->delete((int) $id); if ($ok) { admin_log('coupon_delete', 'coupon', $id); }
    action_done($ok, $ok ? 'Coupon deleted, it doesn\'t work anymore. You can bring it back from "Deleted coupons".' : 'That coupon was already deleted.', 'admin_promotions');
}
if ($op === 'restore') {
    $ok = $id && $c->restore((int) $id); if ($ok) { admin_log('coupon_restore', 'coupon', $id); }
    action_done($ok, $ok ? 'Coupon restored. It\'s switched off, tick Active and save when you want it back on.' : 'That coupon isn\'t in deleted coupons.', 'admin_promotions');
}
$r = $c->save($_POST, $id);
if ($r['ok']) { admin_log($id ? 'coupon_update' : 'coupon_create', 'coupon', $id, post_str('code', 40)); }
action_done($r['ok'], $r['ok'] ? 'Coupon saved.' : implode(' ', $r['errors']), 'admin_promotions');
