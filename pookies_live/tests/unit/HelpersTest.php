<?php
// helpers in core/core.php: escaping, phones, passwords, money, slugs, csrf, safe redirects
class HelpersTest extends PookiesTestCase
{
    public function testEscapingStopsScriptInjection(): void
    {
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        $this->assertSame('Tom &amp; Jerry&#039;s', e("Tom & Jerry's"));
    }

    public function testGhanaPhoneNumbersAreNormalised(): void
    {
        $this->assertSame('+233241234567', normalise_gh_phone('024 123 4567'));
        $this->assertSame('+233241234567', normalise_gh_phone('+233 24 123 4567'));
        $this->assertSame('+233551234987', normalise_gh_phone('055-123-4987'));
    }

    public function testInvalidPhoneNumbersAreRejected(): void
    {
        $this->assertNull(normalise_gh_phone('12345'));
        $this->assertNull(normalise_gh_phone('0141234567'));   // ghana mobiles start 02/03/05
        $this->assertNull(normalise_gh_phone('+233000000000'));
    }

    public function testWeakPasswordsAreRejected(): void
    {
        $this->assertGreaterThan(0, count(password_problems('short')));
        $this->assertGreaterThan(0, count(password_problems('alllowercase123!')));       // no capital
        $this->assertGreaterThan(0, count(password_problems('NoSpecialChar123')));       // no symbol
        $this->assertGreaterThan(0, count(password_problems('Cookies#2026x', '', 'Different#2026x'))); // passwords don't match
    }

    public function testStrongPasswordIsAccepted(): void
    { $this->assertCount(0, password_problems('Cookies#2026x', 'ama@example.com', 'Cookies#2026x')); }

    public function testMoneyIsFormattedInCedis(): void
    {
        $this->assertSame('GHS 25.00', format_money(25));
        $this->assertSame('GHS 1,234.50', format_money(1234.5));
    }

    public function testSlugsAreUrlSafe(): void
    { $this->assertSame('cafe-creme-cookie', slugify('Café Crème Cookie!')); }

    public function testCsrfTokensMustMatch(): void
    {
        $_SESSION = [];
        $t = csrf_token();
        $this->assertSame(64, strlen($t));
        $this->assertTrue(csrf_verify($t));
        $this->assertFalse(csrf_verify('not-the-token'));
        $this->assertFalse(csrf_verify(null));
    }

    public function testReturnLinksCannotPointToOtherSites(): void
    {
        $_POST['return_to'] = 'https://evil.example/phish';
        $this->assertSame(route('cart'), safe_return('cart'));
        $_POST['return_to'] = APP_URL . '//evil.example';
        $this->assertSame(route('cart'), safe_return('cart'));
        $_POST['return_to'] = APP_URL . '/index.php?page=all_products';
        $this->assertSame(APP_URL . '/index.php?page=all_products', safe_return('cart'));
        unset($_POST['return_to']);
    }
}
