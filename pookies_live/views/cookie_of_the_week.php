<?php
// cookie of the week page
$f = (new FeaturedCookieController())->current();
if ($f) {
    $p = $f['product'];
    $pc = new ProductController();
    $related = $pc->getRelated((int) $p['id'], 4);
    $rc = new ReviewController();
    $reviews = array_slice($rc->forProduct((int) $p['id'], 3), 0, 3);
    $summary = $rc->summary((int) $p['id']);
    $notes = array_values(array_filter(array_map('trim', explode(',', (string) $p['flavour_notes']))));
    $status = $p['stock_status'] ?? 'in_stock';
    $soldOut = in_array($status, ['out_of_stock', 'sold_out', 'unavailable'], true);
    $max = max(1, min(12, (int) ($p['available_qty'] ?? 12)));
    $ends = strtotime($f['ends_at']);
}
?>
<?php if (!$f): ?>
<section class="section"><div class="container">
  <div class="empty-state"><h1 class="h-md">Cookie of the Week</h1><p class="muted">We're choosing our next featured cookie. Meanwhile, browse the full range.</p><a class="btn btn-primary" href="<?= e(route('all_products')) ?>">Shop cookies</a></div>
</div></section>
<?php else: ?>

<section class="cw-hero">
  <div class="container cw-grid">
    <div class="cw-visual hero-in" style="--d:0ms">
      <svg class="cw-ring" viewBox="0 0 200 200" aria-hidden="true">
        <defs><path id="cw-circle" d="M100,100 m-86,0 a86,86 0 1,1 172,0 a86,86 0 1,1 -172,0"/></defs>
        <text><textPath href="#cw-circle" startOffset="0">COOKIE OF THE WEEK &#10022; FRESHLY BAKED &#10022; COOKIE OF THE WEEK &#10022; FRESHLY BAKED &#10022;</textPath></text>
      </svg>
      <div class="cw-photo"><img src="<?= e(product_image($p['primary_image'])) ?>" alt="<?= e($p['name']) ?>" width="640" height="640" data-fallback></div>
      <?php foreach (array_slice($notes, 0, 3) as $i => $n): ?><span class="cw-float cw-float-<?= $i + 1 ?>"><?= e(mb_strtolower($n)) ?></span><?php endforeach; ?>
    </div>

    <div class="cw-copy">
      <p class="cw-kicker hero-in" style="--d:80ms"><span class="cw-dot" aria-hidden="true"></span><?= e($f['title'] ?: 'Cookie of the Week') ?></p>
      <h1 class="cw-name hero-in" style="--d:140ms"><?= e($p['name']) ?></h1>
      <?php if ($p['texture_notes']): ?><p class="cw-texture hero-in" style="--d:200ms"><?= e($p['texture_notes']) ?></p><?php endif; ?>
      <p class="cw-desc hero-in" style="--d:260ms"><?= e($f['promo_description'] ?: ($p['description'] ?: $p['short_description'])) ?></p>

      <div class="cw-meta hero-in" style="--d:320ms">
        <strong class="cw-price"><?= e(format_money($p['price'])) ?></strong>
        <?php if ($summary['count']): ?><a class="cw-rating" href="#cw-reviews"><span class="rating"><?= e(stars((float) $summary['average'])) ?></span> <?= e(number_format($summary['average'], 1)) ?> &middot; <?= $summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?></a><?php endif; ?>
      </div>

      <?php if ($soldOut): ?>
        <p class="cw-soldout hero-in" style="--d:380ms">This week's batch has sold out. Check back next week!</p>
      <?php else: ?>
        <form class="cw-buy js-add-form hero-in" style="--d:380ms" action="<?= e(action_url('add_to_cart_action')) ?>" method="post">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="return_to" value="<?= e(route('cookie_of_the_week')) ?>">
          <div class="qty-picker"><button type="button" data-step="-1" aria-label="One less">&minus;</button><input type="number" name="qty" value="1" min="1" max="<?= $max ?>" aria-label="Quantity" step="1"><button type="button" data-step="1" aria-label="One more">+</button></div>
          <button class="add-pill cw-add" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>Add to cart</button>
          <a class="cw-more" href="<?= e(route('single_product', ['slug' => $p['slug']])) ?>">Full details &rarr;</a>
        </form>
      <?php endif; ?>

      <div class="cw-countdown hero-in" style="--d:440ms" data-ends="<?= (int) $ends * 1000 ?>" aria-live="polite">
        <span class="cw-countdown-label">This week's pick ends in</span>
        <span class="cw-time"><b data-d>0</b><small>days</small></span><span class="cw-time"><b data-h>0</b><small>hrs</small></span><span class="cw-time"><b data-m>0</b><small>mins</small></span><span class="cw-time"><b data-s>0</b><small>secs</small></span>
        <span class="cw-until">until <?= e(date('D j M, g:i A', $ends)) ?></span>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow">Why we love it</p><h2>Made for this week</h2></div>
    <div class="cw-facts">
      <div class="cw-fact reveal stagger" style="--i:0"><span class="cw-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21v-6"/><path d="M12 15c-3.3 0-5-3.4-5-7a5 5 0 0 1 10 0c0 3.6-1.7 7-5 7z"/><path d="M10 6.5c.5 2.8.5 5 0 7.5M14 6.5c-.5 2.8-.5 5 0 7.5"/></svg></span><h3>Flavour</h3>
        <?php if ($notes): ?><p class="product-notes"><?php foreach ($notes as $n): ?><span><?= e(mb_strtolower($n)) ?></span><?php endforeach; ?></p><?php else: ?><p class="muted"><?= e($p['short_description']) ?></p><?php endif; ?></div>
      <div class="cw-fact reveal stagger" style="--i:1"><span class="cw-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M11 3a9 9 0 1 0 8.6 11.7l-3.2-1.2 1.3-3-3.4-.4.4-3.3-3.1-.6.5-3.2z"/><circle cx="8" cy="10" r="1"/><circle cx="9" cy="15" r="1"/><circle cx="13.5" cy="16.5" r="1"/></svg></span><h3>Texture</h3><p><?= e($p['texture_notes'] ?: 'Baked fresh to order.') ?></p></div>
      <div class="cw-fact reveal stagger" style="--i:2"><span class="cw-fact-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 3h8M9 3v3.5L6 9v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9l-3-2.5V3"/><path d="M6 13h12M9.5 16.5h1.5M9.5 10h1.5"/></svg></span><h3>What's inside</h3>
        <p class="small"><?= e($p['ingredients'] ?: 'Ask us for the full ingredient list.') ?></p>
        <?php if ($p['allergens']): ?><p class="cw-allergens"><strong>Contains:</strong> <?= e($p['allergens']) ?></p><?php endif; ?></div>
    </div>
  </div>
