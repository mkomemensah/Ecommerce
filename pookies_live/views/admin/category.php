<?php
// admin: categories and brands
require __DIR__ . '/_helpers.php';
$catC = new CategoryController(); $brC = new BrandController();
$cats = $catC->all(); $brands = $brC->all();
$catPics = $catC->previews(); $brPics = $brC->previews();
$catProducts = $catC->productIdsByCategory();
$binCats = $catC->deleted(); $binBrands = $brC->deleted();
// came back from a delete that needs the cookies moved first
$moveCat = isset($_GET['move']) ? $catC->find((int) $_GET['move']) : null;
$moveOrphans = $moveCat ? $catC->onlyHere((int) $moveCat['id']) : [];
$allProducts = db_class::connect()->query('SELECT id, name, primary_image, is_active FROM pookies_products WHERE deleted_at IS NULL ORDER BY name')->fetchAll();
$totalProducts = (int) db_class::connect()->query('SELECT COUNT(*) FROM pookies_products WHERE deleted_at IS NULL')->fetchColumn();

// one card you can edit (category or brand), it's a normal form so it works without js too
$card = function (string $kind, array $row, array $pics, bool $sortable) use ($totalProducts, $catProducts, $allProducts): string {
    $id = (int) $row['id'];
    $action = $kind === 'category' ? 'update_category_action' : 'update_brand_action';
    $del = $kind === 'category' ? 'delete_category_action' : 'delete_brand_action';
    $n = (int) $row['product_count'];
    $share = $totalProducts ? round($n / $totalProducts * 100) : 0;
    ob_start(); ?>
  <article class="cb-card<?= $row['is_active'] ? '' : ' is-off' ?>" data-id="<?= $id ?>" <?= $sortable ? 'draggable="true"' : '' ?>>
    <div class="cb-cover">
      <?php if ($pics): ?>
        <span class="cb-collage cb-n<?= min(4, count($pics)) ?>"><?php foreach (array_slice($pics, 0, 4) as $p): ?><img src="<?= e(product_image($p['primary_image'])) ?>" alt="" title="<?= e($p['name']) ?>" loading="lazy" data-fallback><?php endforeach; ?></span>
      <?php else: ?><span class="cb-empty-cover" aria-hidden="true">&#127850;</span><?php endif; ?>
      <?php if ($sortable): ?><span class="cb-grip" title="Drag to reorder" aria-hidden="true">&#8942;&#8942;</span><?php endif; ?>
      <span class="cb-count"><?= $n ?> cookie<?= $n === 1 ? '' : 's' ?></span>
    </div>
    <?= admin_form_open($action, ['id' => $id] + ($sortable ? ['sort_order' => (int) $row['sort_order']] : []), 'class="cb-form"') ?>
      <input class="cb-name" type="text" placeholder="e.g. Holiday Specials" name="name" value="<?= e($row['name']) ?>" required maxlength="120" aria-label="Name">
      <textarea class="cb-desc" name="description" rows="2" maxlength="255" placeholder="Add a short description&hellip;" aria-label="Description"><?= e($row['description']) ?></textarea>
      <span class="cb-share" title="<?= $share ?>% of all products"><i><b style="width: <?= max(2, $share) ?>%"></b></i><small><?= $share ?>% of the range</small></span>
      <div class="cb-foot">
        <label class="pc-switch"><input type="checkbox" name="is_active" value="1" <?= $row['is_active'] ? 'checked' : '' ?> data-autosave><span></span><em><?= $row['is_active'] ? 'Visible' : 'Hidden' ?></em></label>
        <button class="btn btn-small btn-primary cb-save">Save</button>
      </div>
    </form>
    <div class="cb-actions">
      <?php if ($kind === 'category'): ?><button type="button" class="cb-btn cb-btn-add" data-open-edit="<?= $kind . $id ?>" data-focus-picks><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Add or remove cookies</button><?php endif; ?>
      <button type="button" class="cb-btn cb-btn-edit" data-open-edit="<?= $kind . $id ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>Edit</button>
      <?= admin_form_open($del, ['id' => $id], 'class="cb-del" data-confirm="' . ($kind === 'category'
          ? 'Delete the &quot;' . e($row['name']) . '&quot; category? ' . ((int) $row['only_here'] ? (int) $row['only_here'] . ' cookie' . ((int) $row['only_here'] === 1 ? ' is' : 's are') . ' only in this category, you&#039;ll choose where to move ' . ((int) $row['only_here'] === 1 ? 'it' : 'them') . ' next.' : 'Its cookies stay in the shop, they just lose this label.') . ' You can restore it later.'
          : 'Delete the &quot;' . e($row['name']) . '&quot; brand? Its cookies stay on sale without a brand. You can restore it later.') . '" data-confirm-ok="Delete"' . (($kind === 'category' && (int) $row['only_here']) ? '' : ' data-confirm-collapse=".cb-card[data-id=&quot;' . $id . '&quot;]"')) ?><button class="cb-btn cb-btn-del" aria-label="Delete <?= e($row['name']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Delete</button></form>
    </div>

    <dialog class="cb-dialog" id="edit-<?= $kind . $id ?>" aria-labelledby="edit-title-<?= $kind . $id ?>">
      <?= admin_form_open($kind === 'category' ? 'update_category_action' : 'update_brand_action', ['id' => $id, 'return_to' => route('admin_categories')] + ($kind === 'category' ? ['sort_order' => (int) $row['sort_order'], 'products_sent' => 1] : []), 'class="cb-dialog-form" data-plain') ?>
        <div class="cb-dialog-head"><h2 id="edit-title-<?= $kind . $id ?>">Edit <?= $kind ?></h2><button type="button" class="cb-x" data-close aria-label="Close">&times;</button></div>
        <label class="cb-field"><span>Name</span><input type="text" placeholder="e.g. Holiday Specials" name="name" value="<?= e($row['name']) ?>" required maxlength="120"></label>
        <label class="cb-field"><span>Description <small>shown in the shop</small></span><textarea placeholder="e.g. Festive flavours, baked for the season." name="description" rows="2" maxlength="255"><?= e($row['description']) ?></textarea></label>
        <label class="pc-switch cb-vis"><input type="checkbox" name="is_active" value="1" <?= $row['is_active'] ? 'checked' : '' ?>><span></span>Visible in the shop filters</label>
        <?php if ($kind === 'category'): $mine = $catProducts[$id] ?? []; ?>
          <div class="cb-field" data-picks-field><span>Cookies in this category <small data-pick-count><?= count($mine) ?> selected</small></span>
            <div class="cb-picks">
              <?php foreach ($allProducts as $p): ?>
                <label class="cb-pick<?= $p['is_active'] ? '' : ' is-off' ?>"><input type="checkbox" name="product_ids[]" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $mine, true) ? 'checked' : '' ?>>
                  <img src="<?= e(product_image($p['primary_image'])) ?>" alt="" data-fallback><span><?= e($p['name']) ?></span><i aria-hidden="true">&#10003;</i></label>
              <?php endforeach; ?>
            </div></div>
        <?php else: ?><p class="muted small">To move a cookie into this brand, open the cookie under Products and choose the brand there.</p><?php endif; ?>
        <div class="cb-dialog-foot"><button type="button" class="btn btn-outline btn-small" data-close>Cancel</button><button class="btn btn-primary btn-small">Save changes</button></div>
      </form>
    </dialog>
  </article>
