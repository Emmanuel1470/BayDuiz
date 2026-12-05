<?php
declare(strict_types=1);

if (!defined('BAYDIUZ')) {
    require __DIR__ . '/includes/bootstrap.php';
}
http_response_code(404);

$page = [
    'title' => 'Page not found | ' . setting('site_name'),
    'description' => 'The page you are looking for could not be found.',
    'canonical' => '',
    'noindex' => true,
];
require INC_PATH . '/header.php';
?>
      <section class="section light">
        <div class="container">
          <div class="empty-state">
            <span class="badge gold">404</span>
            <h1 class="section-title" style="font-size:2.2rem;margin-top:14px">This page or vehicle is no longer available</h1>
            <p class="muted">It may have been sold, renamed or removed. Browse our current inventory or tell us what you are looking for.</p>
            <div class="hero-actions" style="justify-content:center">
              <a class="btn btn-accent" href="<?= e(url('inventory.php')) ?>">View Inventory</a>
              <a class="btn btn-outline" href="<?= e(url('contact.php')) ?>">Contact Us</a>
            </div>
          </div>
        </div>
      </section>
<?php
require INC_PATH . '/footer.php';
