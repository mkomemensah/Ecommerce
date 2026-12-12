<?php
// weekly report stuff: who gets it, send one now, etc
require_once __DIR__ . '/../core/core.php';
action_begin('admin', 'admin_weekly_reports');
$wr = new WeeklyReportController(); $op = post_str('op', 20); $s = new SettingClass();
if ($op === 'recipient') {
    $email = post_str('email', 190);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { action_done(false, 'Enter a valid email address.', 'admin_weekly_reports'); }
    $s->set('weekly_report_email', $email); $s->set('weekly_report_enabled', !empty($_POST['enabled']) ? '1' : '0');
    admin_log('weekly_report_settings'); action_done(true, 'Report settings saved.', 'admin_weekly_reports');
}
[$start, $end] = $wr->previousWeek();
$g = $wr->generate($start, $end, current_user_id(), 'manual');
if (!$g['created']) { $wr->refresh($g['id']); }
if (!empty($_POST['send'])) { $r = $wr->send($g['id'], true); admin_log('weekly_report_send', 'weekly_report', $g['id'], $r['status']); action_done($r['ok'], $r['message'], 'admin_weekly_reports'); }
admin_log('weekly_report_generate', 'weekly_report', $g['id']);
action_done(true, 'Report generated for ' . $start . ' to ' . $end . '. You can preview it below.', 'admin_weekly_reports', ['view' => $g['id']]);
