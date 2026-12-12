<?php
// payment page (paystack, or the test one)
$ref = (string) ($_GET['ref'] ?? '');
$pay = (new PaymentController())->getByReference($ref);
if (!$pay || (int) $pay['user_id'] !== current_user_id()) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
if ($pay['status'] === 'success') { redirect_to('order_confirmation', ['id' => $pay['order_id']]); }
$order = (new OrderController())->get((int) $pay['order_id']);
$sim = $pay['provider'] === 'simulation';
?>
<section class="section">
  <div class="container narrow">
    <?php if ($sim): ?><div class="sim-banner"><strong>DEVELOPMENT PAYMENT SIMULATION</strong> &mdash; no real money is charged and this is not a Paystack transaction. Choose an outcome to test the flow.</div><?php endif; ?>
    <h1 class="h-md">Complete your payment</h1>
    <div class="summary-card inline">
      <div class="sum-row"><span>Order</span><strong><?= e($order['order_number']) ?></strong></div>
      <div class="sum-row"><span>Delivery</span><strong><?= e(date('D j M', strtotime($order['delivery_date']))) ?>, <?= e($order['delivery_slot_label']) ?></strong></div>
      <div class="sum-row grand"><span>Amount due</span><strong><?= e(format_money($pay['amount'])) ?></strong></div>
      <div class="sum-row"><span>Reference</span><span class="muted small"><?= e($ref) ?></span></div>
    </div>
    <?php if ($sim && in_array($pay['status'], ['initiated', 'pending'], true)): ?>
      <form action="<?= e(action_url('process_payment_action')) ?>" method="post" class="sim-actions">
        <?= csrf_field() ?><input type="hidden" name="reference" value="<?= e($ref) ?>">
        <button class="btn btn-primary" name="outcome" value="success">Simulate successful payment</button>
        <button class="btn btn-outline" name="outcome" value="failed">Simulate failed payment</button>
        <button class="btn btn-outline" name="outcome" value="cancelled">Simulate cancelled payment</button>
        <button class="btn btn-outline" name="outcome" value="pending">Simulate pending payment</button>
      </form>
    <?php elseif (!$sim && $pay['authorization_url']): ?>
      <a class="btn btn-primary btn-block" href="<?= e($pay['authorization_url']) ?>">Continue to Paystack</a>
      <p class="muted small center mt-sm">After paying you'll be brought back here and we'll verify the payment with Paystack before confirming your order.</p>
    <?php else: ?><p class="notice notice-error">This payment attempt is closed. <a href="<?= e(route('order_details', ['id' => $order['id']])) ?>">Open your order</a> to try again.</p><?php endif; ?>
  </div>
</section>
