<?php
// admin: taste profile stats
require __DIR__ . '/_helpers.php';
$tp = new TasteProfileController();
$dist = $tp->distribution();
$sets = [];
foreach (['flavour' => 'Preferred flavours', 'texture' => 'Preferred textures', 'sweetness' => 'Sweetness', 'chocolate_type' => 'Chocolate type', 'richness' => 'Richness', 'dietary' => 'Dietary'] as $k => $l) { $sets[$k] = [$l, $tp->preferenceCounts($k, 'explicit'), $tp->preferenceCounts($k, 'inferred')]; }
$cust = (new CustomerController())->listCustomers('', 100, 0);
?>
<div class="admin-head"><h1>Taste Profile analytics</h1><p class="muted">What customers told us (explicit) compared with what their orders suggest (inferred from paid purchases).</p></div>
<div class="panel-grid">
  <section class="panel"><h2>Profile distribution</h2><?= chart_canvas('doughnut', array_column($dist, 'profile_name'), [['label' => 'Customers', 'data' => array_map('intval', array_column($dist, 'customers'))]], ['height' => 300, 'label' => 'Taste profile distribution']) ?></section>
  <section class="panel"><h2>Customers with a profile</h2><p class="kpi-value"><?= array_sum(array_map('intval', array_column($dist, 'customers'))) ?></p><p class="muted small">Total customer profiles. See individual profiles on the <a href="<?= e(route('admin_customers')) ?>">Customers</a> page.</p></section>
</div>
<?php foreach ($sets as $k => [$label, $exp, $inf]): ?>
<section class="panel"><h2><?= e($label) ?></h2>
  <div class="panel-grid">
    <div><h3 class="h-xs">Explicit (questionnaire)</h3><?= chart_canvas('bar', array_column($exp, 'pref_value'), [['label' => 'Customers', 'data' => array_map('intval', array_column($exp, 'customers'))]], ['height' => 200, 'label' => $label . ' - explicit']) ?></div>
    <div><h3 class="h-xs">Inferred (from purchases)</h3><?= chart_canvas('bar', array_column($inf, 'pref_value'), [['label' => 'Customers', 'data' => array_map('intval', array_column($inf, 'customers'))], ], ['height' => 200, 'label' => $label . ' - inferred']) ?></div>
  </div></section>
<?php endforeach; ?>
<?= admin_scripts() ?>
