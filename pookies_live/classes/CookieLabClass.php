<?php

/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - I used AI to help implement the Cookie Lab functionality because it involved
 *   a more interactive process than simply displaying products on a page.
 * - I first conceptualised the feature as a custom box-building experience
 *   where customers could select cookies and create their own combinations.
 * - I used AI to help break the process into smaller technical steps and work
 *   through how the different selections should be handled.
 * - I used AI to help implement the logic for retrieving available cookies,
 *   managing customer selections and processing the completed custom box.
 * - I also used AI to understand how selections made on the front end could
 *   be passed to the PHP backend and saved appropriately.
 * - For the JavaScript functionality, I used AI to troubleshoot interactions
 *   and correct errors where selections were not updating as expected.
 * - I also used AI to work through the preview functionality so that the
 *   customer's selections were reflected in the displayed custom box.
 *
 * Independently developed:
 * - Coming up with the Cookie Lab concept.
 * - Deciding how customers should customise their boxes.
 * - Determining the selection options and overall user journey.
 * - Deciding how the customisation experience should look and feel.
 * - Testing the builder and making decisions about improvements.
 *
 * Also applies to: controllers/CookieLabController.php,
 * actions/create_custom_box_action.php, actions/cookie_lab_event_action.php,
 * views/cookie_lab/builder.php, views/cookie_lab/preview.php,
 * js/cookie_lab.js, css/cookie_lab.css
 */


// build your own box
// the browser only suggests a box, we check everything again here (size, stock, price...)
class CookieLabClass extends db_class
{
    // a box needs at least 2 cookies (1 is just a cookie lol) and max two dozen
    public const MIN_BOX = 2;
    public const MAX_BOX = 24;

