<?php
// admin: customer stats (new vs returning etc)
require __DIR__ . '/_helpers.php';
[$r, $hide, $an] = admin_context();
$nv = $an->newVsReturning($r); $spend = $an->customerSpending($r); $combos = $an->popularCombinations($r, 8);
$over = $an->ordersOverTimeByGroup($r); $fc = $an->finderComparison(); $fun = $an->recommendationFunnel($r); $repeat = $an->repeatRate(); $topProducts = $an->salesByProduct($r, 6, 'units');
?>
<div class="admin-head"><h1>Customer insights</h1></div>
<?= admin_filter($r, 'admin_customer_insights', $hide) ?>
<p class="definition"><strong>New</strong> = the customer's first-ever paid order falls in this period. <strong>Returning</strong> = they had ordered before. <strong>Repeat purchase rate</strong> = customers with 2+ paid orders &divide; customers with 1+ (all time).</p>
<div class="kpi-grid">
  <?= kpi_card('New customers (bought)', (string) $nv['new']['customers'], 'AOV ' . e(format_money($nv['new']['aov']))) ?>
  <?= kpi_card('Returning customers (bought)', (string) $nv['returning']['customers'], 'AOV ' . e(format_money($nv['returning']['aov']))) ?>
  <?= kpi_card('Repeat purchase rate', $repeat === null ? 'No buyers' : e(pct_text($repeat)), 'All time') ?>
  <?= kpi_card('Orders per customer', e((string) $spend['orders_per_customer']), 'In period') ?>
  <?= kpi_card('Days between orders', $spend['avg_days_between'] === null ? 'n/a' : e((string) $spend['avg_days_between']), 'Average, all time') ?>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Purchase patterns: new vs returning</h2><?= chart_canvas('bar', $over['labels'], [['label' => 'New customers\' orders', 'data' => $over['new']], ['label' => 'Returning customers\' orders', 'data' => $over['returning'], 'color' => '#E9B6C8']], ['stacked' => true, 'height' => 300, 'label' => 'Orders per week, new versus returning']) ?></section>
  <section class="panel"><h2>Average order value by group</h2><?= chart_canvas('bar', ['New', 'Returning'], [['label' => 'AOV (GHS)', 'data' => [$nv['new']['aov'], $nv['returning']['aov']]]], ['money' => true, 'height' => 300, 'label' => 'AOV by customer group']) ?></section>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Most frequently purchased</h2><table class="data-table"><tr><th>Flavour</th><th>Units</th><th>Orders</th></tr><?php foreach ($topProducts as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= (int) $p['units'] ?></td><td><?= (int) $p['orders'] ?></td></tr><?php endforeach; ?><?php if (!$topProducts): ?><tr><td colspan="3" class="muted">No sales in this period.</td></tr><?php endif; ?></table></section>
  <section class="panel"><h2>Cookies bought together</h2><table class="data-table"><tr><th>Combination</th><th>Orders</th></tr><?php foreach ($combos as $c): ?><tr><td><?= e($c['a']) ?> + <?= e($c['b']) ?></td><td><?= (int) $c['orders'] ?></td></tr><?php endforeach; ?><?php if (!$combos): ?><tr><td colspan="2" class="muted">No multi-flavour orders in this period.</td></tr><?php endif; ?></table></section>
</div>
<section class="panel"><h2>Flavour Finder: completers vs non-completers</h2>
  <table class="data-table"><tr><th></th><th>Customers</th><th>Paid orders</th><th>Orders / customer</th><th>AOV</th><th>Revenue / customer</th></tr>
    <?php foreach (['completed' => 'Completed the Flavour Finder', 'not_completed' => 'Did not complete it'] as $k => $l): $g = $fc[$k]; ?><tr><td><?= e($l) ?></td><td><?= (int) $g['customers'] ?></td><td><?= (int) $g['orders'] ?></td><td><?= e((string) $g['orders_per_customer']) ?></td><td><?= e(format_money($g['aov'])) ?></td><td><?= e(format_money($g['revenue_per_customer'])) ?></td></tr><?php endforeach; ?></table>
  <p class="muted small">All-time comparison. This shows a correlation only: customers who take the questionnaire may already be more engaged, so it does not prove the Flavour Finder caused the difference.</p></section>
<section class="panel"><h2>Recommendation performance</h2>
  <?php if (!$fun['total']['shown']): ?><p class="muted">No recommendation events have been recorded in this period yet, so no effectiveness claim can be made.</p><?php else: ?>
  <table class="data-table"><tr><th>Source</th><th>Displayed</th><th>Clicked</th><th>Added to cart</th><th>Purchased</th><th>Recommendation &rarr; purchase</th></tr>
    <?php foreach ($fun['rows'] as $x): ?><tr><td><?= e(ucwords(str_replace('_', ' ', $x['source']))) ?></td><td><?= $x['shown'] ?></td><td><?= $x['clicked'] ?></td><td><?= $x['added'] ?></td><td><?= $x['purchased'] ?></td><td><?= $x['conversion'] === null ? '-' : e(pct_text($x['conversion'])) ?></td></tr><?php endforeach; ?>
    <tr class="total"><td>All sources</td><td><?= $fun['total']['shown'] ?></td><td><?= $fun['total']['clicked'] ?></td><td><?= $fun['total']['added'] ?></td><td><?= $fun['total']['purchased'] ?></td><td><?= $fun['total']['conversion'] === null ? '-' : e(pct_text($fun['total']['conversion'])) ?></td></tr></table>
  <p class="muted small">Each recommended product is counted once per recommendation set. "Purchased" is only recorded when a product that was added to the cart from a recommendation appears on a paid order within 14 days.</p><?php endif; ?></section>
<?= admin_scripts() ?>
