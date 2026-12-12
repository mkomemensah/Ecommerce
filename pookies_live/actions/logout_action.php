<?php
// logs the person out
require_once __DIR__ . '/../core/core.php';
action_begin('public', 'home');
logout_user();
flash('success', 'You have been logged out.');
redirect_to('home');
