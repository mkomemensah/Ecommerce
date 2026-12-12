
<?php

/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - I also used AI to troubleshoot issues involving PHP includes, dynamic content
 *   and the display of information retrieved from the database.
 *
 * Independently developed:
 * - Deciding the overall layout and appearance of the website.
 * - Determining the information that should appear in each section.
 * - Deciding the navigation structure and placement of elements.
 * - Reviewing and adjusting the layouts based on the design I wanted.
 *
 * Also applies to: views/layout/footer.php, views/layout/navigation.php,
 * views/layout/sidebar.php, views/layout/admin_sidebar.php,
 * views/layout/catalogue.php, views/layout/product_card.php,
 * views/404.php, views/coming_soon.php, views/credits.php,
 * js/main.js, js/animations.js
 */










// <head> and the top of every page
// needs $page_title, $isAdminPage, $current_page
$isAdminPage = $isAdminPage ?? false;
$title = ($page_title ?? 'Home') . ' | ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="description" content="POOKIES - freshly baked cookies in Accra. Build your own box in The Cookie Lab.">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/animations.css')) ?>">
  <?php if ($isAdminPage): ?>
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
  <script<?= nonce_attr() ?>>window.POOKIES = { baseUrl: <?= json_encode(APP_URL) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
</head>
<body class="<?= $isAdminPage ? 'is-admin' : 'is-site' ?> page-<?= e($current_page ?? 'home') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php if (!$isAdminPage) { require __DIR__ . '/navigation.php'; } ?>
<div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true">
  <?php foreach (flash_pull() as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
