<?php
// admin manages a product's photos (main photo, delete, reorder)
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_products');
$pid = post_int('product_id'); $products = new ProductController();
switch (post_str('op', 20)) {
    case 'primary': $products->setPrimaryImage($pid, post_int('image_id')); $msg = 'Primary image updated.'; break;
    case 'delete':  $products->deleteImage($pid, post_int('image_id')); $msg = 'Image removed.'; break;
    default:        $msg = 'Nothing to do.';
}
admin_log('product_image_' . post_str('op', 20), 'product', $pid);
action_done(true, $msg, 'admin_products', ['edit' => $pid]);
