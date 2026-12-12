<?php

/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - I used AI to help implement the delivery zone logic and understand how
 *   the application could check whether a customer's location fell within
 *   an available delivery area..
 * - When I encountered issues involving location checks, submitted addresses
 *   or the display of delivery availability, I used AI to help identify and
 *   correct the errors.
 *
 * Independently developed:
 * - Defining the delivery requirements.
 * - Deciding how delivery zones should be organised.
 * - Determining how customers should check delivery availability.
 * - Deciding what delivery information should be presented during checkout.
 * - Testing different delivery availability scenarios.
 *
 * Also applies to: controllers/DeliveryController.php,
 * actions/delivery_availability.php, actions/update_delivery_action.php,
 * js/delivery.js
 */



// delivery zones, fees, time slots, closed days and the 48h notice rule
// the rule is checked here in php using accra time, the js just copies it so it's nicer to use
class DeliveryClass extends db_class
{
    private function tz(): DateTimeZone { return new DateTimeZone(APP_TIMEZONE); }

    public function leadHours(): int { return max(0, (int) ($this->fetchValue("SELECT setting_value FROM pookies_settings WHERE setting_key = 'min_lead_hours'") ?? 48)); }

    public function windowDays(): int { return max(1, (int) ($this->fetchValue("SELECT setting_value FROM pookies_settings WHERE setting_key = 'max_delivery_window_days'") ?? 60)); }

    // days we deliver (1 = monday ... 7 = sunday)
    public function deliveryDays(): array
    {
        $v = (string) ($this->fetchValue("SELECT setting_value FROM pookies_settings WHERE setting_key = 'delivery_days'") ?? '1,2,3,4,5,6');
        return array_values(array_filter(array_map('intval', explode(',', $v)), fn($d) => $d >= 1 && $d <= 7));
    }

    // the earliest time someone can book (now + the notice hours)
    public function earliestStart(): DateTimeImmutable
    {
        return now_accra()->modify('+' . $this->leadHours() . ' hours');
    }

    /* ---------- reads ---------- */

