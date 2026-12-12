<?php
// adds a cookie to the cart, works for guests too
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'all_products');
rate_limit_or_fail('add_to_cart', 120, 600, 'cart');
$qty = max(1, min(99, post_int('qty', 1)));
$productId = post_int('product_id');
$r = (new CartController())->addProduct($productId, $qty);
$count = (int) ($_SESSION['cart_count'] ?? 0);
if ($r['ok'] && ($setId = post_int('rec_set'))) {
    (new RecommendationClass())->track($setId, $productId, 'added_to_cart', current_user_id());
}
action_done($r['ok'], $r['message'], 'cart', [], ['cart_count' => $count]);
