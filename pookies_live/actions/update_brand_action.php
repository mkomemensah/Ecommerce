<?php
// admin edits a brand
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$id = post_int('id');
$r = (new BrandController())->save($_POST, $id);
if ($r['ok']) { admin_log('brand_update', 'brand', $id); }
action_done($r['ok'], $r['ok'] ? 'Brand updated.' : implode(' ', $r['errors']), 'admin_categories');
