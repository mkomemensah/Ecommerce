<?php
// the cookie lab, build your own box
$lab = new CookieLabController();
$sizes = $lab->boxSizes(true);
$productsList = (new ProductController())->cookieLabProducts();
$data = ['sizes' => array_map(fn($s) => ['id' => (int) $s['id'], 'qty' => (int) $s['quantity'], 'name' => $s['name'], 'price' => (float) $s['price']], $sizes),
         'products' => [], 'currency' => APP_CURRENCY, 'addUrl' => action_url('create_custom_box_action'), 'eventUrl' => action_url('cookie_lab_event_action'), 'cartUrl' => route('cart')];
foreach ($productsList as $p) {
    $fam = ['chocolate' => (int) $p['chocolate_level'], 'fruity' => (int) $p['fruity_level'], 'nutty' => (int) $p['nutty_level'], 'classic' => (int) $p['classic_level']];
    arsort($fam);
    $data['products'][] = ['id' => (int) $p['id'], 'name' => $p['name'], 'surcharge' => (float) $p['box_surcharge'], 'max' => (int) $p['available_qty'],
        'img' => product_image($p['primary_image']), 'family' => array_key_first($fam), 'texture' => $p['texture'],
        'allergens' => allergen_tags($p['allergens'])];
}
// allergies: chip labels for the js, and anything their taste profile already says (nut-free etc) gets ticked to start with
$data['allergenNames'] = array_map(fn($a) => $a[1], ALLERGENS);
$fromProfile = [];
if ($uid = current_user_id()) {
    $diet = (new TasteProfileController())->explicitAnswers($uid)['dietary'] ?? '';
    $fromProfile = ['nut-free' => ['peanuts', 'tree-nuts'], 'dairy-free' => ['milk'], 'egg-free' => ['eggs'], 'vegan' => ['milk', 'eggs'], 'gluten-free' => ['gluten']][$diet] ?? [];
}
$data['avoidFromProfile'] = $fromProfile;
?>
<link rel="stylesheet" href="<?= e(asset('css/cookie_lab.css')) ?>">
<section class="lab-hero">
  <div class="container">
    <p class="eyebrow">The Cookie Lab</p>
    <h1 class="h-md">Build your own box</h1>
    <p class="lead-sm">Pick a box size, then drag your favourite flavours into the box &mdash; or just tap a flavour to drop it into the next free space. Watch your box fill up in real time.</p>
    <noscript><p class="notice mt">The box builder needs JavaScript turned on to drag cookies in. You can still <a href="<?= e(route('all_products')) ?>">shop single cookies</a> without it.</p></noscript>
  </div>
