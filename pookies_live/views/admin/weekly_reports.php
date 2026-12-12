<?php
// admin: weekly reports, preview and send
$wr = new WeeklyReportController();
$list = $wr->all(); [$ps, $pe] = $wr->previousWeek();
$existing = $wr->find($ps, $pe); $to = $wr->recipient();
$view = (int) ($_GET['view'] ?? 0);
if (!$view && $list) { $view = (int) $list[0]['id']; }          // always show the latest report
$rep = $view ? $wr->get($view) : null; $logs = $rep ? $wr->logs($view) : [];
$mailOk = MailerClass::configured(); $auto = setting('weekly_report_enabled', '1') === '1';
$range = fn($a, $b) => date('j M', strtotime($a)) . ' - ' . date('j M Y', strtotime($b));
$statusLabel = ['sent' => 'Sent', 'generated' => 'Not sent yet', 'failed' => 'Failed', 'not_configured' => 'Email not set up'];
$nextMonday = now_accra()->modify('next monday')->setTime(7, 0);
?>
<div class="admin-head"><div><h1>Weekly reports</h1><p>Every Monday morning, last week's numbers land in your inbox.</p></div></div>

<div class="wr-top">
  <section class="panel wr-deliver">
    <div class="wr-deliver-head">
      <span class="wr-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/></svg></span>
      <div><p class="wr-kicker">Reports go to</p><p class="wr-email"><?= $to ? e($to) : 'No address set' ?></p></div>
    </div>
    <ul class="wr-checks">
      <li class="<?= $mailOk ? 'ok' : 'bad' ?>"><?= $mailOk ? 'Email sending is set up (Gmail)' : 'Email sending is not set up in .env' ?></li>
      <li class="<?= $auto ? 'ok' : 'off' ?>"><?= $auto ? 'Automatic Monday report is on' : 'Automatic Monday report is off' ?></li>
      <?php if ($auto): ?><li class="info">Next one: <?= e($nextMonday->format('D j M, g:i A')) ?> <span class="muted small">(once the server's Monday job is set up)</span></li><?php endif; ?>
    </ul>
    <details class="wr-edit"><summary>Change address or schedule</summary>
      <form action="<?= e(action_url('admin_weekly_report_action')) ?>" method="post" data-edit><?= csrf_field() ?><input type="hidden" name="op" value="recipient">
        <div class="form-group"><label for="weekly_email">Send reports to</label><input type="email" id="weekly_email" placeholder="e.g. owner@pookies.com" name="email" value="<?= e(setting('weekly_report_email', '')) ?>" maxlength="190" required></div>
        <label class="check"><input type="checkbox" name="enabled" value="1" <?= $auto ? 'checked' : '' ?>> Send automatically every Monday</label>
        <button class="btn btn-primary btn-small mt-sm">Save</button></form>
      <p class="muted small mt">Automatic sending needs the server to run <code>cron/weekly_report.php</code> on Mondays:</p>
      <pre class="code">0 7 * * 1  <?= e(PHP_BINARY ?: '/usr/bin/php') ?> <?= e(BASE_PATH) ?>/cron/weekly_report.php</pre>
    </details>
  </section>

  <section class="panel wr-week">
    <p class="wr-kicker">Last week</p>
    <p class="wr-range"><?= e(date('D j M', strtotime($ps))) ?> &ndash; <?= e(date('D j M Y', strtotime($pe))) ?></p>
    <p class="wr-state"><?php if ($existing): ?><span class="wr-pill wr-pill-<?= e($existing['status']) ?>"><?= e($statusLabel[$existing['status']] ?? $existing['status']) ?></span><?= $existing['sent_at'] ? ' <span class="muted small">on ' . e(date('D j M, g:i A', strtotime($existing['sent_at']))) . '</span>' : '' ?><?php else: ?><span class="wr-pill">Not created yet</span><?php endif; ?></p>
    <form action="<?= e(action_url('admin_weekly_report_action')) ?>" method="post" class="wr-actions"><?= csrf_field() ?><input type="hidden" name="op" value="generate"><input type="hidden" name="return_to" value="<?= e(route('admin_weekly_reports')) ?>">
      <button class="btn btn-primary" name="send" value="1"<?= $to && $mailOk ? '' : ' disabled' ?>><?= $existing && $existing['status'] === 'sent' ? 'Send again to my inbox' : 'Send to my inbox now' ?></button>
      <button class="btn btn-outline btn-small" name="send" value="0">Update preview only</button></form>
    <p class="muted small">Uses the latest numbers each time. Only one report is kept per week.</p>
  </section>
</div>

<?php if ($rep): ?>
<section class="panel wr-preview">
  <div class="wr-mail-head">
    <div><p class="wr-subject"><?= e(WeeklyReportClass::subject($rep['period_start'], $rep['period_end'])) ?></p>
      <p class="muted small">To: <?= e(($rep['status'] === 'sent' ? $rep['recipient'] : $to) ?: '-') ?> &middot; <span class="wr-pill wr-pill-<?= e($rep['status']) ?>"><?= e($statusLabel[$rep['status']] ?? $rep['status']) ?></span><?= $rep['sent_at'] ? ' &middot; sent ' . e(date('D j M, g:i A', strtotime($rep['sent_at']))) : '' ?></p></div>
    <?php if ($logs && $logs[0]['status'] !== 'sent' && $logs[0]['error_message']): ?><p class="wr-error">Last attempt failed: <?= e($logs[0]['error_message']) ?></p><?php endif; ?>
  </div>
  <?php $previewHtml = preg_replace('/<head>/i', '<head><base target="_blank">', (string) $rep['html_body'], 1); /* links open in a new tab, never inside the preview */ ?>
  <iframe class="wr-frame" title="Report preview" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" srcdoc="<?= e($previewHtml) ?>" data-autoheight></iframe>
</section>
<?php endif; ?>

<section class="panel"><h2>Past reports</h2>
  <?php if (!$list): ?><p class="muted">No reports yet. Press "Send to my inbox now" to create the first one.</p><?php else: ?>
  <div class="wr-history">
    <?php foreach ($list as $x): $m = json_decode((string) ($wr->get((int) $x['id'])['metrics_json'] ?? ''), true) ?: []; ?>
      <a class="wr-row<?= (int) $x['id'] === $view ? ' is-current' : '' ?>" href="<?= e(route('admin_weekly_reports', ['view' => $x['id']])) ?>">
        <span class="wr-row-week"><strong><?= e($range($x['period_start'], $x['period_end'])) ?></strong><small>Week <?= (int) date('W', strtotime($x['period_start'])) ?></small></span>
        <span class="wr-row-num"><?= isset($m['revenue']) ? e(format_money($m['revenue'])) : '-' ?><small><?= (int) ($m['orders'] ?? 0) ?> orders</small></span>
        <span class="wr-pill wr-pill-<?= e($x['status']) ?>"><?= e($statusLabel[$x['status']] ?? $x['status']) ?></span>
        <span class="wr-row-to muted small"><?= e($x['status'] === 'sent' ? ($x['recipient'] ?? '') : $to) ?></span>
        <span class="wr-row-go" aria-hidden="true">View &rsaquo;</span>
      </a>
    <?php endforeach; ?>
  </div><?php endif; ?>
</section>
