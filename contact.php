<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pc = page_content('contact');
$c = $pc['values'];
$mapQuery = setting('map_query', setting('address'));

$page = [
    'title' => $pc['meta_title'],
    'description' => $pc['meta_description'],
    'canonical' => 'contact.php',
    'nav' => 'contact.php',
    'json_ld' => [[
        '@context' => 'https://schema.org', '@type' => 'ContactPage', 'name' => $pc['meta_title'], 'url' => abs_url('contact.php'),
        'mainEntity' => ['@type' => 'AutoDealer', 'name' => setting('site_name'), 'telephone' => setting('phone'), 'email' => setting('email'),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'NG']],
    ]],
];
require INC_PATH . '/header.php';
?>
      <section class="section dark"><div class="container"><p class="eyebrow"><?= e($c['hero_eyebrow']) ?></p><h1 class="section-title"><?= e($c['hero_title']) ?></h1><p class="section-copy"><?= e($c['hero_text']) ?></p></div></section>
      <section class="section light">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($c['office_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($c['office_title']) ?></h2>
            <p class="section-copy"><?= e(setting('address')) ?></p>
            <div class="contact-cards">
              <a class="info-card card hover-lift" href="<?= e(tel_link()) ?>"><span class="icon-box">Call</span><h3>Phone</h3><p><?= e(setting('phone')) ?></p></a>
              <a class="info-card card hover-lift" href="mailto:<?= e(setting('email')) ?>"><span class="icon-box">Mail</span><h3>Email</h3><p><?= e(setting('email')) ?></p></a>
              <a class="info-card card hover-lift" href="#map"><span class="icon-box">Map</span><h3>Office</h3><p><?= e(setting('address')) ?><?php if (setting('business_hours') !== '') : ?><br><?= e(setting('business_hours')) ?><?php endif; ?></p></a>
            </div>
            <div class="hero-actions"><a class="btn btn-accent" href="<?= e(whatsapp_link(setting('whatsapp_message'))) ?>" target="_blank" rel="noopener">WhatsApp</a><a class="btn btn-outline" href="<?= e(tel_link()) ?>">Call Now</a></div>
          </div>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form>
            <h2><?= e($c['form_title']) ?></h2>
            <p><?= e($c['form_text']) ?></p>
            <?= inquiry_hidden_fields('Contact') ?>
            <div class="form-grid">
              <label class="form-field full">Full name<input name="name" required maxlength="120" autocomplete="name"></label>
              <label class="form-field">Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
              <label class="form-field">Phone<input name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></label>
              <label class="form-field full">Subject<select name="subject"><option>General inquiry</option><option>Vehicle availability</option><option>Vehicle importation</option><option>Inspection booking</option><option>Financing</option><option>Fleet supply</option></select></label>
              <label class="form-field full">Message<textarea name="message" required maxlength="3000" placeholder="Tell us the vehicle or service you need."></textarea></label>
            </div>
            <button class="btn btn-accent" type="submit"><?= e($c['form_button']) ?></button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>
      <?php if ((string) $c['show_map'] !== '0' && $mapQuery !== '') : ?>
      <section id="map" class="section"><div class="container"><iframe class="map-frame" title="<?= e(setting('site_name')) ?> office location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?= e(rawurlencode($mapQuery)) ?>&amp;output=embed"></iframe></div></section>
      <?php endif; ?>
<?php
require INC_PATH . '/footer.php';
