<?php
// admin deletes (safely) or restores a category
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_categories');
$id = post_int('id'); $cc = new CategoryController();
if (post_str('op', 10) === 'restore') {
    $ok = $cc->restore($id); if ($ok) { admin_log('category_restore', 'category', $id); }
    action_done($ok, $ok ? 'Category restored with its cookies.' : 'Couldn\'t restore it, another category already has that name.', 'admin_categories');
}
$r = $cc->delete($id, post_int('move_to') ?: null);
if (!$r['ok']) {
    // cookies only in this category need a new home first, the page shows a picker for that
    action_done(false, $r['error'], 'admin_categories', !empty($r['needs_move']) ? ['move' => $id] : []);
}
admin_log('category_delete', 'category', $id);
action_done(true, 'Category deleted.' . ($r['moved'] ? ' ' . $r['moved'] . ' cookie' . ($r['moved'] === 1 ? ' was' : 's were') . ' moved to "' . $r['to'] . '".' : '') . ' You can bring it back from Recently deleted.', 'admin_categories');
