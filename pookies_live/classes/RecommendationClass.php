<?php
// recommendations, rule based not machine learning
// score = how well it matches their answers + what they've bought before
// every bit that scores well adds a reason we can show them
class RecommendationClass extends db_class
{
    private const TEXTURE_FIT = [
        'soft'   => ['soft' => 15, 'gooey' => 12, 'chewy' => 8, 'crispy' => 2],
        'chewy'  => ['chewy' => 15, 'gooey' => 11, 'soft' => 9, 'crispy' => 3],
        'crunchy' => ['crispy' => 15, 'chewy' => 5, 'soft' => 2, 'gooey' => 1],
    ];
    private const TARGET = ['low' => 1.5, 'medium' => 3.0, 'high' => 4.5, 'light' => 1.5, 'rich' => 4.5];
    private const SWEET_WORD = ['low' => 'not-too-sweet', 'medium' => 'moderately sweet', 'high' => 'very sweet'];
    private const RICH_WORD = ['light' => 'a light bite', 'medium' => 'a moderately rich bite', 'rich' => 'a very rich bite'];
    private const FLAVOUR_WORD = ['chocolate' => 'chocolatey flavours', 'fruity' => 'fruity flavours', 'nutty' => 'nutty flavours', 'classic' => 'classic flavours'];
    private const TEXTURE_WORD = ['soft' => 'a soft texture', 'chewy' => 'a chewy texture', 'crunchy' => 'a crunchy texture'];

