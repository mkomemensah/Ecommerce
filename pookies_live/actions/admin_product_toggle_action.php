<?php
// flips a product's "on sale" or "featured" switch from the products page
// works with ajax or a normal form
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_products');
$id = post_int('product_id');
$field = post_str('field', 20);
$value = !empty($_POST['value']) ? 1 : 0;
$labels = ['is_active' => ['On sale', 'Hidden from the shop'], 'is_featured' => ['Featured on the home page', 'No longer featured']];
if (!isset($labels[$field]) || $id <= 0) { action_done(false, 'Unknown setting.', 'admin_products'); }
$st = db_class::connect()->prepare("UPDATE pookies_products SET $field = ? WHERE id = ? AND deleted_at IS NULL"); // $field can only be one from the list above
$st->execute([$value, $id]);
admin_log('product_' . $field, 'product', $id, (string) $value);
$name = (string) (db_class::connect()->query('SELECT name FROM pookies_products WHERE id = ' . $id)->fetchColumn() ?: 'Product');
action_done(true, $name . ': ' . $labels[$field][$value ? 0 : 1] . '.', 'admin_products', [], ['value' => $value]);
