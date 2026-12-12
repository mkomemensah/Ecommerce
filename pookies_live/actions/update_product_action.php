<?php
// admin edits a product
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_products');
$id = post_int('id');
$products = new ProductController();
$r = $products->save($_POST, $id, current_user_id());
if (!$r['ok']) { $_SESSION['old'] = $_POST; flash('error', implode(' ', $r['errors'])); redirect_to('admin_products', ['edit' => $id]); }
$msg = 'Product updated.';
if (!empty($_FILES['image']['name'])) {
    try { $products->addImage($id, upload_image($_FILES['image'], 'products'), post_str('image_alt', 255) ?: post_str('name', 160)); }
    catch (RuntimeException $e) { $msg .= ' The image was not saved: ' . $e->getMessage(); }
}
admin_log('product_update', 'product', $id);
flash('success', $msg);
redirect_to('admin_products', ['edit' => $id]);
