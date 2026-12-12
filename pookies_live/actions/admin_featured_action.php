<?php
// admin sets or removes the cookie of the week
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_featured');
$f = new FeaturedCookieController(); $id = post_int('id') ?: null;
if (post_str('op', 10) === 'delete') { $f->delete((int) $id); admin_log('featured_delete', 'featured', $id); action_done(true, 'Feature removed.', 'admin_featured'); }
$r = $f->save($_POST, $id, current_user_id());
if ($r['ok']) { admin_log($id ? 'featured_update' : 'featured_create', 'featured', $id); }
action_done($r['ok'], $r['ok'] ? 'Cookie of the Week saved.' : implode(' ', $r['errors']), 'admin_featured');
