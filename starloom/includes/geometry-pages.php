<?php
/**
 * Sacred geometry for the page layer: the mandala's chart data, its URL, and
 * saved mandalas (as_mandalas). The drawings themselves are the scripts in
 * public/js/geometry-*.js and their text is includes/geometry-content.php
 * (see docs/SOURCES-geometry.md).
 *
 * A mandala is drawn from the same birth details as a chart, so
 * mandala.php?<chart query> needs no session. Saving stores those details and
 * a label, never the image. A signed-out save waits in
 * $_SESSION['as_pending_mandala'] until auth-return.php claims it.
 */

require_once AS_ROOT . '/includes/western-chart.php';
require_once AS_ROOT . '/includes/geometry-content.php';

const AS_GEO_MAX_MANDALAS = 50;

/** Just what SacredMandala reads from an as_chart() result, so the page carries no more than it needs. */
function as_geo_mandala_data(array $chart, bool $timeKnown): array {
    $bodies = [];
    foreach ($chart['bodies'] as $k => $b) $bodies[$k] = ['lon' => round((float) $b['lon'], 4)];
    $aspects = [];
    foreach ($chart['aspects'] as $a) {
        $aspects[] = ['a' => $a['a'], 'b' => $a['b'], 'type' => $a['type'], 'orb' => round((float) $a['orb'], 3)];
    }
    return [
        'bodies' => $bodies,
        'angles' => ($timeKnown && $chart['angles']) ? ['asc' => round((float) $chart['angles']['asc'], 4), 'mc' => round((float) $chart['angles']['mc'], 4)] : null,
        'aspects' => $aspects,
        'elements' => $chart['elements'],
    ];
}

/** mandala.php for chart parameters (path only). */
function as_geo_mandala_url(array $p): string {
    return url('/mandala.php') . '?' . as_w_query($p);
}

/** A file name for the downloads: "jane-mandala-1990-06-15". */
function as_geo_mandala_filename(array $p): string {
    $name = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $p['n']));
    $name = trim($name, '-');
    return ($name !== '' ? $name . '-' : '') . 'mandala-' . $p['d'];
}

function as_geo_user_mandalas(int $userId): array {
    $st = getDB()->prepare('SELECT * FROM as_mandalas WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** A saved mandala with exactly these birth details, if any. */
function as_geo_find_mandala(int $userId, array $p): ?array {
    $st = getDB()->prepare('SELECT * FROM as_mandalas WHERE user_id = ? AND birth_date = ? AND time_known = ?
        AND ' . ($p['t'] === null ? 'birth_time IS NULL' : 'birth_time = ?') . ' AND ABS(lat - ?) < 0.0001 AND ABS(lon - ?) < 0.0001 AND timezone = ?
        ORDER BY id LIMIT 1');
    $args = [$userId, $p['d'], $p['t'] === null ? 0 : 1];
    if ($p['t'] !== null) $args[] = $p['t'] . ':00';
    array_push($args, $p['lat'], $p['lon'], $p['tz']);
    $st->execute($args);
    return $st->fetch() ?: null;
}

/** Save a mandala (or return the identical one already saved). Returns its id, or 0 at the cap. */
function as_geo_save_mandala(int $userId, array $p, string $label): int {
    $existing = as_geo_find_mandala($userId, $p);
    if ($existing) return (int) $existing['id'];
    $db = getDB();
    $st = $db->prepare('SELECT COUNT(*) FROM as_mandalas WHERE user_id = ?');
    $st->execute([$userId]);
    if ((int) $st->fetchColumn() >= AS_GEO_MAX_MANDALAS) return 0;
    $label = as_w_clean_text($label, 60);
    if ($label === '') $label = $p['n'] !== '' ? $p['n'] . "'s mandala" : 'My mandala';
    $db->prepare('INSERT INTO as_mandalas (user_id, label, name, birth_date, birth_time, time_known, place_label, lat, lon, timezone, house_system)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
        $userId, $label, $p['n'], $p['d'], $p['t'] === null ? null : $p['t'] . ':00', $p['t'] === null ? 0 : 1,
        $p['place'], $p['lat'], $p['lon'], $p['tz'], $p['hs'],
    ]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/**
 * Save the mandala a visitor asked to keep before signing in
 * ($_SESSION['as_pending_mandala'], set by mandala.php). Returns its id or 0.
 */
function claimPendingMandala(int $userId): int {
    $pending = $_SESSION['as_pending_mandala'] ?? null;
    unset($_SESSION['as_pending_mandala']);
    if (!is_array($pending) || !is_array($pending['params'] ?? null)) return 0;
    $src = $pending['params'];
    if (($src['t'] ?? null) === null) $src['t'] = '';
    $parsed = as_w_parse_params($src);
    if (!$parsed['params']) return 0;
    return as_geo_save_mandala($userId, $parsed['params'], (string) ($pending['label'] ?? ''));
}
