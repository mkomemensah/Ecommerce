<?php
// the non text rules in core/input_rules.php: emails, ghana phones, whole numbers, money, dates and times
class FieldTypeRulesTest extends PookiesTestCase
{
    private function check(string $action, array $post): ?string { $_POST = $post; $r = input_check($action); $_POST = []; return $r; }

    public function testEmailMustBeReal(): void
    {
        $this->assertNull($this->check('register_action', ['email' => 'ama.serwaa@st.ug.edu.gh']));
        $this->assertStringContainsString('valid email', (string) $this->check('register_action', ['email' => 'ama@gmail']));
        $this->assertStringContainsString("can't contain spaces", (string) $this->check('login_action', ['email' => 'ama @gmail.com']));
        $this->assertStringContainsString('is required', (string) $this->check('forgot_password_action', ['email' => '']));
    }

    public function testOptionalEmailMayBeBlank(): void
    { $this->assertNull($this->check('admin_settings_action', ['business_email' => ''])); }

    public function testGhanaPhoneNumbers(): void
    {
        foreach (['0241234567', '024 123 4567', '+233 24 123 4567', '233501234567'] as $ok) {
            $this->assertNull($this->check('update_account_action', ['phone' => $ok]), $ok);
        }
        foreach (['12345', '0141234567', '024123456', 'call me'] as $bad) {
            $this->assertStringContainsString('valid Ghana number', (string) $this->check('update_account_action', ['phone' => $bad]), $bad);
        }
    }

    public function testWholeNumbers(): void
    {
        $this->assertNull($this->check('add_to_cart_action', ['qty' => '3']));
        $this->assertStringContainsString('whole number', (string) $this->check('add_to_cart_action', ['qty' => '2.5']));
        $this->assertStringContainsString('whole number', (string) $this->check('add_product_action', ['stock_qty' => '12abc']));
        $this->assertStringContainsString('at least 0', (string) $this->check('add_product_action', ['stock_qty' => '-5']));
        $this->assertStringContainsString('at most 99', (string) $this->check('add_to_cart_action', ['qty' => '500']));
        $this->assertNull($this->check('admin_inventory_action', ['delta' => '-4']));           // taking stock away is allowed
    }

    public function testMoney(): void
    {
        $this->assertNull($this->check('add_product_action', ['price' => '25.50']));
        $this->assertStringContainsString('at least 0.01', (string) $this->check('add_product_action', ['price' => '0']));
        $this->assertStringContainsString('amount like', (string) $this->check('add_product_action', ['price' => '25.555']));
        $this->assertStringContainsString('amount like', (string) $this->check('update_delivery_action', ['fee' => '1,000']));
        $this->assertStringContainsString('is required', (string) $this->check('add_product_action', ['price' => '']));
    }

    public function testDatesAndTimes(): void
    {
        $this->assertNull($this->check('place_order_action', ['delivery_date' => '2027-01-15']));
        $this->assertStringContainsString("isn't a real date", (string) $this->check('place_order_action', ['delivery_date' => '2027-02-31']));
        $this->assertStringContainsString("isn't a real date", (string) $this->check('admin_coupon_action', ['expires_at' => '15/01/2027']));
        $this->assertNull($this->check('admin_featured_action', ['starts_at' => '2027-01-15T09:30']));
        $this->assertStringContainsString("isn't a real date", (string) $this->check('admin_featured_action', ['starts_at' => '2027-01-15T25:00']));
        $this->assertNull($this->check('update_delivery_action', ['start_time' => '09:00']));
        $this->assertStringContainsString("isn't a real time", (string) $this->check('update_delivery_action', ['start_time' => '9am']));
    }

    public function testEveryRuleIsForARealActionFile(): void
    {
        foreach (array_keys(INPUT_RULES) as $action) {
            $this->assertFileExists(BASE_PATH . '/actions/' . $action . '.php', $action);
        }
    }

    public function testBrowserGetsTheSameRules(): void
    {
        $js = json_decode(input_rules_json(), true);
        $this->assertSame(INPUT_RULES['add_product_action'], $js['update_product_action']);
        $this->assertSame(0.01, $js['add_product_action']['price'][1]);                      // 0.01 must not turn into 0 on the way
    }
}
