<?php
// sends the reset password email
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'forgot_password');
rate_limit_or_fail('forgot_password', 5, 900, 'forgot_password');
$c = new CustomerController();
$r = $c->createResetToken(post_str('email', 190));
$devLink = null;
if ($r) {
    $link = route('reset_password', ['token' => $r['token']]);
    $html = MailerClass::wrap('Reset your password', '<p>Hi ' . e($r['user']['first_name']) . ', use the button below to choose a new password. The link works once and expires in 1 hour. If you did not ask for this, you can ignore this email.</p>', $link, 'Reset password');
    $sent = MailerClass::send($r['user']['email'], 'Reset your POOKIES password', $html);
    if (!$sent['ok']) { $devLink = $link; }
}
// same message whether the account exists or not, so nobody can check which emails are registered
flash('success', 'If that email belongs to an account, we have sent a password reset link.');
// if email isn't set up the link only goes in the log, never on screen (or anyone could reset anyone's account)
if ($devLink) { log_error('Password reset link (email not configured) for user #' . (int) $r['user']['id'] . ': ' . $devLink); }
redirect_to('forgot_password');
