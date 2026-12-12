<?php
// admin approves, hides or deletes a review
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_reviews');
$id = post_int('id');
$rv = new ReviewController();
$op = post_str('op', 10);

if ($op === 'delete') {
    $rv->delete($id);
    admin_log('review_delete', 'review', $id);
    action_done(true, 'Review deleted.', 'admin_reviews');
}
if ($op === 'reply') {
    $text = post_str('reply', 1000);
    if (($p = $rv->reply($id, $text)) !== null) { action_done(false, $p, 'admin_reviews'); }
    admin_log($text !== '' ? 'review_reply' : 'review_reply_removed', 'review', $id);
    action_done(true, $text !== '' ? 'Reply posted under the review.' : 'Reply removed.', 'admin_reviews');
}

$status = post_str('status', 10);
$note = post_str('note', 255);
if ($status === 'rejected' && $note === '') {
    action_done(false, 'Please give a short reason for hiding this review.', 'admin_reviews');
}
if (!in_array($status, ['approved', 'rejected'], true)) {
    action_done(false, 'Unknown action.', 'admin_reviews');
}
$rv->moderate($id, $status, $status === 'rejected' ? $note : null);
admin_log($status === 'approved' ? 'review_publish' : 'review_hide', 'review', $id, $note ?: null);
action_done(true, $status === 'approved' ? 'Review published.' : 'Review hidden from the shop.', 'admin_reviews');
