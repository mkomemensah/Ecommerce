<?php
// deleting categories, brands and cookies: nothing is really removed, what's inside is looked after, and it can all be restored
class SafeDeleteTest extends PookiesDbTestCase
{
    private function cat(string $name, array $productIds): int
    {
        $c = new CategoryClass(); $r = $c->save(['name' => $name . ' ' . bin2hex(random_bytes(2)), 'is_active' => 1], null);
        $this->assertTrue($r['ok']); $c->setProducts((int) $r['id'], $productIds); return (int) $r['id'];
    }
    private function newProduct(): int
    {
        $sku = 'TST-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->prepare("INSERT INTO pookies_products (sku, name, slug, price, stock_qty, is_active) VALUES (?, ?, ?, 20, 50, 1)")->execute([$sku, 'Test Cookie ' . $sku, strtolower($sku)]);
        return (int) $this->db->lastInsertId();
    }

    public function testCategoryWithCookiesOnlyThereNeedsThemMovedFirst(): void
    {
        $c = new CategoryClass(); $pid = $this->newProduct();
        $from = $this->cat('Only Here', [$pid]); $to = $this->cat('New Home', []);
        $r = $c->delete($from); $this->assertFalse($r['ok']); $this->assertTrue($r['needs_move']);
        $this->assertNotNull($c->find($from));                                            // nothing happened yet
        $r = $c->delete($from, $to); $this->assertTrue($r['ok']); $this->assertSame(1, $r['moved']);
        $this->assertNull($c->find($from));                                               // gone from admin + shop
        $this->assertNotContains($from, array_map('intval', array_column($c->all(), 'id')));
        $this->assertContains($pid, $c->productIdsByCategory()[$to]);                    // the cookie moved
        $slug = $this->val('SELECT slug FROM pookies_categories WHERE id = ?', [$to]);
        $this->assertContains($pid, array_map('intval', array_column((new ProductClass())->search(['category' => $slug], 1, 50)['items'], 'id')));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_categories WHERE id = ?', [$from]));   // still in the db
    }

    public function testCategoryWhoseCookiesAreElsewhereTooJustGoes(): void
    {
        $c = new CategoryClass(); $pid = $this->newProduct();
        $a = $this->cat('Keep', [$pid]); $b = $this->cat('Bin', [$pid]);
        $this->assertTrue($c->delete($b)['ok']);
        $names = array_column((new ProductClass())->getCategoryNames($pid), 'name');
        $this->assertCount(1, $names);                                                    // only the one that's left shows
        $this->assertTrue($c->restore($b));                                               // and restoring puts it back
        $this->assertCount(2, (new ProductClass())->getCategoryNames($pid));
    }

    public function testBrandDeleteKeepsItsCookiesOnSale(): void
    {
        $br = new BrandClass(); $r = $br->save(['name' => 'Test Brand ' . bin2hex(random_bytes(2)), 'is_active' => 1], null); $bid = (int) $r['id'];
        $pid = $this->newProduct(); $this->db->prepare('UPDATE pookies_products SET brand_id = ? WHERE id = ?')->execute([$bid, $pid]);
        $this->assertTrue($br->delete($bid)); $this->assertFalse($br->delete($bid));
        $p = (new ProductClass())->getById($pid);
        $this->assertSame(1, (int) $p['is_active']); $this->assertNull($p['brand_name']);   // still on sale, no brand shown
        $this->assertTrue($br->restore($bid));
        $this->assertNotNull((new ProductClass())->getById($pid)['brand_name']);
    }

    public function testCookieDeleteIsSafe(): void
    {
        $pc = new ProductClass(); $pid = $this->newProduct();
        $_SESSION['visitor_id'] = bin2hex(random_bytes(16));
        $this->assertTrue((new CartClass())->addProduct($pid, 2)['ok']);                // someone has it in their cart
        $this->assertTrue($pc->delete($pid)); $this->assertFalse($pc->delete($pid));
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_products WHERE id = ?', [$pid]));        // kept for old orders
        $this->assertSame(0, (int) $this->val('SELECT COUNT(*) FROM pookies_cart_items WHERE product_id = ?', [$pid]));  // out of carts
        $this->assertNotContains($pid, array_map('intval', array_column($pc->listAdmin('', 500), 'id')));
        $this->assertContains($pid, array_map('intval', array_column($pc->deleted(), 'id')));
        $this->assertFalse($pc->save(['name' => 'X', 'sku' => 'X1', 'price' => 5], $pid, null)['ok']);       // can't edit it while deleted
        $this->assertTrue($pc->restore($pid));
        $this->assertSame(0, (int) $this->val('SELECT is_active FROM pookies_products WHERE id = ?', [$pid]));       // comes back off sale
    }
}
