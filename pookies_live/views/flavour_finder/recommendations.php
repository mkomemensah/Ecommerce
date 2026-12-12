<?php
// flavour finder results
$uid = current_user_id(); $visitor = visitor_id();
$rec = new RecommendationController(); $tp = new TasteProfileController(); $ff = new FlavourFinderController();
$mode = (string) ($_GET['mode'] ?? '');
if ($mode === 'mine' && $uid) {
    [$results, $source] = $rec->forCustomer($uid, 6);
    $setId = $rec->cachedSet($source, $uid, $visitor, $results);
    redirect_to('recommendations', ['set' => $setId]);
}
$set = $rec->getSet((int) ($_GET['set'] ?? 0), $uid, $visitor);
if (!$set) { flash('info', 'Take the Flavour Finder to get your matches.'); redirect_to('flavour_finder'); }
$answers = []; $profileKey = null; $results = [];
if ($set['source'] === 'questionnaire' && $set['attempt_id']) {
    $answers = $ff->attemptAnswers((int) $set['attempt_id']);
    $profileKey = $tp->classify($answers);
    $results = $rec->recommend($answers, $uid, 6);
} else {
    [$results] = $rec->forCustomer($uid ?? 0, 6);
}
$profile = $profileKey ? TasteProfileClass::PROFILES[$profileKey] : null;
$setId = (int) $set['id'];
$sourceText = ['questionnaire' => 'your answers', 'taste_profile' => 'your Taste Profile', 'purchase_history' => 'your order history and Taste Profile', 'popular' => 'what\'s popular'][$set['source']] ?? 'your preferences';
?>
<section class="section-sm">
  <div class="container">
    <?php if ($profile): ?>
      <div class="profile-hero"><p class="eyebrow">Your Taste Profile</p><h1 class="h-md"><?= e($profile[0]) ?></h1><p class="lead-sm"><?= e($profile[1]) ?></p>
        <?php if ($uid): ?><p class="field-ok">&#10003; Saved to your account. <a href="<?= e(route('my_taste_profile')) ?>">View profile</a></p>
        <?php else: ?><p><a class="btn btn-primary btn-small" href="<?= e(route('register')) ?>">Create an account to save it</a> <a href="<?= e(route('login')) ?>">or log in</a> &mdash; your answers will be attached automatically.</p><?php endif; ?></div>
    <?php else: ?><h1 class="h-md">Picked for you</h1><?php endif; ?>
    <p class="muted">Recommendations based on <?= e($sourceText) ?>. Every pick shows why it was chosen.</p>
    <?php if (!$results): ?><div class="empty-state"><h3>No cookies match all your requirements right now</h3><p class="muted">Try relaxing a dietary filter or retake the questionnaire.</p><a class="btn btn-primary" href="<?= e(route('flavour_finder')) ?>">Retake</a></div>
    <?php else: ?>
    <div class="product-grid rec-grid">
      <?php foreach ($results as $i => $r): $product = $r['product']; $rec_set = $setId; $rec_reason = null; ?>
        <div class="stagger" style="--i:<?= $i ?>">
          <?php require BASE_PATH . '/views/layout/product_card.php'; ?>
          <div class="rec-why"><span class="match-pill"><?= (int) $r['percent'] ?>% match</span><div class="rec-reasons" data-readmore="2"><?php foreach ($r['reasons'] as $reason): ?><p><?= e($reason) ?></p><?php endforeach; ?></div></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="center mt"><a class="btn btn-outline" href="<?= e(route('flavour_finder')) ?>">Retake the Flavour Finder</a></p>
  </div>
</section>
