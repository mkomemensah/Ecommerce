<?php
// admin: orders list and changing status
require __DIR__ . '/_helpers.php';
$orders = new OrderController(); $id = (int) ($_GET['id'] ?? 0);
if ($id):
    $o = $orders->get($id);
    if (!$o) { echo '<p class="notice notice-error">Order not found.</p>'; return; }
    $items = $orders->items($id); $hist = $orders->history($id, false); $pays = (new PaymentController())->forOrder($id);
    $rc = (new ReceiptController())->byOrder($id); $rlogs = $rc ? (new ReceiptController())->logs((int) $rc['id']) : [];
    $ci = array_search($o['status'], OrderClass::JOURNEY, true);
    $nextStatuses = $ci === false ? OrderClass::JOURNEY : array_slice(OrderClass::JOURNEY, $ci);   // forward only
    if ($o['status'] !== 'delivered') { $nextStatuses[] = 'cancelled'; }
?>
<?php
$bars = []; $bx = 0; foreach (str_split(md5($o['order_number']) . sha1($o['order_number'])) as $ch) { $w = (hexdec($ch) % 3) + 1; $bars[] = '<rect x="' . $bx . '" width="' . $w . '" height="34"/>'; $bx += $w + (hexdec($ch) % 2) + 1; if ($bx > 196) { break; } }
$paidOk = $o['payment_status'] === 'paid';
$stamp = $o['status'] === 'cancelled' ? ['CANCELLED', 'void'] : ($o['status'] === 'delivered' ? ['DELIVERED', 'done'] : ($paidOk ? ['PAID', 'paid'] : ['UNPAID', 'due']));
$lastPay = $pays[0] ?? null;
?>
<div class="admin-head"><div><h1>Order <?= e($o['order_number']) ?> <?= $o['is_demo'] ? '<span class="chip">demo</span>' : '' ?></h1>
  <p><a href="<?= e(route('admin_orders')) ?>">&larr; All orders</a> &middot; placed <?= e(date('D j M Y, g:i A', strtotime($o['placed_at']))) ?></p></div>
  <span class="chip chip-status chip-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></div>

