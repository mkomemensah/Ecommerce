<?php
// resends the verify your email link
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
$c = new CustomerController();
$u = $c->getById(current_user_id());
if ($u && !$u['email_verified_at']) {
    $link = $c->sendVerification($u, $c->createVerificationToken((int) $u['id']));
    if ($link === null) { flash('success', 'Verification email sent. Please check your inbox.'); }
    else { log_error('Verification link (email not configured) for user #' . (int) $u['id'] . ': ' . $link); flash('error', 'We could not send the email right now. Please try again later.'); }
}
redirect_to('my_account');
