<?php
// all the numbers on the analytics pages, worked out from real orders
// a "sale" only counts if the order is paid and not cancelled
class AnalyticsClass extends db_class
{
    private const PD = 'DATE(COALESCE(o.paid_at, o.placed_at))';
    private const PAID = "o.payment_status = 'paid' AND o.status <> 'cancelled'";
    private bool $hideDemo;

    public function __construct(bool $hideDemo = false)
    {
        parent::__construct();
        $this->hideDemo = $hideDemo;
    }

    // adds "skip demo orders" to a query when the hide demo box is ticked
    private function demo(string $alias = 'o'): string { return $this->hideDemo ? " AND $alias.is_demo = 0" : ''; }

    /* ---------- date ranges ---------- */

    // works out the from / to dates from the filter at the top
    public static function range(array $g): array
    {
        $tz = new DateTimeZone(APP_TIMEZONE);
        $today = new DateTimeImmutable('today', $tz);
        $key = (string) ($g['range'] ?? '30d');
        $fmt = fn(DateTimeImmutable $d) => $d->format('Y-m-d');
        $lbl = fn(DateTimeImmutable $a, DateTimeImmutable $b) => $a == $b ? $a->format('j M Y') : $a->format('j M') . ' - ' . $b->format('j M Y');
        switch ($key) {
            case 'today': $from = $to = $today; $pf = $pt = $today->modify('-1 day'); $name = 'Today'; break;
            case '7d': $from = $today->modify('-6 days'); $to = $today; $pt = $from->modify('-1 day'); $pf = $pt->modify('-6 days'); $name = 'Last 7 days'; break;
            case 'this_month':
                $from = $today->modify('first day of this month'); $to = $today; $pf = $from->modify('-1 month');
                $pt = min($pf->modify('last day of this month'), $pf->modify('+' . ((int) $today->format('j') - 1) . ' days')); $name = 'This month'; break;
            case 'prev_month':
                $from = $today->modify('first day of last month'); $to = $from->modify('last day of this month');
                $pf = $from->modify('-1 month'); $pt = $pf->modify('last day of this month'); $name = 'Previous month'; break;
            case 'custom':
                $f = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($g['from'] ?? ''), $tz); $t = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($g['to'] ?? ''), $tz);
                if ($t && $t > $today) { $t = $today; } // can't report on days that haven't happened
                if ($f && $t && $f <= $t && $f->diff($t)->days <= 366) {
                    $from = $f; $to = $t; $len = $f->diff($t)->days; $pt = $from->modify('-1 day'); $pf = $pt->modify("-$len days"); $name = 'Custom range'; break;
                }
                // dodgy custom range, just use the default
            default: $key = '30d'; $from = $today->modify('-29 days'); $to = $today; $pt = $from->modify('-1 day'); $pf = $pt->modify('-29 days'); $name = 'Last 30 days';
        }
        return ['key' => $key, 'from' => $fmt($from), 'to' => $fmt($to), 'prev_from' => $fmt($pf), 'prev_to' => $fmt($pt),
                'days' => $from->diff($to)->days + 1, 'label' => $name . ' (' . $lbl($from, $to) . ')', 'prev_label' => $lbl($pf, $pt)];
    }

    /* ---------- overview KPIs ---------- */

    private function periodTotals(string $from, string $to): array
    {
        $r = $this->fetchOne('SELECT COUNT(*) AS orders, COALESCE(SUM(o.total),0) AS revenue FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$from, $to]);
        $orders = (int) $r['orders']; $rev = (float) $r['revenue'];
        $newC = (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_users u WHERE u.role = 'customer' AND DATE(u.created_at) BETWEEN ? AND ?" . ($this->hideDemo ? ' AND u.is_demo = 0' : ''), [$from, $to]);
        $buyers = (int) $this->fetchValue('SELECT COUNT(DISTINCT o.user_id) FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$from, $to]);
        $returning = (int) $this->fetchValue('SELECT COUNT(*) FROM (SELECT o.user_id FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?
            GROUP BY o.user_id HAVING (SELECT COUNT(*) FROM pookies_orders x WHERE x.user_id = o.user_id AND x.payment_status = \'paid\' AND x.status <> \'cancelled\' AND DATE(COALESCE(x.paid_at, x.placed_at)) <= ?) >= 2) t', [$from, $to, $to]);
        return ['orders' => $orders, 'revenue' => round($rev, 2), 'aov' => $orders ? round($rev / $orders, 2) : 0.0, 'new_customers' => $newC, 'buyers' => $buyers,
                'returning_pct' => $buyers ? round($returning / $buyers * 100, 1) : null, 'items' => (int) $this->fetchValue('SELECT COALESCE(SUM(v.units),0) FROM ' . SALES_LINES . ' v WHERE v.sold_date BETWEEN ? AND ?' . $this->demo('v'), [$from, $to])];
    }

    // the big numbers at the top: revenue, orders, average order, compared to last period
    public function kpis(array $r): array
    {
        $cur = $this->periodTotals($r['from'], $r['to']);
        $prev = $this->periodTotals($r['prev_from'], $r['prev_to']);
        $best = $this->salesByProduct($r, 1, 'units');
        $bestRev = $this->salesByProduct($r, 1, 'revenue');
        $box = $this->boxSizeStats($r);
        return [
            'cur' => $cur, 'prev' => $prev,
            'has_prev' => $prev['orders'] > 0,
            'customers_total' => (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_users WHERE role = 'customer'" . ($this->hideDemo ? ' AND is_demo = 0' : '')),
            'best_flavour' => $best[0] ?? null, 'best_product_revenue' => $bestRev[0] ?? null, 'top_box' => $box[0] ?? null,
            'pending_orders' => (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders o WHERE o.payment_status = 'paid' AND o.status NOT IN ('delivered','cancelled')" . $this->demo()),
            'awaiting_payment' => (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders o WHERE o.status = 'pending_payment' AND o.placed_at > DATE_SUB(NOW(), INTERVAL 1 DAY)" . $this->demo()),
            'low_stock' => (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_products WHERE is_active = 1 AND stock_qty <= low_stock_threshold'),
        ];
    }

    /* ---------- sales ---------- */

    // revenue per day / week / month for the line chart
    public function revenueSeries(array $r, string $group = 'day'): array
    {
        $expr = ['day' => self::PD, 'week' => 'DATE_SUB(' . self::PD . ', INTERVAL WEEKDAY(' . self::PD . ') DAY)', 'month' => "DATE_FORMAT(" . self::PD . ", '%Y-%m-01')"][$group] ?? self::PD;
        $rows = $this->fetchAll("SELECT $expr AS bucket, COUNT(*) AS orders, SUM(o.total) AS revenue FROM pookies_orders o WHERE " . self::PAID . $this->demo() . ' AND ' . self::PD . " BETWEEN ? AND ? GROUP BY bucket ORDER BY bucket", [$r['from'], $r['to']]);
        $map = [];
        foreach ($rows as $x) { $map[$x['bucket']] = $x; }
        $labels = $rev = $ord = [];
        if ($group === 'day') {
            for ($d = new DateTimeImmutable($r['from']); $d <= new DateTimeImmutable($r['to']); $d = $d->modify('+1 day')) {
                $k = $d->format('Y-m-d'); $labels[] = $d->format('j M'); $rev[] = (float) ($map[$k]['revenue'] ?? 0); $ord[] = (int) ($map[$k]['orders'] ?? 0);
            }
        } else {
            foreach ($map as $k => $x) { $labels[] = date($group === 'month' ? 'M Y' : 'j M', strtotime($k)); $rev[] = (float) $x['revenue']; $ord[] = (int) $x['orders']; }
        }
        return ['labels' => $labels, 'revenue' => $rev, 'orders' => $ord];
    }

    // units and revenue for each cookie
    public function salesByProduct(array $r, int $limit = 50, string $orderBy = 'revenue', string $dir = 'DESC'): array
    {
        $order = $orderBy === 'units' ? 'units' : 'revenue'; $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
        $total = (float) $this->fetchValue('SELECT COALESCE(SUM(v.revenue),0) FROM ' . SALES_LINES . ' v WHERE v.sold_date BETWEEN ? AND ?' . $this->demo('v'), [$r['from'], $r['to']]);
        $rows = $this->fetchAll("SELECT p.id, p.name, SUM(v.units) AS units, SUM(v.revenue) AS revenue, SUM(CASE WHEN v.source = 'custom_box' THEN v.units ELSE 0 END) AS box_units, COUNT(DISTINCT v.order_id) AS orders
            FROM " . SALES_LINES . " v JOIN pookies_products p ON p.id = v.product_id WHERE v.sold_date BETWEEN ? AND ?" . $this->demo('v') . " GROUP BY p.id, p.name ORDER BY $order $dir, p.name LIMIT " . (int) $limit, [$r['from'], $r['to']]);
        $unitsAll = (float) $this->fetchValue('SELECT COALESCE(SUM(v.units),0) FROM ' . SALES_LINES . ' v WHERE v.sold_date BETWEEN ? AND ?' . $this->demo('v'), [$r['from'], $r['to']]);
        foreach ($rows as &$x) {
            $x['revenue_share'] = $total > 0 ? round($x['revenue'] / $total * 100, 1) : 0;
            $x['unit_share'] = $unitsAll > 0 ? round($x['units'] / $unitsAll * 100, 1) : 0;
        }
        unset($x);
        return $rows;
    }

    // cookies that didn't sell at all in the period
    public function unsoldProducts(array $r): array
    {
        return $this->fetchAll('SELECT p.id, p.name, p.stock_qty FROM pookies_products p WHERE p.is_active = 1 AND NOT EXISTS (SELECT 1 FROM ' . SALES_LINES . ' v WHERE v.product_id = p.id AND v.sold_date BETWEEN ? AND ?' . $this->demo('v') . ') ORDER BY p.name', [$r['from'], $r['to']]);
    }

    public function categoryRevenue(array $r): array
    {
        return $this->fetchAll('SELECT c.name, SUM(v.units) AS units, SUM(v.revenue) AS revenue FROM ' . SALES_LINES . ' v JOIN pookies_product_categories pc ON pc.product_id = v.product_id JOIN pookies_categories c ON c.id = pc.category_id
            WHERE v.sold_date BETWEEN ? AND ?' . $this->demo('v') . ' GROUP BY c.id, c.name ORDER BY revenue DESC', [$r['from'], $r['to']]);
    }

    public function orderPerformance(array $r): array
    {
        $paid = $this->fetchOne('SELECT COUNT(*) AS n, COALESCE(SUM(o.total),0) AS rev FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$r['from'], $r['to']]);
        $items = (float) $this->fetchValue('SELECT COALESCE(SUM(v.units),0) FROM ' . SALES_LINES . ' v WHERE v.sold_date BETWEEN ? AND ?' . $this->demo('v'), [$r['from'], $r['to']]);
        $cnt = fn(string $cond) => (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders o WHERE $cond" . $this->demo() . ' AND DATE(o.placed_at) BETWEEN ? AND ?', [$r['from'], $r['to']]);
        $pay = $this->fetchOne("SELECT SUM(p.status = 'success') AS ok, SUM(p.status IN ('failed','cancelled')) AS bad FROM pookies_payments p JOIN pookies_orders o ON o.id = p.order_id WHERE DATE(p.created_at) BETWEEN ? AND ?" . $this->demo(), [$r['from'], $r['to']]);
        $ok = (int) $pay['ok']; $bad = (int) $pay['bad'];
        return ['paid_orders' => (int) $paid['n'], 'revenue' => (float) $paid['rev'], 'aov' => $paid['n'] ? round($paid['rev'] / $paid['n'], 2) : 0.0,
                'items_per_order' => $paid['n'] ? round($items / $paid['n'], 2) : 0.0,
                'completed' => $cnt("o.status = 'delivered'"), 'cancelled' => $cnt("o.status = 'cancelled'"),
                'pending' => $cnt("o.payment_status = 'paid' AND o.status NOT IN ('delivered','cancelled')"),
                'unpaid' => $cnt("o.payment_status <> 'paid' AND o.status <> 'cancelled'"),
                'pay_ok' => $ok, 'pay_failed' => $bad, 'pay_success_rate' => ($ok + $bad) ? round($ok / ($ok + $bad) * 100, 1) : null];
    }

    // which days and hours people order the most
    public function peakTimes(array $r): array
    {
        $dow = $this->fetchAll('SELECT DAYOFWEEK(' . self::PD . ') AS d, COUNT(*) AS orders, SUM(o.total) AS revenue FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY d', [$r['from'], $r['to']]);
        $hr = $this->fetchAll('SELECT HOUR(COALESCE(o.paid_at, o.placed_at)) AS h, COUNT(*) AS orders FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY h ORDER BY h', [$r['from'], $r['to']]);
        $names = [1 => 'Sun', 2 => 'Mon', 3 => 'Tue', 4 => 'Wed', 5 => 'Thu', 6 => 'Fri', 7 => 'Sat'];
        $byDay = array_fill_keys(array_values($names), 0);
        foreach ($dow as $x) { $byDay[$names[(int) $x['d']]] = (int) $x['orders']; }
        $byHour = array_fill(0, 24, 0);
        foreach ($hr as $x) { $byHour[(int) $x['h']] = (int) $x['orders']; }
        return ['by_day' => $byDay, 'by_hour' => $byHour];
    }

    /* ---------- product performance ---------- */

    // units now vs the period before, so we can see what's going up or down
    public function productTrends(array $r): array
    {
        $rows = $this->fetchAll("SELECT p.id, p.name,
                COALESCE(SUM(CASE WHEN v.sold_date BETWEEN ? AND ? THEN v.units END), 0) AS units_now,
                COALESCE(SUM(CASE WHEN v.sold_date BETWEEN ? AND ? THEN v.units END), 0) AS units_prev,
                COALESCE(SUM(CASE WHEN v.sold_date BETWEEN ? AND ? THEN v.revenue END), 0) AS revenue_now
            FROM pookies_products p LEFT JOIN " . SALES_LINES . " v ON v.product_id = p.id" . ($this->hideDemo ? ' AND v.is_demo = 0' : '') . " WHERE p.is_active = 1 GROUP BY p.id, p.name",
            [$r['from'], $r['to'], $r['prev_from'], $r['prev_to'], $r['from'], $r['to']]);
        foreach ($rows as &$x) {
            $n = (int) $x['units_now']; $p = (int) $x['units_prev'];
            $x['change_pct'] = $p > 0 ? round(($n - $p) / $p * 100, 1) : null;
            $x['trend'] = $p === 0 && $n === 0 ? 'none' : ($p === 0 ? 'new' : ($n > $p * 1.15 ? 'up' : ($n < $p * 0.85 ? 'down' : 'flat')));
        }
        usort($rows, fn($a, $b) => $b['units_now'] <=> $a['units_now']);
        return $rows;
    }

    // cookies the same customer keeps buying again
    public function mostReordered(int $limit = 8): array
    {
        return $this->fetchAll('SELECT p.name, COUNT(*) AS repeat_customers FROM (SELECT v.user_id, v.product_id FROM ' . SALES_LINES . ' v' . ($this->hideDemo ? ' WHERE v.is_demo = 0' : '') . ' GROUP BY v.user_id, v.product_id HAVING COUNT(DISTINCT v.order_id) >= 2) x
            JOIN pookies_products p ON p.id = x.product_id GROUP BY p.id, p.name ORDER BY repeat_customers DESC LIMIT ' . (int) $limit);
    }

    /* ---------- customers ---------- */

    public function customerSpending(array $r): array
    {
        $top = $this->fetchAll("SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name, COUNT(*) AS orders, SUM(o.total) AS spent FROM pookies_orders o JOIN pookies_users u ON u.id = o.user_id
            WHERE " . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY u.id, u.first_name, u.last_name ORDER BY spent DESC LIMIT 10', [$r['from'], $r['to']]);
        $avg = $this->fetchOne('SELECT COUNT(DISTINCT o.user_id) AS customers, COALESCE(SUM(o.total),0) AS rev, COUNT(*) AS orders FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$r['from'], $r['to']]);
        $gap = $this->fetchValue('SELECT AVG(g) FROM (SELECT DATEDIFF(o.paid_at, (SELECT MAX(x.paid_at) FROM pookies_orders x WHERE x.user_id = o.user_id AND x.payment_status = \'paid\' AND x.paid_at < o.paid_at)) AS g
            FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND o.paid_at IS NOT NULL) t WHERE g IS NOT NULL');
        $c = (int) $avg['customers'];
        return ['top' => $top, 'avg_spend' => $c ? round($avg['rev'] / $c, 2) : 0.0, 'orders_per_customer' => $c ? round($avg['orders'] / $c, 2) : 0.0, 'avg_days_between' => $gap !== null ? round((float) $gap, 1) : null, 'buyers' => $c];
    }

    // new vs returning customers (new = their first paid order is in this period)
    public function newVsReturning(array $r): array
    {
        $rows = $this->fetchAll("SELECT CASE WHEN f.first_date BETWEEN ? AND ? THEN 'new' ELSE 'returning' END AS grp, COUNT(DISTINCT o.user_id) AS customers, COUNT(*) AS orders, SUM(o.total) AS revenue
            FROM pookies_orders o JOIN (SELECT user_id, MIN(DATE(COALESCE(paid_at, placed_at))) AS first_date FROM pookies_orders WHERE payment_status = 'paid' AND status <> 'cancelled' GROUP BY user_id) f ON f.user_id = o.user_id
            WHERE " . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY grp', [$r['from'], $r['to'], $r['from'], $r['to']]);
        $out = ['new' => ['customers' => 0, 'orders' => 0, 'revenue' => 0.0, 'aov' => 0.0], 'returning' => ['customers' => 0, 'orders' => 0, 'revenue' => 0.0, 'aov' => 0.0]];
        foreach ($rows as $x) { $out[$x['grp']] = ['customers' => (int) $x['customers'], 'orders' => (int) $x['orders'], 'revenue' => (float) $x['revenue'], 'aov' => $x['orders'] ? round($x['revenue'] / $x['orders'], 2) : 0.0]; }
        return $out;
    }

    // % of customers who ordered more than once
    public function repeatRate(): ?float
    {
        $r = $this->fetchOne('SELECT COUNT(*) AS buyers, SUM(n >= 2) AS repeaters FROM (SELECT o.user_id, COUNT(*) AS n FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' GROUP BY o.user_id) t');
        return $r['buyers'] ? round($r['repeaters'] / $r['buyers'] * 100, 1) : null;
    }

    // cookies that get bought together in the same order
    public function popularCombinations(array $r, int $limit = 8): array
    {
        return $this->fetchAll('SELECT pa.name AS a, pb.name AS b, COUNT(DISTINCT x.order_id) AS orders FROM ' . SALES_LINES . ' x JOIN ' . SALES_LINES . ' y ON y.order_id = x.order_id AND y.product_id > x.product_id
            JOIN pookies_products pa ON pa.id = x.product_id JOIN pookies_products pb ON pb.id = y.product_id WHERE x.sold_date BETWEEN ? AND ?' . $this->demo('x') . ' GROUP BY pa.id, pb.id, pa.name, pb.name ORDER BY orders DESC LIMIT ' . (int) $limit, [$r['from'], $r['to']]);
    }

    public function ordersOverTimeByGroup(array $r): array
    {
        $rows = $this->fetchAll("SELECT DATE_SUB(" . self::PD . ", INTERVAL WEEKDAY(" . self::PD . ") DAY) AS wk, CASE WHEN f.first_date >= DATE_SUB(" . self::PD . ", INTERVAL WEEKDAY(" . self::PD . ") DAY) THEN 'new' ELSE 'returning' END AS grp, COUNT(*) AS orders
            FROM pookies_orders o JOIN (SELECT user_id, MIN(DATE(COALESCE(paid_at, placed_at))) AS first_date FROM pookies_orders WHERE payment_status = 'paid' AND status <> 'cancelled' GROUP BY user_id) f ON f.user_id = o.user_id
            WHERE " . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY wk, grp ORDER BY wk', [$r['from'], $r['to']]);
        $labels = []; $new = []; $ret = [];
        foreach ($rows as $x) {
            $k = date('j M', strtotime($x['wk']));
            if (!isset($new[$k])) { $labels[] = $k; $new[$k] = 0; $ret[$k] = 0; }
            if ($x['grp'] === 'new') { $new[$k] = (int) $x['orders']; } else { $ret[$k] = (int) $x['orders']; }
        }
        return ['labels' => $labels, 'new' => array_values($new), 'returning' => array_values($ret)];
    }

    // people who did the flavour finder vs people who didn't
    public function finderComparison(): array
    {
        $rows = $this->fetchAll("SELECT (tp.flavour_finder_completed_at IS NOT NULL) AS finder, COUNT(DISTINCT u.id) AS customers, COUNT(o.id) AS orders, COALESCE(SUM(o.total),0) AS revenue
            FROM pookies_users u LEFT JOIN pookies_taste_profiles tp ON tp.user_id = u.id LEFT JOIN pookies_orders o ON o.user_id = u.id AND " . self::PAID . "
            WHERE u.role = 'customer'" . ($this->hideDemo ? ' AND u.is_demo = 0' : '') . ' GROUP BY finder');
        $out = [0 => ['customers' => 0, 'orders' => 0, 'revenue' => 0.0], 1 => ['customers' => 0, 'orders' => 0, 'revenue' => 0.0]];
        foreach ($rows as $x) { $out[(int) $x['finder']] = ['customers' => (int) $x['customers'], 'orders' => (int) $x['orders'], 'revenue' => (float) $x['revenue']]; }
        foreach ($out as &$g) { $g['orders_per_customer'] = $g['customers'] ? round($g['orders'] / $g['customers'], 2) : 0; $g['aov'] = $g['orders'] ? round($g['revenue'] / $g['orders'], 2) : 0; $g['revenue_per_customer'] = $g['customers'] ? round($g['revenue'] / $g['customers'], 2) : 0; }
        return ['completed' => $out[1], 'not_completed' => $out[0]];
    }

    // recommendations shown -> clicked -> added -> bought
    public function recommendationFunnel(array $r): array
    {
        $rows = $this->fetchAll("SELECT s.source, COUNT(DISTINCT CASE WHEN e.event_type = 'shown' THEN CONCAT(e.set_id, '-', e.product_id) END) AS shown,
                COUNT(DISTINCT CASE WHEN e.event_type = 'clicked' THEN CONCAT(e.set_id, '-', e.product_id) END) AS clicked,
                COUNT(DISTINCT CASE WHEN e.event_type = 'added_to_cart' THEN CONCAT(e.set_id, '-', e.product_id) END) AS added,
                COUNT(DISTINCT CASE WHEN e.event_type = 'purchased' THEN CONCAT(e.set_id, '-', e.product_id) END) AS purchased
            FROM pookies_recommendation_events e JOIN pookies_recommendation_sets s ON s.id = e.set_id WHERE DATE(e.created_at) BETWEEN ? AND ? GROUP BY s.source", [$r['from'], $r['to']]);
        $tot = ['shown' => 0, 'clicked' => 0, 'added' => 0, 'purchased' => 0];
        foreach ($rows as &$x) { foreach ($tot as $k => $_) { $x[$k] = (int) $x[$k]; $tot[$k] += $x[$k]; } $x['conversion'] = $x['shown'] ? round($x['purchased'] / $x['shown'] * 100, 1) : null; }
        $tot['conversion'] = $tot['shown'] ? round($tot['purchased'] / $tot['shown'] * 100, 1) : null;
        return ['rows' => $rows, 'total' => $tot];
    }

    /* ---------- cookie lab ---------- */

    private function boxPaidSql(): string { return "FROM pookies_order_items oi JOIN pookies_orders o ON o.id = oi.order_id JOIN pookies_custom_boxes cb ON cb.id = oi.custom_box_id WHERE oi.item_type = 'custom_box' AND " . self::PAID . $this->demo(); }

    public function boxSizeStats(array $r): array
    {
        return $this->fetchAll('SELECT cb.box_quantity AS size, COUNT(*) AS boxes, SUM(oi.line_total) AS revenue ' . $this->boxPaidSql() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY cb.box_quantity ORDER BY boxes DESC, size', [$r['from'], $r['to']]);
    }

    // cookie lab stats: box sizes, most picked flavours etc
    public function cookieLab(array $r): array
    {
        $sel = $this->fetchAll("SELECT p.id, p.name, SUM(e.event_type = 'flavour_added') AS added, SUM(e.event_type = 'flavour_removed') AS removed, SUM(e.event_type = 'flavour_changed') AS swapped
            FROM pookies_custom_box_events e JOIN pookies_products p ON p.id = e.product_id WHERE DATE(e.created_at) BETWEEN ? AND ? AND e.event_type IN ('flavour_added','flavour_removed','flavour_changed') GROUP BY p.id, p.name ORDER BY added DESC", [$r['from'], $r['to']]);
        $bought = $this->fetchAll("SELECT v.product_id, SUM(v.units) AS units FROM " . SALES_LINES . " v WHERE v.source = 'custom_box' AND v.sold_date BETWEEN ? AND ?" . $this->demo('v') . ' GROUP BY v.product_id', [$r['from'], $r['to']]);
        $b = []; foreach ($bought as $x) { $b[(int) $x['product_id']] = (int) $x['units']; }
        foreach ($sel as &$x) { $x['purchased_units'] = $b[(int) $x['id']] ?? 0; $x['kept_rate'] = $x['added'] > 0 ? round(min(100, $x['purchased_units'] / $x['added'] * 100), 1) : null; }
        $purchased = $this->fetchAll("SELECT p.name, SUM(v.units) AS units, SUM(v.revenue) AS revenue FROM " . SALES_LINES . " v JOIN pookies_products p ON p.id = v.product_id WHERE v.source = 'custom_box' AND v.sold_date BETWEEN ? AND ?" . $this->demo('v') . ' GROUP BY p.id, p.name ORDER BY units DESC', [$r['from'], $r['to']]);
        $combos = $this->fetchAll("SELECT pa.name AS a, pb.name AS b, COUNT(DISTINCT x.custom_box_id) AS boxes FROM " . SALES_LINES . " x JOIN " . SALES_LINES . " y ON y.custom_box_id = x.custom_box_id AND y.product_id > x.product_id
            JOIN pookies_products pa ON pa.id = x.product_id JOIN pookies_products pb ON pb.id = y.product_id WHERE x.source = 'custom_box' AND x.sold_date BETWEEN ? AND ?" . $this->demo('x') . ' GROUP BY pa.id, pb.id, pa.name, pb.name ORDER BY boxes DESC LIMIT 8', [$r['from'], $r['to']]);
        $summary = $this->fetchOne('SELECT COUNT(*) AS boxes, COALESCE(SUM(oi.line_total),0) AS revenue, COALESCE(AVG(oi.line_total),0) AS avg_value, COALESCE(AVG((SELECT COUNT(DISTINCT i.product_id) FROM pookies_custom_box_items i WHERE i.custom_box_id = cb.id)),0) AS avg_distinct '
            . $this->boxPaidSql() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$r['from'], $r['to']]);
        $trend = $this->fetchAll('SELECT ' . self::PD . ' AS d, COUNT(*) AS boxes ' . $this->boxPaidSql() . ' AND ' . self::PD . ' BETWEEN ? AND ? GROUP BY d ORDER BY d', [$r['from'], $r['to']]);
        $abandoned = $this->abandoned($r);
        return ['selected' => $sel, 'purchased' => $purchased, 'sizes' => $this->boxSizeStats($r), 'combos' => $combos, 'summary' => $summary, 'trend' => $trend, 'abandoned' => $abandoned];
    }

    // people who picked flavours in the lab but never added the box to cart
    public function abandoned(array $r): array
    {
        $sessions = $this->fetchAll("SELECT e.session_id, COUNT(*) AS picks FROM pookies_custom_box_events e WHERE e.event_type = 'flavour_added' AND DATE(e.created_at) BETWEEN ? AND ? AND e.session_id IS NOT NULL
            AND NOT EXISTS (SELECT 1 FROM pookies_custom_box_events x WHERE x.session_id = e.session_id AND x.event_type = 'added_to_cart') GROUP BY e.session_id", [$r['from'], $r['to']]);
        $started = (int) $this->fetchValue("SELECT COUNT(DISTINCT e.session_id) FROM pookies_custom_box_events e WHERE e.event_type = 'flavour_added' AND DATE(e.created_at) BETWEEN ? AND ?", [$r['from'], $r['to']]);
        $top = $this->fetchAll("SELECT p.name, COUNT(*) AS picks FROM pookies_custom_box_events e JOIN pookies_products p ON p.id = e.product_id WHERE e.event_type = 'flavour_added' AND DATE(e.created_at) BETWEEN ? AND ?
            AND NOT EXISTS (SELECT 1 FROM pookies_custom_box_events x WHERE x.session_id = e.session_id AND x.event_type = 'added_to_cart') GROUP BY p.id, p.name ORDER BY picks DESC LIMIT 5", [$r['from'], $r['to']]);
        return ['sessions' => count($sessions), 'started' => $started, 'rate' => $started ? round(count($sessions) / $started * 100, 1) : null, 'top' => $top];
    }

    /* ---------- inventory & production intelligence ---------- */

    // how fast each cookie is selling and roughly when it'll run out
    // it's just an estimate from the last 7 days, not a proper forecast
    public function inventoryIntelligence(): array
    {
        $rows = $this->fetchAll('SELECT p.id, p.name, p.stock_qty, p.low_stock_threshold, p.is_active,
                COALESCE(SUM(CASE WHEN v.sold_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) THEN v.units END), 0) AS u7,
                COALESCE(SUM(CASE WHEN v.sold_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 34 DAY) AND DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN v.units END), 0) AS u28,
                COALESCE(SUM(CASE WHEN v.sold_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) THEN v.units END), 0) AS u30,
                MAX(v.sold_date) AS last_sale
            FROM pookies_products p LEFT JOIN ' . SALES_LINES . ' v ON v.product_id = p.id' . ($this->hideDemo ? ' AND v.is_demo = 0' : '') . ' WHERE p.is_active = 1 GROUP BY p.id, p.name, p.stock_qty, p.low_stock_threshold, p.is_active ORDER BY p.name');
        foreach ($rows as &$x) {
            $x['avg7'] = round($x['u7'] / 7, 2); $x['avg28'] = round($x['u28'] / 28, 2);
            $x['expected_7d'] = (int) round($x['avg7'] * 7);
            $x['cover_days'] = $x['avg7'] > 0 ? round($x['stock_qty'] / $x['avg7'], 1) : null;
            $x['days_since_sale'] = $x['last_sale'] ? (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($x['last_sale']))->days : null;
            $flags = [];
            if ($x['stock_qty'] <= $x['low_stock_threshold']) { $flags[] = 'low_stock'; }
            if ($x['avg7'] >= 1 && $x['avg28'] > 0 && $x['avg7'] >= 1.5 * $x['avg28']) { $flags[] = 'fast'; }
            if ($x['cover_days'] !== null && $x['cover_days'] < 3 && $x['avg7'] >= 1) { $flags[] = 'replenish'; }
            if ($x['stock_qty'] > 0 && $x['u30'] === 0 && $x['u28'] === 0 && $x['u7'] === 0) { $flags[] = 'slow'; }
            if ($x['avg28'] > 0 && $x['avg7'] <= 0.5 * $x['avg28']) { $flags[] = 'slowing'; }
            $x['flags'] = $flags;
        }
        return $rows;
    }

    public function recentOrders(int $limit = 8): array
    {
        return $this->fetchAll('SELECT o.id, o.order_number, o.customer_name, o.total, o.status, o.payment_status, o.placed_at, o.is_demo FROM pookies_orders o WHERE 1=1' . $this->demo() . ' ORDER BY o.id DESC LIMIT ' . (int) $limit);
    }

    public function totalPaidOrders(?string $from = null, ?string $to = null): int
    {
        if ($from && $to) { return (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_orders o WHERE ' . self::PAID . $this->demo() . ' AND ' . self::PD . ' BETWEEN ? AND ?', [$from, $to]); }
        return (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_orders o WHERE ' . self::PAID . $this->demo());
    }
}
