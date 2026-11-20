<?php

require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once __DIR__ . '/../../controllers/OrderController.php';

$controller = new OrderController();
$orders     = $controller->getAllOrders();
$statuses   = OrderClass::statuses();

$page_title = 'Manage orders';
require_once __DIR__ . '/../layout/header.php';

?>

<div class="page-head">
    <div>
        <h1>Manage orders</h1>
        <p class="muted">Move orders along. Customers see the new status on their order tracking page.</p>
    </div>
</div>

<?php flash(); ?>

<section class="card">
    <h2>All orders <span class="count"><?php echo count($orders); ?></span></h2>

    <?php if ($orders): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                        <th class="num">Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?php echo e($o['invoice_no']); ?></td>
                        <td><?php echo e($o['customer_name']); ?><br><span class="muted"><?php echo e($o['customer_email']); ?></span></td>
                        <td><?php echo e(date('j M Y', strtotime($o['order_date']))); ?></td>
                        <td class="num">GH&#8373; <?php echo number_format((float) $o['total'], 2); ?></td>
                        <td><span class="pill pill-<?php echo e(strtolower($o['order_status'])); ?>"><?php echo e(ucfirst($o['order_status'])); ?></span></td>
                        <td class="num">
                            <form class="row-actions" action="<?php echo url('actions/update_order_status_action.php'); ?>" method="POST">
                                <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                <label class="sr-only" for="status-<?php echo (int) $o['order_id']; ?>">Status</label>
                                <select name="status" id="status-<?php echo (int) $o['order_id']; ?>">
                                    <?php foreach ($statuses as $key => $label): ?>
                                        <option value="<?php echo e($key); ?>"<?php echo strtolower($o['order_status']) === $key ? ' selected' : ''; ?>><?php echo e($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-small btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No orders yet.</p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
