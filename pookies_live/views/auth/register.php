<?php
// sign up
?>
<section class="section auth-section">
  <div class="container auth-card">
    <p class="eyebrow">Join POOKIES</p>
    <h1 class="h-md">Create your account</h1>
    <form action="<?= e(action_url('register_action')) ?>" method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="form-row">
        <?= form_field('first_name', 'First name', 'text', ['maxlength' => 60, 'autocomplete' => 'given-name', 'attrs' => 'data-tidy-name', 'rule' => 'required']) ?>
        <?= form_field('last_name', 'Last name', 'text', ['maxlength' => 60, 'autocomplete' => 'family-name', 'attrs' => 'data-tidy-name', 'rule' => 'required']) ?>
      </div>
      <?= form_field('email', 'Email address', 'email', ['autocomplete' => 'email', 'rule' => 'email']) ?>
      <?= form_field('phone', 'Phone number', 'tel', ['autocomplete' => 'tel', 'rule' => 'phone', 'placeholder' => '024 123 4567', 'hint' => 'Ghana numbers: 0XXXXXXXXX or +233XXXXXXXXX']) ?>
      <?= form_field('password', 'Password', 'password', ['autocomplete' => 'new-password', 'rule' => 'password']) ?>
      <ul class="pw-rules" id="pw-rules" aria-live="polite">
        <li data-r="len">8-64 characters</li><li data-r="upper">An uppercase letter</li><li data-r="lower">A lowercase letter</li>
        <li data-r="num">A number</li><li data-r="special">A special character</li><li data-r="space">No spaces</li><li data-r="user">Doesn't contain your email name</li>
      </ul>
      <?= form_field('confirm_password', 'Confirm password', 'password', ['autocomplete' => 'new-password', 'rule' => 'confirm']) ?>
      <div class="form-group">
        <label class="check"><input type="checkbox" name="terms" value="1" required data-rule="terms"> I accept the terms and conditions and privacy policy</label>
        <div class="field-error js-error" data-for="terms"></div><?= form_error('terms') ?>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <p class="center muted mt">Already have an account? <a href="<?= e(route('login')) ?>">Log in</a></p>
  </div>
</section>
<?php form_errors_clear(); old_clear(); ?>
<script src="<?= e(asset('js/validate.js')) ?>" defer></script>
