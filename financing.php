<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pc = page_content('financing');
$c = $pc['values'];

// Financing for a specific vehicle (from the vehicle page).
$vehicle = null;
$vid = (int) get_param('vehicle', '0', 10);
if ($vid > 0) {
    $vehicle = q_one('SELECT id, title, price, slug FROM vehicles WHERE id = ? AND is_published = 1', [$vid]);
}
$price = $vehicle ? (int) round((float) $vehicle['price']) : (int) ($c['calc_price'] ?: 0);
$down = $vehicle ? (int) round($price * 0.3) : (int) ($c['calc_down'] ?: 0);

$page = [
    'title' => $pc['meta_title'],
    'description' => $pc['meta_description'],
    'canonical' => 'financing.php',
    'nav' => 'financing.php',
    'noindex' => $vehicle !== null,
];
require INC_PATH . '/header.php';
?>
      <section class="section dark"><div class="container"><p class="eyebrow"><?= e($c['hero_eyebrow']) ?></p><h1 class="section-title"><?= e($c['hero_title']) ?></h1><p class="section-copy"><?= e($c['hero_text']) ?></p></div></section>
      <section class="section light">
        <div class="container split">
          <form class="form-card" data-loan-calculator onsubmit="return false">
            <h2><?= e($c['calc_title']) ?></h2>
            <?php if ($vehicle) : ?><p class="muted">Calculating for <a href="<?= e(vehicle_url($vehicle)) ?>"><strong><?= e($vehicle['title']) ?></strong></a></p><?php endif; ?>
            <div class="form-grid">
              <label class="form-field">Vehicle price<input name="vehiclePrice" type="number" min="0" step="1000" inputmode="numeric" value="<?= $price ?>"></label>
              <label class="form-field">Down payment<input name="downPayment" type="number" min="0" step="1000" inputmode="numeric" value="<?= $down ?>"></label>
              <label class="form-field">Annual rate (%)<input name="rate" type="number" min="0" max="100" step="0.1" inputmode="decimal" value="<?= e($c['calc_rate']) ?>"></label>
              <label class="form-field">Tenor (months)<input name="months" type="number" min="1" max="120" inputmode="numeric" value="<?= e($c['calc_months']) ?>"></label>
            </div>
            <div class="finance-results"><div><small>Monthly EMI</small><strong data-monthly>&ndash;</strong></div><div><small>Total repayment</small><strong data-total>&ndash;</strong></div><div><small>Interest estimate</small><strong data-interest>&ndash;</strong></div></div>
            <?php if ($c['calc_note'] !== '') : ?><p class="muted small"><?= e($c['calc_note']) ?></p><?php endif; ?>
          </form>
          <form class="form-card" method="post" action="<?= e(url('inquiry.php')) ?>" data-inquiry-form id="apply">
            <h2><?= e($c['form_title']) ?></h2>
            <?= inquiry_hidden_fields('Financing', $vehicle ? (int) $vehicle['id'] : null) ?>
            <div class="form-grid">
              <label class="form-field">Full name<input name="name" required maxlength="120" autocomplete="name"></label>
              <label class="form-field">Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
              <label class="form-field">Phone<input name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></label>
              <label class="form-field">Monthly income range<select name="income" required><option value="">Select range</option><?php foreach (lines_of($c['income_ranges']) as $r) : ?><option><?= e($r) ?></option><?php endforeach; ?></select></label>
              <label class="form-field">Planned down payment<input name="down_payment" maxlength="60" inputmode="numeric" placeholder="e.g. 20,000,000"></label>
              <label class="form-field">Preferred tenor<select name="tenor"><option value="">Select tenor</option><option>12 months</option><option>24 months</option><option>36 months</option><option>48 months</option><option>60 months</option></select></label>
              <label class="form-field full">Vehicle and finance need<textarea name="message" required maxlength="3000"><?= $vehicle ? e('I would like financing for ' . $vehicle['title'] . ' (' . money($vehicle['price']) . ').') : '' ?></textarea></label>
            </div>
            <button class="btn btn-accent" type="submit"><?= e($c['form_button']) ?></button>
            <p class="form-status" hidden></p>
          </form>
        </div>
      </section>
      <section class="section"><div class="container split"><div><p class="eyebrow"><?= e($c['eligibility_eyebrow']) ?></p><h2 class="section-title"><?= e($c['eligibility_title']) ?></h2><p class="section-copy"><?= e($c['eligibility_text']) ?></p></div><div class="grid-2"><?php foreach (rows_of($c['eligibility_items']) as $item) : ?><article class="info-card card"><span class="icon-box"><?= e($item['icon'] ?? '') ?></span><h3><?= e($item['title'] ?? '') ?></h3></article><?php endforeach; ?></div></div></section>
<?php
require INC_PATH . '/footer.php';
