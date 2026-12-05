<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$slug = get_param('slug', '', 190);
$idParam = get_param('id', '', 190);
$vehicle = null;
if ($slug !== '') {
    $vehicle = get_vehicle_by_slug($slug);
} elseif ($idParam !== '') {
    // Numeric id, or an old static-site link such as vehicle.html?id=2022-lexus-rx-350
    $vehicle = ctype_digit($idParam) ? get_vehicle((int) $idParam) : get_vehicle_by_slug($idParam);
}

$adminPreview = null;
if ($vehicle && (int) $vehicle['is_published'] !== 1) {
    if (current_admin()) {
        $adminPreview = (int) $vehicle['id'];
    } else {
        $vehicle = null;
    }
}
if (!$vehicle) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$id = (int) $vehicle['id'];
if (!$adminPreview && empty($_SESSION['viewed'][$id])) {
    $_SESSION['viewed'][$id] = 1;
    q('UPDATE vehicles SET views = views + 1 WHERE id = ?', [$id]);
}

$images = vehicle_images($id);
$features = array_column(vehicle_features($id), 'name');
$similar = similar_vehicles($vehicle, 3);
$pc = page_content('vehicle')['values'];
$title = (string) $vehicle['title'];
$waMessage = vehicle_whatsapp_message($vehicle);

$gallery = [];
foreach ($images as $img) {
    $gallery[] = [
        'full' => media_url($img['file_path']),
        'thumb' => media_url($img['thumb_path'] ?: $img['file_path']),
        'alt' => trim((string) $img['alt_text']) !== '' ? $img['alt_text'] : $title,
    ];
}
if (!$gallery) {
    $ph = url('assets/images/vehicle-placeholder.svg');
    $gallery[] = ['full' => $ph, 'thumb' => $ph, 'alt' => $title];
}

$specs = array_filter([
    'Year' => (string) $vehicle['year'],
    'Make' => (string) ($vehicle['brand_name'] ?? ''),
    'Model' => (string) $vehicle['model'],
    'Mileage' => km($vehicle['mileage']),
    'Transmission' => (string) $vehicle['transmission'],
    'Fuel Type' => (string) $vehicle['fuel_type'],
    'Engine' => (string) $vehicle['engine_capacity'],
    'Drivetrain' => (string) $vehicle['drivetrain'],
    'Body Type' => (string) $vehicle['body_type'],
    'Exterior Color' => (string) $vehicle['exterior_color'],
    'Interior Color' => (string) $vehicle['interior_color'],
    'Condition' => (string) $vehicle['condition_type'],
    'Location' => (string) $vehicle['location'],
    'Category' => (string) ($vehicle['category_name'] ?? ''),
    'VIN / Chassis' => (string) $vehicle['vin'],
    'Status' => (string) $vehicle['status'],
], fn ($v) => trim($v) !== '');

$availability = match ($vehicle['status']) {
    'Available' => 'https://schema.org/InStock',
    'Reserved' => 'https://schema.org/LimitedAvailability',
    'Sold' => 'https://schema.org/SoldOut',
    default => 'https://schema.org/OutOfStock',
};
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Car',
    'name' => $title,
    'url' => vehicle_url($vehicle, true),
    'description' => excerpt((string) $vehicle['description'], 500),
    'image' => array_map(fn ($g) => abs_url($g['full']), array_slice($gallery, 0, 6)),
    'brand' => ['@type' => 'Brand', 'name' => (string) ($vehicle['brand_name'] ?? '')],
    'model' => (string) $vehicle['model'],
    'vehicleModelDate' => (string) $vehicle['year'],
    'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => (int) $vehicle['mileage'], 'unitCode' => 'KMT'],
    'fuelType' => (string) $vehicle['fuel_type'],
    'vehicleTransmission' => (string) $vehicle['transmission'],
    'bodyType' => (string) $vehicle['body_type'],
    'color' => (string) $vehicle['exterior_color'],
    'itemCondition' => $vehicle['condition_type'] === 'Brand New' ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
    'offers' => [
        '@type' => 'Offer',
        'price' => (float) $vehicle['price'],
        'priceCurrency' => setting('currency_code', 'NGN'),
        'availability' => $availability,
        'url' => vehicle_url($vehicle, true),
        'seller' => ['@type' => 'AutoDealer', 'name' => setting('site_name'), 'telephone' => setting('phone')],
    ],
];
if ($vehicle['engine_capacity'] !== '') {
    $ld['vehicleEngine'] = ['@type' => 'EngineSpecification', 'name' => (string) $vehicle['engine_capacity']];
}
if ($vehicle['vin'] !== '') {
    $ld['vehicleIdentificationNumber'] = (string) $vehicle['vin'];
}
$crumbs = [
    '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url() . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Inventory', 'item' => abs_url('inventory.php')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => vehicle_url($vehicle, true)],
    ],
];

