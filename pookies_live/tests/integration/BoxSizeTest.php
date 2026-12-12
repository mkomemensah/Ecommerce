<?php
// admins can only make cookie lab boxes of 2 to 24 cookies
class BoxSizeTest extends PookiesDbTestCase
{
    private function save($qty): array
    { return (new CookieLabClass())->saveBoxSize(['name' => 'Test box', 'quantity' => $qty, 'price' => 50, 'is_active' => 1], null); }

    public function testSizesOutsideTheRangeOrNotWholeAreRejected(): void
    {
        foreach (['1', '0', '25', '100', '4.5', '-6', 'ten', ''] as $bad) {
            $r = $this->save($bad);
            $this->assertFalse($r['ok'], "box size '$bad' should be rejected");
        }
        $this->assertStringContainsString('2 to 24', implode(' ', $this->save('30')['errors']));
    }

    public function testValidUnusedSizeIsAccepted(): void
    {
        $used = array_map('intval', $this->db->query('SELECT quantity FROM pookies_box_sizes')->fetchAll(PDO::FETCH_COLUMN));
        $free = current(array_diff(range(2, 24), $used));
        $this->assertTrue($this->save((string) $free)['ok']);
    }
}