    // box sizes, min 2 cookies max 24
    public function boxSizes(bool $activeOnly = true): array
    {
        return $this->fetchAll('SELECT * FROM pookies_box_sizes' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY quantity');
    }

    public function getBoxSize(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_box_sizes WHERE id = ?', [$id]); }

    // checks the whole box then saves it ($slots = one product id per spot)
    public function createBox(int $sizeId, array $slots, ?int $userId, string $visitor): array
    {
        $size = $this->getBoxSize($sizeId);
        if (!$size || !$size['is_active']) { return ['ok' => false, 'error' => 'That box size is not available.']; }
        $cap = (int) $size['quantity'];
        if (count($slots) !== $cap) { return ['ok' => false, 'error' => "Please fill all $cap spaces in your box."]; }
        $ids = [];
        foreach ($slots as $s) {
            if (!is_numeric($s) || (int) $s <= 0) { return ['ok' => false, 'error' => "Please fill all $cap spaces in your box."]; }
            $ids[] = (int) $s;
        }
        $products = (new ProductClass())->getByIds($ids);
        $usage = array_count_values($ids);
        $surcharge = 0.0;
        foreach ($ids as $pid) {
            $p = $products[$pid] ?? null;
            if (!$p || !$p['is_cookie_lab_eligible'] || (int) $p['available_qty'] <= 0) {
                return ['ok' => false, 'error' => 'One of the flavours you chose is no longer available. Please pick another.'];
            }
            $surcharge += (float) $p['box_surcharge'];
        }
        foreach ($usage as $pid => $n) {
            if ($n > (int) $products[$pid]['available_qty']) {
                return ['ok' => false, 'error' => 'We only have ' . (int) $products[$pid]['available_qty'] . ' of ' . $products[$pid]['name'] . ' left, but your box has ' . $n . '.'];
            }
        }
        $base = (float) $size['price'];
        $total = round($base + $surcharge, 2);
        $this->begin();
        try {
            $boxId = $this->insert("INSERT INTO pookies_custom_boxes (user_id, session_id, box_size_id, box_quantity, base_price, surcharge_total, total_price, status) VALUES (?,?,?,?,?,?,?, 'in_cart')",
                [$userId, $visitor, $sizeId, $cap, $base, round($surcharge, 2), $total]);
            foreach ($ids as $i => $pid) {
                $this->execute('INSERT INTO pookies_custom_box_items (custom_box_id, slot_position, product_id, unit_surcharge) VALUES (?,?,?,?)',
                    [$boxId, $i + 1, $pid, $products[$pid]['box_surcharge']]);
            }
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            log_error('createBox failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'We could not save your box. Please try again.'];
        }
        $this->logEvent('box_completed', null, $sizeId, $boxId, $userId, $visitor);
        return ['ok' => true, 'box_id' => $boxId, 'total' => $total];
    }

    // what's in a box with fresh prices and stock
    public function describeBox(int $boxId): ?array
    {
        $box = $this->fetchOne('SELECT cb.*, bs.name AS size_name, bs.price AS current_base, bs.is_active AS size_active FROM pookies_custom_boxes cb JOIN pookies_box_sizes bs ON bs.id = cb.box_size_id WHERE cb.id = ?', [$boxId]);
        if (!$box) { return null; }
        $slots = $this->fetchAll('SELECT slot_position, product_id, unit_surcharge FROM pookies_custom_box_items WHERE custom_box_id = ? ORDER BY slot_position', [$boxId]);
        $products = (new ProductClass())->getByIds(array_column($slots, 'product_id'));
        $problems = []; $surcharge = 0.0; $usage = [];
        foreach ($slots as &$s) {
            $p = $products[(int) $s['product_id']] ?? null;
            $s['name'] = $p['name'] ?? 'Unavailable cookie'; $s['slug'] = $p['slug'] ?? ''; $s['image'] = $p['primary_image'] ?? null;
            $s['surcharge_now'] = (float) ($p['box_surcharge'] ?? 0); $surcharge += $s['surcharge_now'];
            $usage[(int) $s['product_id']] = ($usage[(int) $s['product_id']] ?? 0) + 1;
            if (!$p || !$p['is_cookie_lab_eligible'] || (int) $p['available_qty'] <= 0) { $problems[] = ($p['name'] ?? 'A flavour') . ' is no longer available.'; }
        }
        unset($s);
        foreach ($usage as $pid => $n) { if (isset($products[$pid]) && $n > (int) $products[$pid]['available_qty'] && (int) $products[$pid]['available_qty'] > 0) { $problems[] = 'Only ' . (int) $products[$pid]['available_qty'] . ' of ' . $products[$pid]['name'] . ' left.'; } }
        if (!$box['size_active']) { $problems[] = 'This box size is no longer offered.'; }
        $box['slots'] = $slots; $box['usage'] = $usage;
        $box['total_now'] = round((float) $box['current_base'] + $surcharge, 2);
        $box['problems'] = array_values(array_unique($problems));
        return $box;
    }

    // updates a saved box to today's prices (used at checkout)
    public function repriceBox(int $boxId): ?float
    {
        $d = $this->describeBox($boxId);
        if (!$d) { return null; }
        if (abs($d['total_now'] - (float) $d['total_price']) > 0.001) {
            $this->execute('UPDATE pookies_custom_boxes SET base_price = ?, surcharge_total = ?, total_price = ? WHERE id = ?', [$d['current_base'], round($d['total_now'] - (float) $d['current_base'], 2), $d['total_now'], $boxId]);
        }
        return $d['total_now'];
    }

    // copies an old box for reorder, checks it again
    public function cloneBox(int $oldBoxId, ?int $userId, string $visitor): array
    {
        $old = $this->fetchOne('SELECT box_size_id FROM pookies_custom_boxes WHERE id = ?', [$oldBoxId]);
        if (!$old) { return ['ok' => false, 'error' => 'Original box not found.']; }
        $slots = array_column($this->fetchAll('SELECT product_id FROM pookies_custom_box_items WHERE custom_box_id = ? ORDER BY slot_position', [$oldBoxId]), 'product_id');
        return $this->createBox((int) $old['box_size_id'], $slots, $userId, $visitor);
    }

    // makes sure the box belongs to this person
    public function boxOwnedBy(int $boxId, ?int $userId, string $visitor): bool
    {
        return (bool) $this->fetchValue('SELECT id FROM pookies_custom_boxes WHERE id = ? AND ((? IS NOT NULL AND user_id = ?) OR session_id = ?)', [$boxId, $userId, $userId, $visitor]);
    }

    // logs what people pick while building (not what they buy)
    public function logEvent(string $type, ?int $productId, ?int $sizeId, ?int $boxId, ?int $userId, string $visitor): void
    {
        $allowed = ['box_size_selected', 'flavour_added', 'flavour_removed', 'flavour_changed', 'box_completed', 'added_to_cart'];
        if (!in_array($type, $allowed, true)) { return; }
        if ($productId !== null && !$this->fetchValue('SELECT id FROM pookies_products WHERE id = ? AND is_cookie_lab_eligible = 1', [$productId])) { return; }
        if ($sizeId !== null && !$this->fetchValue('SELECT id FROM pookies_box_sizes WHERE id = ?', [$sizeId])) { $sizeId = null; }
        $this->execute('INSERT INTO pookies_custom_box_events (custom_box_id, user_id, session_id, box_size_id, product_id, event_type) VALUES (?,?,?,?,?,?)',
            [$boxId, $userId, $visitor, $sizeId, $productId, $type]);
    }

    // admin adds / edits a box size and price
    public function saveBoxSize(array $d, ?int $id): array
    {
        $rawQty = trim((string) ($d['quantity'] ?? ''));
        $qty = (int) $rawQty; $price = (float) ($d['price'] ?? -1); $name = trim($d['name'] ?? '');
        if (!preg_match('/^\d+$/', $rawQty) || $qty < self::MIN_BOX || $qty > self::MAX_BOX) { return ['ok' => false, 'errors' => ['A box holds a whole number of cookies from ' . self::MIN_BOX . ' to ' . self::MAX_BOX . '.']]; }
        if ($price <= 0 || $name === '') { return ['ok' => false, 'errors' => ['Enter a name and a price above GHS 0.']]; }
        if ($this->fetchValue('SELECT id FROM pookies_box_sizes WHERE quantity = ? AND id <> ?', [$qty, $id ?? 0])) { return ['ok' => false, 'errors' => ['A box with that quantity already exists.']]; }
        $vals = [$qty, mb_substr($name, 0, 80), round($price, 2), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $this->execute('UPDATE pookies_box_sizes SET quantity=?, name=?, price=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
        else { $this->insert('INSERT INTO pookies_box_sizes (quantity, name, price, is_active) VALUES (?,?,?,?)', $vals); }
        return ['ok' => true, 'errors' => []];
    }

    public function deleteBoxSize(int $id): string
    {
        if ($this->fetchValue('SELECT id FROM pookies_custom_boxes WHERE box_size_id = ? LIMIT 1', [$id])) {
            $this->execute('UPDATE pookies_box_sizes SET is_active = 0 WHERE id = ?', [$id]);
            return 'deactivated';
        }
        $this->execute('DELETE FROM pookies_box_sizes WHERE id = ?', [$id]);
        return 'deleted';
    }

    // admin: can this cookie go in a box, and any extra charge
    public function setProductRules(int $productId, bool $eligible, float $surcharge): void
    {
        $this->execute('UPDATE pookies_products SET is_cookie_lab_eligible = ?, box_surcharge = ? WHERE id = ?', [$eligible ? 1 : 0, max(0, round($surcharge, 2)), $productId]);
    }

    public function productRules(): array
    {
        return $this->fetchAll('SELECT id, name, price, is_active, is_cookie_lab_eligible, box_surcharge FROM pookies_products WHERE deleted_at IS NULL ORDER BY name');
    }
}
