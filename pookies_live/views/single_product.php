<?php
// one product page with photos, reviews, related cookies
$products = new ProductController();
$p = $products->getBySlug((string) ($_GET['slug'] ?? ''));
if (!$p) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
$page_title = $p['name'];
$products->logView((int) $p['id'], current_user_id(), visitor_id());
if (!empty($_GET['rs'])) { (new RecommendationClass())->track((int) $_GET['rs'], (int) $p['id'], 'clicked', current_user_id()); }
$images = $products->getImages((int) $p['id']);
if (!$images && $p['primary_image']) { $images = [['image_path' => $p['primary_image'], 'alt_text' => $p['name']]]; }
$diet = $products->getDietary((int) $p['id']);
$cats = $products->getCategoryNames((int) $p['id']);
$related = $products->getRelated((int) $p['id'], 4);
$reviewsC = new ReviewController();
$reviews = $reviewsC->forProduct((int) $p['id']);
$summary = $reviewsC->summary((int) $p['id']);
$canReview = is_logged_in() ? $reviewsC->purchaseOrderId(current_user_id(), (int) $p['id']) : null;
$myReview = is_logged_in() ? $reviewsC->mine(current_user_id(), (int) $p['id']) : null;
$status = $p['stock_status'];
$avail = (int) $p['available_qty'];
$unavailable = $avail <= 0;
$statusText = ['in_stock' => 'In stock', 'low_stock' => 'Only ' . $avail . ' left', 'out_of_stock' => 'Out of stock', 'sold_out' => 'Sold out (limited run)', 'unavailable' => 'Not currently available'][$status] ?? '';
?>
<section class="section-sm">
  <div class="container">
    <nav class="breadcrumbs"><a href="<?= e(route('home')) ?>">Home</a> / <a href="<?= e(route('all_products')) ?>">Shop</a> / <span><?= e($p['name']) ?></span></nav>
    <div class="product-detail">
      <div class="gallery">
        <div class="gallery-main"><img id="gallery-main" src="<?= e(product_image($images[0]['image_path'] ?? null)) ?>" alt="<?= e($images[0]['alt_text'] ?? $p['name']) ?>" width="800" height="800" data-fallback></div>
        <?php if (count($images) > 1): ?><div class="gallery-thumbs">
          <?php foreach ($images as $img): ?><button type="button" class="thumb" data-src="<?= e(product_image($img['image_path'])) ?>"><img src="<?= e(product_image($img['image_path'])) ?>" alt="<?= e($img['alt_text']) ?>" width="80" height="80" loading="lazy" data-fallback></button><?php endforeach; ?>
        </div><?php endif; ?>
      </div>
      <div class="product-summary">
        <p class="eyebrow"><?= e(implode(' / ', array_column($cats, 'name')) ?: 'Cookie') ?></p>
        <h1 class="h-md"><?= e($p['name']) ?></h1>
        <?php if ($p['review_count']): ?><p class="rating"><a class="rating-link" href="#reviews"><?= e(stars((float) $p['avg_rating'])) ?></a> <span class="muted"><?= e(number_format((float) $p['avg_rating'], 1)) ?> (<?= (int) $p['review_count'] ?> review<?= $p['review_count'] == 1 ? '' : 's' ?>)</span></p><?php endif; ?>
        <p class="price price-lg"><?= e(format_money($p['price'])) ?></p>
        <p class="lead-sm"><?= e($p['description'] ?: $p['short_description']) ?></p>
        <p class="stock stock-<?= e($status) ?>"><?= e($statusText) ?><?php if (!empty($p['is_limited_edition']) && $p['limited_ends_at']): ?> &middot; Limited edition until <?= e(date('j M Y', strtotime($p['limited_ends_at']))) ?><?php endif; ?></p>
        <?php if ($diet): ?><p class="chips"><?php foreach ($diet as $d): ?><span class="chip chip-diet">&#10003; <?= e($d['name']) ?></span><?php endforeach; ?></p><?php endif; ?>
        <?php if ($unavailable): ?>
          <span class="btn btn-disabled">Unavailable</span>
        <?php else: ?>
        <form action="<?= e(action_url('add_to_cart_action')) ?>" method="post" class="add-form js-add-form">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
          <?php if (!empty($_GET['rs'])): ?><input type="hidden" name="rec_set" value="<?= (int) $_GET['rs'] ?>"><?php endif; ?>
          <input type="hidden" name="return_to" value="<?= e(APP_URL . ($_SERVER['REQUEST_URI'] ?? '')) ?>">
          <div class="qty-picker"><button type="button" data-step="-1" aria-label="Decrease">&minus;</button><input type="number" name="qty" value="1" min="1" max="<?= min(99, $avail) ?>" aria-label="Quantity" step="1"><button type="button" data-step="1" aria-label="Increase">+</button></div>
          <button class="btn btn-primary" type="submit">Add to cart</button>
        </form>
        <?php endif; ?>
        <a class="link-inline" href="<?= e(route('cookie_lab')) ?>">Or build a custom box in The Cookie Lab &rarr;</a>
        <dl class="facts">
          <?php if ($p['flavour_notes']): ?><dt>Flavour notes</dt><dd><?= e($p['flavour_notes']) ?></dd><?php endif; ?>
          <?php if ($p['texture_notes']): ?><dt>Texture</dt><dd><?= e($p['texture_notes']) ?></dd><?php endif; ?>
          <?php if ($p['ingredients']): ?><dt>Ingredients</dt><dd><?= e($p['ingredients']) ?></dd><?php endif; ?>
          <?php if ($p['allergens']): ?><dt>Allergens</dt><dd><strong><?= e($p['allergens']) ?></strong></dd><?php endif; ?>
        </dl>
      </div>
    </div>

    <div class="reviews-block" id="reviews">
      <h2 class="h-sm">What customers say</h2>
      <div class="rs-summary">
        <div class="rs-score">
          <strong><?= $summary['count'] ? e(number_format($summary['average'], 1)) : '&ndash;' ?></strong>
          <span class="rating"><?= e(stars((float) $summary['average'])) ?></span>
          <span class="muted small"><?= $summary['count'] ? $summary['count'] . ' verified review' . ($summary['count'] === 1 ? '' : 's') : 'No reviews yet' ?></span>
        </div>
        <div class="rs-bars">
          <?php foreach ($summary['dist'] as $star => $n): $pct = $summary['count'] ? round($n / $summary['count'] * 100) : 0; ?>
            <div class="rs-bar"><span><?= $star ?> &#9733;</span><i><b style="width: <?= $pct ?>%"></b></i><em><?= $n ?></em></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if (!$reviews): ?><p class="muted">Be the first to tell others what you think of this cookie.</p><?php endif; ?>
      <div class="rs-list">
      <?php foreach ($reviews as $r): ?>
        <article class="review rs-card" id="review-<?= (int) $r['id'] ?>">
          <div class="rs-card-top"><span class="rs-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['author'], 0, 1))) ?></span>
            <div><strong><?= e($r['author']) ?></strong><span class="verified small">&#10003; Verified purchase</span></div>
            <span class="muted small rs-date"><?= e(date('j M Y', strtotime($r['created_at']))) ?></span></div>
          <div class="rating"><?= e(stars((float) $r['rating'])) ?></div>
          <?php if ($r['title']): ?><p class="rs-title"><?= e($r['title']) ?></p><?php endif; ?>
          <?php if ($r['body']): ?><p data-readmore="4"><?= e($r['body']) ?></p><?php endif; ?>
          <?php if (!empty($r['admin_reply'])): ?><div class="review-reply"><strong>Reply from POOKIES</strong><p><?= e($r['admin_reply']) ?></p></div><?php endif; ?>
        </article>
      <?php endforeach; ?>
      </div>
      <?php if ($canReview): ?>
        <form class="review-form" id="write-review" action="<?= e(action_url('submit_review_action')) ?>" method="post">
          <h3><?= $myReview ? 'Edit your review' : 'Write a review' ?></h3>
          <?php if ($myReview): ?><p class="muted small"><?= ['approved' => 'Your review is live.', 'pending' => 'Your review is being checked and will appear shortly.', 'rejected' => 'Your review was hidden by POOKIES' . ($myReview['admin_note'] ? ': ' . e($myReview['admin_note']) : '') . '.'][$myReview['status']] ?? '' ?> Changes you make go live straight away.</p><?php else: ?><p class="muted small">Thanks for buying this cookie! Your review goes live straight away.</p><?php endif; ?>
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
          <div class="star-input" role="radiogroup" aria-label="Rating">
            <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="st<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int) ($myReview['rating'] ?? 0) === $i ? 'checked' : '' ?> required><label for="st<?= $i ?>" title="<?= $i ?> stars">&#9733;</label><?php endfor; ?>
          </div>
          <div class="form-group"><input type="text" name="title" maxlength="120" placeholder="Headline (optional)" value="<?= e($myReview['title'] ?? '') ?>"></div>
          <div class="form-group"><textarea name="body" rows="4" maxlength="2000" placeholder="What did you think?"><?= e($myReview['body'] ?? '') ?></textarea></div>
          <button class="btn btn-primary" type="submit">Submit review</button>
        </form>
      <?php elseif (is_logged_in()): ?><p class="muted small">Reviews are open to customers who have bought this cookie.</p>
      <?php else: ?><p class="muted small"><a href="<?= e(route('login')) ?>">Log in</a> to review cookies you've bought.</p><?php endif; ?>
    </div>

    <?php if ($related): ?>
    <h2 class="h-sm">You might also like</h2>
    <div class="product-grid"><?php foreach ($related as $product): ?><div><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
</section>
