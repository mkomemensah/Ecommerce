<?php
// admin: products list + add / edit form
require __DIR__ . '/_helpers.php';
$pc = new ProductController(); $edit = $_GET['edit'] ?? null;
if ($edit !== null):
    $isNew = $edit === 'new'; $p = $isNew ? [] : ($pc->getById((int) $edit) ?: null);
    if (!$isNew && !$p) { echo '<p class="notice notice-error">Product not found.</p>'; return; }
    $old = $_SESSION['old'] ?? []; unset($_SESSION['old']);
    $v = fn(string $k, $d = '') => e($old[$k] ?? ($p[$k] ?? $d));
    $cats = (new CategoryController())->all(); $brands = (new BrandController())->all(); $diets = $pc->allDietaryAttributes();
    $selCats = $isNew ? [] : $pc->getCategoryIds((int) $p['id']); $selDiet = []; if (!$isNew) { foreach ($pc->getDietary((int) $p['id'], true) as $d) { $selDiet[(int) $d['id']] = (int) $d['is_verified']; } }
    $images = $isNew ? [] : $pc->getImages((int) $p['id']); $types = explode(',', (string) ($p['chocolate_type'] ?? ''));
    $chk = fn(string $k, $d = 0) => !empty($old ? ($old[$k] ?? 0) : ($p[$k] ?? $d)) ? 'checked' : '';
