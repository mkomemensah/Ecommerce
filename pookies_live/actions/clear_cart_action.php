<?php
// empties the whole cart
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cart');
(new CartController())->clear();
action_done(true, 'Your cart is now empty.', 'cart', [], ['cart_count' => 0]);