</section>

<?php if ($reviews): ?>
<section class="section section-pink" id="cw-reviews">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow">Verified reviews</p><h2>What customers say</h2></div>
    <div class="cw-reviews">
      <?php foreach ($reviews as $i => $r): ?>
        <blockquote class="cw-review reveal stagger" style="--i:<?= $i ?>"><span class="rating"><?= e(stars((float) $r['rating'])) ?></span>
          <?php if ($r['title']): ?><strong><?= e($r['title']) ?></strong><?php endif; ?>
          <?php if ($r['body']): ?><p data-readmore="4">&ldquo;<?= e($r['body']) ?>&rdquo;</p><?php endif; ?>
          <footer><?= e($r['author']) ?> &middot; <span class="verified">&#10003; Verified purchase</span></footer></blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow">Make it a box</p><h2>Pairs well with</h2></div>
    <div class="product-grid"><?php foreach ($related as $i => $product): ?><div class="stagger" style="--i:<?= $i ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<script<?= nonce_attr() ?>>
/* cards lean towards the mouse */
(function () {
  if (window.matchMedia && (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !window.matchMedia('(hover: hover)').matches)) return;
  document.querySelectorAll('.cw-fact').forEach(function (c) {
    c.addEventListener('pointermove', function (e) {
      var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5;
      c.style.rotate = 'y ' + (x * 12).toFixed(2) + 'deg';
    });
    c.addEventListener('pointerleave', function () { c.style.rotate = ''; });
  });
})();
/* countdown till this week's pick ends */
(function () {
  var box = document.querySelector('.cw-countdown'); if (!box) return;
  var end = parseInt(box.dataset.ends, 10), el = function (k) { return box.querySelector('[data-' + k + ']'); };
  function tick() {
    var ms = Math.max(0, end - Date.now()), s = Math.floor(ms / 1000);
    el('d').textContent = Math.floor(s / 86400); el('h').textContent = Math.floor(s % 86400 / 3600);
    el('m').textContent = String(Math.floor(s % 3600 / 60)).padStart(2, '0'); el('s').textContent = String(s % 60).padStart(2, '0');
    if (ms === 0) { box.querySelector('.cw-countdown-label').textContent = 'This pick has just ended'; clearInterval(t); }
  }
  var t = setInterval(tick, 1000); tick();
})();
</script>
<?php endif; ?>
