<?php
/**
 * GET /api/geocode.php?q=Tromso  ->  {"results":[{label, name, admin1, country, country_code, lat, lon, timezone}]}
 *
 * Birth-place type-ahead for birth-chart.php. Open-Meteo results are cached in
 * as_geo_cache for 30 days. Never starts or resumes a session (AS_API), and is
 * rate-limited per IP: 120 requests and 40 upstream lookups per 10 minutes.
 */
define('AS_API', true);
require dirname(__DIR__) . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

function as_geo_out(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    as_geo_out(['error' => 'GET only'], 405);
}

$q = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F]/u', '', (string) ($_GET['q'] ?? '')) ?? '') ?? '');
if (mb_strlen($q) < 2) {
    as_geo_out(['results' => []]);
}
$out = as_w_geocode_cached($q);
if ($out === null) {
    as_geo_out(['error' => 'Too many searches. Wait a few minutes and try again.', 'results' => []], 429);
}
as_geo_out(['results' => $out]);
