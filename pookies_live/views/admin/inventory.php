<?php
// admin: stock levels and changes
require __DIR__ . '/_helpers.php';
$inv = new InventoryController(); $an = new AnalyticsController();
$stock = $inv->stockList(); $moves = $inv->movements(null, 30); $intel = $an->inventoryIntelligence();
$byId = []; foreach ($intel as $x) { $byId[(int) $x['id']] = $x; }

// numbers at the top
$units = array_sum(array_map(fn($p) => (int) $p['stock_qty'], $stock));
$out = count(array_filter($stock, fn($p) => (int) $p['stock_qty'] <= 0));
$low = count(array_filter($stock, fn($p) => (int) $p['stock_qty'] > 0 && (int) $p['stock_qty'] <= (int) $p['low_stock_threshold']));
$sold7 = array_sum(array_map(fn($x) => (int) $x['u7'], $intel));
$maxStock = max(1, max(array_map(fn($x) => (int) $x['stock_qty'], $stock ?: [['stock_qty' => 1]])));

// restock suggestions: low, out, or running out in 3 days
// suggests about 2 weeks' worth (at least double the warning level)
$suggest = [];
foreach ($stock as $p) {
    $q = (int) $p['stock_qty']; $t = (int) $p['low_stock_threshold']; $x = $byId[(int) $p['id']] ?? null;
    $running = $x && in_array('replenish', $x['flags'], true);
    if ($q > $t && !$running) continue;
    $target = max($t * 2, (int) ceil(($x['avg7'] ?? 0) * 14));
    $suggest[] = ['p' => $p, 'add' => max(6, $target - $q), 'why' => $q <= 0 ? 'Sold out' : ($running ? 'Runs out in ~' . $x['cover_days'] . ' days' : 'Below its warning level of ' . $t)];
}
$flagText = ['fast' => ['Selling fast', 'up'], 'replenish' => ['Runs out soon', 'warn'], 'slow' => ['No sales in 30 days', 'muted'], 'slowing' => ['Demand slowing', 'muted']];
$moveIcon = ['restock' => '&#8593;', 'sale' => '&#128722;', 'return' => '&#8617;', 'adjustment' => '&#9998;', 'cancellation' => '&#8617;', 'initial' => '&#9733;'];
?>
<div class="admin-head"><div><h1>Inventory</h1><p>Every change is recorded. Stock goes down automatically only when a payment is verified.</p></div></div>

<div class="kpi-grid kpi-4">
  <?= kpi_card('Cookies in stock', (string) $units, count($stock) . ' products') ?>
  <?= kpi_card('Low stock', (string) $low, 'At or below their warning level', $low ? '<span class="delta delta-down">Needs attention</span>' : '<span class="delta delta-up">All healthy</span>') ?>
  <?= kpi_card('Sold out', (string) $out, 'Customers can\'t order these', $out ? '<span class="delta delta-down">Restock</span>' : '<span class="delta delta-up">None</span>') ?>
  <?= kpi_card('Sold this week', (string) $sold7, 'Cookies in paid orders, last 7 days') ?>
</div>

<?php if ($suggest): ?>
<section class="inv-suggest">
  <div class="inv-suggest-head"><span class="inv-suggest-icon" aria-hidden="true">&#129386;</span><div><h2>Time to bake</h2><p>Suggested amounts cover about two weeks of sales. Click one to fill it in below, then press Update stock.</p></div></div>
  <div class="inv-suggest-list">
    <?php foreach ($suggest as $sg): ?>
      <button type="button" class="inv-chip" data-suggest="<?= (int) $sg['add'] ?>" data-id="<?= (int) $sg['p']['id'] ?>">
        <img src="<?= e(product_image($sg['p']['primary_image'])) ?>" alt="" data-fallback>
        <span><strong><?= e($sg['p']['name']) ?></strong><small><?= e($sg['why']) ?></small></span>
        <b>+<?= (int) $sg['add'] ?></b>
      </button>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="pc-bar" data-inv-url="<?= e(action_url('admin_inventory_action')) ?>" data-source="Inventory page">
  <nav class="pc-tabs" aria-label="Filter stock">
    <?php $tc = ['all' => count($stock), 'low' => $low + $out, 'fast' => 0, 'slow' => 0];
      foreach ($intel as $x) { if (in_array('fast', $x['flags'], true)) $tc['fast']++; if (in_array('slow', $x['flags'], true) || in_array('slowing', $x['flags'], true)) $tc['slow']++; }
      foreach (['all' => 'All', 'low' => 'Needs restock', 'fast' => 'Selling fast', 'slow' => 'Slow movers'] as $k => $l): if ($k !== 'all' && !$tc[$k]) continue; ?>
      <button type="button" class="<?= $k === 'all' ? 'active' : '' ?><?= $k === 'low' ? ' warn' : '' ?>" data-filter="<?= $k ?>"><?= $l ?> <span><?= $tc[$k] ?></span></button>
    <?php endforeach; ?>
  </nav>
  <label class="pc-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg>
    <input type="search" placeholder="Find a cookie by name or code" aria-label="Find a cookie" maxlength="60" data-live-search></label>
</div>