    // scores every cookie against their answers
    public function recommend(array $answers, ?int $userId, int $limit = 6): array
    {
        $prod = new ProductClass();
        $all = array_filter($prod->search(['sort' => ''], 1, 200)['items'], fn($p) => (int) $p['available_qty'] > 0 && $p['chocolate_level'] !== null);
        $diet = (string) ($answers['dietary'] ?? 'none');
        if ($diet !== '' && $diet !== 'none') {
            $okIds = array_map('intval', array_column($this->fetchAll("SELECT pd.product_id FROM pookies_product_dietary_attributes pd JOIN pookies_dietary_attributes d ON d.id = pd.attribute_id WHERE pd.is_verified = 1 AND d.slug = ?", [$diet]), 'product_id'));
            $all = array_filter($all, fn($p) => in_array((int) $p['id'], $okIds, true));
        }
        $aff = $userId ? (new TasteProfileClass())->purchaseAffinity($userId) : null;
        $hasPrefs = (bool) array_intersect_key($answers, array_flip(['sweetness', 'chocolate_pref', 'flavour', 'texture', 'richness']));
        $maxUnits = max(1, ...array_map(fn($p) => (int) $p['units_sold'], $all ?: [['units_sold' => 1]]));
        $out = [];
        foreach ($all as $p) {
            $pts = 0.0; $max = 0.0; $matches = []; $reasons = [];
            if ($hasPrefs) {
                if (isset(self::TARGET[$answers['sweetness'] ?? ''])) {
                    $max += 20; $pt = 20 * max(0, 1 - abs(self::TARGET[$answers['sweetness']] - (int) $p['sweetness_level']) / 3); $pts += $pt;
                    if ($pt >= 14) { $matches[] = self::SWEET_WORD[$answers['sweetness']] . ' cookies'; }
                }
                $cp = $answers['chocolate_pref'] ?? '';
                if (in_array($cp, ['love', 'little', 'none'], true)) {
                    $max += 25; $lvl = (int) $p['chocolate_level'];
                    $pt = $cp === 'love' ? 17 * $lvl / 5 : ($cp === 'little' ? 17 * max(0, 1 - abs($lvl - 2) / 3) : 17 * (1 - $lvl / 5));
                    $ct = (string) ($answers['chocolate_type'] ?? 'any');
                    if ($cp !== 'none' && $ct !== 'any' && $ct !== '' && in_array($ct, explode(',', (string) $p['chocolate_type']), true)) { $pt += 8; $matches[] = $ct . ' chocolate'; }
                    elseif ($cp !== 'none' && $ct === 'any') { $pt += 4; }
                    $pts += min(25, $pt);
                    if ($cp === 'love' && $lvl >= 4) { $matches[] = 'plenty of chocolate'; } elseif ($cp === 'none' && $lvl <= 1) { $matches[] = 'little to no chocolate'; }
                }
                $fl = $answers['flavour'] ?? '';
                $famLevel = ['chocolate' => (int) $p['chocolate_level'], 'fruity' => (int) $p['fruity_level'], 'nutty' => (int) $p['nutty_level'], 'classic' => (int) $p['classic_level']];
                if (isset($famLevel[$fl])) { $max += 25; $pt = 25 * $famLevel[$fl] / 5; $pts += $pt; if ($pt >= 15) { $matches[] = self::FLAVOUR_WORD[$fl]; } }
                elseif ($fl === 'mix') { $max += 25; $pts += 12 + 13 * max($famLevel) / 5; }
                $tx = $answers['texture'] ?? '';
                if (isset(self::TEXTURE_FIT[$tx])) { $max += 15; $pt = self::TEXTURE_FIT[$tx][$p['texture']] ?? 0; $pts += $pt; if ($pt >= 11) { $matches[] = self::TEXTURE_WORD[$tx]; } }
                elseif ($tx === 'mix') { $max += 15; $pts += 10; }
                if (isset(self::TARGET[$answers['richness'] ?? ''])) {
                    $max += 15; $pt = 15 * max(0, 1 - abs(self::TARGET[$answers['richness']] - (int) $p['richness_level']) / 3); $pts += $pt;
                    if ($pt >= 11) { $matches[] = self::RICH_WORD[$answers['richness']]; }
                }
            }
            $max += 10; $pop = 10 * ((int) $p['units_sold'] / $maxUnits); $pts += $pop;
            if ((int) $p['units_sold'] > 0 && $pop >= 7) { $reasons[] = 'It is one of our best sellers.'; }

            if ($aff) {
                $max += 60; $pid = (int) $p['id'];
                $n = (int) ($aff['orders_by_product'][$pid] ?? 0);
                if ($n > 0) { $pts += min(30, 6 * $n); $reasons[] = $n === 1 ? 'You have ordered this before.' : "You have ordered this in $n different orders."; }
                $sim = 0.0;
                foreach ($aff['family'] as $f => $share) { $sim += $share * ((int) $p[$f . '_level']) / 5; }
                $pts += 20 * $sim;
                arsort($aff['family']); $top = array_key_first($aff['family']);
                if ($sim >= 0.35 && (int) $p[$top . '_level'] >= 3) { $reasons[] = 'It is similar to the ' . $top . ' cookies you buy most.'; }
                $bu = (int) ($aff['box_units'][$pid] ?? 0);
                if ($bu > 0) { $pts += min(10, 2 * $bu); $reasons[] = 'You have included it in ' . ($bu === 1 ? 'a custom box' : 'your custom boxes') . '.'; }
            }
            $matchSentence = $matches ? 'You prefer ' . $this->joinList(array_values(array_unique($matches))) . '. We think our ' . $p['name'] . ' might be a great match.' : '';
            if (!$matchSentence && !$reasons) { $reasons[] = 'A popular pick from our range.'; }
            $out[] = ['product' => $p, 'score' => round($pts, 1), 'percent' => $max > 0 ? (int) round(min(100, $pts / $max * 100)) : 0,
                      'matches' => $matches, 'reasons' => array_values(array_filter(array_merge([$matchSentence], $reasons)))];
        }
        usort($out, fn($a, $b) => $b['score'] <=> $a['score'] ?: strcmp($a['product']['name'], $b['product']['name']));
        return array_slice($out, 0, $limit);
    }

    private function joinList(array $a): string
    {
        if (count($a) <= 1) { return $a[0] ?? ''; }
        $last = array_pop($a);
        return implode(', ', $a) . ' and ' . $last;
    }

    // recommendations from their saved profile and past orders
    public function forCustomer(int $userId, int $limit = 6): array
    {
        $tp = new TasteProfileClass();
        $answers = $tp->explicitAnswers($userId);
        $aff = $tp->purchaseAffinity($userId);
        $source = $aff ? 'purchase_history' : ($answers ? 'taste_profile' : 'popular');
        return [$this->recommend($answers, $userId, $limit), $source];
    }

