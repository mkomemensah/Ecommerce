<?php
// forgot password form
?>
<section class="section auth-section">
  <div class="container auth-card">
    <p class="eyebrow">Account help</p>
    <h1 class="h-md">Forgot your password?</h1>
    <p class="muted">Enter your email and we'll send you a one-time link to choose a new password.</p>
    <form action="<?= e(action_url('forgot_password_action')) ?>" method="post">
      <?= csrf_field() ?>
      <?= form_field('email', 'Email address', 'email', ['autocomplete' => 'email']) ?>
      <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
    </form>
    <p class="center mt"><a href="<?= e(route('login')) ?>">Back to log in</a></p>
  </div>
</section>
