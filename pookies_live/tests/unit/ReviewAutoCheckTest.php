<?php
// the auto review check: which reviews go live and which wait for admin
class ReviewAutoCheckTest extends PookiesTestCase
{
    private ReviewClass $r;
    protected function setUp(): void { parent::setUp(); $this->r = new ReviewClass(); }

    public function testHonestReviewsGoLive(): void
    {
        $this->assertNull($this->r->autoCheck('Best cookie ever', 'Gooey centre, crisp edges. They vanished in minutes!'));
        $this->assertNull($this->r->autoCheck('Disappointed', 'Mine arrived a bit dry and the delivery was late.'));
        $this->assertNull($this->r->autoCheck('', ''));   // star rating only
    }

    public function testLinksAreHeld(): void { $this->assertStringContainsString('link', (string) $this->r->autoCheck('', 'Better cookies at www.othershop.com')); }
    public function testPhoneNumbersAreHeld(): void { $this->assertStringContainsString('phone', (string) $this->r->autoCheck('', 'Call me on 024 123 4567')); }
    public function testEmailAddressesAreHeld(): void { $this->assertStringContainsString('email', (string) $this->r->autoCheck('', 'Contact ama@example.com')); }
    public function testOffensiveWordsAreHeld(): void { $this->assertStringContainsString('offensive', (string) $this->r->autoCheck('', 'This shop is a scam')); }
    public function testShoutingIsHeld(): void { $this->assertStringContainsString('capital', (string) $this->r->autoCheck('', 'THIS IS THE WORST COOKIE I HAVE EVER EATEN')); }
    public function testWordsInsideOtherWordsAreNotFlagged(): void { $this->assertNull($this->r->autoCheck('', 'Scrumptious, no Dickens novel is this sweet')); }
}
