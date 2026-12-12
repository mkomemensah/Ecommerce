<?php
// customer removes a saved address
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
$ok = (new CustomerController())->deleteAddress(current_user_id(), post_int('address_id'));
action_done($ok, $ok ? 'Address removed.' : 'Address not found.', 'my_account');
