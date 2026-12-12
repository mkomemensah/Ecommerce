<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - I used AI to help me understand and implement the technical aspects of
 *   integrating Paystack into the application.


 * Independently developed:

 * - Deciding where payment should occur in the checkout process.
 * - Defining how successful and unsuccessful payments should affect orders.
 * - Determining the customer experience for payment retries.
 * - Testing payment scenarios.
 *
 * Also applies to: controllers/PaymentController.php,
 * actions/process_payment_action.php, actions/verify_payment_action.php,
 * actions/retry_payment_action.php, actions/paystack_webhook.php,
 * views/payment.php, views/payment_success.php, views/payment_failed.php
 */






// paystack payments, plus a fake mode for testing
// an order only becomes paid in confirmPayment(), redirects never mark anything paid
// we never touch card details
class PaymentClass extends db_class
{
    // true when there's no paystack key so we use fake payments
    public static function simulationMode(): bool
    {
        return filter_var(env('PAYMENT_SIMULATION', 'true'), FILTER_VALIDATE_BOOLEAN) || !env('PAYSTACK_SECRET_KEY');
    }

    public function getByReference(string $ref): ?array
    {
        return $this->fetchOne('SELECT p.*, o.order_number, o.user_id, o.total AS order_total FROM pookies_payments p JOIN pookies_orders o ON o.id = p.order_id WHERE p.reference = ?', [$ref]);
    }

    public function forOrder(int $orderId): array
    {
        return $this->fetchAll('SELECT * FROM pookies_payments WHERE order_id = ? ORDER BY id DESC', [$orderId]);
    }

    /* ---------- start a payment ---------- */

    // starts the payment and gets the paystack link
    public function initiate(int $orderId, int $userId): array
    {
        $o = $this->fetchOne('SELECT * FROM pookies_orders WHERE id = ? AND user_id = ?', [$orderId, $userId]);
        if (!$o) { return ['ok' => false, 'error' => 'Order not found.']; }
        if ($o['payment_status'] === 'paid') { return ['ok' => false, 'error' => 'This order has already been paid.']; }
        if ($o['status'] === 'cancelled') { return ['ok' => false, 'error' => 'This order was cancelled.']; }
        if ((float) $o['total'] <= 0) { return ['ok' => false, 'error' => 'Invalid order total.']; }
        // if they're retrying, the slot still has to pass the 48h rule
        $sched = (new DeliveryClass())->validateSchedule($o['delivery_date'], (int) $o['delivery_slot_id'], $orderId);
        if (!$sched['ok'] && $o['status'] !== 'pending_payment') { return ['ok' => false, 'error' => $sched['error'] . ' Please place a new order with a new date.']; }
        if (!$sched['ok']) { return ['ok' => false, 'error' => $sched['error']]; }

        $sim = self::simulationMode();
        $ref = 'PKP-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->begin();
        $this->execute("UPDATE pookies_payments SET status = 'cancelled' WHERE order_id = ? AND status IN ('initiated','pending')", [$orderId]);
        $pid = $this->insert('INSERT INTO pookies_payments (order_id, reference, provider, amount, currency, status) VALUES (?,?,?,?,?,?)',
            [$orderId, $ref, $sim ? 'simulation' : 'paystack', $o['total'], $o['currency'], 'initiated']);
        $this->execute("UPDATE pookies_orders SET status = 'pending_payment', payment_status = 'pending' WHERE id = ? AND payment_status <> 'paid'", [$orderId]);
        $this->commit();

        if ($sim) { return ['ok' => true, 'reference' => $ref, 'redirect' => route('payment', ['ref' => $ref])]; }

        $res = $this->paystack('POST', '/transaction/initialize', [
            'email' => $o['customer_email'], 'amount' => (int) round($o['total'] * 100), 'currency' => $o['currency'], 'reference' => $ref,
            'callback_url' => APP_URL . '/actions/verify_payment_action.php', 'metadata' => ['order_id' => $orderId, 'order_number' => $o['order_number']],
        ]);
        if (!$res['ok'] || empty($res['data']['data']['authorization_url'])) {
            $this->execute("UPDATE pookies_payments SET status = 'failed', gateway_response = ? WHERE id = ?", [mb_substr($res['error'] ?? 'Initialisation failed', 0, 250), $pid]);
            log_error('Paystack initialize failed: ' . ($res['error'] ?? json_encode($res['data'])));
            return ['ok' => false, 'error' => 'We could not reach the payment provider. Please try again in a moment.'];
        }
        $this->execute('UPDATE pookies_payments SET access_code = ?, authorization_url = ?, status = ? WHERE id = ?',
            [$res['data']['data']['access_code'] ?? null, $res['data']['data']['authorization_url'], 'pending', $pid]);
        return ['ok' => true, 'reference' => $ref, 'redirect' => $res['data']['data']['authorization_url']];
    }