<div class="od-layout">
  <!-- the order, printed like a receipt -->
  <div class="od-ticket-wrap">
    <article class="rp-paper od-ticket" aria-label="Order <?= e($o['order_number']) ?>"><div class="rp-sheet">
      <header class="rp-head"><img src="<?= e(asset('images/logo-dark.png')) ?>" alt="POOKIES" width="120" height="19"><p>ORDER TICKET &middot; kitchen copy</p></header>
      <div class="rp-meta">
        <span>Order</span><b><?= e($o['order_number']) ?></b>
        <span>Placed</span><b><?= e(date('d/m/Y  H:i', strtotime($o['placed_at']))) ?></b>
        <?php if (!empty($o['paid_at'])): ?><span>Paid</span><b><?= e(date('d/m/Y  H:i', strtotime($o['paid_at']))) ?></b><?php endif; ?>
        <?php if ($rc): ?><span>Receipt</span><b><?= e($rc['receipt_number']) ?></b><?php endif; ?>
      </div>
      <div class="rp-rule"></div>
      <p class="od-label">Customer</p>
      <p class="od-block"><b><?= e($o['customer_name']) ?></b><br><?= e($o['customer_email']) ?><?= $o['customer_phone'] ? '<br>' . e($o['customer_phone']) : '' ?></p>
      <p class="od-label">Deliver to</p>
      <p class="od-block"><b><?= e(date('D j M Y', strtotime($o['delivery_date']))) ?> &middot; <?= e($o['delivery_slot_label']) ?></b><br>
        <?= e($o['delivery_recipient']) ?><?= $o['delivery_phone'] ? ', ' . e($o['delivery_phone']) : '' ?><br>
        <?= e($o['delivery_address']) ?><?= $o['delivery_area'] ? ', ' . e($o['delivery_area']) : '' ?><?= !empty($o['zone_name']) ? '<br>Zone: ' . e($o['zone_name']) : '' ?></p>
      <?php if ($o['delivery_instructions']): ?><p class="od-note">&ldquo;<?= e($o['delivery_instructions']) ?>&rdquo;</p><?php endif; ?>
      <?php if ($o['is_gift']): ?><p class="od-gift"><b>&#127873; GIFT<?= $o['gift_occasion'] ? ' &middot; ' . e(mb_strtoupper($o['gift_occasion'])) : '' ?></b><?= $o['gift_message'] ? '<br>&ldquo;' . e($o['gift_message']) . '&rdquo;' : '' ?></p><?php endif; ?>
      <div class="rp-rule"></div>
      <ul class="rp-lines od-lines">
        <?php foreach ($items as $it): ?>
          <li><span><?= (int) $it['quantity'] ?> x <?= e($it['name_snapshot']) ?></span><b><?= e(number_format((float) $it['line_total'], 2)) ?></b>
            <?php if ($it['item_type'] === 'custom_box' && !empty($it['details']['slots'])): ?><small><?php foreach ($it['details']['slots'] as $sl): ?><span class="od-slot"><?= (int) $sl['position'] ?>. <?= e($sl['name']) ?></span><?php endforeach; ?></small>
            <?php elseif ((int) $it['quantity'] > 1): ?><small>@ <?= e(number_format((float) $it['unit_price'], 2)) ?> each</small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="rp-rule"></div>
      <div class="rp-sums">
        <span>Subtotal</span><b><?= e(number_format((float) $o['subtotal'], 2)) ?></b>
        <?php if ($o['discount_total'] > 0): ?><span>Discount <?= e($o['coupon_code']) ?></span><b>-<?= e(number_format((float) $o['discount_total'], 2)) ?></b><?php endif; ?>
        <span>Delivery</span><b><?= e(number_format((float) $o['delivery_fee'], 2)) ?></b>
      </div>
      <div class="rp-total"><span>TOTAL <?= e(APP_CURRENCY) ?></span><span class="od-stamp od-stamp-<?= $stamp[1] ?>"><?= $stamp[0] ?></span><span><?= e(number_format((float) $o['total'], 2)) ?></span></div>
      <div class="rp-pay"><span><?= $lastPay ? e($lastPay['provider'] === 'simulation' ? 'Test payment' : 'Paystack') . ' &middot; ' . e($lastPay['status']) : 'No payment yet' ?></span><span><?= $lastPay ? e($lastPay['reference']) : '' ?></span></div>
      <div class="rp-rule"></div>
      <svg class="rp-barcode" viewBox="0 0 200 34" preserveAspectRatio="none" aria-hidden="true"><?= implode('', $bars) ?></svg>
      <p class="rp-thanks"><?= e($o['order_number']) ?></p>
    </div></article>
    <div class="od-ticket-actions">
      <a class="btn btn-outline btn-small" href="<?= e(route('admin_customers', ['id' => $o['user_id']])) ?>">View customer</a>
      <?php if ($rc): ?><a class="btn btn-outline btn-small" href="<?= e(action_url('receipt_view') . '?order=' . $id) ?>" target="_blank" rel="noopener">Customer receipt</a><a class="btn btn-outline btn-small" href="<?= e(action_url('receipt_pdf') . '?order=' . $id) ?>">PDF</a><?php endif; ?>
    </div>
  </div>

  <!-- what the admin does with it -->
  <div class="od-side">
    <section class="panel"><h2><?= $o['status'] === 'delivered' || $o['status'] === 'cancelled' ? 'Order status' : 'Move this order along' ?></h2>
      <p><span class="chip chip-status chip-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span> <span class="chip">Payment: <?= e($o['payment_status']) ?></span></p>
      <?php if ($o['status'] === 'delivered'): ?><p class="muted small">Delivered &ndash; this order is complete and locked.</p>
      <?php elseif ($o['status'] !== 'cancelled'): ?>
      <?= admin_form_open('update_order_status_action', ['order_id' => $id, 'return_to' => route('admin_orders', ['id' => $id])]) ?>
        <div class="form-group"><label>Move order to</label><select name="status"><?php foreach ($nextStatuses as $s): ?><option value="<?= e($s) ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Note for the customer (optional, shown on their tracker)</label><input type="text" placeholder="e.g. Rider picked up at 2pm" name="note" maxlength="500"></div>
        <button class="btn btn-primary btn-small">Update status</button>
        <p class="muted small">Saving the same status twice never re-sends the notification email. Only paid orders can progress. Cancelling a paid order returns its stock.</p></form>
      <?php else: ?><p class="muted small">This order was cancelled and can't be changed.</p><?php endif; ?>
    </section>

    <section class="panel"><h2>Timeline</h2>
      <ol class="od-timeline"><?php foreach ($hist as $h): ?><li><b><?= e(status_label($h['status'])) ?></b><span class="muted small"><?= e(date('D j M, g:i A', strtotime($h['created_at']))) ?><?= $h['admin_name'] ? ' &middot; ' . e($h['admin_name']) : '' ?></span><?= $h['note'] ? '<em class="small">' . e($h['note']) . '</em>' : '' ?></li><?php endforeach; ?>
        <?php if (!$hist): ?><li class="muted">No status changes yet.</li><?php endif; ?></ol>
    </section>

    <section class="panel"><h2>Internal notes</h2>
      <div class="od-notes"><?= $o['admin_notes'] ? nl2br(e($o['admin_notes'])) : '<span class="muted">No notes yet.</span>' ?></div>
      <?= admin_form_open('update_order_status_action', ['order_id' => $id, 'op' => 'note', 'return_to' => route('admin_orders', ['id' => $id])]) ?><div class="form-group mt-sm"><input type="text" name="note" maxlength="500" placeholder="Add an internal note (not visible to the customer)" required></div><button class="btn btn-outline btn-small">Add note</button></form>
    </section>

    <section class="panel"><h2>Payments &amp; receipt email</h2>
      <?php foreach ($pays as $p): ?><div class="od-pay"><span><b><?= e(format_money($p['amount'])) ?></b> &middot; <?= e($p['provider']) ?><?= $p['provider'] === 'simulation' ? ' <span class="chip chip-warn">simulated</span>' : '' ?></span><span class="chip"><?= e($p['status']) ?></span><small class="muted"><?= e($p['reference']) ?><?= !empty($p['gateway_response']) ? ' &middot; ' . e($p['gateway_response']) : '' ?></small></div><?php endforeach; ?>
      <?php if (!$pays): ?><p class="muted">No payment attempts.</p><?php endif; ?>
      <?php if ($rc): ?>
        <?= admin_form_open('resend_receipt_action', ['order_id' => $id, 'return_to' => route('admin_orders', ['id' => $id])]) ?><button class="btn btn-outline btn-small mt-sm">Resend receipt email</button></form>
        <?php foreach ($rlogs as $l): ?><p class="small muted"><?= e(date('j M, g:i A', strtotime($l['attempted_at']))) ?> &middot; <?= e($l['status']) ?> to <?= e($l['recipient']) ?> <?= $l['error_message'] ? '(' . e($l['error_message']) . ')' : '' ?></p><?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php else:
    $f = ['q' => trim((string) ($_GET['q'] ?? '')), 'status' => (string) ($_GET['status'] ?? ''), 'payment_status' => (string) ($_GET['payment_status'] ?? ''), 'from' => (string) ($_GET['from'] ?? ''), 'to' => (string) ($_GET['to'] ?? '')];
    $pageNo = max(1, (int) ($_GET['p'] ?? 1)); $per = 20;
    $list = $orders->adminList($f, $per, ($pageNo - 1) * $per); $total = $orders->adminCount($f);
