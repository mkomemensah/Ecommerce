<?php
// taste scores feed the flavour finder so only whole numbers 0-5 are allowed
class TasteScoreTest extends PookiesDbTestCase
{
    private function attempt(string $score): array
    { return (new ProductClass())->save(['name' => 'Score Test', 'sku' => 'TS-' . bin2hex(random_bytes(2)), 'price' => 20, 'chocolate_level' => $score], null, null); }

    public function testOutOfRangeAndPaddedScoresAreRejected(): void
    {
        foreach (['50', '05', '6', '-1', '2.5', 'a'] as $bad) {
            $r = $this->attempt($bad);
            $this->assertFalse($r['ok'], "score '$bad' should be rejected");
            $this->assertStringContainsString('0 to 5', implode(' ', $r['errors']));
        }
    }

    public function testValidScoreIsSaved(): void
    {
        $r = $this->attempt('4'); $this->assertTrue($r['ok'], implode(' ', $r['errors'] ?? []));
        $this->assertSame(4, (int) $this->val('SELECT chocolate_level FROM pookies_flavour_attributes WHERE product_id = ?', [$r['id']]));
    }
}
