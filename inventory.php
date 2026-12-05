<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pc = page_content('inventory');
$c = $pc['values'];

$filters = [
    'q' => get_param('q', '', 100),
    'brand' => get_param('brand'),
    'model' => get_param('model'),
    'year' => get_param('year', '', 4),
    'max_price' => preg_replace('/\D/', '', get_param('max_price', '', 15)),
    'fuel' => get_param('fuel'),
    'transmission' => get_param('transmission'),
    'condition' => get_param('condition'),
    'location' => get_param('location'),
    'category' => get_param('category'),
    'body' => get_param('body'),
];
$sort = array_key_exists(get_param('sort'), vehicle_sorts()) ? get_param('sort') : 'newest';
$perPage = max(3, min(48, (int) setting('inventory_per_page', '12')));
$total = count_vehicles($filters);
$pg = paginate($total, $perPage, max(1, (int) get_param('page', '1')));
$vehicles = $total > 0 ? find_vehicles($filters, $sort, $pg['per_page'], $pg['offset']) : [];
$opt = inventory_filter_options();
$hasFilters = (bool) array_filter($filters, fn ($v) => $v !== '');

$selected = fn (string $key, string $value) => (string) ($filters[$key] ?? '') === $value ? ' selected' : '';
$priceOptions = ['70000000' => 'Up to NGN 70m', '120000000' => 'Up to NGN 120m', '180000000' => 'Up to NGN 180m', '260000000' => 'Up to NGN 260m', '400000000' => 'Up to NGN 400m'];
if ($filters['max_price'] !== '' && !isset($priceOptions[$filters['max_price']])) {
    $priceOptions[$filters['max_price']] = 'Up to ' . money($filters['max_price']);
}

// Titles reflect the filter for better SEO on brand/category pages.
$titleBits = [];
foreach ($opt['brands'] as $b) {
    if ($b['slug'] === $filters['brand']) { $titleBits[] = $b['name']; }
}
foreach ($opt['categories'] as $cat) {
    if ($cat['slug'] === $filters['category']) { $titleBits[] = $cat['name']; }
}
$metaTitle = $titleBits ? implode(' ', $titleBits) . ' for Sale in Nigeria | ' . setting('site_name') : $pc['meta_title'];

