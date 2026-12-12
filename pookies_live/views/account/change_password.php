<?php
// change password page
?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main narrow">
    <h1 class="h-md">Change password</h1>
    <form action="<?= e(action_url('change_password_action')) ?>" method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', 'password', ['autocomplete' => 'current-password']) ?>
      <?= form_field('password', 'New password', 'password', ['autocomplete' => 'new-password', 'rule' => 'password']) ?>
      <ul class="pw-rules" id="pw-rules"><li data-r="len">8-64 characters</li><li data-r="upper">An uppercase letter</li><li data-r="lower">A lowercase letter</li><li data-r="num">A number</li><li data-r="special">A special character</li><li data-r="space">No spaces</li></ul>
      <?= form_field('confirm_password', 'Confirm new password', 'password', ['autocomplete' => 'new-password', 'rule' => 'confirm']) ?>
      <button class="btn btn-primary" type="submit">Update password</button>
    </form>
  </div>
</div></section>
<script src="<?= e(asset('js/validate.js')) ?>" defer></script>
