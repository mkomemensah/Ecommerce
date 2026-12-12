<?php
// text box rules (core/input_rules.php): lengths, real words, names, codes, html
class InputRulesTest extends PookiesTestCase
{
    private function check(string $action, array $post): ?string { $_POST = $post; $r = input_check($action); $_POST = []; return $r; }

    public function testRequiredFieldOfOnlySpacesIsRejected(): void
    { $this->assertStringContainsString("can't be just spaces", (string) $this->check('register_action', ['first_name' => '     ', 'last_name' => 'Mensah'])); }

    public function testOptionalFieldOfOnlySpacesIsRejected(): void
    { $this->assertStringContainsString("Gift message can't be just spaces", (string) $this->check('place_order_action', ['gift_message' => " \t\n "])); }

    public function testInvisibleSpacesCountAsSpaces(): void
    { $this->assertStringContainsString("can't be just spaces", (string) $this->check('add_category_action', ['name' => "\u{00A0}\u{200B}\u{00A0}"])); }

    public function testEmptyOptionalFieldIsStillFine(): void
    { $this->assertNull($this->check('place_order_action', ['gift_message' => ''])); }

    public function testRejectsNumberOnlyCategoryName(): void
    { $this->assertStringContainsString('must contain words', (string) $this->check('add_category_action', ['name' => '12345'])); }

    public function testRejectsSymbolOnlyDescription(): void
    { $this->assertStringContainsString('must contain words', (string) $this->check('update_category_action', ['name' => 'Classic', 'description' => '!!!???'])); }

    public function testRejectsTextOverTheLimit(): void
    { $this->assertStringContainsString('at most 255', (string) $this->check('update_category_action', ['name' => 'Classic', 'description' => str_repeat('Lovely ', 50)])); }

    public function testRejectsHtml(): void
    { $this->assertStringContainsString('HTML', (string) $this->check('update_brand_action', ['name' => '<script>alert(1)</script>'])); }

    public function testRejectsOneRepeatedCharacter(): void
    { $this->assertStringContainsString("doesn't look like real text", (string) $this->check('update_product_action', ['name' => 'aaaaaaaa', 'sku' => 'PK-001'])); }

    public function testRejectsSkuWithSpaces(): void
    { $this->assertStringContainsString('no spaces', (string) $this->check('update_product_action', ['name' => 'Cookie', 'sku' => 'PK 001'])); }

    public function testCouponCodeNeedsALetter(): void
    { $this->assertStringContainsString('at least one letter', (string) $this->check('admin_coupon_action', ['code' => '2024'])); }

    public function testNamesOnlyAllowLetters(): void
    { $this->assertStringContainsString('only use letters', (string) $this->check('register_action', ['first_name' => 'Ama2', 'last_name' => 'Mensah'])); }

    public function testRequiredFieldCannotBeBlank(): void
    {
        $this->assertStringContainsString('is required', (string) $this->check('place_order_action', ['recipient_name' => '', 'address_line' => '12 Oxford Street', 'city' => 'Accra']));
        $this->assertStringContainsString("can't be just spaces", (string) $this->check('place_order_action', ['recipient_name' => '   ', 'address_line' => '12 Oxford Street', 'city' => 'Accra']));
    }

    public function testStreetAddressMinimumLength(): void
    { $this->assertStringContainsString('at least 5', (string) $this->check('place_order_action', ['recipient_name' => 'Ama', 'address_line' => '12', 'city' => 'Accra'])); }

    public function testAcceptsRealisticText(): void
    {
        $this->assertNull($this->check('update_category_action', ['name' => 'Classic', 'description' => 'Timeless cookies everyone loves.']));
        $this->assertNull($this->check('submit_review_action', ['title' => 'Best cookie', 'body' => '10/10 would buy again!']));
        $this->assertNull($this->check('update_delivery_action', ['label' => 'Morning (9am - 12pm)']));
        $this->assertNull($this->check('update_product_action', ['name' => 'Café Crème Cookie', 'sku' => 'PK-013']));
    }

    public function testAcceptsGhanaianAndHyphenatedNames(): void
    {
        $this->assertNull($this->check('register_action', ['first_name' => 'Ama-Serwaa', 'last_name' => "O'Neil Kome-Mensah"]));
        $this->assertNull($this->check('register_action', ['first_name' => 'Akosua', 'last_name' => 'Asantewaa']));
    }

    public function testOptionalFieldsMayBeEmpty(): void
    { $this->assertNull($this->check('place_order_action', ['recipient_name' => 'Ama Mensah', 'address_line' => '12 Oxford Street', 'city' => 'Accra', 'instructions' => '', 'gift_message' => ''])); }

    public function testFieldsNotSentAreIgnored(): void
    { $this->assertNull($this->check('update_delivery_action', ['op' => 'rules'])); }
}
