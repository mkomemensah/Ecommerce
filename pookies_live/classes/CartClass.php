<?php

/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 *  * - I first established how customers should interact with the cart, including
 *   adding products, removing items, updating quantities and viewing their selections.
 * - For checkout, I described the information I wanted to collect and the process
 *   customers should follow. AI helped me work through the form implementation,
 *   handling customer selections and validating submitted information.
 * - I also used AI to troubleshoot issues where the cart was not displaying the
 *   correct information or where changes were not being reflected properly.
 *
 * Independently developed:
 * - Deciding how the shopping cart should function.
 * - Defining the steps customers should follow during checkout.
 * - Determining what information should be collected before an order is placed.
 * - Deciding how customers should manage their selected products.
 * - Testing the cart and checkout process.
 *
 * Also applies to: controllers/CartController.php,
 * actions/add_to_cart_action.php, actions/remove_from_cart_action.php,
 * actions/update_qty_action.php, actions/clear_cart_action.php,
 * actions/cart_select_action.php, actions/place_order_action.php,
 * views/cart.php, views/checkout.php, js/cart.js, js/cart_select.js,
 * js/checkout.js
 */


// carts for guests and logged in customers
// prices always come from the database, never from the browser
class CartClass extends db_class
{
    // finds (or makes) the cart for whoever is browsing
    private function ownerCartId(bool $create): ?int
    {
        $uid = current_user_id();
        if ($uid) {
            $id = $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
            if (!$id && $create) { $id = $this->insert('INSERT INTO pookies_carts (user_id) VALUES (?)', [$uid]); }
        } else {
            $id = $this->fetchValue('SELECT id FROM pookies_carts WHERE session_id = ? AND user_id IS NULL ORDER BY id LIMIT 1', [visitor_id()]);
            if (!$id && $create) { $id = $this->insert('INSERT INTO pookies_carts (session_id) VALUES (?)', [visitor_id()]); }
        }
        return $id ? (int) $id : null;
    }

    // when a guest logs in, move what they had in their cart into their account
    public function mergeGuestCart(int $userId, string $visitor): void
    {
        $guest = $this->fetchValue('SELECT id FROM pookies_carts WHERE session_id = ? AND user_id IS NULL ORDER BY id LIMIT 1', [$visitor]);
        if (!$guest) { $this->refreshCount($userId); return; }
        $mine = $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? ORDER BY id LIMIT 1', [$userId]);
        $this->begin();
        if (!$mine) {
            $this->execute('UPDATE pookies_carts SET user_id = ?, session_id = NULL WHERE id = ?', [$userId, $guest]);
        } else {
            foreach ($this->fetchAll('SELECT * FROM pookies_cart_items WHERE cart_id = ?', [$guest]) as $it) {
                if ($it['item_type'] === 'product') {
                    $ex = $this->fetchOne("SELECT id FROM pookies_cart_items WHERE cart_id = ? AND item_type='product' AND product_id = ?", [$mine, $it['product_id']]);
                    if ($ex) { $this->execute('UPDATE pookies_cart_items SET quantity = quantity + ? WHERE id = ?', [$it['quantity'], $ex['id']]); continue; }
                }
                $this->execute('UPDATE pookies_cart_items SET cart_id = ? WHERE id = ?', [$mine, $it['id']]);
            }
            $this->execute('DELETE FROM pookies_carts WHERE id = ?', [$guest]);
        }
        $this->commit();
        $this->refreshCount($userId);
    }

    // adds a cookie, checks stock first
    public function addProduct(int $productId, int $qty): array
    {
        $qty = max(1, min(99, $qty));
        $p = (new ProductClass())->getById($productId);
        if (!$p || !$p['is_active']) { return ['ok' => false, 'message' => 'That cookie could not be found.']; }
        $cartId = $this->ownerCartId(true);
        $ex = $this->fetchOne("SELECT id, quantity FROM pookies_cart_items WHERE cart_id = ? AND item_type='product' AND product_id = ?", [$cartId, $productId]);
        $want = $qty + (int) ($ex['quantity'] ?? 0);
        if ((int) $p['available_qty'] <= 0) { return ['ok' => false, 'message' => $p['name'] . ' is currently unavailable.']; }
        if ($want > (int) $p['available_qty']) {
            return ['ok' => false, 'message' => 'Only ' . (int) $p['available_qty'] . ' of ' . $p['name'] . ' left' . ($ex ? ' (you already have ' . (int) $ex['quantity'] . ' in your cart).' : '.')];
        }
        if ($ex) { $this->execute('UPDATE pookies_cart_items SET quantity = ? WHERE id = ?', [$want, $ex['id']]); }
        else { $this->execute("INSERT INTO pookies_cart_items (cart_id, item_type, product_id, quantity) VALUES (?, 'product', ?, ?)", [$cartId, $productId, $qty]); }
        $this->touch($cartId);
        return ['ok' => true, 'message' => $p['name'] . ' added to your cart.'];
    }

