<?php
// admin: business insights. not the sales numbers again (the dashboard has those), but what to do, what to bake, what's booked and what's working
require __DIR__ . '/_helpers.php';
$ins = new BusinessInsightController();
// rebuilt on every visit (just a few queries) so anything you've already sorted out is gone when you come back
try { $ins->generateBrief(!empty($_SESSION['bi_hide_demo']), false); } catch (Throwable $e) { log_error('insights: ' . $e->getMessage()); }
$latest = $ins->latest();
$m = $latest ? (json_decode((string) $latest['metrics_json'], true) ?: []) : [];
$paidN = (int) ($m['paid_orders'] ?? 0); $minN = (int) ($m['min_orders'] ?? setting('insight_min_orders', '10')); $early = $paidN > 0 && $paidN < $minN; $hist = $ins->history(10);

// "sales so far" is the same as the number tiles, so it's left out of the lists
// every suggestion is checked against the real data on each visit, so once it's done it's just not there any more
$all = array_values(array_filter($latest['insights'] ?? [], fn($i) => $i['title'] !== 'Sales so far'));
$todo = array_values(array_filter($all, fn($i) => (string) $i['recommendation'] !== ''));   // already saved most important first
$facts = array_values(array_filter($all, fn($i) => (string) $i['recommendation'] === ''));

