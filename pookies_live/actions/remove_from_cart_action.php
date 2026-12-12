<?php
// removes one item from the cart
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cart');
$r = (new CartController())->remove(post_int('item_id'));
action_done($r['ok'], $r['message'], 'cart', [], ['cart_count' => (int) ($_SESSION['cart_count'] ?? 0)]);
