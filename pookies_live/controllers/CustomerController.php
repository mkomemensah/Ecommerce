<?php
// customers: accounts, logins, addresses (the actual code is in CustomerClass)
class CustomerController extends BaseController
{
    public function __construct() { $this->svc = new CustomerClass(); }

    // sends the verify email, if email isn't set up it gives back the link instead
    public function sendVerification(array $user, string $token): ?string
    {
        $link = APP_URL . '/actions/verify_email_action.php?token=' . urlencode($token);
        $html = MailerClass::wrap('Verify your email', '<p>Hi ' . e($user['first_name']) . ', welcome to POOKIES! Please confirm your email address. This link works for 24 hours.</p>', $link, 'Verify email');
        $r = MailerClass::send($user['email'], 'Verify your POOKIES account', $html);
        return $r['ok'] ? null : $link;
    }
}
