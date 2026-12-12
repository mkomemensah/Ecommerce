<?php
// thank you page after ordering
$id = (int) ($_GET['id'] ?? 0);
$orders = new OrderController();
$order = $orders->getForUser($id, current_user_id());
if (!$order) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
if ($order['payment_status'] !== 'paid') {
    flash('info', 'This order is not confirmed yet - we only confirm orders once payment is verified.');
    redirect_to('order_details', ['id' => $id]);
}
$items = $orders->items($id); $history = $orders->history($id);
$receipt = (new ReceiptController())->byOrder($id);
?>
<section class="section">
  <div class="container narrow-lg">
    <div class="center confirm-hero">
      <svg class="check-anim" viewBox="0 0 52 52" aria-hidden="true"><circle class="ck-circle" cx="26" cy="26" r="24" fill="none"/><path class="ck-tick" fill="none" d="M14 27l8 8 16-17"/></svg>
      <p class="eyebrow">Payment confirmed</p>
      <h1 class="h-md">Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
      <p class="lead-sm">Order <strong><?= e($order['order_number']) ?></strong> is confirmed. <?= MailerClass::configured() ? 'A copy of your receipt is on its way to ' . e($order['customer_email']) . '.' : 'Your receipt is ready to view or download below.' ?></p>
      <div class="btn-row">
        <?php if ($receipt): ?><a class="btn btn-primary" href="<?= e(route('receipt', ['id' => $id])) ?>">View receipt</a><a class="btn btn-outline" href="<?= e(action_url('receipt_pdf') . '?order=' . $id) ?>">Download PDF</a><?php endif; ?>
        <a class="btn btn-outline" href="<?= e(route('order_tracking', ['id' => $id])) ?>">Track my order</a>
      </div>
    </div>
    <div class="two-col">
      <div>
        <h2 class="h-sm">Your order journey</h2>
        <?php require BASE_PATH . '/views/layout/timeline.php'; ?>
      </div>
      <aside class="summary-card">
        <h3>Order summary</h3>
        <p class="small"><strong>Delivery</strong><br><?= e(date('l, j F Y', strtotime($order['delivery_date']))) ?><br><?= e($order['delivery_slot_label']) ?><br><?= e($order['delivery_address']) ?>, <?= e($order['delivery_city']) ?></p>
        <?php foreach ($items as $it): ?><div class="sum-row small"><span><?= e($it['name_snapshot']) ?> &times; <?= (int) $it['quantity'] ?></span><span><?= e(format_money($it['line_total'])) ?></span></div>
          <?php if ($it['item_type'] === 'custom_box' && $it['details']): $c = []; foreach ($it['details']['slots'] as $s) { $c[$s['name']] = ($c[$s['name']] ?? 0) + 1; } ?><p class="muted small"><?= e(implode(', ', array_map(fn($n, $k) => $k . ' x ' . $n, array_keys($c), $c))) ?></p><?php endif; ?>
        <?php endforeach; ?>
        <div class="sum-row"><span>Delivery</span><span><?= e(format_money($order['delivery_fee'])) ?></span></div>
        <?php if ($order['discount_total'] > 0): ?><div class="sum-row"><span>Discount</span><span>-<?= e(format_money($order['discount_total'])) ?></span></div><?php endif; ?>
        <div class="sum-row grand"><span>Paid</span><strong><?= e(format_money($order['total'])) ?></strong></div>
      </aside>
    </div>
  </div>
</section>