    public function addCustomBox(int $boxId): void
    {
        $cartId = $this->ownerCartId(true);
        $this->execute("INSERT INTO pookies_cart_items (cart_id, item_type, custom_box_id, quantity) VALUES (?, 'custom_box', ?, 1)", [$cartId, $boxId]);
        $this->touch($cartId);
    }

    public function updateQty(int $itemId, int $qty): array
    {
        $cartId = $this->ownerCartId(false);
        $it = $cartId ? $this->fetchOne('SELECT * FROM pookies_cart_items WHERE id = ? AND cart_id = ?', [$itemId, $cartId]) : null;
        if (!$it) { return ['ok' => false, 'message' => 'Item not found in your cart.']; }
        if ($qty <= 0) { return $this->remove($itemId); }
        if ($it['item_type'] === 'custom_box') { return ['ok' => false, 'message' => 'A custom box is always a single box.']; }
        $p = (new ProductClass())->getById((int) $it['product_id']);
        if (!$p || $qty > (int) $p['available_qty']) { return ['ok' => false, 'message' => 'Only ' . (int) ($p['available_qty'] ?? 0) . ' available.']; }
        $this->execute('UPDATE pookies_cart_items SET quantity = ? WHERE id = ?', [min($qty, 99), $itemId]);
        $this->touch($cartId);
        return ['ok' => true, 'message' => 'Quantity updated.'];
    }

    public function remove(int $itemId): array
    {
        $cartId = $this->ownerCartId(false);
        if ($cartId) {
            $this->execute('DELETE FROM pookies_cart_items WHERE id = ? AND cart_id = ?', [$itemId, $cartId]);
            $this->touch($cartId);
        }
        return ['ok' => true, 'message' => 'Item removed.'];
    }

    public function clear(?int $userId = null): void
    {
        $cartId = $userId ? $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? LIMIT 1', [$userId]) : $this->ownerCartId(false);
        if ($cartId) { $this->execute('DELETE FROM pookies_cart_items WHERE cart_id = ?', [$cartId]); $this->touch((int) $cartId, $userId); }
    }

