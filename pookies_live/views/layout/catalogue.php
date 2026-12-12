<?php
// the shop grid with filters (all products + search use this)
$products = new ProductController();
$cats = (new CategoryController())->all(true);
$diets = $products->dietaryOptionsInUse();
$f = [
    'q' => trim((string) ($_GET['q'] ?? '')), 'category' => (string) ($_GET['category'] ?? ''), 'flavour' => (string) ($_GET['flavour'] ?? ''),
    'diet' => (string) ($_GET['diet'] ?? ''), 'min' => $_GET['min'] ?? '', 'max' => $_GET['max'] ?? '', 'sort' => (string) ($_GET['sort'] ?? ''),
    'limited' => !empty($_GET['limited']),
];
$perPage = 12; $pageNo = max(1, (int) ($_GET['p'] ?? 1));
try { $res = $products->search($f, $pageNo, $perPage); } catch (Throwable $ex) { log_error('Catalogue: ' . $ex->getMessage()); $res = ['items' => [], 'total' => 0]; }
$pages = max(1, (int) ceil($res['total'] / $perPage));
// shop page with no search / filters shows a section for each category
$filtered = $f['q'] !== '' || $f['category'] !== '' || $f['flavour'] !== '' || $f['diet'] !== '' || $f['min'] !== '' || $f['max'] !== '' || $f['sort'] !== '' || $f['limited'];
$grouped = ($current_page ?? '') === 'all_products' && !$filtered && $pageNo === 1;
$groups = [];
if ($grouped) {
    foreach ($cats as $c) {
        try { $g = $products->search(['category' => $c['slug']], 1, 5); } catch (Throwable $ex) { continue; }
        if ($g['items']) { $groups[] = ['cat' => $c, 'items' => $g['items'], 'total' => (int) $g['total']]; }
    }
    if (!$groups) { $grouped = false; }
}
$activeCat = null; foreach ($cats as $c) { if ($c['slug'] === $f['category']) { $activeCat = $c; } }
$self = ['page' => $current_page];
$qs = fn(array $over = []) => APP_URL . '/index.php?' . http_build_query(array_filter(array_merge($self, $f, ['limited' => $f['limited'] ? 1 : ''], $over), fn($v) => $v !== '' && $v !== null && $v !== false));
?>
<section class="section-sm">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= e(route('home')) ?>">Home</a> / <span><?= e($catalogue_title) ?></span></nav>
    <h1 class="h-md"><?= $activeCat ? e($activeCat['name']) : e($catalogue_title) ?></h1>
    <?php if ($activeCat && $activeCat['description']): ?><p class="lead-sm cat-lead"><?= e($activeCat['description']) ?></p><?php endif; ?>
    <nav class="cat-tabs" aria-label="Categories">
      <a class="<?= $f['category'] === '' ? 'active' : '' ?>" href="<?= e($qs(['category' => '', 'p' => ''])) ?>">All cookies</a>
      <?php foreach ($cats as $c): ?><a class="<?= $f['category'] === $c['slug'] ? 'active' : '' ?>" href="<?= e($qs(['category' => $c['slug'], 'p' => ''])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </nav>
    <form class="filters shop-filters" method="get" action="<?= e(APP_URL . '/index.php') ?>">
      <input type="hidden" name="page" value="<?= e($current_page) ?>">
      <label class="shop-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search cookies, flavours..." maxlength="80" aria-label="Search"></label>
      <details class="shop-more" <?= ($f['flavour'] !== '' || $f['diet'] !== '' || $f['min'] !== '' || $f['max'] !== '' || $f['sort'] !== '' || $f['limited']) ? 'open' : '' ?>><summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>Filters</summary><div class="shop-more-body">
      <?php if ($f['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($f['category']) ?>"><?php endif; ?>
      <select name="flavour" aria-label="Flavour"><option value="">Any flavour</option>
        <?php foreach (['chocolate' => 'Chocolatey', 'fruity' => 'Fruity', 'nutty' => 'Nutty', 'classic' => 'Classic'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['flavour'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <?php if ($diets): ?><select name="diet" aria-label="Dietary"><option value="">Any diet</option>
        <?php foreach ($diets as $d): ?><option value="<?= e($d['slug']) ?>" <?= $f['diet'] === $d['slug'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
      <input type="number" name="min" value="<?= e($f['min']) ?>" placeholder="Min GHS" min="0" step="1" aria-label="Minimum price" class="narrow-input">
      <input type="number" name="max" value="<?= e($f['max']) ?>" placeholder="Max GHS" min="0" step="1" aria-label="Maximum price" class="narrow-input">
      <select name="sort" aria-label="Sort by">
        <?php foreach (['' => 'Featured', 'popular' => 'Most popular', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <label class="check inline"><input type="checkbox" name="limited" value="1" <?= $f['limited'] ? 'checked' : '' ?>> Limited edition</label>
      <button class="btn btn-primary btn-small" type="submit">Apply</button>
      <a class="btn btn-small btn-outline" href="<?= e(route($current_page)) ?>">Reset</a>
          </div></details>
    </form>
    <p class="muted"><?php if ($grouped): ?><?= (int) $res['total'] ?> cookies in <?= count($groups) ?> categories &middot; some cookies appear in more than one<?php else: ?><?= (int) $res['total'] ?> cookie<?= $res['total'] === 1 ? '' : 's' ?> found<?= $f['q'] !== '' ? ' for "' . e($f['q']) . '"' : '' ?><?php endif; ?></p>

    <?php if (!$res['items']): ?>
      <div class="empty-state"><h3>No cookies match your search</h3><p class="muted">Try fewer filters or a different word like "chocolate", "fruity" or "vegan".</p>
        <a class="btn btn-primary" href="<?= e(route('all_products')) ?>">See all cookies</a> <a class="btn btn-outline" href="<?= e(route('flavour_finder')) ?>">Try the Flavour Finder</a></div>
    <?php elseif ($grouped): ?>
      <?php foreach ($groups as $gi => $g): $c = $g['cat']; ?>
      <section class="cat-section" id="cat-<?= e($c['slug']) ?>">
        <a class="cat-banner reveal" href="<?= e($qs(['category' => $c['slug']])) ?>">
          <span class="cat-banner-pics" aria-hidden="true"><?php foreach (array_slice($g['items'], 0, 3) as $k => $pp): ?><img src="<?= e(product_image($pp['primary_image'])) ?>" alt="" loading="lazy" data-fallback><?php endforeach; ?></span>
          <span class="cat-banner-text">
            <span class="cat-story-kicker"><?= (int) $g['total'] ?> cookie<?= $g['total'] === 1 ? '' : 's' ?> &middot; baked fresh</span>
            <h2 class="cat-story-title"><?= e($c['name']) ?></h2>
            <?php if ($c['description']): ?><em><?= e($c['description']) ?></em><?php endif; ?>
          </span>
          <span class="cat-story-go"><?= $g['total'] > 4 ? 'See all ' . (int) $g['total'] : 'Shop ' . ($g['total'] === 1 ? 'it' : 'all') ?> &rarr;</span>
        </a>
        <div class="product-grid cat-row">
          <?php foreach (array_slice($g['items'], 0, 4) as $i => $product): ?><div class="stagger" style="--i:<?= $i ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?>
        </div>
      </section>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($res['items'] as $i => $product): ?><div class="stagger" style="--i:<?= $i % 4 ?>"><?php require BASE_PATH . '/views/layout/product_card.php'; ?></div><?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Pages">
        <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $pageNo ? 'active' : '' ?>" href="<?= e($qs(['p' => $i])) ?>"><?= $i ?></a><?php endfor; ?>
      </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
<?php // reviews strip on the shop page (only published ones from people who bought it)
if (($catalogue_title ?? '') === 'Shop all cookies'): $shopReviews = (new ReviewController())->latestApproved(8); if ($shopReviews): ?>
<section class="section-sm rs-strip-wrap"><div class="container">
  <div class="rs-strip-head"><div><p class="eyebrow">Verified reviews</p><h2 class="h-sm">What customers are saying</h2></div></div>
  <div class="rs-strip" tabindex="0" aria-label="Recent customer reviews">
    <?php foreach ($shopReviews as $r): ?>
      <a class="rs-tile" href="<?= e(route('single_product', ['slug' => $r['slug']])) ?>#reviews">
        <span class="rating"><?= e(stars((float) $r['rating'])) ?></span>
        <?php if ($r['title']): ?><strong class="rs-tile-title"><?= e($r['title']) ?></strong><?php endif; ?>
        <span class="rs-tile-text">&ldquo;<?= e(mb_strimwidth($r['body'], 0, 160, '...')) ?>&rdquo;</span>
        <span class="rs-tile-foot"><img src="<?= e(product_image($r['primary_image'])) ?>" alt="" width="36" height="36" data-fallback><span><b><?= e($r['author']) ?></b> on <?= e($r['product_name']) ?></span></span>
      </a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; endif; ?>
