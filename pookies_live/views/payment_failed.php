<?php
// payment didn't go through, try again
$ref = (string) ($_GET['ref'] ?? '');
$pay = (new PaymentController())->getByReference($ref);
if (!$pay || (int) $pay['user_id'] !== current_user_id()) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
if ($pay['status'] === 'success') { redirect_to('order_confirmation', ['id' => $pay['order_id']]); }
$st = $pay['status'];
$title = ['failed' => 'Payment unsuccessful', 'cancelled' => 'Payment cancelled', 'pending' => 'Payment pending', 'initiated' => 'Payment not completed'][$st] ?? 'Payment not completed';
$text = ['failed' => 'Your payment did not go through. You have not been charged for this attempt, and your order is saved.', 'cancelled' => 'You cancelled the payment. Your order is saved and nothing was charged.',
         'pending' => 'Your payment is still pending. We only confirm an order once the payment is verified, so please check again in a moment.'][$st] ?? 'The payment was not completed.';
?>
<section class="section">
  <div class="container narrow center">
    <div class="status-icon status-warn" aria-hidden="true">!</div>
    <h1 class="h-md"><?= e($title) ?></h1>
    <p class="lead-sm"><?= e($text) ?></p>
    <p class="muted small">Order <?= e($pay['order_number']) ?><?= $pay['provider'] === 'simulation' ? ' &middot; simulated payment' : '' ?></p>
    <div class="btn-row">
      <?php if ($st === 'pending'): ?>
        <?php if ($pay['provider'] === 'simulation'): ?><a class="btn btn-primary" href="<?= e(route('payment', ['ref' => $ref])) ?>">Back to simulation</a>
        <?php else: ?><a class="btn btn-primary" href="<?= e(action_url('verify_payment_action') . '?reference=' . urlencode($ref)) ?>">Check payment status</a><?php endif; ?>
      <?php else: ?>
        <form action="<?= e(action_url('retry_payment_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $pay['order_id'] ?>"><button class="btn btn-primary">Try payment again</button></form>
      <?php endif; ?>
      <a class="btn btn-outline" href="<?= e(route('order_details', ['id' => $pay['order_id']])) ?>">View order</a>
    </div>
  </div>
</section>
