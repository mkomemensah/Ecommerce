<?php
// categories (products are linked through product_categories)
class CategoryClass extends db_class
{
    // only_here = cookies that aren't in any other category, they'd fall out of the shop if this one went
    public function all(bool $activeOnly = false): array
    {
        return $this->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM pookies_product_categories pc JOIN pookies_products p ON p.id = pc.product_id AND p.deleted_at IS NULL WHERE pc.category_id = c.id) AS product_count,
                                  (SELECT COUNT(*) FROM pookies_product_categories pc JOIN pookies_products p ON p.id = pc.product_id AND p.deleted_at IS NULL WHERE pc.category_id = c.id
                                     AND NOT EXISTS (SELECT 1 FROM pookies_product_categories o JOIN pookies_categories oc ON oc.id = o.category_id AND oc.deleted_at IS NULL WHERE o.product_id = pc.product_id AND o.category_id <> c.id)) AS only_here
                                FROM pookies_categories c WHERE c.deleted_at IS NULL' . ($activeOnly ? ' AND c.is_active = 1' : '') . ' ORDER BY c.sort_order, c.name');
    }

    public function find(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_categories WHERE id = ? AND deleted_at IS NULL', [$id]); }

    // the bin
    public function deleted(): array
    {
        return $this->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM pookies_product_categories pc WHERE pc.category_id = c.id) AS product_count FROM pookies_categories c WHERE c.deleted_at IS NOT NULL ORDER BY c.deleted_at DESC');
    }

    // names of the cookies that are only in this category
    public function onlyHere(int $id): array
    {
        return $this->fetchAll('SELECT p.id, p.name FROM pookies_product_categories pc JOIN pookies_products p ON p.id = pc.product_id AND p.deleted_at IS NULL WHERE pc.category_id = ?
                                AND NOT EXISTS (SELECT 1 FROM pookies_product_categories o JOIN pookies_categories oc ON oc.id = o.category_id AND oc.deleted_at IS NULL WHERE o.product_id = pc.product_id AND o.category_id <> ?) ORDER BY p.name', [$id, $id]);
    }

    // up to 4 product photos for each category card on the admin page
    public function previews(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT pc.category_id, p.name, p.primary_image FROM pookies_product_categories pc JOIN pookies_products p ON p.id = pc.product_id AND p.deleted_at IS NULL ORDER BY p.is_featured DESC, p.name') as $r) {
            $out[(int) $r['category_id']][] = $r;
        }
        return $out;
    }

    public function save(array $d, ?int $id): array
    {
        $name = trim($d['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 120) { return ['ok' => false, 'errors' => ['Enter a category name.']]; }
        $slug = slugify($name);
        if ($id && !$this->find($id)) { return ['ok' => false, 'errors' => ['That category has been deleted. Restore it first.']]; }
        if ($dup = $this->fetchOne('SELECT deleted_at FROM pookies_categories WHERE (name = ? OR slug = ?) AND id <> ?', [$name, $slug, $id ?? 0])) {
            return ['ok' => false, 'errors' => [$dup['deleted_at'] ? 'A deleted category already has that name. Restore it from "Recently deleted" instead.' : 'A category with that name already exists.']];
        }
        $vals = [$name, $slug, mb_substr(trim($d['description'] ?? ''), 0, 255), (int) ($d['sort_order'] ?? 0), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $this->execute('UPDATE pookies_categories SET name=?, slug=?, description=?, sort_order=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
        else { $id = $this->insert('INSERT INTO pookies_categories (name, slug, description, sort_order, is_active) VALUES (?,?,?,?,?)', $vals); }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    // replaces which products are in a category
    public function setProducts(int $categoryId, array $productIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        $this->begin();
        try {
            // deleted cookies keep their link so restoring them puts them back
            $this->execute('DELETE pc FROM pookies_product_categories pc JOIN pookies_products p ON p.id = pc.product_id WHERE pc.category_id = ? AND p.deleted_at IS NULL', [$categoryId]);
            foreach ($ids as $pid) {
                if ($this->fetchValue('SELECT 1 FROM pookies_products WHERE id = ? AND deleted_at IS NULL', [$pid])) {
                    $this->execute('INSERT INTO pookies_product_categories (product_id, category_id) VALUES (?, ?)', [$pid, $categoryId]);
                }
            }
            $this->commit();
        } catch (Throwable $e) { $this->rollback(); throw $e; }
    }

    // product ids for each category
    public function productIdsByCategory(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT category_id, product_id FROM pookies_product_categories') as $r) { $out[(int) $r['category_id']][] = (int) $r['product_id']; }
        return $out;
    }

    // safe delete. cookies only in this category have to go somewhere else first ($moveTo) so they don't drop out of the shop.
    // cookies that are in other categories too just lose this one. the links are kept so restoring puts everything back
    public function delete(int $id, ?int $moveTo = null): array
    {
        $cat = $this->find($id);
        if (!$cat) { return ['ok' => false, 'error' => 'That category was already deleted.']; }
        $orphans = $this->onlyHere($id);
        if ($orphans) {
            $to = $moveTo ? $this->find($moveTo) : null;
            if (!$to || $moveTo === $id) { return ['ok' => false, 'needs_move' => true, 'error' => count($orphans) . ' cookie' . (count($orphans) === 1 ? ' is' : 's are') . ' only in "' . $cat['name'] . '" (' . implode(', ', array_column($orphans, 'name')) . '). Choose a category to move ' . (count($orphans) === 1 ? 'it' : 'them') . ' to first.']; }
            foreach ($orphans as $p) { $this->execute('INSERT IGNORE INTO pookies_product_categories (product_id, category_id) VALUES (?, ?)', [$p['id'], $moveTo]); }
        }
        $this->execute('UPDATE pookies_categories SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL', [$id]);
        return ['ok' => true, 'moved' => count($orphans), 'to' => $orphans ? $to['name'] : null];
    }

    public function restore(int $id): bool
    {
        if ($this->fetchValue('SELECT c2.id FROM pookies_categories c JOIN pookies_categories c2 ON c2.name = c.name AND c2.id <> c.id AND c2.deleted_at IS NULL WHERE c.id = ?', [$id])) { return false; }
        return $this->execute('UPDATE pookies_categories SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL', [$id]) > 0;
    }
}