<div class="inv-board">
<?php foreach ($stock as $p):
  $id = (int) $p['id']; $q = (int) $p['stock_qty']; $t = (int) $p['low_stock_threshold']; $x = $byId[$id] ?? null;
  $lvl = $q <= 0 ? 'out' : ($q <= $t ? 'low' : 'ok');
  $flags = $x['flags'] ?? [];
  $tags = trim(($lvl !== 'ok' || in_array('replenish', $flags, true) ? 'low ' : '') . (in_array('fast', $flags, true) ? 'fast ' : '') . (in_array('slow', $flags, true) || in_array('slowing', $flags, true) ? 'slow' : ''));
  $cover = $x['cover_days'] ?? null; ?>
  <article class="pc-card inv-row<?= $p['is_active'] ? '' : ' is-hidden' ?>" data-id="<?= $id ?>" data-tags="<?= e($tags) ?>" data-search="<?= e(mb_strtolower($p['name'] . ' ' . $p['sku'])) ?>" data-stock="<?= $q ?>" data-threshold="<?= $t ?>" data-max="<?= $maxStock ?>">
    <a class="inv-who" href="<?= e(route('admin_products', ['edit' => $id])) ?>">
      <img src="<?= e(product_image($p['primary_image'])) ?>" alt="" data-fallback>
      <span><strong><?= e($p['name']) ?></strong><small><?= e($p['sku']) ?><?= $p['is_active'] ? '' : ' &middot; hidden' ?></small>
        <span class="inv-flags"><?php foreach ($flags as $fl): if (!isset($flagText[$fl])) continue; ?><em class="inv-flag inv-flag-<?= $flagText[$fl][1] ?>"><?= e($flagText[$fl][0]) ?></em><?php endforeach; ?></span></span>
    </a>
    <div class="inv-pace">
      <?php if ($cover === null): ?><small class="inv-quiet">No sales this week</small>
      <?php else: ?><span><b><?= e(rtrim(rtrim(number_format((float) $x['avg7'], 1), '0'), '.')) ?></b> sold/day</span>
      <small><?= $cover < 1 ? 'Lasts under a day' : 'Lasts ~' . e((string) round($cover)) . ' day' . (round($cover) == 1 ? '' : 's') ?></small><?php endif; ?>
    </div>
    <div class="pc-stock pc-<?= $lvl ?>">
      <div class="pc-stock-top"><span class="pc-stock-label">Stock &middot; warn at <?= $t ?></span><span class="pc-badge"><?= $lvl === 'out' ? 'Out of stock' : ($lvl === 'low' ? 'Low' : 'In stock') ?></span></div>
      <div class="pc-stock-row">
        <button type="button" class="pc-step" data-step="-1" aria-label="One less">&minus;</button>
        <span class="pc-qty"><b data-qty><?= $q ?></b><em data-pending hidden></em></span>
        <button type="button" class="pc-step" data-step="1" aria-label="One more">+</button>
        <span class="pc-quick"><?php foreach ([6, 12, 24] as $n): ?><button type="button" data-step="<?= $n ?>">+<?= $n ?></button><?php endforeach; ?></span>
      </div>
      <i class="pc-bar-track"><b data-bar style="width: <?= round(max(3, $q / $maxStock * 100)) ?>%"></b><span class="pc-thr" style="left: <?= round(min(100, $t / $maxStock * 100)) ?>%"></span></i>
      <div class="pc-save" hidden><button type="button" class="btn btn-small btn-primary" data-save>Update stock</button><button type="button" class="link-btn" data-cancel>Cancel</button></div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<p class="pc-none muted" hidden>No cookies match.</p>

<details class="info-toggle"><summary><span>i</span>How "per day" and "lasts" are worked out</summary>
  <p class="definition">"Per day" is the average from real paid sales over the last 7 days, including cookies sold inside Cookie Lab boxes. "Lasts" is current stock divided by that average: an estimate, not a forecast. "Selling fast" means this week is at least 1.5&times; the previous four weeks.</p></details>

<section class="panel inv-feed-panel">
  <div class="panel-head"><h2>Stock history</h2><span class="muted small">Latest <?= count($moves) ?> changes</span></div>
  <?php if (!$moves): ?><p class="chart-empty">No stock changes yet.</p><?php endif; ?>
  <ol class="inv-feed">
    <?php $lastDay = null; foreach ($moves as $m): $day = date('Y-m-d', strtotime($m['created_at'])); $chg = (int) $m['quantity_change'];
      if ($day !== $lastDay): $lastDay = $day; ?><li class="inv-day"><?= e($day === date('Y-m-d') ? 'Today' : ($day === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('D j M', strtotime($day)))) ?></li><?php endif; ?>
      <li class="inv-move <?= $chg < 0 ? 'down' : 'up' ?>">
        <span class="inv-move-ico" aria-hidden="true"><?= $moveIcon[$m['movement_type']] ?? '&#8226;' ?></span>
        <span class="inv-move-text"><strong><?= e($m['product_name']) ?></strong> <span class="muted"><?= e(ucfirst($m['movement_type'])) ?><?= $m['note'] && strcasecmp($m['note'], $m['movement_type']) !== 0 ? ' &middot; ' . e($m['note']) : '' ?><?= $m['admin_name'] ? ' &middot; by ' . e($m['admin_name']) : '' ?></span></span>
        <span class="inv-move-num"><b><?= $chg > 0 ? '+' : '' ?><?= $chg ?></b><small>&rarr; <?= (int) $m['quantity_after'] ?></small></span>
        <time class="muted small"><?= e(date('g:i A', strtotime($m['created_at']))) ?></time>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
<script src="<?= e(asset('js/admin_products.js')) ?>" defer></script>
