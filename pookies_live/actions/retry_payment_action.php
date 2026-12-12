<?php
// try paying again for an order that didn't go through
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'my_orders');
$pay = (new PaymentController())->initiate(post_int('order_id'), current_user_id());
if (!$pay['ok']) { flash('error', $pay['error']); redirect_to('order_details', ['id' => post_int('order_id')]); }
redirect($pay['redirect']);
