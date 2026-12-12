<?php
// the brief works from the first order, a few orders = early signals, and it refreshes itself
class BusinessInsightTest extends PookiesDbTestCase
{
    public function testInsightsAreProducedEvenWithFewOrders(): void
    {
        $b = (new BusinessInsightClass())->build(AnalyticsClass::range(['range' => '30d']));
        $this->assertNotEmpty($b['insights'], 'the brief should never be empty');
        $this->assertSame($b['paid_orders'] > 0 && $b['paid_orders'] < $b['min_orders'], $b['metrics']['early']);
        if ($b['paid_orders'] > 0) {
            $this->assertContains('Sales so far', array_column($b['insights'], 'title'));
        } else {
            $this->assertContains('No paid orders yet', array_column($b['insights'], 'title'));
        }
    }

    public function testBriefRefreshesWhenMissingAndNotAgainStraightAway(): void
    {
        $c = new BusinessInsightClass();
        $this->db->exec('DELETE FROM pookies_business_briefs');
        $this->assertTrue($c->refreshIfStale(), 'no brief yet -> one is generated');
        $this->assertNotNull($c->latest());
        $this->assertFalse($c->refreshIfStale(), 'a fresh brief is reused');
    }

    // the suggestions are worked out from the shop as it is right now, so fixing something makes it go away
    private function titles(): array { return array_column((new BusinessInsightClass())->build(AnalyticsClass::range(['range' => '30d']))['insights'], 'title'); }

