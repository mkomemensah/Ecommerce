<?php
// discount codes: who can use them, how much they take off and what admins can make
class CouponTest extends PookiesDbTestCase
{
    private CouponClass $c;
    protected function setUp(): void { parent::setUp(); $this->c = new CouponClass(); }
    private function make(array $over = []): string
    {
        $code = 'T' . strtoupper(bin2hex(random_bytes(3)));
        $r = $this->c->save($over + ['code' => $code, 'discount_type' => 'percentage', 'discount_value' => 10, 'min_order_value' => 50, 'is_active' => 1, 'per_user_limit' => 1], null);
        $this->assertTrue($r['ok'], 'setup coupon: ' . implode(' ', $r['errors'] ?? []));
        return $code;
    }

    public function testPercentageDiscountIsApplied(): void
    { $r = $this->c->validate($this->make(), 100, null); $this->assertTrue($r['ok']); $this->assertSame(10.0, $r['discount']); }

    public function testMinimumOrderIsEnforced(): void
    {
        $r = $this->c->validate($this->make(), 34.62, null);
        $this->assertFalse($r['ok']); $this->assertStringContainsString('minimum order', $r['error']);
        $this->assertSame(15.38, $r['short']);   // how much more they need to add
    }

    public function testMaximumDiscountCapsPercentage(): void
    { $r = $this->c->validate($this->make(['discount_value' => 50, 'max_discount' => 20]), 200, null); $this->assertSame(20.0, $r['discount']); }

    public function testFixedDiscountNeverExceedsTheSubtotal(): void
    {
        // can't be made through the form anymore, so put a dodgy old one straight in the db
        $this->db->prepare("INSERT INTO pookies_coupons (code, discount_type, discount_value, min_order_value, per_user_limit, is_active) VALUES ('TOLDFIX', 'fixed', 80, 0, 1, 1)")->execute();
        $r = $this->c->validate('TOLDFIX', 60, null); $this->assertSame(60.0, $r['discount']);
    }

