<?php
/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - I identified what should happen after checkout, including creating an order,
 *   recording the products purchased and associating the order with the correct customer.
 * - For order tracking, I used AI to help retrieve and display the different
 *   stages of an order and ensure that the corresponding information was available
 *   to the customer.
 * - I also used AI to troubleshoot issues involving order details, customer records
 *   and the relationship between orders and their individual items.
 *
 * Independently developed:
 * - Defining the order process and information to be recorded.
 * - Deciding which order statuses customers should see.
 * - Determining how order history and tracking should work.
 * - Deciding how customers should access and reorder previous purchases.
 * - Testing the different stages of the order process.
 *
 * Also applies to: controllers/OrderController.php,
 * actions/reorder_action.php, views/order_tracking.php,
 * views/order_confirmation.php, views/account/my_orders.php,
 * views/account/order_details.php, views/layout/timeline.php
 */






// orders: prices, placing them, status changes, reorder, admin lists
// all the totals are worked out here, not in the browser
class OrderClass extends db_class
{
    public const JOURNEY = ['confirmed', 'baking', 'quality_check', 'ready_for_delivery', 'out_for_delivery', 'delivered'];
    // the only occasions the dropdown has, anything else sent in gets dropped
    public const GIFT_OCCASIONS = ['Birthday', 'Anniversary', 'Thank you', 'Congratulations', 'Get well soon', 'Just because', 'Holiday'];

    /* ---------- quote ---------- */

    // works out subtotal, discount, delivery and total
    public function quote(int $userId, ?string $couponCode, ?int $zoneId): array
    {
        $cart = (new CartClass())->summary($userId, true);
        $subtotal = $cart['subtotal'];
        $discount = 0.0; $coupon = null; $couponError = null; $short = null; $min = null;
        if ($couponCode !== null && trim($couponCode) !== '') {
            $v = (new CouponClass())->validate($couponCode, $subtotal, $userId);
            if ($v['ok']) { $discount = $v['discount']; $coupon = $v['coupon']; } else { $couponError = $v['error']; $short = $v['short'] ?? null; $min = $v['min'] ?? null; }
        }
        $fee = 0.0;
        if ($zoneId && ($z = (new DeliveryClass())->getZone($zoneId))) { $fee = (float) $z['fee']; }
        return ['subtotal' => $subtotal, 'discount' => $discount, 'delivery_fee' => $fee, 'total' => round($subtotal - $discount + $fee, 2),
                'coupon' => $coupon, 'coupon_error' => $couponError, 'coupon_short' => $short, 'coupon_min' => $min, 'cart' => $cart];
    }

    /* ---------- create ---------- */

