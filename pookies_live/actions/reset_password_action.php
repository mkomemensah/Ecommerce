<?php
// sets the new password from the reset link
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'forgot_password');
rate_limit_or_fail('reset_password', 10, 900, 'forgot_password');
$token = post_str('token', 128);
$errors = (new CustomerController())->resetPassword($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
if ($errors) {
    flash('error', implode(' ', $errors));
    redirect_to('reset_password', ['token' => $token]);
}
flash('success', 'Your password has been updated. Please log in.');
redirect_to('login');
