<?php
// new password form (from the email link)
$token = (string) ($_GET['token'] ?? '');
$valid = $token !== '' && ctype_xdigit($token) && (new CustomerController())->resetTokenValid($token);
?>
<section class="section auth-section">
  <div class="container auth-card">
    <h1 class="h-md">Choose a new password</h1>
    <?php if (!$valid): ?>
      <p class="notice notice-error">This reset link is invalid or has expired.</p>
      <a class="btn btn-primary" href="<?= e(route('forgot_password')) ?>">Request a new link</a>
    <?php else: ?>
    <form action="<?= e(action_url('reset_password_action')) ?>" method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <?= form_field('password', 'New password', 'password', ['autocomplete' => 'new-password', 'rule' => 'password']) ?>
      <ul class="pw-rules" id="pw-rules"><li data-r="len">8-64 characters</li><li data-r="upper">An uppercase letter</li><li data-r="lower">A lowercase letter</li><li data-r="num">A number</li><li data-r="special">A special character</li><li data-r="space">No spaces</li></ul>
      <?= form_field('confirm_password', 'Confirm new password', 'password', ['autocomplete' => 'new-password', 'rule' => 'confirm']) ?>
      <button class="btn btn-primary btn-block" type="submit">Update password</button>
    </form>
    <script src="<?= e(asset('js/validate.js')) ?>" defer></script>
    <?php endif; ?>
  </div>
</section>
