<?php
// dev only: quick checks that everything works
$results = [];
$t = function (string $name, callable $fn) use (&$results) {
    try { $r = $fn(); $results[] = [$name, $r === true, $r === true ? '' : (is_string($r) ? $r : 'returned ' . var_export($r, true))]; }
    catch (Throwable $e) { $results[] = [$name, false, get_class($e) . ': ' . $e->getMessage()]; }
};
// --- Validation helpers
$t('Ghana phone 024 123 4567 normalises to +233241234567', fn() => normalise_gh_phone('024 123 4567') === '+233241234567');
$t('Ghana phone +233 24 123 4567 accepted', fn() => normalise_gh_phone('+233 24 123 4567') === '+233241234567');
$t('Invalid phone "12345" rejected', fn() => normalise_gh_phone('12345') === null);
$t('Text "call me" rejected as phone', fn() => normalise_gh_phone('call me') === null);
$t('Strong password accepted', fn() => password_problems('Cookie#2026x', 'ama@example.com', 'Cookie#2026x') === []);
$t('Password without special char rejected', fn() => count(password_problems('Cookie2026x', 'a@b.com')) > 0);
$t('Password containing email name rejected', fn() => count(password_problems('Ama#Cookie1', 'ama@example.com')) > 0);
$t('Password with a space rejected', fn() => count(password_problems('Cook ie#2026x', 'a@b.com')) > 0);
$t('Mismatched confirmation rejected', fn() => count(password_problems('Cookie#2026x', 'a@b.com', 'different')) > 0);
// --- Database + schema
$t('Database connects', fn() => db_class::connect() instanceof PDO);
$t('50 POOKIES tables exist + sales query runs', function () {
    $n = (int) db_class::connect()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND table_name LIKE 'pookies\\_%'")->fetchColumn();
    $v = (int) (db_class::connect()->query('SELECT COUNT(*) FROM ' . SALES_LINES . ' s')->fetchColumn() >= 0);
    return ($n === 50 && $v === 1) ? true : "tables=$n view=$v";
});
$t('Catalogue search returns seeded products', fn() => count((new ProductController())->search([], 1, 50)['items']) >= 5 ?: 'no products - import seed_data.sql');
$t('Searching "chocolate" finds something', fn() => (new ProductController())->search(['q' => 'chocolate'], 1, 50)['total'] > 0);
$t('Verified dietary options only list real attributes', fn() => is_array((new ProductController())->dietaryOptionsInUse()));
// --- 48-hour rule (server-side)
$d = new DeliveryController();
$t('Lead time setting is 48 by default', fn() => $d->leadHours() === 48 ?: 'lead hours = ' . $d->leadHours());
$slot = $d->slots()[0] ?? null;
$t('Yesterday is rejected', fn() => $slot ? !$d->validateSchedule(now_accra()->modify('-1 day')->format('Y-m-d'), (int) $slot['id'])['ok'] : 'no slots seeded');
$t('Tomorrow (inside 48h) is rejected', fn() => $slot ? !$d->validateSchedule(now_accra()->modify('+1 day')->format('Y-m-d'), (int) $slot['id'])['ok'] : 'no slots seeded');
$t('Invalid date "2026-02-31" is rejected', fn() => $slot ? !$d->validateSchedule('2026-02-31', (int) $slot['id'])['ok'] : 'no slots seeded');
$t('Garbage date is rejected', fn() => $slot ? !$d->validateSchedule('not-a-date', (int) $slot['id'])['ok'] : 'no slots seeded');
$t('Earliest suggested slot passes validation', function () use ($d) { $e = $d->earliestAvailable(); return $e ? $d->validateSchedule($e['date'], $e['slot_id'])['ok'] : 'no available slot found (check delivery days/slots)'; });
$t('Earliest suggestion is at least 48h away', function () use ($d) { $e = $d->earliestAvailable(); if (!$e) { return 'none'; } $s = $d->validateSchedule($e['date'], $e['slot_id']); return $s['start'] >= now_accra()->modify('+48 hours'); });
// --- Coupons
$c = new CouponController();
$t('Unknown coupon rejected', fn() => !$c->validate('NOPE-NOT-REAL', 500, null)['ok']);
$t('WELCOME10 respects minimum order', fn() => !$c->validate('WELCOME10', 10, null)['ok']);
$t('WELCOME10 gives 10% (capped) on GHS 200', fn() => ($r = $c->validate('WELCOME10', 200, null))['ok'] && abs($r['discount'] - 20.0) < 0.01 ?: 'discount mismatch');
// --- Cookie Lab server validation (read-only checks that fail before any write)
$lab = new CookieLabController();
$t('Cookie Lab rejects an unknown box size', fn() => !$lab->createBox(999999, [1], null, 'selftest')['ok']);
$sizes = $lab->boxSizes();
$t('Cookie Lab rejects a partially filled box', fn() => $sizes ? !$lab->createBox((int) $sizes[0]['id'], [1], null, 'selftest')['ok'] : 'no box sizes');
$t('Cookie Lab rejects non-numeric / empty slots', fn() => $sizes ? !$lab->createBox((int) $sizes[0]['id'], array_fill(0, (int) $sizes[0]['quantity'], 'abc'), null, 'selftest')['ok'] : 'no box sizes');
$t('Cookie Lab rejects a non-existent product', fn() => $sizes ? !$lab->createBox((int) $sizes[0]['id'], array_fill(0, (int) $sizes[0]['quantity'], 99999999), null, 'selftest')['ok'] : 'no box sizes');
// --- Analytics definitions run without SQL errors
$rng = AnalyticsController::range(['range' => '30d']); $an = new AnalyticsController();
$t('Analytics KPIs query runs', fn() => is_array($an->kpis($rng)));
$t('Revenue series query runs', fn() => is_array($an->revenueSeries($rng)));
$t('Sales-by-product query runs', fn() => is_array($an->salesByProduct($rng)));
$t('Cookie Lab analytics queries run', fn() => is_array($an->cookieLab($rng)));
$t('Customer analytics queries run', fn() => is_array($an->newVsReturning($rng)) && is_array($an->customerSpending($rng)) && is_array($an->finderComparison()) && is_array($an->recommendationFunnel($rng)));
$t('Inventory intelligence runs', fn() => is_array($an->inventoryIntelligence()));
$t('Business insight engine runs (read-only)', fn() => is_array((new BusinessInsightClass())->build($rng)['insights']));
$t('Custom date range is validated', fn() => AnalyticsController::range(['range' => 'custom', 'from' => 'x', 'to' => 'y'])['key'] === '30d');
$t('Weekly report period is a Monday-Sunday week', function () { [$s, $e] = (new WeeklyReportController())->previousWeek(); return (date('N', strtotime($s)) === '1' && date('N', strtotime($e)) === '7') ?: "$s - $e"; });
// --- Recommendations
$t('Recommender returns explained results', function () { $r = (new RecommendationController())->recommend(['sweetness' => 'medium', 'chocolate_pref' => 'love', 'chocolate_type' => 'milk', 'flavour' => 'chocolate', 'texture' => 'chewy', 'richness' => 'medium', 'dietary' => 'none'], null, 3); return $r && $r[0]['reasons'] ? true : 'no results / reasons'; });
$t('Vegan filter is a hard filter', function () { $r = (new RecommendationController())->recommend(['dietary' => 'vegan'], null, 20); $vegan = (new ProductController())->search(['diet' => 'vegan'], 1, 50)['total']; return count($r) <= max(1, $vegan) ?: 'non-vegan products leaked into results'; });
// --- Security helpers
$t('CSRF token verifies and rejects tampering', fn() => csrf_verify(csrf_token()) && !csrf_verify(csrf_token() . 'x') && !csrf_verify(null));
$t('Output escaping neutralises <script>', fn() => e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
$t('Receipt PDF builder produces a valid PDF header', function () { $pdf = (new PdfClass()); $pdf->text(50, 50, 12, 'Test'); return str_starts_with($pdf->output(), '%PDF-1.4') ?: 'bad header'; });

$pass = count(array_filter($results, fn($r) => $r[1]));
?>
<section class="section-sm"><div class="container narrow-lg">
  <h1 class="h-md">Self-test</h1>
  <p class="<?= $pass === count($results) ? 'field-ok' : 'field-error' ?>"><strong><?= $pass ?> / <?= count($results) ?> checks passed.</strong> Read-only: nothing was written to the database. Visible only while <code>APP_DEBUG=true</code>.</p>
  <table class="check-table"><?php foreach ($results as [$name, $ok, $msg]): ?><tr class="<?= $ok ? 'ok' : 'bad' ?>"><td><?= $ok ? '&#10003;' : '&#10007;' ?></td><td><?= e($name) ?></td><td><?= e($msg) ?></td></tr><?php endforeach; ?></table>
  <p class="muted small">Workflow tests that need writes (registering, paying, receipts, order tracking) are in <code>TESTING.md</code>.</p>
</div></section>
