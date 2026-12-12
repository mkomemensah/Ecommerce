<?php
// admin: emails sent / failed
require __DIR__ . '/_helpers.php';
$list = (new NotificationController())->adminList(100);
$logs = db_class::connect()->query('SELECT l.*, r.receipt_number FROM pookies_receipt_email_logs l JOIN pookies_receipts r ON r.id = l.receipt_id ORDER BY l.id DESC LIMIT 30')->fetchAll();
?>
<div class="admin-head"><h1>Notifications &amp; email delivery</h1><p class="muted">Email status is recorded exactly: "sent" only when the SMTP server accepted the message.</p></div>
<section class="panel"><h2>Order update emails</h2><table class="data-table"><tr><th>When</th><th>Order</th><th>To</th><th>Update</th><th>Status</th><th></th></tr>
  <?php foreach ($list as $n): ?><tr><td class="small"><?= e($n['created_at']) ?></td><td><a href="<?= e(route('admin_orders', ['id' => $n['order_id']])) ?>"><?= e($n['order_number']) ?></a></td><td class="small"><?= e($n['email']) ?></td><td><?= e($n['subject']) ?></td><td><span class="chip chip-<?= $n['status'] === 'sent' ? 'ok' : 'warn' ?>"><?= e($n['status']) ?></span><?= $n['error_message'] ? '<br><span class="small muted">' . e($n['error_message']) . '</span>' : '' ?></td>
    <td><?php if ($n['status'] !== 'sent'): ?><?= admin_form_open('admin_notification_action', ['id' => $n['id']], 'style="display:inline"') ?><button class="btn btn-small btn-outline">Retry</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="muted">No notifications yet.</td></tr><?php endif; ?></table></section>
<section class="panel"><h2>Receipt emails</h2><table class="data-table"><tr><th>When</th><th>Receipt</th><th>Recipient</th><th>Status</th><th>Detail</th></tr>
  <?php foreach ($logs as $l): ?><tr><td class="small"><?= e($l['attempted_at']) ?></td><td><?= e($l['receipt_number']) ?></td><td><?= e($l['recipient']) ?></td><td><span class="chip chip-<?= $l['status'] === 'sent' ? 'ok' : 'warn' ?>"><?= e($l['status']) ?></span></td><td class="small"><?= e($l['error_message']) ?></td></tr><?php endforeach; ?>
  <?php if (!$logs): ?><tr><td colspan="5" class="muted">No receipt emails attempted yet.</td></tr><?php endif; ?></table>
  <p class="muted small">To resend a receipt, open the order and press "Retry / resend receipt email".</p></section>
