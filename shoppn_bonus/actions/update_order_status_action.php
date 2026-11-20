<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request.');
}

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_admin();

$id     = $_POST['order_id'] ?? '';
$status = $_POST['status'] ?? '';

if (!ctype_digit($id) || (int) $id <= 0 || !array_key_exists($status, OrderClass::statuses())) {
    $_SESSION['error'] = 'Invalid order or status.';
    redirect(url('views/admin/orders.php'));
}

$orders = new OrderController();

if ($orders->updateStatus((int) $id, $status)) {
    $_SESSION['success'] = 'Order status updated to ' . OrderClass::statuses()[$status] . '.';
} else {
    $_SESSION['error'] = 'Could not update that order.';
}

redirect(url('views/admin/orders.php'));
