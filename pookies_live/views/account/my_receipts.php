<?php
// all their receipts
$rcpt = new ReceiptController();
$list = $rcpt->listForUser(current_user_id());
$uid = current_user_id();
// details for each receipt, only their own paid orders
$papers = [];
foreach ($list as $r) { $d = $rcpt->data((int) $r['order_id'], $uid); if ($d) { $papers[] = $d; } }

// fake barcode stripes made from the receipt number, just for looks
$barcode = function (string $code): string {
    $bars = []; $x = 0;
    foreach (str_split(md5($code) . sha1($code)) as $ch) {
        $w = (hexdec($ch) % 3) + 1; $gap = (hexdec($ch) % 2) + 1;
        $bars[] = '<rect x="' . $x . '" width="' . $w . '" height="34"/>'; $x += $w + $gap;
        if ($x > 196) { break; }
    }
    return '<svg class="rp-barcode" viewBox="0 0 200 34" preserveAspectRatio="none" aria-hidden="true">' . implode('', $bars) . '</svg>';
};
$channel = function (?array $p): string {
    if (!$p) { return 'Paid'; }
    if ($p['provider'] === 'simulation') { return 'Test payment'; }
    return 'Paystack' . ($p['channel'] ? ' &middot; ' . e(ucwords(str_replace('_', ' ', $p['channel']))) : '');
};
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main rp-page">
    <div class="mo-head">
      <div><p class="eyebrow">My receipts</p><h1 class="h-md">Your receipts</h1>
        <p class="muted">Every paid order, ready to view, download as a PDF or email to yourself.</p></div>
    </div>

    <?php if (!$papers): ?>
      <div class="mo-empty"><span aria-hidden="true">&#129534;</span><h2 class="h-sm">No receipts yet</h2><p class="muted">Receipts appear here as soon as a payment goes through.</p>
        <div class="acc-actions"><a class="btn btn-primary btn-small" href="<?= e(route('all_products')) ?>">Shop cookies</a></div></div>
    <?php endif; ?>

    <div class="rp-grid">
      <?php foreach ($papers as $i => $d): $o = $d['order']; $rc = $d['receipt']; $when = strtotime($o['paid_at'] ?: $rc['issued_at']); ?>
      <div class="rp-item">
        <article class="rp-paper" style="--tilt: <?= $i % 2 ? '1.2deg' : '-1deg' ?>" aria-label="Receipt <?= e($rc['receipt_number']) ?>"><div class="rp-sheet">
          <header class="rp-head">
            <img src="<?= e(asset('images/logo-dark.png')) ?>" alt="POOKIES" width="120" height="19">
            <p>Freshly baked in Accra<?= $d['biz']['phone'] ? '<br>' . e($d['biz']['phone']) : '' ?></p>
          </header>
          <div class="rp-meta">
            <span>Receipt</span><b><?= e($rc['receipt_number']) ?></b>
            <span>Order</span><b><?= e($o['order_number']) ?></b>
            <span>Date</span><b><?= e(date('d/m/Y  H:i', $when)) ?></b>
          </div>
          <div class="rp-rule"></div>
          <ul class="rp-lines">
            <?php foreach ($d['items'] as $it): ?>
              <li>
                <span><?= $it['item_type'] === 'custom_box' ? '1' : (int) $it['quantity'] ?> x <?= e($it['name_snapshot']) ?></span><b><?= e(number_format((float) $it['line_total'], 2)) ?></b>
                <?php if ($it['item_type'] === 'custom_box' && !empty($it['details']['slots'])): $c = []; foreach ($it['details']['slots'] as $sl) { $c[$sl['name']] = ($c[$sl['name']] ?? 0) + 1; } ?>
                  <small><?= e(implode(', ', array_map(fn($n, $k) => $k . ' ' . $n, array_keys($c), $c))) ?></small>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="rp-rule"></div>
          <div class="rp-sums">
            <span>Subtotal</span><b><?= e(number_format((float) $o['subtotal'], 2)) ?></b>
            <?php if ((float) $o['discount_total'] > 0): ?><span>Discount<?= $o['coupon_code'] ? ' (' . e($o['coupon_code']) . ')' : '' ?></span><b>-<?= e(number_format((float) $o['discount_total'], 2)) ?></b><?php endif; ?>
            <span>Delivery<?= $o['zone_name'] ? ' &middot; ' . e($o['zone_name']) : '' ?></span><b><?= e(number_format((float) $o['delivery_fee'], 2)) ?></b>
          </div>
          <div class="rp-total"><span>TOTAL <?= e($o['currency']) ?></span><span class="rp-stamp" aria-hidden="true">PAID</span><b><?= e(number_format((float) $o['total'], 2)) ?></b></div>
          <div class="rp-pay"><span><?= $channel($d['payment']) ?></span><span>Ref <?= e($d['payment']['reference'] ?? '-') ?></span></div>
          <div class="rp-rule"></div>
          <p class="rp-delivery"><?= $o['delivery_date'] ? 'Delivery ' . e(date('D j M', strtotime($o['delivery_date']))) . ($o['delivery_slot_label'] ? ', ' . e($o['delivery_slot_label']) : '') : '' ?></p>
          <?= $barcode($rc['receipt_number']) ?>
          <p class="rp-thanks">Thank you for choosing POOKIES!<br>&#9733; Enjoy every bite &#9733;</p>
        </div></article>
        <div class="rp-actions">
          <a class="btn btn-small btn-primary" href="<?= e(route('receipt', ['id' => $o['id']])) ?>">View</a>
          <a class="btn btn-small btn-outline" href="<?= e(action_url('receipt_pdf') . '?order=' . (int) $o['id']) ?>">PDF</a>
          <form action="<?= e(action_url('resend_receipt_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>"><button class="btn btn-small btn-pink">Email me</button></form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>
