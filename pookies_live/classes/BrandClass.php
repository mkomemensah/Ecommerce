<?php
// brands (add, edit, delete)
class BrandClass extends db_class
{
    public function all(bool $activeOnly = false): array
    {
        return $this->fetchAll('SELECT b.*, (SELECT COUNT(*) FROM pookies_products p WHERE p.brand_id = b.id AND p.deleted_at IS NULL) AS product_count FROM pookies_brands b WHERE b.deleted_at IS NULL' . ($activeOnly ? ' AND b.is_active = 1' : '') . ' ORDER BY b.name');
    }

    public function find(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_brands WHERE id = ? AND deleted_at IS NULL', [$id]); }

    // the bin
    public function deleted(): array
    {
        return $this->fetchAll('SELECT b.*, (SELECT COUNT(*) FROM pookies_products p WHERE p.brand_id = b.id AND p.deleted_at IS NULL) AS product_count FROM pookies_brands b WHERE b.deleted_at IS NOT NULL ORDER BY b.deleted_at DESC');
    }

    // product photos and names for each brand card on the admin page
    public function previews(): array
    {
        $out = [];
        foreach ($this->fetchAll('SELECT brand_id, name, primary_image FROM pookies_products WHERE brand_id IS NOT NULL AND deleted_at IS NULL ORDER BY is_featured DESC, name') as $r) { $out[(int) $r['brand_id']][] = $r; }
        return $out;
    }

    public function save(array $d, ?int $id): array
    {
        $name = trim($d['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 120) { return ['ok' => false, 'errors' => ['Enter a brand name.']]; }
        $slug = slugify($name);
        if ($id && !$this->find($id)) { return ['ok' => false, 'errors' => ['That brand has been deleted. Restore it first.']]; }
        if ($dup = $this->fetchOne('SELECT deleted_at FROM pookies_brands WHERE (name = ? OR slug = ?) AND id <> ?', [$name, $slug, $id ?? 0])) {
            return ['ok' => false, 'errors' => [$dup['deleted_at'] ? 'A deleted brand already has that name. Restore it from "Recently deleted" instead.' : 'A brand with that name already exists.']];
        }
        $vals = [$name, $slug, trim($d['description'] ?? ''), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $this->execute('UPDATE pookies_brands SET name=?, slug=?, description=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
        else { $id = $this->insert('INSERT INTO pookies_brands (name, slug, description, is_active) VALUES (?,?,?,?)', $vals); }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    // safe delete: its cookies stay on sale and just show no brand, restoring links them back up
    public function delete(int $id): bool { return $this->execute('UPDATE pookies_brands SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL', [$id]) > 0; }

    public function restore(int $id): bool
    {
        if ($this->fetchValue('SELECT b2.id FROM pookies_brands b JOIN pookies_brands b2 ON b2.name = b.name AND b2.id <> b.id AND b2.deleted_at IS NULL WHERE b.id = ?', [$id])) { return false; }
        return $this->execute('UPDATE pookies_brands SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL', [$id]) > 0;
    }
}
