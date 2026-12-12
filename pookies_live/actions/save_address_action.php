<?php
// saves a new address or edits one
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
$id = post_int('address_id') ?: null;
$r = (new CustomerController())->saveAddress(current_user_id(), $_POST, $id);
action_done($r['ok'], $r['ok'] ? 'Address saved.' : implode(' ', $r['errors']), 'my_account');
