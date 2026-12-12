<?php
// customer updates their name and phone
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
$r = (new CustomerController())->updateProfile(current_user_id(), post_str('first_name', 80), post_str('last_name', 80), post_str('phone', 30));
if (!$r['ok']) { form_errors_set($r['errors']); old_set($_POST); flash('error', 'Please check the highlighted fields.'); redirect_to('edit_account'); }
$_SESSION['user_name'] = tidy_name(post_str('first_name', 80));
old_clear();
flash('success', 'Your details have been updated.');
redirect_to('my_account');
