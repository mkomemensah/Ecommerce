<?php
// logged in customer changes their password
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
$errors = (new CustomerController())->changePassword(current_user_id(), (string) ($_POST['current_password'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
if ($errors) { flash('error', implode(' ', $errors)); redirect_to('change_password'); }
flash('success', 'Your password has been changed.');
redirect_to('my_account');
