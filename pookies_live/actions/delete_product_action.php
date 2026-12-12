<?php
// admin deletes (safely) or restores a cookie
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_products');
$id = post_int('id'); $pc = new ProductController();
if (post_str('op', 10) === 'restore') {
    $ok = $pc->restore($id); if ($ok) { admin_log('product_restore', 'product', $id); }
    action_done($ok, $ok ? 'Cookie restored. It\'s off sale for now, switch "On sale" on when it\'s ready.' : 'That cookie isn\'t in Recently deleted.', 'admin_products');
}
$ok = $pc->delete($id);
if ($ok) { admin_log('product_delete', 'product', $id); }
action_done($ok, $ok ? 'Cookie deleted. It\'s off the shop and out of carts, past orders and receipts are untouched. You can bring it back from Recently deleted.' : 'That cookie was already deleted.', 'admin_products');
