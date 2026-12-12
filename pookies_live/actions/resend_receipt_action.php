<?php
// emails the receipt again
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'my_receipts');
$orderId = post_int('order_id');
$receipts = new ReceiptController();
$d = $receipts->data($orderId, is_admin() ? null : current_user_id());
if (!$d) { action_done(false, 'Receipt not found.', 'my_receipts'); }
$r = $receipts->sendEmail((int) $d['receipt']['id'], current_user_id());
if (is_admin()) { admin_log('receipt_email_retry', 'order', $orderId, $r['status']); }
action_done($r['ok'], $r['ok'] ? 'Receipt emailed to ' . $d['order']['customer_email'] . '.' : ($r['status'] === 'not_configured' ? 'We could not email your receipt right now. You can still view or download your receipt.' : 'We could not send the email. Please try again later.'), 'my_receipts');
