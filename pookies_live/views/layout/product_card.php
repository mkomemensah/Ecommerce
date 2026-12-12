<?php
// one product card
// needs $product, $rec_set and $rec_reason are optional
$status = $product['stock_status'] ?? 'in_stock';
$unavailable = in_array($status, ['out_of_stock', 'sold_out', 'unavailable'], true);
$badges = ['low_stock' => 'Almost gone', 'out_of_stock' => 'Sold out', 'sold_out' => 'Sold out', 'unavailable' => 'Unavailable'];
$href = route('single_product', ['slug' => $product['slug']] + (!empty($rec_set) ? ['rs' => $rec_set] : []));
$notes = array_slice(array_filter(array_map('trim', explode(',', (string) ($product['flavour_notes'] ?? '')))), 0, 3);
$texture = trim((string) ($product['texture_notes'] ?? ''));
?>
<article class="product-card reveal">
  <a class="product-media" href="<?= e($href) ?>">
    <img src="<?= e(product_image($product['primary_image'])) ?>" alt="<?= e($product['name']) ?> cookie" width="600" height="750" loading="lazy" data-fallback>
    <span class="product-badges">
      <?php if (!empty($product['is_limited_edition'])): ?><span class="badge badge-limited">Limited</span><?php endif; ?>
      <?php if (isset($badges[$status])): ?><span class="badge badge-<?= e($status) ?>"><?= e($badges[$status]) ?></span><?php endif; ?>
    </span>
    <?php if ($texture): ?><span class="product-texture"><?= e($texture) ?></span><?php endif; ?>
  </a>
  <div class="product-info">
    <?php if ($texture): ?><p class="hero-texture"><?= e($texture) ?></p><?php endif; ?>
    <h3><a href="<?= e($href) ?>"><?= e($product['name']) ?></a></h3>
    <?php if (!empty($product['review_count'])): ?><div class="rating" title="<?= e(number_format((float) $product['avg_rating'], 1)) ?> out of 5"><?= e(stars((float) $product['avg_rating'])) ?> <span class="muted">(<?= (int) $product['review_count'] ?>)</span></div><?php endif; ?>
    <?php if ($notes): ?><p class="product-notes"><?php foreach ($notes as $n): ?><span><?= e(mb_strtolower($n)) ?></span><?php endforeach; ?></p>
    <?php else: ?><p class="muted"><?= e($product['short_description']) ?></p><?php endif; ?>
    <?php if (!empty($rec_reason)): ?><p class="rec-reason"><?= e($rec_reason) ?></p><?php endif; ?>
    <div class="product-foot">
      <strong class="price"><?= e(format_money($product['price'])) ?></strong>
      <?php if ($unavailable): ?>
        <span class="btn btn-small btn-disabled">Sold out</span>
      <?php else: ?>
        <form action="<?= e(action_url('add_to_cart_action')) ?>" method="post" class="js-add-form">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="qty" value="1">
          <?php if (!empty($rec_set)): ?><input type="hidden" name="rec_set" value="<?= (int) $rec_set ?>"><?php endif; ?>
          <input type="hidden" name="return_to" value="<?= e(APP_URL . ($_SERVER['REQUEST_URI'] ?? '')) ?>">
          <button class="add-pill" type="submit" aria-label="Add <?= e($product['name']) ?> to cart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>Add</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</article>
