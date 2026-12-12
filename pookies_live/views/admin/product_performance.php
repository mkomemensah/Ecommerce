<?php
// admin: how each cookie is selling
require __DIR__ . '/_helpers.php';
[$r, $hide, $an] = admin_context();
$byUnits = $an->salesByProduct($r, 50, 'units'); $byRev = $an->salesByProduct($r, 50, 'revenue');
$least = $an->salesByProduct($r, 5, 'units', 'ASC'); $unsold = $an->unsoldProducts($r);
$trends = $an->productTrends($r); $reorder = $an->mostReordered(8); $cats = $an->categoryRevenue($r);
$rising = array_values(array_filter($trends, fn($t) => in_array($t['trend'], ['up', 'new'], true))); $falling = array_values(array_filter($trends, fn($t) => $t['trend'] === 'down'));
?>
<div class="admin-head"><h1>Product &amp; flavour performance</h1></div>
<?= admin_filter($r, 'admin_product_performance', $hide) ?>
<p class="definition">Units sold and revenue are shown side by side because the best seller by <em>units</em> is not always the best earner. Trends compare with the previous equivalent period (<?= e($r['prev_label']) ?>).</p>
<div class="panel-grid">
  <section class="panel"><h2>Bestselling flavours - units</h2><?= chart_canvas('bar', array_column(array_slice($byUnits, 0, 8), 'name'), [['label' => 'Units', 'data' => array_map('intval', array_column(array_slice($byUnits, 0, 8), 'units'))]], ['horizontal' => true, 'height' => 300, 'label' => 'Bestselling flavours by units']) ?></section>
  <section class="panel"><h2>Bestselling flavours - revenue</h2><?= chart_canvas('bar', array_column(array_slice($byRev, 0, 8), 'name'), [['label' => 'Revenue (GHS)', 'data' => array_map('floatval', array_column(array_slice($byRev, 0, 8), 'revenue'))]], ['money' => true, 'horizontal' => true, 'height' => 300, 'label' => 'Bestselling flavours by revenue']) ?></section>
</div>
<section class="panel"><h2>Ranking &amp; contribution to revenue</h2>
  <table class="data-table"><tr><th>#</th><th>Flavour</th><th>Units</th><th>Of which in boxes</th><th>Revenue</th><th>Share of revenue</th><th>Trend</th></tr>
  <?php $tmap = array_column($trends, null, 'id'); foreach ($byRev as $i => $p): $t = $tmap[$p['id']] ?? null; ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($p['name']) ?></td><td><?= (int) $p['units'] ?></td><td><?= (int) $p['box_units'] ?></td><td><?= e(format_money($p['revenue'])) ?></td><td><div class="bar-cell"><span style="width:<?= min(100, (float) $p['revenue_share']) ?>%"></span><em><?= e((string) $p['revenue_share']) ?>%</em></div></td>
      <td><?php if ($t): ?><span class="trend trend-<?= e($t['trend']) ?>"><?= ['up' => '▲ Rising', 'down' => '▼ Declining', 'flat' => '▬ Steady', 'new' => '★ New demand', 'none' => '-'][$t['trend']] ?><?= $t['change_pct'] !== null ? ' (' . ($t['change_pct'] > 0 ? '+' : '') . e((string) $t['change_pct']) . '%)' : '' ?></span><?php endif; ?></td></tr>
  <?php endforeach; if (!$byRev): ?><tr><td colspan="7" class="muted">No sales in this period.</td></tr><?php endif; ?></table></section>
<div class="panel-grid">
  <section class="panel"><h2>Products with increasing sales</h2><?php if (!$rising): ?><p class="muted">None detected in this period.</p><?php endif; ?><ul class="plain"><?php foreach (array_slice($rising, 0, 6) as $t): ?><li><strong><?= e($t['name']) ?></strong> <?= (int) $t['units_now'] ?> units vs <?= (int) $t['units_prev'] ?> before</li><?php endforeach; ?></ul></section>
  <section class="panel"><h2>Products with declining sales</h2><?php if (!$falling): ?><p class="muted">None detected in this period.</p><?php endif; ?><ul class="plain"><?php foreach (array_slice($falling, 0, 6) as $t): ?><li><strong><?= e($t['name']) ?></strong> <?= (int) $t['units_now'] ?> units vs <?= (int) $t['units_prev'] ?> before (<?= e((string) $t['change_pct']) ?>%)</li><?php endforeach; ?></ul></section>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Least-selling flavours</h2><ul class="plain"><?php foreach ($least as $p): ?><li><strong><?= e($p['name']) ?></strong> <?= (int) $p['units'] ?> units</li><?php endforeach; ?></ul>
    <?php if ($unsold): ?><p class="small"><strong>No sales at all:</strong> <?= e(implode(', ', array_column($unsold, 'name'))) ?></p><?php endif; ?></section>
  <section class="panel"><h2>Most frequently reordered</h2><p class="muted small">Customers who bought the same cookie in 2+ separate orders (all time).</p>
    <?php if (!$reorder): ?><p class="muted">No repeat purchases yet.</p><?php endif; ?><ul class="plain"><?php foreach ($reorder as $p): ?><li><strong><?= e($p['name']) ?></strong> <?= (int) $p['repeat_customers'] ?> repeat customer<?= $p['repeat_customers'] == 1 ? '' : 's' ?></li><?php endforeach; ?></ul></section>
</div>
<section class="panel"><h2>Category performance</h2><?= chart_canvas('bar', array_column($cats, 'name'), [['label' => 'Revenue (GHS)', 'data' => array_map('floatval', array_column($cats, 'revenue'))]], ['money' => true, 'height' => 260, 'label' => 'Revenue by category']) ?></section>
<?= admin_scripts() ?>
