<?php
// customer deletes their own account (needs their password)
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
if (empty($_POST['confirm_delete']) || !(new CustomerController())->deleteAccount(current_user_id(), (string) ($_POST['password'] ?? ''))) {
    flash('error', 'We could not delete your account. Check your password and the confirmation box (admin accounts cannot be deleted here).');
    redirect_to('my_account');
}
logout_user();
flash('success', 'Your account has been deleted and your personal details removed. Past orders are kept anonymously for our records.');
redirect_to('home');
