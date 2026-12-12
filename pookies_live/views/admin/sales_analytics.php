<?php
// admin: sales charts
require __DIR__ . '/_helpers.php';
[$r, $hide, $an] = admin_context();
$group = in_array($_GET['group'] ?? '', ['day', 'week', 'month'], true) ? $_GET['group'] : ($r['days'] > 92 ? 'week' : 'day');
$k = $an->kpis($r); $cur = $k['cur']; $prev = $k['prev'];
$series = $an->revenueSeries($r, $group); $perf = $an->orderPerformance($r);
$byProduct = $an->salesByProduct($r, 12, 'revenue'); $cats = $an->categoryRevenue($r); $spend = $an->customerSpending($r); $peak = $an->peakTimes($r);
$cmp = fn($c, $p) => $k['has_prev'] ? delta_html($c, $p) : '<span class="delta delta-na">No earlier data to compare</span>';
?>
<div class="admin-head"><h1>Sales analytics</h1></div>
<?= admin_filter($r, 'admin_sales', $hide) ?>
<p class="definition"><strong>Definitions:</strong> revenue and AOV use <em>paid, non-cancelled</em> orders only. AOV = revenue &divide; those orders. Failed or unpaid orders are never counted as revenue.</p>
<div class="kpi-grid">
  <?= kpi_card('Revenue', e(format_money($cur['revenue'])), e($r['label']), $cmp($cur['revenue'], $prev['revenue'])) ?>
  <?= kpi_card('Paid orders', (string) $perf['paid_orders'], '', $cmp($cur['orders'], $prev['orders'])) ?>
  <?= kpi_card('Average order value', e(format_money($perf['aov'])), '', $cmp($cur['aov'], $prev['aov'])) ?>
  <?= kpi_card('Items per order', e((string) $perf['items_per_order']), 'Cookies per paid order') ?>
  <?= kpi_card('Payment success rate', $perf['pay_success_rate'] === null ? 'No attempts' : e(pct_text($perf['pay_success_rate'])), (int) $perf['pay_ok'] . ' succeeded / ' . (int) $perf['pay_failed'] . ' failed or cancelled') ?>
  <?= kpi_card('Avg spend per customer', e(format_money($spend['avg_spend'])), (int) $spend['buyers'] . ' buyers') ?>
</div>
<section class="panel"><div class="panel-head"><h2>Revenue trend</h2>
  <form method="get" class="inline-form"><input type="hidden" name="page" value="admin_sales"><?php foreach (['range', 'from', 'to', 'demo'] as $h): if (isset($_GET[$h])): ?><input type="hidden" name="<?= $h ?>" value="<?= e($_GET[$h]) ?>"><?php endif; endforeach; ?>
    <select name="group" data-autosubmit><?php foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $v => $l): ?><option value="<?= $v ?>" <?= $group === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form></div>
  <?= chart_canvas('line', $series['labels'], [['label' => 'Revenue (GHS)', 'data' => $series['revenue']], ['label' => 'Orders', 'data' => $series['orders'], 'yAxisID' => 'y1', 'color' => '#E9B6C8']], ['money' => true, 'height' => 320, 'label' => 'Revenue trend']) ?></section>
<div class="panel-grid">
  <section class="panel"><h2>Revenue by flavour</h2>
    <?= chart_canvas('bar', array_column($byProduct, 'name'), [['label' => 'Revenue (GHS)', 'data' => array_map('floatval', array_column($byProduct, 'revenue'))]], ['money' => true, 'horizontal' => true, 'height' => 340, 'label' => 'Revenue by flavour']) ?>
    <p class="muted small">Includes cookies sold standalone and inside Cookie Lab boxes (each box slot gets an equal share of the box price).</p></section>
  <section class="panel"><h2>Revenue by category</h2>
    <?= chart_canvas('doughnut', array_column($cats, 'name'), [['label' => 'Revenue', 'data' => array_map('floatval', array_column($cats, 'revenue'))]], ['money' => true, 'height' => 300, 'label' => 'Revenue by category']) ?>
    <p class="muted small">A cookie in several categories counts in each, so category totals can add up to more than revenue.</p></section>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Order performance</h2>
    <table class="data-table"><tr><td>Paid orders</td><td><?= (int) $perf['paid_orders'] ?></td></tr><tr><td>Completed (delivered)</td><td><?= (int) $perf['completed'] ?></td></tr>
      <tr><td>Cancelled</td><td><?= (int) $perf['cancelled'] ?></td></tr><tr><td>Paid &amp; in progress</td><td><?= (int) $perf['pending'] ?></td></tr><tr><td>Unpaid / failed (not revenue)</td><td><?= (int) $perf['unpaid'] ?></td></tr></table>
    <p class="muted small">Order counts here are by the date the order was placed; revenue figures use the payment date.</p></section>
  <section class="panel"><h2>When do orders arrive?</h2>
    <?= chart_canvas('bar', array_keys($peak['by_day']), [['label' => 'Orders', 'data' => array_values($peak['by_day'])]], ['height' => 200, 'label' => 'Orders by weekday']) ?>
    <?= chart_canvas('bar', array_map(fn($h) => sprintf('%02d:00', $h), array_keys($peak['by_hour'])), [['label' => 'Orders', 'data' => array_values($peak['by_hour'])]], ['height' => 200, 'label' => 'Orders by hour']) ?></section>
</div>
<section class="panel"><h2>Highest-spending customers</h2>
  <table class="data-table"><tr><th>Customer</th><th>Orders</th><th>Spent</th></tr>
    <?php foreach ($spend['top'] as $c): ?><tr><td><a href="<?= e(route('admin_customers', ['id' => $c['id']])) ?>"><?= e($c['name']) ?></a></td><td><?= (int) $c['orders'] ?></td><td><?= e(format_money($c['spent'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$spend['top']): ?><tr><td colspan="3" class="muted">No paid orders in this period.</td></tr><?php endif; ?></table>
  <p class="muted small">Orders per customer: <?= e((string) $spend['orders_per_customer']) ?>. Average time between a customer's orders (all time): <?= $spend['avg_days_between'] === null ? 'not enough repeat orders yet' : e((string) $spend['avg_days_between']) . ' days' ?>.</p></section>
<?= admin_scripts() ?>
