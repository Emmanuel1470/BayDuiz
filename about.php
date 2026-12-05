<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pc = page_content('about');
$c = $pc['values'];

$page = [
    'title' => $pc['meta_title'],
    'description' => $pc['meta_description'],
    'canonical' => 'about.php',
    'nav' => 'about.php',
];
require INC_PATH . '/header.php';
?>
      <section class="section dark">
        <div class="container split">
          <div>
            <?php if ($c['hero_badge'] !== '') : ?><span class="badge dark"><?= e($c['hero_badge']) ?></span><?php endif; ?>
            <h1 class="section-title" style="margin-top: 22px;"><?= e($c['hero_title']) ?></h1>
            <?= paragraphs($c['hero_text'], ' class="section-copy"') ?>
          </div>
          <?php if ($c['hero_image'] !== '') : ?><img class="card cover-image" src="<?= e(media_url($c['hero_image'])) ?>" alt="<?= e(setting('site_name')) ?> showroom" width="1600" height="1200"><?php endif; ?>
        </div>
      </section>

      <?php $cards = rows_of($c['cards']); if ($cards) : ?>
      <section class="section">
        <div class="container grid-3">
          <?php foreach ($cards as $card) : ?><article class="info-card card hover-lift reveal"><span class="icon-box"><?= e($card['icon'] ?? '') ?></span><h2><?= e($card['title'] ?? '') ?></h2><p><?= e($card['text'] ?? '') ?></p></article><?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <section class="section light">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['story_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['story_title']) ?></h2>
            <?= paragraphs($c['story_text'], ' class="section-copy"') ?>
          </div>
          <div class="grid-2">
            <?php foreach (rows_of($c['stats']) as $s) : ?><div class="info-card card"><h2><?= e($s['value'] ?? '') ?></h2><p><?= e($s['label'] ?? '') ?></p></div><?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="section">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['values_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['values_title']) ?></h2>
            <p class="section-copy"><?= e($c['values_text']) ?></p>
            <ul class="check-list">
              <?php foreach (lines_of($c['values']) as $v) : ?><li><?= e($v) ?></li><?php endforeach; ?>
            </ul>
          </div>
          <div class="info-card card cta-card">
            <h2><?= e($c['trust_title']) ?></h2>
            <?php foreach (lines_of($c['trust_paragraphs']) as $p) : ?><p><?= e($p) ?></p><?php endforeach; ?>
          </div>
        </div>
      </section>
<?php
require INC_PATH . '/footer.php';
