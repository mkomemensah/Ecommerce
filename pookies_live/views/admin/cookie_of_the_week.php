<?php
// admin: schedule the cookie of the week
require __DIR__ . '/_helpers.php';
$fc = new FeaturedCookieController(); $list = $fc->all(); $products = array_values(array_filter((new ProductController())->listAdmin('', 200, 0), fn($p) => $p['is_active'] || (int) $p['id'] === (int) ($_GET['edit'] ?? 0)));
$editId = (int) ($_GET['edit'] ?? 0); $edit = $editId ? $fc->find($editId) : null; $current = $fc->current();
$dt = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
?>
<div class="admin-head"><h1>Cookie of the Week</h1><p class="muted">Schedule a featured cookie. The homepage shows whichever feature is active right now.</p></div>
<p class="notice">Currently live: <?= $current ? '<strong>' . e($current['product']['name']) . '</strong> until ' . e(date('D j M, g:i A', strtotime($current['ends_at']))) . (!empty($current['is_auto']) ? ' <span class="chip">Automatic weekly pick</span> Schedule a feature below to choose it yourself.' : '') : 'nothing - the homepage section is hidden.' ?></p>
<section class="panel"><h2><?= $edit ? 'Edit feature' : 'Schedule a feature' ?></h2>
  <?= admin_form_open('admin_featured_action', $edit ? ['id' => $edit['id']] : [], $edit ? 'data-edit' : '') ?>
    <div class="form-row"><div class="form-group"><label>Product</label><select name="product_id" required><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($edit['product_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Title</label><input type="text" placeholder="e.g. Cookie of the Week" name="title" value="<?= e($edit['title'] ?? 'Cookie of the Week') ?>" maxlength="160"></div></div>
    <div class="form-row"><div class="form-group"><label>Starts</label><input type="datetime-local" name="starts_at" required data-pair="cotw" data-role="start"<?= $edit ? '' : ' min="' . e(now_accra()->format('Y-m-d\TH:i')) . '"' ?> value="<?= e($dt($edit['starts_at'] ?? now_accra()->format('Y-m-d H:i:s'))) ?>"></div><div class="form-group"><label>Ends</label><input type="datetime-local" name="ends_at" required data-pair="cotw" data-role="end" min="<?= e(now_accra()->format('Y-m-d\TH:i')) ?>" value="<?= e($dt($edit['ends_at'] ?? now_accra()->modify('+7 days')->format('Y-m-d H:i:s'))) ?>"></div></div>
    <div class="form-group"><label>Promotional description</label><textarea placeholder="e.g. This week only: our gooey salted caramel, baked fresh every morning." name="promo_description" rows="3" maxlength="500"><?= e($edit['promo_description'] ?? '') ?></textarea></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Active</label>
    <button class="btn btn-primary btn-small mt-sm"><?= $edit ? 'Save changes' : 'Schedule' ?></button> <?php if ($edit): ?><a class="btn btn-outline btn-small" href="<?= e(route('admin_featured')) ?>">Cancel</a><?php endif; ?></form></section>
<section class="panel"><h2>All features</h2><table class="data-table"><tr><th>Product</th><th>Title</th><th>Starts</th><th>Ends</th><th>State</th><th></th></tr>
  <?php foreach ($list as $f): ?><tr><td><?= e($f['product_name']) ?></td><td><?= e($f['title']) ?></td><td><?= e(date('j M Y, g:i A', strtotime($f['starts_at']))) ?></td><td><?= e(date('j M Y, g:i A', strtotime($f['ends_at']))) ?></td><td><span class="chip chip-<?= $f['state'] === 'live' ? 'ok' : 'muted' ?>"><?= e($f['state']) ?></span></td>
    <td class="nowrap"><a href="<?= e(route('admin_featured', ['edit' => $f['id']])) ?>">Edit</a> <?= admin_form_open('admin_featured_action', ['id' => $f['id'], 'op' => 'delete'], 'style="display:inline" data-confirm="Remove this feature?"') ?><button class="link-btn">Delete</button></form></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="muted">Nothing scheduled.</td></tr><?php endif; ?></table></section>
