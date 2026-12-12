<?php
// home page, everything on it comes from the database
$pc = new ProductController(); $uid = current_user_id();
try {
    $featured = $pc->getFeatured(8); $limited = $pc->getLimitedEdition(4); $popular = $pc->getPopular(4);
    $cotw = (new FeaturedCookieController())->current(); $reviews = (new ReviewController())->latestApproved(3);
    $picks = []; $pickSet = 0; $pickSource = '';
    if ($uid) { [$picks, $pickSource] = (new RecommendationController())->forCustomer($uid, 4); if ($picks && $pickSource !== 'popular') { $pickSet = (new RecommendationController())->cachedSet($pickSource, $uid, visitor_id(), $picks); } else { $picks = []; } }
    $moods = (new FlavourFinderController())->topByFamily(3);
    $catC = new CategoryController(); $homeCats = $catC->all(true); $homeCatPics = $catC->previews();
    $dbError = false;
} catch (Throwable $ex) { log_error('Home page failed: ' . $ex->getMessage()); $featured = $limited = $popular = $reviews = $picks = $moods = $homeCats = $homeCatPics = []; $cotw = null; $dbError = true; }
// the video at the top (videos/ folder), if it's missing it shows the photo instead
$heroMp4 = media_url('videos/hero.mp4'); $heroWebm = media_url('videos/hero.webm');
$heroPoster = media_url('images/banners/hero-video-poster.jpg') ?? media_url('images/banners/hero.jpg');
$heroPhoto = media_url('images/banners/hero.jpg');
// cookies floating around the video and in the mini box (up to 9, no repeats)
$showcase = [];
if (!$dbError) { try { $more = $pc->search([], 1, 12)['items'] ?? []; } catch (Throwable $ex) { $more = []; } } else { $more = []; }
foreach (array_merge($popular, $featured, $limited, $more) as $p) { $showcase[$p['id']] = $p; if (count($showcase) >= 9) break; }
$showcase = array_values($showcase);
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow hero-in" style="--d:0ms">Baked fresh in Accra</p>
      <h1 class="hero-in" style="--d:80ms">Cookies worth<br>breaking in half.</h1>
      <p class="lead hero-in" style="--d:160ms">Gooey centres, golden edges, and a box you can build yourself.</p>
      <div class="hero-cta hero-in" style="--d:240ms"><a class="btn btn-primary" href="<?= e(route('all_products')) ?>">Shop now</a><a class="btn btn-ghost" href="<?= e(route('cookie_lab')) ?>">Build your box</a></div>
    </div>
    <?php if ($heroMp4 || $heroWebm || $heroPhoto): ?>
    <div class="hero-stage hero-in" style="--d:200ms" data-hero-stage>
      <figure class="hero-reel" data-tilt<?= $heroPoster ? ' style="background:var(--choc) url(\'' . e($heroPoster) . '\') center/cover"' : '' ?>>
        <?php if ($heroMp4 || $heroWebm): ?>
        <video class="hero-reel-media" autoplay muted loop playsinline preload="metadata" <?= $heroPoster ? 'poster="' . e($heroPoster) . '"' : '' ?> aria-label="Chocolate chip cookies rising in the oven" data-hero-video>
          <?php if ($heroWebm): ?><source src="<?= e($heroWebm) ?>" type="video/webm"><?php endif; ?>
          <?php if ($heroMp4): ?><source src="<?= e($heroMp4) ?>" type="video/mp4"><?php endif; ?>
        </video>
        <?php else: ?><img class="hero-reel-media" src="<?= e($heroPhoto) ?>" alt="Freshly baked chocolate chip cookies"><?php endif; ?>
        <span class="hero-reel-glare" aria-hidden="true"></span>
        <figcaption class="hero-reel-tag"><span class="dot" aria-hidden="true"></span> Fresh from the oven</figcaption>
        <?php if ($heroMp4 || $heroWebm): ?>
        <div class="hero-reel-controls">
          <button type="button" class="reel-btn reel-btn-icon" data-reel-toggle aria-label="Pause video" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="i-pause" d="M7 5h4v14H7zM13 5h4v14h-4z"/><path class="i-play" d="M8 5v14l11-7z"/></svg></button>
          <button type="button" class="reel-btn reel-btn-speed" data-reel-speed aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6v12l8.5-6zM12.5 6v12L21 12z"/></svg><span data-reel-speed-label>Hold to bake faster</span><span class="reel-hint" aria-hidden="true">Press &amp; hold</span></button>
        </div>
        <?php endif; ?>
      </figure>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($dbError): ?><section class="section"><div class="container"><p class="notice notice-error">We couldn't load our cookies right now. Please try again shortly.</p></div></section><?php else: ?>

