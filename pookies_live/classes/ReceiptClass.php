<?php
// receipts for paid orders: web page, pdf and email
class ReceiptClass extends db_class
{
    // makes the receipt when a payment goes through (one per order)
    public function createForPayment(int $orderId, int $paymentId): int
    {
        $existing = $this->fetchValue('SELECT id FROM pookies_receipts WHERE order_id = ?', [$orderId]);
        if ($existing) { return (int) $existing; }
        $number = 'RCT-' . date('Ymd') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
        $this->execute('INSERT INTO pookies_receipts (order_id, payment_id, receipt_number) VALUES (?,?,?)', [$orderId, $paymentId, $number]);
        return (int) $this->fetchValue('SELECT id FROM pookies_receipts WHERE order_id = ?', [$orderId]);
    }

    public function byOrder(int $orderId): ?array { return $this->fetchOne('SELECT * FROM pookies_receipts WHERE order_id = ?', [$orderId]); }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT r.*, o.order_number, o.total, o.currency FROM pookies_receipts r JOIN pookies_orders o ON o.id = r.order_id WHERE o.user_id = ? ORDER BY r.id DESC', [$userId]);
    }

    public function logs(int $receiptId): array
    {
        return $this->fetchAll('SELECT * FROM pookies_receipt_email_logs WHERE receipt_id = ? ORDER BY id DESC', [$receiptId]);
    }

    // everything on a receipt, $userId makes sure it's theirs (null = admin)
    public function data(int $orderId, ?int $userId = null): ?array
    {
        $order = $this->fetchOne('SELECT o.*, z.name AS zone_name FROM pookies_orders o LEFT JOIN pookies_delivery_zones z ON z.id = o.delivery_zone_id WHERE o.id = ?', [$orderId]);
        if (!$order || ($userId !== null && (int) $order['user_id'] !== $userId) || $order['payment_status'] !== 'paid') { return null; }
        $receipt = $this->byOrder($orderId);
        if (!$receipt) { return null; }
        $payment = $this->fetchOne("SELECT * FROM pookies_payments WHERE order_id = ? AND status = 'success' ORDER BY id DESC LIMIT 1", [$orderId]);
        $s = new SettingClass();
        return ['order' => $order, 'receipt' => $receipt, 'payment' => $payment, 'items' => (new OrderClass())->items($orderId),
                'biz' => ['name' => $s->get('business_name', 'POOKIES'), 'email' => $s->get('business_email'), 'phone' => $s->get('business_phone')]];
    }

    private function pay(array $d): string
    {
        $p = $d['payment'] ?? null;
        if (!$p) { return 'Paid'; }
        return $p['provider'] === 'simulation' ? 'Development simulation (not a real charge)' : 'Paystack' . ($p['channel'] ? ' (' . ucwords(str_replace('_', ' ', $p['channel'])) . ')' : '');
    }

    // what's inside a custom box
    private function composition(array $item): array
    {
        $counts = [];
        foreach (($item['details']['slots'] ?? []) as $s) { $counts[$s['name']] = ($counts[$s['name']] ?? 0) + 1; }
        $out = [];
        foreach ($counts as $name => $n) { $out[] = $n . ' x ' . $name; }
        return $out;
    }

    // receipt layout, $mode is web / email / pdf
    public function html(array $d, string $mode = 'web'): string
    {
        $o = $d['order']; $r = $d['receipt']; $biz = $d['biz'];
        $rows = '';
        foreach ($d['items'] as $it) {
            $sub = '';
            if ($it['item_type'] === 'custom_box') { $sub = '<div class="sub">' . e(implode('  |  ', $this->composition($it))) . '</div>'; }
            $rows .= '<tr><td>' . e($it['name_snapshot']) . $sub . '</td><td class="r">' . (int) $it['quantity'] . '</td><td class="r">' . e(number_format((float) $it['unit_price'], 2)) . '</td><td class="r">' . e(number_format((float) $it['line_total'], 2)) . '</td></tr>';
        }
        $discount = (float) $o['discount_total'] > 0 ? '<tr><td colspan="3" class="r">Discount' . ($o['coupon_code'] ? ' (' . e($o['coupon_code']) . ')' : '') . '</td><td class="r">-' . e(number_format((float) $o['discount_total'], 2)) . '</td></tr>' : '';
        $gift = $o['is_gift'] ? '<p class="gift"><strong>Gift</strong>' . ($o['gift_occasion'] ? ' &middot; ' . e($o['gift_occasion']) : '') . ($o['gift_message'] ? '<br><em>"' . e($o['gift_message']) . '"</em>' : '') . '</p>' : '';
        $paidAt = $o['paid_at'] ? date('j M Y, g:i A', strtotime($o['paid_at'])) : date('j M Y, g:i A', strtotime($r['issued_at']));
        $sim = ($d['payment']['provider'] ?? '') === 'simulation' ? '<div class="sim">DEVELOPMENT SIMULATION - no real payment was taken</div>' : '';
        $css = 'body{font-family:Helvetica,Arial,sans-serif;color:#3B2418;margin:0;background:' . ($mode === 'web' ? '#f4efe9' : '#fff') . '}.wrap{max-width:760px;margin:' . ($mode === 'web' ? '24px auto' : '0 auto') . ';background:#fff;' . ($mode === 'web' ? 'border-radius:14px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,.08)' : '') . '}'
            . '.hd{background:#F5DBE4;padding:28px 34px;display:table;width:100%;box-sizing:border-box}.hd .brand{display:table-cell;font-size:30px;letter-spacing:.38em;font-weight:700;color:#111}.hd .tag{display:table-cell;text-align:right;font-size:13px;letter-spacing:.2em;text-transform:uppercase;color:#111;vertical-align:middle}'
            . '.bd{padding:28px 34px}.grid{display:table;width:100%}.col{display:table-cell;width:50%;vertical-align:top;font-size:13px;line-height:1.6}h4{margin:0 0 4px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#6B4A3A}'
            . 'table.items{width:100%;border-collapse:collapse;margin-top:22px;font-size:13px}table.items th{text-align:left;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#6B4A3A;border-bottom:2px solid #111;padding:8px 4px}table.items td{padding:10px 4px;border-bottom:1px solid #eadfd8;vertical-align:top}.r{text-align:right}.sub{font-size:11px;color:#6B4A3A;margin-top:3px}'
            . '.tot td{border:0;padding:5px 4px}.grand td{font-size:17px;font-weight:700;border-top:2px solid #111;padding-top:10px}.paid{display:inline-block;background:#2F7D4F;color:#fff;font-size:11px;letter-spacing:.14em;padding:4px 12px;border-radius:20px;margin-top:6px}'
            . '.gift{background:#FBEEF3;padding:10px 14px;border-radius:8px;font-size:13px}.sim{background:#fff3cd;color:#7a5b00;padding:8px;text-align:center;font-size:12px;font-weight:700}.ft{text-align:center;font-size:12px;color:#6B4A3A;padding:20px;border-top:1px solid #eadfd8}';
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Receipt ' . e($r['receipt_number']) . '</title><style>' . $css . '@media print{body{background:#fff}.wrap{box-shadow:none;margin:0}.no-print{display:none}}</style></head><body><div class="wrap">'
            . $sim . '<div class="hd"><div class="brand">POOKIES</div><div class="tag">Receipt</div></div><div class="bd">'
            . '<div class="grid"><div class="col"><h4>Receipt</h4><strong>' . e($r['receipt_number']) . '</strong><br>Order ' . e($o['order_number']) . '<br>' . e($paidAt) . '<br>' . e($this->pay($d)) . '<br>Ref: ' . e($d['payment']['reference'] ?? '-') . '<br><span class="paid">PAID</span></div>'
            . '<div class="col"><h4>Customer</h4>' . e($o['customer_name']) . '<br>' . e($o['customer_email']) . '<br>' . e($o['customer_phone']) . '</div></div>'
            . '<div class="grid" style="margin-top:18px"><div class="col"><h4>Delivery address</h4>' . e($o['delivery_recipient']) . '<br>' . e($o['delivery_address']) . '<br>' . e(trim($o['delivery_area'] . ', ' . $o['delivery_city'], ', ')) . '<br>' . e($o['delivery_phone']) . '</div>'
            . '<div class="col"><h4>Delivery time</h4>' . e(date('l, j F Y', strtotime($o['delivery_date']))) . '<br>' . e($o['delivery_slot_label']) . ($o['delivery_instructions'] ? '<br><em>' . e($o['delivery_instructions']) . '</em>' : '') . '</div></div>'
            . ($gift ? '<div style="margin-top:16px">' . $gift . '</div>' : '')
            . '<table class="items"><tr><th>Item</th><th class="r">Qty</th><th class="r">Unit (' . e($o['currency']) . ')</th><th class="r">Total (' . e($o['currency']) . ')</th></tr>' . $rows
            . '<tr class="tot"><td colspan="3" class="r">Subtotal</td><td class="r">' . e(number_format((float) $o['subtotal'], 2)) . '</td></tr>' . $discount
            . '<tr class="tot"><td colspan="3" class="r">Delivery fee</td><td class="r">' . e(number_format((float) $o['delivery_fee'], 2)) . '</td></tr>'
            . '<tr class="tot grand"><td colspan="3" class="r">Total paid</td><td class="r">' . e($o['currency']) . ' ' . e(number_format((float) $o['total'], 2)) . '</td></tr></table></div>'
            . '<div class="ft">Thank you for choosing ' . e($biz['name']) . '! ' . e(trim($biz['email'] . ' ' . $biz['phone'])) . '</div></div></body></html>';
    }

    // pdf receipt, dompdf if it's there otherwise our own
    public function pdf(array $d): string
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (is_file($autoload)) { require_once $autoload; }
        if (class_exists('Dompdf\\Dompdf')) {
            try {
                $dp = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
                $dp->loadHtml($this->html($d, 'pdf')); $dp->setPaper('A4'); $dp->render();
                return $dp->output();
            } catch (Throwable $e) { log_error('Dompdf failed, using built-in PDF: ' . $e->getMessage()); }
        }
        return $this->builtinPdf($d);
    }

    private function builtinPdf(array $d): string
    {
        $o = $d['order']; $r = $d['receipt']; $pdf = new PdfClass();
        $ink = [17, 17, 17]; $soft = [107, 74, 58]; $L = 48; $R = 547; $W = $R - $L;
        $pdf->rect(0, 0, $pdf->w, 96, [245, 219, 228]);
        $pdf->text($L, 62, 28, 'P  O  O  K  I  E  S', true, $ink);
        $pdf->text($L, 62, 11, 'RECEIPT', true, $ink, 'R', $W);
        $y = 128;
        $pdf->text($L, $y, 8, 'RECEIPT', true, $soft); $pdf->text(310, $y, 8, 'CUSTOMER', true, $soft);
        $pdf->text($L, $y + 15, 11, $r['receipt_number'], true, $ink);        $pdf->text(310, $y + 15, 10, $o['customer_name'], false, $ink);
        $pdf->text($L, $y + 30, 10, 'Order ' . $o['order_number']);              $pdf->text(310, $y + 30, 10, $o['customer_email']);
        $pdf->text($L, $y + 44, 10, date('j M Y, g:i A', strtotime($o['paid_at'] ?: $r['issued_at']))); $pdf->text(310, $y + 44, 10, $o['customer_phone']);
        $pdf->text($L, $y + 58, 10, $this->pay($d));
        $pdf->text($L, $y + 72, 9, 'Ref: ' . ($d['payment']['reference'] ?? '-'), false, $soft);
        $y += 100;
        $pdf->text($L, $y, 8, 'DELIVERY ADDRESS', true, $soft); $pdf->text(310, $y, 8, 'DELIVERY TIME', true, $soft);
        $pdf->text($L, $y + 15, 10, $o['delivery_recipient']);     $pdf->text(310, $y + 15, 10, date('l, j F Y', strtotime($o['delivery_date'])));
        $pdf->text($L, $y + 29, 10, $o['delivery_address']);       $pdf->text(310, $y + 29, 10, $o['delivery_slot_label']);
        $pdf->text($L, $y + 43, 10, trim($o['delivery_area'] . ', ' . $o['delivery_city'], ', ')); $pdf->text($L, $y + 57, 10, $o['delivery_phone']);
        $y += 86;
        if ($o['is_gift']) { $pdf->text($L, $y, 10, 'Gift' . ($o['gift_occasion'] ? ' - ' . $o['gift_occasion'] : '') . ($o['gift_message'] ? ': "' . mb_substr($o['gift_message'], 0, 80) . '"' : ''), true); $y += 22; }
        $pdf->line($L, $y, $R, $y, $ink, 1.2);
        $pdf->text($L, $y + 16, 8, 'ITEM', true, $soft); $pdf->text(330, $y + 16, 8, 'QTY', true, $soft, 'R', 30); $pdf->text(375, $y + 16, 8, 'UNIT', true, $soft, 'R', 70); $pdf->text(455, $y + 16, 8, 'TOTAL', true, $soft, 'R', $R - 455);
        $y += 32;
        foreach ($d['items'] as $it) {
            if ($y > 740) { $pdf->newPage(); $y = 60; }
            $pdf->text($L, $y, 10, mb_substr($it['name_snapshot'], 0, 52), true);
            $pdf->text(330, $y, 10, (string) $it['quantity'], false, $ink, 'R', 30); $pdf->text(375, $y, 10, number_format((float) $it['unit_price'], 2), false, $ink, 'R', 70); $pdf->text(455, $y, 10, number_format((float) $it['line_total'], 2), false, $ink, 'R', $R - 455);
            $y += 14;
            if ($it['item_type'] === 'custom_box') {
                foreach (array_chunk($this->composition($it), 2) as $chunk) { if ($y > 750) { $pdf->newPage(); $y = 60; } $pdf->text($L + 10, $y, 8.5, implode('   |   ', $chunk), false, $soft); $y += 12; }
            }
            $pdf->line($L, $y, $R, $y); $y += 14;
        }
        if ($y > 660) { $pdf->newPage(); $y = 60; }
        $row = function (string $label, string $val, bool $bold = false) use ($pdf, &$y, $R) {
            $pdf->text(300, $y, $bold ? 12 : 10, $label, $bold, [17, 17, 17], 'R', 150); $pdf->text(455, $y, $bold ? 12 : 10, $val, $bold, [17, 17, 17], 'R', $R - 455); $y += $bold ? 22 : 16;
        };
        $row('Subtotal', number_format((float) $o['subtotal'], 2));
        if ((float) $o['discount_total'] > 0) { $row('Discount' . ($o['coupon_code'] ? ' (' . $o['coupon_code'] . ')' : ''), '-' . number_format((float) $o['discount_total'], 2)); }
        $row('Delivery fee', number_format((float) $o['delivery_fee'], 2));
        $pdf->line(300, $y - 8, $R, $y - 8, $ink, 1.2); $y += 6;
        $row('Total paid (' . $o['currency'] . ')', number_format((float) $o['total'], 2), true);
        $pdf->text($L, $y + 18, 9, 'Payment status: PAID', true, [47, 125, 79]);
        if (($d['payment']['provider'] ?? '') === 'simulation') { $pdf->text($L, $y + 32, 9, 'DEVELOPMENT SIMULATION - no real payment was taken.', true, [183, 121, 31]); }
        $pdf->text($L, 800, 9, 'Thank you for choosing ' . $d['biz']['name'] . '! ' . trim($d['biz']['email'] . '  ' . $d['biz']['phone']), false, $soft, 'C', $W);
        return $pdf->output();
    }

    // emails the receipt with the pdf, always logs it
    public function sendEmail(int $receiptId, ?int $triggeredBy): array
    {
        $rc = $this->fetchOne('SELECT * FROM pookies_receipts WHERE id = ?', [$receiptId]);
        $d = $rc ? $this->data((int) $rc['order_id']) : null;
        if (!$d) { return ['ok' => false, 'status' => 'failed', 'error' => 'Receipt not found']; }
        $o = $d['order'];
        $body = '<p>Hi ' . e(explode(' ', $o['customer_name'])[0]) . ', thank you for your order! Your payment has been confirmed.</p>'
            . '<table cellpadding="6" style="font-size:14px"><tr><td>Order</td><td><strong>' . e($o['order_number']) . '</strong></td></tr>'
            . '<tr><td>Receipt</td><td>' . e($d['receipt']['receipt_number']) . '</td></tr>'
            . '<tr><td>Amount paid</td><td><strong>' . e(format_money($o['total'])) . '</strong></td></tr>'
            . '<tr><td>Delivery</td><td>' . e(date('l, j M Y', strtotime($o['delivery_date']))) . ', ' . e($o['delivery_slot_label']) . '</td></tr>'
            . '<tr><td>Address</td><td>' . e($o['delivery_address']) . ', ' . e($o['delivery_city']) . '</td></tr></table>'
            . '<p>Your PDF receipt is attached. You can follow your cookies\' journey any time.</p>';
        $res = MailerClass::send($o['customer_email'], 'Your POOKIES receipt - order ' . $o['order_number'],
            MailerClass::wrap('Thank you for your order!', $body, route('order_tracking', ['id' => $o['id']]), 'Track my order'),
            [['name' => $d['receipt']['receipt_number'] . '.pdf', 'mime' => 'application/pdf', 'data' => $this->pdf($d)]]);
        $this->execute('INSERT INTO pookies_receipt_email_logs (receipt_id, recipient, status, error_message, triggered_by) VALUES (?,?,?,?,?)',
            [$receiptId, $o['customer_email'], $res['status'], $res['error'], $triggeredBy]);
        return $res;
    }
}