    // tick / untick items, only in their own cart
    public function setSelected(array $itemIds, bool $selected): int
    {
        $cartId = $this->ownerCartId(false);
        $ids = array_values(array_filter(array_map('intval', $itemIds)));
        if (!$cartId || !$ids) { return 0; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        return $this->execute("UPDATE pookies_cart_items SET is_selected = ? WHERE cart_id = ? AND id IN ($in)", array_merge([$selected ? 1 : 0, $cartId], $ids));
    }

    // remove a few items at once, only from their own cart
    public function removeMany(array $itemIds): int
    {
        $cartId = $this->ownerCartId(false);
        $ids = array_values(array_filter(array_map('intval', $itemIds)));
        if (!$cartId || !$ids) { return 0; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $n = $this->execute("DELETE FROM pookies_cart_items WHERE cart_id = ? AND id IN ($in)", array_merge([$cartId], $ids));
        $this->touch((int) $cartId);
        return $n;
    }

    // after paying, remove only what they bought, anything unticked stays
    public function clearPurchased(int $userId, int $orderId): void
    {
        $cartId = $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? LIMIT 1', [$userId]);
        if (!$cartId) { return; }
        $this->execute("DELETE ci FROM pookies_cart_items ci WHERE ci.cart_id = ? AND (
              (ci.item_type = 'product' AND ci.product_id IN (SELECT product_id FROM pookies_order_items WHERE order_id = ? AND item_type = 'product'))
           OR (ci.item_type = 'custom_box' AND ci.custom_box_id IN (SELECT custom_box_id FROM pookies_order_items WHERE order_id = ? AND item_type = 'custom_box')))",
            [$cartId, $orderId, $orderId]);
        $this->touch((int) $cartId, $userId);
    }

    private function touch(int $cartId, ?int $userId = null): void
    {
        $this->execute('UPDATE pookies_carts SET updated_at = NOW() WHERE id = ?', [$cartId]);
        $this->refreshCount($userId);
    }

    // updates the little number on the cart icon
    public function refreshCount(?int $userId = null): int
    {
        $cartId = $userId ? $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? LIMIT 1', [$userId]) : $this->ownerCartId(false);
        $n = $cartId ? (int) $this->fetchValue('SELECT COALESCE(SUM(quantity),0) FROM pookies_cart_items WHERE cart_id = ?', [$cartId]) : 0;
        if ($userId === null || $userId === current_user_id()) { $_SESSION['cart_count'] = $n; }
        return $n;
    }

    // the full cart with prices and any problems (out of stock etc)
    // $selectedOnly gives just the ticked items, that's what checkout charges for
    public function summary(?int $userId = null, bool $selectedOnly = false): array
    {
        $cartId = $userId ? $this->fetchValue('SELECT id FROM pookies_carts WHERE user_id = ? LIMIT 1', [$userId]) : $this->ownerCartId(false);
        $items = $cartId ? $this->fetchAll('SELECT * FROM pookies_cart_items WHERE cart_id = ?' . ($selectedOnly ? ' AND is_selected = 1' : '') . ' ORDER BY id', [$cartId]) : [];
        $products = new ProductClass(); $lab = new CookieLabClass();
        $map = $products->getByIds(array_filter(array_column($items, 'product_id')));
        $lines = []; $subtotal = 0.0; $problems = []; $units = []; $count = 0;
        foreach ($items as $it) {
            if ($it['item_type'] === 'product') {
                $p = $map[(int) $it['product_id']] ?? null;
                if (!$p) { continue; }
                $qty = (int) $it['quantity'];
                $problem = null;
                if ((int) $p['available_qty'] <= 0) { $problem = $p['name'] . ' is no longer available.'; }
                elseif ($qty > (int) $p['available_qty']) { $problem = 'Only ' . (int) $p['available_qty'] . ' of ' . $p['name'] . ' left.'; }
                $price = (float) $p['price'];
                $lines[] = ['id' => (int) $it['id'], 'type' => 'product', 'product_id' => (int) $p['id'], 'name' => $p['name'], 'slug' => $p['slug'], 'image' => $p['primary_image'],
                            'unit_price' => $price, 'qty' => $qty, 'line_total' => round($price * $qty, 2), 'max' => (int) $p['available_qty'], 'problem' => $problem, 'details' => null, 'selected' => (bool) $it['is_selected']];
                $subtotal += $price * $qty; $units[(int) $p['id']] = ($units[(int) $p['id']] ?? 0) + $qty; $count += $qty;
                if ($problem) { $problems[] = $problem; }
            } else {
                $b = $lab->describeBox((int) $it['custom_box_id']);
                if (!$b) { continue; }
                $problem = $b['problems'] ? implode(' ', $b['problems']) : null;
                $lines[] = ['id' => (int) $it['id'], 'type' => 'custom_box', 'custom_box_id' => (int) $b['id'], 'name' => 'Custom box - ' . $b['box_quantity'] . ' cookies', 'slug' => null, 'image' => null,
                            'unit_price' => $b['total_now'], 'qty' => 1, 'line_total' => $b['total_now'], 'max' => 1, 'problem' => $problem, 'details' => $b, 'selected' => (bool) $it['is_selected']];
                $subtotal += $b['total_now']; $count++;
                foreach ($b['usage'] as $pid => $n) { $units[$pid] = ($units[$pid] ?? 0) + $n; }
                if ($problem) { $problems[] = $problem; }
            }
        }
        // cookies on their own and cookies in boxes use the same stock, so check them together
        if ($units) {
            $all = $products->getByIds(array_keys($units));
            foreach ($units as $pid => $n) {
                if (isset($all[$pid]) && $n > (int) $all[$pid]['available_qty'] && (int) $all[$pid]['available_qty'] > 0) {
                    $problems[] = 'Your cart needs ' . $n . ' ' . $all[$pid]['name'] . ' in total but only ' . (int) $all[$pid]['available_qty'] . ' are available.';
                }
            }
        }
        return ['lines' => $lines, 'subtotal' => round($subtotal, 2), 'problems' => array_values(array_unique($problems)), 'count' => $count, 'empty' => !$lines, 'units' => $units];
    }
}
