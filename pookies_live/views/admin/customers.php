<?php
// admin: customer list, block / unblock
require __DIR__ . '/_helpers.php';
$cc = new CustomerController(); $id = (int) ($_GET['id'] ?? 0);
if ($id):
    $u = $cc->getById($id);
    if (!$u || $u['role'] !== 'customer') { echo '<p class="notice notice-error">Customer not found.</p>'; return; }
    $orders = (new OrderController())->listForUser($id); $profile = (new TasteProfileController())->getProfile($id);
    $paid = array_filter($orders, fn($o) => $o['payment_status'] === 'paid' && $o['status'] !== 'cancelled'); $spent = array_sum(array_map(fn($o) => (float) $o['total'], $paid));
?>
<div class="admin-head"><h1><?= e($u['first_name'] . ' ' . $u['last_name']) ?> <?= $u['is_demo'] ? '<span class="chip">demo</span>' : '' ?></h1><p><a href="<?= e(route('admin_customers')) ?>">&larr; All customers</a></p></div>
<div class="panel-grid">
  <section class="panel"><h2>Profile</h2><p><?= e($u['email']) ?> <?= $u['email_verified_at'] ? '<span class="chip chip-ok">verified</span>' : '<span class="chip">unverified</span>' ?><br><?= e($u['phone']) ?><br>Joined <?= e(date('j M Y', strtotime($u['created_at']))) ?><br>Status: <strong><?= e($u['status']) ?></strong></p>
    <?= admin_form_open('admin_customer_action', ['id' => $id, 'status' => $u['status'] === 'active' ? 'suspended' : 'active', 'return_to' => route('admin_customers', ['id' => $id])]) ?><button class="btn btn-outline btn-small"><?= $u['status'] === 'active' ? 'Suspend account' : 'Reactivate account' ?></button></form>
    <p class="muted small">Passwords are hashed and never shown.</p>
    <p><strong><?= count($paid) ?></strong> paid orders &middot; <strong><?= e(format_money($spent)) ?></strong> spent</p></section>
  <section class="panel"><h2>Taste Profile</h2><?php if (!$profile): ?><p class="muted">No profile yet.</p><?php else: ?><p><strong><?= e($profile['profile_name']) ?></strong><br><span class="muted"><?= e($profile['summary']) ?></span></p>
    <p class="small"><strong>Explicit:</strong> <?php foreach ($profile['explicit'] as $k => $rows): foreach ($rows as $r) { echo e($k . '=' . $r['pref_value']) . '; '; } endforeach; ?><br><strong>Inferred from purchases:</strong> <?php foreach ($profile['inferred'] as $k => $rows): foreach ($rows as $r) { echo e($k . '=' . $r['pref_value'] . ' (' . (int) $r['weight'] . '%)') . '; '; } endforeach; ?></p><?php endif; ?></section>
</div>
<section class="panel"><h2>Purchase history</h2><table class="data-table"><tr><th>Order</th><th>Placed</th><th>Total</th><th>Payment</th><th>Status</th></tr>
  <?php foreach ($orders as $o): ?><tr><td><a href="<?= e(route('admin_orders', ['id' => $o['id']])) ?>"><?= e($o['order_number']) ?></a></td><td><?= e(date('j M Y', strtotime($o['placed_at']))) ?></td><td><?= e(format_money($o['total'])) ?></td><td><?= e($o['payment_status']) ?></td><td><?= e(status_label($o['status'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="5" class="muted">No orders.</td></tr><?php endif; ?></table></section>
<?php else:
    $q = trim((string) ($_GET['q'] ?? '')); $pageNo = max(1, (int) ($_GET['p'] ?? 1)); $per = 25;
    $list = $cc->listCustomers($q, $per, ($pageNo - 1) * $per); $total = $cc->countCustomers($q);
?>
<?php $maxSpend = max(1.0, max(array_map(fn($c) => (float) $c['total_spent'], $list ?: [['total_spent' => 1]]))); ?>
<div class="admin-head"><div><h1>Customers</h1><p><?= count($list) ?> customer<?= count($list) === 1 ? '' : 's' ?><?= $q !== '' ? ' matching &ldquo;' . e($q) . '&rdquo;' : '' ?></p></div>
  <form class="admin-filter" method="get" action="<?= e(APP_URL . '/index.php') ?>"><input type="hidden" name="page" value="admin_customers"><input type="search" placeholder="Name or email" name="q" value="<?= e($q) ?>" placeholder="Search name, email or phone" aria-label="Search customers"><button class="btn btn-primary btn-small">Search</button></form></div>
<div class="cust-grid">
<?php foreach ($list as $c): $name = $c['first_name'] . ' ' . $c['last_name']; ?>
  <a class="cust-card<?= $c['status'] !== 'active' ? ' is-off' : '' ?>" href="<?= e(route('admin_customers', ['id' => $c['id']])) ?>">
    <span class="cust-top"><span class="cust-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['first_name'], 0, 1) . mb_substr($c['last_name'], 0, 1))) ?></span>
      <span class="cust-who"><strong><?= e($name) ?></strong><?= $c['is_demo'] ? ' <span class="chip">demo</span>' : '' ?><small><?= e($c['email']) ?></small></span>
      <?php if ($c['status'] !== 'active'): ?><span class="chip"><?= e($c['status']) ?></span><?php endif; ?></span>
    <span class="cust-spend"><span><b><?= e(format_money($c['total_spent'])) ?></b> spent &middot; <?= (int) $c['paid_orders'] ?> order<?= (int) $c['paid_orders'] === 1 ? '' : 's' ?></span><i><b style="width: <?= round(max(2, (float) $c['total_spent'] / $maxSpend * 100)) ?>%"></b></i></span>
    <span class="cust-foot"><?php if (!empty($c['profile_name'])): ?><span class="cust-taste">&#9829; <?= e($c['profile_name']) ?></span><?php else: ?><span class="muted small">No Taste Profile yet</span><?php endif; ?><span class="muted small">Joined <?= e(date('j M Y', strtotime($c['created_at']))) ?></span></span>
  </a>
<?php endforeach; ?>
<?php if (!$list): ?><div class="panel"><p class="chart-empty">No customers found.</p></div><?php endif; ?>
</div>
<?= pager($total, $per, $pageNo, 'admin_customers', $q ? ['q' => $q] : []) ?>
<?php endif; ?>
