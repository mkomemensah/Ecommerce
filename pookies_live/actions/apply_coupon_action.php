<?php
// checks a coupon and sends back the new totals
// the server works out the prices, not the browser
require_once __DIR__ . '/../core/core.php';
// codes never have spaces, so "sweet 20" still works
if (isset($_POST['coupon_code']) && is_string($_POST['coupon_code'])) { $_POST['coupon_code'] = strtoupper(preg_replace('/\s+/u', '', $_POST['coupon_code'])); }
action_begin('auth', 'login');
rate_limit_or_fail('coupon', 10, 600, 'checkout');
$code = strtoupper(post_str('coupon_code', 40));
$q = (new OrderController())->quote(current_user_id(), $code, post_int('zone_id') ?: null);
$payload = ['ok' => true, 'subtotal' => $q['subtotal'], 'discount' => $q['discount'], 'delivery_fee' => $q['delivery_fee'], 'total' => $q['total'],
            'coupon_error' => $q['coupon_error'], 'coupon_code' => $q['coupon'] ? $q['coupon']['code'] : null, 'coupon_short' => $q['coupon_short']];
// remember a real code (even if the order's too small for now) so it's still there when they come back from shopping
if ($code === '') { unset($_SESSION['coupon_try']); }
elseif ($q['coupon'] || $q['coupon_short'] !== null) { $_SESSION['coupon_try'] = $code; }
if (wants_json()) { json_out($payload); }
// js off: the whole checkout form came here, keep what they typed so the page comes back filled in
$_SESSION['checkout_old'] = array_diff_key($_POST, array_flip(['csrf_token', 'form_once']));
if ($code !== '') { $q['coupon_error'] ? flash('error', $q['coupon_error']) : flash('success', 'Discount code applied.'); }
redirect(safe_return('checkout'));