    // order numbers like PK-XXXXXX
    private function newOrderNumber(): string
    {
        do { $n = 'PK-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)); }
        while ($this->fetchValue('SELECT id FROM pookies_orders WHERE order_number = ?', [$n]));
        return $n;
    }

    // turns the cart into an order, all in one transaction so it can't half save
    public function placeOrder(int $userId, array $d): array
    {
        $user = (new CustomerClass())->getById($userId);
        if (!$user || $user['status'] !== 'active') { return ['ok' => false, 'error' => 'Your account cannot place orders.']; }
        if (filter_var(env('REQUIRE_EMAIL_VERIFICATION', 'false'), FILTER_VALIDATE_BOOLEAN) && !$user['email_verified_at']) {
            return ['ok' => false, 'error' => 'Please verify your email address before ordering.'];
        }
        $recipient = trim($d['recipient_name'] ?? ''); $line = trim($d['address_line'] ?? '');
        $phone = normalise_gh_phone($d['delivery_phone'] ?? '');
        $zoneId = (int) ($d['zone_id'] ?? 0);
        if ($recipient === '' || $line === '') { return ['ok' => false, 'error' => 'Please enter the recipient name and delivery address.']; }
        if ($phone === null) { return ['ok' => false, 'error' => 'Please enter a valid Ghana phone number for delivery.']; }
        $delivery = new DeliveryClass();
        if (!$delivery->getZone($zoneId)) { return ['ok' => false, 'error' => 'Please choose a delivery zone.']; }
        $isGift = !empty($d['is_gift']);

        $lab = new CookieLabClass();
        $this->begin();
        try {
            $this->fetchValue('SELECT id FROM pookies_delivery_slots WHERE id = ? FOR UPDATE', [(int) ($d['slot_id'] ?? 0)]); // locks the slot so two orders can't both grab the last space
            $sched = $delivery->validateSchedule((string) ($d['delivery_date'] ?? ''), (int) ($d['slot_id'] ?? 0));
            if (!$sched['ok']) { $this->rollback(); return ['ok' => false, 'error' => $sched['error']]; }

            $cartLines = (new CartClass())->summary($userId, true);
            foreach ($cartLines['lines'] as $l) { if ($l['type'] === 'custom_box') { $lab->repriceBox((int) $l['custom_box_id']); } }
            $q = $this->quote($userId, $d['coupon_code'] ?? null, $zoneId);
            if ($q['cart']['empty']) { $this->rollback(); return ['ok' => false, 'error' => 'Your cart is empty.']; }
            if ($q['cart']['problems']) { $this->rollback(); return ['ok' => false, 'error' => implode(' ', $q['cart']['problems'])]; }
            if (!empty($d['coupon_code']) && $q['coupon_error']) { $this->rollback(); return ['ok' => false, 'error' => $q['coupon_error']]; }
            if ($q['total'] <= 0) { $this->rollback(); return ['ok' => false, 'error' => 'The order total must be greater than zero.']; }

            $number = $this->newOrderNumber();
            $slot = $sched['slot'];
            $orderId = $this->insert("INSERT INTO pookies_orders (order_number, user_id, customer_name, customer_email, customer_phone, subtotal, discount_total, delivery_fee, total, currency,
                    coupon_id, coupon_code, status, payment_status, delivery_zone_id, delivery_slot_id, delivery_date, delivery_slot_label, delivery_start,
                    delivery_recipient, delivery_phone, delivery_address, delivery_area, delivery_city, delivery_instructions,
                    is_gift, gift_recipient_name, gift_recipient_phone, gift_message, gift_occasion)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'pending_payment','pending', ?,?,?,?,?, ?,?,?,?,?,?, ?,?,?,?,?)",
                [$number, $userId, $user['first_name'] . ' ' . $user['last_name'], $user['email'], $user['phone'], $q['subtotal'], $q['discount'], $q['delivery_fee'], $q['total'], APP_CURRENCY,
                 $q['coupon']['id'] ?? null, $q['coupon']['code'] ?? null,
                 $zoneId, $slot['id'], $d['delivery_date'], $slot['label'], $sched['start']->format('Y-m-d H:i:s'),
                 mb_substr($recipient, 0, 160), $phone, mb_substr($line, 0, 255), mb_substr(trim($d['area'] ?? ''), 0, 120), mb_substr(trim($d['city'] ?? 'Accra'), 0, 120) ?: 'Accra', mb_substr(trim($d['instructions'] ?? ''), 0, 500) ?: null,
                 $isGift ? 1 : 0, $isGift ? mb_substr(trim($d['gift_recipient_name'] ?? $recipient), 0, 160) : null, $isGift ? ($phone) : null,
                 $isGift ? mb_substr(trim($d['gift_message'] ?? ''), 0, 500) : null, $isGift && in_array($d['gift_occasion'] ?? '', self::GIFT_OCCASIONS, true) ? $d['gift_occasion'] : null]);

            foreach ($q['cart']['lines'] as $l) {
                if ($l['type'] === 'product') {
                    $this->execute("INSERT INTO pookies_order_items (order_id, item_type, product_id, name_snapshot, unit_price, quantity, line_total) VALUES (?, 'product', ?, ?, ?, ?, ?)",
                        [$orderId, $l['product_id'], $l['name'], $l['unit_price'], $l['qty'], $l['line_total']]);
                } else {
                    $b = $l['details'];
                    $snap = ['size' => (int) $b['box_quantity'], 'slots' => array_map(fn($s) => ['position' => (int) $s['slot_position'], 'product_id' => (int) $s['product_id'], 'name' => $s['name'], 'surcharge' => $s['surcharge_now']], $b['slots'])];
                    $this->execute("INSERT INTO pookies_order_items (order_id, item_type, custom_box_id, name_snapshot, unit_price, quantity, line_total, details_snapshot) VALUES (?, 'custom_box', ?, ?, ?, 1, ?, ?)",
                        [$orderId, $l['custom_box_id'], $l['name'], $l['unit_price'], $l['line_total'], json_encode($snap)]);
                }
            }
            $this->execute("INSERT INTO pookies_order_status_history (order_id, status, note, is_customer_visible, changed_by) VALUES (?, 'pending_payment', 'Order placed - awaiting payment', 1, ?)", [$orderId, $userId]);
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            log_error('placeOrder failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'We could not create your order. Please try again.'];
        }
        return ['ok' => true, 'order_id' => $orderId, 'order_number' => $number];
    }

