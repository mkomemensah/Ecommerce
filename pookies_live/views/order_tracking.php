<?php
// live order tracking
$id = (int) ($_GET['id'] ?? 0);
$orders = new OrderController();
$order = $orders->getForUser($id, current_user_id());
if (!$order) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
$history = $orders->history($id);
if (!empty($_GET['partial'])) { require BASE_PATH . '/views/layout/timeline.php'; return; }
?>
<section class="section-sm">
  <div class="container narrow-lg">
    <nav class="breadcrumbs"><a href="<?= e(route('my_orders')) ?>">My orders</a> / <span><?= e($order['order_number']) ?></span></nav>
    <h1 class="h-md">Track order <?= e($order['order_number']) ?></h1>
    <p class="muted">Delivery: <?= e(date('l, j F Y', strtotime($order['delivery_date']))) ?>, <?= e($order['delivery_slot_label']) ?>. This page updates automatically.</p>
    <div id="tracker-wrap" data-url="<?= e(route('order_tracking', ['id' => $id, 'partial' => 1])) ?>"><?php require BASE_PATH . '/views/layout/timeline.php'; ?></div>
    <p><a class="btn btn-outline" href="<?= e(route('order_details', ['id' => $id])) ?>">Order details</a></p>
  </div>
</section>
<script<?= nonce_attr() ?>>
(function () {
  var wrap = document.getElementById('tracker-wrap'); if (!wrap) return;
  setInterval(function () {
    fetch(wrap.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.ok ? r.text() : null; })
      .then(function (html) { if (html && html.indexOf('class="tracker"') !== -1 && html !== wrap.innerHTML) { wrap.innerHTML = html; } }).catch(function () {});
  }, 30000);
})();
</script>