<?php return (string) ob_get_clean();
};
?>
<div class="admin-head"><div><h1>Categories &amp; brands</h1><p>How cookies are grouped in the shop filters. Use <strong>Edit</strong> on a card to rename it or choose its cookies.</p></div></div>

<?php if ($moveCat && $moveOrphans): ?>
<section class="panel cb-move">
  <h2>Move <?= count($moveOrphans) ?> cookie<?= count($moveOrphans) === 1 ? '' : 's' ?> before deleting "<?= e($moveCat['name']) ?>"</h2>
  <p class="muted small">These are only in this category, so they'd drop out of the shop sections: <strong><?= e(implode(', ', array_column($moveOrphans, 'name'))) ?></strong></p>
  <?= admin_form_open('delete_category_action', ['id' => $moveCat['id']], 'class="cb-move-form" data-confirm="Move them and delete &quot;' . e($moveCat['name']) . '&quot;?" data-confirm-ok="Move and delete"') ?>
    <label>Move them to <select name="move_to" required><option value="">Choose a category&hellip;</option>
      <?php foreach ($cats as $c): if ((int) $c['id'] === (int) $moveCat['id']) continue; ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <button class="btn btn-small btn-delete">Move and delete</button> <a class="link-btn" href="<?= e(route('admin_categories')) ?>">Cancel</a>
  </form>
