<?php
// ticking / unticking cart items, or removing a few at once
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cart');
rate_limit_or_fail('cart_select', 300, 600, 'cart');
$ids = array_map('intval', (array) ($_POST['item_ids'] ?? []));
$op = post_str('op', 10);
$cart = new CartController();
if ($op === 'remove') {
    $n = $cart->removeMany($ids);
    action_done($n > 0, $n > 0 ? $n . ' item' . ($n === 1 ? '' : 's') . ' removed from your cart.' : 'Nothing was removed.', 'cart', [], ['cart_count' => (int) ($_SESSION['cart_count'] ?? 0)]);
}
$cart->setSelected($ids, $op !== 'unselect');
$s = $cart->summary(null, true);
action_done(true, 'Selection updated.', 'cart', [], ['subtotal' => $s['subtotal'], 'subtotal_text' => format_money($s['subtotal']), 'count' => $s['count'], 'problems' => $s['problems'], 'cart_count' => (int) ($_SESSION['cart_count'] ?? 0)]);
