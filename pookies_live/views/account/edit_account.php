<?php
// edit name and phone
$user = (new CustomerController())->getById(current_user_id()); ?>
<section class="section-sm"><div class="container account-layout">
  <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>
  <div class="account-main narrow">
    <h1 class="h-md">Edit your details</h1>
    <form action="<?= e(action_url('update_account_action')) ?>" method="post" data-edit data-validate novalidate>
      <?= csrf_field() ?>
      <div class="form-row">
        <?= form_field('first_name', 'First name', 'text', ['maxlength' => 60, 'value' => e($_SESSION['old']['first_name'] ?? $user['first_name']), 'rule' => 'required', 'autocomplete' => 'given-name', 'attrs' => 'data-tidy-name']) ?>
        <?= form_field('last_name', 'Last name', 'text', ['maxlength' => 60, 'value' => e($_SESSION['old']['last_name'] ?? $user['last_name']), 'rule' => 'required', 'autocomplete' => 'family-name', 'attrs' => 'data-tidy-name']) ?>
      </div>
      <div class="form-group"><label>Email</label><input type="email" value="<?= e($user['email']) ?>" disabled><div class="field-hint">Email can't be changed here. Contact us if you need to update it.</div></div>
      <?= form_field('phone', 'Phone number', 'tel', ['value' => e($_SESSION['old']['phone'] ?? $user['phone']), 'rule' => 'phone', 'autocomplete' => 'tel', 'hint' => 'Ghana numbers: 0XXXXXXXXX or +233XXXXXXXXX']) ?>
      <button class="btn btn-primary" type="submit">Save changes</button> <a class="btn btn-outline" href="<?= e(route('my_account')) ?>">Cancel</a>
    </form>
  </div>
</div></section>
<?php form_errors_clear(); old_clear(); ?>
<script src="<?= e(asset('js/validate.js')) ?>" defer></script>
