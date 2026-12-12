<?php
// cookie lab "add to cart"
// the server checks the whole box again so nobody can fiddle with it
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'cookie_lab');
rate_limit_or_fail('custom_box', 30, 600, 'cookie_lab');
$slots = json_decode((string) ($_POST['slots'] ?? '[]'), true);
if (!is_array($slots)) { json_out(['ok' => false, 'message' => 'Invalid box data.'], 422); }
$r = (new CookieLabController())->addBoxToCart(post_int('box_size_id'), array_values($slots));
if (!$r['ok']) { json_out(['ok' => false, 'message' => $r['error']], 422); }
json_out(['ok' => true, 'message' => 'Your custom box is in the cart!', 'cart_count' => $r['cart_count'], 'total' => $r['total'], 'cart_url' => route('cart')]);
