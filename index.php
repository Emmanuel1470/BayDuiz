<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$sections = homepage_sections();
$siteName = setting('site_name');

$page = [
    'title' => setting('seo_title'),
    'description' => setting('seo_description'),
    'canonical' => '',
    'header' => '',
    'nav' => 'index.php',
    'main_class' => '',
    'json_ld' => [[
        '@context' => 'https://schema.org',
        '@type' => 'AutoDealer',
        'name' => $siteName,
        'url' => site_url() . '/',
        'logo' => abs_url(setting('logo')),
        'image' => abs_url(setting('og_image', setting('logo'))),
        'telephone' => setting('phone'),
        'email' => setting('email'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'NG'],
        'sameAs' => array_values(social_links()),
    ]],
];

require INC_PATH . '/header.php';

foreach ($sections as $key => $section) {
    if (!$section['active']) {
        continue;
    }
    $c = $section['values'];
    switch ($key) {
        case 'hero':
            $bg = media_url($c['background_image'], 'assets/images/bay-diuz-logo.jpg'); ?>
      <section class="hero" style="--hero-image: url('<?= e($bg) ?>');">
        <div class="container hero-content">
          <?php if ($c['eyebrow'] !== '') : ?><p class="eyebrow reveal"><?= e($c['eyebrow']) ?></p><?php endif; ?>
          <h1 class="reveal"><?= e($c['heading']) ?></h1>
          <?php if ($c['description'] !== '') : ?><p class="reveal"><?= nl2br_e($c['description']) ?></p><?php endif; ?>
          <div class="hero-actions reveal">
            <?php if ($c['cta1_text'] !== '') : ?><a class="btn btn-accent" href="<?= e(link_url($c['cta1_link'])) ?>"><?= e($c['cta1_text']) ?></a><?php endif; ?>
            <?php if ($c['cta2_text'] !== '') : ?><a class="btn btn-glass" href="<?= e(link_url($c['cta2_link'])) ?>"><?= e($c['cta2_text']) ?></a><?php endif; ?>
          </div>
          <?php $metrics = rows_of($c['metrics']); if ($metrics) : ?>
          <div class="metric-grid reveal">
            <?php foreach ($metrics as $m) : ?><div class="metric"><strong><?= e($m['value'] ?? '') ?></strong><span><?= e($m['label'] ?? '') ?></span></div><?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </section>
<?php
            break;

        case 'featured':
            $featured = featured_vehicles(max(1, min(24, (int) $c['count'] ?: 6))); ?>
      <section class="section">
        <div class="container">
          <div class="split">
            <div class="section-heading">
              <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
              <h2 class="section-title"><?= e($c['title']) ?></h2>
              <p class="section-copy"><?= e($c['copy']) ?></p>
            </div>
            <div class="align-end">
              <a class="btn btn-outline" href="<?= e(url('inventory.php')) ?>"><?= e($c['button_text'] ?: 'View All Vehicles') ?></a>
            </div>
          </div>
          <?php if ($featured) : ?>
            <div class="vehicle-grid"><?php foreach ($featured as $v) { echo render_vehicle_card($v); } ?></div>
          <?php else : ?>
            <div class="empty-state" style="margin-top: 36px;"><span class="badge gold">New arrivals loading</span><h2>Fresh inventory is on the way</h2><p>Our latest verified vehicles will appear here shortly. Tell us what you are looking for and we will source it.</p><p><a class="btn btn-accent" href="<?= e(url('contact.php')) ?>">Request a vehicle</a></p></div>
          <?php endif; ?>
        </div>
      </section>
<?php
            break;

        case 'brands':
            $brands = q_all("SELECT b.name, b.slug, b.logo, COUNT(v.id) AS total FROM brands b JOIN vehicles v ON v.brand_id = b.id AND v.is_published = 1 WHERE b.is_featured = 1 GROUP BY b.id, b.name, b.slug, b.logo, b.sort_order ORDER BY b.sort_order, b.name");
            if (!$brands) {
                break;
            } ?>
      <section class="section light brand-section">
        <div class="container">
          <div class="section-heading center">
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
          </div>
          <div class="brand-strip">
            <?php foreach ($brands as $b) : ?>
              <a class="brand-chip card hover-lift" href="<?= e(url('inventory.php?brand=' . rawurlencode($b['slug']))) ?>">
                <?php if (!empty($b['logo'])) : ?><img src="<?= e(media_url($b['logo'])) ?>" alt="<?= e($b['name']) ?> logo" loading="lazy"><?php endif; ?>
                <strong><?= e($b['name']) ?></strong><span><?= (int) $b['total'] ?> listing<?= (int) $b['total'] === 1 ? '' : 's' ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
<?php
            break;

        case 'about': ?>
      <section class="section">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <?= paragraphs($c['text'], ' class="section-copy"') ?>
            <?php if ($c['button_text'] !== '') : ?><div class="hero-actions"><a class="btn btn-primary" href="<?= e(link_url($c['button_link'])) ?>"><?= e($c['button_text']) ?></a></div><?php endif; ?>
          </div>
          <?php if ($c['image'] !== '') : ?><img class="card cover-image" src="<?= e(media_url($c['image'])) ?>" alt="<?= e($c['title']) ?>" loading="lazy"><?php endif; ?>
        </div>
      </section>
<?php
            break;

        case 'why_choose': ?>
      <section class="section light">
        <div class="container">
          <div class="section-heading center">
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
          </div>
          <div class="grid-4" style="margin-top: 40px;">
            <?php foreach (rows_of($c['items']) as $item) : ?>
            <article class="info-card card hover-lift reveal">
              <span class="icon-box"><?= e($item['icon'] ?? '') ?></span>
              <h3><?= e($item['title'] ?? '') ?></h3>
              <p><?= e($item['text'] ?? '') ?></p>
            </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
<?php
            break;

        case 'services':
            $svc = services_list(true, max(1, (int) $c['count'] ?: 6));
            if (!$svc) {
                break;
            } ?>
      <section class="section">
        <div class="container">
          <div class="section-heading center">
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
          </div>
          <div class="grid-3" style="margin-top: 40px;">
            <?php foreach ($svc as $s) : ?>
            <article class="info-card card hover-lift reveal"><span class="icon-box"><?= e($s['icon']) ?></span><h3><?= e($s['title']) ?></h3><p><?= e($s['description']) ?></p></article>
            <?php endforeach; ?>
          </div>
          <div class="center-actions"><a class="btn btn-outline" href="<?= e(url('services.php')) ?>">All services</a></div>
        </div>
      </section>
<?php
            break;

        case 'categories':
            $cats = q_all('SELECT c.name, c.slug, c.icon, COUNT(v.id) AS total FROM vehicle_categories c LEFT JOIN vehicles v ON v.category_id = c.id AND v.is_published = 1 WHERE c.is_active = 1 GROUP BY c.id, c.name, c.slug, c.icon, c.sort_order ORDER BY c.sort_order, c.name LIMIT 8');
            if (!$cats) {
                break;
            } ?>
      <section class="section">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
          </div>
          <div class="grid-2">
            <?php foreach ($cats as $cat) : ?>
              <a class="info-card card hover-lift" href="<?= e(url('inventory.php?category=' . rawurlencode($cat['slug']))) ?>"><span class="icon-box dark"><?= e($cat['icon'] ?: mb_substr($cat['name'], 0, 3)) ?></span><h3><?= e($cat['name']) ?></h3><p><?= (int) $cat['total'] ?> listing<?= (int) $cat['total'] === 1 ? '' : 's' ?></p></a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
<?php
            break;

        case 'concierge':
            $bodies = array_column(q_all("SELECT DISTINCT body_type FROM vehicles WHERE is_published = 1 AND body_type <> '' ORDER BY body_type"), 'body_type');
            if (!$bodies) {
                $bodies = ['SUV', 'Sedan', 'Coupe SUV'];
            }
            $budgets = rows_of($c['budgets']); ?>
      <section class="section dark">
        <div class="container">
          <div class="split">
            <div>
              <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
              <h2 class="section-title"><?= e($c['title']) ?></h2>
              <p class="section-copy"><?= e($c['copy']) ?></p>
            </div>
            <form class="filter-panel" data-recommend-form action="<?= e(url('inventory.php')) ?>" method="get">
              <div class="filter-grid recommend-grid">
                <select name="max_price" aria-label="Budget">
                  <?php foreach ($budgets as $i => $b) : ?><option value="<?= e(preg_replace('/\D/', '', (string) ($b['amount'] ?? ''))) ?>"<?= $i === 1 ? ' selected' : '' ?>><?= e($b['label'] ?? '') ?></option><?php endforeach; ?>
                </select>
                <select name="body" aria-label="Vehicle type">
                  <?php foreach ($bodies as $b) : ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-accent" type="submit">Recommend</button>
              </div>
            </form>
          </div>
          <div class="vehicle-grid" data-recommend-results aria-live="polite"></div>
        </div>
      </section>
<?php
            break;

        case 'financing': ?>
      <section class="section light">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
            <div class="grid-3" style="margin-top: 30px;">
              <?php foreach (rows_of($c['items']) as $item) : ?><article class="info-card card"><span class="icon-box"><?= e($item['icon'] ?? '') ?></span><h3><?= e($item['title'] ?? '') ?></h3></article><?php endforeach; ?>
            </div>
          </div>
          <div class="info-card card cta-card">
            <?php if ($c['cta_badge'] !== '') : ?><span class="badge gold"><?= e($c['cta_badge']) ?></span><?php endif; ?>
            <h2><?= e($c['cta_title']) ?></h2>
            <p><?= e($c['cta_text']) ?></p>
            <div class="hero-actions">
              <?php if ($c['cta1_text'] !== '') : ?><a class="btn btn-accent" href="<?= e(link_url($c['cta1_link'])) ?>"><?= e($c['cta1_text']) ?></a><?php endif; ?>
              <?php if ($c['cta2_text'] !== '') : ?><a class="btn btn-glass" href="<?= e(link_url($c['cta2_link'])) ?>"><?= e($c['cta2_text']) ?></a><?php endif; ?>
            </div>
          </div>
        </div>
      </section>
<?php
            break;

        case 'testimonials':
            $tests = testimonials_list();
            if (!$tests) {
                break;
            } ?>
      <section class="section">
        <div class="container">
          <div class="section-heading center">
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
          </div>
          <div class="grid-3" style="margin-top: 40px;">
            <?php foreach ($tests as $t) : ?>
            <figure class="info-card card reveal testimonial">
              <?php if ((int) $t['rating'] > 0) : ?><div class="stars" aria-label="<?= (int) $t['rating'] ?> out of 5 stars"><?= str_repeat('&#9733;', (int) $t['rating']) ?></div><?php endif; ?>
              <blockquote>"<?= e($t['quote']) ?>"</blockquote>
              <figcaption>
                <?php if (!empty($t['photo'])) : ?><img src="<?= e(media_url($t['photo'])) ?>" alt="<?= e($t['name']) ?>" loading="lazy"><?php endif; ?>
                <span><strong><?= e($t['name']) ?></strong><br><span><?= e($t['role']) ?></span></span>
              </figcaption>
            </figure>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
<?php
            break;

        case 'newsletter': ?>
      <section class="section light">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['title']) ?></h2>
            <p class="section-copy"><?= e($c['copy']) ?></p>
          </div>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form>
            <?= inquiry_hidden_fields('Newsletter') ?>
            <div class="form-grid">
              <label class="form-field full">Email address<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="<?= e($c['placeholder']) ?>"></label>
            </div>
            <button class="btn btn-accent" type="submit"><?= e($c['button_text'] ?: 'Subscribe') ?></button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>
<?php
            break;
    }
}

require INC_PATH . '/footer.php';
