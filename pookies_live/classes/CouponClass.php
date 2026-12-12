<?php
/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 *
 * - I first identified that customers should be able to enter a coupon code
 *   and receive a discount when the code met the required conditions.
 * - I used AI to help structure the database queries needed to retrieve
 *   coupon information and translate the validation requirements into PHP logic.
 * - When I encountered issues involving discount calculations or updating
 *   order totals, I shared the relevant code and used AI to help identify
 *   and correct the problem.
 *
 * Independently developed:
 * - Deciding to include coupon functionality.
work through conditions such as checking whether a coupon
 *   exists, whether it is still valid and whether it meets the requirements
 *   for application.
 * - Defining how customers should apply discount codes.
 * - Determining the conditions under which a coupon should be accepted.
 * - Deciding how discounts should affect the checkout total.
 * - Testing valid and invalid coupon scenarios.
 *
 * Also applies to: controllers/CouponController.php,
 * actions/apply_coupon_action.php
 */

// coupons, checked on the server so nobody can give themselves a discount
class CouponClass extends db_class
{
    public function find(string $code): ?array { return $this->fetchOne('SELECT * FROM pookies_coupons WHERE code = ? AND deleted_at IS NULL', [strtoupper(trim($code))]); }

    // checks the code is real, in date, not used up, and the order is big enough
    public function validate(string $code, float $subtotal, ?int $userId): array
    {
        $c = $this->find($code);
        if (!$c || !$c['is_active'] || (float) $c['discount_value'] <= 0) { return ['ok' => false, 'error' => 'That discount code is not valid.']; }
        $now = now_accra()->format('Y-m-d H:i:s');
        if ($c['starts_at'] && $now < $c['starts_at']) { return ['ok' => false, 'error' => 'That code is not active yet.']; }
        if ($c['expires_at'] && $now > $c['expires_at']) { return ['ok' => false, 'error' => 'That code has expired.']; }
        if ($subtotal < (float) $c['min_order_value']) {
            // short = how much more they need to add, so we can tell them
            $short = round((float) $c['min_order_value'] - $subtotal, 2);
            return ['ok' => false, 'short' => $short, 'code' => $c['code'], 'min' => (float) $c['min_order_value'],
                    'error' => 'This code needs a minimum order of ' . format_money($c['min_order_value']) . '. Add ' . format_money($short) . ' more to use it.'];
        }
        if ($c['usage_limit'] !== null && (int) $c['used_count'] >= (int) $c['usage_limit']) { return ['ok' => false, 'error' => 'That code has reached its usage limit.']; }
        if ($userId) {
            $used = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_coupon_usage WHERE coupon_id = ? AND user_id = ?', [$c['id'], $userId]);
            if ($used >= (int) $c['per_user_limit']) { return ['ok' => false, 'error' => 'You have already used this code.']; }
        }
        $disc = $c['discount_type'] === 'percentage' ? $subtotal * (float) $c['discount_value'] / 100 : (float) $c['discount_value'];
        if ($c['discount_type'] === 'percentage' && $c['max_discount'] !== null) { $disc = min($disc, (float) $c['max_discount']); }
        $disc = round(max(0, min($disc, $subtotal)), 2);
        if ($disc <= 0) { return ['ok' => false, 'error' => 'That discount code is not valid.']; }   // old coupons saved with a 0 cap
        return ['ok' => true, 'coupon' => $c, 'discount' => $disc];
    }

    // records the coupon was used (only once per order)
    public function recordUsage(int $couponId, int $userId, int $orderId, float $amount): void
    {
        $n = $this->execute('INSERT IGNORE INTO pookies_coupon_usage (coupon_id, user_id, order_id, discount_amount) VALUES (?,?,?,?)', [$couponId, $userId, $orderId, $amount]);
        if ($n > 0) { $this->execute('UPDATE pookies_coupons SET used_count = used_count + 1 WHERE id = ?', [$couponId]); }
    }

    public function all(): array { return $this->fetchAll('SELECT * FROM pookies_coupons WHERE deleted_at IS NULL ORDER BY is_active DESC, created_at DESC'); }

    // the bin, newest deleted first
    public function deleted(): array { return $this->fetchAll('SELECT * FROM pookies_coupons WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'); }

