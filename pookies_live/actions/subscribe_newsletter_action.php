<?php
// newsletter sign up in the footer
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'home');
rate_limit_or_fail('newsletter', 5, 3600, 'home');
$ok = (new CustomerController())->subscribe(post_str('email', 190));
action_done($ok, $ok ? 'Thanks for subscribing to POOKIES news!' : 'Please enter a valid email address.', 'home');
