<?php
// the customer's taste profile
// what they told us comes from the quiz, what we guess only comes from paid orders (not views or clicks)
class TasteProfileClass extends db_class
{
    public const PROFILES = [
        'chocolate_enthusiast' => ['The Chocolate Enthusiast', 'You reach for rich, chocolatey cookies first.'],
        'classic_lover'        => ['The Classic Cookie Lover', 'Timeless flavours done properly are your thing.'],
        'fruity_explorer'      => ['The Fruity Explorer', 'Bright, fruit-forward flavours catch your eye.'],
        'nutty_adventurer'     => ['The Nutty Adventurer', 'Toasty nuts and nut butters win you over.'],
        'sweet_tooth'          => ['The Sweet Tooth', 'The sweeter and gooier, the better.'],
    ];
    public const KEYS = ['sweetness', 'chocolate_pref', 'chocolate_type', 'flavour', 'texture', 'richness', 'dietary', 'occasion'];

    // which profile they are from their answers
    public function classify(array $a): string
    {
        $flavour = $a['flavour'] ?? 'mix';
        if ($flavour === 'chocolate' || ($a['chocolate_pref'] ?? '') === 'love' && $flavour === 'mix') { return 'chocolate_enthusiast'; }
        if ($flavour === 'fruity') { return 'fruity_explorer'; }
        if ($flavour === 'nutty')  { return 'nutty_adventurer'; }
        if (($a['sweetness'] ?? '') === 'high' && $flavour !== 'classic') { return 'sweet_tooth'; }
        return 'classic_lover';
    }

    public function getProfile(int $userId): ?array
    {
        $p = $this->fetchOne('SELECT * FROM pookies_taste_profiles WHERE user_id = ?', [$userId]);
        if (!$p) { return null; }
        $p['explicit'] = $p['inferred'] = [];
        foreach ($this->fetchAll('SELECT * FROM pookies_taste_preferences WHERE taste_profile_id = ? ORDER BY weight DESC', [$p['id']]) as $r) { $p[$r['source']][$r['pref_key']][] = $r; }
        return $p;
    }

    // their quiz answers as key => value (for recommendations and filling the quiz back in)
    public function explicitAnswers(int $userId): array
    {
        $out = [];
        foreach ($this->fetchAll("SELECT pref_key, pref_value FROM pookies_taste_preferences tp JOIN pookies_taste_profiles p ON p.id = tp.taste_profile_id WHERE p.user_id = ? AND tp.source = 'explicit'", [$userId]) as $r) { $out[$r['pref_key']] = $r['pref_value']; }
        return $out;
    }

    // saves the profile from the quiz, retaking it overwrites the old one
    public function saveFromAnswers(int $userId, array $answers): string
    {
        $key = $this->classify($answers);
        [$name, $summary] = self::PROFILES[$key];
        $this->begin();
        $this->execute('INSERT INTO pookies_taste_profiles (user_id, profile_key, profile_name, summary, flavour_finder_completed_at) VALUES (?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE profile_key = VALUES(profile_key), profile_name = VALUES(profile_name), summary = VALUES(summary), flavour_finder_completed_at = NOW()', [$userId, $key, $name, $summary]);
        $pid = (int) $this->fetchValue('SELECT id FROM pookies_taste_profiles WHERE user_id = ?', [$userId]);
        $this->execute("DELETE FROM pookies_taste_preferences WHERE taste_profile_id = ? AND source = 'explicit'", [$pid]);
        foreach (self::KEYS as $k) {
            if (isset($answers[$k]) && $answers[$k] !== '') { $this->execute("INSERT INTO pookies_taste_preferences (taste_profile_id, pref_key, pref_value, source, weight) VALUES (?,?,?,'explicit',1)", [$pid, $k, $answers[$k]]); }
        }
        $this->commit();
        $this->inferFromPurchases($userId);
        return $key;
    }

    // quiz answers from before they logged in get saved to their account
    public function adoptSessionAnswers(int $userId): void
    {
        if (!empty($_SESSION['ff_answers']) && is_array($_SESSION['ff_answers']) && !$this->fetchValue('SELECT id FROM pookies_taste_profiles WHERE user_id = ? AND flavour_finder_completed_at IS NOT NULL', [$userId])) {
            $this->saveFromAnswers($userId, $_SESSION['ff_answers']);
            if (!empty($_SESSION['ff_attempt'])) { $this->execute('UPDATE pookies_flavour_finder_attempts SET user_id = ? WHERE id = ? AND user_id IS NULL', [$userId, (int) $_SESSION['ff_attempt']]); }
        }
    }

