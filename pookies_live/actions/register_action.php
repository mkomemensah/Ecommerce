<?php
// creates the account then sends them to log in
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'register');
rate_limit_or_fail('register', 5, 3600, 'register');
old_set($_POST);
$customers = new CustomerController();
$r = $customers->register($_POST);
if (!$r['ok']) {
    form_errors_set($r['errors']);
    flash('error', 'Please check the highlighted fields.');
    redirect_to('register');
}
old_clear();
form_errors_clear();
// send them to log in with their email filled in
// their guest cart and quiz answers get picked up when they log in
old_set(['email' => (string) ($_POST['email'] ?? '')]);
flash('success', 'Welcome to POOKIES! Your account is ready. Please log in to continue.');
redirect_to('login');