    public function testFixedDiscountNeedsAMinimumOrderAboveIt(): void
    {
        $this->assertFalse($this->c->save(['code' => 'FIXFREE', 'discount_type' => 'fixed', 'discount_value' => 80, 'min_order_value' => 0], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'FIXSAME', 'discount_type' => 'fixed', 'discount_value' => 50, 'min_order_value' => 50], null)['ok']);
        $this->assertTrue($this->c->save(['code' => 'FIXOK', 'discount_type' => 'fixed', 'discount_value' => 20, 'min_order_value' => 50], null)['ok']);
    }

    public function testZeroValuesAreRefused(): void
    {
        $base = ['code' => 'ZERO', 'discount_type' => 'percentage', 'discount_value' => 10];
        $this->assertFalse($this->c->save(['discount_value' => '0'] + $base, null)['ok']);
        $this->assertFalse($this->c->save(['max_discount' => '0'] + $base, null)['ok']);
        $this->assertFalse($this->c->save(['usage_limit' => '0'] + $base, null)['ok']);
        $this->assertFalse($this->c->save(['per_user_limit' => '0'] + $base, null)['ok']);
        $this->assertTrue($this->c->save(['min_order_value' => '0'] + $base, null)['ok']);   // 0 minimum just means no minimum
    }

    public function testNegativeAndJunkNumbersAreRefused(): void
    {
        $base = ['code' => 'NEG', 'discount_type' => 'percentage', 'discount_value' => 10];
        foreach (['discount_value', 'min_order_value', 'max_discount', 'usage_limit', 'per_user_limit'] as $field) {
            foreach (['-5', '-0.01', 'abc', '1e3', '10 0', '1.5.5'] as $bad) {
                $this->assertFalse($this->c->save([$field => $bad] + $base, null)['ok'], "$field = '$bad' should be refused");
            }
        }
        $this->assertFalse($this->c->save(['per_user_limit' => '1.5'] + $base, null)['ok']);
    }

    public function testWhitespaceIsHandled(): void
    {
        $this->assertFalse($this->c->save(['code' => '   ', 'discount_type' => 'percentage', 'discount_value' => 10], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'SUM MER', 'discount_type' => 'percentage', 'discount_value' => 10], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'SALE!', 'discount_type' => 'percentage', 'discount_value' => 10], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'SPACEVAL', 'discount_type' => 'percentage', 'discount_value' => '   '], null)['ok']);
        // spaces around things are just trimmed off
        $this->assertTrue($this->c->save(['code' => '  trimme ', 'discount_type' => 'percentage', 'discount_value' => ' 10 ', 'per_user_limit' => ' 2 ', 'description' => '   '], null)['ok']);
        $c = $this->c->find('  trimme  '); $this->assertSame('TRIMME', $c['code']); $this->assertSame('', $c['description']); $this->assertSame(2, (int) $c['per_user_limit']);
    }

    public function testLimitsHaveToMakeSense(): void
    {
        $this->assertFalse($this->c->save(['code' => 'LIM', 'discount_type' => 'percentage', 'discount_value' => 10, 'usage_limit' => 2, 'per_user_limit' => 5], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'TINY', 'discount_type' => 'percentage', 'discount_value' => 0.5], null)['ok']);
        $this->assertFalse($this->c->save(['code' => 'BADDATE', 'discount_type' => 'percentage', 'discount_value' => 10, 'expires_at' => '2027-02-31'], null)['ok']);
    }

    public function testUsageLimitCantGoBelowTimesUsed(): void
    {
        $code = $this->make(['usage_limit' => 10]); $c = $this->c->find($code);
        $this->db->prepare('UPDATE pookies_coupons SET used_count = 5 WHERE id = ?')->execute([$c['id']]);
        $edit = ['code' => $code, 'discount_type' => 'percentage', 'discount_value' => 10, 'min_order_value' => 50, 'is_active' => 1];
        $this->assertFalse($this->c->save(['usage_limit' => 3] + $edit, (int) $c['id'])['ok']);
        $this->assertTrue($this->c->save(['usage_limit' => 5] + $edit, (int) $c['id'])['ok']);
    }

    public function testZeroCapCouponAlreadyInTheDbDoesNothing(): void
    {
        $this->db->prepare("INSERT INTO pookies_coupons (code, discount_type, discount_value, min_order_value, max_discount, per_user_limit, is_active) VALUES ('TZEROCAP', 'percentage', 10, 0, 0, 1, 1)")->execute();
        $this->assertFalse($this->c->validate('TZEROCAP', 100, null)['ok']);
    }

    public function testUnknownAndInactiveCodesAreRejected(): void
    {
        $this->assertFalse($this->c->validate('NOSUCHCODE', 100, null)['ok']);
        $this->assertFalse($this->c->validate($this->make(['is_active' => 0]), 100, null)['ok']);
    }

    public function testCodeNotYetStartedIsRejected(): void
    {
        $code = $this->make(['starts_at' => now_accra()->modify('+5 days')->format('Y-m-d')]);
        $r = $this->c->validate($code, 100, null); $this->assertFalse($r['ok']); $this->assertStringContainsString('not active yet', $r['error']);
    }

    public function testAdminCannotCreateAnAlreadyExpiredCoupon(): void
    {
        $r = $this->c->save(['code' => 'OLDONE', 'discount_type' => 'percentage', 'discount_value' => 10, 'expires_at' => now_accra()->modify('-1 day')->format('Y-m-d')], null);
        $this->assertFalse($r['ok']); $this->assertStringContainsString('already passed', $r['errors'][0]);
    }

    public function testAdminCannotOfferMoreThan90Percent(): void
    { $r = $this->c->save(['code' => 'HUGE', 'discount_type' => 'percentage', 'discount_value' => 95], null); $this->assertFalse($r['ok']); }

    public function testDuplicateCodesAreRejected(): void
    { $code = $this->make(); $r = $this->c->save(['code' => $code, 'discount_type' => 'percentage', 'discount_value' => 5], null); $this->assertFalse($r['ok']); }

    public function testDeleteIsSafeAndCanBeUndone(): void
    {
        $c = $this->c->find($this->make()); $id = (int) $c['id'];
        $this->assertTrue($this->c->delete($id));
        $this->assertFalse($this->c->delete($id));                                          // already deleted
        $this->assertSame(1, (int) $this->val('SELECT COUNT(*) FROM pookies_coupons WHERE id = ?', [$id]));   // still in the db
        $this->assertNull($this->c->find($c['code']));                                       // but it's gone for customers
        $this->assertFalse($this->c->validate($c['code'], 100, null)['ok']);
        $this->assertNotContains($id, array_map('intval', array_column($this->c->all(), 'id')));
        $this->assertContains($id, array_map('intval', array_column($this->c->deleted(), 'id')));

        // can't edit it or reuse its code while it's deleted
        $this->assertFalse($this->c->save(['code' => $c['code'], 'discount_type' => 'percentage', 'discount_value' => 10], $id)['ok']);
        $r = $this->c->save(['code' => $c['code'], 'discount_type' => 'percentage', 'discount_value' => 10], null);
        $this->assertFalse($r['ok']); $this->assertStringContainsString('deleted coupon', $r['errors'][0]);

        // restore brings it back switched off
        $this->assertTrue($this->c->restore($id));
        $back = $this->c->find($c['code']); $this->assertNotNull($back); $this->assertSame(0, (int) $back['is_active']);
    }
}
