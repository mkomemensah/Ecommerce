<?php
// what a hacker sends with javascript off (or straight with curl): every box on every form gets the same bad inputs
// and the server has to refuse all of them, the browser checks don't count here
class NoJsAttackTest extends PookiesTestCase
{
    private function refused(string $action, string $field, $value): void
    {
        $_POST = [$field => $value];
        $this->assertNotNull(input_check($action), "$action: $field = " . json_encode($value) . ' got through');
    }

    public function testEveryBoxRefusesBadInput(): void
    {
        $checked = 0;
        foreach (INPUT_RULES as $action => $rules) {
            foreach (input_rules_for($action) as $field => $rule) {
                [$label, $min, $max, $type] = $rule;
                foreach (['   ', "\t\t", "\u{00A0}\u{00A0}", "\u{200B}", "\u{FEFF} "] as $blank) { $this->refused($action, $field, $blank); }   // all kinds of "just spaces"
                $this->refused($action, $field, ['x']);                                                                                // array instead of text
                if (in_array($type, ['int', 'money'], true)) {
                    foreach (['abc', '1e3', '12 3', '0x1A', (string) ($max + 1), (string) ($min - 1), '1;DROP TABLE pookies_users'] as $bad) { $this->refused($action, $field, $bad); }
                } elseif (in_array($type, ['date', 'datetime', 'time'], true)) {
                    foreach (['2026-02-31', 'tomorrow', '25:99', '<script>'] as $bad) { $this->refused($action, $field, $bad); }
                } else {
                    $this->refused($action, $field, str_repeat('a', (int) $max + 1));                                                  // too long
                    if (in_array($type, ['words', 'prose', 'name'], true)) { $this->refused($action, $field, '<script>alert(1)</script>'); }   // html / code
                    if (in_array($type, ['words', 'prose'], true)) {                                                                  // random numbers and keyboard mashing
                        foreach (['1234567890', '!!!!!!!!', 'asdfghjkl', 'qwerty uiop', 'xkcd brrr pfft', 'a1b2c3d4e5', 'hjhjhjhj', 'lol lol lol lol'] as $junk) { $this->refused($action, $field, $junk); }
                    }
                    if ($type === 'prose') { $this->refused($action, $field, '12345 678 ab'); }                                          // sentences have to be mostly words
                    if (!in_array($field, INPUT_MULTILINE, true)) { $this->refused($action, $field, "Ama\nMensah"); }                 // line breaks in a one-line box
                }
                $checked++;
            }
        }
        $this->assertGreaterThan(80, $checked);
    }

    public function testRealInputStillGoesThrough(): void
    {
        foreach (['Loved it, 10/10 would buy again!', "Got 12 for my sister's birthday", 'Mmmm delicious', 'Hahaha my kids finished the box in one day', 'KFC who? POOKIES all the way'] as $ok) {
            $_POST = ['body' => $ok]; $this->assertNull(input_check('submit_review_action'), "'$ok' should be fine");
        }
        foreach (['GA-123-4567', 'House No. 12, Ring Road', 'C123/45 Osu'] as $ok) {   // addresses can be mostly numbers
            $_POST = ['address_line' => $ok]; $this->assertNull(input_check('place_order_action'), "'$ok' should be fine");
        }
        $_POST = ['instructions' => 'Call 0241234567 at the gate']; $this->assertNull(input_check('place_order_action'));
        $_POST = ['first_name' => '  Ama ', 'last_name' => "O'Neil-Mensah", 'email' => 'ama.mensah@ashesi.edu.gh', 'phone' => '+233 24 123 4567'];
        $this->assertNull(input_check('register_action'));
        $_POST = ['body' => "Lovely cookies.\nWill order again!", 'rating' => '5', 'title' => 'So good'];
        $this->assertNull(input_check('submit_review_action'));
    }

    public function testReviewClassRefusesJunkEvenIfTheFormIsSkipped(): void
    {
        $this->assertNotNull((new ReviewClass())->reply(0, 'asdfghjkl'));
        $this->assertNotNull((new ReviewClass())->reply(0, '123456 7890'));
        $this->assertNotNull(input_problem('12345 ab', ['Review', 0, 2000, 'prose']));
    }

    public function testWhitespaceInsideTextIsTidied(): void
    {
        $cases = [
            ['submit_review_action', 'body', "Good          cookie", 'Good cookie'],                          // runs of spaces
            ['submit_review_action', 'body', "Good cookie\n\n\n\n\n\nloved it", "Good cookie\n\nloved it"],   // piles of blank lines
            ['submit_review_action', 'body', "  line one  \n   line two  ", "line one\nline two"],             // each line trimmed
            ['submit_review_action', 'body', "Lo\u{200B}ved it\u{FEFF}", 'Loved it'],                         // invisible characters
            ['submit_review_action', 'title', "Nice\u{00A0}\u{00A0}one\tagain", 'Nice one again'],           // non-breaking spaces + tabs
            ['add_category_action', 'name', 'Holiday     Specials', 'Holiday Specials'],
            ['register_action', 'email', "\u{200B}ama@gmail.com ", 'ama@gmail.com'],
            ['admin_coupon_action', 'code', "SWEET\u{200B}20", 'SWEET20'],
        ];
        foreach ($cases as [$action, $field, $in, $out]) {
            $_POST = [$field => $in]; input_tidy($action);
            $this->assertSame($out, $_POST[$field], "$action.$field");
            $this->assertNull(input_check($action), "$action.$field should pass once tidied");
        }
        $_POST = ['city' => "Accra\nOsu"]; input_tidy('place_order_action');                                  // a line break in a one-line box
        $this->assertNotNull(input_check('place_order_action'));                                                // is still refused, not hidden
    }
}
