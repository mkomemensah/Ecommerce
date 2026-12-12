<?php
// the whole purchase: cart -> order -> payment -> stock, receipt, cart -> status journey
class OrderJourneyTest extends PookiesDbTestCase
{
    private int $uid; private array $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uid = $this->makeCustomer('Buyer'); $this->loginAs($this->uid);
        $this->p = (new ProductClass())->getById((int) $this->val("SELECT id FROM pookies_products WHERE slug = 'classic-chocolate-chip'"));
        (new CartClass())->addProduct((int) $this->p['id'], 2);
    }

    private function place(array $over = []): array
    {
        $e = (new DeliveryClass())->earliestAvailable();
        $zone = (int) $this->val('SELECT id FROM pookies_delivery_zones WHERE is_active = 1 ORDER BY fee LIMIT 1');
        return (new OrderClass())->placeOrder($this->uid, $over + ['recipient_name' => 'Test Buyer', 'delivery_phone' => '0241234567',
            'address_line' => '12 Oxford Street', 'area' => 'Osu', 'city' => 'Accra', 'zone_id' => $zone, 'delivery_date' => $e['date'], 'slot_id' => $e['slot_id']]);
    }
    private function pay(int $orderId): void
    {
        $pay = new PaymentClass();
        $i = $pay->initiate($orderId, $this->uid); $this->assertTrue($i['ok'], $i['error'] ?? 'initiate failed');
        $s = $pay->simulate($i['reference'], 'success', $this->uid); $this->assertSame('success', $s['status'], $s['message'] ?? '');
    }

    public function testOrderTotalIsSubtotalPlusDeliveryFee(): void
    {
        $r = $this->place(); $this->assertTrue($r['ok'], $r['error'] ?? '');
        $o = $this->db->query('SELECT * FROM pookies_orders WHERE id = ' . (int) $r['order_id'])->fetch();
        $this->assertSame(round((float) $this->p['price'] * 2 + (float) $o['delivery_fee'], 2), (float) $o['total']);
        $this->assertSame('pending_payment', $o['status']);
    }

    public function testOrderNeedsAValidPhone(): void
    { $this->assertFalse($this->place(['delivery_phone' => '12345'])['ok']); }

    public function testOrderRespectsThe48HourRule(): void
    { $this->assertFalse($this->place(['delivery_date' => now_accra()->modify('+1 day')->format('Y-m-d')])['ok']); }

    public function testPaymentConfirmsOrderReducesStockAndIssuesReceipt(): void
    {
        $before = (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]);
        $r = $this->place(); $this->pay($r['order_id']);
        $o = $this->db->query('SELECT status, payment_status FROM pookies_orders WHERE id = ' . (int) $r['order_id'])->fetch();
        $this->assertSame('confirmed', $o['status']); $this->assertSame('paid', $o['payment_status']);
        $this->assertSame($before - 2, (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_receipts WHERE order_id = ?', [$r['order_id']]));
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM pookies_cart_items ci JOIN pookies_carts c ON c.id = ci.cart_id WHERE c.user_id = ?', [$this->uid]));
    }

    public function testPayingTwiceDoesNotReduceStockTwice(): void
    {
        $r = $this->place(); $this->pay($r['order_id']);
        $after = (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]);
        $ref = (string) $this->val("SELECT reference FROM pookies_payments WHERE order_id = ? AND status = 'success'", [$r['order_id']]);
        (new PaymentClass())->confirmPayment($ref, (float) $this->val('SELECT total FROM pookies_orders WHERE id = ?', [$r['order_id']]), 'GHS', 'simulation', 'replay');
        $this->assertSame($after, (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_receipts WHERE order_id = ?', [$r['order_id']]));
    }

    public function testUnpaidOrdersCannotStartBaking(): void
    {
        $r = $this->place();
        $u = (new OrderClass())->updateStatus($r['order_id'], 'baking', '', $this->makeAdmin());
        $this->assertFalse($u['ok']);
    }

    public function testStatusOnlyMovesForward(): void
    {
        $r = $this->place(); $this->pay($r['order_id']); $o = new OrderClass();
        $this->assertTrue($o->updateStatus($r['order_id'], 'baking', 'In the oven', $this->makeAdmin())['ok']);
        $back = $o->updateStatus($r['order_id'], 'confirmed', '', $this->makeAdmin());
        $this->assertFalse($back['ok']); $this->assertStringContainsString('only move forward', $back['message']);
    }

    public function testDeliveredOrdersAreLocked(): void
    {
        $r = $this->place(); $this->pay($r['order_id']); $o = new OrderClass();
        $admin = $this->makeAdmin();
        $this->assertTrue($o->updateStatus($r['order_id'], 'delivered', '', $admin)['ok']);
        $this->assertFalse($o->updateStatus($r['order_id'], 'cancelled', '', $admin)['ok']);
    }

    public function testCancellingAPaidOrderReturnsTheStock(): void
    {
        $before = (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]);
        $r = $this->place(); $this->pay($r['order_id']);
        $this->assertTrue((new OrderClass())->updateStatus($r['order_id'], 'cancelled', 'Customer asked', $this->makeAdmin())['ok']);
        $this->assertSame($before, (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$this->p['id']]));
    }

    public function testCustomersOnlySeeTheirOwnOrders(): void
    {
        $r = $this->place();
        $this->assertNotNull((new OrderClass())->getForUser($r['order_id'], $this->uid));
        $this->assertNull((new OrderClass())->getForUser($r['order_id'], $this->makeCustomer('Stranger')));
    }
}
