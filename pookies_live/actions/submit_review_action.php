<?php
// customer leaves a review
require_once __DIR__ . '/../core/core.php';
action_begin('auth', 'login');
rate_limit_or_fail('review', 6, 3600, 'my_reviews');
$pid = post_int('product_id');
$r = (new ReviewController())->submit(current_user_id(), $pid, post_int('rating'), post_str('title', 120), post_str('body', 2000));
$p = (new ProductController())->getById($pid);
action_done($r['ok'], $r['message'], 'single_product', ['slug' => $p['slug'] ?? '']);
