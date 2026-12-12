<?php
// makes fake customers and orders so the dashboards have something to show
// all of it is marked as demo and purge() deletes it, stock isn't touched
class DemoDataClass extends db_class
{
    private const FIRST = ['Ama', 'Kofi', 'Akosua', 'Kwame', 'Efua', 'Yaw', 'Abena', 'Kojo', 'Adwoa', 'Nana', 'Esi', 'Kwesi', 'Maame', 'Fiifi', 'Serwaa', 'Selorm'];
    private const LAST = ['Mensah', 'Owusu', 'Boateng', 'Asare', 'Appiah', 'Addo', 'Quaye', 'Tetteh', 'Darko', 'Ofori', 'Amoah', 'Antwi'];

    public function counts(): array
    {
        return ['customers' => (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_users WHERE is_demo = 1'), 'orders' => (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_orders WHERE is_demo = 1')];
    }

    // deletes all the demo stuff
    public function purge(): array
    {
        $c = $this->counts();
        $this->begin();
        try {
            $ids = "SELECT id FROM pookies_orders WHERE is_demo = 1";
            $this->execute("DELETE FROM pookies_receipts WHERE order_id IN ($ids)");
            $this->execute("DELETE FROM pookies_payments WHERE order_id IN ($ids)");
            $this->execute('DELETE FROM pookies_orders WHERE is_demo = 1');
            $this->execute("DELETE FROM pookies_custom_box_events WHERE session_id LIKE 'demo-%'");
            $this->execute("DELETE FROM pookies_custom_boxes WHERE session_id LIKE 'demo-%'");
            $this->execute("DELETE FROM pookies_recommendation_sets WHERE session_id LIKE 'demo-%' OR user_id IN (SELECT id FROM pookies_users WHERE is_demo = 1)");
            $this->execute('DELETE FROM pookies_flavour_finder_attempts WHERE user_id IN (SELECT id FROM pookies_users WHERE is_demo = 1)');
            $this->execute('DELETE FROM pookies_users WHERE is_demo = 1');
            $this->commit();
        } catch (Throwable $e) { $this->rollback(); log_error('demo purge: ' . $e->getMessage()); throw $e; }
        return $c;
    }