$page = [
    'title' => ($vehicle['seo_title'] !== '' ? $vehicle['seo_title'] : $title . ' for Sale – ' . money($vehicle['price'])) . ' | ' . setting('site_name'),
    'description' => $vehicle['seo_description'] !== '' ? $vehicle['seo_description'] : excerpt($title . ' – ' . $vehicle['condition_type'] . ', ' . km($vehicle['mileage']) . ', ' . $vehicle['transmission'] . '. ' . $vehicle['description'], 300),
    'canonical' => setting('seo_urls', '1') === '1' ? 'vehicles/' . $vehicle['slug'] . '/' : 'vehicle.php?id=' . $id,
    'image' => abs_url($gallery[0]['full']),
    'type' => 'product',
    'nav' => 'inventory.php',
    'json_ld' => [$ld, $crumbs],
    'main_class' => '',
    'noindex' => (bool) $adminPreview,
];
require INC_PATH . '/header.php';
?>
      <section class="section light page-shell" data-vehicle-detail data-vehicle-id="<?= $id ?>">
        <div class="container">
          <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= e(url('')) ?>">Home</a><span>/</span><a href="<?= e(url('inventory.php')) ?>">Inventory</a><span>/</span><span aria-current="page"><?= e($title) ?></span></nav>
        </div>
        <div class="container detail-layout">
          <div>
            <div class="gallery-main" data-gallery>
              <img data-gallery-main src="<?= e($gallery[0]['full']) ?>" alt="<?= e($gallery[0]['alt']) ?>" fetchpriority="high" width="1600" height="1000">
              <?php if (count($gallery) > 1) : ?>
                <button class="gallery-nav prev" type="button" data-gallery-prev aria-label="Previous image">&lsaquo;</button>
                <button class="gallery-nav next" type="button" data-gallery-next aria-label="Next image">&rsaquo;</button>
                <span class="gallery-count" data-gallery-count>1 / <?= count($gallery) ?></span>
              <?php endif; ?>
            </div>
            <?php if (count($gallery) > 1) : ?>
            <div class="gallery-thumbs">
              <?php foreach ($gallery as $i => $g) : ?>
                <button class="<?= $i === 0 ? 'active' : '' ?>" type="button" data-gallery-image="<?= e($g['full']) ?>" data-gallery-alt="<?= e($g['alt']) ?>" aria-label="Show image <?= $i + 1 ?>"><img src="<?= e($g['thumb']) ?>" alt="<?= e($g['alt']) ?> – image <?= $i + 1 ?>" loading="lazy" width="320" height="240"></button>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
          <aside class="detail-panel">
            <span class="badge <?= e(status_class((string) $vehicle['status'])) ?>"><?= e($vehicle['status']) ?></span>
            <?php if ((int) $vehicle['is_deal'] === 1) : ?><span class="badge gold">Featured deal</span><?php endif; ?>
            <h1><?= e($title) ?></h1>
            <p><?= e(excerpt((string) $vehicle['description'], 220)) ?></p>
            <p class="price"><?= e(money($vehicle['price'])) ?></p>
            <div class="card-actions">
              <a class="btn btn-accent" href="<?= e(tel_link()) ?>">Call Dealer</a>
              <a class="btn btn-outline" href="<?= e(whatsapp_link($waMessage)) ?>" target="_blank" rel="noopener">WhatsApp Dealer</a>
            </div>
            <div class="card-actions" style="margin-top:10px">
              <a class="btn btn-primary" href="#vehicle-inquiry">Send Inquiry</a>
              <button class="btn btn-outline favorite-text" type="button" data-favorite="<?= $id ?>">&hearts; Save</button>
            </div>
            <div class="info-card card" style="margin-top: 22px;">
              <h3><?= e($pc['finance_title']) ?></h3>
              <p><?= e($pc['finance_text']) ?></p>
              <p><a class="btn btn-outline" href="<?= e(url('financing.php?vehicle=' . $id)) ?>">Calculate EMI &amp; apply</a></p>
            </div>
            <div class="info-card card" style="margin-top: 16px;">
              <h3>Seller Information</h3>
              <p><?= e(setting('site_name')) ?><br><a href="<?= e(tel_link()) ?>"><?= e(setting('phone')) ?></a><br><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><br><?= e(setting('address')) ?></p>
            </div>
          </aside>
        </div>
      </section>

      <section class="section">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($pc['specs_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($pc['specs_title']) ?></h2>
            <p class="section-copy"><?= e($pc['specs_text']) ?></p>
          </div>
          <div class="spec-grid">
            <?php foreach ($specs as $label => $value) : ?><div class="spec-card"><small><?= e($label) ?></small><strong><?= e($value) ?></strong></div><?php endforeach; ?>
          </div>
        </div>
      </section>

      <?php if (trim((string) $vehicle['description']) !== '') : ?>
      <section class="section light">
        <div class="container">
          <div class="form-card description-card">
            <h2>About this vehicle</h2>
            <?= paragraphs((string) $vehicle['description']) ?>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <section class="section<?= trim((string) $vehicle['description']) !== '' ? '' : ' light' ?>">
        <div class="container split">
          <div class="form-card">
            <h2>Vehicle Features</h2>
            <?php if ($features) : ?>
              <div class="feature-list"><?php foreach ($features as $f) : ?><span><?= e($f) ?></span><?php endforeach; ?></div>
            <?php else : ?>
              <p class="muted">Ask our team for the full feature list of this vehicle.</p>
            <?php endif; ?>
          </div>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form>
            <h2>Book Inspection</h2>
            <?= inquiry_hidden_fields('Inspection', $id) ?>
            <div class="form-grid">
              <label class="form-field">Full name<input name="name" required maxlength="120" autocomplete="name"></label>
              <label class="form-field">Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
              <label class="form-field">Phone<input name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></label>
              <label class="form-field">Preferred date<input name="preferred_date" type="date" required min="<?= date('Y-m-d') ?>"></label>
              <label class="form-field full">Message<textarea name="message" maxlength="3000">I want to inspect <?= e($title) ?>.</textarea></label>
            </div>
            <button class="btn btn-accent" type="submit">Book Inspection</button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>

      <section class="section light" id="vehicle-inquiry">
        <div class="container split">
          <div>
            <p class="eyebrow"><?= e($pc['inquiry_eyebrow']) ?></p>
            <h2 class="section-title"><?= e($pc['inquiry_title']) ?></h2>
            <p class="section-copy"><?= e($pc['inquiry_text']) ?></p>
            <div class="hero-actions"><a class="btn btn-outline" href="<?= e(whatsapp_link($waMessage)) ?>" target="_blank" rel="noopener">Ask on WhatsApp</a><a class="btn btn-outline" href="<?= e(url('financing.php?vehicle=' . $id)) ?>">Financing inquiry</a></div>
          </div>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form>
            <?= inquiry_hidden_fields('Vehicle', $id) ?>
            <div class="form-grid">
              <label class="form-field">Full name<input name="name" required maxlength="120" autocomplete="name"></label>
              <label class="form-field">Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
              <label class="form-field">Phone<input name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></label>
              <label class="form-field">I am interested in<select name="interest"><option>Buying this vehicle</option><option>Financing this vehicle</option><option>Trade-in / swap</option><option>More photos or a video</option></select></label>
              <label class="form-field full">Message<textarea name="message" required maxlength="3000">I am interested in <?= e($title) ?>.</textarea></label>
            </div>
            <button class="btn btn-accent" type="submit">Send Inquiry</button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>

      <?php if ($similar) : ?>
      <section class="section">
        <div class="container">
          <div class="split">
            <div class="section-heading"><p class="eyebrow">Similar Vehicles</p><h2 class="section-title">You may also like</h2></div>
            <div class="align-end"><a class="btn btn-outline" href="<?= e(url('inventory.php')) ?>">View All Vehicles</a></div>
          </div>
          <div class="vehicle-grid"><?php foreach ($similar as $s) { echo render_vehicle_card($s); } ?></div>
        </div>
      </section>
      <?php endif; ?>
<?php
require INC_PATH . '/footer.php';