?>
<?php
$counts = $orders->statusCounts();
$journey = OrderClass::JOURNEY;
$stageNames = ['confirmed' => 'New', 'baking' => 'Baking', 'quality_check' => 'Packing', 'ready_for_delivery' => 'Ready', 'out_for_delivery' => 'On the road', 'delivered' => 'Delivered'];
$selfUrl = APP_URL . '/index.php?' . http_build_query(array_merge(['page' => 'admin_orders'], array_filter($f), $pageNo > 1 ? ['p' => $pageNo] : []));
$moreOpen = $f['payment_status'] !== '' || $f['from'] !== '' || $f['to'] !== '';
?>
<div class="admin-head"><div><h1>Orders</h1><p><?= (int) $total ?> order<?= $total === 1 ? '' : 's' ?><?= $f['status'] ? ' &middot; ' . e(status_label($f['status'])) : '' ?></p></div></div>

<nav class="pipe" aria-label="Orders by stage">
  <a class="pipe-step pipe-all <?= $f['status'] === '' ? 'active' : '' ?>" href="<?= e(route('admin_orders')) ?>"><b><?= array_sum($counts) ?></b><span>All</span></a>
  <?php foreach ($journey as $i => $st): ?>
    <a class="pipe-step <?= $f['status'] === $st ? 'active' : '' ?><?= !empty($counts[$st]) && $st !== 'delivered' ? ' has' : '' ?>" href="<?= e(route('admin_orders', ['status' => $st])) ?>"><b><?= (int) ($counts[$st] ?? 0) ?></b><span><?= e($stageNames[$st]) ?></span></a>
  <?php endforeach; ?>
  <?php if (!empty($counts['pending_payment'])): ?><a class="pipe-step pipe-side <?= $f['status'] === 'pending_payment' ? 'active' : '' ?>" href="<?= e(route('admin_orders', ['status' => 'pending_payment'])) ?>"><b><?= (int) $counts['pending_payment'] ?></b><span>Unpaid</span></a><?php endif; ?>
  <?php if (!empty($counts['cancelled'])): ?><a class="pipe-step pipe-side <?= $f['status'] === 'cancelled' ? 'active' : '' ?>" href="<?= e(route('admin_orders', ['status' => 'cancelled'])) ?>"><b><?= (int) $counts['cancelled'] ?></b><span>Cancelled</span></a><?php endif; ?>
