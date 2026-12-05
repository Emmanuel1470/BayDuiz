<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pc = page_content('services');
$c = $pc['values'];
$services = services_list();

$page = [
    'title' => $pc['meta_title'],
    'description' => $pc['meta_description'],
    'canonical' => 'services.php',
    'nav' => 'services.php',
    'json_ld' => array_map(fn ($s) => [
        '@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['title'], 'description' => $s['description'],
        'provider' => ['@type' => 'AutoDealer', 'name' => setting('site_name')], 'areaServed' => 'NG',
    ], $services),
];
require INC_PATH . '/header.php';
$heroBg = $c['hero_image'] !== '' ? media_url($c['hero_image']) : '';
?>
      <section class="section dark<?= $heroBg ? ' has-bg' : '' ?>"<?php if ($heroBg) : ?> style="--section-image: url('<?= e($heroBg) ?>');"<?php endif; ?>>
        <div class="container"><p class="eyebrow"><?= e($c['hero_eyebrow']) ?></p><h1 class="section-title"><?= e($c['hero_title']) ?></h1><p class="section-copy"><?= e($c['hero_text']) ?></p></div>
      </section>
      <section class="section">
        <div class="container">
          <div class="section-heading center"><p class="eyebrow"><?= e($c['list_eyebrow']) ?></p><h2 class="section-title"><?= e($c['list_title']) ?></h2><p class="section-copy"><?= e($c['list_text']) ?></p></div>
          <?php if ($services) : ?>
          <div class="grid-3" style="margin-top: 40px;">
            <?php foreach ($services as $s) : ?>
            <article class="info-card card hover-lift reveal">
              <span class="icon-box"><?= e($s['icon']) ?></span>
              <h2><?= e($s['title']) ?></h2>
              <p><?= nl2br_e($s['description']) ?></p>
            </article>
            <?php endforeach; ?>
          </div>
          <?php else : ?>
            <div class="empty-state" style="margin-top:40px"><h2>Services coming soon</h2><p>Contact us to discuss what you need.</p></div>
          <?php endif; ?>
        </div>
      </section>
      <section class="section light" id="import-request">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['process_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['process_title']) ?></h2>
            <p class="section-copy"><?= e($c['process_text']) ?></p>
            <ul class="check-list">
              <?php foreach (lines_of($c['process_steps']) as $step) : ?><li><?= e($step) ?></li><?php endforeach; ?>
            </ul>
          </div>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form>
            <h2><?= e($c['form_title']) ?></h2>
            <?= inquiry_hidden_fields('Import') ?>
            <div class="form-grid">
              <label class="form-field">Full name<input name="name" required maxlength="120" autocomplete="name"></label>
              <label class="form-field">Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
              <label class="form-field">Phone<input name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></label>
              <label class="form-field">Preferred vehicle<input name="preferred_vehicle" required maxlength="190"></label>
              <label class="form-field">Budget range<input name="budget" required maxlength="100"></label>
              <label class="form-field">Origin country<input name="origin_country" required maxlength="100"></label>
              <label class="form-field full">Message<textarea name="message" required maxlength="3000" placeholder="Trim, year, mileage preference, delivery location..."></textarea></label>
            </div>
            <button class="btn btn-accent" type="submit"><?= e($c['form_button']) ?></button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>
<?php
require INC_PATH . '/footer.php';
