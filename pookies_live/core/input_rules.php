<?php
// rules for every box on the site, php checks them here and validate.js / main.js show the same messages in the browser
// text boxes:   [label, min length, max length, 'words' | 'prose' | 'name' | 'code']      (min > 0 = required)
//               prose = sentences people read (reviews, messages, descriptions): also has to be mostly letters, not numbers
// email, phone: [label, required 0/1, max length, 'email' | 'new_email' | 'phone']   (new_email = sign up, stricter)
// numbers:      [label, lowest, highest, 'int' | 'money', required true/false]
// dates:        [label, 0, 0, 'date' | 'datetime' | 'time', required true/false]
const INPUT_RULES = [
    // customers
    'register_action'        => ['first_name' => ['First name', 2, 60, 'name'], 'last_name' => ['Last name', 2, 60, 'name'],
                                 'email' => ['Email address', 1, 190, 'new_email'], 'phone' => ['Phone number', 1, 30, 'phone']],
    'login_action'           => ['email' => ['Email address', 1, 190, 'email']],
    'forgot_password_action' => ['email' => ['Email address', 1, 190, 'email']],
    'subscribe_newsletter_action' => ['email' => ['Email address', 1, 190, 'email']],
    'update_account_action'  => ['first_name' => ['First name', 2, 60, 'name'], 'last_name' => ['Last name', 2, 60, 'name'], 'phone' => ['Phone number', 1, 30, 'phone']],
    'save_address_action'    => ['label' => ['Address label', 0, 60, 'words'], 'recipient_name' => ['Recipient name', 2, 120, 'name'], 'phone' => ['Phone number', 1, 30, 'phone'],
                                 'address_line' => ['Street address', 5, 255, 'words'], 'area' => ['Area', 0, 120, 'words'], 'city' => ['City', 2, 120, 'words'],
                                 'zone_id' => ['Delivery zone', 1, 1000000, 'int', false]],
    'place_order_action'     => ['recipient_name' => ['Recipient name', 2, 120, 'name'], 'delivery_phone' => ['Phone number', 1, 30, 'phone'], 'address_line' => ['Street address', 5, 255, 'words'],
                                 'area' => ['Area', 0, 120, 'words'], 'city' => ['City', 2, 120, 'words'], 'instructions' => ['Delivery instructions', 0, 500, 'words'],
                                 'gift_recipient_name' => ['Gift recipient', 0, 120, 'name'], 'gift_message' => ['Gift message', 0, 500, 'prose'], 'coupon_code' => ['Discount code', 0, 40, 'code'],
                                 'zone_id' => ['Delivery zone', 1, 1000000, 'int', true], 'delivery_date' => ['Delivery date', 0, 0, 'date', true], 'slot_id' => ['Time slot', 1, 1000000, 'int', false]],
    'apply_coupon_action'    => ['coupon_code' => ['Discount code', 0, 40, 'code'], 'zone_id' => ['Delivery zone', 1, 1000000, 'int', false]],
    'add_to_cart_action'     => ['qty' => ['Quantity', 1, 99, 'int', false]],
    'update_qty_action'      => ['qty' => ['Quantity', 0, 99, 'int', true]],
    'submit_review_action'   => ['rating' => ['Star rating', 1, 5, 'int', true], 'title' => ['Review headline', 0, 120, 'prose'], 'body' => ['Review', 0, 2000, 'prose']],
    // admin: products, categories etc
    'add_product_action'     => ['name' => ['Product name', 2, 160, 'words'], 'sku' => ['SKU', 2, 40, 'code'],
                                 'short_description' => ['Shop card line', 0, 120, 'prose'], 'description' => ['Description', 0, 5000, 'prose'],
                                 'ingredients' => ['Ingredients', 0, 2000, 'words'], 'allergens' => ['Allergens', 0, 255, 'words'],
                                 'flavour_notes' => ['Flavour notes', 0, 255, 'words'], 'texture_notes' => ['Texture notes', 0, 255, 'words'], 'image_alt' => ['Image description', 0, 160, 'words'],
                                 'price' => ['Price', 0.01, 10000, 'money', true], 'box_surcharge' => ['Cookie Lab surcharge', 0, 1000, 'money', false],
                                 'stock_qty' => ['Stock quantity', 0, 100000, 'int', false], 'low_stock_threshold' => ['Low stock warning', 0, 10000, 'int', false],
                                 'limited_quantity' => ['Run size', 1, 100000, 'int', false], 'brand_id' => ['Brand', 1, 1000000, 'int', false],
                                 'limited_starts_at' => ['Available from', 0, 0, 'datetime', false], 'limited_ends_at' => ['Available until', 0, 0, 'datetime', false]],
    'update_product_action'  => null, // same as add_product_action (filled in below)
    'product_image_action'   => ['image_alt' => ['Image description', 0, 160, 'words']],
    'add_category_action'    => ['name' => ['Category name', 2, 120, 'words'], 'description' => ['Description', 0, 255, 'prose']],
    'update_category_action' => ['name' => ['Category name', 2, 120, 'words'], 'description' => ['Description', 0, 255, 'prose']],
    'add_brand_action'       => ['name' => ['Brand name', 2, 120, 'words'], 'description' => ['Description', 0, 255, 'prose']],
    'update_brand_action'    => ['name' => ['Brand name', 2, 120, 'words'], 'description' => ['Description', 0, 255, 'prose']],
    'admin_cookie_lab_action'=> ['name' => ['Box name', 2, 80, 'words'], 'quantity' => ['Cookies per box', 2, 24, 'int', false], 'price' => ['Box price', 0.01, 10000, 'money', false]],
    'admin_featured_action'  => ['product_id' => ['Cookie', 1, 1000000, 'int', true], 'title' => ['Feature title', 0, 160, 'words'], 'promo_description' => ['Promotional description', 0, 500, 'prose'],
                                 'starts_at' => ['Start', 0, 0, 'datetime', true], 'ends_at' => ['End', 0, 0, 'datetime', true]],
    'admin_coupon_action'    => ['code' => ['Coupon code', 2, 40, 'code'], 'description' => ['Coupon description', 0, 255, 'prose'],
                                 'discount_value' => ['Discount value', 0.01, 10000, 'money', false], 'min_order_value' => ['Minimum order', 0, 100000, 'money', false],
                                 'max_discount' => ['Maximum discount', 0.01, 100000, 'money', false], 'usage_limit' => ['Total usage limit', 1, 1000000, 'int', false],
                                 'per_user_limit' => ['Uses per customer', 1, 1000, 'int', false], 'starts_at' => ['Start date', 0, 0, 'date', false], 'expires_at' => ['Expiry date', 0, 0, 'date', false]],
    // admin: everything else
    'update_delivery_action' => ['name' => ['Zone name', 2, 120, 'words'], 'description' => ['Areas covered', 0, 255, 'words'],
                                 'label' => ['Time slot label', 2, 60, 'words'], 'reason' => ['Closure reason', 0, 190, 'words'],
                                 'fee' => ['Delivery fee', 0, 10000, 'money', false], 'max_orders' => ['Orders per slot', 1, 1000, 'int', false],
                                 'min_lead_hours' => ['Notice needed (hours)', 0, 336, 'int', false], 'window_days' => ['Booking window (days)', 1, 365, 'int', false],
                                 'start_time' => ['Start time', 0, 0, 'time', false], 'end_time' => ['End time', 0, 0, 'time', false], 'closure_date' => ['Closed date', 0, 0, 'date', false]],
    'update_order_status_action' => ['note' => ['Note', 0, 500, 'words']],
    'admin_inventory_action' => ['note' => ['Stock note', 0, 255, 'words'], 'delta' => ['Quantity', -100000, 100000, 'int', true]],
    'admin_review_action'    => ['note' => ['Reason', 0, 255, 'words'], 'reply' => ['Reply', 0, 1000, 'prose']],
    'admin_settings_action'  => ['business_name' => ['Business name', 2, 80, 'words'], 'business_email' => ['Business email', 0, 190, 'email'], 'business_phone' => ['Business phone', 0, 30, 'phone'],
                                 'insight_min_orders' => ['Orders needed for insights', 1, 1000, 'int', false], 'retention' => ['Keep view history (days)', 7, 3650, 'int', false]],
    'admin_weekly_report_action' => ['email' => ['Report email', 1, 190, 'email']],
];

