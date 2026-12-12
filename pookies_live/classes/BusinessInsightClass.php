<?php
// turns the real numbers into short insights for the admin
// the sentences are templates filled with actual numbers, nothing is made up
// the ai summary is optional and gets thrown away if its numbers don't match ours
class BusinessInsightClass extends db_class
{
    // % change between two numbers (null if there's nothing to compare to)
    private function pct($cur, $prev): ?float { return $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null; }

    // works out all the insights for a date range
    public function build(array $r, bool $hideDemo = false): array
    {
        $a = new AnalyticsClass($hideDemo);
        $min = max(1, (int) setting('insight_min_orders', '10'));
        $k = $a->kpis($r); $cur = $k['cur']; $prev = $k['prev'];
        $paid = $a->totalPaidOrders($r['from'], $r['to']);
        $enough = $paid >= $min;
        $units = $a->salesByProduct($r, 50, 'units'); $rev = $a->salesByProduct($r, 50, 'revenue');
        $trends = $a->productTrends($r); $inv = $a->inventoryIntelligence(); $lab = $a->cookieLab($r);
        // short version for sentences, the page shows the exact dates once at the top
        $period = ['today' => 'today', '7d' => 'the last 7 days', '30d' => 'the last 30 days', 'this_month' => 'this month', 'prev_month' => 'last month'][$r['key']] ?? 'this period';
        $ins = [];
        // score = how much it matters (money at stake or customers waiting), the list is shown highest first
        $add = function (string $cat, string $sev, string $title, string $body, ?string $rec = null, ?int $pid = null, float $score = 0) use (&$ins, $r) {
            $ins[] = ['category' => $cat, 'severity' => $sev, 'title' => $title, 'body' => mb_substr($body, 0, 600), 'recommendation' => $rec !== null ? mb_substr($rec, 0, 400) : null,
                      'product_id' => $pid, 'period_start' => $r['from'], 'period_end' => $r['to'], 'score' => $score];
        };
        $money = fn($v) => format_money((float) $v);
        $price = []; foreach ($this->fetchAll('SELECT id, price FROM pookies_products') as $p) { $price[(int) $p['id']] = (float) $p['price']; }
        // what a cookie brings in per week at its recent pace (last 7 days, or the 28 before if this week was quiet)
        $weekly = fn(array $x) => round(max((float) $x['avg7'], (float) $x['avg28']) * 7 * ($price[(int) $x['id']] ?? 0), 2);
        $s = fn(int $n, string $one, string $many = '') => $n . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));

        /* ---- 1. customers waiting: orders that need to go out ---- */
        $today = now_accra()->format('Y-m-d'); $tomorrow = now_accra()->modify('+1 day')->format('Y-m-d');
        $open = "payment_status = 'paid' AND status IN ('confirmed','baking','quality_check','ready_for_delivery')" . ($hideDemo ? ' AND is_demo = 0' : '');
        $late = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders WHERE $open AND delivery_date < ?", [$today]);
        if ($late) {
            $add('operations', 'warning', $s($late, 'order is', 'orders are') . ' past the delivery date',
                'These were paid for but are still not out for delivery, so the customer is waiting.', 'Get ' . ($late === 1 ? 'it' : 'them') . ' out today and update the status so the customer is told.', null, 2000 + $late);
        }
        $due = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders WHERE $open AND delivery_date BETWEEN ? AND ?", [$today, $tomorrow]);
        if ($due) {
            $add('operations', 'warning', $s($due, 'order is', 'orders are') . ' due today or tomorrow',
                'Paid and waiting to be baked or sent out.', 'Check the bake list and move ' . ($due === 1 ? 'it' : 'them') . ' along so the customer gets the updates.', null, 1000 + $due);
        }
        $stuck = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders WHERE payment_status = 'paid' AND status = 'out_for_delivery' AND delivery_date < ?" . ($hideDemo ? ' AND is_demo = 0' : ''), [$today]);
        if ($stuck) {
            $add('operations', 'info', $s($stuck, 'order is', 'orders are') . ' still marked "out for delivery"',
                'The delivery date has passed, so ' . ($stuck === 1 ? 'it was' : 'they were') . ' probably delivered.', 'Mark ' . ($stuck === 1 ? 'it' : 'them') . ' as delivered so the order history and reports are right.', null, 400 + $stuck);
        }

        /* ---- 2. stock, ranked by the sales you'd lose ---- */
        $low = [];
        foreach ($inv as $x) {
            $w = $weekly($x); $sells = (float) $x['avg7'] > 0 || (float) $x['avg28'] > 0;
            if ((int) $x['stock_qty'] <= 0 && $sells) {
                $add('inventory', 'warning', $x['name'] . ' is sold out', 'It was selling about ' . round(max($x['avg7'], $x['avg28']) * 7) . ' a week, worth around ' . $money($w) . ' a week that you\'re missing.',
                    'Bake a fresh batch of ' . $x['name'] . ' and update its stock.', (int) $x['id'], 500 + $w);
                $low[] = $x;
            } elseif ($x['cover_days'] !== null && (float) $x['cover_days'] < 5 && $sells) {
                $add('inventory', 'warning', $x['name'] . ' will run out in about ' . max(1, (int) round($x['cover_days'])) . ' day' . (round($x['cover_days']) <= 1 ? '' : 's'),
                    (int) $x['stock_qty'] . ' left and selling about ' . round($x['avg7'], 1) . ' a day. That\'s roughly ' . $money($w) . ' of sales a week.',
                    'Bake more ' . $x['name'] . ' before the next delivery day.', (int) $x['id'], 300 + $w);
                $low[] = $x;
            } elseif (in_array('low_stock', $x['flags'], true)) {
                // low but barely selling: worth knowing, not worth rushing
                $add('inventory', 'info', $x['name'] . ' is at its low-stock level', (int) $x['stock_qty'] . ' left, but it\'s selling slowly' . ($x['cover_days'] !== null ? ' (enough for about ' . (int) round($x['cover_days']) . ' days)' : '') . ', so there\'s no rush.', null, (int) $x['id'], 5);
                $low[] = $x;
            }
        }

        if ($paid === 0) {
            $add('sales', 'info', 'No paid orders yet', "There are no paid orders in $period yet, so there are no sales to analyse.", null, null, 1);
        } else {
            $add('sales', 'info', 'Sales so far', $money($cur['revenue']) . ' from ' . $s($cur['orders'], 'paid order') . " in $period, averaging " . $money($cur['aov']) . ' per order.', null, null, 0);

            /* ---- 3. is the business going up or down ---- */
            $revChg = $this->pct($cur['revenue'], $prev['revenue']);
            if ($revChg !== null && $prev['orders'] >= 2 && $revChg <= -20) {
                // find what fell the most so the advice points somewhere
                $fell = array_values(array_filter($trends, fn($t) => $t['units_prev'] > $t['units_now'])); usort($fell, fn($a, $b) => ($b['units_prev'] - $b['units_now']) <=> ($a['units_prev'] - $a['units_now']));
                $why = $fell ? ' The biggest drop is ' . $fell[0]['name'] . ' (' . $fell[0]['units_now'] . ' sold vs ' . $fell[0]['units_prev'] . ').' : '';
                // a fact: the sold out and selling less suggestions say what to actually do about it
                $add('sales', 'warning', 'Sales are down ' . abs($revChg) . '%', $money($cur['revenue']) . ' vs ' . $money($prev['revenue']) . ' in the period before.' . $why, null, null, 150 + ($prev['revenue'] - $cur['revenue']));
            } elseif ($revChg !== null && $prev['orders'] >= 1) {
                $add('sales', $revChg >= 0 ? 'positive' : 'info', 'Sales are ' . ($revChg >= 0 ? 'up ' : 'down ') . abs($revChg) . '%', $money($cur['revenue']) . ' vs ' . $money($prev['revenue']) . ' in the period before (' . $r['prev_label'] . ').', null, null, 3);
            }

            /* ---- 4. cookies: rising, falling, not moving ---- */
            $lowIds = array_map(fn($x) => (int) $x['id'], $low);
            $fc = new FeaturedCookieClass(); $cotw = $fc->current();
            $cotwId = $cotw ? (int) $cotw['product_id'] : 0;
            // cookies that are cookie of the week now, or booked for later (the auto pick doesn't count as booked)
            $planned = array_map('intval', array_column($this->fetchAll('SELECT product_id FROM pookies_featured_products WHERE is_active = 1 AND ends_at >= NOW()'), 'product_id'));
            $spotlit = fn(int $id) => in_array($id, $planned, true);
            $up = array_values(array_filter($trends, fn($t) => $t['trend'] === 'up' && $t['units_now'] >= 3 && !in_array((int) $t['id'], $lowIds, true))); usort($up, fn($a, $b) => $b['units_now'] - $b['units_prev'] <=> $a['units_now'] - $a['units_prev']);
            if ($up) { $t = $up[0]; $add('product', 'positive', $t['name'] . ' is picking up', "{$t['units_now']} sold vs {$t['units_prev']} in the period before" . ($t['change_pct'] !== null ? " (+{$t['change_pct']}%)." : '.') . ' Stock is fine for now.', null, (int) $t['id'], 4); }

            $down = array_values(array_filter($trends, fn($t) => $t['trend'] === 'down' && $t['units_prev'] >= 3)); usort($down, fn($a, $b) => ($b['units_prev'] - $b['units_now']) * ($price[(int) $b['id']] ?? 0) <=> ($a['units_prev'] - $a['units_now']) * ($price[(int) $a['id']] ?? 0));
            if ($down) {
                $t = $down[0]; $lost = ($t['units_prev'] - $t['units_now']) * ($price[(int) $t['id']] ?? 0);
                $add('product', 'warning', $t['name'] . ' is selling less', "{$t['units_now']} sold vs {$t['units_prev']} in the period before, about " . $money($lost) . ' less.',
                    $spotlit((int) $t['id']) ? null : 'Make ' . $t['name'] . ' the Cookie of the Week to give it a push.', (int) $t['id'], 100 + $lost);   // clears once it's booked or sales pick up
            }

            /* ---- 5. cookie of the week: is the right cookie in the spotlight ---- */
            $cotwSold = 0; foreach ($units as $u) { if ((int) $u['id'] === $cotwId) { $cotwSold = (int) $u['units']; } }
            // best candidate: a good seller that isn't running low (no point spotlighting something you can't sell)
            $pick = null; foreach ($rev as $x) { if (!in_array((int) $x['id'], $lowIds, true)) { $pick = $x; break; } }
            if ($pick && (int) $pick['id'] !== $cotwId && !in_array((int) $pick['id'], $planned, true)) {
                $now = $cotw ? ($cotw['product']['name'] ?? 'another cookie') . ($cotwSold ? " (sold $cotwSold)" : ' (no sales yet)') : 'nothing';
                $add('operations', 'info', 'Put ' . $pick['name'] . ' in the spotlight', $pick['name'] . ' brought in ' . $money($pick['revenue']) . " in $period and has stock to sell. Cookie of the Week is currently $now" . (!empty($cotw['is_auto']) ? ', picked automatically.' : '.'),
                    'Make ' . $pick['name'] . ' the Cookie of the Week.', (int) $pick['id'], 80 + min(60, (float) $pick['revenue'] / 10));
            }
            if ($rev) { $t = $rev[0]; $add('product', 'positive', $t['name'] . ' is your top earner', $money($t['revenue']) . " ({$t['revenue_share']}% of cookie sales) from {$t['units']} sold in $period.", null, (int) $t['id'], 2); }

            /* ---- 6. customers ---- */
            if ($cur['returning_pct'] !== null && $cur['buyers'] >= 4 && $cur['returning_pct'] < 25) {
                $activeCodes = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_coupons WHERE is_active = 1 AND deleted_at IS NULL AND (expires_at IS NULL OR expires_at > NOW())');
                // only a to do when there's no code at all, it clears once she makes one
                $add('customer', $activeCodes ? 'info' : 'warning', 'Few customers come back', "Only {$cur['returning_pct']}% of this period's buyers had ordered before." . ($activeCodes ? ' You have ' . $activeCodes . ' active discount code' . ($activeCodes === 1 ? '' : 's') . ' to share with them.' : ''),
                    $activeCodes ? null : 'Create a "come back" discount code in Promotions to win second orders.', null, 60);
            } elseif ($cur['returning_pct'] !== null && $cur['buyers'] >= 2) {
                $add('customer', ($prev['returning_pct'] !== null && $cur['returning_pct'] >= $prev['returning_pct']) ? 'positive' : 'info', 'Returning customers', "{$cur['returning_pct']}% of buyers in $period had ordered before.", null, null, 1);
            }
            if ($lab['combos'] && (int) $lab['combos'][0]['boxes'] >= 2) {
                $c = $lab['combos'][0]; $add('product', 'info', 'People keep pairing ' . $c['a'] . ' and ' . $c['b'], "They were put in the same Cookie Lab box {$c['boxes']} times, a good pair to feature together.", null, null, 30 + (int) $c['boxes']);
            }
            $ab = $lab['abandoned'];
            if ($ab['sessions'] >= 3 && $ab['rate'] !== null && $ab['rate'] >= 50) {
                $add('customer', 'info', 'Half-built boxes', $ab['sessions'] . ' people started a Cookie Lab box but never added it to the cart (' . $ab['rate'] . '% of those who started). Worth checking the box prices feel right.', null, null, 25);
            }
            if ($lab['sizes'] && (int) $lab['sizes'][0]['boxes'] >= 1) { $b = $lab['sizes'][0]; $add('product', 'info', 'The ' . $b['size'] . '-cookie box is the favourite', "{$b['boxes']} sold in $period, " . $money($b['revenue']) . '.', null, null, 1); }

            /* ---- 7. slow cookies taking up shelf space ---- */
            $slow = array_values(array_filter($inv, fn($x) => in_array('slow', $x['flags'], true) && (int) $x['id'] !== $cotwId && !$spotlit((int) $x['id'])));
            usort($slow, fn($a, $b) => $b['stock_qty'] * ($price[(int) $b['id']] ?? 0) <=> $a['stock_qty'] * ($price[(int) $a['id']] ?? 0));
            if ($slow) {
                $x = $slow[0]; $val = $x['stock_qty'] * ($price[(int) $x['id']] ?? 0);
                $add('inventory', 'info', $x['name'] . ' hasn\'t sold in 30 days', (int) $x['stock_qty'] . ' in stock, about ' . $money($val) . ' sitting on the shelf.' . (count($slow) > 1 ? ' ' . $s(count($slow) - 1, 'other cookie is', 'other cookies are') . ' in the same spot.' : ''),
                    'Make ' . $x['name'] . ' the Cookie of the Week to get it moving.', (int) $x['id'], 40 + min(40, $val / 20));
            }
        }

        /* ---- 8. reviews and discount codes need looking after too ---- */
        $sad = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_reviews WHERE status = 'approved' AND rating <= 2 AND (admin_reply IS NULL OR admin_reply = '') AND created_at > DATE_SUB(NOW(), INTERVAL 60 DAY)");
        if ($sad) {
            $add('customer', 'warning', $s($sad, 'unhappy review has', 'unhappy reviews have') . ' no reply', 'Reviews of 1 or 2 stars that everyone can see on the shop.', 'Reply to ' . ($sad === 1 ? 'it' : 'them') . '. A kind answer under a bad review reassures other shoppers.', null, 250 + 20 * $sad);
        }
        foreach ($this->fetchAll("SELECT code, expires_at, used_count FROM pookies_coupons WHERE is_active = 1 AND deleted_at IS NULL AND expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY) AND used_count > 0") as $c) {
            $add('operations', 'info', $c['code'] . ' ends ' . date('D j M', strtotime($c['expires_at'])), 'It\'s been used ' . $s((int) $c['used_count'], 'time') . ', so people like it.', 'Extend ' . $c['code'] . ' if you want to keep it going.', null, 200);
        }
        foreach ($this->fetchAll("SELECT code, usage_limit, used_count FROM pookies_coupons WHERE is_active = 1 AND deleted_at IS NULL AND usage_limit IS NOT NULL AND used_count >= usage_limit") as $c) {
            $add('operations', 'info', $c['code'] . ' is used up', 'It reached its limit of ' . (int) $c['usage_limit'] . ' uses, so it no longer works at checkout.', 'Raise the limit or switch it off so customers don\'t try it.', null, 70);
        }

        // most important first, and never more than 12
        usort($ins, fn($a, $b) => $b['score'] <=> $a['score']);
        $ins = array_slice($ins, 0, 12);
        $metrics = ['period' => ['from' => $r['from'], 'to' => $r['to'], 'previous_from' => $r['prev_from'], 'previous_to' => $r['prev_to'], 'days' => $r['days']],
            'paid_orders' => $paid, 'min_orders' => $min, 'early' => $paid > 0 && !$enough, 'revenue_ghs' => $cur['revenue'], 'previous_revenue_ghs' => $prev['revenue'], 'revenue_change_pct' => $this->pct($cur['revenue'], $prev['revenue']),
            'orders' => $cur['orders'], 'previous_orders' => $prev['orders'], 'aov_ghs' => $cur['aov'], 'previous_aov_ghs' => $prev['aov'], 'returning_customer_pct' => $cur['returning_pct'],
            'top_products' => array_map(fn($x) => ['name' => $x['name'], 'units' => (int) $x['units'], 'revenue_ghs' => (float) $x['revenue'], 'unit_share_pct' => (float) $x['unit_share']], array_slice($units, 0, 5)),
            'low_stock' => array_map(fn($x) => ['name' => $x['name'], 'stock' => (int) $x['stock_qty']], array_slice($low, 0, 6)),
            'box_sizes' => array_map(fn($x) => ['size' => (int) $x['size'], 'boxes' => (int) $x['boxes']], array_slice($lab['sizes'], 0, 4))];
        return ['enough' => $enough, 'paid_orders' => $paid, 'insights' => $ins, 'metrics' => $metrics, 'min_orders' => $min];
    }

    // makes and saves today's brief for the last 7 days
    public function generateBrief(bool $hideDemo = false, bool $tryAi = true): int
    {
        $r = AnalyticsClass::range(['range' => '7d']);
        if ((new AnalyticsClass($hideDemo))->totalPaidOrders($r['from'], $r['to']) === 0) { $r = AnalyticsClass::range(['range' => '30d']); }
        $b = $this->build($r, $hideDemo);
        $lines = [];
        foreach ($b['insights'] as $i) { $lines[] = $i['body'] . ($i['recommendation'] ? ' ' . $i['recommendation'] : ''); }
        $summary = $lines ? implode("\n\n", array_slice($lines, 0, 5)) : 'Not enough sales data to generate a reliable trend yet.';
        $today = now_accra()->format('Y-m-d');
        $this->begin();
        $this->execute("DELETE FROM pookies_business_briefs WHERE brief_date = ? AND source = 'rule_based'", [$today]);
        $id = $this->insert("INSERT INTO pookies_business_briefs (brief_date, period_start, period_end, summary, source, metrics_json) VALUES (?,?,?,?,'rule_based',?)",
            [$today, $r['from'], $r['to'], $summary, json_encode($b['metrics'])]);
        foreach (array_slice($b['insights'], 0, 12) as $i) {
            $this->execute('INSERT INTO pookies_business_insights (brief_id, category, severity, title, body, recommendation, product_id, period_start, period_end) VALUES (?,?,?,?,?,?,?,?,?)',
                [$id, $i['category'], $i['severity'], mb_substr($i['title'], 0, 160), $i['body'], $i['recommendation'], $i['product_id'], $i['period_start'], $i['period_end']]);
        }
        $this->commit();
        if ($tryAi && $b['enough']) { $this->tryAiSummary($today, $r, $b['metrics']); }
        return $id;
    }

    // rebuilds the brief by itself if a new order came in, it's from yesterday, or it's older than 15 mins
    public function refreshIfStale(): bool
    {
        $last = $this->fetchOne("SELECT generated_at, brief_date FROM pookies_business_briefs WHERE source = 'rule_based' ORDER BY id DESC LIMIT 1");
        $stale = !$last || $last['brief_date'] !== now_accra()->format('Y-m-d')
            || strtotime($last['generated_at']) < time() - 900
            || (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders WHERE payment_status = 'paid' AND COALESCE(paid_at, placed_at) > ?", [$last['generated_at']]) > 0;
        if ($stale) { $this->generateBrief(false, false); }
        return $stale;
    }

    public static function aiEnabled(): bool
    {
        return filter_var(env('AI_INSIGHTS_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN) && env('AI_API_KEY') && env('AI_MODEL');
    }

    // optional ai written summary, only kept if it passes the number check below
    private function tryAiSummary(string $today, array $r, array $metrics): void
    {
        if (!self::aiEnabled()) { return; }
        $json = json_encode($metrics);
        $payload = ['model' => (string) env('AI_MODEL'), 'max_tokens' => 500,
            'system' => 'You write a short business brief (4-6 sentences) for a cookie shop owner. Use ONLY the numbers in the JSON provided. Never invent revenue, sales, stock or customer facts. Mention the period. End with one practical suggestion. No markdown.',
            'messages' => [['role' => 'user', 'content' => "Aggregated metrics (GHS):\n" . $json]]];
        try {
            $ch = curl_init('https://api.anthropic.com/v1/messages');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => ['x-api-key: ' . env('AI_API_KEY'), 'anthropic-version: 2023-06-01', 'content-type: application/json']]);
            $raw = curl_exec($ch); $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            $text = trim((string) (json_decode((string) $raw, true)['content'][0]['text'] ?? ''));
            if ($http !== 200 || $text === '' || !$this->numbersValid($text, $json)) { log_error('AI insight rejected (http ' . $http . ')'); return; }
            $this->execute("DELETE FROM pookies_business_briefs WHERE brief_date = ? AND source = 'ai'", [$today]);
            $this->execute("INSERT INTO pookies_business_briefs (brief_date, period_start, period_end, summary, source, ai_model, metrics_json) VALUES (?,?,?,?,'ai',?,?)",
                [$today, $r['from'], $r['to'], mb_substr($text, 0, 3000), mb_substr((string) env('AI_MODEL'), 0, 60), $json]);
        } catch (Throwable $e) { log_error('AI insight failed: ' . $e->getMessage()); }
    }

    // every number the ai writes has to actually be in our metrics, otherwise we bin it
    private function numbersValid(string $text, string $metricsJson): bool
    {
        preg_match_all('/\d+(?:[.,]\d+)?/', $metricsJson, $m);
        $allowed = array_map(fn($n) => round((float) $n, 1), $m[0]);
        $allowed = array_merge($allowed, [7.0, 14.0, 28.0, 30.0, 1.0, 2.0, 3.0]);
        preg_match_all('/\d+(?:\.\d+)?/', str_replace(',', '', $text), $t);
        foreach ($t[0] as $n) {
            $v = round((float) $n, 1); $ok = false;
            foreach ($allowed as $a) { if (abs($a - $v) < 0.11) { $ok = true; break; } }
            if (!$ok && $v >= 2000 && $v <= 2100) { $ok = true; } // years
            if (!$ok) { return false; }
        }
        return true;
    }

    // the newest brief (uses the ai one if there's a good one from today)
    public function latest(): ?array
    {
        $rule = $this->fetchOne("SELECT * FROM pookies_business_briefs WHERE source = 'rule_based' ORDER BY id DESC LIMIT 1");
        if (!$rule) { return null; }
        $ai = $this->fetchOne("SELECT * FROM pookies_business_briefs WHERE source = 'ai' AND brief_date = ? ORDER BY id DESC LIMIT 1", [$rule['brief_date']]);
        $rule['insights'] = $this->fetchAll("SELECT * FROM pookies_business_insights WHERE brief_id = ? ORDER BY id", [$rule['id']]);   // saved most important first
        $rule['ai'] = $ai;
        return $rule;
    }

    /* ---------- planning: what to bake, what's booked, what's working ---------- */

    // how many of each cookie to bake for the next 7 days
    // stock already has paid orders taken off, so this is for new orders: expected sales + the warning level as a buffer - what's on the shelf
    public function bakePlan(bool $hideDemo = false): array
    {
        $rows = []; $selling = 0;
        foreach ((new AnalyticsClass($hideDemo))->inventoryIntelligence() as $x) {
            // a normal week: last week's sales, or the average week of the 4 before if last week was quiet
            $expect = max((int) $x['u7'], (int) ceil((int) $x['u28'] / 4));
            if ($expect <= 0) { continue; }
            $selling++;
            $bake = max(0, $expect + (int) $x['low_stock_threshold'] - (int) $x['stock_qty']);
            if ($bake > 0) { $rows[] = ['id' => (int) $x['id'], 'name' => $x['name'], 'stock' => (int) $x['stock_qty'], 'expect' => $expect, 'buffer' => (int) $x['low_stock_threshold'], 'bake' => $bake]; }
        }
        usort($rows, fn($a, $b) => $b['bake'] <=> $a['bake']);
        return ['rows' => $rows, 'selling' => $selling, 'total' => array_sum(array_column($rows, 'bake'))];
    }

    // paid orders still to be delivered over the next 7 days, day by day, with the cookies in them
    public function upcoming(bool $hideDemo = false): array
    {
        $today = now_accra(); $to = $today->modify('+6 days')->format('Y-m-d'); $from = $today->format('Y-m-d');
        $where = "o.payment_status = 'paid' AND o.status IN ('confirmed','baking','quality_check','ready_for_delivery') AND o.delivery_date BETWEEN ? AND ?" . ($hideDemo ? ' AND o.is_demo = 0' : '');
        $lines = $this->fetchAll("SELECT o.delivery_date AS d, p.name, SUM(v.units) AS units FROM pookies_orders o JOIN " . SALES_LINES . " v ON v.order_id = o.id JOIN pookies_products p ON p.id = v.product_id
            WHERE $where GROUP BY o.delivery_date, p.id, p.name ORDER BY o.delivery_date, units DESC", [$from, $to]);
        $orders = []; foreach ($this->fetchAll("SELECT o.delivery_date AS d, COUNT(*) AS n FROM pookies_orders o WHERE $where GROUP BY o.delivery_date", [$from, $to]) as $r) { $orders[$r['d']] = (int) $r['n']; }
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $today->modify("+$i days")->format('Y-m-d');
            $days[$d] = ['date' => $d, 'orders' => $orders[$d] ?? 0, 'cookies' => 0, 'items' => []];
        }
        foreach ($lines as $l) { $days[$l['d']]['cookies'] += (int) $l['units']; $days[$l['d']]['items'][] = ['name' => $l['name'], 'units' => (int) $l['units']]; }
        return array_values($days);
    }

    // which discount codes earned their keep, how much comes from cookie lab boxes, and regulars who've gone quiet
    public function working(bool $hideDemo = false): array
    {
        $from = now_accra()->modify('-29 days')->format('Y-m-d');
        $paid = "o.payment_status = 'paid' AND o.status <> 'cancelled' AND DATE(COALESCE(o.paid_at, o.placed_at)) >= ?" . ($hideDemo ? ' AND o.is_demo = 0' : '');
        $codes = $this->fetchAll("SELECT o.coupon_code AS code, COUNT(*) AS orders, SUM(o.total) AS revenue, SUM(o.discount_total) AS given FROM pookies_orders o
            WHERE $paid AND o.coupon_code IS NOT NULL AND o.coupon_code <> '' GROUP BY o.coupon_code ORDER BY revenue DESC", [$from]);
        $allOrders = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders o WHERE $paid", [$from]);
        $mix = ['standalone' => 0.0, 'custom_box' => 0.0];
        foreach ($this->fetchAll('SELECT v.source, SUM(v.revenue) AS rev FROM ' . SALES_LINES . ' v WHERE v.sold_date >= ?' . ($hideDemo ? ' AND v.is_demo = 0' : '') . ' GROUP BY v.source', [$from]) as $r) { $mix[$r['source']] = (float) $r['rev']; }
        // a regular = 2+ paid orders. quiet = it's been more than twice their usual gap (and at least 3 weeks) since the last one
        $quiet = $this->fetchAll("SELECT u.id, u.first_name, COUNT(*) AS orders, MAX(DATE(COALESCE(o.paid_at, o.placed_at))) AS last_order,
                DATEDIFF(MAX(COALESCE(o.paid_at, o.placed_at)), MIN(COALESCE(o.paid_at, o.placed_at))) / (COUNT(*) - 1) AS gap
            FROM pookies_orders o JOIN pookies_users u ON u.id = o.user_id WHERE o.payment_status = 'paid' AND o.status <> 'cancelled' AND u.role = 'customer' AND u.status = 'active'" . ($hideDemo ? ' AND o.is_demo = 0' : '') . "
            GROUP BY u.id, u.first_name HAVING COUNT(*) >= 2 AND DATEDIFF(CURDATE(), MAX(DATE(COALESCE(o.paid_at, o.placed_at)))) > GREATEST(21, 2 * COALESCE(gap, 0))
            ORDER BY last_order DESC LIMIT 6");
        return ['codes' => $codes, 'code_orders' => array_sum(array_column($codes, 'orders')), 'all_orders' => $allOrders, 'mix' => $mix, 'quiet' => $quiet];
    }

    // a short fingerprint of everything the insights page reads: an order paid or moved, stock changed, a review replied to,
    // a code or cookie of the week changed. if it's different from when the page loaded, the page has something new to show
    public function changeStamp(): string
    {
        $r = $this->fetchOne("SELECT (SELECT CONCAT(COUNT(*), '|', COALESCE(MAX(updated_at), '')) FROM pookies_orders) AS o,
                (SELECT CONCAT(COALESCE(MAX(updated_at), ''), '|', COALESCE(SUM(stock_qty), 0)) FROM pookies_products) AS p,
                (SELECT CONCAT(COUNT(*), '|', COALESCE(MAX(updated_at), '')) FROM pookies_reviews) AS r,
                (SELECT CONCAT(COUNT(*), '|', COALESCE(MAX(id), 0), '|', COALESCE(SUM(used_count), 0), '|', COALESCE(SUM(is_active), 0), '|', COALESCE(MAX(expires_at), ''), '|', COUNT(deleted_at)) FROM pookies_coupons) AS c,
                (SELECT CONCAT(COUNT(*), '|', COALESCE(MAX(id), 0), '|', COALESCE(SUM(is_active), 0), '|', COALESCE(MAX(ends_at), '')) FROM pookies_featured_products) AS f");
        return substr(md5(implode('#', $r) . '#' . now_accra()->format('Y-m-d')), 0, 16);   // a new day changes "today" / "tomorrow" too
    }

    public function history(int $limit = 14): array
    {
        return $this->fetchAll('SELECT id, brief_date, period_start, period_end, source, generated_at FROM pookies_business_briefs ORDER BY id DESC LIMIT ' . (int) $limit);
    }
}
