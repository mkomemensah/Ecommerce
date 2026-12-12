<?php
// changes how many of an item is in the cart
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cart');
$r = (new CartController())->updateQty(post_int('item_id'), post_int('qty'));
action_done($r['ok'], $r['message'], 'cart', [], ['cart_count' => (int) ($_SESSION['cart_count'] ?? 0)]);
