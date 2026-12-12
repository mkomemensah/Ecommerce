<?php
// top menu for customers
$cartCount = (int) ($_SESSION['cart_count'] ?? 0);
$nav = [
    'all_products'   => 'Shop',
    'cookie_lab'     => 'The Cookie Lab',
    'flavour_finder' => 'Flavour Finder',
    'my_taste_profile' => 'Taste Profile',
    'cookie_of_the_week' => 'Cookie of the Week',
];
?>
<div class="announce">Order 48 hours ahead for delivery across Accra</div>
<header class="site-header">
  <div class="container nav-bar">
    <a class="brand" href="<?= e(route('home')) ?>" aria-label="POOKIES home">
      <img src="<?= e(asset('images/logo-dark.png')) ?>" alt="POOKIES" width="150" height="24">
    </a>
    <?php // phones: cart is always one tap away, the full menu is behind the button ?>
    <a class="cart-quick" href="<?= e(route('cart')) ?>" aria-label="Cart, <?= $cartCount ?> item<?= $cartCount === 1 ? '' : 's' ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      <span class="cart-count" data-cart-count <?= $cartCount > 0 ? '' : 'hidden' ?>><?= $cartCount ?></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
    <nav id="primary-nav" class="primary-nav" aria-label="Primary">
      <?php foreach ($nav as $page => $label): ?>
        <a href="<?= e(route($page)) ?>" class="<?= ($current_page ?? '') === $page ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <form class="nav-search" action="<?= e(APP_URL . '/index.php') ?>" method="get" role="search">
        <input type="hidden" name="page" value="search_results">
        <input type="search" name="q" placeholder="Search cookies" aria-label="Search cookies" maxlength="80">
      </form>
      <?php if (is_logged_in()): ?>
        <?php if (is_admin()): ?><a href="<?= e(route('admin_dashboard')) ?>">Admin</a><?php endif; ?>
        <a href="<?= e(route('my_account')) ?>">Hi, <?= e($_SESSION['user_name'] ?? 'there') ?></a>
        <form action="<?= e(action_url('logout_action')) ?>" method="post" class="nav-logout"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form>
      <?php else: ?>
        <a href="<?= e(route('login')) ?>">Log in</a>
      <?php endif; ?>
      <a class="cart-link" href="<?= e(route('cart')) ?>" aria-label="Cart">
        Cart<span class="cart-count" id="cart-count" data-cart-count <?= $cartCount > 0 ? '' : 'hidden' ?>><?= $cartCount ?></span>
      </a>
    </nav>
  </div>
</header>
