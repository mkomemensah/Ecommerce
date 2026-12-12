<?php
// admin adds a new category (and can tick which products go in it)
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$r = (new CategoryController())->save($_POST, null);
if ($r['ok'] && !empty($_POST['product_ids'])) { (new CategoryController())->setProducts((int) $r['id'], (array) $_POST['product_ids']); }
if ($r['ok']) { admin_log('category_create', 'category', $r['id'], post_str('name', 120)); }
action_done($r['ok'], $r['ok'] ? 'Category created.' : implode(' ', $r['errors']), 'admin_categories');
