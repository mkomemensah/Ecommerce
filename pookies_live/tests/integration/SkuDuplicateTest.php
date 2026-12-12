<?php
// saving a cookie with an id that's taken gets refused and the next free one is suggested
class SkuDuplicateTest extends PookiesDbTestCase
{
    public function testDuplicateIdIsRejectedWithASuggestion(): void
    {
        $pc = new ProductClass();
        $sku = (string) $this->val('SELECT sku FROM pookies_products ORDER BY id LIMIT 1');
        $r = $pc->save(['name' => 'Copycat Cookie', 'sku' => strtolower($sku), 'price' => 20], null, null);
        $this->assertFalse($r['ok']);
        $msg = implode(' ', $r['errors']);
        $this->assertStringContainsString('already used by', $msg);
        $this->assertStringContainsString($pc->nextSku($sku), $msg);
    }
}