// keyboard rows, for spotting "asdfgh" type mashing (forwards and backwards)
const KEYBOARD_ROWS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
const KEYBOARD_MASH = ['asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl', 'qwer', 'zxcv', 'xcvb', 'cvbn', 'vbnm', 'uiop', 'lkjh', 'fdsa'];

// catches text that's technically letters but isn't real writing: keyboard mashing, the same word over and over,
// no-vowel nonsense, a1b2c3 jumbles. $prose = sentences, which also have to be more letters than numbers
function text_junk_problem(string $v, string $label, bool $prose): ?string
{
    $letters = preg_match_all('/\p{L}/u', $v); $digits = preg_match_all('/\p{N}/u', $v);
    if ($prose && $digits > $letters) { return $label . ' should be written in words, not mostly numbers.'; }
    $words = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $v, -1, PREG_SPLIT_NO_EMPTY), fn($t) => preg_match('/\p{L}/u', $t)));
    if (!$words) { return null; }
    $junk = 0;
    foreach ($words as $t) {
        $low = mb_strtolower($t); $only = preg_replace('/\P{L}/u', '', $low);
        $isJunk = (mb_strlen($only) >= 4 && $t !== mb_strtoupper($t) && !preg_match('/[aeiouy\x{00E0}-\x{00FF}]/u', $only))   // no vowels at all (acronyms like GHS are fine)
            || preg_match('/^(.{1,3})\1{2,}$/u', $low) && mb_strlen($low) >= 6                                                 // hjhjhj, hahahaha
            || preg_match_all('/\p{L}+|\p{N}+/u', $t) >= 5                                                                       // a1b2c3
            || mb_strlen($t) > 30                                                                                                 // one giant "word"
            || in_array($only, KEYBOARD_MASH, true);
        if (!$isJunk) {
            foreach (KEYBOARD_ROWS as $row) {
                foreach ([$row, strrev($row)] as $r) { for ($i = 0; $i + 5 <= strlen($r); $i++) { if (str_contains($only, substr($r, $i, 5))) { $isJunk = true; break 3; } } }
            }
        }
        if ($isJunk) { $junk++; }
    }
    if ($junk * 2 > count($words)) { return $label . ' doesn\'t look like real words. Please write it properly.'; }
    // the same word over and over ("lol lol lol lol")
    if (count($words) >= 4) {
        $counts = array_count_values(array_map('mb_strtolower', $words));
        if (max($counts) * 2 > count($words)) { return $label . ' repeats the same word too much.'; }
    }
    return null;
}

