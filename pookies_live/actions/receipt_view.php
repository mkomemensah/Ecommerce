<?php
// the printable receipt page
// owner or admin only
require_once __DIR__ . '/../core/core.php';
require_login();
$receipts = new ReceiptController();
$d = $receipts->data((int) ($_GET['order'] ?? 0), is_admin() ? null : current_user_id());
if (!$d) { http_response_code(404); exit('Receipt not found.'); }
header('Cache-Control: private, no-store');
echo $receipts->html($d, 'web');
