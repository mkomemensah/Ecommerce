<?php
// sign up, login lockout, reviews only from people who bought it, and admin catalogue rules
class AccountsAndReviewsTest extends PookiesDbTestCase
{
    private function signUp(array $over = []): array
    {
        return (new CustomerClass())->register($over + ['first_name' => 'Ama', 'last_name' => 'Mensah', 'email' => 'ama.' . bin2hex(random_bytes(3)) . '@gmail.com',
            'phone' => '0241234567', 'password' => 'Cookies#2026x', 'confirm_password' => 'Cookies#2026x', 'terms' => 1]);
    }

    public function testRegistrationCreatesAnActiveAccount(): void
    {
        $r = $this->signUp(); $this->assertTrue($r['ok']);
        $this->assertSame('active', (string) $this->val('SELECT status FROM pookies_users WHERE id = ?', [$r['user_id']]));
    }

    public function testDuplicateEmailIsRejected(): void
    { $email = 'dup.' . bin2hex(random_bytes(3)) . '@gmail.com'; $this->signUp(['email' => $email]); $this->assertFalse($this->signUp(['email' => $email])['ok']); }

    public function testBadNamesAreRefused(): void
    {
        foreach (['   ', 'A', 'Ama2', '-', 'Ama--', 'Ama -Mensah', '<b>Ama</b>', "''"] as $bad) {
            $r = $this->signUp(['first_name' => $bad]); $this->assertFalse($r['ok'], "'$bad' should be refused"); $this->assertArrayHasKey('first_name', $r['errors']);
        }
        foreach (["O'Neil", 'Mary-Jane', 'Kwame Jr.', 'Ama Serwaa'] as $good) { $this->assertTrue($this->signUp(['first_name' => $good])['ok'], "'$good' should be fine"); }
    }

    public function testExtraSpacesInNamesAreTidied(): void
    {
        $r = $this->signUp(['first_name' => '  Ama    Serwaa ', 'last_name' => ' Mensah  ']); $this->assertTrue($r['ok']);
        $this->assertSame('Ama Serwaa', (string) $this->val('SELECT first_name FROM pookies_users WHERE id = ?', [$r['user_id']]));
        $this->assertSame('Mensah', (string) $this->val('SELECT last_name FROM pookies_users WHERE id = ?', [$r['user_id']]));
    }

    public function testBadEmailsAreRefused(): void
    {
        foreach (['ama', 'ama@', 'ama@gmail', 'ama@gmail.c', 'ama @gmail.com', 'ama@@gmail.com', 'ama@gmail..com', '   ', 'ama@gmial.com', 'test@test.com',
                  'ama@example.com', 'ama@mailinator.com', 'fuck@gmail.com', 'ama@localhost'] as $bad) {
            $r = $this->signUp(['email' => $bad]); $this->assertFalse($r['ok'], "'$bad' should be refused"); $this->assertArrayHasKey('email', $r['errors']);
        }
        $this->assertStringContainsString('gmail.com', $this->signUp(['email' => 'ama@gmial.com'])['errors']['email']);   // tells them what they meant
        $this->assertTrue($this->signUp(['email' => 'kofi.' . bin2hex(random_bytes(3)) . '@ashesi.edu.gh'])['ok']);
    }

    public function testPasswordsThatDontMatchAreRefused(): void
    {
        $r = $this->signUp(['confirm_password' => 'Cookies#2026y']);
        $this->assertFalse($r['ok']); $this->assertSame('Passwords do not match.', $r['errors']['confirm_password']);
        $this->assertArrayNotHasKey('password', $r['errors']);                       // the password itself was fine
        $this->assertArrayHasKey('confirm_password', $this->signUp(['confirm_password' => ''])['errors']);
        $this->assertArrayHasKey('password', $this->signUp(['password' => 'weak', 'confirm_password' => 'weak'])['errors']);
        $this->assertArrayHasKey('password', $this->signUp(['password' => 'Cookies #2026x', 'confirm_password' => 'Cookies #2026x'])['errors']);
    }

    public function testSigningUpDoesntLogYouIn(): void
    {
        $this->assertTrue($this->signUp()['ok']);
        $this->assertNull(current_user_id());   // one door: they still have to log in
    }

