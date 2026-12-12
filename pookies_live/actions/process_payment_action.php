<?php
// only for testing: lets me pick if a fake payment passes or fails
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'my_orders');
if (!PaymentClass::simulationMode()) { flash('error', 'Simulation is turned off.'); redirect_to('my_orders'); }
$ref = post_str('reference', 80);
$r = (new PaymentController())->simulate($ref, post_str('outcome', 20), current_user_id());
if ($r['status'] === 'success') { redirect_to('order_confirmation', ['id' => $r['order_id']]); }
if ($r['status'] === 'error') { flash('error', $r['message']); redirect_to('my_orders'); }
redirect_to('payment_failed', ['ref' => $ref]);
