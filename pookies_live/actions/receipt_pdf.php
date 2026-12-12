<?php
// downloads the pdf receipt
// customers only get their own, admin can get any
require_once __DIR__ . '/../core/core.php';
require_login();
$orderId = (int) ($_GET['order'] ?? 0);
$receipts = new ReceiptController();
$d = $receipts->data($orderId, is_admin() ? null : current_user_id());
if (!$d) { http_response_code(404); exit('Receipt not found.'); }
$pdf = $receipts->pdf($d);
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['inline']) ? 'inline' : 'attachment') . '; filename="' . $d['receipt']['receipt_number'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
