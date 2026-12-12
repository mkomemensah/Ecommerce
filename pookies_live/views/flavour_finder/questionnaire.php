<?php
// flavour finder quiz
$ff = new FlavourFinderController();
$qs = $ff->questions();
$uid = current_user_id();
$returning = $ff->isReturning($uid);
$prefill = $uid ? (new TasteProfileController())->explicitAnswers($uid) : [];
$total = count($qs);
// coming from the home page mini quiz (?flavour=fruity) ticks that answer already
$fromHome = (string) ($_GET['flavour'] ?? '');
foreach ($qs as $q) { if ($q['key'] === 'flavour' && isset($q['options'][$fromHome]) && empty($prefill['flavour'])) { $prefill['flavour'] = $fromHome; } }
?>
<section class="section-sm">
  <div class="container narrow">
    <p class="eyebrow center">Flavour Finder</p>
    <h1 class="h-md center">Find cookies you'll love</h1>
    <?php if ($returning): ?>
      <div class="notice center">Welcome back! Since you've ordered before, we can recommend from your purchase history.
        <a class="btn btn-small btn-primary" href="<?= e(route('recommendations', ['mode' => 'mine'])) ?>">Use my order history</a></div>
    <?php endif; ?>
    <form id="ff-form" action="<?= e(action_url('save_taste_profile_action')) ?>" method="post" data-total="<?= $total ?>">
      <?= csrf_field() ?>
      <div class="progress" aria-hidden="true"><div class="progress-bar" id="ff-bar"></div></div>
      <p class="muted center small" id="ff-count" aria-live="polite"></p>
      <?php foreach ($qs as $i => $q): ?>
        <fieldset class="ff-step" data-step="<?= $i + 1 ?>" data-key="<?= e($q['key']) ?>" <?= isset($q['skip_if']) ? 'data-skip-key="' . e(array_key_first($q['skip_if'])) . '" data-skip-val="' . e(reset($q['skip_if'])) . '"' : '' ?>>
          <legend><?= e($q['title']) ?></legend>
          <div class="ff-options">
            <?php foreach ($q['options'] as $val => $label): ?>
              <label class="ff-option"><input type="radio" name="<?= e($q['key']) ?>" value="<?= e($val) ?>" <?= ($prefill[$q['key']] ?? '') === $val ? 'checked' : '' ?> required><span><?= e($label) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      <?php endforeach; ?>
      <div class="step-nav ff-nav"><button type="button" class="btn btn-outline" id="ff-prev">Back</button><button type="button" class="btn btn-primary" id="ff-next">Next</button><button type="submit" class="btn btn-primary" id="ff-submit" hidden>Show my matches</button></div>
    </form>
    <?php if (!$uid): ?><p class="muted small center">Log in or create an account first if you'd like your Taste Profile saved automatically. You can also save it afterwards.</p><?php endif; ?>
  </div>
</section>
<script src="<?= e(asset('js/flavour_finder.js')) ?>" defer></script>
