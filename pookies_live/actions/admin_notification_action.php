<?php
// admin resends an email that failed
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_notifications');
$r = (new NotificationController())->retry(post_int('id'));
admin_log('notification_retry', 'notification', post_int('id'));
action_done($r['ok'], $r['message'], 'admin_notifications');