// where each suggestion can actually be done
$go = function (array $i): array {
    $t = strtolower($i['title'] . ' ' . $i['recommendation']);
    if (str_contains($t, 'order')) { return [route('admin_orders'), 'Open orders']; }
    if (str_contains($t, 'review')) { return [route('admin_reviews'), 'Open reviews']; }
    if ($i['category'] === 'inventory' && !str_contains($t, 'cookie of the week')) { return [route('admin_inventory'), 'Open inventory']; }
    if (str_contains($t, 'cookie of the week') || str_contains($t, 'spotlight')) { return [route('admin_featured'), 'Cookie of the Week']; }
    if (preg_match('/discount|promotion|code|extend|used up|limit|ends /', $t)) { return [route('admin_promotions'), 'Promotions']; }
    if (str_contains($t, 'cookie lab') || str_contains($t, 'box')) { return [route('admin_cookie_lab_insights'), 'Cookie Lab insights']; }
    if ($i['product_id']) { return [route('admin_products', ['edit' => (int) $i['product_id']]), 'View cookie']; }
    return [route('admin_sales'), 'Sales analytics'];
};
$catIcon = ['sales' => '<path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 5-7"/>', 'product' => '<circle cx="12" cy="12" r="9"/><circle cx="9" cy="9" r="1"/><circle cx="15" cy="10" r="1"/><circle cx="10" cy="15" r="1"/>',
            'inventory' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>', 'customer' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21a7 7 0 0 1 14 0"/>',
            'operations' => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>'];
$icon = fn(string $c) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($catIcon[$c] ?? $catIcon['sales']) . '</svg>';
$range = $latest ? date('j M', strtotime($latest['period_start'])) . ' - ' . date('j M Y', strtotime($latest['period_end'])) : '';
$days = (int) ($m['period']['days'] ?? 30);   // 7 days normally, 30 when the last week was quiet
$hide = !empty($_SESSION['bi_hide_demo']);
$plan = $ins->bakePlan($hide); $soon = $ins->upcoming($hide); $work = $ins->working($hide);
$booked = array_sum(array_column($soon, 'orders'));
// returning customers lives on the dashboard already
$facts = array_values(array_filter($facts, fn($i) => $i['title'] !== 'Returning customers'));
?>
<div class="admin-head" data-insights-live="<?= e(action_url('admin_insights_pulse')) ?>" data-stamp="<?= e($ins->changeStamp()) ?>"><div><h1>Business Insights</h1>
    <p><?= $latest ? 'Last ' . $days . ' days (' . e($range) . ') &middot; updates by itself when something happens &middot; <span data-live-note>as of ' . e(now_accra()->format('g:i A')) . '</span>' : 'What your numbers are saying, and what to do about it' ?></p></div>
  <form action="<?= e(action_url('admin_insights_action')) ?>" method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="op" value="generate"><input type="hidden" name="return_to" value="<?= e(route('admin_business_insights')) ?>">
    <label class="check inline" style="white-space:nowrap"><input type="checkbox" name="hide_demo" value="1"<?= !empty($_SESSION['bi_hide_demo']) ? ' checked' : '' ?>> Exclude demo data</label><button class="btn btn-outline btn-small">Refresh now</button></form></div>

<?php if (!$latest): ?><div class="empty-state"><p>No insights yet. They appear here by themselves after the first paid order.</p></div><?php else: ?>

<?php if ($paidN < $minN): ?>
  <p class="bi-pill<?= $paidN === 0 ? '' : ' is-early' ?>"><?= $paidN === 0 ? 'Waiting for the first paid order' : 'Early signals: based on ' . $paidN . ' paid order' . ($paidN === 1 ? '' : 's') . ', trends get reliable at ' . $minN ?></p>
<?php endif; ?>

<?php if (!empty($latest['ai'])): ?>
  <p class="bi-headline"><?= e($latest['ai']['summary']) ?> <span class="muted small">(AI summary, checked against the numbers)</span></p>
<?php endif; ?>

<div class="bi-layout">
  <section class="panel bi-todo">
    <div class="panel-head"><h2>Do this next</h2><span class="muted small">Biggest impact first &middot; each one clears by itself once it's done</span></div>
    <?php if (!$todo): ?><p class="muted">Nothing needs doing right now. Nice.</p><?php endif; ?>
    <ol class="bi-list">
      <?php foreach ($todo as $n => $i): [$url, $label] = $go($i); ?>
        <li class="bi-item is-<?= e($i['severity']) ?>">
          <span class="bi-num" aria-hidden="true"><?= $n + 1 ?></span>
          <div class="bi-text">
            <p class="bi-do"><?= e($i['recommendation']) ?></p>
            <p class="bi-why"><span class="bi-ico"><?= $icon($i['category']) ?></span><strong><?= e($i['title']) ?>.</strong> <?= e($i['body']) ?></p>
          </div>
          <a class="btn btn-outline btn-small bi-go" href="<?= e($url) ?>"><?= e($label) ?> &rarr;</a>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section class="panel bi-soon">
    <div class="panel-head"><h2>Coming up</h2><span class="muted small"><?= $booked ? $booked . ' paid order' . ($booked === 1 ? '' : 's') . ' to deliver' : 'Next 7 days' ?></span></div>
    <?php if (!$booked): ?><p class="muted small">No paid orders are booked for the next 7 days yet. New ones show up here by delivery day, so you know what to bake when.</p><?php endif; ?>
    <?php if ($booked): ?><ul class="bi-days">
      <?php foreach ($soon as $k => $d): $label = $k === 0 ? 'Today' : ($k === 1 ? 'Tomorrow' : date('D j M', strtotime($d['date']))); ?>
        <li class="<?= $d['orders'] ? 'has' : 'none' ?>">
          <span class="bi-day"><?= e($label) ?></span>
          <?php if ($d['orders']): ?>
            <span class="bi-day-n"><strong><?= $d['cookies'] ?> cookies</strong> &middot; <?= $d['orders'] ?> order<?= $d['orders'] === 1 ? '' : 's' ?></span>
            <span class="bi-day-items"><?= e(implode(', ', array_map(fn($x) => $x['units'] . ' ' . $x['name'], array_slice($d['items'], 0, 4)))) ?><?= count($d['items']) > 4 ? ' +' . (count($d['items']) - 4) . ' more' : '' ?></span>
          <?php else: ?><span class="bi-day-n muted">Nothing booked</span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <a class="btn btn-outline btn-small" href="<?= e(route('admin_orders')) ?>">Open orders &rarr;</a><?php endif; ?>
  </section>
</div>

<section class="panel bi-plan">
  <div class="panel-head"><h2>Bake plan for the next 7 days</h2><span class="muted small">Expected sales at each cookie's recent pace, plus its low-stock level as a buffer, minus what's in stock. An estimate, not a promise.</span></div>
  <?php if (!$plan['selling']): ?>
    <p class="muted">There aren't enough recent sales to plan from yet. This fills in after a few paid orders.</p>
  <?php elseif (!$plan['rows']): ?>
    <p class="bi-ok">You have enough of every cookie for the week. Nothing extra to bake.</p>
  <?php else: ?>
    <table class="data-table bi-plan-table">
      <tr><th>Cookie</th><th class="num">In stock</th><th class="num">Will sell</th><th class="num bi-buf">Buffer</th><th class="num">Bake</th></tr>
      <?php foreach ($plan['rows'] as $r): ?>
        <tr><td><?= e($r['name']) ?></td><td class="num"><?= $r['stock'] ?></td><td class="num"><?= $r['expect'] ?></td><td class="num bi-buf"><?= $r['buffer'] ?></td><td class="num"><strong class="bi-bake"><?= $r['bake'] ?></strong></td></tr>
      <?php endforeach; ?>
      <tr class="bi-plan-total"><td colspan="3">Total to bake<?= $plan['selling'] > count($plan['rows']) ? '<span class="muted"> &middot; the other ' . ($plan['selling'] - count($plan['rows'])) . ' selling cookies have enough</span>' : '' ?></td><td class="bi-buf"></td><td class="num"><strong><?= $plan['total'] ?></strong></td></tr>
    </table>
    <a class="btn btn-outline btn-small" href="<?= e(route('admin_inventory')) ?>">Update stock after baking &rarr;</a>
  <?php endif; ?>
</section>

<h2 class="h-sm bi-h">What's working <span class="muted small">last 30 days</span></h2>
<div class="bi-work">
  <article class="panel">
    <h3>Discount codes</h3>
    <?php if (!$work['codes']): ?>
      <p class="muted small">No paid orders used a code in the last 30 days<?= $work['all_orders'] ? ' (out of ' . $work['all_orders'] . ')' : '' ?>. Once they do, you'll see which ones bring in money and what they cost you.</p>
    <?php else: ?>
      <p class="bi-big"><?= round($work['code_orders'] / max(1, $work['all_orders']) * 100) ?>%<span> of orders used a code</span></p>
      <ul class="bi-rows"><?php foreach (array_slice($work['codes'], 0, 4) as $c): ?><li><strong><?= e($c['code']) ?></strong><span><?= (int) $c['orders'] ?> order<?= (int) $c['orders'] === 1 ? '' : 's' ?>, <?= e(format_money((float) $c['revenue'])) ?> in for <?= e(format_money((float) $c['given'])) ?> off</span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </article>
  <article class="panel">
    <h3>Where the money comes from</h3>
    <?php $tot = $work['mix']['standalone'] + $work['mix']['custom_box']; ?>
    <?php if ($tot <= 0): ?><p class="muted small">No cookie sales in the last 30 days yet.</p><?php else: $lab = round($work['mix']['custom_box'] / $tot * 100); ?>
      <p class="bi-big"><?= $lab ?>%<span> from Cookie Lab boxes</span></p>
      <div class="bi-split" role="img" aria-label="<?= $lab ?>% Cookie Lab, <?= 100 - $lab ?>% single cookies"><span style="width: <?= $lab ?>%"></span></div>
      <p class="muted small"><?= e(format_money($work['mix']['custom_box'])) ?> from custom boxes, <?= e(format_money($work['mix']['standalone'])) ?> from cookies bought on their own.<?= $lab >= 40 ? ' The Lab is pulling its weight, keep its flavours stocked.' : ' Most people buy single cookies, so keep the shop page fresh.' ?></p>
    <?php endif; ?>
  </article>
  <article class="panel">
    <h3>Regulars gone quiet</h3>
    <?php if (!$work['quiet']): ?>
      <p class="muted small">No regular customers have gone quiet. (A regular is someone with 2+ orders. They show up here when it's been twice their usual gap, at least 3 weeks, since their last order.)</p>
    <?php else: ?>
      <ul class="bi-rows"><?php foreach ($work['quiet'] as $q): ?><li><strong><?= e($q['first_name']) ?></strong><span><?= (int) $q['orders'] ?> orders, last on <?= e(date('j M', strtotime($q['last_order']))) ?></span></li><?php endforeach; ?></ul>
      <a class="btn btn-outline btn-small" href="<?= e(route('admin_customers')) ?>">See customers &rarr;</a>
    <?php endif; ?>
  </article>
</div>

<?php if ($facts): ?>
<h2 class="h-sm bi-h">Good to know</h2>
<div class="bi-facts">
  <?php foreach ($facts as $i): ?>
    <article class="bi-fact is-<?= e($i['severity']) ?>"><span class="bi-ico"><?= $icon($i['category']) ?></span><div><h3><?= e($i['title']) ?></h3><p><?= e($i['body']) ?></p></div></article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<details class="bi-more">
  <summary>How these insights work &middot; past briefs</summary>
  <p>Every insight comes from your real paid orders, worked out in PHP from the database and written into fixed sentences with the actual numbers. Nothing is guessed. Stock warnings are estimates from the last few weeks of sales, not forecasts.
    <?= BusinessInsightClass::aiEnabled() ? 'The optional AI summary is on: it only gets totals (no customer details) and is thrown away unless every number in it matches.' : 'The optional AI summary is off, so everything here works without any outside service.' ?></p>
  <table class="data-table"><tr><th>Date</th><th>Period analysed</th><th>Source</th><th>Generated</th></tr>
    <?php foreach ($hist as $h): ?><tr><td><?= e(date('j M Y', strtotime($h['brief_date']))) ?></td><td><?= e(date('j M', strtotime($h['period_start']))) ?> - <?= e(date('j M', strtotime($h['period_end']))) ?></td><td><?= $h['source'] === 'ai' ? 'AI summary' : 'Rule-based' ?></td><td><?= e(date('j M, g:i A', strtotime($h['generated_at']))) ?></td></tr><?php endforeach; ?></table>
</details>
<?php endif; ?>
<script src="<?= e(asset('js/admin_insights.js')) ?>" defer></script>
