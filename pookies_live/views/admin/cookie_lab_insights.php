<?php
// admin: cookie lab stats
require __DIR__ . '/_helpers.php';
[$r, $hide, $an] = admin_context();
$lab = $an->cookieLab($r); $s = $lab['summary']; $ab = $lab['abandoned'];
$trendLabels = array_map(fn($x) => date('j M', strtotime($x['d'])), $lab['trend']);
?>
<div class="admin-head"><h1>Cookie Lab insights</h1></div>
<?= admin_filter($r, 'admin_cookie_lab_insights', $hide) ?>
<p class="definition"><strong>Selected vs purchased:</strong> "selected" counts every time a customer placed a flavour in a box while customising (from <code>pookies_custom_box_events</code>). "Purchased" counts flavours inside boxes on <em>paid</em> orders. A big gap means customers like to try a flavour but don't buy it in the end.</p>
<div class="kpi-grid">
  <?= kpi_card('Completed custom boxes', (string) (int) $s['boxes'], e($r['label'])) ?>
  <?= kpi_card('Cookie Lab revenue', e(format_money($s['revenue'])), 'Paid boxes only') ?>
  <?= kpi_card('Average box value', e(format_money($s['avg_value']))) ?>
  <?= kpi_card('Avg distinct flavours / box', e(number_format((float) $s['avg_distinct'], 1))) ?>
  <?= kpi_card('Abandoned box sessions', $ab['started'] ? (int) $ab['sessions'] . ' of ' . (int) $ab['started'] : 'None tracked', $ab['rate'] !== null ? e(pct_text($ab['rate'])) . ' picked flavours but never added a box' : '') ?>
</div>
<div class="panel-grid">
  <section class="panel"><h2>Selected vs purchased flavours</h2>
    <?= chart_canvas('bar', array_column($lab['selected'], 'name'), [['label' => 'Selected (placed in a box)', 'data' => array_map('intval', array_column($lab['selected'], 'added'))], ['label' => 'Purchased (in paid boxes)', 'data' => array_map('intval', array_column($lab['selected'], 'purchased_units')), 'color' => '#E9B6C8']], ['height' => 320, 'label' => 'Selected versus purchased flavours']) ?></section>
  <section class="panel"><h2>Popular box sizes</h2>
    <?= chart_canvas('doughnut', array_map(fn($x) => $x['size'] . '-cookie', $lab['sizes']), [['label' => 'Boxes', 'data' => array_map('intval', array_column($lab['sizes'], 'boxes'))]], ['height' => 320, 'label' => 'Box sizes']) ?></section>
</div>
<section class="panel"><h2>Flavour detail</h2>
  <table class="data-table"><tr><th>Flavour</th><th>Selected</th><th>Removed</th><th>Swapped in</th><th>Purchased in boxes</th><th>Purchased / selected</th></tr>
    <?php foreach ($lab['selected'] as $x): ?><tr><td><?= e($x['name']) ?></td><td><?= (int) $x['added'] ?></td><td><?= (int) $x['removed'] ?></td><td><?= (int) $x['swapped'] ?></td><td><?= (int) $x['purchased_units'] ?></td><td><?= $x['kept_rate'] === null ? '-' : e(pct_text($x['kept_rate'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$lab['selected']): ?><tr><td colspan="6" class="muted">No Cookie Lab activity recorded in this period.</td></tr><?php endif; ?></table>
  <p class="muted small">"Purchased / selected" is an approximation: units bought in paid boxes divided by times the flavour was placed in a box.</p></section>
<div class="panel-grid">
  <section class="panel"><h2>Most common flavour combinations</h2><p class="muted small">Pairs that appear together in the same paid box.</p>
    <table class="data-table"><tr><th>Combination</th><th>Boxes</th></tr><?php foreach ($lab['combos'] as $c): ?><tr><td><?= e($c['a']) ?> + <?= e($c['b']) ?></td><td><?= (int) $c['boxes'] ?></td></tr><?php endforeach; ?>
      <?php if (!$lab['combos']): ?><tr><td colspan="2" class="muted">No paid custom boxes in this period.</td></tr><?php endif; ?></table></section>
  <section class="panel"><h2>Custom boxes over time</h2><?= chart_canvas('line', $trendLabels, [['label' => 'Boxes sold', 'data' => array_map('intval', array_column($lab['trend'], 'boxes'))]], ['height' => 240, 'label' => 'Custom boxes over time']) ?>
    <?php if ($ab['top']): ?><p class="small"><strong>Most picked in abandoned boxes:</strong> <?= e(implode(', ', array_map(fn($t) => $t['name'] . ' (' . $t['picks'] . ')', $ab['top']))) ?></p><?php endif; ?></section>
</div>
<?= admin_scripts() ?>
