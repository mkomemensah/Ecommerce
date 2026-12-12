<?php
// one order in detail (only their own)
$id = (int) ($_GET['id'] ?? 0);
$orders = new OrderController();
$order = $orders->getForUser($id, current_user_id());
if (!$order) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
$items = $orders->items($id); $history = $orders->history($id);
$receipt = (new ReceiptController())->byOrder($id);
$payments = (new PaymentController())->forOrder($id);
$unpaid = in_array($order['payment_status'], ['pending', 'failed', 'cancelled'], true) && $order['status'] !== 'cancelled';
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main">
    <nav class="breadcrumbs"><a href="<?= e(route('my_orders')) ?>">My orders</a> / <span><?= e($order['order_number']) ?></span></nav>
    <h1 class="h-md">Order <?= e($order['order_number']) ?></h1>
    <p><span class="chip chip-status chip-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span> <span class="chip">Payment: <?= e($order['payment_status']) ?></span></p>
    <?php if ($unpaid): ?>
      <div class="notice">This order hasn't been paid yet.
        <form action="<?= e(action_url('retry_payment_action')) ?>" method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $id ?>"><button class="btn btn-small btn-primary">Pay now</button></form></div>
    <?php endif; ?>
    <div class="two-col">
      <div>
        <h2 class="h-sm">Items</h2>
        <?php foreach ($items as $it): ?>
          <div class="review-line"><span><?= e($it['name_snapshot']) ?> &times; <?= (int) $it['quantity'] ?>
            <?php if ($it['item_type'] === 'custom_box' && $it['details']): ?>
              <span class="box-composition"><?php foreach ($it['details']['slots'] as $s): ?><i title="Position <?= (int) $s['position'] ?>: <?= e($s['name']) ?>"><b><?= (int) $s['position'] ?></b><?= e($s['name']) ?></i><?php endforeach; ?></span>
            <?php endif; ?></span><strong><?= e(format_money($it['line_total'])) ?></strong></div>
        <?php endforeach; ?>
        <div class="sum-row"><span>Subtotal</span><span><?= e(format_money($order['subtotal'])) ?></span></div>
        <?php if ($order['discount_total'] > 0): ?><div class="sum-row"><span>Discount <?= e($order['coupon_code']) ?></span><span>-<?= e(format_money($order['discount_total'])) ?></span></div><?php endif; ?>
        <div class="sum-row"><span>Delivery</span><span><?= e(format_money($order['delivery_fee'])) ?></span></div>
        <div class="sum-row grand"><span>Total</span><strong><?= e(format_money($order['total'])) ?></strong></div>
        <h2 class="h-sm mt">Delivery</h2>
        <p><?= e(date('l, j F Y', strtotime($order['delivery_date']))) ?>, <?= e($order['delivery_slot_label']) ?><br><?= e($order['delivery_recipient']) ?>, <?= e($order['delivery_phone']) ?><br><?= e($order['delivery_address']) ?>, <?= e($order['delivery_city']) ?>
          <?php if ($order['delivery_instructions']): ?><br><em><?= e($order['delivery_instructions']) ?></em><?php endif; ?>
          <?php if ($order['is_gift']): ?><br><strong>Gift</strong> <?= e($order['gift_occasion']) ?> <?= $order['gift_message'] ? '- "' . e($order['gift_message']) . '"' : '' ?><?php endif; ?></p>
        <div class="btn-row left">
          <?php if ($receipt): ?><a class="btn btn-outline btn-small" href="<?= e(route('receipt', ['id' => $id])) ?>">View receipt</a><a class="btn btn-outline btn-small" href="<?= e(action_url('receipt_pdf') . '?order=' . $id) ?>">Download PDF</a><?php endif; ?>
          <form action="<?= e(action_url('reorder_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $id ?>"><button class="btn btn-pink btn-small">Reorder</button></form>
        </div>
      </div>
      <div><h2 class="h-sm">Order journey</h2><?php require BASE_PATH . '/views/layout/timeline.php'; ?></div>
    </div>
  </div>
</div></section>
