<?php
// admin dashboard
require __DIR__ . '/_helpers.php';
[$r, $hide, $an] = admin_context();
$ins = new BusinessInsightController();
$latest = $ins->latest();
// rebuilt on every visit so a payment that just came in is in the summary straight away
try { $ins->generateBrief($hide, false); $latest = $ins->latest(); } catch (Throwable $e) { log_error('auto brief: ' . $e->getMessage()); }
$k = $an->kpis($r); $cur = $k['cur']; $prev = $k['prev'];
$series = $an->revenueSeries($r, $r['days'] > 92 ? 'week' : 'day');
$top = $an->salesByProduct($r, 6, 'units');
$recent = $an->recentOrders(8);
$low = (new InventoryController())->lowStock();
$cmp = fn($c, $p, $inv = false) => $k['has_prev'] ? delta_html($c, $p, $inv) : '<span class="delta delta-na">Not enough earlier data to compare</span>';
$period = e($r['label']);
?>
<?php
$reviewCounts = (new ReviewController())->counts();
$hour = (int) now_accra()->format('G');
$adminFirst = explode(' ', (string) ($_SESSION['user_name'] ?? 'there'))[0];
$attention = [
  ['n' => (int) $k['pending_orders'], 'label' => 'Orders to prepare', 'hint' => 'Paid and waiting to be baked or delivered', 'href' => route('admin_orders'), 'tone' => 'pink', 'icon' => '<path d="M6 2h12l2 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6z"/><path d="M4 6h16M9 10a3 3 0 0 0 6 0"/>'],
  ['n' => (int) $k['awaiting_payment'], 'label' => 'Awaiting payment', 'hint' => 'Customers started checkout but haven\'t paid', 'href' => route('admin_orders', ['payment_status' => 'pending']), 'tone' => 'sand', 'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
  ['n' => (int) $k['low_stock'], 'label' => 'Low on stock', 'hint' => 'At or below the warning level', 'href' => route('admin_inventory'), 'tone' => 'caramel', 'icon' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>'],
  ['n' => (int) $reviewCounts['pending'], 'label' => 'Reviews to check', 'hint' => 'Held by the automatic check', 'href' => route('admin_reviews', ['status' => 'pending']), 'tone' => 'plum', 'icon' => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>'],
];
$todo = array_sum(array_column($attention, 'n'));
?>
<div class="dash-hello">
  <div><p class="eyebrow"><?= e(now_accra()->format('l j F')) ?></p><h1><?= $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') ?>, <?= e($adminFirst) ?></h1>
    <p class="muted"><?= $todo ? 'You have <strong>' . $todo . '</strong> thing' . ($todo === 1 ? '' : 's') . ' to look at today.' : 'Everything is up to date. Enjoy a cookie!' ?></p></div>
  <?= admin_filter($r, 'admin_dashboard', $hide) ?>
</div>

<section class="att" aria-label="Needs your attention">
  <?php foreach ($attention as $a): ?>
    <a class="att-card att-<?= $a['tone'] ?><?= $a['n'] ? '' : ' is-clear' ?>" href="<?= e($a['href']) ?>">
      <span class="att-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $a['icon'] ?></svg></span>
      <span class="att-body"><span class="att-num"><?= $a['n'] ?></span><strong><?= e($a['label']) ?></strong><small><?= $a['n'] ? e($a['hint']) : 'All clear &#10003;' ?></small></span>
      <span class="att-go" aria-hidden="true">&rarr;</span>
    </a>
  <?php endforeach; ?>
</section>

<div class="kpi-grid kpi-4">
  <?= kpi_card('Revenue', e(format_money($cur['revenue'])), $period, $cmp($cur['revenue'], $prev['revenue'])) ?>
  <?= kpi_card('Paid orders', (string) (int) $cur['orders'], $period, $cmp($cur['orders'], $prev['orders'])) ?>
  <?= kpi_card('Average order', e(format_money($cur['aov'])), 'Revenue per paid order', $cmp($cur['aov'], $prev['aov'])) ?>
  <?= kpi_card('Customers', (string) (int) $k['customers_total'], '+' . (int) $cur['new_customers'] . ' new in this period', $cmp($cur['new_customers'], $prev['new_customers'])) ?>
</div>

<div class="hl-strip">
  <span><b>&#127850; Bestseller</b><?= $k['best_flavour'] ? e($k['best_flavour']['name']) . ' <em>' . (int) $k['best_flavour']['units'] . ' sold</em>' : 'No sales yet' ?></span>
  <span><b>&#128176; Top earner</b><?= $k['best_product_revenue'] ? e($k['best_product_revenue']['name']) . ' <em>' . e(format_money($k['best_product_revenue']['revenue'])) . '</em>' : 'No sales yet' ?></span>
  <span><b>&#128230; Favourite box</b><?= $k['top_box'] ? (int) $k['top_box']['size'] . '-cookie <em>' . (int) $k['top_box']['boxes'] . ' sold</em>' : 'No boxes yet' ?></span>
  <span><b>&#128257; Returning</b><?= $cur['returning_pct'] === null ? 'No buyers yet' : e(pct_text($cur['returning_pct'])) . ' <em>of buyers</em>' ?></span>
</div>

<?php if ($latest): $brief = $latest['ai'] ?? $latest; $paras = array_values(array_filter(explode("\n\n", $brief['summary']))); ?>
<details class="brief brief-compact">
  <summary>
    <span class="brief-tag">Today's brief</span>
    <span class="brief-first"><?= e($paras[0] ?? '') ?></span>
    <span class="brief-more"><?= count($paras) > 1 ? 'Read more' : 'Details' ?></span>
  </summary>
  <div class="brief-body"><?php foreach (array_slice($paras, 1) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
    <p class="muted small">Based on <?= e(date('j M', strtotime($latest['period_start']))) ?> - <?= e(date('j M', strtotime($latest['period_end']))) ?> &middot; <a class="brief-link" href="<?= e(route('admin_business_insights')) ?>">See all insights &rarr;</a></p></div>
</details>
<?php endif; ?>

<div class="panel-grid">
  <section class="panel"><h2>Revenue &amp; orders</h2>
    <?= chart_canvas('line', $series['labels'], [['label' => 'Revenue (GHS)', 'data' => $series['revenue']], ['label' => 'Orders', 'data' => $series['orders'], 'yAxisID' => 'y1', 'color' => '#E9B6C8']], ['money' => true, 'label' => 'Revenue and orders over time']) ?></section>
  <section class="panel"><h2>Top flavours (units)</h2>
    <?= chart_canvas('bar', array_column($top, 'name'), [['label' => 'Units', 'data' => array_map('intval', array_column($top, 'units'))]], ['horizontal' => true, 'label' => 'Top flavours by units']) ?></section>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Recent orders</h2>
    <table class="data-table"><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr>
      <?php foreach ($recent as $o): ?><tr><td><a href="<?= e(route('admin_orders', ['id' => $o['id']])) ?>"><?= e($o['order_number']) ?></a><?= $o['is_demo'] ? ' <span class="chip">demo</span>' : '' ?></td><td><?= e($o['customer_name']) ?></td><td><?= e(format_money($o['total'])) ?></td><td><span class="chip chip-status chip-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="muted">No orders yet.</td></tr><?php endif; ?></table></section>
  <section class="panel"><h2>Low-stock products</h2>
    <?php if (!$low): ?><p class="muted">Every active product is above its threshold.</p><?php else: ?><table class="data-table"><tr><th>Product</th><th>Stock</th><th>Threshold</th></tr>
      <?php foreach ($low as $p): ?><tr><td><?= e($p['name']) ?></td><td><strong class="<?= $p['stock_qty'] == 0 ? 'text-danger' : 'text-warn' ?>"><?= (int) $p['stock_qty'] ?></strong></td><td><?= (int) $p['low_stock_threshold'] ?></td></tr><?php endforeach; ?></table>
      <p><a href="<?= e(route('admin_inventory')) ?>">Manage inventory &rarr;</a></p><?php endif; ?></section>
</div>
<?= admin_scripts() ?>