    public function testRestockingMakesTheStockWarningGoAway(): void
    {
        $p = $this->db->query("SELECT id, name FROM pookies_products WHERE is_active = 1 AND deleted_at IS NULL LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 0, low_stock_threshold = 10 WHERE id = ?')->execute([$p['id']]);
        $this->assertNotEmpty(array_filter($this->titles(), fn($t) => str_contains($t, $p['name'])), 'an empty cookie should be flagged');
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 500 WHERE id = ?')->execute([$p['id']]);
        $stock = array_filter($this->titles(), fn($t) => str_contains($t, $p['name']) && preg_match('/sold out|run out|low-stock/', $t));
        $this->assertEmpty($stock, 'after restocking the warning should be gone');
    }

    public function testALateOrderComesFirst(): void
    {
        $uid = $this->makeCustomer('Late');
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->prepare("INSERT INTO pookies_orders (order_number, user_id, customer_name, customer_email, customer_phone, subtotal, total, delivery_date, delivery_slot_label, delivery_start,
                delivery_recipient, delivery_phone, delivery_address, delivery_city, status, payment_status, paid_at)
            VALUES ('PK-TEST-LATE', ?, 'Late Test', 'late@gmail.com', '+233241234567', 50, 60, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00 - 12:00', DATE_SUB(NOW(), INTERVAL 3 DAY),
                'Late Test', '+233241234567', '1 Test St', 'Accra', 'confirmed', 'paid', NOW())")->execute([$uid]);
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
        $first = $this->titles()[0];
        $this->assertStringContainsString('past the delivery date', $first);
        // moving the order along clears it
        $this->db->exec("UPDATE pookies_orders SET status = 'out_for_delivery' WHERE order_number = 'PK-TEST-LATE'");
        $this->assertNotContains($first, $this->titles());
    }

    public function testSchedulingTheSpotlightCookieRemovesThatSuggestion(): void
    {
        $b = (new BusinessInsightClass())->build(AnalyticsClass::range(['range' => '30d']));
        $spot = array_values(array_filter($b['insights'], fn($i) => str_starts_with($i['title'], 'Put ')));
        if (!$spot) { $this->markTestSkipped('no sales in the test data, so nothing to put in the spotlight'); }
        $this->db->prepare('INSERT INTO pookies_featured_products (product_id, starts_at, ends_at, is_active) VALUES (?, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 9 DAY), 1)')->execute([$spot[0]['product_id']]);
        $this->assertNotContains($spot[0]['title'], $this->titles(), 'already planned for next week, so stop suggesting it');
    }

    // every to do has to be something the shop can see happen (restock, order status, reply, booking...), never a "trust me" tick
    public function testEverySuggestionCanClearItself(): void
    {
        $this->db->exec('UPDATE pookies_products SET stock_qty = 0, low_stock_threshold = 10 WHERE is_active = 1 LIMIT 2');   // make sure there's something to check
        $this->assertNotEmpty($this->titles());
        $selfClearing = '/past the delivery date|due today or tomorrow|out for delivery|is sold out|will run out|is selling less|in the spotlight|customers come back|hasn\'t sold in 30 days|no reply| ends |is used up/';
        foreach ((new BusinessInsightClass())->build(AnalyticsClass::range(['range' => '30d']))['insights'] as $i) {
            if ((string) $i['recommendation'] === '') { continue; }
            $this->assertMatchesRegularExpression($selfClearing, $i['title'], "'{$i['title']}' has a to do the system can't check");
        }
    }

    public function testAnUnhappyReviewClearsOnceRepliedTo(): void
    {
        $uid = $this->makeCustomer('Sad');
        $pid = (int) $this->val('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 1');
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->prepare("INSERT INTO pookies_reviews (product_id, user_id, order_id, rating, title, body, status) VALUES (?, ?, 999999999, 1, 'Not great', 'The cookies arrived broken', 'approved')")->execute([$pid, $uid]);
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
        $has = fn() => (bool) array_filter($this->titles(), fn($t) => str_contains($t, 'no reply'));
        $this->assertTrue($has(), 'a 1 star review with no reply should show up');
        $this->db->exec("UPDATE pookies_reviews SET admin_reply = 'So sorry, we will make it right.' WHERE body = 'The cookies arrived broken'");
        $this->assertFalse($has(), 'replying should clear it');
    }

    public function testSuggestionsAreRankedByImpact(): void
    {
        $scores = array_column((new BusinessInsightClass())->build(AnalyticsClass::range(['range' => '30d']))['insights'], 'score');
        $sorted = $scores; rsort($sorted);
        $this->assertSame($sorted, $scores);
    }

    // one paid order: 6 of a cookie, delivered tomorrow, used a code. undone after each test
    private function bookOrder(int $pid, int $qty = 6): void
    {
        $uid = $this->makeCustomer('Plan');
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->prepare("INSERT INTO pookies_orders (order_number, user_id, customer_name, customer_email, customer_phone, subtotal, discount_total, total, coupon_code, delivery_date, delivery_slot_label, delivery_start,
                delivery_recipient, delivery_phone, delivery_address, delivery_city, status, payment_status, paid_at)
            VALUES ('PK-TEST-PLAN', ?, 'Plan Test', 'plan@gmail.com', '+233241234567', 120, 12, 108, 'TESTCODE', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00 - 12:00', NOW(),
                'Plan Test', '+233241234567', '1 Test St', 'Accra', 'confirmed', 'paid', NOW())")->execute([$uid]);
        $oid = (int) $this->db->lastInsertId();
        $this->db->prepare("INSERT INTO pookies_order_items (order_id, item_type, product_id, name_snapshot, unit_price, quantity, line_total) VALUES (?, 'product', ?, 'x', 20, ?, ?)")->execute([$oid, $pid, $qty, $qty * 20]);
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function testBakePlanCoversExpectedSalesPlusBufferMinusStock(): void
    {
        $pid = (int) $this->val('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 1');
        $this->bookOrder($pid, 6);
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 4, low_stock_threshold = 5 WHERE id = ?')->execute([$pid]);
        $row = array_values(array_filter((new BusinessInsightClass())->bakePlan()['rows'], fn($r) => $r['id'] === $pid))[0] ?? null;
        $this->assertNotNull($row, 'a cookie that sold 6 this week with 4 left should be in the plan');
        $this->assertSame(6, $row['expect']);              // 6 this week -> about 6 next week
        $this->assertSame(6 + 5 - 4, $row['bake']);         // expected + buffer - stock
        // plenty in stock -> nothing to bake
        $this->db->prepare('UPDATE pookies_products SET stock_qty = 500 WHERE id = ?')->execute([$pid]);
        $this->assertEmpty(array_filter((new BusinessInsightClass())->bakePlan()['rows'], fn($r) => $r['id'] === $pid));
    }

    public function testComingUpShowsBookedOrdersByDay(): void
    {
        $pid = (int) $this->val('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 1');
        $this->bookOrder($pid, 6);
        $days = (new BusinessInsightClass())->upcoming();
        $this->assertCount(7, $days);
        $this->assertSame(1, $days[1]['orders'], 'tomorrow has the order');
        $this->assertSame(6, $days[1]['cookies']);
        // once it's out for delivery it's no longer something to bake
        $this->db->exec("UPDATE pookies_orders SET status = 'out_for_delivery' WHERE order_number = 'PK-TEST-PLAN'");
        $this->assertSame(0, (new BusinessInsightClass())->upcoming()[1]['orders']);
    }

    public function testWhatsWorkingCountsDiscountCodes(): void
    {
        $this->bookOrder((int) $this->val('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 1'));
        $codes = array_column((new BusinessInsightClass())->working()['codes'], null, 'code');
        $this->assertArrayHasKey('TESTCODE', $codes);
        $this->assertSame(1, (int) $codes['TESTCODE']['orders']);
        $this->assertEquals(12.0, (float) $codes['TESTCODE']['given']);
    }

    // the page reloads itself when this changes, so it has to change when something happens and stay put when nothing does
    public function testChangeStampMovesWhenSomethingHappens(): void
    {
        $c = new BusinessInsightClass();
        $a = $c->changeStamp();
        $this->assertSame($a, $c->changeStamp(), 'nothing happened, same stamp');
        $pid = (int) $this->val('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 1');
        $this->db->prepare('UPDATE pookies_products SET stock_qty = stock_qty + 3 WHERE id = ?')->execute([$pid]);
        $b = $c->changeStamp();
        $this->assertNotSame($a, $b, 'stock changed');
        $this->bookOrder($pid);
        $this->assertNotSame($b, $c->changeStamp(), 'a paid order came in');
    }
}
