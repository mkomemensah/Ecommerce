<?php
// their reviews + cookies they can still review
$rc = new ReviewController();
$mine = $rc->byUser(current_user_id());
$todo = $rc->reviewable(current_user_id());
$statusLabel = ['approved' => 'Live', 'pending' => 'Being checked', 'rejected' => 'Hidden'];
$self = APP_URL . '/index.php?page=my_reviews';
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main mr">
    <div class="mr-head">
      <div><p class="eyebrow">My reviews</p><h1 class="h-md">Your cookie verdicts</h1>
        <p class="muted"><?= $mine ? 'You have reviewed ' . count($mine) . ' cookie' . (count($mine) === 1 ? '' : 's') . '. Thank you, your reviews help other customers choose.' : 'Reviews from real customers help everyone choose their next favourite.' ?></p></div>
    </div>

    <?php if ($todo): ?>
    <section class="mr-section">
      <h2 class="h-sm">Waiting for your review <span class="mr-count"><?= count($todo) ?></span></h2>
      <div class="mr-todo">
        <?php foreach ($todo as $t): ?>
          <form class="mr-todo-card" action="<?= e(action_url('submit_review_action')) ?>" method="post">
            <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="return_to" value="<?= e($self) ?>">
            <a class="mr-todo-img" href="<?= e(route('single_product', ['slug' => $t['slug']])) ?>"><img src="<?= e(product_image($t['primary_image'])) ?>" alt="" width="72" height="72" data-fallback></a>
            <div class="mr-todo-body">
              <strong><?= e($t['name']) ?></strong>
              <div class="star-input star-input-sm" role="radiogroup" aria-label="Rate <?= e($t['name']) ?>">
                <?php for ($i = 5; $i >= 1; $i--): $sid = 'r' . (int) $t['id'] . '-' . $i; ?><input type="radio" id="<?= $sid ?>" name="rating" value="<?= $i ?>" required><label for="<?= $sid ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">&#9733;</label><?php endfor; ?>
              </div>
              <textarea name="body" rows="2" maxlength="2000" placeholder="What did you think? (optional)"></textarea>
              <button class="btn btn-small btn-primary" type="submit">Post review</button>
            </div>
          </form>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="mr-section">
      <h2 class="h-sm">Your reviews</h2>
      <?php if (!$mine): ?>
        <div class="mr-empty"><span aria-hidden="true">&#9733;</span><p><strong>No reviews yet.</strong><br><?= $todo ? 'Rate a cookie above, it only takes a second.' : 'Once you have received an order, you can review the cookies you bought.' ?></p>
          <?php if (!$todo): ?><a class="btn btn-primary btn-small" href="<?= e(route('all_products')) ?>">Shop cookies</a><?php endif; ?></div>
      <?php endif; ?>
      <div class="mr-list">
        <?php foreach ($mine as $r): ?>
          <article class="mr-card mr-<?= e($r['status']) ?>">
            <a class="mr-img" href="<?= e(route('single_product', ['slug' => $r['slug']])) ?>"><img src="<?= e(product_image($r['primary_image'])) ?>" alt="" width="88" height="88" data-fallback></a>
            <div class="mr-body">
              <div class="mr-top">
                <a class="mr-name" href="<?= e(route('single_product', ['slug' => $r['slug']])) ?>"><?= e($r['product_name']) ?></a>
                <span class="chip rv-status rv-status-<?= e($r['status']) ?>"><?= e($statusLabel[$r['status']] ?? $r['status']) ?></span>
              </div>
              <div class="mr-meta"><span class="rating"><?= e(stars((float) $r['rating'])) ?></span><span class="muted small"><?= e(date('j M Y', strtotime($r['updated_at']))) ?></span></div>
              <?php if ($r['title']): ?><p class="mr-title"><?= e($r['title']) ?></p><?php endif; ?>
              <?php if ($r['body']): ?><p class="mr-text" data-readmore="3">&ldquo;<?= e($r['body']) ?>&rdquo;</p><?php endif; ?>
              <?php if ($r['status'] === 'pending'): ?><p class="mr-note">We're giving this a quick check. It will appear on the shop shortly.</p><?php endif; ?>
              <?php if ($r['status'] === 'rejected'): ?><p class="mr-note">Hidden by POOKIES<?= $r['admin_note'] ? ': ' . e($r['admin_note']) : '' ?>.</p><?php endif; ?>
              <?php if (!empty($r['admin_reply'])): ?><div class="review-reply"><strong>Reply from POOKIES</strong><p><?= e($r['admin_reply']) ?></p></div><?php endif; ?>
              <?php if ($r['status'] !== 'rejected'): ?><div class="mr-actions"><a class="co-link" href="<?= e(route('single_product', ['slug' => $r['slug']])) ?>#write-review">Edit review</a><?php if ($r['status'] === 'approved'): ?><a class="co-link" href="<?= e(route('single_product', ['slug' => $r['slug']])) ?>#reviews">See it on the shop</a><?php endif; ?></div><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div></section>
