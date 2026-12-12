<?php
// checkout: address, delivery date + slot, gift, coupon
$uid = current_user_id();
$cust = new CustomerController(); $user = $cust->getById($uid);
$orders = new OrderController(); $delivery = new DeliveryController();
$addresses = $cust->listAddresses($uid);
$zones = $delivery->zones(); $earliest = $delivery->earliestStart(); $suggest = $delivery->earliestAvailable();
$old = $_SESSION['checkout_old'] ?? [];
$defaultAddr = $addresses[0] ?? null;
$zoneId = (int) ($old['zone_id'] ?? ($defaultAddr['zone_id'] ?? 0));
if (!isset($old['coupon_code']) && !empty($_SESSION['coupon_try'])) { $old['coupon_code'] = $_SESSION['coupon_try']; }   // the code they tried before going back to shop
$q = $orders->quote($uid, $old['coupon_code'] ?? null, $zoneId ?: null);
$cart = $q['cart'];
if ($cart['empty']) { flash('info', (new CartController())->summary()['empty'] ? 'Your cart is empty.' : 'Tick at least one item in your cart to check out.'); redirect_to('cart'); }
$val = fn(string $k, string $fallback = '') => e($old[$k] ?? $fallback);
$sim = PaymentClass::simulationMode();
$blocked = $delivery->blockedDates();
?>
<section class="section-sm co-page">
  <div class="container">
    <nav class="breadcrumbs"><a href="<?= e(route('cart')) ?>">Cart</a> / <span>Checkout</span></nav>
    <div class="co-head">
      <h1 class="h-md">Checkout</h1>
      <ol class="co-steps" id="steps" aria-label="Checkout progress">
        <?php foreach (['Delivery details', 'Date & time', 'Review & pay'] as $i => $label): ?><li data-step-label="<?= $i + 1 ?>"><span><?= $i + 1 ?></span><em><?= e($label) ?></em></li><?php endforeach; ?>
      </ol>
    </div>
    <?php foreach ($cart['problems'] as $pr): ?><p class="notice notice-error"><?= e($pr) ?> <a href="<?= e(route('cart')) ?>">Fix in cart</a></p><?php endforeach; ?>

    <form id="checkout-form" class="co-layout" action="<?= e(action_url('place_order_action')) ?>" method="post" data-quote-url="<?= e(action_url('apply_coupon_action')) ?>" data-avail-url="<?= e(action_url('delivery_availability')) ?>"
          data-earliest="<?= e($earliest->format('Y-m-d')) ?>" data-blocked='<?= e(json_encode($blocked)) ?>' data-lead="<?= (int) $delivery->leadHours() ?>"<?= $old ? ' data-has-old="1"' : '' ?> novalidate>
      <?= csrf_field() ?>
      <div class="co-main">
        <div class="step-panel co-panel" data-step="1">
          <div class="co-panel-head"><h2 class="h-sm">Delivery details</h2><p class="muted small">Where should we bring your cookies?</p></div>
          <div class="co-contact">
            <div class="co-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1))) ?></div>
            <div><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><span class="muted small"><?= e($user['email']) ?> &middot; <?= e($user['phone']) ?></span></div>
            <a class="co-link" href="<?= e(route('edit_account')) ?>">Edit</a>
          </div>
        <?php if ($addresses): ?><div class="form-group"><label for="saved_address">Use a saved address</label>
          <select id="saved_address"><option value="">Enter a new address</option>
            <?php foreach ($addresses as $a): ?><option value="<?= (int) $a['id'] ?>" data-recipient="<?= e($a['recipient_name']) ?>" data-phone="<?= e($a['phone']) ?>" data-line="<?= e($a['address_line']) ?>" data-area="<?= e($a['area']) ?>" data-city="<?= e($a['city']) ?>" data-zone="<?= (int) $a['zone_id'] ?>"><?= e($a['label'] . ' - ' . $a['address_line']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <div class="form-row">
          <div class="form-group"><label for="recipient_name">Recipient name</label><input type="text" id="recipient_name" name="recipient_name" autocomplete="shipping name" data-tidy-name required value="<?= $val('recipient_name', $defaultAddr['recipient_name'] ?? $user['first_name'] . ' ' . $user['last_name']) ?>" maxlength="120"></div>
          <div class="form-group"><label for="delivery_phone">Recipient phone</label><input type="tel" id="delivery_phone" name="delivery_phone" autocomplete="shipping tel" inputmode="tel" required value="<?= $val('delivery_phone', $defaultAddr['phone'] ?? $user['phone']) ?>" placeholder="024 123 4567" maxlength="30" pattern="<?= GH_PHONE_PATTERN ?>"></div>
        </div>
        <div class="form-group"><label for="address_line">Street address</label><input type="text" id="address_line" name="address_line" autocomplete="shipping street-address" placeholder="e.g. 12 Oxford Street, near the Shell station" required value="<?= $val('address_line', $defaultAddr['address_line'] ?? '') ?>" maxlength="255"></div>
        <div class="form-row">
          <div class="form-group"><label for="area">Area</label><input type="text" id="area" name="area" list="pk-areas" autocomplete="shipping address-level3" placeholder="Start typing, e.g. Osu" data-area-zone="#zone_id" value="<?= $val('area', $defaultAddr['area'] ?? '') ?>" maxlength="120"></div>
          <div class="form-group"><label for="city">City</label><input type="text" id="city" name="city" autocomplete="shipping address-level2" value="<?= $val('city', $defaultAddr['city'] ?? 'Accra') ?>" maxlength="120" required></div>
        </div>
        <div class="form-group"><label for="zone_id">Delivery zone</label>
          <select id="zone_id" name="zone_id" required><option value="">Choose a zone...</option>
            <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" data-fee="<?= e($z['fee']) ?>" <?= $zoneId === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['name'] . ' - ' . format_money($z['fee'])) ?><?= $z['description'] ? ' (' . e($z['description']) . ')' : '' ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="instructions">Delivery instructions (optional)</label><textarea id="instructions" name="instructions" rows="2" maxlength="500" data-quickfill='<?= e(json_encode(['Call me when you arrive', 'Leave it with security at the gate', 'Please don\'t ring the bell', 'Blue gate, second house on the left'])) ?>'><?= $val('instructions') ?></textarea></div>
        <label class="check"><input type="checkbox" name="is_gift" id="is_gift" value="1" <?= !empty($old['is_gift']) ? 'checked' : '' ?>> This order is a gift</label>
        <div id="gift-fields" class="gift-fields" hidden>
          <div class="form-row"><div class="form-group"><label for="gift_recipient_name">Gift recipient</label><input type="text" id="gift_recipient_name" name="gift_recipient_name" autocomplete="off" data-tidy-name value="<?= $val('gift_recipient_name') ?>" maxlength="120"></div>
            <div class="form-group"><label for="gift_occasion">Occasion</label><select id="gift_occasion" name="gift_occasion"><option value="">Choose...</option><?php foreach (OrderClass::GIFT_OCCASIONS as $oc): ?><option <?= ($old['gift_occasion'] ?? '') === $oc ? 'selected' : '' ?>><?= $oc ?></option><?php endforeach; ?></select></div></div>
          <div class="form-group"><label for="gift_message">Personal message (printed on the card)</label><textarea id="gift_message" name="gift_message" rows="3" maxlength="500" data-quickfill-by="#gift_occasion" data-quickfill='<?= e(json_encode([
   'Birthday' => ['Happy birthday! Enjoy every crumb.', 'Another year sweeter - happy birthday!'],
   'Anniversary' => ['Happy anniversary! Here\'s to many more sweet years.'],
   'Thank you' => ['Thank you so much - you\'re one in a million!', 'A little something to say thanks.'],
   'Congratulations' => ['Congratulations! You deserve every cookie.', 'So proud of you - well done!'],
   'Get well soon' => ['Get well soon - sending love and cookies.'],
   'Just because' => ['Just because you\'re awesome.', 'Thinking of you!'],
   'Holiday' => ['Happy holidays! Wishing you a sweet season.', 'Merry Christmas and a happy new year!'],
   '' => ['Enjoy!', 'Made with love, just for you.'],
 ])) ?>'><?= $val('gift_message') ?></textarea></div>
        </div>
        </div>

        <div class="step-panel co-panel" data-step="2">
          <div class="co-panel-head"><h2 class="h-sm">Delivery date &amp; time</h2><p class="muted small">Every box is baked fresh for you</p></div>
        <p class="notice">Every order is baked fresh, so we need at least <strong><?= (int) $delivery->leadHours() ?> hours</strong> between ordering and delivery. Your earliest possible delivery is <strong><?= e($earliest->format('D j M \a\t g:i A')) ?></strong>.</p>
        <?php if ($suggest): ?><p><button type="button" class="btn btn-small btn-pink" id="use-earliest" data-date="<?= e($suggest['date']) ?>" data-slot="<?= (int) $suggest['slot_id'] ?>">Pick the earliest available (<?= e(date('D j M', strtotime($suggest['date']))) ?>, <?= e($suggest['label']) ?>)</button></p><?php endif; ?>
        <div class="form-group"><label for="delivery_date">Delivery date</label><input type="date" id="delivery_date" name="delivery_date" required min="<?= e($earliest->format('Y-m-d')) ?>" max="<?= e(now_accra()->modify('+' . $delivery->windowDays() . ' days')->format('Y-m-d')) ?>" value="<?= $val('delivery_date') ?>"></div>
        <div id="date-message" class="field-error" aria-live="polite"></div>
        <fieldset class="slots" id="slots"><legend>Time slot</legend><p class="muted small">Choose a date to see available slots.</p></fieldset>
        <input type="hidden" id="slot_pref" value="<?= (int) ($old['slot_id'] ?? 0) ?>">
        </div>

        <div class="step-panel co-panel" data-step="3">
          <div class="co-panel-head"><h2 class="h-sm">Review &amp; pay</h2><p class="muted small">Check everything, then pay securely</p></div>
          <div class="co-review" id="review-delivery"></div>
          <div class="co-pay">
            <div class="co-pay-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="10" width="18" height="11" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/></svg></div>
            <div><strong><?= $sim ? 'Test payment (simulation)' : 'Pay securely with Paystack' ?></strong>
              <span class="muted small"><?= $sim ? 'No real money is taken. You will choose the outcome on the next screen.' : 'Card or mobile money (MTN, Telecel, AirtelTigo). We never see or store your card details.' ?></span></div>
            <?php if (!$sim): ?><span class="co-badges" aria-hidden="true"><i>VISA</i><i>MC</i><i>MoMo</i></span><?php endif; ?>
          </div>
          <label class="check co-confirm"><input type="checkbox" id="confirm_all" required> I confirm that my delivery details and date are correct.</label>
          <button type="submit" class="btn btn-primary btn-block co-pay-btn" id="place-order" <?= $cart['problems'] ? 'disabled' : '' ?>>Pay <span id="q-total-btn"><?= e(format_money($q['total'])) ?></span></button>
          <p class="muted small co-fine">Prices, delivery fee, discount and stock are re-checked on our server when you place the order.</p>
        </div>

        <div class="step-nav"><button type="button" class="btn btn-outline" id="prev-step">Back</button><button type="button" class="btn btn-primary" id="next-step">Continue</button></div>
      </div>

      <aside class="co-summary">
        <div class="co-summary-card">
          <div class="co-summary-head"><h2 class="h-sm">Your order</h2><span class="co-head-links"><a class="co-link" href="<?= e(route('all_products')) ?>">Keep shopping</a><a class="co-link" href="<?= e(route('cart')) ?>">Edit cart</a></span></div>
          <ul class="co-lines">
            <?php foreach ($cart['lines'] as $l): ?>
              <li>
                <span class="co-thumb"><?php if ($l['type'] === 'product'): ?><img src="<?= e(product_image($l['image'])) ?>" alt="" width="56" height="56" data-fallback><?php else: $imgs = array_slice(array_unique(array_column($l['details']['slots'], 'image')), 0, 4); ?><span class="co-box"><?php foreach ($imgs as $im): ?><img src="<?= e(product_image($im)) ?>" alt=""><?php endforeach; ?></span><?php endif; ?><b><?= (int) $l['qty'] ?></b></span>
                <span class="co-line-name"><?= e($l['name']) ?>
                  <?php if ($l['type'] === 'custom_box'): $c = []; foreach ($l['details']['slots'] as $sl) { $c[$sl['name']] = ($c[$sl['name']] ?? 0) + 1; } ?><small class="muted"><?= e(implode(', ', array_map(fn($n, $k) => $k . '× ' . $n, array_keys($c), $c))) ?></small>
                  <?php else: ?><small class="muted"><?= e(format_money($l['unit_price'])) ?> each</small><?php endif; ?></span>
                <strong><?= e(format_money($l['line_total'])) ?></strong>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="co-coupon">
            <div class="coupon-row"><input type="text" id="coupon_code" name="coupon_code" value="<?= $val('coupon_code') ?>" placeholder="Discount code" maxlength="40" autocomplete="off" aria-label="Discount code"><button type="submit" formaction="<?= e(action_url('apply_coupon_action')) ?>" formnovalidate class="btn btn-outline btn-small" id="apply-coupon">Apply</button></div>
            <div id="coupon-message" class="<?= $q['coupon_error'] ? 'field-error' : 'field-ok' ?> small" aria-live="polite" data-shop-url="<?= e(route('all_products')) ?>"><?= $q['coupon_error'] ? e($q['coupon_error']) : ($q['coupon'] ? 'Code ' . e($q['coupon']['code']) . ' applied. You save ' . e(format_money($q['discount'])) . '.' : '') ?><?php if ($q['coupon_short'] !== null): ?> <a class="co-link" href="<?= e(route('all_products')) ?>">Add more cookies</a><?php endif; ?></div>
          </div>
          <div class="co-totals">
            <div class="sum-row"><span>Subtotal</span><strong id="q-subtotal"><?= e(format_money($q['subtotal'])) ?></strong></div>
            <div class="sum-row co-discount<?= $q['discount'] > 0 ? '' : ' is-zero' ?>"><span>Discount</span><strong id="q-discount">-<?= e(format_money($q['discount'])) ?></strong></div>
            <div class="sum-row"><span>Delivery</span><strong id="q-fee"><?= $zoneId ? e(format_money($q['delivery_fee'])) : '<span class="muted">Choose a zone</span>' ?></strong></div>
            <div class="sum-row grand"><span>Total</span><strong id="q-total"><?= e(format_money($q['total'])) ?></strong></div>
          </div>
          <p class="co-secure"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg> Secure checkout<?= $sim ? '' : ' &middot; Powered by Paystack' ?></p>
        </div>
      </aside>
    </form>
  </div>
</section>
<?= area_datalist() ?>
<?php unset($_SESSION['checkout_old']); ?>
<script src="<?= e(asset('js/delivery.js')) ?>" defer></script>
<script src="<?= e(asset('js/checkout.js')) ?>" defer></script>
