<?php
// admin moves an order along (paid, baking, out for delivery...) or adds a note
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_orders');
$id = post_int('order_id');
$orders = new OrderController();
if (post_str('op', 20) === 'note') {
    $orders->addAdminNote($id, post_str('note', 500), $_SESSION['user_name'] ?? 'Admin');
    admin_log('order_internal_note', 'order', $id);
    action_done(true, 'Internal note saved.', 'admin_orders', ['id' => $id]);
}
$r = $orders->updateStatus($id, post_str('status', 30), post_str('note', 500), current_user_id());
if ($r['ok']) { admin_log('order_status', 'order', $id, post_str('status', 30)); }
action_done($r['ok'], $r['message'], 'admin_orders', ['id' => $id]);
