<?php
// admin adds or takes away stock
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_inventory');
$pid = post_int('product_id'); $delta = (int) ($_POST['delta'] ?? 0);
$type = in_array($_POST['type'] ?? '', ['restock', 'adjustment', 'return'], true) ? $_POST['type'] : 'adjustment';
if ($delta === 0) { action_done(false, 'Enter a quantity (use a negative number to remove stock).', 'admin_inventory'); }
if ($delta < 0 && in_array($type, ['restock', 'return'], true)) { action_done(false, 'A ' . $type . ' adds stock. To remove stock, choose "Adjustment".', 'admin_inventory'); }
$r = (new InventoryController())->adjustAtomic($pid, $delta, $type, post_str('note', 255) ?: ucfirst($type), current_user_id());
if ($r['ok']) { admin_log('stock_adjust', 'product', $pid, "$delta ($type)"); }
$thr = (int) (db_class::connect()->query('SELECT low_stock_threshold FROM pookies_products WHERE id = ' . (int) $pid)->fetchColumn() ?: 0);
action_done($r['ok'], $r['ok'] ? 'Stock updated. New level: ' . $r['after'] : $r['error'], 'admin_inventory', [], ['after' => (int) $r['after'], 'threshold' => $thr]);