    // what flavours they actually buy
    public function purchaseAffinity(int $userId): ?array
    {
        $rows = $this->fetchAll('SELECT v.product_id, v.units, v.order_id, v.source, (v.sold_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS recent,
                fa.chocolate_level, fa.fruity_level, fa.nutty_level, fa.classic_level, fa.sweetness_level, fa.richness_level, fa.texture
            FROM ' . SALES_LINES . ' v LEFT JOIN pookies_flavour_attributes fa ON fa.product_id = v.product_id WHERE v.user_id = ?', [$userId]);
        if (!$rows) { return null; }
        $fam = ['chocolate' => 0.0, 'fruity' => 0.0, 'nutty' => 0.0, 'classic' => 0.0]; $tex = []; $units = []; $orders = []; $box = [];
        $sw = $rich = $wsum = 0.0; $orderIds = [];
        foreach ($rows as $r) {
            $w = (float) $r['units'] * ($r['recent'] ? 1.5 : 1.0);
            $fam['chocolate'] += $w * (int) $r['chocolate_level']; $fam['fruity'] += $w * (int) $r['fruity_level'];
            $fam['nutty'] += $w * (int) $r['nutty_level'];         $fam['classic'] += $w * (int) $r['classic_level'];
            $sw += $w * (int) $r['sweetness_level']; $rich += $w * (int) $r['richness_level']; $wsum += $w;
            if ($r['texture']) { $tex[$r['texture']] = ($tex[$r['texture']] ?? 0) + $w; }
            $pid = (int) $r['product_id'];
            $units[$pid] = ($units[$pid] ?? 0) + (int) $r['units'];
            $orders[$pid][$r['order_id']] = true;
            if ($r['source'] === 'custom_box') { $box[$pid] = ($box[$pid] ?? 0) + (int) $r['units']; }
            $orderIds[$r['order_id']] = true;
        }
        $total = array_sum($fam) ?: 1.0;
        return ['family' => array_map(fn($v) => $v / $total, $fam), 'sweetness' => $wsum ? $sw / $wsum : 0, 'richness' => $wsum ? $rich / $wsum : 0, 'texture' => $tex,
                'units' => $units, 'orders_by_product' => array_map('count', $orders), 'box_units' => $box, 'order_count' => count($orderIds), 'total_units' => array_sum($units)];
    }

    // updates the guessed part of the profile from what they bought
    public function inferFromPurchases(int $userId): void
    {
        $a = $this->purchaseAffinity($userId);
        if (!$a) { return; }
        arsort($a['family']);
        $topFam = array_key_first($a['family']);
        $pid = (int) $this->fetchValue('SELECT id FROM pookies_taste_profiles WHERE user_id = ?', [$userId]);
        if (!$pid) {
            $key = ['chocolate' => 'chocolate_enthusiast', 'fruity' => 'fruity_explorer', 'nutty' => 'nutty_adventurer', 'classic' => 'classic_lover'][$topFam];
            [$name, $summary] = self::PROFILES[$key];
            $pid = $this->insert('INSERT INTO pookies_taste_profiles (user_id, profile_key, profile_name, summary) VALUES (?,?,?,?)', [$userId, $key, $name, 'Based on what you have ordered: ' . strtolower($summary)]);
        }
        $this->begin();
        $this->execute("DELETE FROM pookies_taste_preferences WHERE taste_profile_id = ? AND source = 'inferred'", [$pid]);
        $ins = fn(string $k, string $v, float $w) => $this->execute("INSERT INTO pookies_taste_preferences (taste_profile_id, pref_key, pref_value, source, weight) VALUES (?,?,?,'inferred',?)", [$pid, $k, $v, round($w, 2)]);
        foreach (array_slice($a['family'], 0, 2, true) as $f => $share) { if ($share >= 0.2) { $ins('flavour', $f, $share * 100); } }
        if ($a['texture']) { arsort($a['texture']); $t = array_key_first($a['texture']); $ins('texture', $t, $a['texture'][$t] / array_sum($a['texture']) * 100); }
        $ins('sweetness', $a['sweetness'] >= 3.8 ? 'high' : ($a['sweetness'] >= 2.6 ? 'medium' : 'low'), $a['sweetness'] / 5 * 100);
        $ins('richness', $a['richness'] >= 3.8 ? 'rich' : ($a['richness'] >= 2.6 ? 'medium' : 'light'), $a['richness'] / 5 * 100);
        $this->execute('UPDATE pookies_taste_profiles SET last_inferred_at = NOW() WHERE id = ?', [$pid]);
        $this->commit();
    }

    /* ---------- admin analytics ---------- */

    // how many customers are in each profile
    public function distribution(): array
    {
        return $this->fetchAll('SELECT profile_name, profile_key, COUNT(*) AS customers FROM pookies_taste_profiles GROUP BY profile_key, profile_name ORDER BY customers DESC');
    }

    public function preferenceCounts(string $key, string $source = 'explicit'): array
    {
        return $this->fetchAll('SELECT pref_value, COUNT(*) AS customers FROM pookies_taste_preferences WHERE pref_key = ? AND source = ? GROUP BY pref_value ORDER BY customers DESC', [$key, $source]);
    }
}