    // reads a number box strictly: null = left blank, false = not a proper number (negatives, "abc", "1e3", spaces in the middle)
    private static function num($v, bool $whole)
    {
        if (is_array($v)) { return false; }
        $v = trim((string) ($v ?? ''));
        if ($v === '') { return null; }
        if ($whole) { return preg_match('/^\d{1,9}$/', $v) ? (int) $v : false; }
        return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v) ? round((float) $v, 2) : false;
    }

    // a real yyyy-mm-dd date or null if blank, false if it's rubbish
    private static function day($v)
    {
        $v = trim((string) ($v ?? ''));
        if ($v === '') { return null; }
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : false;
    }

    // checks everything and refuses bad values instead of quietly fixing them, so admin knows what's wrong
    public function save(array $d, ?int $id): array
    {
        $err = [];
        $code = trim((string) ($d['code'] ?? ''));
        if ($code === '') { $err[] = 'Enter a coupon code.'; }
        elseif (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code)) { $err[] = 'The code can only use letters, numbers, - and _ (no spaces), 2 to 40 characters.'; }
        elseif (!preg_match('/[A-Za-z]/', $code)) { $err[] = 'The code needs at least one letter.'; }
        $code = strtoupper($code);

        $type = ($d['discount_type'] ?? '') === 'fixed' ? 'fixed' : 'percentage';
        $val = self::num($d['discount_value'] ?? '', false);
        if ($val === null || $val === false || $val <= 0) { $err[] = 'Discount value has to be a number above 0 (no minus signs).'; $val = null; }
        elseif ($type === 'percentage' && ($val < 1 || $val > 90)) { $err[] = 'Percentage discounts have to be between 1% and 90% so orders still cover baking costs.'; }
        elseif ($type === 'fixed' && $val > 10000) { $err[] = 'Fixed discounts can be at most GHS 10,000.'; }

        $min = self::num($d['min_order_value'] ?? '', false);
        if ($min === false || ($min !== null && $min > 100000)) { $err[] = 'Minimum order has to be 0 or more (leave it as 0 for no minimum).'; $min = null; }
        $min = $min ?? 0.0;
        // a fixed discount as big as the order would make it free
        if ($type === 'fixed' && $val !== null && $val >= $min) { $err[] = 'For a fixed discount the minimum order has to be more than the discount (e.g. GHS 20 off needs a minimum above GHS 20), or orders could end up free.'; }

        // max discount only means something for % coupons, blank = no cap, but 0 would make the coupon useless
        $cap = $type === 'percentage' ? self::num($d['max_discount'] ?? '', false) : null;
        if ($cap === false || ($cap !== null && ($cap <= 0 || $cap > 100000))) { $err[] = 'Max discount has to be more than 0, or leave it blank for no cap.'; $cap = null; }

        $limit = self::num($d['usage_limit'] ?? '', true);
        if ($limit === false || $limit === 0 || ($limit !== null && $limit > 1000000)) { $err[] = 'Total usage limit has to be a whole number of at least 1 (or leave it blank for unlimited).'; $limit = null; }
        $perUser = self::num($d['per_user_limit'] ?? '', true);
        if ($perUser === null) { $perUser = 1; }
        if ($perUser === false || $perUser < 1 || $perUser > 1000) { $err[] = 'Uses per customer has to be a whole number from 1 to 1000.'; $perUser = 1; }
        elseif ($limit !== null && $perUser > $limit) { $err[] = 'Uses per customer can\'t be more than the total usage limit.'; }

        $prev = $id ? $this->fetchOne('SELECT starts_at, expires_at, used_count FROM pookies_coupons WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
        if ($id && !$prev) { return ['ok' => false, 'errors' => ['That coupon doesn\'t exist anymore.']]; }
        if ($prev && $limit !== null && $limit < (int) $prev['used_count']) { $err[] = 'This code has already been used ' . (int) $prev['used_count'] . ' times, so the total limit can\'t go below that.'; }

        $s = self::day($d['starts_at'] ?? ''); $e = self::day($d['expires_at'] ?? '');
        if ($s === false) { $err[] = 'The start date isn\'t a real date.'; $s = null; }
        if ($e === false) { $err[] = 'The expiry date isn\'t a real date.'; $e = null; }
        $start = $s ? $s . ' 00:00:00' : null; $exp = $e ? $e . ' 23:59:59' : null;
        if ($start && $exp && $exp < $start) { $err[] = 'Expiry must be after the start date.'; }
        $today = now_accra()->format('Y-m-d 00:00:00');
        if ($start && $start < $today && (!$prev || $prev['starts_at'] !== $start)) { $err[] = 'A coupon can\'t start in the past. Choose today or a later date.'; }
        if ($exp && $exp < $today && (!$prev || $prev['expires_at'] !== $exp)) { $err[] = 'The expiry date has already passed. Choose today or a later date.'; }

        $desc = trim(preg_replace('/\s+/u', ' ', (string) ($d['description'] ?? '')));
        if (mb_strlen($desc) > 255) { $err[] = 'Description can be at most 255 characters.'; }

        if ($err) { return ['ok' => false, 'errors' => $err]; }
        $vals = [$code, $desc, $type, $val, $min, $cap, $start, $exp, $limit, $perUser, !empty($d['is_active']) ? 1 : 0];
        try {
            if ($id) { $this->execute('UPDATE pookies_coupons SET code=?, description=?, discount_type=?, discount_value=?, min_order_value=?, max_discount=?, starts_at=?, expires_at=?, usage_limit=?, per_user_limit=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
            else { $this->execute('INSERT INTO pookies_coupons (code, description, discount_type, discount_value, min_order_value, max_discount, starts_at, expires_at, usage_limit, per_user_limit, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?)', $vals); }
        } catch (PDOException $e) {
            // deleted coupons keep their code, so say where it's hiding
            $binned = $this->fetchValue('SELECT 1 FROM pookies_coupons WHERE code = ? AND deleted_at IS NOT NULL', [$code]);
            return ['ok' => false, 'errors' => [$binned ? 'A deleted coupon already uses that code. Restore it from "Deleted coupons" below or pick a different code.' : 'That code already exists.']];
        }
        return ['ok' => true, 'errors' => []];
    }

    // safe delete: it stops working and leaves the list, but stays in the db so old orders and receipts still make sense
    public function delete(int $id): bool
    {
        return $this->execute('UPDATE pookies_coupons SET deleted_at = NOW(), is_active = 0 WHERE id = ? AND deleted_at IS NULL', [$id]) > 0;
    }

    // brings it back switched off, so admin turns it on when they're ready
    public function restore(int $id): bool
    {
        return $this->execute('UPDATE pookies_coupons SET deleted_at = NULL, is_active = 0 WHERE id = ? AND deleted_at IS NOT NULL', [$id]) > 0;
    }
}