    /* ---------- reads ---------- */

    public function get(int $id): ?array
    {
        return $this->fetchOne('SELECT o.*, z.name AS zone_name FROM pookies_orders o LEFT JOIN pookies_delivery_zones z ON z.id = o.delivery_zone_id WHERE o.id = ?', [$id]);
    }

    // customers can only load their own orders
    public function getForUser(int $id, int $userId): ?array
    {
        $o = $this->get($id);
        return $o && (int) $o['user_id'] === $userId ? $o : null;
    }

    public function items(int $orderId): array
    {
        $rows = $this->fetchAll('SELECT * FROM pookies_order_items WHERE order_id = ? ORDER BY id', [$orderId]);
        foreach ($rows as &$r) { $r['details'] = $r['details_snapshot'] ? json_decode($r['details_snapshot'], true) : null; }
        return $rows;
    }

    public function history(int $orderId, bool $customerOnly = true): array
    {
        return $this->fetchAll('SELECT h.*, u.first_name AS admin_name FROM pookies_order_status_history h LEFT JOIN pookies_users u ON u.id = h.changed_by WHERE h.order_id = ?'
            . ($customerOnly ? ' AND h.is_customer_visible = 1' : '') . ' ORDER BY h.id', [$orderId]);
    }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT o.*, (SELECT COUNT(*) FROM pookies_order_items WHERE order_id = o.id) AS item_lines, r.id AS receipt_id FROM pookies_orders o
            LEFT JOIN pookies_receipts r ON r.order_id = o.id WHERE o.user_id = ? ORDER BY o.id DESC', [$userId]);
    }

    public function adminList(array $f, int $limit = 25, int $offset = 0): array
    {
        [$where, $params] = $this->adminWhere($f);
        return $this->fetchAll("SELECT o.*, r.receipt_number FROM pookies_orders o LEFT JOIN pookies_receipts r ON r.order_id = o.id WHERE $where ORDER BY o.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params);
    }

    // how many orders are at each status (for the admin)
    public function statusCounts(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT status, COUNT(*) n FROM pookies_orders GROUP BY status') as $r) { $out[$r['status']] = (int) $r['n']; }
        return $out;
    }

    public function adminCount(array $f): int
    {
        [$where, $params] = $this->adminWhere($f);
        return (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders o WHERE $where", $params);
    }

    private function adminWhere(array $f): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['q'])) { $like = '%' . $f['q'] . '%'; $w[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ?)'; array_push($p, $like, $like, $like, $like); }
        if (!empty($f['status'])) { $w[] = 'o.status = ?'; $p[] = $f['status']; }
        if (!empty($f['payment_status'])) { $w[] = 'o.payment_status = ?'; $p[] = $f['payment_status']; }
        if (!empty($f['from'])) { $w[] = 'DATE(o.placed_at) >= ?'; $p[] = $f['from']; }
        if (!empty($f['to'])) { $w[] = 'DATE(o.placed_at) <= ?'; $p[] = $f['to']; }
        return [implode(' AND ', $w), $p];
    }

    /* ---------- status journey (admin) ---------- */

    // admin moves an order along, and emails the customer
    public function updateStatus(int $orderId, string $status, string $note, int $adminId): array
    {
        $allowed = array_merge(self::JOURNEY, ['cancelled']);
        if (!in_array($status, $allowed, true)) { return ['ok' => false, 'message' => 'Invalid status.']; }
        $o = $this->get($orderId);
        if (!$o) { return ['ok' => false, 'message' => 'Order not found.']; }
        if ($o['status'] === 'cancelled') { return ['ok' => false, 'message' => 'This order is cancelled and can no longer be changed.']; }
        if ($status !== 'cancelled' && $o['payment_status'] !== 'paid') { return ['ok' => false, 'message' => 'Only paid orders can move through the baking journey.']; }
        if ($o['status'] === 'delivered' && $status !== 'delivered') { return ['ok' => false, 'message' => 'This order has already been delivered, so its status can\'t change. Add a note instead.']; }
        $cur = array_search($o['status'], self::JOURNEY, true); $new = array_search($status, self::JOURNEY, true);
        if ($cur !== false && $new !== false && $new < $cur) { return ['ok' => false, 'message' => 'Orders only move forward. It is already at "' . status_label($o['status']) . '".']; }
        $note = mb_substr(trim($note), 0, 500);
        if ($o['status'] === $status) {
            if ($note === '') { return ['ok' => true, 'message' => 'No change - the order is already at that status.']; }
            $this->execute('INSERT INTO pookies_order_status_history (order_id, status, note, is_customer_visible, changed_by) VALUES (?,?,?,1,?)', [$orderId, $status, $note, $adminId]);
            return ['ok' => true, 'message' => 'Note added to the timeline (no duplicate notification sent).'];
        }
        $this->begin();
        try {
            $this->execute('UPDATE pookies_orders SET status = ? WHERE id = ?', [$status, $orderId]);
            $this->execute('INSERT INTO pookies_order_status_history (order_id, status, note, is_customer_visible, changed_by) VALUES (?,?,?,1,?)', [$orderId, $status, $note !== '' ? $note : null, $adminId]);
            if ($status === 'cancelled') { $this->restoreStock($o, $adminId); }
            $this->commit();
        } catch (Throwable $e) { $this->rollback(); log_error('updateStatus: ' . $e->getMessage()); return ['ok' => false, 'message' => 'Could not update the order.']; }
        $o['status'] = $status;
        try { (new NotificationClass())->notifyStatus($o, $status, $note); } catch (Throwable $e) { log_error('notifyStatus: ' . $e->getMessage()); }
        return ['ok' => true, 'message' => 'Order moved to "' . status_label($status) . '".'];
    }

    // puts stock back when a paid order is cancelled
    private function restoreStock(array $o, int $adminId): void
    {
        if (!$o['stock_deducted']) { return; }
        $inv = new InventoryClass();
        foreach ($this->unitsForOrder((int) $o['id']) as $pid => $n) {
            $inv->adjust($pid, $n, 'cancellation', 'Order ' . $o['order_number'] . ' cancelled', $adminId, 'order', (int) $o['id']);
            $this->execute('UPDATE pookies_products SET limited_sold = GREATEST(0, limited_sold - ?) WHERE id = ? AND is_limited_edition = 1', [$n, $pid]);
        }
        $this->execute('UPDATE pookies_orders SET stock_deducted = 0 WHERE id = ?', [$o['id']]);
    }

    // units per cookie, counting the ones inside custom boxes too
    public function unitsForOrder(int $orderId): array
    {
        $u = [];
        foreach ($this->fetchAll("SELECT product_id, SUM(quantity) q FROM pookies_order_items WHERE order_id = ? AND item_type = 'product' AND product_id IS NOT NULL GROUP BY product_id", [$orderId]) as $r) { $u[(int) $r['product_id']] = (int) $r['q']; }
        foreach ($this->fetchAll("SELECT cbi.product_id, COUNT(*) q FROM pookies_order_items oi JOIN pookies_custom_box_items cbi ON cbi.custom_box_id = oi.custom_box_id WHERE oi.order_id = ? AND oi.item_type = 'custom_box' GROUP BY cbi.product_id", [$orderId]) as $r) {
            $u[(int) $r['product_id']] = ($u[(int) $r['product_id']] ?? 0) + (int) $r['q'];
        }
        return $u;
    }

    public function addAdminNote(int $orderId, string $note, string $adminName): void
    {
        $line = '[' . now_accra()->format('Y-m-d H:i') . ' ' . $adminName . '] ' . mb_substr(trim($note), 0, 500);
        $this->execute("UPDATE pookies_orders SET admin_notes = CONCAT(COALESCE(admin_notes, ''), ?, '\n') WHERE id = ?", [$line, $orderId]);
    }

    /* ---------- reorder ---------- */

    // puts an old order back in the cart at today's prices
    public function reorder(int $orderId, int $userId): array
    {
        $o = $this->getForUser($orderId, $userId);
        if (!$o) { return ['added' => 0, 'skipped' => ['Order not found.']]; }
        $cart = new CartClass(); $lab = new CookieLabClass(); $added = 0; $skipped = [];
        foreach ($this->items($orderId) as $it) {
            if ($it['item_type'] === 'product' && $it['product_id']) {
                $r = $cart->addProduct((int) $it['product_id'], (int) $it['quantity']);
                $r['ok'] ? $added++ : $skipped[] = $r['message'];
            } elseif ($it['item_type'] === 'custom_box' && $it['custom_box_id']) {
                $r = $lab->cloneBox((int) $it['custom_box_id'], $userId, visitor_id());
                if ($r['ok']) { $cart->addCustomBox((int) $r['box_id']); $added++; } else { $skipped[] = $it['name_snapshot'] . ': ' . $r['error']; }
            }
        }
        return ['added' => $added, 'skipped' => $skipped];
    }

    /* ---------- admin: what's in each custom box ---------- */

    // items for a few orders at once with a photo each (for my orders)
    public function itemsForOrders(array $orderIds): array
    {
        $orderIds = array_values(array_filter(array_map('intval', $orderIds)));
        if (!$orderIds) { return []; }
        $in = implode(',', array_fill(0, count($orderIds), '?'));
        $rows = $this->fetchAll("SELECT oi.*, p.primary_image, p.slug FROM pookies_order_items oi LEFT JOIN pookies_products p ON p.id = oi.product_id WHERE oi.order_id IN ($in) ORDER BY oi.id", $orderIds);
        $imgs = [];
        foreach ($this->fetchAll('SELECT id, primary_image FROM pookies_products') as $p) { $imgs[(int) $p['id']] = $p['primary_image']; }
        $out = [];
        foreach ($rows as $r) {
            $r['images'] = [];
            $r['cookies'] = []; // one entry per cookie: ['img' => ..., 'name' => ...]
            if ($r['item_type'] === 'custom_box' && $r['details_snapshot']) {
                $d = json_decode($r['details_snapshot'], true);
                foreach (array_unique(array_column($d['slots'] ?? [], 'product_id')) as $pid) { if (isset($imgs[(int) $pid])) { $r['images'][] = $imgs[(int) $pid]; } }
                foreach ($d['slots'] ?? [] as $sl) { $r['cookies'][] = ['img' => $imgs[(int) ($sl['product_id'] ?? 0)] ?? null, 'name' => $sl['name'] ?? 'Cookie']; }
            } elseif ($r['primary_image']) {
                $r['images'][] = $r['primary_image'];
                for ($k = 0; $k < min(24, (int) $r['quantity']); $k++) { $r['cookies'][] = ['img' => $r['primary_image'], 'name' => $r['name_snapshot']]; }
            }
            $out[(int) $r['order_id']][] = $r;
        }
        return $out;
    }

    public function customBoxLines(int $orderId): array
    {
        return array_values(array_filter($this->items($orderId), fn($i) => $i['item_type'] === 'custom_box'));
    }
}
