<?php
// the monday report, covers last monday to sunday (accra time)
// one per week, and if the email fails the site still carries on fine
class WeeklyReportClass extends db_class
{
    // last monday to sunday
    public function previousWeek(?DateTimeImmutable $now = null): array
    {
        $now = $now ?: now_accra();
        $monday = $now->modify('monday this week')->setTime(0, 0);
        return [$monday->modify('-7 days')->format('Y-m-d'), $monday->modify('-1 day')->format('Y-m-d')];
    }

    public function recipient(): string
    {
        $r = trim(setting('weekly_report_email', '')) ?: trim((string) env('WEEKLY_REPORT_EMAIL', ''));
        if ($r === '') { $r = (string) $this->fetchValue("SELECT email FROM pookies_users WHERE role = 'admin' AND status = 'active' ORDER BY id LIMIT 1"); }
        return $r;
    }

    public function find(string $start, string $end): ?array { return $this->fetchOne('SELECT * FROM pookies_weekly_reports WHERE period_start = ? AND period_end = ?', [$start, $end]); }
    public function get(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_weekly_reports WHERE id = ?', [$id]); }
    public function all(): array { return $this->fetchAll('SELECT id, period_start, period_end, recipient, status, trigger_type, error_message, generated_at, sent_at FROM pookies_weekly_reports ORDER BY period_start DESC LIMIT 60'); }
    public function logs(int $id): array { return $this->fetchAll('SELECT * FROM pookies_weekly_report_email_logs WHERE report_id = ? ORDER BY id DESC', [$id]); }

    // gets all the numbers for the report
    public function compose(string $start, string $end): array
    {
        $r = AnalyticsClass::range(['range' => 'custom', 'from' => $start, 'to' => $end]);
        $a = new AnalyticsClass(false);
        $k = $a->kpis($r); $cur = $k['cur']; $prev = $k['prev'];
        $b = (new BusinessInsightClass())->build($r);
        $units = $a->salesByProduct($r, 3, 'units'); $rev = $a->salesByProduct($r, 1, 'revenue');
        $boxes = $a->boxSizeStats($r); $low = (new InventoryClass())->lowStock();
        $chg = fn($c, $p) => $p > 0 ? round(($c - $p) / $p * 100, 1) : null;
        $metrics = ['period' => [$start, $end], 'revenue' => $cur['revenue'], 'orders' => $cur['orders'], 'aov' => $cur['aov'], 'returning_pct' => $cur['returning_pct'],
                    'revenue_change_pct' => $chg($cur['revenue'], $prev['revenue']), 'orders_change_pct' => $chg($cur['orders'], $prev['orders']),
                    'best_flavour' => $units[0]['name'] ?? null, 'best_product_revenue' => $rev[0]['name'] ?? null, 'top_box' => $boxes[0]['size'] ?? null,
                    'low_stock' => array_column($low, 'name'), 'enough' => $b['enough']];
        $series = $a->revenueSeries($r, 'day'); $top = $a->salesByProduct($r, 5, 'revenue');
        return ['metrics' => $metrics, 'html' => $this->html($r, $cur, $prev, $top, $series, $boxes, $low, $b, $chg)];
    }

    // subject line e.g. "POOKIES weekly report: 16 - 22 Nov 2026"
    public static function subject(string $start, string $end): string
    {
        return 'POOKIES weekly report: ' . date('j', strtotime($start)) . (date('M', strtotime($start)) !== date('M', strtotime($end)) ? ' ' . date('M', strtotime($start)) : '') . ' - ' . date('j M Y', strtotime($end));
    }

    // the email layout
    private function html(array $r, array $cur, array $prev, array $top, array $series, array $boxes, array $low, array $b, callable $chg): string
    {
        $C = ['choc' => '#3B2418', 'soft' => '#6B4A3A', 'pink' => '#F5DBE4', 'pinkSoft' => '#FBEEF3', 'hot' => '#E0457B', 'cream' => '#FFF9F3', 'line' => '#EADFD8', 'up' => '#2F7D4F', 'down' => '#B3342F'];
        $font = "font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;";
        $from = date('D j M', strtotime($r['from'])); $to = date('D j M Y', strtotime($r['to']));
        $weekNo = (int) date('W', strtotime($r['from']));

        // change pill: green up / red down / grey when there's nothing to compare with
        $pill = function ($c, $p) use ($chg, $C) {
            if ($p <= 0) { return $c > 0 ? '<span style="display:inline-block;padding:2px 8px;border-radius:20px;background:#EEF4FB;color:#2B5C8A;font-size:11px;font-weight:700">NEW</span>' : '<span style="font-size:11px;color:#9a8a82">no data last week</span>'; }
            $v = $chg($c, $p); $up = $v >= 0;
            return '<span style="display:inline-block;padding:2px 8px;border-radius:20px;background:' . ($up ? '#E8F3EC' : '#FBE9E8') . ';color:' . ($up ? $C['up'] : $C['down']) . ';font-size:11px;font-weight:700">' . ($up ? '&#9650; ' : '&#9660; ') . abs($v) . '%</span> <span style="font-size:11px;color:#9a8a82">vs last week</span>';
        };
        $tile = fn($label, $value, $pillHtml) => '<td width="50%" valign="top" style="padding:6px"><table width="100%" cellpadding="0" cellspacing="0" style="background:' . $C['cream'] . ';border:1px solid ' . $C['line'] . ';border-radius:12px"><tr><td style="padding:14px 16px">'
            . '<div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:' . $C['soft'] . '">' . $label . '</div>'
            . '<div style="font-size:26px;font-weight:700;color:' . $C['choc'] . ';margin:4px 0 6px">' . e($value) . '</div>' . $pillHtml . '</td></tr></table></td>';
        $h3 = fn($t, $sub = '') => '<tr><td style="padding:28px 32px 10px"><div style="font-size:17px;font-weight:700;color:' . $C['choc'] . '">' . $t . '</div>' . ($sub ? '<div style="font-size:12px;color:#9a8a82;margin-top:2px">' . $sub . '</div>' : '') . '</td></tr>';

        // headline sentence
        $rc = $chg($cur['revenue'], $prev['revenue']);
        $headline = $cur['orders'] === 0 ? 'No paid orders came in this week.'
            : 'You took <strong>' . e(format_money($cur['revenue'])) . '</strong> from <strong>' . $cur['orders'] . ' paid order' . ($cur['orders'] === 1 ? '' : 's') . '</strong>'
              . ($rc === null ? '.' : ', ' . ($rc >= 0 ? 'up ' : 'down ') . abs($rc) . '% on the week before.')
              . ($top ? ' Your star was <strong>' . e($top[0]['name']) . '</strong>.' : '');

        // daily revenue bars (Mon..Sun)
        $byDay = []; $d = new DateTimeImmutable($r['from']);
        foreach ($series['labels'] as $k => $lab) { $byDay[$lab] = (float) $series['revenue'][$k]; }
        $days = []; for ($n = 0; $n < 7; $n++) { $x = $d->modify("+$n day"); $days[] = [$x->format('D'), $byDay[$x->format('j M')] ?? 0.0]; }
        $maxDay = max(1, max(array_column($days, 1)));
        $bars = ''; $labels = '';
        foreach ($days as [$dn, $v]) {
            $hgt = $v > 0 ? max(6, (int) round($v / $maxDay * 110)) : 3;
            $bars .= '<td width="14%" valign="bottom" align="center" style="width:14%;padding:0 5px;height:130px">' . ($v > 0 ? '<div style="font-size:10px;color:' . $C['soft'] . ';margin-bottom:3px">' . number_format($v, 0) . '</div>' : '')
                   . '<div style="height:' . $hgt . 'px;background:' . ($v == $maxDay && $v > 0 ? $C['hot'] : ($v > 0 ? '#E9B6C8' : $C['line'])) . ';border-radius:6px 6px 2px 2px;font-size:0;line-height:0">&nbsp;</div></td>';
            $labels .= '<td width="14%" align="center" style="width:14%;padding-top:6px;font-size:11px;color:#9a8a82">' . $dn . '</td>';
        }

        // top cookies
        $topRows = '';
        $maxRev = $top ? max(1, (float) $top[0]['revenue']) : 1;
        foreach ($top as $k => $t) {
            $w = max(4, (int) round((float) $t['revenue'] / $maxRev * 100));
            $topRows .= '<tr><td width="28" style="padding:9px 0;border-bottom:1px solid ' . $C['line'] . ';font-weight:700;color:' . ($k === 0 ? $C['hot'] : '#b9a79e') . '">' . ($k + 1) . '</td>'
                . '<td style="padding:9px 8px 9px 0;border-bottom:1px solid ' . $C['line'] . '"><div style="font-weight:600;color:' . $C['choc'] . '">' . e($t['name']) . '</div>'
                . '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:5px"><tr><td style="background:' . $C['pinkSoft'] . ';border-radius:4px;font-size:0;line-height:0"><div style="width:' . $w . '%;height:6px;background:' . ($k === 0 ? $C['hot'] : '#E9B6C8') . ';border-radius:4px">&nbsp;</div></td></tr></table></td>'
                . '<td align="right" style="padding:9px 0 9px 8px;border-bottom:1px solid ' . $C['line'] . ';white-space:nowrap;color:' . $C['soft'] . ';font-size:13px">' . (int) $t['units'] . ' sold</td>'
                . '<td align="right" style="padding:9px 0 9px 12px;border-bottom:1px solid ' . $C['line'] . ';white-space:nowrap;font-weight:700;color:' . $C['choc'] . '">' . e(format_money($t['revenue'])) . '</td></tr>';
        }

        // customers + Cookie Lab mini cards
        $mini = fn($label, $value, $note) => '<td width="33%" valign="top" style="padding:6px"><table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid ' . $C['line'] . ';border-radius:12px"><tr><td style="padding:12px 14px">'
            . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:' . $C['soft'] . '">' . $label . '</div><div style="font-size:19px;font-weight:700;color:' . $C['choc'] . ';margin:3px 0">' . e($value) . '</div><div style="font-size:11px;color:#9a8a82">' . e($note) . '</div></td></tr></table></td>';
        $minis = $mini('New customers', (string) (int) ($cur['new_customers'] ?? 0), 'signed up this week')
               . $mini('Returning', $cur['returning_pct'] !== null ? $cur['returning_pct'] . '%' : '-', 'of buyers have ordered more than once')
               . $mini('Top Cookie Lab box', $boxes ? $boxes[0]['size'] . ' cookies' : '-', $boxes ? $boxes[0]['boxes'] . ' box' . ((int) $boxes[0]['boxes'] === 1 ? '' : 'es') . ' built' : 'no custom boxes');

        // stock
        $stock = '';
        foreach (array_slice($low, 0, 6) as $x) {
            $out = (int) $x['stock_qty'] <= 0;
            $stock .= '<tr><td style="padding:8px 0;border-bottom:1px solid ' . $C['line'] . ';color:' . $C['choc'] . '">' . e($x['name']) . '</td><td align="right" style="padding:8px 0;border-bottom:1px solid ' . $C['line'] . ';white-space:nowrap">'
                . '<span style="display:inline-block;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:700;background:' . ($out ? '#FBE9E8;color:' . $C['down'] : '#FFF4E0;color:#B7791F') . '">' . ($out ? 'OUT OF STOCK' : (int) $x['stock_qty'] . ' LEFT') . '</span></td></tr>';
        }
        $stockHtml = $stock ? '<table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">' . $stock . '</table>'
            : '<table width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:12px 14px;background:#E8F3EC;border-radius:10px;color:' . $C['up'] . ';font-size:14px">&#10003; Every cookie is above its low-stock level.</td></tr></table>';

        // insights / next steps
        $sev = ['positive' => $C['up'], 'warning' => '#B7791F', 'info' => $C['hot']];
        $ins = '';
        foreach (array_slice(array_values(array_filter($b['insights'], fn($i) => $i['title'] !== 'Sales so far')), 0, 4) as $i) {
            $ins .= '<tr><td style="padding:0 0 10px"><table width="100%" cellpadding="0" cellspacing="0" style="border-left:4px solid ' . ($sev[$i['severity']] ?? $C['hot']) . ';background:' . $C['cream'] . ';border-radius:0 10px 10px 0"><tr><td style="padding:11px 14px">'
                . '<div style="font-weight:700;color:' . $C['choc'] . ';font-size:14px">' . e($i['title']) . '</div>'
                . ($i['recommendation'] ? '<div style="font-size:13px;color:' . $C['soft'] . ';margin-top:3px">' . e($i['recommendation']) . '</div>' : '<div style="font-size:13px;color:' . $C['soft'] . ';margin-top:3px">' . e($i['body']) . '</div>')
                . '</td></tr></table></td></tr>';
        }
        $early = !empty($b['metrics']['early']);

        $btn = fn($url, $label, $dark) => '<a href="' . e($url) . '" style="display:inline-block;margin:4px;padding:12px 24px;border-radius:30px;text-decoration:none;font-size:13px;font-weight:700;letter-spacing:.05em;' . ($dark ? 'background:' . $C['choc'] . ';color:#fff' : 'background:#fff;color:' . $C['choc'] . ';border:1px solid ' . $C['line']) . '">' . $label . '</a>';

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e(self::subject($r['from'], $r['to'])) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#F4EEE9;' . $font . 'color:' . $C['choc'] . '">'
            . '<div style="display:none;max-height:0;overflow:hidden">' . e(strip_tags($headline)) . '</div>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#F4EEE9"><tr><td align="center" style="padding:24px 10px">'
            . '<table width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#fff;border-radius:18px;overflow:hidden;' . $font . '">'
            // header
            . '<tr><td style="background:' . $C['choc'] . ';padding:26px 32px"><table width="100%" cellpadding="0" cellspacing="0"><tr>'
            . '<td style="color:#fff;font-size:22px;font-weight:700;letter-spacing:.32em">POOKIES</td>'
            . '<td align="right" style="color:#E9B6C8;font-size:11px;letter-spacing:.14em;text-transform:uppercase">Weekly report<br><span style="color:#fff;letter-spacing:.04em;font-size:12px">Week ' . $weekNo . '</span></td></tr></table></td></tr>'
            . '<tr><td style="background:' . $C['pink'] . ';padding:22px 32px"><div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:' . $C['soft'] . '">' . e($from) . ' &ndash; ' . e($to) . '</div>'
            . '<div style="font-size:16px;line-height:1.5;color:' . $C['choc'] . ';margin-top:6px">Good morning! ' . $headline . '</div></td></tr>'
            // KPI tiles
            . '<tr><td style="padding:20px 26px 0"><table width="100%" cellpadding="0" cellspacing="0"><tr>'
            . $tile('Revenue', format_money($cur['revenue']), $pill($cur['revenue'], $prev['revenue'])) . $tile('Paid orders', (string) $cur['orders'], $pill($cur['orders'], $prev['orders']))
            . '</tr><tr>' . $tile('Average order', format_money($cur['aov']), $pill($cur['aov'], $prev['aov'])) . $tile('Cookies sold', (string) (int) ($cur['items'] ?? 0), $pill((int) ($cur['items'] ?? 0), (int) ($prev['items'] ?? 0)))
            . '</tr></table></td></tr>'
            // daily chart
            . $h3('Sales by day', 'Revenue in GHS, paid orders only')
            . '<tr><td style="padding:0 32px"><table width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed"><tr>' . $bars . '</tr><tr><td colspan="7" style="border-top:1px solid ' . $C['line'] . ';font-size:0;line-height:0;height:1px">&nbsp;</td></tr><tr>' . $labels . '</tr></table></td></tr>'
            // top cookies
            . $h3('Top cookies', 'By revenue this week')
            . '<tr><td style="padding:0 32px">' . ($topRows ? '<table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">' . $topRows . '</table>' : '<div style="color:#9a8a82;font-size:14px">No cookies sold this week.</div>') . '</td></tr>'
            // customers
            . $h3('Customers &amp; Cookie Lab')
            . '<tr><td style="padding:0 26px"><table width="100%" cellpadding="0" cellspacing="0"><tr>' . $minis . '</tr></table></td></tr>'
            // stock
            . $h3('Stock to watch', 'Cookies at or below their low-stock level right now')
            . '<tr><td style="padding:0 32px">' . $stockHtml . '</td></tr>'
            // next steps
            . ($ins ? $h3('Suggested next steps', $early ? 'Early signals from ' . (int) $b['paid_orders'] . ' paid orders: these firm up as more orders come in' : 'Based on this week&#39;s numbers') . '<tr><td style="padding:0 32px"><table width="100%" cellpadding="0" cellspacing="0">' . $ins . '</table></td></tr>' : '')
            // buttons
            . '<tr><td align="center" style="padding:24px 32px 30px">' . $btn(route('admin_sales'), 'OPEN DASHBOARD', true) . $btn(route('admin_business_insights'), 'SEE ALL INSIGHTS', false) . '</td></tr>'
            // footer
            . '<tr><td style="background:' . $C['cream'] . ';border-top:1px solid ' . $C['line'] . ';padding:18px 32px;font-size:11px;line-height:1.6;color:#9a8a82;text-align:center">'
            . 'Only paid orders are counted. Times are Africa/Accra. Suggestions are worked out from your own sales data by simple rules; they are estimates, not forecasts.<br>'
            . 'Sent every Monday morning by your POOKIES admin. Change the address under Admin &rsaquo; Weekly reports.<br>&copy; ' . date('Y') . ' POOKIES &middot; Freshly baked in Accra</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    // makes and saves the report
    public function generate(string $start, string $end, ?int $userId, string $trigger): array
    {
        $existing = $this->find($start, $end);
        if ($existing) { return ['id' => (int) $existing['id'], 'created' => false]; }
        $c = $this->compose($start, $end);
        $this->execute('INSERT INTO pookies_weekly_reports (period_start, period_end, recipient, status, metrics_json, html_body, trigger_type, generated_by) VALUES (?,?,?,?,?,?,?,?)',
            [$start, $end, $this->recipient() ?: null, 'generated', json_encode($c['metrics']), $c['html'], $trigger === 'manual' ? 'manual' : 'cron', $userId]);
        return ['id' => (int) $this->fetchValue('SELECT id FROM pookies_weekly_reports WHERE period_start = ? AND period_end = ?', [$start, $end]), 'created' => true];
    }

    // rebuilds a report with the latest numbers, doesn't change if it was sent
    public function refresh(int $id): void
    {
        $rep = $this->get($id); if (!$rep) { return; }
        $c = $this->compose($rep['period_start'], $rep['period_end']);
        $this->execute('UPDATE pookies_weekly_reports SET metrics_json = ?, html_body = ? WHERE id = ?', [json_encode($c['metrics']), $c['html'], $id]);
    }

    // emails it ($force sends again even if it already went)
    public function send(int $id, bool $force = false): array
    {
        $rep = $this->get($id);
        if (!$rep) { return ['ok' => false, 'status' => 'failed', 'message' => 'Report not found.']; }
        if ($rep['status'] === 'sent' && !$force) { return ['ok' => true, 'status' => 'sent', 'message' => 'This week\'s report was already emailed - not sending a duplicate.']; }
        $to = $this->recipient();
        if ($to === '') { return ['ok' => false, 'status' => 'failed', 'message' => 'No recipient email is configured. Set one in Weekly Reports.']; }
        $res = MailerClass::send($to, self::subject($rep['period_start'], $rep['period_end']), (string) $rep['html_body']);
        $this->execute('INSERT INTO pookies_weekly_report_email_logs (report_id, recipient, status, error_message) VALUES (?,?,?,?)', [$id, $to, $res['status'], $res['error']]);
        $this->execute('UPDATE pookies_weekly_reports SET status = ?, recipient = ?, error_message = ?, sent_at = ? WHERE id = ?',
            [$res['ok'] ? 'sent' : $res['status'], $to, $res['error'], $res['ok'] ? now_accra()->format('Y-m-d H:i:s') : null, $id]);
        return ['ok' => $res['ok'], 'status' => $res['status'], 'message' => $res['ok'] ? "Report emailed to $to." : ($res['status'] === 'not_configured' ? 'Email is not configured on this server (.env MAIL_* settings), so nothing was sent. The report is saved and can be viewed here.' : 'Sending failed: ' . $res['error'])];
    }

    // what the cron job runs every monday
    public function runScheduled(bool $force = false): string
    {
        if (setting('weekly_report_enabled', '1') !== '1' && !$force) { return 'Weekly reports are disabled in settings.'; }
        [$s, $e] = $this->previousWeek();
        $g = $this->generate($s, $e, null, 'cron');
        $send = $this->send($g['id'], false);
        return "Report for $s to $e: " . $send['message'];
    }
}
