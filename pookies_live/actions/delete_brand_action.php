<?php
// admin deletes (safely) or restores a brand
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$id = post_int('id'); $bc = new BrandController();
if (post_str('op', 10) === 'restore') {
    $ok = $bc->restore($id); if ($ok) { admin_log('brand_restore', 'brand', $id); }
    action_done($ok, $ok ? 'Brand restored, its cookies show it again.' : 'Couldn\'t restore it, another brand already has that name.', 'admin_categories');
}
$ok = $bc->delete($id);
if ($ok) { admin_log('brand_delete', 'brand', $id); }
action_done($ok, $ok ? 'Brand deleted. Its cookies stay on sale without a brand. You can bring it back from Recently deleted.' : 'That brand was already deleted.', 'admin_categories');
