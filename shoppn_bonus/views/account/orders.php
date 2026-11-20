<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_login('Please log in to see your orders.');

$controller = new OrderController();
$orders = $controller->getOrdersByCustomer((int) $_SESSION['customer_id']);

$page_title = 'My orders';
require_once __DIR__ . '/../layout/header.php';

?>

<div class="page-head">
    <div>
        <h1>My orders</h1>
        <p class="muted">Track your purchases and buy your favourites again.</p>
    </div>
    <a class="btn btn-ghost" href="<?php echo url('views/account/my_account.php'); ?>">My account</a>
</div>

<?php flash(); ?>

<?php if ($orders): ?>
    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th class="num">Items</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                        <th class="num">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?php echo e($o['invoice_no']); ?></td>
                        <td><?php echo e(date('j M Y', strtotime($o['order_date']))); ?></td>
                        <td class="num"><?php echo (int) $o['item_count']; ?></td>
                        <td class="num">GH&#8373; <?php echo number_format((float) $o['total'], 2); ?></td>
                        <td><span class="pill pill-<?php echo e(strtolower($o['order_status'])); ?>"><?php echo e(ucfirst($o['order_status'])); ?></span></td>
                        <td class="num">
                            <div class="row-actions">
                                <a class="btn btn-small btn-ghost" href="order_detail.php?order_id=<?php echo (int) $o['order_id']; ?>">Track</a>
                                <form action="<?php echo url('actions/reorder_action.php'); ?>" method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                    <button type="submit" class="btn btn-small btn-primary">Buy again</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <div class="empty">
        <h3>No orders yet</h3>
        <p>When you complete a purchase, it will show up here.</p>
        <div class="form-actions" style="justify-content:center">
            <a class="btn btn-primary" href="<?php echo url('index.php'); ?>">Start shopping</a>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
