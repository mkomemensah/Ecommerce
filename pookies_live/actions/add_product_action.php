<?php
// admin adds a new product with its photos
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_products');
$_SESSION['old'] = $_POST;
$products = new ProductController();
$r = $products->save($_POST, null, current_user_id());
if (!$r['ok']) { flash('error', implode(' ', $r['errors'])); redirect_to('admin_products', ['edit' => 'new']); }
$imageError = null;
if (!empty($_FILES['image']['name'])) {
    try { $products->addImage($r['id'], upload_image($_FILES['image'], 'products'), post_str('image_alt', 255) ?: post_str('name', 160)); }
    catch (RuntimeException $e) { $imageError = $e->getMessage(); }
}
old_clear(); admin_log('product_create', 'product', $r['id'], post_str('name', 160));
if ($imageError !== null) {
    // saved but something still needs fixing, stay on the product so they can try the photo again
    flash('error', 'Product created, but the image was not saved: ' . $imageError . ' Try uploading it again below.');
    redirect_to('admin_products', ['edit' => $r['id']]);
}
// all good: back to the list, where the new card is highlighted with quick next steps
redirect_to('admin_products', ['added' => $r['id']]);
