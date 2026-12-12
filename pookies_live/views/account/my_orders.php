<?php
// my orders list with photos, reorder, track
$oc = new OrderController();
$orders = $oc->listForUser(current_user_id());
$items = $oc->itemsForOrders(array_column($orders, 'id'));
$journey = OrderClass::JOURNEY;

// which tab an order goes under
$group = function (array $o): string {
    if ($o['status'] === 'delivered') { return 'delivered'; }
    if (in_array($o['status'], ['cancelled', 'payment_failed'], true)) { return 'closed'; }
    if ($o['payment_status'] !== 'paid') { return 'unpaid'; }
    return 'active';
};
$tabs = ['all' => 'All', 'active' => 'In progress', 'unpaid' => 'Awaiting payment', 'delivered' => 'Delivered', 'closed' => 'Cancelled'];
$counts = array_fill_keys(array_keys($tabs), 0);
foreach ($orders as $o) { $counts[$group($o)]++; $counts['all']++; }
$tab = $_GET['show'] ?? 'all';
if (!isset($tabs[$tab])) { $tab = 'all'; }
$shown = $tab === 'all' ? $orders : array_values(array_filter($orders, fn($o) => $group($o) === $tab));

$paid = array_filter($orders, fn($o) => $o['payment_status'] === 'paid' && $o['status'] !== 'cancelled');
$cookies = 0;
foreach ($paid as $o) { foreach ($items[(int) $o['id']] ?? [] as $it) { $cookies += $it['item_type'] === 'custom_box' ? (int) (json_decode((string) $it['details_snapshot'], true)['size'] ?? 0) : (int) $it['quantity']; } }
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main mo">
    <div class="mo-head">
      <div><p class="eyebrow">My orders</p><h1 class="h-md">Your cookie orders</h1></div>
      <?php if ($orders): ?>
      <div class="mo-stats">
        <div><strong><?= count($paid) ?></strong><span>Orders</span></div>
        <div><strong><?= $cookies ?></strong><span>Cookies</span></div>
        <div><strong><?= e(format_money(array_sum(array_map(fn($o) => (float) $o['total'], $paid)))) ?></strong><span>Spent</span></div>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$orders): ?>
      <div class="mo-empty">
        <span aria-hidden="true">&#127850;</span>
        <h2 class="h-sm">No orders yet</h2>
        <p class="muted">Your first box of freshly baked cookies is a few clicks away.</p>
        <div class="acc-actions"><a class="btn btn-primary btn-small" href="<?= e(route('all_products')) ?>">Shop cookies</a><a class="btn btn-outline btn-small" href="<?= e(route('cookie_lab')) ?>">Build a box</a></div>
      </div>
    <?php else: ?>

    <nav class="mo-tabs" aria-label="Filter orders">
      <?php foreach ($tabs as $k => $l): if ($k !== 'all' && !$counts[$k]) continue; ?>
        <a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(route('my_orders', $k === 'all' ? [] : ['show' => $k])) ?>"><?= e($l) ?> <span><?= $counts[$k] ?></span></a>
      <?php endforeach; ?>
    </nav>

    <div class="mo-list">
      <?php foreach ($shown as $o):
        $its = $items[(int) $o['id']] ?? [];
        $step = array_search($o['status'], $journey, true);
        $g = $group($o);
        $pics = [];
        foreach ($its as $it) { foreach ($it['images'] as $im) { $pics[] = $im; } }
        $pics = array_slice(array_values(array_unique($pics)), 0, 4);
        $summary = array_map(fn($it) => $it['item_type'] === 'custom_box' ? $it['name_snapshot'] : (int) $it['quantity'] . ' &times; ' . e($it['name_snapshot']), $its);
      ?>
      <?php
        $cookieList = [];
        foreach ($its as $it) { foreach ($it['cookies'] as $ck) { $cookieList[] = $ck; } }
        $shownCookies = array_slice($cookieList, 0, 12);
        $extra = count($cookieList) - count($shownCookies);
        $cols = count($shownCookies) <= 4 ? 2 : (count($shownCookies) <= 9 ? 3 : 4);
        $stepIdx = $step === false ? ($g === 'delivered' ? count($journey) - 1 : -1) : $step;
      ?>
      <article class="ob ob-<?= e($g) ?>">
        <button type="button" class="ob-box" aria-expanded="false" aria-label="Open the box to see the <?= count($cookieList) ?> cookies in order <?= e($o['order_number']) ?>" data-ob-toggle>
          <span class="ob-inside" style="--cols: <?= $cols ?>">
            <?php foreach ($shownCookies as $k => $ck): ?><img src="<?= e(product_image($ck['img'])) ?>" alt="" title="<?= e($ck['name']) ?>" style="--k: <?= $k ?>" data-fallback><?php endforeach; ?>
            <?php if ($extra > 0): ?><em class="ob-more">+<?= $extra ?></em><?php endif; ?>
          </span>
          <span class="ob-lid" aria-hidden="true">
            <span class="ob-ribbon"></span>
            <span class="ob-sticker"><b>POOKIES</b><small><?= e($o['order_number']) ?></small></span>
          </span>
          <span class="ob-hint" aria-hidden="true"><?= count($cookieList) ?> cookie<?= count($cookieList) === 1 ? '' : 's' ?> &middot; tap to peek</span>
        </button>

        <div class="ob-info">
          <div class="ob-top">
            <div><a class="mo-number" href="<?= e(route('order_details', ['id' => $o['id']])) ?>"><?= e($o['order_number']) ?></a>
              <span class="muted small">Placed <?= e(date('j M Y', strtotime($o['placed_at']))) ?><?= $o['is_gift'] ? ' &middot; &#127873; Gift' : '' ?></span></div>
            <span class="chip chip-status chip-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
          </div>
          <p class="ob-items"><?= implode(', ', array_map(fn($x) => str_contains($x, '&times;') ? $x : e($x), $summary)) ?></p>

          <?php if ($stepIdx >= 0): $pct = $stepIdx / (count($journey) - 1) * 100; ?>
          <div class="ob-road" role="img" aria-label="<?= e(status_label($o['status'])) ?>, step <?= $stepIdx + 1 ?> of <?= count($journey) ?>">
            <div class="ob-track"><i style="width: <?= round($pct, 1) ?>%"></i></div>
            <?php foreach ($journey as $j => $sname): ?><span class="ob-stop <?= $j <= $stepIdx ? 'done' : '' ?>" style="left: <?= round($j / (count($journey) - 1) * 100, 1) ?>%" title="<?= e(status_label($sname)) ?>"></span><?php endforeach; ?>
            <span class="ob-van" style="left: <?= round($pct, 1) ?>%" aria-hidden="true"><svg viewBox="0 0 48 28"><path d="M3 6h26v15H3z" fill="#E9B6C8"/><path d="M29 10h9l6 6v5H29z" fill="#3B2418"/><path d="M32 12h5l3.5 4H32z" fill="#fff" opacity=".85"/><circle cx="11" cy="22" r="3.6" fill="#111"/><circle cx="36" cy="22" r="3.6" fill="#111"/><circle cx="11" cy="22" r="1.4" fill="#fff"/><circle cx="36" cy="22" r="1.4" fill="#fff"/><text x="16" y="16.5" font-size="7" font-family="sans-serif" font-weight="700" fill="#3B2418" text-anchor="middle">P</text></svg></span>
          </div>
          <div class="ob-road-labels small"><span>Confirmed</span><span><?= $g === 'delivered' ? 'Delivered!' : e(status_label($o['status'])) ?></span><span>Delivered</span></div>
          <?php endif; ?>

          <div class="ob-facts">
            <?php if ($o['delivery_date']): ?><span><b><?= $g === 'delivered' ? 'Delivered' : 'Delivery' ?></b><?= e(date('D j M', strtotime($o['delivery_date']))) ?><?= $o['delivery_slot_label'] ? ', ' . e($o['delivery_slot_label']) : '' ?></span><?php endif; ?>
            <span><b>Total</b><?= e(format_money($o['total'])) ?></span>
          </div>

          <div class="mo-actions">
            <?php if ($g === 'unpaid'): ?>
              <form action="<?= e(action_url('retry_payment_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>"><button class="btn btn-small btn-primary">Pay now</button></form>
            <?php elseif ($g === 'active'): ?>
              <a class="btn btn-small btn-primary" href="<?= e(route('order_tracking', ['id' => $o['id']])) ?>">Track order</a>
            <?php endif; ?>
            <a class="btn btn-small btn-outline" href="<?= e(route('order_details', ['id' => $o['id']])) ?>">Details</a>
            <?php if (!empty($o['receipt_id'])): ?><a class="co-link" href="<?= e(route('receipt', ['id' => $o['id']])) ?>">Receipt</a><?php endif; ?>
            <form class="mo-reorder" action="<?= e(action_url('reorder_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>"><button class="btn btn-small btn-pink">&#8635; Order again</button></form>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if (!$shown): ?><p class="muted">No orders in this group.</p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div></section>
<script<?= nonce_attr() ?>>
/* tap a box to open the lid (hovering works too) */
document.querySelectorAll('[data-ob-toggle]').forEach(function (b) {
  b.addEventListener('click', function () { var o = b.getAttribute('aria-expanded') !== 'true'; b.setAttribute('aria-expanded', o ? 'true' : 'false'); b.closest('.ob').classList.toggle('is-open', o); });
});
</script>
