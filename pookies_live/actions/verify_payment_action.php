<?php
// paystack sends the customer back here
// we double check with paystack ourselves cos the redirect alone proves nothing
require_once __DIR__ . '/../core/core.php';
$ref = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? $_POST['reference'] ?? '');
if ($ref === '' || !preg_match('/^[A-Za-z0-9_\-]+$/', $ref)) { flash('error', 'Missing payment reference.'); redirect_to('my_orders'); }
$r = (new PaymentController())->verify($ref);
if ($r['status'] === 'success') { redirect_to('order_confirmation', ['id' => $r['order_id']]); }
if ($r['status'] === 'error') { flash('error', $r['message']); redirect_to('my_orders'); }
redirect_to('payment_failed', ['ref' => $ref]);
