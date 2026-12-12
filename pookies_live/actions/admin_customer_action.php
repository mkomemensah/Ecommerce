<?php
// admin blocks or unblocks a customer
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_customers');
$id = post_int('id'); $ok = (new CustomerController())->setStatus($id, post_str('status', 20));
if ($ok) { admin_log('customer_status', 'user', $id, post_str('status', 20)); }
action_done($ok, $ok ? 'Customer status updated.' : 'Could not update that customer.', 'admin_customers', ['id' => $id]);