    // makes the demo customers and orders
    public function generate(int $customers = 14, int $orders = 70): array
    {
        if ($this->counts()['customers'] > 0) { $this->purge(); }
        mt_srand(2026);
        $products = (new ProductClass())->search(['sort' => ''], 1, 200)['items'];
        $products = array_values(array_filter($products, fn($p) => $p['chocolate_level'] !== null));
        $sizes = (new CookieLabClass())->boxSizes(true);
        $zones = (new DeliveryClass())->zones(); $slots = (new DeliveryClass())->slots();
        if (!$products || !$sizes || !$zones || !$slots) { throw new RuntimeException('Import seed_data.sql first (products, box sizes, zones and slots are needed).'); }

        $fam = ['chocolate', 'fruity', 'nutty', 'classic'];
        $users = [];
        for ($i = 0; $i < $customers; $i++) {
            $first = self::FIRST[$i % count(self::FIRST)]; $last = self::LAST[mt_rand(0, count(self::LAST) - 1)];
            $email = strtolower($first . '.' . $last . $i) . '@pookies-demo.invalid';
            $uid = $this->insert("INSERT INTO pookies_users (first_name, last_name, email, phone, password_hash, role, status, is_demo, email_verified_at, terms_accepted_at) VALUES (?,?,?,?,?, 'customer','active',1,NOW(),NOW())",
                [$first, $last, $email, '+2332400000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);
            $users[] = ['id' => $uid, 'name' => "$first $last", 'email' => $email, 'phone' => '+2332400000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'bias' => $fam[$i % 4], 'weight' => $i < 4 ? 6 : 1];
        }
        $weightSum = array_sum(array_column($users, 'weight'));
        $pick = function () use ($users, $weightSum) { $r = mt_rand(1, $weightSum); foreach ($users as $u) { $r -= $u['weight']; if ($r <= 0) { return $u; } } return $users[0]; };
        $famOf = function (array $p): string { $l = ['chocolate' => $p['chocolate_level'], 'fruity' => $p['fruity_level'], 'nutty' => $p['nutty_level'], 'classic' => $p['classic_level']]; arsort($l); return array_key_first($l); };
        $weightProd = function (array $p, array $u, int $daysAgo) use ($famOf): float {
            $w = 1.0;
            if (stripos($p['name'], 'Chocolate Chip') !== false) { $w = 3.0; } elseif (stripos($p['name'], 'Double Chocolate') !== false || stripos($p['name'], 'Caramel') !== false) { $w = 2.0; }
            if (stripos($p['name'], 'Red Velvet') !== false) { $w = $daysAgo <= 14 ? 3.0 : 1.0; }          // rising
            if (stripos($p['name'], 'Lemon') !== false) { $w = $daysAgo <= 14 ? 0.3 : 2.0; }               // declining
            return $w * ($famOf($p) === $u['bias'] ? 3.0 : 1.0);
        };
        $choose = function (array $u, int $daysAgo) use ($products, $weightProd) {
            $ws = array_map(fn($p) => $weightProd($p, $u, $daysAgo), $products); $r = mt_rand() / mt_getrandmax() * array_sum($ws);
            foreach ($products as $i => $p) { $r -= $ws[$i]; if ($r <= 0) { return $p; } }
            return $products[0];
        };
        $dowWeight = [1 => 0.3, 2 => 0.5, 3 => 0.6, 4 => 0.6, 5 => 1.0, 6 => 1.0, 7 => 0.9]; // mon..sun, fri/sat are the busiest

        $created = 0; $now = now_accra();
        for ($n = 0; $n < $orders; $n++) {
            do { $daysAgo = mt_rand(0, 59); $d = $now->modify("-$daysAgo days"); } while (mt_rand() / mt_getrandmax() > $dowWeight[(int) $d->format('N')]);
            $u = $pick(); $placed = $d->setTime(mt_rand(9, 20), mt_rand(0, 59), mt_rand(0, 59));
            if ($placed > $now) { $placed = $now->modify('-1 hour'); }
            $zone = $zones[array_rand($zones)]; $slot = $slots[array_rand($slots)];
            $lines = []; $subtotal = 0.0;
            if (mt_rand(1, 100) <= 35) { // cookie lab box
                $szWeights = [4 => 2, 6 => 3, 9 => 5, 12 => 2]; $pool = [];
                foreach ($sizes as $s) { for ($k = 0; $k < ($szWeights[(int) $s['quantity']] ?? 1); $k++) { $pool[] = $s; } }
                $size = $pool[array_rand($pool)]; $slotsP = [];
                for ($k = 0; $k < (int) $size['quantity']; $k++) { $slotsP[] = $choose($u, $daysAgo); }
                $sur = array_sum(array_map(fn($p) => (float) $p['box_surcharge'], $slotsP)); $total = round((float) $size['price'] + $sur, 2);
                $sid = 'demo-' . bin2hex(random_bytes(6));
                $boxId = $this->insert("INSERT INTO pookies_custom_boxes (user_id, session_id, box_size_id, box_quantity, base_price, surcharge_total, total_price, status) VALUES (?,?,?,?,?,?,?, 'ordered')", [$u['id'], $sid, $size['id'], $size['quantity'], $size['price'], $sur, $total]);
                $snap = ['size' => (int) $size['quantity'], 'slots' => []];
                foreach ($slotsP as $i => $p) {
                    $this->execute('INSERT INTO pookies_custom_box_items (custom_box_id, slot_position, product_id, unit_surcharge) VALUES (?,?,?,?)', [$boxId, $i + 1, $p['id'], $p['box_surcharge']]);
                    $this->execute("INSERT INTO pookies_custom_box_events (custom_box_id, user_id, session_id, box_size_id, product_id, event_type, created_at) VALUES (?,?,?,?,?, 'flavour_added', ?)", [$boxId, $u['id'], $sid, $size['id'], $p['id'], $placed->modify('-10 minutes')->format('Y-m-d H:i:s')]);
                    $snap['slots'][] = ['position' => $i + 1, 'product_id' => (int) $p['id'], 'name' => $p['name'], 'surcharge' => (float) $p['box_surcharge']];
                }
                $this->execute("INSERT INTO pookies_custom_box_events (custom_box_id, user_id, session_id, box_size_id, event_type, created_at) VALUES (?,?,?,?, 'added_to_cart', ?)", [$boxId, $u['id'], $sid, $size['id'], $placed->modify('-5 minutes')->format('Y-m-d H:i:s')]);
                $lines[] = ['box', $boxId, 'Custom box - ' . $size['quantity'] . ' cookies', $total, 1, $total, json_encode($snap)]; $subtotal += $total;
            }
            if (!$lines || mt_rand(1, 100) <= 70) { // single cookies
                $used = [];
                for ($k = mt_rand(1, 3); $k > 0; $k--) {
                    $p = $choose($u, $daysAgo); if (isset($used[$p['id']])) { continue; } $used[$p['id']] = true; $q = mt_rand(1, 3);
                    $lines[] = ['product', $p['id'], $p['name'], (float) $p['price'], $q, round($p['price'] * $q, 2), null]; $subtotal += $p['price'] * $q;
                }
            }
            $fee = (float) $zone['fee']; $total = round($subtotal + $fee, 2);
            $roll = mt_rand(1, 100);
            $kind = $roll <= 4 ? 'failed' : ($roll <= 8 ? 'cancelled' : 'paid');
            $ageDays = $daysAgo;
            $status = $kind === 'failed' ? 'payment_failed' : ($kind === 'cancelled' ? 'cancelled' : ($ageDays >= 3 ? 'delivered' : ['confirmed', 'baking', 'quality_check', 'ready_for_delivery', 'out_for_delivery'][mt_rand(0, 4)]));
            $payStatus = $kind === 'failed' ? 'failed' : 'paid';
            $dDate = $placed->modify('+3 days')->format('Y-m-d');
            $oid = $this->insert("INSERT INTO pookies_orders (order_number, user_id, customer_name, customer_email, customer_phone, subtotal, discount_total, delivery_fee, total, currency, status, payment_status,
                    delivery_zone_id, delivery_slot_id, delivery_date, delivery_slot_label, delivery_start, delivery_recipient, delivery_phone, delivery_address, delivery_area, delivery_city, placed_at, paid_at, is_demo, stock_deducted)
                VALUES (?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,1)",
                ['DEMO-' . strtoupper(bin2hex(random_bytes(3))), $u['id'], $u['name'], $u['email'], $u['phone'], round($subtotal, 2), $fee, $total, APP_CURRENCY, $status, $payStatus,
                 $zone['id'], $slot['id'], $dDate, $slot['label'], $dDate . ' ' . $slot['start_time'], $u['name'], $u['phone'], '12 Demo Street', 'Demo Area', 'Accra',
                 $placed->format('Y-m-d H:i:s'), $payStatus === 'paid' ? $placed->format('Y-m-d H:i:s') : null]);
            // stock_deducted=1 on demo orders so they never touch the real stock
            foreach ($lines as $l) {
                if ($l[0] === 'box') { $this->execute("INSERT INTO pookies_order_items (order_id, item_type, custom_box_id, name_snapshot, unit_price, quantity, line_total, details_snapshot) VALUES (?, 'custom_box', ?, ?, ?, ?, ?, ?)", [$oid, $l[1], $l[2], $l[3], $l[4], $l[5], $l[6]]); }
                else { $this->execute("INSERT INTO pookies_order_items (order_id, item_type, product_id, name_snapshot, unit_price, quantity, line_total) VALUES (?, 'product', ?, ?, ?, ?, ?)", [$oid, $l[1], $l[2], $l[3], $l[4], $l[5]]); }
            }
            $ref = 'DEMO-PAY-' . strtoupper(bin2hex(random_bytes(4)));
            $pid = $this->insert('INSERT INTO pookies_payments (order_id, reference, provider, amount, currency, status, channel, gateway_response, verified_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$oid, $ref, 'simulation', $total, APP_CURRENCY, $payStatus === 'paid' ? 'success' : 'failed', 'simulation', 'DEMO DATA', $payStatus === 'paid' ? $placed->format('Y-m-d H:i:s') : null, $placed->format('Y-m-d H:i:s')]);
            $this->execute("INSERT INTO pookies_order_status_history (order_id, status, note, created_at) VALUES (?, 'pending_payment', 'Demo order placed', ?)", [$oid, $placed->format('Y-m-d H:i:s')]);
            if ($payStatus === 'paid') {
                $this->execute('INSERT INTO pookies_receipts (order_id, payment_id, receipt_number, issued_at) VALUES (?,?,?,?)', [$oid, $pid, 'DEMO-RCT-' . str_pad((string) $oid, 5, '0', STR_PAD_LEFT), $placed->format('Y-m-d H:i:s')]);
                $journey = ['confirmed', 'baking', 'quality_check', 'ready_for_delivery', 'out_for_delivery', 'delivered']; $t = $placed;
                foreach ($journey as $st) {
                    $this->execute('INSERT INTO pookies_order_status_history (order_id, status, note, created_at) VALUES (?,?,?,?)', [$oid, $st, $st === 'confirmed' ? 'Payment verified (demo)' : null, $t->format('Y-m-d H:i:s')]);
                    if ($st === $status || ($status === 'cancelled' && $st === 'confirmed')) { break; }
                    $t = $t->modify('+' . mt_rand(3, 20) . ' hours');
                }
                if ($status === 'cancelled') { $this->execute("INSERT INTO pookies_order_status_history (order_id, status, note, created_at) VALUES (?, 'cancelled', 'Cancelled at customer request (demo)', ?)", [$oid, $t->format('Y-m-d H:i:s')]); }
            }
            $created++;
        }
        // people who picked flavours in the lab but never added to cart
        for ($i = 0; $i < 12; $i++) {
            $sid = 'demo-' . bin2hex(random_bytes(6)); $size = $sizes[array_rand($sizes)]; $when = $now->modify('-' . mt_rand(0, 40) . ' days')->setTime(mt_rand(9, 21), 0)->format('Y-m-d H:i:s');
            for ($k = mt_rand(1, 3); $k > 0; $k--) { $p = $products[array_rand($products)]; $this->execute("INSERT INTO pookies_custom_box_events (session_id, box_size_id, product_id, event_type, created_at) VALUES (?,?,?, 'flavour_added', ?)", [$sid, $size['id'], $p['id'], $when]); }
        }
        // half the demo customers did the flavour finder, everyone gets guessed preferences
        $tp = new TasteProfileClass(); $ff = new FlavourFinderClass(); $rec = new RecommendationClass();
        foreach ($users as $i => $u) {
            if ($i % 2 === 0) {
                $ans = ['sweetness' => ['low', 'medium', 'high'][mt_rand(0, 2)], 'chocolate_pref' => $u['bias'] === 'chocolate' ? 'love' : 'little', 'chocolate_type' => ['milk', 'dark', 'white', 'any'][mt_rand(0, 3)],
                        'flavour' => $u['bias'], 'texture' => ['soft', 'chewy', 'crunchy', 'mix'][mt_rand(0, 3)], 'richness' => ['light', 'medium', 'rich'][mt_rand(0, 2)], 'dietary' => 'none', 'occasion' => 'treat'];
                $tp->saveFromAnswers($u['id'], $ans);
                $attempt = $ff->saveAttempt($u['id'], $ans, $tp->classify($ans));
                $res = $rec->recommend($ans, $u['id'], 4);
                $set = $rec->createSet('questionnaire', $u['id'], 'demo-' . bin2hex(random_bytes(4)), $attempt, $res);
                foreach ($res as $j => $r) {
                    if ($j < 3) { $rec->track($set, (int) $r['product']['id'], 'clicked', $u['id']); }
                    if ($j < 2) { $rec->track($set, (int) $r['product']['id'], 'added_to_cart', $u['id']); }
                    if ($j < 1 && mt_rand(0, 1)) { $this->execute("INSERT INTO pookies_recommendation_events (set_id, user_id, product_id, event_type) VALUES (?,?,?, 'purchased')", [$set, $u['id'], $r['product']['id']]); }
                }
            } else { $tp->inferFromPurchases($u['id']); }
        }
        $this->execute('UPDATE pookies_users u SET created_at = COALESCE((SELECT DATE_SUB(MIN(o.placed_at), INTERVAL 1 DAY) FROM pookies_orders o WHERE o.user_id = u.id), u.created_at) WHERE u.is_demo = 1');
        return ['customers' => $customers, 'orders' => $created];
    }
}
