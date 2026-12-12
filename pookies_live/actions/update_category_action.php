<?php
// admin edits a category and its products
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$id = post_int('id');
$r = (new CategoryController())->save($_POST, $id);
if ($r['ok'] && !empty($_POST['products_sent'])) {
    (new CategoryController())->setProducts($id, (array) ($_POST['product_ids'] ?? []));
}
if ($r['ok']) { admin_log('category_update', 'category', $id); }
action_done($r['ok'], $r['ok'] ? 'Category updated.' : implode(' ', $r['errors']), 'admin_categories');
