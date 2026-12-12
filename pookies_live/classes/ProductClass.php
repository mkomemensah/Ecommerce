<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * -
 * 
 * - I used AI to help structure queries that retrieve products from the database,
 *   including retrieving products by category or brand and displaying individual
 *   product information.
 * - For the search functionality, I used AI to help me work through how submitted
 *   search terms could be used to retrieve matching products.
 * - * - Where I encountered errors involving variables, database results or PHP views,
 *   I shared the relevant code and asked AI to help correct the implementation.
 *
 * Independently developed:
 * - Deciding how products should be organised and displayed.
 * - Determining the categories and brands required.
 * - Deciding what information customers should see on product pages.
 * - Defining how customers should search and browse products.
 * - Testing the catalogue and checking displayed information.
 *
 * Also applies to: classes/CategoryClass.php, classes/BrandClass.php,
 * controllers/ProductController.php, controllers/CategoryController.php,
 * controllers/BrandController.php, views/home.php, views/all_products.php,
 * views/single_product.php, views/search_results.php, js/home.js
 */



// products: add / edit, shop search and filters, stock rules
// all sql is prepared so nothing typed goes straight into a query
class ProductClass extends db_class
{
    // "is it available" is worked out in sql so every page agrees (stock, limited runs, dates)
    private const SELECT = "
        SELECT p.*, b.name AS brand_name,
          fa.chocolate_level, fa.chocolate_type, fa.fruity_level, fa.nutty_level, fa.classic_level, fa.sweetness_level, fa.richness_level, fa.texture,
          CASE
            WHEN p.is_active = 0 THEN 'unavailable'
            WHEN p.is_limited_edition = 1 AND ((p.limited_starts_at IS NOT NULL AND p.limited_starts_at > NOW()) OR (p.limited_ends_at IS NOT NULL AND p.limited_ends_at < NOW())) THEN 'unavailable'
            WHEN p.is_limited_edition = 1 AND p.limited_quantity IS NOT NULL AND p.limited_sold >= p.limited_quantity THEN 'sold_out'
            WHEN p.stock_qty <= 0 THEN 'out_of_stock'
            WHEN p.stock_qty <= p.low_stock_threshold THEN 'low_stock'
            ELSE 'in_stock'
          END AS stock_status,
          CASE
            WHEN p.is_active = 0 THEN 0
            WHEN p.is_limited_edition = 1 AND ((p.limited_starts_at IS NOT NULL AND p.limited_starts_at > NOW()) OR (p.limited_ends_at IS NOT NULL AND p.limited_ends_at < NOW())) THEN 0
            WHEN p.is_limited_edition = 1 AND p.limited_quantity IS NOT NULL THEN GREATEST(0, LEAST(p.stock_qty, p.limited_quantity - p.limited_sold))
            ELSE GREATEST(0, p.stock_qty)
          END AS available_qty,
          (SELECT AVG(r.rating) FROM pookies_reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS avg_rating,
          (SELECT COUNT(*) FROM pookies_reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS review_count,
          (SELECT COALESCE(SUM(v.units), 0) FROM " . SALES_LINES . " v WHERE v.product_id = p.id) AS units_sold
        FROM pookies_products p
        LEFT JOIN pookies_brands b ON b.id = p.brand_id AND b.deleted_at IS NULL
        LEFT JOIN pookies_flavour_attributes fa ON fa.product_id = p.id
    ";

    /* ---------- reads ---------- */

    public function getById(int $id): ?array { return $this->fetchOne(self::SELECT . ' WHERE p.id = ?', [$id]); }

    public function getBySlug(string $slug): ?array { return $this->fetchOne(self::SELECT . ' WHERE p.slug = ? AND p.is_active = 1', [$slug]); }

    public function getByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) { return []; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->fetchAll(self::SELECT . " WHERE p.id IN ($in)", $ids);
        $map = [];
        foreach ($rows as $r) { $map[(int) $r['id']] = $r; }
        return $map;
    }

    public function getFeatured(int $limit = 8): array
    {
        return $this->fetchAll(self::SELECT . ' WHERE p.is_active = 1 AND p.is_featured = 1 ORDER BY p.id ASC LIMIT ' . max(1, min(50, $limit)));
    }

    // best sellers from real sales, or featured / newest if nothing has sold yet
    public function getPopular(int $limit = 4): array
    {
        $rows = $this->fetchAll(self::SELECT . ' WHERE p.is_active = 1 HAVING units_sold > 0 ORDER BY units_sold DESC, p.id LIMIT ' . max(1, min(50, $limit)));
        return $rows ?: $this->getFeatured($limit);
    }

    public function getLimitedEdition(int $limit = 4): array
    {
        return $this->fetchAll(self::SELECT . " WHERE p.is_active = 1 AND p.is_limited_edition = 1
            AND (p.limited_starts_at IS NULL OR p.limited_starts_at <= NOW()) AND (p.limited_ends_at IS NULL OR p.limited_ends_at >= NOW())
            ORDER BY p.limited_ends_at ASC LIMIT " . max(1, min(50, $limit)));
    }

    public function getRelated(int $productId, int $limit = 4): array
    {
        return $this->fetchAll(self::SELECT . ' WHERE p.is_active = 1 AND p.id <> ? AND EXISTS (
                SELECT 1 FROM pookies_product_categories a JOIN pookies_product_categories b2 ON b2.category_id = a.category_id
                WHERE a.product_id = ? AND b2.product_id = p.id) ORDER BY p.is_featured DESC, p.id LIMIT ' . max(1, min(12, $limit)), [$productId, $productId]);
    }

    public function getImages(int $productId): array
    {
        return $this->fetchAll('SELECT * FROM pookies_product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$productId]);
    }

    public function getCategoryIds(int $productId): array
    {
        return array_map('intval', array_column($this->fetchAll('SELECT category_id FROM pookies_product_categories WHERE product_id = ?', [$productId]), 'category_id'));
    }

    public function getCategoryNames(int $productId): array
    {
        return $this->fetchAll('SELECT c.name, c.slug FROM pookies_categories c JOIN pookies_product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ? AND c.deleted_at IS NULL ORDER BY c.sort_order', [$productId]);
    }

    // diet labels (only verified ones unless it's for admin)
    public function getDietary(int $productId, bool $all = false): array
    {
        return $this->fetchAll('SELECT d.id, d.name, d.slug, pd.is_verified FROM pookies_dietary_attributes d JOIN pookies_product_dietary_attributes pd ON pd.attribute_id = d.id
                                WHERE pd.product_id = ?' . ($all ? '' : ' AND pd.is_verified = 1') . ' ORDER BY d.name', [$productId]);
    }

    public function allDietaryAttributes(): array { return $this->fetchAll('SELECT * FROM pookies_dietary_attributes ORDER BY name'); }

    // diet options real products actually have
    public function dietaryOptionsInUse(): array
    {
        return $this->fetchAll('SELECT DISTINCT d.id, d.name, d.slug FROM pookies_dietary_attributes d
            JOIN pookies_product_dietary_attributes pd ON pd.attribute_id = d.id AND pd.is_verified = 1
            JOIN pookies_products p ON p.id = pd.product_id AND p.is_active = 1 ORDER BY d.name');
    }

    public function cookieLabProducts(): array
    {
        $rows = $this->fetchAll(self::SELECT . ' WHERE p.is_active = 1 AND p.is_cookie_lab_eligible = 1 ORDER BY p.name');
        foreach ($rows as &$r) { $r['dietary'] = $this->getDietary((int) $r['id']); }
        return $rows;
    }

    // the shop search: q, category, flavour, price, diet, sort
    public function search(array $f, int $page = 1, int $perPage = 12): array
    {
        $where = ['p.is_active = 1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
            $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ? OR p.flavour_notes LIKE ? OR EXISTS (
                SELECT 1 FROM pookies_product_categories pc JOIN pookies_categories c ON c.id = pc.category_id WHERE pc.product_id = p.id AND c.deleted_at IS NULL AND c.name LIKE ?))';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) {
            $where[] = 'EXISTS (SELECT 1 FROM pookies_product_categories pc JOIN pookies_categories c ON c.id = pc.category_id WHERE pc.product_id = p.id AND c.deleted_at IS NULL AND c.slug = ?)';
            $params[] = (string) $f['category'];
        }
        $flavourCols = ['chocolate' => 'fa.chocolate_level', 'fruity' => 'fa.fruity_level', 'nutty' => 'fa.nutty_level', 'classic' => 'fa.classic_level'];
        if (!empty($f['flavour']) && isset($flavourCols[$f['flavour']])) { $where[] = $flavourCols[$f['flavour']] . ' >= 3'; }
        if (isset($f['min']) && $f['min'] !== '' && is_numeric($f['min'])) { $where[] = 'p.price >= ?'; $params[] = (float) $f['min']; }
        if (isset($f['max']) && $f['max'] !== '' && is_numeric($f['max'])) { $where[] = 'p.price <= ?'; $params[] = (float) $f['max']; }
        if (!empty($f['diet'])) {
            $where[] = 'EXISTS (SELECT 1 FROM pookies_product_dietary_attributes pd JOIN pookies_dietary_attributes d ON d.id = pd.attribute_id WHERE pd.product_id = p.id AND pd.is_verified = 1 AND d.slug = ?)';
            $params[] = (string) $f['diet'];
        }
        if (!empty($f['limited'])) { $where[] = 'p.is_limited_edition = 1'; }
        $order = ['price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'popular' => 'units_sold DESC, p.is_featured DESC',
                  'newest' => 'p.created_at DESC, p.id DESC'][$f['sort'] ?? ''] ?? 'p.is_featured DESC, p.name ASC';
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_products p LEFT JOIN pookies_flavour_attributes fa ON fa.product_id = p.id WHERE ' . $whereSql, $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(self::SELECT . " WHERE $whereSql ORDER BY $order LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset, $params);
        return ['items' => $items, 'total' => $total];
    }

    // counts a product view
    public function logView(int $productId, ?int $userId, string $visitor): void
    {
        // only count one view per person per product per hour
        $recent = $this->fetchValue('SELECT id FROM pookies_product_view_events WHERE product_id = ? AND session_id = ? AND viewed_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) LIMIT 1', [$productId, $visitor]);
        if (!$recent) { $this->execute('INSERT INTO pookies_product_view_events (product_id, user_id, session_id) VALUES (?,?,?)', [$productId, $userId, $visitor]); }
    }

    /* ---------- admin ---------- */

    public function listAdmin(string $q = '', int $limit = 25, int $offset = 0): array
    {
        $like = '%' . $q . '%';
        return $this->fetchAll('SELECT p.id, p.sku, p.name, p.price, p.stock_qty, p.low_stock_threshold, p.is_active, p.is_featured, p.is_limited_edition, p.primary_image,
                (SELECT GROUP_CONCAT(c.name SEPARATOR ", ") FROM pookies_categories c JOIN pookies_product_categories pc ON pc.category_id = c.id WHERE pc.product_id = p.id AND c.deleted_at IS NULL) AS categories
            FROM pookies_products p WHERE p.deleted_at IS NULL AND (? = "" OR p.name LIKE ? OR p.sku LIKE ?) ORDER BY p.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset, [$q, $like, $like]);
    }

    public function countAdmin(string $q = ''): int
    {
        $like = '%' . $q . '%';
        return (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_products WHERE deleted_at IS NULL AND (? = "" OR name LIKE ? OR sku LIKE ?)', [$q, $like, $like]);
    }

    // makes the url name unique (salted-caramel-2 etc)
    private function uniqueSlug(string $base, ?int $ignoreId): string
    {
        $slug = $base; $i = 2;
        while ($this->fetchValue('SELECT id FROM pookies_products WHERE slug = ? AND id <> ?', [$slug, $ignoreId ?? 0])) { $slug = $base . '-' . $i++; }
        return $slug;
    }

    // cookie name => photo, for the admin pages
    public function thumbMap(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT name, primary_image FROM pookies_products') as $r) { $out[$r['name']] = product_image($r['primary_image']); }
        return $out;
    }

    // all the cookie ids in use
    public function skuMap(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT sku, name FROM pookies_products') as $r) { $out[strtoupper($r['sku'])] = $r['name']; }
        return $out;
    }

    // the next free cookie id e.g. PK-015
    public function nextSku(?string $like = null): string
    {
        return self::nextSkuFrom(array_keys($this->skuMap()), $like);
    }

    public static function nextSkuFrom(array $used, ?string $like = null): string
    {
        $used = array_map('strtoupper', $used);
        $like = strtoupper(trim((string) $like));
        if (!preg_match('/^(.*?)(\d+)$/', $like, $m)) {
            // no number typed: use the series most cookies already follow (PK-001 style), or start one
            $prefixes = [];
            foreach ($used as $u) { if (preg_match('/^(.*?)(\d+)$/', $u, $x)) { $prefixes[$x[1]] = ($prefixes[$x[1]] ?? 0) + 1; } }
            arsort($prefixes);
            $m = [0, $like !== '' ? $like : (array_key_first($prefixes) ?? 'PK-'), '000'];
        }
        [$prefix, $width] = [$m[1], max(3, strlen($m[2]))];
        $max = 0;
        foreach ($used as $u) {
            if (str_starts_with($u, $prefix) && preg_match('/^\d+$/', substr($u, strlen($prefix)))) { $max = max($max, (int) substr($u, strlen($prefix))); }
        }
        do { $next = $prefix . str_pad((string) ++$max, $width, '0', STR_PAD_LEFT); } while (in_array($next, $used, true));
        return $next;
    }

    // the one line on the shop card, or the first sentence of the description
    public static function cardLine(string $short, string $description): string
    {
        $short = trim($short);
        if ($short !== '') { return mb_substr($short, 0, 120); }
        $d = trim(preg_replace('/\s+/u', ' ', $description));
        if ($d === '') { return ''; }
        $first = preg_match('/^.+?[.!?](?=\s|$)/u', $d, $m) ? $m[0] : $d;
        if (mb_strlen($first) <= 120) { return $first; }
        $cut = mb_substr($first, 0, 117);
        $sp = mb_strrpos($cut, ' ');
        return rtrim($sp > 60 ? mb_substr($cut, 0, $sp) : $cut, " ,;:-") . '...';
    }

    // add or edit a product
    public function save(array $d, ?int $id, ?int $adminId): array
    {
        $errors = [];
        if ($id && $this->fetchValue('SELECT deleted_at FROM pookies_products WHERE id = ?', [$id])) { return ['ok' => false, 'errors' => ['That cookie has been deleted. Restore it first.']]; }
        $name = trim($d['name'] ?? ''); $sku = strtoupper(trim($d['sku'] ?? ''));
        if ($name === '' || mb_strlen($name) > 160) { $errors[] = 'Enter a product name (max 160 characters).'; }
        if ($sku === '' || mb_strlen($sku) > 40) { $errors[] = 'Enter a SKU (max 40 characters).'; }
        if (!isset($d['price']) || !is_numeric($d['price']) || (float) $d['price'] <= 0) { $errors[] = 'Enter a price above GHS 0.'; }
        if ($sku !== '' && ($taken = $this->fetchValue('SELECT CONCAT(name, IF(deleted_at IS NULL, "", " (deleted)")) FROM pookies_products WHERE sku = ? AND id <> ?', [$sku, $id ?? 0]))) { $errors[] = 'The cookie ID ' . $sku . ' is already used by ' . $taken . '. The next free ID is ' . $this->nextSku($sku) . '.'; }
        $stock = max(0, (int) ($d['stock_qty'] ?? 0));
        $limited = !empty($d['is_limited_edition']) ? 1 : 0;
        $lStart = $limited && !empty($d['limited_starts_at']) ? date('Y-m-d H:i:s', strtotime($d['limited_starts_at'])) : null;
        $lEnd = $limited && !empty($d['limited_ends_at']) ? date('Y-m-d H:i:s', strtotime($d['limited_ends_at'])) : null;
        if ($lStart && $lEnd && $lEnd < $lStart) { $errors[] = 'The limited-edition end date must be after the start date.'; }
        $prevEnd = $id ? $this->fetchValue('SELECT limited_ends_at FROM pookies_products WHERE id = ?', [$id]) : null;
        if ($lEnd && $lEnd < now_accra()->format('Y-m-d H:i:s') && $prevEnd !== $lEnd) { $errors[] = 'The limited-edition end date has already passed.'; }
        if ($limited && ($d['limited_quantity'] ?? '') !== '' && (int) $d['limited_quantity'] < 1) { $errors[] = 'Limited quantity must be at least 1 (or leave it blank).'; }
        foreach (['chocolate_level' => 'Chocolate', 'fruity_level' => 'Fruity', 'nutty_level' => 'Nutty', 'classic_level' => 'Classic', 'sweetness_level' => 'Sweetness', 'richness_level' => 'Richness'] as $k => $l) {
            if (isset($d[$k]) && !preg_match('/^[0-5]$/', trim((string) $d[$k]))) { $errors[] = $l . ' taste score must be a whole number from 0 to 5.'; }
        }
        if ($errors) { return ['ok' => false, 'errors' => $errors]; }

        $vals = [
            ($d['brand_id'] ?? '') !== '' ? (int) $d['brand_id'] : null, $sku, $name,
            self::cardLine($d['short_description'] ?? '', $d['description'] ?? ''), trim($d['description'] ?? ''), trim($d['ingredients'] ?? ''),
            mb_substr(trim($d['allergens'] ?? ''), 0, 255), mb_substr(trim($d['flavour_notes'] ?? ''), 0, 255), mb_substr(trim($d['texture_notes'] ?? ''), 0, 255),
            round((float) $d['price'], 2), round(max(0, (float) ($d['box_surcharge'] ?? 0)), 2), max(0, (int) ($d['low_stock_threshold'] ?? 10)),
            !empty($d['is_active']) ? 1 : 0, !empty($d['is_featured']) ? 1 : 0, !empty($d['is_cookie_lab_eligible']) ? 1 : 0,
            $limited, $lStart, $lEnd, $limited && ($d['limited_quantity'] ?? '') !== '' ? max(0, (int) $d['limited_quantity']) : null,
        ];
        $this->begin();
        try {
            if ($id) {
                $slug = $this->uniqueSlug(slugify($name), $id);
                $this->execute('UPDATE pookies_products SET brand_id=?, sku=?, name=?, short_description=?, description=?, ingredients=?, allergens=?, flavour_notes=?, texture_notes=?,
                    price=?, box_surcharge=?, low_stock_threshold=?, is_active=?, is_featured=?, is_cookie_lab_eligible=?, is_limited_edition=?, limited_starts_at=?, limited_ends_at=?, limited_quantity=?, slug=? WHERE id=?',
                    array_merge($vals, [$slug, $id]));
                $current = (int) $this->fetchValue('SELECT stock_qty FROM pookies_products WHERE id = ?', [$id]);
                if ($current !== $stock) { (new InventoryClass())->setStock($id, $stock, 'Edited in product form', $adminId, true); }
            } else {
                $slug = $this->uniqueSlug(slugify($name), null);
                $id = $this->insert('INSERT INTO pookies_products (brand_id, sku, name, short_description, description, ingredients, allergens, flavour_notes, texture_notes,
                    price, box_surcharge, low_stock_threshold, is_active, is_featured, is_cookie_lab_eligible, is_limited_edition, limited_starts_at, limited_ends_at, limited_quantity, slug, stock_qty)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)', array_merge($vals, [$slug]));
                if ($stock > 0) { (new InventoryClass())->setStock($id, $stock, 'Opening stock', $adminId, true); }
            }
            $this->syncRelations($id, $d);
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            log_error('Product save failed: ' . $e->getMessage());
            return ['ok' => false, 'errors' => ['The product could not be saved.']];
        }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    // saves the categories, diet labels and flavours for a product
    private function syncRelations(int $id, array $d): void
    {
        $this->execute('DELETE FROM pookies_product_categories WHERE product_id = ?', [$id]);
        foreach (array_unique(array_map('intval', (array) ($d['category_ids'] ?? []))) as $cid) {
            $this->execute('INSERT IGNORE INTO pookies_product_categories (product_id, category_id) VALUES (?,?)', [$id, $cid]);
        }
        $this->execute('DELETE FROM pookies_product_dietary_attributes WHERE product_id = ?', [$id]);
        foreach (array_unique(array_map('intval', (array) ($d['dietary_ids'] ?? []))) as $did) {
            $verified = in_array($did, array_map('intval', (array) ($d['dietary_verified'] ?? [])), true) ? 1 : 0;
            $this->execute('INSERT INTO pookies_product_dietary_attributes (product_id, attribute_id, is_verified) VALUES (?,?,?)', [$id, $did, $verified]);
        }
        $lvl = fn(string $k): int => max(0, min(5, (int) ($d[$k] ?? 0)));
        $types = array_intersect((array) ($d['chocolate_type'] ?? []), ['milk', 'dark', 'white']);
        $tex = in_array($d['texture'] ?? '', ['chewy', 'gooey', 'crispy', 'soft'], true) ? $d['texture'] : 'chewy';
        $this->execute('INSERT INTO pookies_flavour_attributes (product_id, chocolate_level, chocolate_type, fruity_level, nutty_level, classic_level, sweetness_level, richness_level, texture)
            VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE chocolate_level=VALUES(chocolate_level), chocolate_type=VALUES(chocolate_type), fruity_level=VALUES(fruity_level),
            nutty_level=VALUES(nutty_level), classic_level=VALUES(classic_level), sweetness_level=VALUES(sweetness_level), richness_level=VALUES(richness_level), texture=VALUES(texture)',
            [$id, $lvl('chocolate_level'), $types ? implode(',', $types) : null, $lvl('fruity_level'), $lvl('nutty_level'), $lvl('classic_level'), $lvl('sweetness_level'), $lvl('richness_level'), $tex]);
    }

    public function addImage(int $productId, string $path, string $alt): void
    {
        $has = (int) $this->fetchValue('SELECT COUNT(*) FROM pookies_product_images WHERE product_id = ?', [$productId]);
        $this->execute('INSERT INTO pookies_product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?,?,?,?,?)', [$productId, $path, $alt, $has === 0 ? 1 : 0, $has]);
        if ($has === 0) { $this->execute('UPDATE pookies_products SET primary_image = ? WHERE id = ?', [$path, $productId]); }
    }

    public function setPrimaryImage(int $productId, int $imageId): void
    {
        $img = $this->fetchOne('SELECT image_path FROM pookies_product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]);
        if (!$img) { return; }
        $this->execute('UPDATE pookies_product_images SET is_primary = (id = ?) WHERE product_id = ?', [$imageId, $productId]);
        $this->execute('UPDATE pookies_products SET primary_image = ? WHERE id = ?', [$img['image_path'], $productId]);
    }

    public function deleteImage(int $productId, int $imageId): void
    {
        $img = $this->fetchOne('SELECT image_path, is_primary FROM pookies_product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]);
        if (!$img) { return; }
        $this->execute('DELETE FROM pookies_product_images WHERE id = ?', [$imageId]);
        if (str_starts_with($img['image_path'], 'uploads/')) { @unlink(BASE_PATH . '/' . $img['image_path']); }
        if ($img['is_primary']) {
            $next = $this->fetchOne('SELECT id FROM pookies_product_images WHERE product_id = ? ORDER BY sort_order, id LIMIT 1', [$productId]);
            if ($next) { $this->setPrimaryImage($productId, (int) $next['id']); }
            else { $this->execute('UPDATE pookies_products SET primary_image = NULL WHERE id = ?', [$productId]); }
        }
    }

    // safe delete: off the shop and the admin lists straight away, but past orders, receipts, reviews and photos all stay.
    // it comes out of carts too so nobody tries to buy it
    public function delete(int $id): bool
    {
        $n = $this->execute('UPDATE pookies_products SET deleted_at = NOW(), is_active = 0, is_featured = 0 WHERE id = ? AND deleted_at IS NULL', [$id]);
        if ($n > 0) {
            $this->execute("DELETE FROM pookies_cart_items WHERE item_type = 'product' AND product_id = ?", [$id]);
            $this->execute('UPDATE pookies_featured_products SET is_active = 0 WHERE product_id = ?', [$id]);
        }
        return $n > 0;
    }

    // comes back switched off so admin checks it before it goes on sale again
    public function restore(int $id): bool { return $this->execute('UPDATE pookies_products SET deleted_at = NULL, is_active = 0 WHERE id = ? AND deleted_at IS NOT NULL', [$id]) > 0; }

    public function deleted(): array { return $this->fetchAll('SELECT id, name, sku, price, primary_image, deleted_at FROM pookies_products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'); }

    public function setActive(int $id, bool $active): void { $this->execute('UPDATE pookies_products SET is_active = ? WHERE id = ? AND deleted_at IS NULL', [$active ? 1 : 0, $id]); }
}
