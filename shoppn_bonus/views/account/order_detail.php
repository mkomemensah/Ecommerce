<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_login('Please log in to see your order.');

$id = $_GET['order_id'] ?? '';
if (!ctype_digit($id) || (int) $id <= 0) {
    redirect(url('views/account/orders.php'));
}

$cart  = new CartController();
$order = $cart->getOrderById((int) $id, (int) $_SESSION['customer_id']);

if (!$order) {
    $_SESSION['error'] = 'We could not find that order.';
    redirect(url('views/account/orders.php'));
}

$o = $order['order'];

$stages  = OrderClass::statuses();
$keys    = array_keys($stages);
$current = array_search(strtolower($o['order_status']), $keys, true);
if ($current === false) {
    $current = 0;
}

$page_title = 'Order #' . $o['invoice_no'];
require_once __DIR__ . '/../layout/header.php';

?>

<div class="page-head">
    <div>
        <h1>Order #<?php echo e($o['invoice_no']); ?></h1>
        <p class="muted">Placed on <?php echo e(date('j M Y', strtotime($o['order_date']))); ?></p>
    </div>
    <a class="btn btn-ghost" href="orders.php">All orders</a>
</div>

<?php flash(); ?>

<section class="card">
    <h2>Order progress</h2>
    <ol class="track">
        <?php foreach ($keys as $i => $key): ?>
            <li class="track-step<?php echo $i < $current ? ' is-done' : ($i === $current ? ' is-current' : ''); ?>">
                <span class="track-dot" aria-hidden="true"><?php echo $i <= $current ? '&#10003;' : ($i + 1); ?></span>
                <span class="track-label"><?php echo e($stages[$key]); ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <p class="muted">
        <?php if ($current === count($keys) - 1): ?>
            Your order has been delivered. Enjoy!
        <?php else: ?>
            Current status: <strong><?php echo e($stages[$keys[$current]]); ?></strong>. This page updates when the shop moves your order along.
        <?php endif; ?>
    </p>
</section>

<section class="card" style="margin-top:1.25rem">
    <h2>Items</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr>
            </thead>
            <tbody>
            <?php foreach ($order['items'] as $it): ?>
                <tr>
                    <td><?php echo e($it['product_title']); ?></td>
                    <td class="num"><?php echo (int) $it['qty']; ?></td>
                    <td class="num">GH&#8373; <?php echo number_format((float) $it['product_price'], 2); ?></td>
                    <td class="num">GH&#8373; <?php echo number_format((int) $it['qty'] * (float) $it['product_price'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="3">Total paid</th><th class="num">GH&#8373; <?php echo number_format($order['total'], 2); ?></th></tr>
            </tfoot>
        </table>
    </div>
</section>

<div class="form-actions no-print" style="margin-top:1.25rem">
    <form action="<?php echo url('actions/reorder_action.php'); ?>" method="POST">
        <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
        <button type="submit" class="btn btn-primary">Buy again</button>
    </form>
    <a class="btn btn-ghost" href="<?php echo url('views/payment_success.php?order_id=' . (int) $o['order_id']); ?>">View invoice</a>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