?>
<div class="admin-head"><h1><?= $isNew ? 'New product' : 'Edit: ' . e($p['name']) ?></h1><p><a href="<?= e(route('admin_products')) ?>">&larr; All products</a></p></div>
<form action="<?= e(action_url($isNew ? 'add_product_action' : 'update_product_action')) ?>" method="post" enctype="multipart/form-data" class="admin-form"<?= $isNew ? '' : ' data-edit' ?>><?= csrf_field() ?><?php if (!$isNew): ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><?php endif; ?>
  <section class="panel"><h2>Basics</h2>
    <div class="form-row"><div class="form-group"><label>Name</label><input type="text" placeholder="e.g. Salted Caramel Crunch" name="name" required maxlength="160" value="<?= $v('name') ?>"></div><?php $skuMap = $pc->skuMap(); if (!$isNew) { unset($skuMap[strtoupper((string) $p['sku'])]); } $nextSku = ProductClass::nextSkuFrom(array_keys($skuMap), null); ?>
      <div class="form-group sku-field"><label for="sku-input">Cookie ID (SKU)</label><input type="text" id="sku-input" placeholder="e.g. <?= e($nextSku) ?>" name="sku" required maxlength="40" value="<?= $v('sku') ?>" autocomplete="off" spellcheck="false" data-sku-check aria-describedby="sku-msg">
        <div class="field-hint sku-msg" id="sku-msg" aria-live="polite"><?php if ($isNew): ?>Next free ID: <button type="button" class="sku-use" data-sku-use="<?= e($nextSku) ?>"><?= e($nextSku) ?></button><?php else: ?>Each cookie needs its own ID.<?php endif; ?></div>
        <script type="application/json" id="sku-data"><?= json_encode(['taken' => $skuMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script></div></div>
    <div class="form-group"><label>Description</label><textarea name="description" rows="4" maxlength="5000" placeholder="What makes this cookie special? The first sentence is used as the short line on shop cards."><?= $v('description') ?></textarea>
      <?php $sd = trim((string) ($old['short_description'] ?? $p['short_description'] ?? '')); $customLine = $sd !== '' && $sd !== ProductClass::cardLine('', (string) ($old['description'] ?? $p['description'] ?? '')) ? $sd : ''; ?>
      <details class="prod-tagline"><summary><?= $customLine !== '' ? 'Shop card line: <em>' . e($customLine) . '</em> (change)' : 'Use a different short line on shop cards (optional)' ?></summary>
        <input type="text" name="short_description" maxlength="120" placeholder="Leave blank to use the first sentence above" value="<?= e($customLine) ?>" aria-label="Short line for shop cards"></details></div>
    <div class="form-group"><label>Ingredients</label><textarea placeholder="e.g. Flour, butter, brown sugar, eggs, dark chocolate, sea salt" name="ingredients" rows="2" maxlength="2000"><?= $v('ingredients') ?></textarea></div>
    <div class="form-row"><div class="form-group"><label>Allergens</label><input type="text" placeholder="e.g. Wheat (gluten), milk, eggs, soy" name="allergens" maxlength="255" value="<?= $v('allergens') ?>"></div><div class="form-group"><label>Brand</label><select name="brand_id"><option value="">None</option><?php foreach ($brands as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (string) ($old['brand_id'] ?? $p['brand_id'] ?? '') === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div></div>
    <div class="form-row"><div class="form-group"><label>Flavour notes</label><input type="text" placeholder="e.g. Caramel, toffee, sea salt" name="flavour_notes" value="<?= $v('flavour_notes') ?>" maxlength="255"></div><div class="form-group"><label>Texture notes</label><input type="text" placeholder="e.g. Chewy centre, crisp edges" name="texture_notes" value="<?= $v('texture_notes') ?>" maxlength="255"></div></div></section>
  <?php $chosen = array_map('intval', $old['category_ids'] ?? $selCats); $catPics = (new CategoryController())->previews(); ?>
  <section class="panel prod-cats">
    <div class="panel-head"><div><h2>Shop categories</h2><p class="muted small">Where this cookie appears in the shop. Pick one or more.</p></div>
      <span class="chip" data-cat-count><?= count($chosen) ?> selected</span></div>
    <?php if (!$cats): ?><p class="muted">No categories yet. <a href="<?= e(route('admin_categories')) ?>">Create one</a>.</p><?php endif; ?>
    <div class="prod-cat-grid">
      <?php foreach ($cats as $c): $pics = array_slice($catPics[(int) $c['id']] ?? [], 0, 3); ?>
        <label class="prod-cat<?= $c['is_active'] ? '' : ' is-off' ?>">
          <input type="checkbox" name="category_ids[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $chosen, true) ? 'checked' : '' ?>>
          <span class="prod-cat-pics" aria-hidden="true"><?php if ($pics): foreach ($pics as $pp): ?><img src="<?= e(product_image($pp['primary_image'])) ?>" alt="" data-fallback><?php endforeach; else: ?><b>&#127850;</b><?php endif; ?></span>
          <span class="prod-cat-text"><strong><?= e($c['name']) ?></strong><small><?= (int) $c['product_count'] ?> cookie<?= (int) $c['product_count'] === 1 ? '' : 's' ?><?= $c['is_active'] ? '' : ' &middot; hidden' ?></small></span>
          <i class="prod-cat-tick" aria-hidden="true">&#10003;</i>
        </label>
      <?php endforeach; ?>
      <a class="prod-cat prod-cat-new" href="<?= e(route('admin_categories')) ?>" target="_blank" rel="noopener"><span class="prod-cat-pics"><b>+</b></span><span class="prod-cat-text"><strong>New category</strong><small>Opens in a new tab</small></span></a>
    </div>
  </section>
  <section class="panel"><h2>Price &amp; stock</h2>
    <div class="form-row"><div class="form-group"><label>Price (GHS)</label><input type="number" step="0.01" min="0.01" placeholder="e.g. 25.00" name="price" required value="<?= $v('price') ?>" max="10000"></div><div class="form-group"><label>Cookie Lab surcharge (GHS)</label><input type="number" step="0.01" min="0" placeholder="e.g. 2.00 (0 for none)" name="box_surcharge" value="<?= $v('box_surcharge', $isNew ? '' : '0') ?>" max="1000"></div></div>
    <div class="form-row"><div class="form-group"><label>Stock quantity</label><input type="number" min="0" placeholder="e.g. 40" name="stock_qty" value="<?= $v('stock_qty', $isNew ? '' : '0') ?>" max="100000" step="1"><div class="field-hint">Changing this records an inventory movement.</div></div><div class="form-group"><label>Low-stock threshold</label><input type="number" min="0" placeholder="e.g. 10" name="low_stock_threshold" value="<?= $v('low_stock_threshold', '10') ?>" max="10000" step="1"></div></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $isNew && !$old ? 'checked' : $chk('is_active') ?>> Active (visible in shop)</label>
    <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $chk('is_featured') ?>> Featured on homepage</label>
    <label class="check"><input type="checkbox" name="is_cookie_lab_eligible" value="1" <?= $isNew && !$old ? 'checked' : $chk('is_cookie_lab_eligible') ?>> Available in The Cookie Lab</label></section>
  <section class="panel"><h2>Limited edition</h2><label class="check"><input type="checkbox" name="is_limited_edition" value="1" <?= $chk('is_limited_edition') ?>> This is a limited-edition / seasonal product</label>
    <div class="form-row"><div class="form-group"><label>Available from</label><input type="datetime-local" name="limited_starts_at" data-pair="ltd" data-role="start" value="<?= e(!empty($p['limited_starts_at']) ? date('Y-m-d\TH:i', strtotime($p['limited_starts_at'])) : ($old['limited_starts_at'] ?? '')) ?>"></div>
      <div class="form-group"><label>Available until</label><input type="datetime-local" name="limited_ends_at" data-pair="ltd" data-role="end"<?= (empty($p['limited_ends_at']) || strtotime($p['limited_ends_at']) > time()) ? ' min="' . e(now_accra()->format('Y-m-d\TH:i')) . '"' : '' ?> value="<?= e(!empty($p['limited_ends_at']) ? date('Y-m-d\TH:i', strtotime($p['limited_ends_at'])) : ($old['limited_ends_at'] ?? '')) ?>"></div>
      <div class="form-group"><label>Run size (units)</label><input type="number" min="1" placeholder="e.g. 50 (blank = no cap)" name="limited_quantity" value="<?= $v('limited_quantity') ?>" max="100000" step="1"><div class="field-hint">Sold so far: <?= (int) ($p['limited_sold'] ?? 0) ?>. Sells out automatically.</div></div></div></section>
  <section class="panel"><h2>Dietary attributes</h2>
    <table class="data-table"><tr><th>Attribute</th><th>Applies</th><th>Verified (shown to customers)</th></tr><?php foreach ($diets as $d): $on = isset($selDiet[(int) $d['id']]); ?><tr><td><?= e($d['name']) ?></td><td><input type="checkbox" name="dietary_ids[]" value="<?= (int) $d['id'] ?>" <?= $on ? 'checked' : '' ?>></td><td><input type="checkbox" name="dietary_verified[]" value="<?= (int) $d['id'] ?>" <?= !empty($selDiet[(int) $d['id']]) ? 'checked' : '' ?>></td></tr><?php endforeach; ?></table>
    <p class="muted small">Only verified attributes appear on the site, in filters and in Flavour Finder. Verify against the real recipe first.</p></section>
  <section class="panel"><h2>Taste scores (used by the Flavour Finder)</h2><p class="muted small">0 = not at all, 5 = very strong.</p><div class="form-row score-row">
    <?php foreach (['chocolate_level' => 'Chocolate', 'fruity_level' => 'Fruity', 'nutty_level' => 'Nutty', 'classic_level' => 'Classic', 'sweetness_level' => 'Sweetness', 'richness_level' => 'Richness'] as $k => $l): ?><fieldset class="form-group score-pick"><legend><?= $l ?></legend><?php $cur = (int) ($old[$k] ?? $p[$k] ?? 0); ?><div class="score-opts"><?php for ($n = 0; $n <= 5; $n++): ?><label><input type="radio" name="<?= $k ?>" value="<?= $n ?>"<?= $cur === $n ? ' checked' : '' ?>><span><?= $n ?></span></label><?php endfor; ?></div></fieldset><?php endforeach; ?></div>
    <div class="form-row"><div class="form-group"><label>Texture</label><select name="texture"><?php foreach (['chewy', 'gooey', 'crispy', 'soft'] as $t): ?><option <?= ($old['texture'] ?? $p['texture'] ?? 'chewy') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Chocolate type</label><p><?php foreach (['milk', 'dark', 'white'] as $t): ?><label class="check inline"><input type="checkbox" name="chocolate_type[]" value="<?= $t ?>" <?= in_array($t, (array) ($old['chocolate_type'] ?? $types), true) ? 'checked' : '' ?>> <?= $t ?></label> <?php endforeach; ?></p></div></div></section>
  <section class="panel"><h2>Add an image</h2><div class="form-row"><div class="form-group"><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="field-hint">JPG, PNG or WebP, max 4 MB.</div></div><div class="form-group"><input type="text" name="image_alt" placeholder="Alt text (describe the photo)" data-fill-from="[name=name]" data-fill-template="{v} cookie" maxlength="160"></div></div></section>
  <button class="btn btn-primary" type="submit"><?= $isNew ? 'Create product' : 'Save changes' ?></button>
</form>
<?php if (!$isNew && $images): ?><section class="panel"><h2>Images</h2><div class="img-grid">
  <?php foreach ($images as $img): ?><div class="img-tile"><img src="<?= e(product_image($img['image_path'])) ?>" alt="<?= e($img['alt_text']) ?>" data-fallback><?= $img['is_primary'] ? '<span class="chip">Primary</span>' : '' ?>
    <div><?php if (!$img['is_primary']): ?><?= admin_form_open('product_image_action', ['op' => 'primary', 'product_id' => $p['id'], 'image_id' => $img['id']], 'style="display:inline"') ?><button class="link-btn">Make primary</button></form><?php endif; ?>
      <?= admin_form_open('product_image_action', ['op' => 'delete', 'product_id' => $p['id'], 'image_id' => $img['id']], 'style="display:inline" data-confirm="Remove this image?"') ?><button class="link-btn">Remove</button></form></div></div><?php endforeach; ?></div></section><?php endif; ?>
<?php else:
    $q = trim((string) ($_GET['q'] ?? '')); $pageNo = max(1, (int) ($_GET['p'] ?? 1)); $per = 48;
    $list = $pc->listAdmin($q, $per, ($pageNo - 1) * $per); $total = $pc->countAdmin($q); $binned = $pc->deleted();
?>
<?php
$maxStock = max(1, max(array_map(fn($x) => (int) $x['stock_qty'], $list ?: [['stock_qty' => 1]])));
$cnt = ['all' => count($list), 'low' => 0, 'featured' => 0, 'limited' => 0, 'hidden' => 0];
foreach ($list as $x) { if ((int) $x['stock_qty'] <= (int) $x['low_stock_threshold']) $cnt['low']++; if ($x['is_featured']) $cnt['featured']++; if ($x['is_limited_edition']) $cnt['limited']++; if (!$x['is_active']) $cnt['hidden']++; }
?>
<div class="admin-head"><div><h1>Products</h1><p><?= (int) $total ?> cookie<?= $total === 1 ? '' : 's' ?> &middot; change stock and switches right on the cards</p></div>
  <a class="btn btn-primary btn-small" href="<?= e(route('admin_products', ['edit' => 'new'])) ?>">+ New product</a></div>

<?php $addedId = (int) ($_GET['added'] ?? 0); $added = $addedId ? $pc->getById($addedId) : null;
if ($added): ?>
<div class="pc-added" role="status">
  <span class="pc-added-pic"><img src="<?= e(product_image($added['primary_image'] ?? null)) ?>" alt="" width="58" height="58" data-fallback></span>
  <div class="pc-added-text"><strong><?= e($added['name']) ?> was added</strong><span><?= $added['is_active'] ? 'It is live in the shop now.' : 'It is hidden from the shop until you switch "On sale" on.' ?></span></div>
  <div class="pc-added-actions">
    <?php if ($added['is_active']): ?><a class="btn btn-outline btn-small" href="<?= e(route('single_product', ['slug' => $added['slug']])) ?>" target="_blank" rel="noopener">View in shop</a><?php endif; ?>
    <a class="btn btn-outline btn-small" href="<?= e(route('admin_products', ['edit' => $addedId])) ?>">Edit</a>
    <a class="btn btn-primary btn-small" href="<?= e(route('admin_products', ['edit' => 'new'])) ?>">+ Add another</a>
  </div>
</div>
<?php endif; ?>
<div class="pc-bar" data-inv-url="<?= e(action_url('admin_inventory_action')) ?>" data-toggle-url="<?= e(action_url('admin_product_toggle_action')) ?>">
  <nav class="pc-tabs" aria-label="Filter products">
    <?php foreach (['all' => 'All', 'low' => 'Low stock', 'featured' => 'Featured', 'limited' => 'Limited', 'hidden' => 'Hidden'] as $k => $l): if ($k !== 'all' && !$cnt[$k]) continue; ?>
      <button type="button" class="<?= $k === 'all' ? 'active' : '' ?><?= $k === 'low' ? ' warn' : '' ?>" data-filter="<?= $k ?>"><?= $l ?> <span><?= $cnt[$k] ?></span></button>
    <?php endforeach; ?>
  </nav>
  <form method="get" action="<?= e(APP_URL . '/index.php') ?>" class="pc-search"><input type="hidden" name="page" value="admin_products">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/></svg>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or SKU" aria-label="Search products" data-live-search></form>
</div>

<div class="pc-grid">
<?php foreach ($list as $p):
  $qty = (int) $p['stock_qty']; $thr = (int) $p['low_stock_threshold'];
  $lvl = $qty <= 0 ? 'out' : ($qty <= $thr ? 'low' : 'ok');
  $tags = trim(($lvl !== 'ok' ? 'low ' : '') . ($p['is_featured'] ? 'featured ' : '') . ($p['is_limited_edition'] ? 'limited ' : '') . (!$p['is_active'] ? 'hidden' : '')); ?>
  <article class="pc-card<?= $p['is_active'] ? '' : ' is-hidden' ?><?= (int) $p['id'] === $addedId ? ' is-new' : '' ?>" data-id="<?= (int) $p['id'] ?>" data-tags="<?= e($tags) ?>" data-search="<?= e(mb_strtolower($p['name'] . ' ' . $p['sku'] . ' ' . $p['categories'])) ?>" data-stock="<?= $qty ?>" data-threshold="<?= $thr ?>" data-max="<?= $maxStock ?>">
    <a class="pc-photo" href="<?= e(route('admin_products', ['edit' => $p['id']])) ?>">
      <img src="<?= e(product_image($p['primary_image'])) ?>" alt="" loading="lazy" data-fallback>
      <span class="pc-ribbons"><?php if ($p['is_featured']): ?><span class="pc-rib pc-rib-feat" data-rib="featured">&#9733; Featured</span><?php endif; ?><?php if ($p['is_limited_edition']): ?><span class="pc-rib">Limited</span><?php endif; ?></span>
      <span class="pc-edit">Edit details &rarr;</span>
    </a>
    <div class="pc-body">
      <div class="pc-title"><h3><?= e($p['name']) ?></h3><strong class="pc-price"><?= e(format_money($p['price'])) ?></strong></div>
      <p class="pc-meta"><?= e($p['sku']) ?><?= $p['categories'] ? ' &middot; ' . e($p['categories']) : '' ?></p>

      <div class="pc-stock pc-<?= $lvl ?>">
        <div class="pc-stock-top"><span class="pc-stock-label">Stock</span><span class="pc-badge"><?= $lvl === 'out' ? 'Out of stock' : ($lvl === 'low' ? 'Low' : 'In stock') ?></span></div>
        <div class="pc-stock-row">
          <button type="button" class="pc-step" data-step="-1" aria-label="One less">&minus;</button>
          <span class="pc-qty"><b data-qty><?= $qty ?></b><em data-pending hidden></em></span>
          <button type="button" class="pc-step" data-step="1" aria-label="One more">+</button>
          <span class="pc-quick"><?php foreach ([6, 12] as $n): ?><button type="button" data-step="<?= $n ?>">+<?= $n ?></button><?php endforeach; ?></span>
        </div>
        <i class="pc-bar-track"><b data-bar style="width: <?= round(max(3, $qty / $maxStock * 100)) ?>%"></b><span class="pc-thr" style="left: <?= round(min(100, $thr / $maxStock * 100)) ?>%" title="Low-stock warning at <?= $thr ?>"></span></i>
        <div class="pc-save" hidden><button type="button" class="btn btn-small btn-primary" data-save>Update stock</button><button type="button" class="link-btn" data-cancel>Cancel</button></div>
      </div>

      <div class="pc-switches">
        <label class="pc-switch"><input type="checkbox" data-toggle="is_active" <?= $p['is_active'] ? 'checked' : '' ?>><span></span>On sale</label>
        <label class="pc-switch"><input type="checkbox" data-toggle="is_featured" <?= $p['is_featured'] ? 'checked' : '' ?>><span></span>&#9733; Featured</label>
        <?= admin_form_open('delete_product_action', ['id' => $p['id']], 'class="pc-del" data-confirm="Delete this cookie? It comes off the shop and out of carts. Past orders and receipts stay as they are, and you can restore it later." data-confirm-ok="Delete" data-confirm-collapse=".pc-card[data-id=&quot;' . (int) $p['id'] . '&quot;]"') ?><button class="link-btn" title="Delete product" aria-label="Delete <?= e($p['name']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button></form>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<p class="pc-none muted" hidden>No products match.</p>
<?php if (!$list): ?><div class="panel"><p class="chart-empty">No products found.</p></div><?php endif; ?>
<?= pager($total, $per, $pageNo, 'admin_products', $q ? ['q' => $q] : []) ?>
<?php if ($binned): ?>
<details class="add-panel mt"><summary>Recently deleted cookies (<?= count($binned) ?>)</summary><div class="add-panel-body">
  <p class="muted small">these are off the shop but kept, so old orders and receipts still show them. restoring brings one back switched off</p>
  <div class="table-scroll"><table class="data-table"><tr><th></th><th>Cookie</th><th>ID</th><th>Price</th><th>Deleted</th><th></th></tr>
  <?php foreach ($binned as $b): ?><tr><td><img src="<?= e(product_image($b['primary_image'])) ?>" alt="" width="36" height="36" style="border-radius:50%;object-fit:cover" data-fallback></td><td><?= e($b['name']) ?></td><td><?= e($b['sku']) ?></td><td><?= e(format_money($b['price'])) ?></td><td><?= e(date('j M Y, H:i', strtotime($b['deleted_at']))) ?></td>
    <td><?= admin_form_open('delete_product_action', ['id' => $b['id'], 'op' => 'restore'], 'class="inline-form"') ?><button class="btn btn-small btn-outline">Restore</button></form></td></tr><?php endforeach; ?>
  </table></div></div></details>
<?php endif; ?>
<?php endif; ?>
<script src="<?= e(asset('js/admin_products.js')) ?>" defer></script>
<?php if (!empty($addedId)): ?>
<script<?= nonce_attr() ?>>
/* scroll to the cookie just added and clean up the url so refreshing doesn't show the banner again */
(function () {
  var card = document.querySelector('.pc-card.is-new');
  if (card) setTimeout(function () { card.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 350);
  if (history.replaceState) { var u = new URL(location.href); u.searchParams.delete('added'); history.replaceState(null, '', u); }
})();
</script>
<?php endif; ?>