</section>
<section class="section-sm lab-section">
  <div class="container">
    <?php if (!$sizes || !$productsList): ?>
      <div class="empty-state"><h3>The Cookie Lab is being restocked</h3><p class="muted">Please check back soon, or shop our ready-to-order cookies.</p><a class="btn btn-primary" href="<?= e(route('all_products')) ?>">Shop cookies</a></div>
    <?php else: ?>
    <script type="application/json" id="lab-data"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <div class="lab" id="lab">
      <div class="lab-left">
        <h2 class="h-sm">1. Choose a box size</h2>
        <div class="size-picker" role="radiogroup" aria-label="Box size">
          <?php foreach ($sizes as $i => $s): ?>
            <button type="button" class="size-btn" role="radio" data-size="<?= (int) $s['id'] ?>" aria-checked="<?= $i === 0 ? 'true' : 'false' ?>"><strong><?= (int) $s['quantity'] ?></strong><span>cookies</span><em><?= e(format_money($s['price'])) ?></em></button>
          <?php endforeach; ?>
        </div>
        <h2 class="h-sm">2. Pick your flavours</h2>
        <p class="muted small" id="lab-hint">Drag a cookie into the box, or tap one to add it to the next free space.</p>
        <div class="lab-allergy" role="group" aria-labelledby="allergy-title">
          <p class="lab-allergy-title" id="allergy-title"><strong>Allergic to anything?</strong> Tick it and we'll keep those cookies out of <em>Surprise me</em>.</p>
          <div class="lab-allergy-chips">
            <?php foreach (ALLERGENS as $slug => [$label]): ?>
              <button type="button" class="allergy-chip" data-allergen="<?= e($slug) ?>" aria-pressed="false"><?= e($label) ?></button>
            <?php endforeach; ?>
          </div>
          <p class="small muted lab-allergy-note" id="allergy-note" hidden></p>
        </div>
        <div class="flavour-filters" role="group" aria-label="Filter flavours">
          <?php foreach (['all' => 'All', 'chocolate' => 'Chocolatey', 'fruity' => 'Fruity', 'nutty' => 'Nutty', 'classic' => 'Classic'] as $fk => $fl): ?>
            <button type="button" class="ff-filter<?= $fk === 'all' ? ' is-active' : '' ?>" data-filter="<?= $fk ?>" aria-pressed="<?= $fk === 'all' ? 'true' : 'false' ?>"><?= $fl ?></button>
          <?php endforeach; ?>
        </div>
        <div class="flavour-list" id="flavour-list">
          <?php foreach ($productsList as $p):
            $avail = (int) $p['available_qty'];
            $fam = ['chocolate' => (int) $p['chocolate_level'], 'fruity' => (int) $p['fruity_level'], 'nutty' => (int) $p['nutty_level'], 'classic' => (int) $p['classic_level']];
            $families = implode(' ', array_keys(array_filter($fam, fn($v) => $v >= 3))) ?: array_key_first($fam);
            $dietNames = array_column($p['dietary'], 'name');
            // only show labels that make it different (like vegan), nut-free is on nearly all of them so it's pointless
            // full list is in the hover text
            $dietTag = in_array('Vegan', $dietNames, true) ? 'Vegan' : (in_array('Gluten-free', $dietNames, true) ? 'Gluten-free' : '');
            $tip = trim($p['short_description'] . ($dietNames ? ' ' . implode(', ', $dietNames) . '.' : '') . ($p['allergens'] ? ' Contains: ' . $p['allergens'] . '.' : ''));
            $low = $avail > 0 && $avail <= (int) $p['low_stock_threshold']; ?>
            <article class="flavour-card <?= $avail <= 0 ? 'is-out' : '' ?>" data-id="<?= (int) $p['id'] ?>" data-families="<?= e($families) ?>" title="<?= e($tip) ?>" <?= $avail > 0 ? 'draggable="true"' : '' ?> tabindex="0">
              <span class="fc-img"><img src="<?= e(product_image($p['primary_image'])) ?>" alt="" width="96" height="96" loading="lazy" draggable="false" data-fallback><span class="fc-count" data-count aria-live="polite" hidden>0</span></span>
              <span class="fc-text">
                <h3><?= e($p['name']) ?></h3>
                <?php $bits = [];
                  if ($avail <= 0) { $bits[] = '<span class="stock-out_of_stock">Unavailable</span>'; }
                  elseif ($low) { $bits[] = '<span class="stock-low_stock">Only ' . $avail . ' left</span>'; }
                  if ((float) $p['box_surcharge'] > 0) { $bits[] = '+' . e(format_money($p['box_surcharge'])); }
                  if ($dietTag) { $bits[] = e($dietTag); } ?>
                <?php if ($bits): ?><span class="fc-sub"><?= implode(' &middot; ', $bits) ?></span><?php endif; ?>
                <span class="fc-warn" data-warn hidden></span>
              </span>
              <span class="visually-hidden"><?= e($tip) ?></span>
              <button type="button" class="fc-add" <?= $avail <= 0 ? 'disabled' : '' ?> aria-label="Add <?= e($p['name']) ?> to box"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
            </article>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="lab-right">
        <div class="lab-sticky">
          <div class="lab-stats" aria-live="polite">
            <div><span class="stat-label">Box</span><strong id="st-size">-</strong></div>
            <div><span class="stat-label">Selected</span><strong id="st-selected">0</strong></div>
            <div><span class="stat-label">Spaces left</span><strong id="st-left">0</strong></div>
            <div><span class="stat-label">Total</span><strong id="st-total" class="price-tick">GHS 0.00</strong></div>
          </div>
          <div class="box-stage" id="box-stage">
            <div class="lab-box" id="lab-box" data-cols="3" aria-label="Your cookie box">
              <div class="box-lid-edge"></div>
              <div class="box-grid" id="box-grid"></div>
              <div class="box-ribbon" aria-hidden="true">POOKIES</div>
            </div>
          </div>
          <button type="button" class="lab-surprise" id="lab-surprise"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="4"/><circle cx="8.5" cy="8.5" r="1.3"/><circle cx="15.5" cy="8.5" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="8.5" cy="15.5" r="1.3"/><circle cx="15.5" cy="15.5" r="1.3"/></svg><span data-surprise-label>Can't decide? Surprise me</span></button>
          <div class="lab-progress"><div class="progress"><div class="progress-bar" id="lab-bar"></div></div><p class="small muted" id="lab-status">Choose a box size to begin.</p></div>
          <div class="price-breakdown small" id="price-breakdown"></div>
          <div class="composition" id="composition"></div>
          <div class="suggestions" id="suggestions" hidden><span class="small muted">Pairs well with what you've picked:</span><div id="suggest-chips"></div></div>
          <div class="lab-actions">
            <button type="button" class="btn btn-primary btn-block" id="lab-add" disabled>Fill your box to add it to the cart</button>
            <button type="button" class="link-btn" id="lab-clear">Clear box</button>
          </div>
          <div class="lab-done" id="lab-done" hidden><p><strong>Your box is in the cart!</strong></p><a class="btn btn-primary" href="<?= e(route('cart')) ?>">View cart</a> <button type="button" class="btn btn-outline" id="lab-again">Build another</button></div>
        </div>
      </div>
    </div>
    <div class="lab-bar-mobile" id="lab-mobile-bar" aria-live="polite"><span id="mb-text">0 selected</span><button type="button" class="btn btn-small btn-primary" id="mb-go">View box</button></div>
    <?php endif; ?>
  </div>
</section>
<script<?= nonce_attr() ?>>window.POOKIES_LAB_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= e(asset('js/cookie_lab.js')) ?>" defer></script>
