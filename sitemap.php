<?php
/** Dynamic XML sitemap (served at /sitemap.xml through .htaccess). */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

$urls = [];
$pagesUpdated = [];
foreach (q_all('SELECT slug, updated_at FROM pages') as $p) {
    $pagesUpdated[$p['slug']] = $p['updated_at'];
}
$homeUpdated = q_val('SELECT MAX(updated_at) FROM homepage_sections');
$latestVehicle = q_val('SELECT MAX(updated_at) FROM vehicles WHERE is_published = 1');

$urls[] = ['loc' => site_url() . '/', 'lastmod' => max((string) $homeUpdated, (string) $latestVehicle), 'freq' => 'daily', 'prio' => '1.0'];
$urls[] = ['loc' => abs_url('inventory.php'), 'lastmod' => $latestVehicle, 'freq' => 'daily', 'prio' => '0.9'];
foreach (['services' => '0.7', 'financing' => '0.7', 'about' => '0.6', 'contact' => '0.6'] as $slug => $prio) {
    $urls[] = ['loc' => abs_url($slug . '.php'), 'lastmod' => $pagesUpdated[$slug] ?? null, 'freq' => 'monthly', 'prio' => $prio];
}
foreach (q_all("SELECT b.slug, MAX(v.updated_at) AS lm FROM brands b JOIN vehicles v ON v.brand_id = b.id AND v.is_published = 1 GROUP BY b.id, b.slug") as $b) {
    $urls[] = ['loc' => abs_url('inventory.php?brand=' . rawurlencode($b['slug'])), 'lastmod' => $b['lm'], 'freq' => 'weekly', 'prio' => '0.6'];
}
foreach (q_all("SELECT c.slug, MAX(v.updated_at) AS lm FROM vehicle_categories c JOIN vehicles v ON v.category_id = c.id AND v.is_published = 1 WHERE c.is_active = 1 GROUP BY c.id, c.slug") as $c) {
    $urls[] = ['loc' => abs_url('inventory.php?category=' . rawurlencode($c['slug'])), 'lastmod' => $c['lm'], 'freq' => 'weekly', 'prio' => '0.6'];
}
foreach (q_all('SELECT id, slug, status, updated_at FROM vehicles WHERE is_published = 1 ORDER BY updated_at DESC LIMIT 5000') as $v) {
    $urls[] = ['loc' => vehicle_url($v, true), 'lastmod' => $v['updated_at'], 'freq' => $v['status'] === 'Sold' ? 'monthly' : 'weekly', 'prio' => $v['status'] === 'Sold' ? '0.3' : '0.8'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>';
    if (!empty($u['lastmod'])) {
        echo '<lastmod>' . date('c', strtotime((string) $u['lastmod'])) . '</lastmod>';
    }
    echo '<changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['prio'] . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
