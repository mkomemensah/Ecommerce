<?php


/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - I used AI to help implement the account management functionality and
 *   troubleshoot issues involving customer information and database updates.
 * - I had already identified the actions customers should be able to perform,
 *   including viewing and editing their information, changing passwords,
 *   saving delivery addresses and deleting their accounts.
 * - I used AI to help structure the forms and understand how submitted information
 *   should be validated and updated in the database.
 * - For account editing, I used AI to help retrieve the currently logged-in
 *   customer's information and ensure updates were applied to the correct account.
 * - I also used AI to troubleshoot issues involving password changes,
 *   address management and account deletion.
 *
 * Independently developed:
 * - Identifying the account management features customers should have.
 * - Deciding what information customers should be able to edit.
 * - Determining how addresses should be managed.
 * - Defining the overall account management experience.
 * - Testing the different account actions.
 *
 * Also applies to: views/account/edit_account.php,
 * views/account/change_password.php, actions/update_account_action.php,
 * actions/change_password_action.php, actions/save_address_action.php,
 * actions/delete_address_action.php, actions/delete_account_action.php,
 * js/autofill.js
 */



// my account: details, saved addresses, delete account
$uid = current_user_id();
$c = new CustomerController();
$user = $c->getById($uid);
$zones = (new DeliveryController())->zones();
$addresses = $c->listAddresses($uid);
$notes = new NotificationController();
$updates = array_slice($notes->forUser($uid), 0, 4);
$notes->markAllRead($uid);
$profile = (new TasteProfileController())->getProfile($uid);
$orders = (new OrderController())->listForUser($uid);
$reviews = (new ReviewController())->byUser($uid);

