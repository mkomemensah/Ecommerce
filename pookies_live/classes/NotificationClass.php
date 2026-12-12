<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - I used AI to work through validation conditions and troubleshoot
 *   issues involving duplicate subscriptions and invalid email addresses.
 * - I also used AI to correct errors involving database queries, form
 *   submissions and connections between different parts of the application.
 *
 * Independently developed:
 * - Deciding to include newsletter subscriptions.
 * - Determining what customers should be notified about.
 * - Defining how the newsletter subscription process should work.
 * - Deciding how notifications should fit into the customer experience.
 * - Testing the different subscription and notification scenarios.
 *
 * Also applies to: controllers/NotificationController.php,
 * actions/subscribe_newsletter_action.php
 */

// order updates in the app and by email
// the dedupe key stops the same email going twice
class NotificationClass extends db_class
{
    private const COPY = [
        'confirmed'          => ['Order confirmed', 'Your payment is verified and your order is confirmed. We\'ll start baking soon!'],
        'baking'             => ['Baking has started', 'Our bakers have started on your cookies. The kitchen smells amazing.'],
        'quality_check'      => ['Quality check & packaging', 'Your cookies are being checked and carefully packed.'],
        'ready_for_delivery' => ['Ready for delivery', 'Your order is packed and ready to be dispatched.'],
        'out_for_delivery'   => ['Out for delivery', 'Your cookies are on their way to you!'],
        'delivered'          => ['Delivered', 'Your order has been delivered. Enjoy - and tell us what you think!'],
        'cancelled'          => ['Order cancelled', 'Your order has been cancelled. If you paid, we will contact you about your refund.'],
    ];
    private const EMAIL_STATUSES = ['confirmed', 'baking', 'ready_for_delivery', 'out_for_delivery', 'delivered', 'cancelled'];

    // tells the customer their order status changed
    public function notifyStatus(array $order, string $status, string $adminNote = ''): void
    {
        if (!isset(self::COPY[$status])) { return; }
        [$title, $text] = self::COPY[$status];
        $subject = $title . ' - order ' . $order['order_number'];
        $body = $text . ($adminNote !== '' ? ' Note from POOKIES: ' . $adminNote : '');
        $base = 'order:' . $order['id'] . ':' . $status;
        $this->execute("INSERT IGNORE INTO pookies_notifications (user_id, order_id, type, channel, subject, body, status, dedupe_key, sent_at) VALUES (?,?,?,'in_app',?,?,'sent',?,NOW())",
            [$order['user_id'], $order['id'], $status, $subject, $body, $base . ':in_app']);
        if (!in_array($status, self::EMAIL_STATUSES, true)) { return; }
        $new = $this->execute("INSERT IGNORE INTO pookies_notifications (user_id, order_id, type, channel, subject, body, status, dedupe_key) VALUES (?,?,?,'email',?,?,'queued',?)",
            [$order['user_id'], $order['id'], $status, $subject, $body, $base . ':email']);
        if ($new === 0) { return; } // already sent for this status, don't send it twice
        $id = (int) $this->fetchValue('SELECT id FROM pookies_notifications WHERE dedupe_key = ?', [$base . ':email']);
        $this->deliver($id, $order['customer_email'], $title, $text . ($adminNote !== '' ? '<p><em>' . e($adminNote) . '</em></p>' : ''), $order);
    }

    private function deliver(int $id, string $to, string $title, string $htmlBody, array $order): void
    {
        $html = MailerClass::wrap($title, '<p>Hi ' . e(explode(' ', $order['customer_name'])[0]) . ',</p><p>' . $htmlBody . '</p><p style="color:#6B4A3A;font-size:13px">Order ' . e($order['order_number']) . ' &middot; delivery ' . e(date('D j M', strtotime($order['delivery_date']))) . ', ' . e($order['delivery_slot_label']) . '</p>',
            route('order_tracking', ['id' => $order['id']]), 'Track my order');
        $r = MailerClass::send($to, $title . ' - ' . $order['order_number'], $html);
        $this->execute('UPDATE pookies_notifications SET status = ?, error_message = ?, sent_at = ? WHERE id = ?', [$r['status'], $r['error'], $r['ok'] ? now_accra()->format('Y-m-d H:i:s') : null, $id]);
    }

    // admin resends an email that failed
    public function retry(int $id): array
    {
        $n = $this->fetchOne("SELECT * FROM pookies_notifications WHERE id = ? AND channel = 'email' AND status <> 'sent'", [$id]);
        $o = $n ? (new OrderClass())->get((int) $n['order_id']) : null;
        if (!$o) { return ['ok' => false, 'message' => 'Nothing to retry.']; }
        $this->deliver($id, $o['customer_email'], self::COPY[$n['type']][0] ?? $n['subject'], e($n['body']), $o);
        $s = $this->fetchValue('SELECT status FROM pookies_notifications WHERE id = ?', [$id]);
        return ['ok' => $s === 'sent', 'message' => $s === 'sent' ? 'Email sent.' : 'Still not sent (' . $s . '). Check SMTP settings.'];
    }

    public function forUser(int $userId, int $limit = 30): array
    {
        return $this->fetchAll("SELECT * FROM pookies_notifications WHERE user_id = ? AND channel = 'in_app' ORDER BY id DESC LIMIT " . (int) $limit, [$userId]);
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_notifications WHERE user_id = ? AND channel = 'in_app' AND is_read = 0", [$userId]);
    }

    public function markAllRead(int $userId): void { $this->execute("UPDATE pookies_notifications SET is_read = 1 WHERE user_id = ? AND channel = 'in_app'", [$userId]); }

    public function adminList(int $limit = 100): array
    {
        return $this->fetchAll("SELECT n.*, o.order_number, u.email FROM pookies_notifications n JOIN pookies_orders o ON o.id = n.order_id JOIN pookies_users u ON u.id = n.user_id WHERE n.channel = 'email' ORDER BY n.id DESC LIMIT " . (int) $limit);
    }
}
