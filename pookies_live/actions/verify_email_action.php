<?php
// the link in the verify email lands here
require_once __DIR__ . '/../core/core.php';
$token = (string) ($_GET['token'] ?? '');
if ($token !== '' && ctype_xdigit($token) && (new CustomerController())->verifyEmail($token)) {
    flash('success', 'Your email address has been verified. Thank you!');
} else {
    flash('error', 'That verification link is invalid or has expired. You can request a new one from My Account.');
}
redirect_to(is_logged_in() ? 'my_account' : 'login');
