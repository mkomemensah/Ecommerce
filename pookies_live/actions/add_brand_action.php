<?php
// admin adds a new brand
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$r = (new BrandController())->save($_POST, null);
if ($r['ok']) { admin_log('brand_create', 'brand', $r['id'], post_str('name', 120)); }
action_done($r['ok'], $r['ok'] ? 'Brand created.' : implode(' ', $r['errors']), 'admin_categories');
