<?php
// turns the cart into an order then sends them to pay
require_once __DIR__ . '/../core/core.php';
// codes never have spaces, so "sweet 20" still works
if (isset($_POST['coupon_code']) && is_string($_POST['coupon_code'])) { $_POST['coupon_code'] = strtoupper(preg_replace('/\s+/u', '', $_POST['coupon_code'])); }
action_begin('auth', 'checkout');
rate_limit_or_fail('place_order', 15, 600, 'checkout');
$_SESSION['checkout_old'] = $_POST;
$orders = new OrderController();
$r = $orders->placeOrder(current_user_id(), [
    'recipient_name' => post_str('recipient_name', 160), 'delivery_phone' => post_str('delivery_phone', 30), 'address_line' => post_str('address_line', 255),
    'area' => post_str('area', 120), 'city' => post_str('city', 120), 'zone_id' => post_int('zone_id'), 'instructions' => post_str('instructions', 500),
    'delivery_date' => post_str('delivery_date', 10), 'slot_id' => post_int('slot_id'), 'coupon_code' => strtoupper(post_str('coupon_code', 40)),
    'is_gift' => !empty($_POST['is_gift']), 'gift_recipient_name' => post_str('gift_recipient_name', 160), 'gift_message' => post_str('gift_message', 500), 'gift_occasion' => post_str('gift_occasion', 80),
]);
if (!$r['ok']) { flash('error', $r['error']); redirect_to('checkout'); }
unset($_SESSION['checkout_old'], $_SESSION['coupon_try']);
$pay = (new PaymentController())->initiate((int) $r['order_id'], current_user_id());
if (!$pay['ok']) {
    flash('error', $pay['error'] . ' Your order ' . $r['order_number'] . ' is saved - you can retry payment from My Orders.');
    redirect_to('order_details', ['id' => $r['order_id']]);
}
redirect($pay['redirect']);
