<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request.');
}

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login('Please log in to reorder.');

$id = $_POST['order_id'] ?? '';
if (!ctype_digit($id) || (int) $id <= 0) {
    $_SESSION['error'] = 'Invalid order.';
    redirect(url('views/account/orders.php'));
}

$orders = new OrderController();
$items  = $orders->getReorderItems((int) $id, (int) $_SESSION['customer_id']);

if (!$items) {
    $_SESSION['error'] = 'We could not find any items to reorder (they may no longer be sold).';
    redirect(url('views/account/orders.php'));
}

$cart  = new CartController();
$ip    = get_ip();
$added = 0;
$skipped = 0;

foreach ($items as $it) {
    $pid = (int) $it['product_id'];
    if ($cart->isInCart($pid, $ip)) {
        $skipped++;
        continue;
    }
    if ($cart->addToCart($pid, max(1, (int) $it['qty']), $ip, $_SESSION['customer_id'])) {
        $added++;
    }
}

if ($added > 0) {
    $_SESSION['success'] = $added . ' item' . ($added === 1 ? '' : 's') . ' from your past order '
        . ($added === 1 ? 'was' : 'were') . ' added to your cart.'
        . ($skipped ? ' ' . $skipped . ' already in your cart was left as is.' : '');
} elseif ($skipped > 0) {
    $_SESSION['info'] = 'Everything from that order is already in your cart.';
} else {
    $_SESSION['error'] = 'Could not add those items to your cart.';
}

redirect(url('views/cart.php'));
