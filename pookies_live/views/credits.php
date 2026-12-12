<?php
// photo / video credits (the licences say we have to show these)
$credits = [
    ['hero video', 'Cookies baking.webm', 'Beachfront B-Roll', 'CC BY 3.0', 'https://creativecommons.org/licenses/by/3.0', 'https://commons.wikimedia.org/wiki/File:Cookies_baking.webm'],
    ['hero banner', 'Chocolate chip cookies on cutting board.jpg', 'Mshuang2', 'CC0', 'https://creativecommons.org/publicdomain/zero/1.0/deed.en', 'https://commons.wikimedia.org/wiki/File:Chocolate_chip_cookies_on_cutting_board.jpg'],
];
?>
<section class="section"><div class="container narrow">
  <p class="eyebrow">Credits</p><h1>Photo &amp; video credits</h1>
  <p class="muted">The homepage video and banner photo come from Wikimedia Commons and are used under the licences below.</p>
  <div class="table-scroll"><table class="check-table"><thead><tr><th>Used for</th><th>Original</th><th>Author</th><th>Licence</th></tr></thead><tbody>
  <?php foreach ($credits as [$use, $title, $author, $lic, $licUrl, $page]): ?>
    <tr><td><?= e(ucfirst($use)) ?></td><td><a href="<?= e($page) ?>" rel="noopener" target="_blank"><?= e($title) ?></a></td><td><?= e($author) ?></td><td><a href="<?= e($licUrl) ?>" rel="noopener license" target="_blank"><?= e($lic) ?></a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div></section>
