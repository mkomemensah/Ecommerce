<?php
// bits the admin pages share (date filter, kpi cards, charts)
if (!function_exists('admin_filter')) {
    // the date range + hide demo filter at the top of admin pages
    function admin_filter(array $r, string $page, bool $hideDemo): string
    {
        $opts = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'this_month' => 'This month', 'prev_month' => 'Previous month', 'custom' => 'Custom range'];
        $h = '<form class="admin-filter" method="get" action="' . e(APP_URL . '/index.php') . '"><input type="hidden" name="page" value="' . e($page) . '">'
           . '<select name="range" id="range-select" aria-label="Date range">';
        foreach ($opts as $k => $l) { $h .= '<option value="' . $k . '"' . ($r['key'] === $k ? ' selected' : '') . '>' . $l . '</option>'; }
        $h .= '</select><span id="custom-dates" ' . ($r['key'] === 'custom' ? '' : 'hidden') . '><input type="date" name="from" value="' . e($r['from']) . '" max="' . now_accra()->format('Y-m-d') . '" data-pair="range" data-role="start"> to <input type="date" name="to" value="' . e($r['to']) . '" max="' . now_accra()->format('Y-m-d') . '" data-pair="range" data-role="end"></span>'
            . '<label class="check inline"><input type="checkbox" name="demo" value="hide"' . ($hideDemo ? ' checked' : '') . '> Hide demo data</label>'
            . '<button class="btn btn-small btn-primary" type="submit">Apply</button>'
            . '<span class="muted small">' . e($r['label']) . ' &middot; compared with ' . e($r['prev_label']) . '</span></form>'
            . '<script' . nonce_attr() . '>document.getElementById("range-select").addEventListener("change",function(){document.getElementById("custom-dates").hidden=this.value!=="custom";});</script>';
        return $h;
    }

    function kpi_card(string $label, string $value, string $sub = '', string $delta = ''): string
    {
        // words (like a cookie name) are smaller so the cards stay the same height
        $plain = trim(html_entity_decode(strip_tags($value), ENT_QUOTES));
        $isText = mb_strlen($plain) > 11 && !preg_match('/^[A-Z]{3}\s?[\d.,]+$/', $plain);
        // "no earlier data" goes in a tooltip instead of cluttering every card
        if (strpos($delta, 'delta-na') !== false) { $delta = ''; }
        return '<div class="kpi"><span class="kpi-label">' . e($label) . '</span><strong class="kpi-value' . ($isText ? ' kpi-value-text' : '') . '">' . $value . '</strong>' . ($sub ? '<span class="kpi-sub" title="' . e(html_entity_decode(strip_tags($sub), ENT_QUOTES)) . '">' . $sub . '</span>' : '') . ($delta ? '<span class="kpi-delta">' . $delta . '</span>' : '') . '</div>';
    }

    // a chart, js/admin_charts.js draws it
    function chart_canvas(string $type, array $labels, array $datasets, array $opts = []): string
    {
        $cfg = ['type' => $type, 'labels' => array_values($labels), 'datasets' => $datasets, 'money' => !empty($opts['money']), 'stacked' => !empty($opts['stacked']), 'horizontal' => !empty($opts['horizontal'])];
        $empty = !array_filter($datasets, fn($d) => array_sum($d['data']) > 0);
        return '<div class="chart-box" style="height:' . (int) ($opts['height'] ?? 280) . 'px">' . ($empty ? '<p class="chart-empty muted">No data in this period yet.</p>'
            : '<canvas class="js-chart" role="img" aria-label="' . e($opts['label'] ?? 'Chart') . '" data-chart="' . e(json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP)) . '"></canvas>') . '</div>';
    }

    function admin_scripts(): string
    {
        return '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script src="' . e(asset('js/admin_charts.js')) . '" defer></script>';
    }

    function admin_context(): array
    {
        $hide = (($_GET['demo'] ?? '') === 'hide');
        return [AnalyticsController::range($_GET), $hide, new AnalyticsController($hide)];
    }

    function pct_text($v): string { return $v === null ? 'n/a' : number_format((float) $v, 1) . '%'; }
}
if (!function_exists('pager')) {
    // page 1 2 3 links
    function pager(int $total, int $per, int $page, string $route, array $params = []): string
    {
        $pages = (int) ceil($total / max(1, $per));
        if ($pages <= 1) { return ''; }
        $h = '<nav class="pagination" aria-label="Pages">';
        for ($i = 1; $i <= $pages; $i++) { $h .= '<a class="' . ($i === $page ? 'active' : '') . '" href="' . e(route($route, array_merge($params, ['p' => $i]))) . '">' . $i . '</a>'; }
        return $h . '</nav>';
    }

    function admin_form_open(string $action, array $hidden = [], string $extra = ''): string
    {
        $h = '<form action="' . e(action_url($action)) . '" method="post" ' . $extra . '>' . csrf_field();
        foreach ($hidden as $k => $v) { $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; }
        return $h;
    }
}
if (!function_exists('hidden_form')) {
    // a form outside the table, inputs in the rows link to it with form="id" (you can't put forms inside table rows)
    function hidden_form(string $id, string $action, array $hidden = [], string $extra = ''): string
    {
        $h = '<form id="' . e($id) . '" action="' . e(action_url($action)) . '" method="post" ' . $extra . '>' . csrf_field();
        foreach ($hidden as $k => $v) { $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; }
        return $h . '</form>';
    }
}
