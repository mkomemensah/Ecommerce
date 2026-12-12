<?php

/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - I used AI to structure how the featured product could be retrieved,
 *   how its information could be passed to the relevant view and how the
 *   feature could connect to the product catalogue.
 * - I also used AI to troubleshoot issues involving the retrieval and display
 *   of the featured cookie, particularly where product information was
 *   not appearing as expected.
 *
 * Independently developed:
 * - Coming up with the Cookie of the Week concept.
 * - Deciding how the featured cookie should be presented.
 * - Determining what product information should be highlighted.
 * - Deciding where the feature should appear on the website.
 * - Testing the feature and reviewing its presentation.
 *
 * Also applies to: controllers/FeaturedCookieController.php,
 * views/cookie_of_the_week.php
 */


// cookie of the week
class FeaturedCookieClass extends db_class
{
    // the one showing right now, or null
    public function current(): ?array
    {
        $f = $this->fetchOne('SELECT * FROM pookies_featured_products WHERE is_active = 1 AND starts_at <= NOW() AND ends_at >= NOW() ORDER BY starts_at DESC LIMIT 1');
        if ($f) {
            $f['product'] = (new ProductClass())->getById((int) $f['product_id']);
            if ($f['product'] && $f['product']['is_active']) { return $f; }
        }
        return $this->autoPick();
    }

    // if admin didn't pick one, rotate through the cookies, one per week
    // same week = same cookie for everyone
    private function autoPick(): ?array
    {
        $ids = array_map('intval', array_column($this->fetchAll('SELECT id FROM pookies_products WHERE is_active = 1 AND stock_qty > 0 ORDER BY id'), 'id'));
        if (!$ids) { return null; }
        $now = now_accra();
        $week = (int) $now->format('o') * 53 + (int) $now->format('W');
        $product = (new ProductClass())->getById($ids[$week % count($ids)]);
        if (!$product) { return null; }
        $start = $now->modify('monday this week')->setTime(0, 0);
        return ['id' => 0, 'product_id' => $product['id'], 'title' => 'Cookie of the Week', 'promo_description' => null,
            'starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $start->modify('+6 days')->setTime(23, 59, 59)->format('Y-m-d H:i:s'),
            'is_active' => 1, 'is_auto' => true, 'product' => $product];
    }

    public function all(): array
    {
        return $this->fetchAll("SELECT f.*, p.name AS product_name, CASE WHEN f.is_active = 0 THEN 'inactive' WHEN f.ends_at < NOW() THEN 'ended' WHEN f.starts_at > NOW() THEN 'scheduled' ELSE 'live' END AS state
            FROM pookies_featured_products f JOIN pookies_products p ON p.id = f.product_id ORDER BY f.starts_at DESC");
    }

    public function find(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_featured_products WHERE id = ?', [$id]); }

    public function save(array $d, ?int $id, ?int $adminId): array
    {
        $pid = (int) ($d['product_id'] ?? 0);
        $start = strtotime((string) ($d['starts_at'] ?? '')); $end = strtotime((string) ($d['ends_at'] ?? ''));
        if (!$this->fetchValue('SELECT id FROM pookies_products WHERE id = ? AND deleted_at IS NULL', [$pid])) { return ['ok' => false, 'errors' => ['Choose a product.']]; }
        if (!$start || !$end || $end <= $start) { return ['ok' => false, 'errors' => ['Choose a start date and a later end date.']]; }
        $now = now_accra()->getTimestamp();
        if ($end <= $now) { return ['ok' => false, 'errors' => ['The end date has already passed. A feature must end in the future.']]; }
        $prev = $id ? $this->find($id) : null;
        if ($start < strtotime('today') && (!$prev || strtotime($prev['starts_at']) !== $start)) { return ['ok' => false, 'errors' => ['A new feature can\'t start in the past. Choose now or later.']]; }
        if (!(int) $this->fetchValue('SELECT is_active FROM pookies_products WHERE id = ?', [$pid])) { return ['ok' => false, 'errors' => ['That cookie is hidden from the shop. Put it on sale first, then feature it.']]; }
        if (!empty($d['is_active']) && ($clash = $this->fetchOne('SELECT f.starts_at, f.ends_at, p.name FROM pookies_featured_products f JOIN pookies_products p ON p.id = f.product_id WHERE f.is_active = 1 AND f.id <> ? AND f.starts_at < ? AND f.ends_at > ? LIMIT 1',
                [$id ?? 0, date('Y-m-d H:i:s', $end), date('Y-m-d H:i:s', $start)]))) {
            return ['ok' => false, 'errors' => ['Only one Cookie of the Week at a time: ' . $clash['name'] . ' is already featured ' . date('j M', strtotime($clash['starts_at'])) . ' - ' . date('j M', strtotime($clash['ends_at'])) . '.']];
        }
        $vals = [$pid, mb_substr(trim($d['title'] ?? '') ?: 'Cookie of the Week', 0, 160), trim($d['promo_description'] ?? ''), date('Y-m-d H:i:s', $start), date('Y-m-d H:i:s', $end), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $this->execute('UPDATE pookies_featured_products SET product_id=?, title=?, promo_description=?, starts_at=?, ends_at=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
        else { $this->execute('INSERT INTO pookies_featured_products (product_id, title, promo_description, starts_at, ends_at, is_active, created_by) VALUES (?,?,?,?,?,?,?)', array_merge($vals, [$adminId])); }
        return ['ok' => true, 'errors' => []];
    }

    public function delete(int $id): void { $this->execute('DELETE FROM pookies_featured_products WHERE id = ?', [$id]); }
}
