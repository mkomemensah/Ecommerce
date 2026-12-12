<?php
// delivery: the 48h baking rule, closed days, capacity and admin rules
class DeliveryTest extends PookiesDbTestCase
{
    private DeliveryClass $d;
    protected function setUp(): void { parent::setUp(); $this->d = new DeliveryClass(); }
    private function slotId(): int { return (int) $this->val('SELECT id FROM pookies_delivery_slots WHERE is_active = 1 ORDER BY start_time LIMIT 1'); }

    public function testDefaultLeadTimeIs48Hours(): void { $this->assertSame(48, $this->d->leadHours()); }

    public function testTomorrowIsTooSoon(): void
    {
        $r = $this->d->validateSchedule(now_accra()->modify('+1 day')->format('Y-m-d'), $this->slotId());
        $this->assertFalse($r['ok']); $this->assertStringContainsString('48 hours', $r['error']);
    }

    public function testPastDatesAreRejected(): void
    { $this->assertFalse($this->d->validateSchedule(now_accra()->modify('-2 days')->format('Y-m-d'), $this->slotId())['ok']); }

    public function testEarliestAvailableSlotIsValid(): void
    {
        $e = $this->d->earliestAvailable(); $this->assertNotNull($e);
        $this->assertTrue($this->d->validateSchedule($e['date'], (int) $e['slot_id'])['ok']);
    }

    public function testClosedDaysAreRejected(): void
    {
        $e = $this->d->earliestAvailable();
        $this->assertTrue($this->d->saveClosure($e['date'], 'holiday', 'Staff training'));
        $r = $this->d->validateSchedule($e['date'], (int) $e['slot_id']); $this->assertFalse($r['ok']);
    }

    public function testDatesBeyondTheBookingWindowAreRejected(): void
    { $this->assertFalse($this->d->validateSchedule(now_accra()->modify('+200 days')->format('Y-m-d'), $this->slotId())['ok']); }

    public function testAdminCannotAddAClosureInThePast(): void
    { $this->assertFalse($this->d->saveClosure(now_accra()->modify('-1 day')->format('Y-m-d'), 'holiday', 'Too late')); }

    public function testSlotEndMustBeAfterStart(): void
    { $this->assertFalse($this->d->saveSlot(['label' => 'Backwards', 'start_time' => '15:00', 'end_time' => '12:00', 'max_orders' => 5], null)['ok']); }

    public function testBookingWindowMustBeLongerThanLeadTime(): void
    { $this->assertFalse($this->d->saveRules(72, [1, 2, 3], 2)['ok']); }
}