    /* ---------- paystack HTTP ---------- */

    // talks to the paystack api
    private function paystack(string $method, string $path, ?array $body = null): array
    {
        $secret = (string) env('PAYSTACK_SECRET_KEY', '');
        if ($secret === '') { return ['ok' => false, 'error' => 'Paystack key missing']; }
        $ch = curl_init('https://api.paystack.co' . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret, 'Content-Type: application/json']]);
        if ($body !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
        $raw = curl_exec($ch);
        $err = curl_error($ch); $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) { return ['ok' => false, 'error' => $err ?: 'Network error']; }
        $data = json_decode($raw, true);
        return ['ok' => $http >= 200 && $http < 300 && is_array($data), 'http' => $http, 'data' => is_array($data) ? $data : [], 'error' => $data['message'] ?? 'HTTP ' . $http];
    }

    /* ---------- verification ---------- */

    // asks paystack what really happened with a payment
    public function verify(string $ref): array
    {
        $p = $this->getByReference($ref);
        if (!$p) { return ['status' => 'error', 'message' => 'Unknown payment reference.']; }
        if ($p['status'] === 'success') { return ['status' => 'success', 'message' => 'Payment already confirmed.', 'order_id' => (int) $p['order_id']]; }
        if ($p['provider'] === 'simulation') { return ['status' => $p['status'] === 'initiated' ? 'pending' : $p['status'], 'message' => 'Simulated payment.', 'order_id' => (int) $p['order_id']]; }

        $r = $this->paystack('GET', '/transaction/verify/' . rawurlencode($ref));
        if (!$r['ok']) { log_error('Paystack verify error for ' . $ref . ': ' . $r['error']); return ['status' => 'error', 'message' => 'We could not verify the payment yet.', 'order_id' => (int) $p['order_id']]; }
        $d = $r['data']['data'] ?? [];
        $st = $d['status'] ?? '';
        if ($st === 'success') {
            $c = $this->confirmPayment($ref, ((float) ($d['amount'] ?? 0)) / 100, strtoupper((string) ($d['currency'] ?? '')), $d['channel'] ?? null, 'Paystack: ' . ($d['gateway_response'] ?? 'Approved'));
            return ['status' => $c['ok'] ? 'success' : 'error', 'message' => $c['message'], 'order_id' => (int) $p['order_id']];
        }
        if (in_array($st, ['failed', 'reversed'], true)) { $this->markFailed($ref, 'failed', 'Paystack: ' . ($d['gateway_response'] ?? 'Declined')); return ['status' => 'failed', 'message' => 'The payment was not successful.', 'order_id' => (int) $p['order_id']]; }
        if ($st === 'abandoned') { $this->markFailed($ref, 'cancelled', 'Abandoned by customer'); return ['status' => 'cancelled', 'message' => 'The payment was cancelled.', 'order_id' => (int) $p['order_id']]; }
        $this->execute("UPDATE pookies_payments SET status = 'pending' WHERE reference = ? AND status = 'initiated'", [$ref]);
        return ['status' => 'pending', 'message' => 'Your payment is still being processed.', 'order_id' => (int) $p['order_id']];
    }

    // testing only: the owner picks if it passes or fails
    public function simulate(string $ref, string $outcome, int $userId): array
    {
        $p = $this->getByReference($ref);
        if (!$p || (int) $p['user_id'] !== $userId || $p['provider'] !== 'simulation') { return ['status' => 'error', 'message' => 'Payment not found.']; }
        if ($p['status'] === 'success') { return ['status' => 'success', 'message' => 'Already paid.', 'order_id' => (int) $p['order_id']]; }
        if (!in_array($p['status'], ['initiated', 'pending'], true)) { return ['status' => 'error', 'message' => 'This payment attempt is closed. Start a new one from your order.', 'order_id' => (int) $p['order_id']]; }
        switch ($outcome) {
            case 'success':
                $c = $this->confirmPayment($ref, (float) $p['amount'], $p['currency'], 'simulation', 'SIMULATED: approved');
                return ['status' => $c['ok'] ? 'success' : 'error', 'message' => $c['message'], 'order_id' => (int) $p['order_id']];
            case 'failed':    $this->markFailed($ref, 'failed', 'SIMULATED: declined');       return ['status' => 'failed', 'message' => 'Simulated failure.', 'order_id' => (int) $p['order_id']];
            case 'cancelled': $this->markFailed($ref, 'cancelled', 'SIMULATED: cancelled');   return ['status' => 'cancelled', 'message' => 'Simulated cancellation.', 'order_id' => (int) $p['order_id']];
            default:
                $this->execute("UPDATE pookies_payments SET status = 'pending', gateway_response = 'SIMULATED: pending' WHERE reference = ?", [$ref]);
                return ['status' => 'pending', 'message' => 'Simulated pending payment.', 'order_id' => (int) $p['order_id']];
        }
    }

    public function markFailed(string $ref, string $status, string $message): void
    {
        $status = $status === 'cancelled' ? 'cancelled' : 'failed';
        $this->begin();
        $p = $this->fetchOne('SELECT * FROM pookies_payments WHERE reference = ? FOR UPDATE', [$ref]);
        if ($p && $p['status'] !== 'success') {
            $this->execute('UPDATE pookies_payments SET status = ?, gateway_response = ? WHERE id = ?', [$status, mb_substr($message, 0, 250), $p['id']]);
            $this->execute("UPDATE pookies_orders SET payment_status = ?, status = 'payment_failed' WHERE id = ? AND payment_status <> 'paid'", [$status, $p['order_id']]);
            $this->execute("INSERT INTO pookies_order_status_history (order_id, status, note, is_customer_visible) VALUES (?, 'payment_failed', ?, 1)", [$p['order_id'], $status === 'cancelled' ? 'Payment cancelled' : 'Payment was not successful']);
        }
        $this->commit();
    }

    // the only place an order gets marked paid
    // checks the amount and currency, and it's fine to call twice (webhook + redirect)
    public function confirmPayment(string $ref, float $paidAmount, string $currency, ?string $channel, string $gatewayNote): array
    {
        $this->begin();
        try {
            $p = $this->fetchOne('SELECT * FROM pookies_payments WHERE reference = ? FOR UPDATE', [$ref]);
            if (!$p) { $this->rollback(); return ['ok' => false, 'message' => 'Unknown payment reference.']; }
            if ($p['status'] === 'success') { $this->commit(); return ['ok' => true, 'message' => 'Payment already confirmed.', 'already' => true]; }
            $o = $this->fetchOne('SELECT * FROM pookies_orders WHERE id = ? FOR UPDATE', [$p['order_id']]);
            if (!$o || $o['status'] === 'cancelled') { $this->rollback(); return ['ok' => false, 'message' => 'This order is no longer open for payment.']; }

            if (round($paidAmount, 2) !== round((float) $p['amount'], 2) || round((float) $p['amount'], 2) !== round((float) $o['total'], 2)
                || strtoupper($currency) !== strtoupper($p['currency']) || strtoupper($p['currency']) !== strtoupper($o['currency'])) {
                $this->execute("UPDATE pookies_payments SET status = 'failed', gateway_response = ? WHERE id = ?", ['Amount/currency mismatch: got ' . $paidAmount . ' ' . $currency, $p['id']]);
                $this->commit();
                log_error("Payment $ref amount/currency mismatch (paid $paidAmount $currency, expected {$p['amount']} {$p['currency']})");
                return ['ok' => false, 'message' => 'The amount paid did not match the order total. Please contact us.'];
            }

            $this->execute("UPDATE pookies_payments SET status = 'success', channel = ?, gateway_response = ?, verified_at = NOW() WHERE id = ?", [$channel, mb_substr($gatewayNote, 0, 250), $p['id']]);
            $this->execute("UPDATE pookies_orders SET payment_status = 'paid', status = 'confirmed', paid_at = NOW() WHERE id = ?", [$o['id']]);
            $this->execute("INSERT INTO pookies_order_status_history (order_id, status, note, is_customer_visible) VALUES (?, 'confirmed', ?, 1)",
                [$o['id'], 'Payment verified' . ($p['provider'] === 'simulation' ? ' (development simulation)' : '') . ' - your order is confirmed']);

            $orders = new OrderClass();
            if (!$o['stock_deducted']) {
                $inv = new InventoryClass(); $short = [];
                foreach ($orders->unitsForOrder((int) $o['id']) as $pid => $n) {
                    $have = (int) $this->fetchValue('SELECT stock_qty FROM pookies_products WHERE id = ? FOR UPDATE', [$pid]);
                    $take = min($n, $have);
                    if ($take > 0) { $inv->adjust($pid, -$take, 'sale', 'Order ' . $o['order_number'], null, 'order', (int) $o['id']); }
                    if ($take < $n) { $short[] = "product #$pid short by " . ($n - $take); }
                    $this->execute('UPDATE pookies_products SET limited_sold = limited_sold + ? WHERE id = ? AND is_limited_edition = 1', [$n, $pid]);
                }
                $this->execute('UPDATE pookies_orders SET stock_deducted = 1 WHERE id = ?', [$o['id']]);
                if ($short) { $this->execute("UPDATE pookies_orders SET admin_notes = CONCAT(COALESCE(admin_notes,''), ?) WHERE id = ?", ["[system] STOCK SHORTFALL after payment: " . implode(', ', $short) . "\n", $o['id']]); }
            }
            if ($o['coupon_id'] && (float) $o['discount_total'] > 0) { (new CouponClass())->recordUsage((int) $o['coupon_id'], (int) $o['user_id'], (int) $o['id'], (float) $o['discount_total']); }
            $this->execute("UPDATE pookies_custom_boxes SET status = 'ordered' WHERE id IN (SELECT custom_box_id FROM pookies_order_items WHERE order_id = ? AND custom_box_id IS NOT NULL)", [$o['id']]);
            $receiptId = (new ReceiptClass())->createForPayment((int) $o['id'], (int) $p['id']);
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            log_error('confirmPayment failed for ' . $ref . ': ' . $e->getMessage());
            return ['ok' => false, 'message' => 'We could not finalise your order. Your payment is safe - please contact us with reference ' . $ref . '.'];
        }

        // everything after this is extra, if it fails the order still stays paid
        try { (new CartClass())->clearPurchased((int) $o['user_id'], (int) $o['id']); } catch (Throwable $e) { log_error('cart clear: ' . $e->getMessage()); }
        try { (new RecommendationClass())->attributePurchases((int) $o['id'], (int) $o['user_id']); } catch (Throwable $e) { log_error('rec attribution: ' . $e->getMessage()); }
        try { (new TasteProfileClass())->inferFromPurchases((int) $o['user_id']); } catch (Throwable $e) { log_error('taste infer: ' . $e->getMessage()); }
        try { (new ReceiptClass())->sendEmail($receiptId, null); } catch (Throwable $e) { log_error('receipt email: ' . $e->getMessage()); }
        try { $o['status'] = 'confirmed'; (new NotificationClass())->notifyStatus($o, 'confirmed', ''); } catch (Throwable $e) { log_error('notify: ' . $e->getMessage()); }
        return ['ok' => true, 'message' => 'Payment confirmed.'];
    }

    /* ---------- webhook ---------- */

    // paystack's webhook, checks the signature first
    public function handleWebhook(string $rawBody, string $signature): array
    {
        $secret = (string) env('PAYSTACK_SECRET_KEY', '');
        if ($secret === '' || $signature === '' || !hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature)) { return ['code' => 401, 'message' => 'Invalid signature']; }
        $event = json_decode($rawBody, true);
        $ref = $event['data']['reference'] ?? null;
        if (!is_array($event) || !$ref || empty($event['event'])) { return ['code' => 400, 'message' => 'Malformed event']; }
        // each event only gets handled once even if paystack sends it twice
        $new = $this->execute("INSERT IGNORE INTO pookies_webhook_events (event_key, provider) VALUES (?, 'paystack')", [mb_substr($event['event'] . ':' . $ref, 0, 190)]);
        if ($new === 0) { return ['code' => 200, 'message' => 'Already processed']; }
        if ($event['event'] === 'charge.success') { $this->verify((string) $ref); } // check with paystack, don't just trust what they sent
        return ['code' => 200, 'message' => 'OK'];
    }

    /* ---------- admin ---------- */

    public function recent(int $limit = 50): array
    {
        return $this->fetchAll('SELECT p.*, o.order_number FROM pookies_payments p JOIN pookies_orders o ON o.id = p.order_id ORDER BY p.id DESC LIMIT ' . (int) $limit);
    }
}