// the only boxes that are textareas, every other box is one line so a line break or tab in it means someone's sending it by hand
const INPUT_MULTILINE = ['body', 'description', 'gift_message', 'ingredients', 'instructions', 'promo_description', 'reply'];

// cleans the spacing in a text box before it's checked or saved:
// invisible characters go, odd spaces (non-breaking, tabs...) become normal ones, runs of spaces become one,
// every line is trimmed and multi-line boxes keep at most one blank line in a row.
// line breaks in one-line boxes are left in on purpose so input_check() refuses them instead of hiding it
function tidy_text(string $v, bool $multiline): string
{
    $v = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $v) ?? $v;
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[^\S\n]+/u', ' ', $v) ?? $v;            // every space-like character except a line break -> one space
    $v = preg_replace('/ *\n */u', "\n", $v) ?? $v;             // trim each line
    if ($multiline) { $v = preg_replace('/\n{3,}/u', "\n\n", $v) ?? $v; }
    return trim($v);
}

// tidies every text box the action has rules for, straight in $_POST so post_str() and the classes all get the clean version
function input_tidy(string $action): void
{
    foreach (input_rules_for($action) as $field => $rule) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field]) || !in_array($rule[3], ['words', 'prose', 'name', 'code', 'email', 'new_email', 'phone'], true)) { continue; }
        $_POST[$field] = tidy_text($_POST[$field], in_array($field, INPUT_MULTILINE, true));
    }
}

// rules for one action
function input_rules_for(string $action): array
{
    $r = INPUT_RULES[$action] ?? [];
    if ($action === 'update_product_action') { $r = INPUT_RULES['add_product_action']; }
    return $r ?: [];
}

