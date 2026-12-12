<?php
// the cart
$cartC = new CartController();
$cart = $cartC->summary();
$lines = $cart['lines'];
$sel = $cartC->summary(null, true);            // ticked items only = what checkout will charge for
$selectedCount = count(array_filter($lines, fn($l) => $l['selected']));
// the code they tried at checkout, so they can see how close they are
$hint = null;
if ($lines && !empty($_SESSION['coupon_try'])) {
    $v = (new CouponController())->validate($_SESSION['coupon_try'], (float) $sel['subtotal'], current_user_id());
    if ($v['ok'] || isset($v['short'])) { $hint = ['code' => $v['ok'] ? $v['coupon']['code'] : $v['code'], 'min' => $v['ok'] ? (float) $v['coupon']['min_order_value'] : $v['min']]; }
    else { unset($_SESSION['coupon_try']); }   // expired, used up etc, stop reminding them
}
?>
<section class="section-sm">
  <div class="container">
    <nav class="breadcrumbs"><a href="<?= e(route('home')) ?>">Home</a> / <span>Cart</span></nav>
    <h1 class="h-md">Your cart</h1>
    <?php if (!$lines): ?>
      <div class="empty-state"><h3>Your cart is empty</h3><p class="muted">Add some cookies or build your own box.</p>
        <a class="btn btn-primary" href="<?= e(route('all_products')) ?>">Shop cookies</a> <a class="btn btn-outline" href="<?= e(route('cookie_lab')) ?>">Open The Cookie Lab</a></div>
    <?php else: ?>
      <?php foreach ($cart['problems'] as $pr): ?><p class="notice notice-error"><?= e($pr) ?></p><?php endforeach; ?>
      <div class="cart-layout">
        <div class="cart-lines" id="cart-lines" data-select-url="<?= e(action_url('cart_select_action')) ?>">
          <div class="cart-toolbar">
            <label class="cb"><input type="checkbox" id="cart-all" <?= $selectedCount === count($lines) ? 'checked' : '' ?>><span class="cb-box" aria-hidden="true"></span><span>Select all (<?= count($lines) ?>)</span></label>
            <form action="<?= e(action_url('cart_select_action')) ?>" method="post" id="remove-selected-form" data-confirm="Remove the selected items from your cart?" data-confirm-collapse=".cart-line.is-checked">
              <?= csrf_field() ?><input type="hidden" name="op" value="remove">
              <span id="remove-selected-ids"><?php foreach ($lines as $l): if ($l['selected']): ?><input type="hidden" name="item_ids[]" value="<?= (int) $l['id'] ?>"><?php endif; endforeach; ?></span>
              <button class="cart-remove-sel" type="submit" id="remove-selected" <?= $selectedCount ? '' : 'disabled' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Remove selected</button>
            </form>
          </div>
          <?php foreach ($lines as $l): ?>
          <div class="cart-line <?= $l['problem'] ? 'has-problem' : '' ?><?= $l['selected'] ? ' is-checked' : '' ?>" data-line="<?= (int) $l['id'] ?>" data-total="<?= e($l['line_total']) ?>" data-qty="<?= (int) $l['qty'] ?>">
            <label class="cb cart-cb"><input type="checkbox" class="cart-pick" value="<?= (int) $l['id'] ?>" <?= $l['selected'] ? 'checked' : '' ?> aria-label="Include <?= e($l['name']) ?> in this order"><span class="cb-box" aria-hidden="true"></span></label>
            <?php if ($l['type'] === 'product'): ?>
              <img src="<?= e(product_image($l['image'])) ?>" alt="<?= e($l['name']) ?>" width="90" height="90" data-fallback>
            <?php else: ?><div class="box-mini"><?php foreach ($l['details']['slots'] as $s): ?><i style="background-image:url('<?= e(product_image($s['image'])) ?>')" title="<?= e($s['name']) ?>"></i><?php endforeach; ?></div><?php endif; ?>
            <div class="cart-line-main">
              <h3><?= $l['type'] === 'product' ? '<a href="' . e(route('single_product', ['slug' => $l['slug']])) . '">' . e($l['name']) . '</a>' : e($l['name']) ?></h3>
              <?php if ($l['type'] === 'custom_box'): ?>
                <p class="muted small box-contents"><?php $parts = []; foreach ($l['details']['usage'] as $pid => $n) { foreach ($l['details']['slots'] as $s) { if ((int) $s['product_id'] === $pid) { $parts[] = $n . ' x ' . $s['name']; break; } } } echo e(implode(', ', $parts)); ?></p>
              <?php endif; ?>
              <p class="muted small"><?= e(format_money($l['unit_price'])) ?><?= $l['type'] === 'product' ? ' each' : '' ?></p>
              <?php if ($l['problem']): ?><p class="field-error"><?= e($l['problem']) ?></p><?php endif; ?>
            </div>
            <?php if ($l['type'] === 'product'): ?>
            <form action="<?= e(action_url('update_qty_action')) ?>" method="post" class="qty-form">
              <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $l['id'] ?>">
              <button class="qty-btn" name="qty" value="<?= $l['qty'] - 1 ?>" aria-label="Decrease quantity"<?= $l['qty'] <= 1 ? ' data-confirm="Remove ' . e($l['name']) . ' from your cart?" data-confirm-collapse=\'.cart-line[data-line="' . (int) $l['id'] . '"]\'' : '' ?>>&minus;</button>
              <span class="qty-val" aria-live="polite"><?= (int) $l['qty'] ?></span>
              <button class="qty-btn" name="qty" value="<?= $l['qty'] + 1 ?>" aria-label="Increase quantity" <?= $l['qty'] >= $l['max'] ? 'disabled' : '' ?>>+</button>
            </form>
            <?php endif; ?>
            <strong class="line-total"><?= e(format_money($l['line_total'])) ?></strong>
            <form action="<?= e(action_url('remove_from_cart_action')) ?>" method="post" data-confirm="Remove <?= e($l['name']) ?> from your cart?" data-confirm-collapse='.cart-line[data-line="<?= (int) $l['id'] ?>"]'><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $l['id'] ?>"><button class="link-btn" type="submit">Remove</button></form>
          </div>
          <?php endforeach; ?>
          <form action="<?= e(action_url('clear_cart_action')) ?>" method="post" data-confirm="Remove everything from your cart?" data-confirm-collapse=".cart-line"><?= csrf_field() ?><button class="link-btn cart-clear" type="submit">Clear cart</button></form>
        </div>
        <aside class="summary-card">
          <h3>Summary</h3>
          <div class="sum-row"><span>Subtotal (<span id="sel-count"><?= (int) $sel['count'] ?></span> item<span id="sel-plural"><?= $sel['count'] === 1 ? '' : 's' ?></span>)</span><strong id="sel-subtotal"><?= e(format_money($sel['subtotal'])) ?></strong></div>
          <p class="muted small" id="sel-note"><?= $selectedCount < count($lines) ? 'Only ticked items are checked out. The rest stay in your cart for later.' : 'Delivery fee and discount codes are applied at checkout. Orders need 48 hours\' notice.' ?></p>
          <?php if ($hint): $gap = max(0, $hint['min'] - (float) $sel['subtotal']); ?><p class="coupon-hint small<?= $gap > 0 ? '' : ' is-met' ?>" id="coupon-hint" data-code="<?= e($hint['code']) ?>" data-min="<?= e($hint['min']) ?>"><?= $gap > 0 ? 'Add ' . e(format_money($gap)) . ' more to use ' . e($hint['code']) . '.' : e($hint['code']) . ' will be applied at checkout.' ?></p><?php endif; ?>
          <?php if ($sel['problems']): ?><span class="btn btn-block btn-disabled" id="checkout-btn">Fix the ticked items to continue</span>
          <?php else: ?><a class="btn btn-primary btn-block<?= $selectedCount ? '' : ' btn-disabled' ?>" id="checkout-btn" href="<?= e(route('checkout')) ?>" <?= $selectedCount ? '' : 'aria-disabled="true" tabindex="-1"' ?>>Checkout</a><?php endif; ?>
          <a class="btn btn-outline btn-block mt-sm" href="<?= e(route('all_products')) ?>">Keep shopping</a>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>
<script src="<?= e(asset('js/cart_select.js')) ?>" defer></script>