// quick stats, only paid orders count as spend
$paidOrders = array_filter($orders, fn($o) => $o['payment_status'] === 'paid' && $o['status'] !== 'cancelled');
$spent = array_sum(array_map(fn($o) => (float) $o['total'], $paidOrders));
$latest = $orders[0] ?? null;
$journey = OrderClass::JOURNEY;
$step = $latest ? array_search($latest['status'], $journey, true) : false;
$initials = mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1));
$hour = (int) now_accra()->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$ico = fn(string $d): string => '<svg class="acc-ico" viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main acc">

    <div class="acc-hero">
      <div class="acc-avatar" aria-hidden="true"><?= e($initials) ?></div>
      <div class="acc-hero-text">
        <p class="eyebrow"><?= $greeting ?></p>
        <h1 class="acc-name">Hello, <?= e($user['first_name']) ?></h1>
        <p class="muted small">Member since <?= e(date('F Y', strtotime($user['created_at']))) ?></p>
      </div>
      <div class="acc-stats">
        <div><strong><?= count($paidOrders) ?></strong><span>Order<?= count($paidOrders) === 1 ? '' : 's' ?></span></div>
        <div><strong><?= e(format_money($spent)) ?></strong><span>Spent</span></div>
        <div><strong><?= count($reviews) ?></strong><span>Review<?= count($reviews) === 1 ? '' : 's' ?></span></div>
      </div>
    </div>

    <?php if ($latest): ?>
    <div class="acc-card acc-latest">
      <div class="acc-card-head">
        <div><p class="acc-label">Latest order</p><h2 class="acc-title"><?= e($latest['order_number']) ?></h2>
          <p class="muted small">Placed <?= e(date('j M Y', strtotime($latest['placed_at']))) ?> &middot; <?= e(format_money($latest['total'])) ?><?= $latest['delivery_date'] ? ' &middot; Delivery ' . e(date('D j M', strtotime($latest['delivery_date']))) : '' ?></p></div>
        <span class="chip chip-status chip-<?= e($latest['status']) ?>"><?= e(status_label($latest['status'])) ?></span>
      </div>
      <?php if ($step !== false): ?>
      <ol class="acc-track" aria-label="Order progress">
        <?php foreach ($journey as $i => $s): ?>
          <li class="<?= $i < $step ? 'done' : ($i === $step ? 'now' : '') ?>"><span class="acc-dot"></span><span class="acc-step"><?= e(status_label($s)) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
      <div class="acc-actions">
        <a class="btn btn-primary btn-small" href="<?= e(route('order_tracking', ['id' => $latest['id']])) ?>">Track order</a>
        <a class="btn btn-outline btn-small" href="<?= e(route('order_details', ['id' => $latest['id']])) ?>">View details</a>
        <?php if (!empty($latest['receipt_id'])): ?><a class="acc-link" href="<?= e(route('receipt', ['id' => $latest['id']])) ?>">Receipt &rarr;</a><?php endif; ?>
      </div>
    </div>
    <?php else: ?>
    <div class="acc-card acc-empty">
      <div><h2 class="acc-title">No orders yet</h2><p class="muted">Your first box is waiting. Build your own in The Cookie Lab or pick from the shop.</p></div>
      <div class="acc-actions"><a class="btn btn-primary btn-small" href="<?= e(route('cookie_lab')) ?>">Build a box</a><a class="btn btn-outline btn-small" href="<?= e(route('all_products')) ?>">Shop cookies</a></div>
    </div>
    <?php endif; ?>

    <div class="acc-tiles">
      <a class="acc-tile" href="<?= e(route('my_orders')) ?>"><?= $ico('<path d="M6 2h12l2 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6z"/><path d="M4 6h16M9 10a3 3 0 0 0 6 0"/>') ?><strong>My orders</strong><span><?= count($orders) ?> in total</span></a>
      <a class="acc-tile" href="<?= e(route('my_receipts')) ?>"><?= $ico('<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>') ?><strong>Receipts</strong><span>Download &amp; print</span></a>
      <a class="acc-tile acc-tile-pink" href="<?= e(route($profile ? 'my_taste_profile' : 'flavour_finder')) ?>"><?= $ico('<path d="M12 21s-8-4.5-8-11a5 5 0 0 1 8-4 5 5 0 0 1 8 4c0 6.5-8 11-8 11z"/>') ?><strong>Taste Profile</strong><span><?= $profile ? e($profile['profile_name']) : 'Take the quiz' ?></span></a>
      <a class="acc-tile" href="<?= e(route('my_reviews')) ?>"><?= $ico('<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>') ?><strong>Reviews</strong><span><?= count($reviews) ?> written</span></a>
    </div>

    <div class="acc-grid">
      <div class="acc-card">
        <div class="acc-card-head"><h2 class="acc-title">Your details</h2><a class="acc-link" href="<?= e(route('edit_account')) ?>">Edit</a></div>
        <dl class="acc-details">
          <dt>Name</dt><dd><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd>
          <dt>Email</dt><dd><?= e($user['email']) ?></dd>
          <dt>Phone</dt><dd><?= e($user['phone']) ?></dd>
        </dl>
        <a class="acc-link small" href="<?= e(route('change_password')) ?>">Change password &rarr;</a>
      </div>
      <div class="acc-card">
        <div class="acc-card-head"><h2 class="acc-title">Recent updates</h2></div>
        <?php if (!$updates): ?><p class="muted small">Updates about your orders will appear here.</p>
        <?php else: ?><ul class="acc-updates">
          <?php foreach ($updates as $n): ?><li><span class="acc-dot"></span><div><strong><?= e($n['subject']) ?></strong><span class="muted small"><?= e(date('j M, g:i A', strtotime($n['created_at']))) ?></span></div></li><?php endforeach; ?>
        </ul><?php endif; ?>
      </div>
    </div>

    <div class="acc-card">
      <div class="acc-card-head"><h2 class="acc-title">Saved addresses</h2><span class="muted small">Used to speed up checkout</span></div>
      <div class="acc-addresses">
        <?php foreach ($addresses as $a): ?>
          <div class="acc-address">
            <div class="acc-address-top"><strong><?= e($a['label']) ?></strong><?php if ($a['is_default']): ?><span class="chip">Default</span><?php endif; ?></div>
            <p><?= e($a['recipient_name']) ?> &middot; <?= e($a['phone']) ?><br><?= e($a['address_line']) ?>, <?= e($a['area'] ? $a['area'] . ', ' : '') ?><?= e($a['city']) ?></p>
            <?php if ($a['zone_name']): ?><p class="muted small">Zone: <?= e($a['zone_name']) ?></p><?php endif; ?>
            <form action="<?= e(action_url('delete_address_action')) ?>" method="post" data-confirm="Remove this address?"><?= csrf_field() ?><input type="hidden" name="address_id" value="<?= (int) $a['id'] ?>"><button class="link-btn small">Remove</button></form>
          </div>
        <?php endforeach; ?>
        <details class="acc-address acc-address-add">
          <summary><span class="acc-plus" aria-hidden="true">+</span>Add an address</summary>
          <form action="<?= e(action_url('save_address_action')) ?>" method="post" class="mt-sm"><?= csrf_field() ?>
            <div class="form-row"><div class="form-group"><label>Label</label><input type="text" name="label" value="Home" maxlength="60" list="pk-labels" autocomplete="off"><datalist id="pk-labels"><option value="Home"><option value="Work"><option value="Mum's house"><option value="Office"></datalist></div><div class="form-group"><label>Recipient name</label><input type="text" name="recipient_name" autocomplete="shipping name" data-tidy-name required maxlength="120"></div></div>
            <div class="form-row"><div class="form-group"><label>Phone</label><input type="tel" name="phone" autocomplete="shipping tel" inputmode="tel" required placeholder="024 123 4567" maxlength="30" pattern="<?= GH_PHONE_PATTERN ?>"></div><div class="form-group"><label>Zone</label><select name="zone_id"><option value="">Choose...</option><?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>"><?= e($z['name']) ?></option><?php endforeach; ?></select></div></div>
            <div class="form-group"><label>Street address</label><input type="text" name="address_line" autocomplete="shipping street-address" placeholder="e.g. 12 Oxford Street" required maxlength="255"></div>
            <div class="form-row"><div class="form-group"><label>Area</label><input type="text" name="area" list="pk-areas" autocomplete="shipping address-level3" placeholder="Start typing, e.g. Osu" data-area-zone="[name=zone_id]" maxlength="120"></div><div class="form-group"><label>City</label><input type="text" name="city" value="Accra" autocomplete="shipping address-level2" maxlength="120" required></div></div>
            <label class="check"><input type="checkbox" name="is_default" value="1"> Make this my default address</label>
            <button class="btn btn-primary btn-small mt-sm" type="submit">Save address</button>
            <?= area_datalist() ?>
          </form>
        </details>
      </div>
    </div>

    <details class="danger-zone acc-danger"><summary>Delete my account</summary>
      <p class="muted small">This removes your personal details, addresses and Taste Profile. Past orders are kept anonymously for accounting.</p>
      <form action="<?= e(action_url('delete_account_action')) ?>" method="post" data-confirm="Delete your POOKIES account? This cannot be undone." data-confirm-ok="Delete my account"><?= csrf_field() ?>
        <div class="form-group"><label>Confirm your password</label><input type="password" name="password" required autocomplete="current-password"></div>
        <label class="check"><input type="checkbox" name="confirm_delete" value="1" required> I understand this cannot be undone</label>
        <button class="btn btn-outline mt-sm" type="submit">Delete my account</button></form></details>
  </div>
</div></section>
