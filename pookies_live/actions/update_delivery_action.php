<?php
// admin delivery stuff: zones, time slots, closed days, rules like the 48h notice
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_delivery');
$d = new DeliveryController(); $op = post_str('op', 30); $id = post_int('id') ?: null; $ok = true; $msg = 'Saved.';
switch ($op) {
    case 'zone':           $r = $d->saveZone($_POST, $id); $ok = $r['ok']; $msg = $ok ? 'Zone saved.' : implode(' ', $r['errors']); break;
    case 'delete_zone':    $msg = 'Zone ' . $d->deleteZone((int) $id) . '.'; break;
    case 'slot':           $r = $d->saveSlot($_POST, $id); $ok = $r['ok']; $msg = $ok ? 'Time slot saved.' : implode(' ', $r['errors']); break;
    case 'delete_slot':    $msg = 'Time slot ' . $d->deleteSlot((int) $id) . '.'; break;
    case 'closure':        $ok = $d->saveClosure(post_str('closure_date', 10), post_str('closure_type', 10), post_str('reason', 190)); $msg = $ok ? 'Closure saved.' : 'Choose today or a future date for the closure.'; break;
    case 'delete_closure': $d->deleteClosure((int) $id); $msg = 'Closure removed.'; break;
    case 'rules':          $r = $d->saveRules(post_int('min_lead_hours', 48), (array) ($_POST['days'] ?? []), post_int('window_days', 60)); $ok = $r['ok']; $msg = $ok ? 'Ordering rules saved.' : implode(' ', $r['errors']); break;
    default: $ok = false; $msg = 'Unknown action.';
}
if ($ok) { admin_log('delivery_' . $op, 'delivery', $id); }
action_done($ok, $msg, 'admin_delivery');