    /* ---------- event tracking: shown -> clicked -> added_to_cart -> purchased ---------- */

    // saves what we showed them so we can track clicks / buys
    public function createSet(string $source, ?int $userId, string $visitor, ?int $attemptId, array $results): int
    {
        $setId = $this->insert('INSERT INTO pookies_recommendation_sets (user_id, session_id, source, attempt_id) VALUES (?,?,?,?)', [$userId, $visitor, $source, $attemptId]);
        foreach ($results as $r) {
            $this->execute("INSERT INTO pookies_recommendation_events (set_id, user_id, product_id, event_type, score, reason) VALUES (?,?,?, 'shown', ?, ?)",
                [$setId, $userId, $r['product']['id'], $r['score'], mb_substr(implode(' ', $r['reasons']), 0, 255)]);
        }
        return $setId;
    }

    // reuses a recent set instead of saving the same thing again
    public function cachedSet(string $source, ?int $userId, string $visitor, array $results, int $hours = 6): int
    {
        $c = $_SESSION['rec_sets'][$source] ?? null;
        if ($c && (time() - $c['t']) < $hours * 3600 && $this->getSet((int) $c['id'], $userId, $visitor)) { return (int) $c['id']; }
        $id = $this->createSet($source, $userId, $visitor, null, $results);
        $_SESSION['rec_sets'][$source] = ['id' => $id, 't' => time()];
        return $id;
    }

    public function getSet(int $setId, ?int $userId, string $visitor): ?array
    {
        return $this->fetchOne('SELECT * FROM pookies_recommendation_sets WHERE id = ? AND ((? IS NOT NULL AND user_id = ?) OR session_id = ?)', [$setId, $userId, $userId, $visitor]);
    }

    // logs a click / add / buy on a recommendation
    public function track(int $setId, int $productId, string $type, ?int $userId): void
    {
        if (!in_array($type, ['clicked', 'added_to_cart'], true)) { return; }
        if (!$this->fetchValue("SELECT id FROM pookies_recommendation_events WHERE set_id = ? AND product_id = ? AND event_type = 'shown'", [$setId, $productId])) { return; }
        if ($this->fetchValue('SELECT id FROM pookies_recommendation_events WHERE set_id = ? AND product_id = ? AND event_type = ?', [$setId, $productId, $type])) { return; }
        $this->execute('INSERT INTO pookies_recommendation_events (set_id, user_id, product_id, event_type) VALUES (?,?,?,?)', [$setId, $userId, $productId, $type]);
    }

    // guest recommendations move to their account when they log in
    public function claimVisitorSets(int $userId, string $visitor): void
    {
        $this->execute('UPDATE pookies_recommendation_sets SET user_id = ? WHERE session_id = ? AND user_id IS NULL', [$userId, $visitor]);
        $this->execute('UPDATE pookies_recommendation_events e JOIN pookies_recommendation_sets s ON s.id = e.set_id SET e.user_id = s.user_id WHERE s.user_id = ? AND e.user_id IS NULL', [$userId]);
    }

    // marks which recommended cookies actually got bought
    public function attributePurchases(int $orderId, int $userId): void
    {
        foreach (array_keys((new OrderClass())->unitsForOrder($orderId)) as $pid) {
            $ev = $this->fetchOne("SELECT e.set_id FROM pookies_recommendation_events e JOIN pookies_recommendation_sets s ON s.id = e.set_id
                WHERE e.event_type = 'added_to_cart' AND e.product_id = ? AND s.user_id = ? AND e.created_at > DATE_SUB(NOW(), INTERVAL 14 DAY)
                AND NOT EXISTS (SELECT 1 FROM pookies_recommendation_events x WHERE x.set_id = e.set_id AND x.product_id = e.product_id AND x.event_type = 'purchased')
                ORDER BY e.id DESC LIMIT 1", [$pid, $userId]);
            if ($ev) { $this->execute("INSERT INTO pookies_recommendation_events (set_id, user_id, product_id, event_type, order_id) VALUES (?,?,?, 'purchased', ?)", [$ev['set_id'], $userId, $pid, $orderId]); }
        }
    }
}
