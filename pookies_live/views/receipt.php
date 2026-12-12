<?php
// receipt page
$id = (int) ($_GET['id'] ?? 0);
$d = (new ReceiptController())->data($id, current_user_id());
if (!$d) { http_response_code(404); require BASE_PATH . '/views/404.php'; return; }
?>
<section class="section-sm">
  <div class="container narrow-lg">
    <nav class="breadcrumbs"><a href="<?= e(route('my_receipts')) ?>">Receipts</a> / <span><?= e($d['receipt']['receipt_number']) ?></span></nav>
    <div class="btn-row left no-print">
      <button class="btn btn-primary" type="button" data-print-frame="receipt-frame">Print</button>
      <a class="btn btn-outline" href="<?= e(action_url('receipt_pdf') . '?order=' . $id) ?>">Download PDF</a>
      <form action="<?= e(action_url('resend_receipt_action')) ?>" method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $id ?>"><input type="hidden" name="return_to" value="<?= e(route('receipt', ['id' => $id])) ?>"><button class="btn btn-outline">Email it to me</button></form>
    </div>
    <iframe id="receipt-frame" class="receipt-frame" src="<?= e(action_url('receipt_view') . '?order=' . $id) ?>" title="Receipt <?= e($d['receipt']['receipt_number']) ?>"></iframe>
  </div>
</section>
