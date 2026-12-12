<?php
// order tracker timeline
// needs $order and $history
$stages = [
    'confirmed' => ['Order Confirmed', 'Payment verified and your order is accepted.'],
    'baking' => ['Baking in Progress', 'We are baking your cookies.'],
    'quality_check' => ['Quality Check & Packaging', 'Cookies are checked and carefully packed.'],
    'ready_for_delivery' => ['Ready for Delivery', 'Packed and ready for dispatch.'],
    'out_for_delivery' => ['Out for Delivery', 'On the way to you.'],
    'delivered' => ['Delivered', 'Enjoy your cookies!'],
];
$order_keys = array_keys($stages);
$currentIdx = array_search($order['status'], $order_keys, true);
$cancelled = $order['status'] === 'cancelled';
$when = []; $notes = [];
foreach ($history as $h) { $when[$h['status']] = $h['created_at']; if ($h['note'] && isset($stages[$h['status']])) { $notes[$h['status']][] = $h; } }
?>
<div class="tracker" id="tracker" data-status="<?= e($order['status']) ?>">
  <?php if ($cancelled): ?><div class="notice notice-error"><strong>This order was cancelled.</strong> <?= e($notes['cancelled'][0]['note'] ?? '') ?></div><?php endif; ?>
  <?php if ($order['status'] === 'pending_payment' || $order['status'] === 'payment_failed'): ?><div class="notice">Your order will start its journey as soon as payment is verified.</div><?php endif; ?>
  <ol class="timeline">
    <?php foreach ($order_keys as $i => $key):
        $state = $currentIdx === false ? 'upcoming' : ($i < $currentIdx ? 'done' : ($i === $currentIdx ? ($key === 'delivered' ? 'done' : 'current') : 'upcoming'));
        if ($cancelled) { $state = isset($when[$key]) ? 'done' : 'upcoming'; } ?>
      <li class="tl-<?= $state ?>" style="--i:<?= $i ?>">
        <span class="tl-dot"><?= $state === 'done' ? '&#10003;' : ($state === 'current' ? '' : ($i + 1)) ?></span>
        <div class="tl-body">
          <strong><?= e($stages[$key][0]) ?></strong>
          <span class="muted small block"><?= $state === 'upcoming' ? 'Upcoming' : e($stages[$key][1]) ?></span>
          <?php if (isset($when[$key])): ?><span class="tl-time"><?= e(date('D j M, g:i A', strtotime($when[$key]))) ?></span><?php endif; ?>
          <?php foreach ($notes[$key] ?? [] as $n): ?><span class="tl-note">&ldquo;<?= e($n['note']) ?>&rdquo;</span><?php endforeach; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
</div>
