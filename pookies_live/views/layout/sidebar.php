<?php
// my account sidebar
$accountNav = [
    'my_account'       => 'Overview',
    'my_orders'        => 'My orders',
    'my_receipts'      => 'Receipts',
    'my_taste_profile' => 'Taste Profile',
    'my_reviews'       => 'My reviews',
    'edit_account'     => 'Edit details',
    'change_password'  => 'Change password',
];
?>
<aside class="account-sidebar" aria-label="Account">
  <?php foreach ($accountNav as $page => $label): ?>
    <a href="<?= e(route($page)) ?>" class="<?= ($current_page ?? '') === $page ? 'active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
  <form action="<?= e(action_url('logout_action')) ?>" method="post"><?= csrf_field() ?><button class="link-btn" type="submit">Log out</button></form>
</aside>