// checks one value, returns what's wrong or null
function input_problem(string $value, array $rule): ?string
{
    [$label, $min, $max, $type] = $rule;
    if ($value !== '' && preg_match('/^[\s\p{Z}\x{200B}\x{FEFF}]+$/u', $value)) { return $label . ' can\'t be just spaces.'; }
    $v = trim($value);
    $len = mb_strlen($v);

    // numbers and dates: min / max are the lowest and highest value, not the length
    if (in_array($type, ['int', 'money', 'date', 'datetime', 'time'], true)) {
        if ($v === '') { return !empty($rule[4]) ? $label . ' is required.' : null; }
        if ($type === 'int' && !preg_match('/^-?\d{1,9}$/', $v)) { return $label . ' must be a whole number.'; }
        if ($type === 'money' && !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v)) { return $label . ' must be an amount like 25 or 25.50.'; }
        if ($type === 'int' || $type === 'money') {
            $n = (float) $v;
            if ($n < $min) { return $label . ' must be at least ' . $min . '.'; }
            if ($n > $max) { return $label . ' can be at most ' . $max . '.'; }
            return null;
        }
        $formats = ['date' => ['Y-m-d'], 'datetime' => ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'], 'time' => ['H:i', 'H:i:s']][$type];
        foreach ($formats as $f) {                                   // "2026-02-31" or "25:00" won't match
            $d = DateTime::createFromFormat('!' . $f, $v);
            if ($d && $d->format($f) === $v) { return null; }
        }
        return $label . ' isn\'t a real ' . ($type === 'time' ? 'time' : 'date') . '.';
    }

    if ($len === 0) { return $min > 0 ? $label . ' is required.' : null; }
    if ($type === 'email' || $type === 'new_email') {
        if ($len > $max) { return $label . ' can be at most ' . $max . ' characters.'; }
        return email_problem($v, $type === 'new_email');
    }
    if ($type === 'phone') {
        return normalise_gh_phone($v) !== null ? null : 'Enter a valid Ghana number, like 024 123 4567 or +233 24 123 4567.';
    }
    if ($len < $min) { return $label . ' needs at least ' . $min . ' characters.'; }
    if ($len > $max) { return $label . ' can be at most ' . $max . ' characters (you have ' . $len . ').'; }
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $v)) { return $label . ' contains characters that aren\'t allowed.'; }
    if ($type === 'code') {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $v)) { return $label . ' can only use letters, numbers, - and _ (no spaces).'; }
        if (!preg_match('/[A-Za-z]/', $v)) { return $label . ' must include at least one letter.'; }
        return null;
    }
    if ($type === 'name') {
        $v = tidy_name($v);
        if (!preg_match("/^[\\p{L}][\\p{L}\\p{M}\\s'\u{2019}.\\-]*$/u", $v)) { return $label . ' can only use letters, spaces, hyphens and apostrophes.'; }
        if (preg_match_all('/\\p{L}/u', $v) < 2) { return $label . ' needs at least 2 letters.'; }
        // has to end in a letter (or "Jr."), and no "--", "''" or "Ama -Mensah"
        if (!preg_match('/[\\p{L}\\p{M}.]$/u', $v) || preg_match("/[\\-'\u{2019}.]{2,}|[\\-'\u{2019}]\\s|\\s[\\-'\u{2019}.]/u", $v)) { return $label . ' doesn\'t look like a real name, check the spaces and symbols.'; }
        return null;
    }
    // words
    if (preg_match('/<\s*\/?\s*[a-z!]/i', $v)) { return $label . ' can\'t contain HTML or code.'; }
    if (preg_match_all('/\p{L}/u', $v) < 2) { return $label . ' must contain words, not just numbers or symbols.'; }
    if (preg_match('/^(.)\1+$/u', preg_replace('/\s+/', '', $v))) { return $label . ' doesn\'t look like real text.'; }
    if (preg_match('/(.)\1{9,}/u', $v)) { return $label . ' has too many repeated characters.'; }
    return text_junk_problem($v, $label, $type === 'prose');
}

// checks the whole form, returns the first problem
function input_check(string $action): ?string
{
    foreach (input_rules_for($action) as $field => $rule) {
        if (!array_key_exists($field, $_POST)) { continue; }        // only fields this form actually sent
        $val = $_POST[$field];
        if (is_array($val)) { return $rule[0] . ' is not valid.'; }
        if (($p = input_problem((string) $val, $rule)) !== null) { return $p; }
        if (!in_array($field, INPUT_MULTILINE, true) && preg_match('/[\r\n\t\x0B\f]/', (string) $val)) { return $rule[0] . ' can\'t have line breaks or tabs.'; }
    }
    return null;
}

// same rules as json for the js
function input_rules_json(): string
{
    $all = INPUT_RULES; $all['update_product_action'] = $all['add_product_action'];
    return json_encode($all, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
}