<?php if ($cotw): $p = $cotw['product']; ?>
<section class="cotw-strip-wrap"><div class="container">
  <a class="cotw-strip reveal" href="<?= e(route('single_product', ['slug' => $p['slug']])) ?>">
    <img class="cotw-strip-img" src="<?= e(product_image($p['primary_image'])) ?>" alt="" width="72" height="72" data-fallback>
    <span class="cotw-strip-text">
      <span class="cotw-strip-tag"><?= e($cotw['title']) ?> &middot; until <?= e(date('j M', strtotime($cotw['ends_at']))) ?></span>
      <span class="cotw-strip-name"><?= e($p['name']) ?> <span class="cotw-strip-price"><?= e(format_money($p['price'])) ?></span></span>
      <span class="cotw-strip-desc"><?= e($cotw['promo_description'] ?: $p['short_description']) ?></span>
    </span>
    <span class="btn btn-primary btn-small cotw-strip-btn">Try it this week</span>
  </a>
</div></section>
<?php endif; ?>

<?php $homeCats = array_values(array_filter($homeCats, fn($c) => !empty($homeCatPics[(int) $c['id']]))); if ($homeCats): ?>
<section class="section section-tight"><div class="container">
  <div class="section-head reveal"><p class="eyebrow">Shop by category</p><h2>What are you craving?</h2></div>
  <div class="cat-tiles">
    <?php foreach ($homeCats as $i => $c): $pics = array_slice($homeCatPics[(int) $c['id']], 0, 3); $n = (int) $c['product_count']; ?>
      <a class="cat-tile reveal stagger" style="--i:<?= $i % 6 ?>" href="<?= e(route('all_products', ['category' => $c['slug']])) ?>">
        <span class="cat-tile-pics cat-tile-n<?= count($pics) ?>"><?php foreach ($pics as $k => $pp): ?><img src="<?= e(product_image($pp['primary_image'])) ?>" alt="" loading="lazy" style="--k:<?= $k ?>" data-fallback><?php endforeach; ?></span>
        <span class="cat-tile-text"><strong><?= e($c['name']) ?></strong><small><?= $n ?> cookie<?= $n === 1 ? '' : 's' ?></small></span>
        <span class="cat-tile-go" aria-hidden="true">&rarr;</span>
      </a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section"><div class="container">
  <div class="section-head reveal"><p class="eyebrow">Featured</p><h2>Fan favourites</h2></div>
  <?php if (!$featured): ?><p class="notice">No featured cookies yet. Import <code>database/seed_data.sql</code> or mark products as featured in the admin area.</p>
  <?php else: ?><div class="product-grid"><?php foreach ($featured as $i => $product): ?><div class="stagger" style="--i:<?= $i % 4 ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?></div><?php endif; ?>
</div></section>

