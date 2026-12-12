<?php
// login
?>
<section class="section auth-section">
  <div class="container auth-card">
    <p class="eyebrow">Welcome back</p>
    <h1 class="h-md">Log in</h1>
    <form action="<?= e(action_url('login_action')) ?>" method="post">
      <?= csrf_field() ?>
      <?= form_field('email', 'Email address', 'email', ['autocomplete' => 'email']) ?>
      <?= form_field('password', 'Password', 'password', ['autocomplete' => 'current-password']) ?>
      <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="center mt"><a href="<?= e(route('forgot_password')) ?>">Forgot your password?</a></p>
    <p class="center muted">New to POOKIES? <a href="<?= e(route('register')) ?>">Create an account</a></p>
  </div>
</section>
<?php old_clear(); ?>