$canonParams = array_filter(['brand' => $filters['brand'], 'category' => $filters['category'], 'page' => $pg['page'] > 1 ? $pg['page'] : '']);
$page = [
    'title' => $metaTitle . ($pg['page'] > 1 ? ' – Page ' . $pg['page'] : ''),
    'description' => $pc['meta_description'],
    'canonical' => 'inventory.php' . ($canonParams ? '?' . http_build_query($canonParams) : ''),
    'nav' => 'inventory.php',
    'noindex' => $hasFilters && !$canonParams,
];
require INC_PATH . '/header.php';
?>
      <section class="section dark">
        <div class="container">
          <p class="eyebrow"><?= e($c['hero_eyebrow']) ?></p>
          <h1 class="section-title"><?= e($titleBits ? implode(' ', $titleBits) . ' for sale' : $c['hero_title']) ?></h1>
          <p class="section-copy"><?= e($c['hero_text']) ?></p>
        </div>
      </section>
      <section class="section light">
        <div class="container inventory-layout">
          <form class="filter-panel" method="get" action="<?= e(url('inventory.php')) ?>" data-filter-form>
            <div class="filter-grid">
              <input name="q" value="<?= e($filters['q']) ?>" placeholder="Search by make, model, year, location..." aria-label="Search vehicles" type="search">
              <select name="brand" aria-label="Make">
                <option value="">All makes</option>
                <?php foreach ($opt['brands'] as $b) : ?><option value="<?= e($b['slug']) ?>"<?= $selected('brand', $b['slug']) ?>><?= e($b['name']) ?> (<?= (int) $b['total'] ?>)</option><?php endforeach; ?>
              </select>
              <select name="model" aria-label="Model">
                <option value="">All models</option>
                <?php foreach ($opt['models'] as $m) : ?><option value="<?= e($m) ?>"<?= $selected('model', (string) $m) ?>><?= e($m) ?></option><?php endforeach; ?>
              </select>
              <select name="year" aria-label="Year">
                <option value="">All years</option>
                <?php foreach ($opt['years'] as $y) : ?><option value="<?= e($y) ?>"<?= $selected('year', (string) $y) ?>><?= e($y) ?></option><?php endforeach; ?>
              </select>
              <select name="max_price" aria-label="Price range">
                <option value="">Any price</option>
                <?php foreach ($priceOptions as $val => $label) : ?><option value="<?= e($val) ?>"<?= $selected('max_price', (string) $val) ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="filter-grid secondary">
              <select name="fuel" aria-label="Fuel type">
                <option value="">Fuel type</option>
                <?php foreach ($opt['fuels'] as $x) : ?><option value="<?= e($x) ?>"<?= $selected('fuel', (string) $x) ?>><?= e($x) ?></option><?php endforeach; ?>
              </select>
              <select name="transmission" aria-label="Transmission">
                <option value="">Transmission</option>
                <?php foreach ($opt['transmissions'] as $x) : ?><option value="<?= e($x) ?>"<?= $selected('transmission', (string) $x) ?>><?= e($x) ?></option><?php endforeach; ?>
              </select>
              <select name="condition" aria-label="Condition">
                <option value="">Condition</option>
                <?php foreach ($opt['conditions'] as $x) : ?><option value="<?= e($x) ?>"<?= $selected('condition', (string) $x) ?>><?= e($x) ?></option><?php endforeach; ?>
              </select>
              <select name="location" aria-label="Location">
                <option value="">Location</option>
                <?php foreach ($opt['locations'] as $x) : ?><option value="<?= e($x) ?>"<?= $selected('location', (string) $x) ?>><?= e($x) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="filter-grid secondary">
              <select name="category" aria-label="Category">
                <option value="">All categories</option>
                <?php foreach ($opt['categories'] as $cat) : ?><option value="<?= e($cat['slug']) ?>"<?= $selected('category', $cat['slug']) ?>><?= e($cat['name']) ?> (<?= (int) $cat['total'] ?>)</option><?php endforeach; ?>
              </select>
              <select name="body" aria-label="Body type">
                <option value="">Body type</option>
                <?php foreach ($opt['bodies'] as $x) : ?><option value="<?= e($x) ?>"<?= $selected('body', (string) $x) ?>><?= e($x) ?></option><?php endforeach; ?>
              </select>
              <select name="sort" aria-label="Sort by">
                <?php foreach (vehicle_sorts() as $key => [$label]) : ?><option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-primary" type="submit" data-filter-submit>Search</button>
            </div>
            <div class="filter-summary"><span>Showing <strong data-result-count><?= (int) $total ?></strong> premium listing<?= $total === 1 ? '' : 's' ?><?= $pg['pages'] > 1 ? ' &middot; page ' . $pg['page'] . ' of ' . $pg['pages'] : '' ?></span><a class="btn btn-outline" href="<?= e(url('inventory.php')) ?>" data-reset-filters>Reset filters</a></div>
          </form>
          <div class="comparison-panel" data-comparison-panel>
            <div class="filter-summary"><div><p class="eyebrow">Vehicle Comparison</p><h2>Compare up to 3 vehicles side-by-side</h2></div><button class="btn btn-outline" type="button" data-clear-compare>Clear</button></div>
            <div class="table-scroll"><table><thead><tr data-comparison-head></tr></thead><tbody data-comparison-body></tbody></table></div>
          </div>
          <?php if ($vehicles) : ?>
            <div class="vehicle-grid" data-inventory-grid><?php foreach ($vehicles as $v) { echo render_vehicle_card($v, ['compare' => true]); } ?></div>
            <?= pagination_links($pg) ?>
          <?php else : ?>
            <div class="empty-state">
              <span class="badge gold"><?= $hasFilters ? 'No exact match' : 'Inventory updating' ?></span>
              <h2><?= e($c['empty_title']) ?></h2>
              <p><?= e($c['empty_text']) ?></p>
              <div class="hero-actions" style="justify-content:center"><a class="btn btn-accent" href="<?= e(url('services.php#import-request')) ?>">Request an import</a><?php if ($hasFilters) : ?><a class="btn btn-outline" href="<?= e(url('inventory.php')) ?>">Clear filters</a><?php endif; ?></div>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <section class="section" data-recent-section hidden><div class="container"><p class="eyebrow">Recently Viewed</p><h2 class="section-title">Continue from where you stopped</h2><div class="vehicle-grid" data-recently-viewed></div></div></section>
<?php
require INC_PATH . '/footer.php';