<section class="section lab-promo"><div class="container promo-grid">
  <div class="reveal"><p class="eyebrow">The Cookie Lab</p><h2>Your box. Your flavours. Your arrangement.</h2><p class="lead-sm">Pick 4, 6, 9 or 12 cookies and drag each flavour into a real, live box. Watch it fill up, swap things around, and see your price update instantly.</p><a class="btn btn-primary" href="<?= e(route('cookie_lab')) ?>">Open The Cookie Lab</a></div>
  <?php if ($showcase): ?>
  <div class="promo-visual reveal" data-mini-lab>
    <div class="mini-sizes" role="group" aria-label="Preview box size">
      <?php foreach ([4, 6, 9] as $n): ?><button type="button" class="mini-size<?= $n === 4 ? ' is-active' : '' ?>" data-size="<?= $n ?>" aria-pressed="<?= $n === 4 ? 'true' : 'false' ?>"><?= $n ?></button><?php endforeach; ?>
    </div>
    <div class="mini-box-wrap" data-tilt>
      <div class="mini-lid" aria-hidden="true"><span>POOKIES</span></div>
      <div class="mini-box" data-size="4" data-mini-box>
        <?php for ($k = 0; $k < 9; $k++): $p = $showcase[$k % count($showcase)]; ?>
        <button type="button" class="mini-cookie" data-name="<?= e($p['name']) ?>" data-price="<?= e(format_money($p['price'])) ?>" aria-label="<?= e($p['name']) ?>, slot <?= $k + 1 ?>. Select, then select another cookie to swap."<?= $k >= 4 ? ' hidden' : '' ?>>
          <img src="<?= e(product_image($p['primary_image'])) ?>" alt="" draggable="false" data-fallback>
        </button>
        <?php endfor; ?>
      </div>
    </div>
    <p class="mini-caption" aria-live="polite" data-mini-caption>Tap the box to open it. Drag cookies to swap them around.</p>
    <button type="button" class="btn btn-outline btn-small" data-mini-shuffle>Shuffle</button>
  </div>
  <?php endif; ?>
</div></section>

<?php if ($popular): ?><section class="section"><div class="container">
  <div class="section-head reveal"><p class="eyebrow">Popular flavours</p><h2>What everyone's ordering</h2></div>
  <div class="product-grid"><?php foreach ($popular as $i => $product): ?><div class="stagger" style="--i:<?= $i ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?></div>
</div></section><?php endif; ?>

<section class="section section-pink"><div class="container promo-grid reverse">
  <div class="reveal"><p class="eyebrow">Flavour Finder &amp; Taste Profile</p><h2>Not sure what to try?</h2><p class="lead-sm">Answer a few quick questions and we'll match you with cookies you're likely to love &mdash; and tell you why. Your Taste Profile is saved to your account and keeps improving as you order.</p>
    <a class="btn btn-primary" href="<?= e(route('flavour_finder')) ?>">Find my flavour</a> <?php if ($uid): ?><a class="btn btn-outline" href="<?= e(route('my_taste_profile')) ?>">My Taste Profile</a><?php endif; ?></div>
  <div class="reveal">
    <?php if ($picks): ?><h3>Picked for you</h3><div class="mini-list"><?php foreach (array_slice($picks, 0, 3) as $r): $p = $r['product']; ?>
      <a class="mini-item" href="<?= e(route('single_product', ['slug' => $p['slug'], 'rs' => $pickSet])) ?>"><img src="<?= e(product_image($p['primary_image'])) ?>" alt="" width="64" height="64" data-fallback><span><strong><?= e($p['name']) ?></strong><small><?= e($r['reasons'][0] ?? '') ?></small></span></a><?php endforeach; ?></div>
    <?php elseif (array_filter($moods)): $moodLabels = ['chocolate' => 'Chocolatey', 'fruity' => 'Fruity', 'nutty' => 'Nutty', 'classic' => 'Classic']; ?>
    <div class="ff-quiz" data-ff-quiz>
      <p class="ff-quiz-q">Quick taste test: what are you in the mood for?</p>
      <div class="ff-moods" role="group" aria-label="Pick a mood">
        <?php foreach ($moodLabels as $key => $label): if (empty($moods[$key])) continue; ?>
        <button type="button" class="ff-mood ff-mood-<?= $key ?>" data-mood="<?= $key ?>" aria-pressed="false"><span class="ff-mood-dot" aria-hidden="true"></span><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="ff-match-stage" aria-live="polite">
        <div class="ff-match ff-match-empty" data-ff-empty>
          <div class="ff-match-img ff-mystery" aria-hidden="true">?</div>
          <div class="ff-match-body"><p class="ff-match-eyebrow">Your match</p><p class="ff-match-name">Pick a mood above</p><p class="ff-match-notes">We'll pull the cookie that fits it best from today's menu.</p></div>
        </div>
        <?php foreach ($moods as $key => $list): foreach ($list as $i => $p): ?>
        <a class="ff-match" href="<?= e(route('single_product', ['slug' => $p['slug']])) ?>" data-mood="<?= $key ?>" data-i="<?= $i ?>" hidden>
          <img class="ff-match-img" src="<?= e(product_image($p['primary_image'])) ?>" alt="" width="120" height="120" loading="lazy" data-fallback>
          <span class="ff-match-body"><span class="ff-match-eyebrow"><?= $i === 0 ? 'Your top match' : 'Also a great match' ?></span><span class="ff-match-name"><?= e($p['name']) ?></span><span class="ff-match-notes"><?= e($p['flavour_notes'] ?: $p['short_description']) ?></span><span class="ff-match-price"><?= e(format_money($p['price'])) ?> <span class="ff-match-go" aria-hidden="true">&rarr;</span></span></span>
        </a>
        <?php endforeach; endforeach; ?>
      </div>
      <div class="ff-quiz-actions">
        <button type="button" class="btn btn-outline btn-small" data-ff-another hidden>Show me another</button>
        <a class="btn btn-primary btn-small" href="<?= e(route('flavour_finder')) ?>" data-ff-full data-base="<?= e(route('flavour_finder')) ?>">Get my full match</a>
      </div>
    </div>
    <?php else: ?><ul class="steps-list"><li><strong>1.</strong> Tell us how you like your cookies</li><li><strong>2.</strong> Get matched, with reasons</li><li><strong>3.</strong> Save your Taste Profile</li></ul><?php endif; ?></div>
