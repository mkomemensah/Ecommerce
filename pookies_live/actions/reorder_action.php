<?php
// puts an old order's items back in the cart at today's prices
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'my_orders');
$r = (new OrderController())->reorder(post_int('order_id'), current_user_id());
if ($r['added'] > 0) { flash('success', $r['added'] . ' item' . ($r['added'] > 1 ? 's' : '') . ' added to your cart at today\'s prices.'); }
if ($r['skipped']) { flash('info', 'Some items could not be added: ' . implode(' ', $r['skipped'])); }
redirect_to($r['added'] > 0 ? 'cart' : 'my_orders');
