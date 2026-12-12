<?php
// preview of a saved box
$boxId = (int) ($_GET['box'] ?? 0);
$lab = new CookieLabController();
$box = $lab->boxOwnedBy($boxId, current_user_id(), visitor_id()) ? $lab->describeBox($boxId) : null;
if (!$box) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
$cols = ['4' => 2, '6' => 3, '9' => 3, '12' => 4][(string) $box['box_quantity']] ?? 3;
?>
<link rel="stylesheet" href="<?= e(asset('css/cookie_lab.css')) ?>">
<section class="section">
  <div class="container narrow">
    <h1 class="h-md">Your <?= (int) $box['box_quantity'] ?>-cookie box</h1>
    <div class="box-stage"><div class="lab-box is-static" data-cols="<?= $cols ?>"><div class="box-lid-edge"></div>
      <div class="box-grid" style="--cols:<?= $cols ?>"><?php foreach ($box['slots'] as $s): ?><div class="slot filled"><img src="<?= e(product_image($s['image'])) ?>" alt="<?= e($s['name']) ?>" data-fallback><span class="slot-label"><?= e($s['name']) ?></span></div><?php endforeach; ?></div></div></div>
    <p class="center"><strong><?= e(format_money($box['total_now'])) ?></strong> &middot; <a href="<?= e(route('cart')) ?>">View cart</a> &middot; <a href="<?= e(route('cookie_lab')) ?>">Build another</a></p>
    <?php foreach ($box['problems'] as $p): ?><p class="notice notice-error"><?= e($p) ?></p><?php endforeach; ?>
  </div>
</section>
