<?php
/**
 * Small read-only endpoint used by the website JavaScript:
 *   ?action=cards&ids=1,2,3              → vehicle card HTML (recently viewed / favourites)
 *   ?action=recommend&max_price=&body=   → up to 3 recommended vehicle cards
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$action = get_param('action');

if ($action === 'cards') {
    $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', get_param('ids', '', 200))))), 0, 12);
    if (!$ids) {
        json_response(['ok' => true, 'html' => '', 'count' => 0]);
    }
    $rows = find_vehicles(['ids' => $ids], 'newest', 12, 0, true, false);
    // Keep the order requested (most recent first).
    usort($rows, fn ($a, $b) => array_search((int) $a['id'], $ids, true) <=> array_search((int) $b['id'], $ids, true));
    $html = implode('', array_map(fn ($v) => render_vehicle_card($v), $rows));
    json_response(['ok' => true, 'html' => $html, 'count' => count($rows)]);
}

if ($action === 'recommend') {
    $max = (float) preg_replace('/\D/', '', get_param('max_price', '0', 15));
    $body = get_param('body', '', 40);
    $base = ['status' => ''];
    $out = [];
    $seen = [];
    $passes = [
        ['max_price' => $max ?: '', 'body' => $body, 'status' => 'Available'],
        ['max_price' => $max ?: '', 'status' => 'Available'],
        ['max_price' => $max ?: ''],
    ];
    foreach ($passes as $f) {
        foreach (find_vehicles($f + $base, 'price_desc', 6) as $v) {
            if (count($out) >= 3) {
                break 2;
            }
            if (!isset($seen[$v['id']]) && $v['status'] !== 'Sold') {
                $seen[$v['id']] = true;
                $out[] = $v;
            }
        }
    }
    $html = implode('', array_map(fn ($v) => render_vehicle_card($v), $out));
    if ($html === '') {
        $html = '<div class="empty-state recommend-empty"><span class="badge gold">No exact match</span><h2>Let ' . e(setting('site_name')) . ' source it for you</h2><p>Nothing in stock matches that budget and type right now. Send an import request and we will find it.</p><p><a class="btn btn-accent" href="' . e(url('services.php#import-request')) . '">Request an import</a></p></div>';
    }
    json_response(['ok' => true, 'html' => $html, 'count' => count($out)]);
}

json_response(['ok' => false, 'message' => 'Unknown action'], 400);
