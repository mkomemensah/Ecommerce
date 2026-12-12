<?php
// shows for pages that aren't built yet
?>
<section class="section">
  <div class="container narrow center">
    <p class="eyebrow">In development</p>
    <h1><?= e($page_title ?? 'This page') ?></h1>
    <p class="lead">This part of POOKIES hasn't been built yet. It is scheduled for a later development phase.</p>
    <a class="btn btn-primary" href="<?= e(route('home')) ?>">Back to home</a>
  </div>
</section>