    public function zones(bool $activeOnly = true): array { return $this->fetchAll('SELECT * FROM pookies_delivery_zones' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY name'); }
    public function getZone(int $id): ?array { return $this->fetchOne('SELECT * FROM pookies_delivery_zones WHERE id = ? AND is_active = 1', [$id]); }
    public function slots(bool $activeOnly = true): array { return $this->fetchAll('SELECT * FROM pookies_delivery_slots' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY start_time'); }
    public function closures(): array { return $this->fetchAll('SELECT * FROM pookies_delivery_closures ORDER BY closure_date'); }

    private function parseDate(string $date): ?DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $this->tz());
        $err = DateTimeImmutable::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] || $err['error_count'])) || $d->format('Y-m-d') !== $date) { return null; }
        return $d;
    }

    // orders already in a slot: paid ones, plus unpaid ones from the last 30 mins
    public function bookedCount(string $date, int $slotId, ?int $excludeOrderId = null): int
    {
        return (int) $this->fetchValue("SELECT COUNT(*) FROM pookies_orders WHERE delivery_date = ? AND delivery_slot_id = ? AND status <> 'cancelled' AND id <> ?
            AND (payment_status = 'paid' OR (payment_status = 'pending' AND status = 'pending_payment' AND placed_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)))", [$date, $slotId, $excludeOrderId ?? 0]);
    }

    // the full check of a date + slot before an order goes through
    public function validateSchedule(string $date, int $slotId, ?int $excludeOrderId = null): array
    {
        $day = $this->parseDate($date);
        if (!$day) { return ['ok' => false, 'error' => 'Please choose a valid delivery date.']; }
        $slot = $this->fetchOne('SELECT * FROM pookies_delivery_slots WHERE id = ? AND is_active = 1', [$slotId]);
        if (!$slot) { return ['ok' => false, 'error' => 'Please choose an available time slot.']; }
        $now = now_accra();
        if ($day < $now->setTime(0, 0)) { return ['ok' => false, 'error' => 'That date has already passed. Please choose a future date.']; }
        $start = $day->setTime(...array_map('intval', explode(':', $slot['start_time'])));
        $earliest = $this->earliestStart();
        if ($start < $earliest) {
            return ['ok' => false, 'error' => 'We need at least ' . $this->leadHours() . ' hours\' notice to bake your order. The ' . $slot['label'] . ' slot on ' . $day->format('D j M')
                . ' starts too soon. The earliest delivery time is ' . $earliest->format('D j M \a\t g:i A') . ' or later.'];
        }
        if ($day > $now->modify('+' . $this->windowDays() . ' days')) { return ['ok' => false, 'error' => 'Please choose a date within the next ' . $this->windowDays() . ' days.']; }
        if (!in_array((int) $day->format('N'), $this->deliveryDays(), true)) { return ['ok' => false, 'error' => 'We do not deliver on ' . $day->format('l') . 's. Please choose another day.']; }
        $closure = $this->fetchOne('SELECT * FROM pookies_delivery_closures WHERE closure_date = ?', [$date]);
        if ($closure) { return ['ok' => false, 'error' => 'We are closed on ' . $day->format('j M') . ($closure['reason'] ? ' (' . $closure['reason'] . ')' : '') . '. Please choose another date.']; }
        $booked = $this->bookedCount($date, $slotId, $excludeOrderId);
        if ($booked >= (int) $slot['max_orders']) { return ['ok' => false, 'error' => 'That time slot is fully booked. Please choose another slot or date.']; }
        return ['ok' => true, 'slot' => $slot, 'start' => $start];
    }

    // slots for a date and why one isn't available, for the checkout page
    public function availability(string $date): array
    {
        $out = [];
        foreach ($this->slots() as $s) {
            $r = $this->validateSchedule($date, (int) $s['id']);
            $out[] = ['id' => (int) $s['id'], 'label' => $s['label'], 'available' => $r['ok'], 'reason' => $r['ok'] ? null : $r['error'],
                      'left' => max(0, (int) $s['max_orders'] - $this->bookedCount($date, (int) $s['id']))];
        }
        return $out;
    }

    // the first date + slot that works, we suggest it to customers
    public function earliestAvailable(): ?array
    {
        $d = $this->earliestStart()->setTime(0, 0);
        for ($i = 0; $i <= $this->windowDays(); $i++, $d = $d->modify('+1 day')) {
            foreach ($this->slots() as $s) {
                if ($this->validateSchedule($d->format('Y-m-d'), (int) $s['id'])['ok']) { return ['date' => $d->format('Y-m-d'), 'slot_id' => (int) $s['id'], 'label' => $s['label']]; }
            }
        }
        return null;
    }

    // dates to grey out in the date picker
    public function blockedDates(): array
    {
        $blocked = array_column($this->closures(), 'closure_date');
        $ok = $this->deliveryDays(); $d = now_accra()->setTime(0, 0);
        for ($i = 0; $i <= $this->windowDays(); $i++, $d = $d->modify('+1 day')) {
            if (!in_array((int) $d->format('N'), $ok, true)) { $blocked[] = $d->format('Y-m-d'); }
        }
        return array_values(array_unique($blocked));
    }

    /* ---------- admin CRUD ---------- */

    public function saveZone(array $d, ?int $id): array
    {
        $name = trim($d['name'] ?? ''); $fee = (float) ($d['fee'] ?? -1);
        if ($name === '' || $fee < 0) { return ['ok' => false, 'errors' => ['Enter a zone name and a valid fee.']]; }
        $vals = [mb_substr($name, 0, 120), mb_substr(trim($d['description'] ?? ''), 0, 255), round($fee, 2), !empty($d['is_active']) ? 1 : 0];
        try {
            if ($id) { $this->execute('UPDATE pookies_delivery_zones SET name=?, description=?, fee=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
            else { $this->execute('INSERT INTO pookies_delivery_zones (name, description, fee, is_active) VALUES (?,?,?,?)', $vals); }
        } catch (PDOException $e) { return ['ok' => false, 'errors' => ['A zone with that name already exists.']]; }
        return ['ok' => true, 'errors' => []];
    }

    public function deleteZone(int $id): string
    {
        if ($this->fetchValue('SELECT id FROM pookies_orders WHERE delivery_zone_id = ? LIMIT 1', [$id])) { $this->execute('UPDATE pookies_delivery_zones SET is_active = 0 WHERE id = ?', [$id]); return 'deactivated'; }
        $this->execute('DELETE FROM pookies_delivery_zones WHERE id = ?', [$id]); return 'deleted';
    }

    public function saveSlot(array $d, ?int $id): array
    {
        $label = trim($d['label'] ?? ''); $s = $d['start_time'] ?? ''; $e = $d['end_time'] ?? ''; $max = (int) ($d['max_orders'] ?? 0);
        if ($label === '' || !preg_match('/^\d{2}:\d{2}/', $s) || !preg_match('/^\d{2}:\d{2}/', $e) || $e <= $s || $max < 1) { return ['ok' => false, 'errors' => ['Enter a label, a start before the end time, and a capacity of at least 1.']]; }
        $vals = [mb_substr($label, 0, 60), substr($s, 0, 5) . ':00', substr($e, 0, 5) . ':00', $max, !empty($d['is_active']) ? 1 : 0];
        try {
            if ($id) { $this->execute('UPDATE pookies_delivery_slots SET label=?, start_time=?, end_time=?, max_orders=?, is_active=? WHERE id=?', array_merge($vals, [$id])); }
            else { $this->execute('INSERT INTO pookies_delivery_slots (label, start_time, end_time, max_orders, is_active) VALUES (?,?,?,?,?)', $vals); }
        } catch (PDOException $ex) { return ['ok' => false, 'errors' => ['A slot with those times already exists.']]; }
        return ['ok' => true, 'errors' => []];
    }

    public function deleteSlot(int $id): string
    {
        if ($this->fetchValue('SELECT id FROM pookies_orders WHERE delivery_slot_id = ? LIMIT 1', [$id])) { $this->execute('UPDATE pookies_delivery_slots SET is_active = 0 WHERE id = ?', [$id]); return 'deactivated'; }
        $this->execute('DELETE FROM pookies_delivery_slots WHERE id = ?', [$id]); return 'deleted';
    }

    public function saveClosure(string $date, string $type, string $reason): bool
    {
        if (!$this->parseDate($date) || $date < now_accra()->format('Y-m-d')) { return false; }
        $this->execute('INSERT INTO pookies_delivery_closures (closure_date, closure_type, reason) VALUES (?,?,?) ON DUPLICATE KEY UPDATE closure_type = VALUES(closure_type), reason = VALUES(reason)',
            [$date, $type === 'holiday' ? 'holiday' : 'closure', mb_substr($reason, 0, 190)]);
        return true;
    }

    public function deleteClosure(int $id): void { $this->execute('DELETE FROM pookies_delivery_closures WHERE id = ?', [$id]); }

    // admin changes the notice hours, delivery days and how far ahead you can book
    public function saveRules(int $leadHours, array $days, int $windowDays): array
    {
        $days = array_values(array_filter(array_map('intval', $days), fn($d) => $d >= 1 && $d <= 7));
        if ($leadHours < 0 || $leadHours > 336 || !$days || $windowDays < 1) { return ['ok' => false, 'errors' => ['Lead time must be 0-336 hours and at least one delivery day is required.']]; }
        if ($windowDays > 365) { return ['ok' => false, 'errors' => ['Customers can book at most 365 days ahead.']]; }
        if ($windowDays * 24 <= $leadHours) { return ['ok' => false, 'errors' => ['The booking window must be longer than the lead time, otherwise no day can ever be booked.']]; }
        $s = new SettingClass();
        $s->set('min_lead_hours', (string) $leadHours); $s->set('delivery_days', implode(',', $days)); $s->set('max_delivery_window_days', (string) $windowDays);
        return ['ok' => true, 'errors' => []];
    }
}
