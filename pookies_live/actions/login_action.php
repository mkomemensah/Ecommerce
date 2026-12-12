<?php
// logs the person in
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'login');
rate_limit_or_fail('login', 30, 900, 'login');
old_set(['email' => $_POST['email'] ?? '']);
$r = (new CustomerController())->authenticate(post_str('email', 190), (string) ($_POST['password'] ?? ''), client_ip());
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect_to('login');
}
old_clear();
complete_login($r['user']);
