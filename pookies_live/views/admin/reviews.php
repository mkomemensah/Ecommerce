<?php
// admin: approve / hide / reply to reviews
require __DIR__ . '/_helpers.php';
$rc = new ReviewController();
$counts = $rc->counts();
// opens on the waiting ones if there are any, otherwise all
$tabs = ['pending' => 'Needs a check', 'approved' => 'Published', 'rejected' => 'Hidden', 'all' => 'All'];
$status = $_GET['status'] ?? ($counts['pending'] > 0 ? 'pending' : 'all');
if (!isset($tabs[$status])) { $status = 'all'; }
$reviews = $rc->adminList($status === 'all' ? '' : $status);
$statusLabel = ['approved' => 'Published', 'pending' => 'Needs a check', 'rejected' => 'Hidden'];
?>
<div class="admin-head"><div><h1>Reviews</h1><p>Verified buyers' reviews go live straight away. Ones the automatic check flags wait here for you.</p></div></div>

<div class="kpi-grid">
  <?= kpi_card('Published', (string) $counts['approved'], 'Live on the shop') ?>
  <?= kpi_card('Needs a check', (string) $counts['pending'], $counts['pending'] ? 'Held by the automatic check' : 'Nothing waiting') ?>
  <?= kpi_card('Hidden', (string) $counts['rejected'], 'Removed by an admin') ?>
</div>

<nav class="rv-tabs" aria-label="Filter reviews">
  <?php foreach ($tabs as $k => $l): $n = $k === 'all' ? array_sum($counts) : $counts[$k]; ?>
    <a class="<?= $status === $k ? 'active' : '' ?>" href="<?= e(route('admin_reviews', ['status' => $k])) ?>"><?= e($l) ?> <span><?= $n ?></span></a>
  <?php endforeach; ?>
</nav>

<?php if (!$reviews): ?>
  <div class="panel"><p class="chart-empty"><?= $status === 'pending' ? 'All clear - no reviews are waiting for a check.' : 'No reviews here yet.' ?></p></div>
<?php endif; ?>

<?php foreach ($reviews as $r): ?>
<article class="panel rv-card rv-<?= e($r['status']) ?>">
  <div class="rv-top">
    <div class="rv-who">
      <span class="rv-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['author'], 0, 1))) ?></span>
      <div><strong><?= e($r['author']) ?></strong><span class="muted small"><?= e($r['email']) ?> &middot; <?= e(date('j M Y, g:i A', strtotime($r['updated_at']))) ?></span></div>
    </div>
    <span class="chip rv-status rv-status-<?= e($r['status']) ?>"><?= e($statusLabel[$r['status']] ?? $r['status']) ?></span>
  </div>

  <p class="rv-product"><span class="rating"><?= e(stars((float) $r['rating'])) ?></span> <strong><?= e($r['product_name']) ?></strong></p>
  <?php if ($r['flag_reason'] && $r['status'] === 'pending'): ?><p class="rv-flag">&#9888; Held because: <?= e($r['flag_reason']) ?></p><?php endif; ?>
  <?php if ($r['title']): ?><p class="rv-title"><?= e($r['title']) ?></p><?php endif; ?>
  <?php if ($r['body']): ?><p class="rv-body"><?= e($r['body']) ?></p><?php else: ?><p class="muted small">Star rating only.</p><?php endif; ?>
  <?php if ($r['status'] === 'rejected' && $r['admin_note']): ?><p class="rv-note">Hidden: <?= e($r['admin_note']) ?></p><?php endif; ?>

  <?php if ($r['admin_reply']): ?><div class="rv-reply"><strong>Your reply</strong><p><?= e($r['admin_reply']) ?></p></div><?php endif; ?>

  <div class="rv-actions">
    <?php if ($r['status'] !== 'approved'): ?>
      <?= admin_form_open('admin_review_action', ['id' => $r['id'], 'status' => 'approved'], 'class="inline-form"') ?><button class="btn btn-small btn-primary"><?= $r['status'] === 'rejected' ? 'Restore' : 'Publish' ?></button></form>
    <?php endif; ?>
    <?php if ($r['status'] !== 'rejected'): ?>
      <details class="rv-more"><summary class="btn btn-small btn-outline">Hide</summary>
        <?= admin_form_open('admin_review_action', ['id' => $r['id'], 'status' => 'rejected'], 'class="rv-form"') ?>
          <input type="text" name="note" required maxlength="255" placeholder="Reason (shown to the customer), e.g. Offensive language">
          <button class="btn btn-small btn-primary">Hide review</button></form>
      </details>
    <?php endif; ?>
    <details class="rv-more"><summary class="btn btn-small btn-outline"><?= $r['admin_reply'] ? 'Edit reply' : 'Reply' ?></summary>
      <?= admin_form_open('admin_review_action', ['id' => $r['id'], 'op' => 'reply'], 'class="rv-form" data-edit') ?>
        <textarea name="reply" rows="3" maxlength="1000" placeholder="Public reply shown under the review, e.g. Thank you so much, Ama!"><?= e($r['admin_reply'] ?? '') ?></textarea>
        <button class="btn btn-small btn-primary">Post reply</button></form>
    </details>
    <?= admin_form_open('admin_review_action', ['id' => $r['id'], 'op' => 'delete'], 'class="inline-form rv-delete" data-confirm="Delete this review permanently?"') ?><button class="link-btn">Delete</button></form>
  </div>
</article>
<?php endforeach; ?>
