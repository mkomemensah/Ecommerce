<?php
// paystack calls this when a payment goes through
// checks the signature so nobody can fake it, and won't double count
require_once __DIR__ . '/../core/core.php';
$raw = file_get_contents('php://input') ?: '';
$r = (new PaymentController())->handleWebhook($raw, (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''));
http_response_code($r['code']);
echo $r['message'];
