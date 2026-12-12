<?php
// all stock changes go through here so there's always a record of them
class InventoryClass extends db_class
{
    // change stock by $delta
    // doesn't start a transaction itself, whoever calls it does
    public function adjust(int $productId, int $delta, string $type, ?string $note, ?int $adminId, ?string $refType = null, ?int $refId = null): array
    {
        $cur = $this->fetchValue('SELECT stock_qty FROM pookies_products WHERE id = ? FOR UPDATE', [$productId]);
        if ($cur === null) { return ['ok' => false, 'after' => 0, 'error' => 'Product not found.']; }
        $after = (int) $cur + $delta;
        if ($after < 0) { return ['ok' => false, 'after' => (int) $cur, 'error' => 'Stock cannot go below zero.']; }
        $this->execute('UPDATE pookies_products SET stock_qty = ? WHERE id = ?', [$after, $productId]);
        $this->execute('INSERT INTO pookies_inventory_movements (product_id, movement_type, quantity_change, quantity_after, reference_type, reference_id, note, created_by) VALUES (?,?,?,?,?,?,?,?)',
            [$productId, $type, $delta, $after, $refType, $refId, $note !== null ? mb_substr($note, 0, 255) : null, $adminId]);
        return ['ok' => true, 'after' => $after];
    }

    // same as adjust but wrapped in its own transaction
    public function adjustAtomic(int $productId, int $delta, string $type, ?string $note, ?int $adminId): array
    {
        $this->begin();
        $r = $this->adjust($productId, $delta, $type, $note, $adminId);
        $r['ok'] ? $this->commit() : $this->rollback();
        return $r;
    }

    // set stock to an exact number
    public function setStock(int $productId, int $newQty, string $note, ?int $adminId, bool $inTransaction = false): array
    {
        $cur = (int) $this->fetchValue('SELECT stock_qty FROM pookies_products WHERE id = ?', [$productId]);
        $delta = $newQty - $cur;
        if ($delta === 0) { return ['ok' => true, 'after' => $cur]; }
        $type = $cur === 0 && $delta > 0 && !$this->fetchValue('SELECT id FROM pookies_inventory_movements WHERE product_id = ? LIMIT 1', [$productId]) ? 'initial' : ($delta > 0 ? 'restock' : 'adjustment');
        if ($inTransaction) { return $this->adjust($productId, $delta, $type, $note, $adminId); }
        $this->begin(); $r = $this->adjust($productId, $delta, $type, $note, $adminId); $r['ok'] ? $this->commit() : $this->rollback();
        return $r;
    }

    public function movements(?int $productId = null, int $limit = 50): array
    {
        return $this->fetchAll('SELECT m.*, p.name AS product_name, u.first_name AS admin_name FROM pookies_inventory_movements m
            JOIN pookies_products p ON p.id = m.product_id LEFT JOIN pookies_users u ON u.id = m.created_by
            WHERE (? IS NULL OR m.product_id = ?) ORDER BY m.id DESC LIMIT ' . (int) $limit, [$productId, $productId]);
    }

    // cookies running low
    public function lowStock(): array
    {
        return $this->fetchAll('SELECT id, name, sku, stock_qty, low_stock_threshold FROM pookies_products WHERE is_active = 1 AND stock_qty <= low_stock_threshold ORDER BY stock_qty ASC, name');
    }

    public function stockList(): array
    {
        return $this->fetchAll('SELECT id, name, sku, stock_qty, low_stock_threshold, is_active, primary_image FROM pookies_products WHERE deleted_at IS NULL ORDER BY (stock_qty <= low_stock_threshold) DESC, stock_qty ASC, name');
    }
}