</section>
<?php endif; ?>

<div class="cb-stats">
  <span><b><?= count($cats) ?></b> categories</span>
  <span><b><?= count(array_filter($cats, fn($c) => $c['is_active'])) ?></b> visible</span>
  <span><b><?= count($brands) ?></b> brands</span>
  <span><b><?= $totalProducts ?></b> products</span>
</div>

<section class="cb-section" data-kind="category" data-update-url="<?= e(action_url('update_category_action')) ?>">
  <div class="cb-head"><h2>Categories</h2><span class="muted small">Drag cards to change the order they appear in the shop</span></div>
  <div class="cb-grid" data-sortable>
    <?php foreach ($cats as $c) { echo $card('category', $c, $catPics[(int) $c['id']] ?? [], true); } ?>
    <details class="cb-card cb-add">
      <summary><span class="add-plus" aria-hidden="true">+</span><strong>New category</strong><small>e.g. Gluten-free, Seasonal</small></summary>
      <?= admin_form_open('add_category_action', ['sort_order' => count($cats) + 1, 'is_active' => 1], 'class="cb-add-form"') ?>
        <input type="text" name="name" placeholder="Category name" required maxlength="120">
        <textarea name="description" rows="2" maxlength="255" placeholder="Short description (optional)"></textarea>
        <div class="cb-field" data-picks-field><span>Cookies to include <small data-pick-count>0 selected</small></span>
          <div class="cb-picks cb-picks-sm">
            <?php foreach ($allProducts as $p): ?><label class="cb-pick<?= $p['is_active'] ? '' : ' is-off' ?>"><input type="checkbox" name="product_ids[]" value="<?= (int) $p['id'] ?>"><img src="<?= e(product_image($p['primary_image'])) ?>" alt="" data-fallback><span><?= e($p['name']) ?></span><i aria-hidden="true">&#10003;</i></label><?php endforeach; ?>
          </div></div>
        <button class="btn btn-small btn-primary">Add category</button></form>
    </details>
  </div>
</section>

<section class="cb-section" data-kind="brand">
  <div class="cb-head"><h2>Brands</h2><span class="muted small">Product lines, e.g. everyday range vs small-batch</span></div>
  <div class="cb-grid">
    <?php foreach ($brands as $b) { echo $card('brand', $b, $brPics[(int) $b['id']] ?? [], false); } ?>
    <details class="cb-card cb-add">
      <summary><span class="add-plus" aria-hidden="true">+</span><strong>New brand</strong><small>e.g. Pookies Holiday</small></summary>
      <?= admin_form_open('add_brand_action', ['is_active' => 1], 'class="cb-add-form"') ?>
        <input type="text" name="name" placeholder="Brand name" required maxlength="120">
        <textarea name="description" rows="2" maxlength="255" placeholder="Short description (optional)"></textarea>
        <button class="btn btn-small btn-primary">Add brand</button></form>
    </details>
  </div>
</section>
<?php if ($binCats || $binBrands): ?>
<details class="add-panel mt"><summary>Recently deleted (<?= count($binCats) + count($binBrands) ?>)</summary><div class="add-panel-body">
  <p class="muted small">deleted categories and brands are hidden everywhere but kept, so you can bring them back with their cookies</p>
  <div class="table-scroll"><table class="data-table"><tr><th>Name</th><th>Type</th><th>Cookies</th><th>Deleted</th><th></th></tr>
  <?php foreach ([['category', $binCats, 'delete_category_action'], ['brand', $binBrands, 'delete_brand_action']] as [$kind, $rows, $act]): foreach ($rows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><?= $kind === 'category' ? 'Category' : 'Brand' ?></td><td><?= (int) $r['product_count'] ?></td><td><?= e(date('j M Y, H:i', strtotime($r['deleted_at']))) ?></td>
      <td><?= admin_form_open($act, ['id' => $r['id'], 'op' => 'restore'], 'class="inline-form"') ?><button class="btn btn-small btn-outline">Restore</button></form></td></tr>
  <?php endforeach; endforeach; ?>
  </table></div></div></details>
<?php endif; ?>
<script src="<?= e(asset('js/admin_categories.js')) ?>" defer></script>