</nav>

<form class="admin-filter ord-filter" method="get" action="<?= e(APP_URL . '/index.php') ?>"><input type="hidden" name="page" value="admin_orders"><?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
  <input type="search" placeholder="Order number, name or email" name="q" value="<?= e($f['q']) ?>" placeholder="Search order no, name, email or phone" aria-label="Search orders">
  <details class="ord-more" <?= $moreOpen ? 'open' : '' ?>><summary>More filters</summary>
    <select name="payment_status" aria-label="Payment"><option value="">Any payment</option><?php foreach (['pending', 'paid', 'failed', 'cancelled', 'refunded'] as $ps): ?><option <?= $f['payment_status'] === $ps ? 'selected' : '' ?>><?= $ps ?></option><?php endforeach; ?></select>
    <input type="date" name="from" value="<?= e($f['from']) ?>" aria-label="From" max="<?= e(now_accra()->format('Y-m-d')) ?>" data-pair="ofilter" data-role="start"> <input type="date" name="to" value="<?= e($f['to']) ?>" aria-label="To" max="<?= e(now_accra()->format('Y-m-d')) ?>" data-pair="ofilter" data-role="end">
  </details>
  <button class="btn btn-primary btn-small">Search</button><?php if (array_filter($f)): ?> <a class="co-link" href="<?= e(route('admin_orders')) ?>">Clear</a><?php endif; ?></form>

<div class="ord-list">
<?php foreach ($list as $o):
  $si = array_search($o['status'], $journey, true);
  $next = ($si !== false && $si < count($journey) - 1 && $o['payment_status'] === 'paid') ? $journey[$si + 1] : null; ?>
  <article class="ord-row">
    <a class="ord-main" href="<?= e(route('admin_orders', ['id' => $o['id']])) ?>">
      <span class="ord-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($o['customer_name'], 0, 1))) ?></span>
      <span class="ord-who"><strong><?= e($o['order_number']) ?></strong><?= $o['is_demo'] ? ' <span class="chip">demo</span>' : '' ?><small><?= e($o['customer_name']) ?> &middot; placed <?= e(date('j M, g:i A', strtotime($o['placed_at']))) ?></small></span>
    </a>
    <span class="ord-when"><small>Delivery</small><?= e(date('D j M', strtotime($o['delivery_date']))) ?></span>
    <span class="ord-total"><?= e(format_money($o['total'])) ?><small><?= e($o['payment_status']) ?></small></span>
    <span class="ord-stage">
      <span class="chip chip-status chip-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
      <?php if ($si !== false): ?><span class="ord-dots" aria-hidden="true"><?php foreach ($journey as $j => $_): ?><i class="<?= $j <= $si ? 'on' : '' ?>"></i><?php endforeach; ?></span><?php endif; ?>
    </span>
    <span class="ord-act">
      <?php if ($next): ?>
        <?= admin_form_open('update_order_status_action', ['order_id' => $o['id'], 'status' => $next, 'note' => '', 'return_to' => $selfUrl], 'class="inline-form" data-confirm="Move ' . e($o['order_number']) . ' to &quot;' . e(status_label($next)) . '&quot;? The customer will be notified." data-confirm-ok="Move it"') ?>
          <button class="btn btn-small btn-primary ord-next" title="Move to <?= e(status_label($next)) ?>"><?= e($stageNames[$next]) ?> &rarr;</button></form>
      <?php else: ?><a class="btn btn-small btn-outline" href="<?= e(route('admin_orders', ['id' => $o['id']])) ?>">Open</a><?php endif; ?>
    </span>
  </article>
<?php endforeach; ?>
<?php if (!$list): ?><div class="panel"><p class="chart-empty">No orders match.</p></div><?php endif; ?>
</div>
<?= pager($total, $per, $pageNo, 'admin_orders', array_filter($f)) ?>
<?php endif; ?>