</div></section>

<?php if ($limited): ?><section class="section"><div class="container">
  <div class="section-head reveal"><p class="eyebrow">Seasonal &amp; limited edition</p><h2>Here for a short time</h2></div>
  <div class="product-grid"><?php foreach ($limited as $i => $product): ?><div class="stagger" style="--i:<?= $i ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?></div>
</div></section><?php endif; ?>

<section class="section gift-section"><div class="container promo-grid">
  <div class="reveal"><p class="eyebrow">Gifting</p><h2>Send something sweet</h2><p class="lead-sm">Build a custom box, add a personal message, pick the occasion and schedule delivery to a different address. We'll print your note on a card inside the box.</p><a class="btn btn-primary" href="<?= e(route('cookie_lab')) ?>">Build a gift box</a></div>
  <ul class="steps-list reveal"><li><strong>Choose</strong> a box size and flavours</li><li><strong>Add</strong> recipient, occasion &amp; message at checkout</li><li><strong>Schedule</strong> delivery at least 48 hours ahead</li></ul>
</div></section>

<?php if ($reviews): ?><section class="section section-pink"><div class="container">
  <div class="section-head reveal"><p class="eyebrow">Kind words</p><h2>Straight from our customers</h2></div>
  <div class="review-grid"><?php foreach ($reviews as $r): ?><blockquote class="review-card reveal"><div class="rating"><?= e(stars((float) $r['rating'])) ?></div><p data-readmore="4"><?= e($r['body']) ?></p><footer><?= e($r['author']) ?> &middot; <a class="review-card-link" href="<?= e(route('single_product', ['slug' => $r['slug']]) . '#review-' . (int) $r['id']) ?>"><?= e($r['product_name']) ?></a> &middot; verified purchase</footer></blockquote><?php endforeach; ?></div>
</div></section><?php endif; ?>

<section class="section"><div class="container narrow center reveal">
  <p class="eyebrow">Newsletter</p><h2>Fresh drops, first</h2><p class="muted">New flavours and limited bakes, straight to your inbox. No spam.</p>
  <form class="newsletter" action="<?= e(action_url('subscribe_newsletter_action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="return_to" value="<?= e(route('home')) ?>">
    <input type="email" name="email" required placeholder="you@example.com" aria-label="Email address" maxlength="190"><button class="btn btn-primary" type="submit">Subscribe</button></form>
</div></section>
<?php endif; ?>
<script src="<?= e(asset('js/home.js')) ?>" defer></script>