    public function testGuestCartIsThereAfterSignUpAndLogin(): void
    {
        $_SESSION['visitor_id'] = bin2hex(random_bytes(16));
        $pid = (int) $this->val("SELECT id FROM pookies_products WHERE is_active = 1 AND stock_qty > 5 LIMIT 1");
        $this->assertTrue((new CartClass())->addProduct($pid, 2)['ok']);              // shopping as a guest
        $r = $this->signUp(); $this->assertTrue($r['ok']);
        $this->loginAs((int) $r['user_id']);                                            // then they log in
        (new CartClass())->mergeGuestCart((int) $r['user_id'], $_SESSION['visitor_id']);
        $this->assertSame(2, (int) $this->val("SELECT ci.quantity FROM pookies_cart_items ci JOIN pookies_carts c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.product_id = ?", [$r['user_id'], $pid]));
    }

    public function testTermsMustBeAccepted(): void
    { $this->assertFalse($this->signUp(['terms' => ''])['ok']); }

    public function testPasswordsAreStoredHashed(): void
    {
        $r = $this->signUp(); $hash = (string) $this->val('SELECT password_hash FROM pookies_users WHERE id = ?', [$r['user_id']]);
        $this->assertFalse($hash === 'Cookies#2026x'); $this->assertTrue(password_verify('Cookies#2026x', $hash));
    }

    public function testLoginLocksAfterFiveWrongPasswords(): void
    {
        $email = 'lock.' . bin2hex(random_bytes(3)) . '@gmail.com'; $this->signUp(['email' => $email]); $c = new CustomerClass();
        for ($i = 0; $i < 5; $i++) { $c->authenticate($email, 'Wrong#Pass1', '10.9.9.9'); }
        $r = $c->authenticate($email, 'Cookies#2026x', '10.9.9.9');
        $this->assertFalse($r['ok']); $this->assertStringContainsString('Too many', $r['error']);
    }

    public function testOnlyBuyersCanReview(): void
    {
        $uid = $this->makeCustomer('Reviewer'); $pid = (int) $this->val('SELECT id FROM pookies_products LIMIT 1');
        $r = (new ReviewClass())->submit($uid, $pid, 5, 'Lovely', 'Really enjoyed it');
        $this->assertFalse($r['ok']); $this->assertStringContainsString('bought', $r['message']);
    }

    public function testProductsMustCostMoreThanZero(): void
    {
        $r = (new ProductClass())->save(['name' => 'Free Cookie', 'sku' => 'PK-T01', 'price' => 0], null, 1);
        $this->assertFalse($r['ok']);
    }

    public function testOnlyOneCookieOfTheWeekAtATime(): void
    {
        $admin = $this->makeAdmin(); $f = new FeaturedCookieClass(); $from = now_accra()->modify('+2 days'); $to = now_accra()->modify('+9 days');
        $p = array_map('intval', $this->db->query('SELECT id FROM pookies_products WHERE is_active = 1 LIMIT 2')->fetchAll(PDO::FETCH_COLUMN));
        $this->assertTrue($f->save(['product_id' => $p[0], 'starts_at' => $from->format('Y-m-d\TH:i'), 'ends_at' => $to->format('Y-m-d\TH:i'), 'is_active' => 1], null, $admin)['ok']);
        $r = $f->save(['product_id' => $p[1], 'starts_at' => $from->modify('+1 day')->format('Y-m-d\TH:i'), 'ends_at' => $to->format('Y-m-d\TH:i'), 'is_active' => 1], null, $admin);
        $this->assertFalse($r['ok']); $this->assertStringContainsString('one Cookie of the Week', $r['errors'][0]);
    }

    public function testStockCannotGoBelowZero(): void
    {
        $pid = (int) $this->val('SELECT id FROM pookies_products LIMIT 1'); $have = (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$pid]);
        $r = (new InventoryClass())->adjustAtomic($pid, -($have + 1), 'adjustment', 'test', 1);
        $this->assertFalse($r['ok']); $this->assertSame($have, (int) $this->val('SELECT stock_qty FROM pookies_products WHERE id = ?', [$pid]));
    }
}
