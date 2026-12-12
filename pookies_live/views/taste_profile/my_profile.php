<?php
// their taste profile
$uid = current_user_id();
$tp = new TasteProfileController(); $rec = new RecommendationController();
$profile = $tp->getProfile($uid);
// key => [label, answer labels, how full the meter is (1-3) or null]
$prefLabels = [
    'flavour'        => ['Favourite flavours', ['chocolate' => 'Chocolatey', 'fruity' => 'Fruity', 'nutty' => 'Nutty', 'classic' => 'Classic', 'mix' => 'A bit of everything'], null],
    'sweetness'      => ['Sweetness', ['low' => 'Not too sweet', 'medium' => 'Moderately sweet', 'high' => 'Very sweet'], ['low' => 1, 'medium' => 2, 'high' => 3]],
    'chocolate_pref' => ['Chocolate', ['love' => 'Loves chocolate', 'little' => 'A little chocolate', 'none' => 'Not a chocolate fan'], ['none' => 0, 'little' => 2, 'love' => 3]],
    'chocolate_type' => ['Chocolate type', ['milk' => 'Milk', 'dark' => 'Dark', 'white' => 'White', 'any' => 'No preference'], null],
    'richness'       => ['Richness', ['light' => 'Light', 'medium' => 'Moderately rich', 'rich' => 'Very rich'], ['light' => 1, 'medium' => 2, 'rich' => 3]],
    'texture'        => ['Texture', ['soft' => 'Soft', 'chewy' => 'Chewy', 'crunchy' => 'Crunchy', 'crispy' => 'Crunchy', 'mix' => 'A mixture', 'gooey' => 'Gooey'], null],
    'dietary'        => ['Dietary needs', ['none' => 'No restrictions'], null],
    'occasion'       => ['Usually for', ['treat' => 'A treat for me', 'sharing' => 'Sharing', 'gift' => 'Gifts'], null],
];
$prefValue = fn(string $k, string $v): string => $prefLabels[$k][1][$v] ?? ucfirst(str_replace(['-', '_'], ' ', $v));
[$picks, $source] = $rec->forCustomer($uid, 3);
$setId = $picks ? $rec->cachedSet($source, $uid, visitor_id(), $picks) : 0;
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main tp-page">
    <?php if (!$profile): ?>
      <div class="tp-hero tp-hero-empty">
        <div class="tp-hero-text">
          <p class="eyebrow">My Taste Profile</p>
          <h1 class="tp-name">Let's get to know your taste</h1>
          <p class="lead-sm">Answer a few quick questions and we'll build your profile and match you with cookies you'll love. It takes under a minute.</p>
          <a class="btn btn-primary" href="<?= e(route('flavour_finder')) ?>">Take the Flavour Finder</a>
        </div>
      </div>
    <?php else: ?>
      <div class="tp-hero">
        <div class="tp-hero-text">
          <p class="eyebrow">My Taste Profile</p>
          <h1 class="tp-name"><?= e($profile['profile_name']) ?></h1>
          <p class="lead-sm"><?= e($profile['summary']) ?></p>
          <div class="tp-hero-actions">
            <?php if ($picks): ?><a class="btn btn-primary btn-small" href="#tp-picks">See my picks</a><?php endif; ?>
            <a class="btn btn-outline btn-small" href="<?= e(route('flavour_finder')) ?>">Retake the quiz</a>
          </div>
        </div>
        <?php if ($picks): ?>
        <div class="tp-hero-cookies" aria-hidden="true">
          <?php foreach (array_slice($picks, 0, 3) as $i => $r): ?><img src="<?= e(product_image($r['product']['primary_image'])) ?>" alt="" class="tp-c tp-c-<?= $i + 1 ?>" data-fallback><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="tp-block">
        <div class="tp-block-head"><h2 class="h-sm">What you told us</h2><p class="muted small">From your Flavour Finder answers</p></div>
        <?php if (!$profile['explicit']): ?><p class="muted">You haven't answered the questionnaire yet.</p>
        <?php else: ?>
        <div class="tp-grid">
          <?php foreach ($prefLabels as $k => [$title, , $levels]): if (empty($profile['explicit'][$k])) continue;
            $vals = array_column($profile['explicit'][$k], 'pref_value'); $v = $vals[0]; ?>
            <div class="tp-tile tp-<?= e($k) ?>">
              <span class="tp-tile-label"><?= e($title) ?></span>
              <span class="tp-tile-value"><?= e(implode(', ', array_map(fn($x) => $prefValue($k, $x), $vals))) ?></span>
              <?php if ($levels && isset($levels[$v])): ?>
                <span class="tp-meter" aria-hidden="true"><?php for ($n = 1; $n <= 3; $n++): ?><i class="<?= $n <= $levels[$v] ? 'on' : '' ?>"></i><?php endfor; ?></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="tp-block">
        <div class="tp-block-head"><h2 class="h-sm">What your orders say</h2><p class="muted small">Learned from your paid orders &middot; recent orders count a little more</p></div>
        <?php if (!$profile['inferred']): ?>
          <div class="tp-note"><strong>Nothing here yet.</strong> Once you've completed an order, we'll show the patterns we notice in what you actually buy, and your picks will get even more personal.</div>
        <?php else: ?>
          <div class="tp-bars">
            <?php foreach ($profile['inferred'] as $k => $rows): foreach ($rows as $r): $w = max(4, min(100, (int) $r['weight'])); ?>
              <div class="tp-bar">
                <span class="tp-bar-label"><span class="muted small"><?= e($prefLabels[$k][0] ?? ucfirst($k)) ?></span> <?= e($prefValue($k, $r['pref_value'])) ?></span>
                <span class="tp-bar-track"><span class="tp-bar-fill" style="width: <?= $w ?>%"></span></span>
                <span class="tp-bar-pct"><?= (int) $r['weight'] ?>%</span>
              </div>
            <?php endforeach; endforeach; ?>
          </div>
          <p class="muted small">Last updated <?= e(date('j M Y', strtotime($profile['last_inferred_at']))) ?>.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($picks): ?>
      <div class="tp-block" id="tp-picks">
        <div class="tp-block-head"><h2 class="h-sm">Picked for you</h2><p class="muted small">And exactly why we think you'll like them</p></div>
        <div class="product-grid rec-grid">
          <?php foreach ($picks as $i => $r): $product = $r['product']; $rec_set = $setId; ?>
            <div><?php require BASE_PATH . '/views/layout/product_card.php'; ?><div class="rec-why"><span class="match-pill"><?= (int) $r['percent'] ?>% match</span><div class="rec-reasons" data-readmore="2"><?php foreach ($r['reasons'] as $reason): ?><p><?= e($reason) ?></p><?php endforeach; ?></div></div></div>
          <?php endforeach; ?>
        </div>
        <?php if (count($picks) === 1 && !empty($profile['explicit']['dietary']) && $profile['explicit']['dietary'][0]['pref_value'] !== 'none'): ?>
          <p class="muted small tp-diet-note">Only one cookie matches your dietary needs right now. We only recommend cookies that are safe for you.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div></section>
