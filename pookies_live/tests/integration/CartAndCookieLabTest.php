<?php
// cart (quantities, stock, ticked items) and cookie lab boxes (checked + priced on the server)
class CartAndCookieLabTest extends PookiesDbTestCase
{
    private CartClass $cart;
    protected function setUp(): void { parent::setUp(); $this->loginAs($this->makeCustomer('Cart')); $this->cart = new CartClass(); }
    private function product(string $slug): array { return (new ProductClass())->getById((int) $this->val('SELECT id FROM pookies_products WHERE slug = ?', [$slug])); }

    public function testAddingAProductUsesTheServerPrice(): void
    {
        $p = $this->product('classic-chocolate-chip');
        $this->assertTrue($this->cart->addProduct((int) $p['id'], 2)['ok']);
        $s = $this->cart->summary();
        $this->assertSame(round((float) $p['price'] * 2, 2), $s['subtotal']);
    }

    public function testQuantityIsCappedAt99(): void
    {
        $p = $this->product('classic-chocolate-chip');
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 500 WHERE id = ?')->execute([$p['id']]);
        $this->cart->addProduct((int) $p['id'], 100000);
        $this->assertSame(99, (int) $this->val('SELECT MAX(quantity) FROM pookies_cart_items'));
    }

    public function testCannotAddMoreThanIsInStock(): void
    {
        $p = $this->product('lemon-blueberry');
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 3 WHERE id = ?')->execute([$p['id']]);
        $this->assertFalse($this->cart->addProduct((int) $p['id'], 5)['ok']);
    }

    public function testOnlyTickedItemsAreChargedAtCheckout(): void
    {
        $a = $this->product('classic-chocolate-chip'); $b = $this->product('peanut-butter-crunch');
        $this->cart->addProduct((int) $a['id'], 1); $this->cart->addProduct((int) $b['id'], 1);
        $bItem = (int) $this->val('SELECT ci.id FROM pookies_cart_items ci JOIN pookies_carts c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.product_id = ?', [current_user_id(), $b['id']]);
        $this->cart->setSelected([$bItem], false);
        $this->assertSame((float) $a['price'], (new CartClass())->summary(current_user_id(), true)['subtotal']);
        $this->assertSame(round((float) $a['price'] + (float) $b['price'], 2), (new CartClass())->summary()['subtotal']);
    }

    public function testCustomersCannotRemoveOtherPeoplesItems(): void
    {
        $other = $this->makeCustomer('Other'); $this->loginAs($other);
        (new CartClass())->addProduct((int) $this->product('classic-chocolate-chip')['id'], 1);
        $otherItem = (int) $this->val('SELECT ci.id FROM pookies_cart_items ci JOIN pookies_carts c ON c.id = ci.cart_id WHERE c.user_id = ?', [$other]);
        $this->loginAs($this->makeCustomer('Me'));
        $this->assertSame(0, (new CartClass())->removeMany([$otherItem]));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_cart_items WHERE id = ?', [$otherItem]));
    }

    public function testCookieLabBoxPriceIsCalculatedOnTheServer(): void
    {
        $size = $this->db->query('SELECT * FROM pookies_box_sizes WHERE quantity = 4 AND is_active = 1')->fetch();
        $ids = array_map('intval', $this->db->query('SELECT id FROM pookies_products WHERE is_cookie_lab_eligible = 1 AND is_active = 1 AND box_surcharge = 0 LIMIT 4')->fetchAll(PDO::FETCH_COLUMN));
        $r = (new CookieLabClass())->createBox((int) $size['id'], $ids, current_user_id(), visitor_id());
        $this->assertTrue($r['ok'], $r['error'] ?? '');
        $this->assertSame((float) $size['price'], (float) $r['total']);
    }

    public function testCookieLabRejectsAnOverfilledBox(): void
    {
        $size = $this->db->query('SELECT * FROM pookies_box_sizes WHERE quantity = 4 AND is_active = 1')->fetch();
        $id = (int) $this->val('SELECT id FROM pookies_products WHERE is_cookie_lab_eligible = 1 LIMIT 1');
        $this->assertFalse((new CookieLabClass())->createBox((int) $size['id'], array_fill(0, 6, $id), current_user_id(), visitor_id())['ok']);
    }

    public function testCookieLabRejectsHiddenCookies(): void
    {
        $size = $this->db->query('SELECT * FROM pookies_box_sizes WHERE quantity = 4 AND is_active = 1')->fetch();
        $id = (int) $this->val('SELECT id FROM pookies_products WHERE is_cookie_lab_eligible = 1 LIMIT 1');
        $this->db->prepare('UPDATE pookies_products SET is_active = 0 WHERE id = ?')->execute([$id]);
        $this->assertFalse((new CookieLabClass())->createBox((int) $size['id'], array_fill(0, 4, $id), current_user_id(), visitor_id())['ok']);
    }
}
