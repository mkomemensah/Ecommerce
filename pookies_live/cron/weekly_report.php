<?php
// the weekly report, run it every monday morning
//   php cron/weekly_report.php           normal run (skips if this week's already went)
//   php cron/weekly_report.php --force   runs even if reports are switched off
// check admin > weekly reports to see if it actually ran
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once __DIR__ . '/../core/core.php';
$force = in_array('--force', $argv, true);
try {
    echo '[' . now_accra()->format('Y-m-d H:i:s T') . '] ' . (new WeeklyReportClass())->runScheduled($force) . PHP_EOL;
} catch (Throwable $e) {
    log_error('weekly_report cron failed: ' . $e->getMessage());
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
