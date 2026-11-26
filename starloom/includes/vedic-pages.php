<?php
/**
 * Vedic charts for the page layer: URL parameters (the same n, d, t, lat, lon,
 * tz, place as chart.php, so a Western chart links straight to its Vedic
 * version), the computed chart (never stored), the North and South Indian SVG
 * charts, text lookups, and saved Vedic charts (as_vedic_charts).
 *
 * Extra parameters, both optional:
 *   node   mean (default) | true      which lunar node Rahu and Ketu follow
 *   style  north (default) | south    which chart drawing shows first
 *
 * Signed-out "save" holds the details in $_SESSION['as_pending_vedic'] and
 * claimPendingVedic() saves them after sign-in (auth-return.php).
 */

require_once __DIR__ . '/vedic.php';
require_once __DIR__ . '/western-chart.php';

const AS_VD_MAX_CHARTS = 50;
const AS_VD_STYLES = ['north' => 'North Indian', 'south' => 'South Indian'];

/* ─────────────────────────────────────────────────────────── params ───── */

/** as_w_parse_params() plus node and style. Returns ['params' => array|null, 'errors' => string[]]. */
function as_vd_parse_params(array $src): array
{
    $parsed = as_w_parse_params($src);
    if ($parsed['params']) {
        $parsed['params']['node'] = ($src['node'] ?? '') === 'true' ? 'true' : 'mean';
        $parsed['params']['style'] = ($src['style'] ?? '') === 'south' ? 'south' : 'north';
    }
    return $parsed;
}

/** Query string for Vedic parameters (house system kept only so the Western link round-trips). */
function as_vd_query(array $p, array $extra = []): string
{
    $q = as_w_query($p);
    $more = [];
    if (($p['node'] ?? 'mean') === 'true') $more['node'] = 'true';
    if (($p['style'] ?? 'north') === 'south') $more['style'] = 'south';
    $more += $extra;
    return $more ? $q . '&' . http_build_query($more, '', '&', PHP_QUERY_RFC3986) : $q;
}

function as_vd_url(array $p, array $extra = []): string
{
    return url('/vedic-chart.php') . '?' . as_vd_query($p, $extra);
}

/* ────────────────────────────────────────────────────────── compute ───── */

/**
 * Everything the chart page shows:
 *   'chart' (as_vd_chart), 'local' (as_local_to_utc), 'time_known', 'tz_abbr',
 *   'dashas', 'current' (as_vd_current_dasha for now), 'yogas', 'mangal',
 *   'moon_day' (unknown time: ['early' => nakshatra at 00:00, 'late' => at 23:59]).
 */
function as_vd_compute(array $p, ?DateTimeInterface $now = null): array
{
    $local = as_local_to_utc($p['d'], $p['t'], $p['tz']);
    $known = $p['t'] !== null;
    $chart = $known
        ? as_vd_chart($local['utc'], (float) $p['lat'], (float) $p['lon'], $p['node'])
        : as_vd_chart($local['utc'], null, null, $p['node']);
    $dashas = as_vd_dashas($chart['jd'], $chart['grahas']['moon']['lon']);
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $moonDay = null;
    if (!$known) {
        $nak = function (string $t) use ($p): int {
            $u = as_local_to_utc($p['d'], $t, $p['tz'])['utc'];
            return as_vd_nakshatra_of(as_e_norm(as_body_position('moon', as_julian_day($u))['lon'] - as_vd_ayanamsa(as_julian_day($u))))['index'];
        };
        $moonDay = ['early' => $nak('00:00'), 'late' => $nak('23:59')];
    }
    $abbr = $local['utc']->setTimezone(new DateTimeZone($p['tz']))->format('T');
    return [
        'chart' => $chart,
        'local' => $local,
        'time_known' => $known,
        'tz_abbr' => preg_match('/^[A-Z]{2,5}$/', $abbr) ? $abbr : '',
        'dashas' => $dashas,
        'current' => as_vd_current_dasha($dashas, as_julian_day($now)),
        'yogas' => as_vd_yogas($chart),
        'mangal' => as_vd_mangal($chart),
        'moon_day' => $moonDay,
    ];
}

/* ───────────────────────────────────────────────────────────── text ───── */

/** One of the vd-* text files (rashi, bhava, nakshatra, dasha), or [] while it is missing. */
function as_vd_text(string $name): array
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $f = __DIR__ . '/meanings/vd-' . $name . '.php';
        $cache[$name] = is_file($f) ? (require $f) : [];
    }
    return $cache[$name];
}

function as_vd_rashi_name(int $r, bool $both = true): string
{
    return $both ? AS_VD_RASHIS[$r]['skt'] . ' (' . AS_VD_RASHIS[$r]['en'] . ')' : AS_VD_RASHIS[$r]['skt'];
}

function as_vd_graha_name(string $g): string
{
    return AS_VD_GRAHA_INFO[$g]['name'];
}

/** JD (UT) as a date in the birth time zone, e.g. "Nov 14, 2006". */
function as_vd_date(float $jd, string $tz, string $fmt = 'M j, Y'): string
{
    return as_jd_to_datetime($jd)->setTimezone(new DateTimeZone($tz))->format($fmt);
}

/** "1 year, 11 months, 25 days" */
function as_vd_ymd_text(float $years): string
{
    [$y, $m, $d] = as_vd_ymd($years);
    $parts = [];
    if ($y) $parts[] = $y . ' year' . ($y === 1 ? '' : 's');
    if ($m) $parts[] = $m . ' month' . ($m === 1 ? '' : 's');
    $parts[] = $d . ' day' . ($d === 1 ? '' : 's');
    return implode(', ', $parts);
}

/* ─────────────────────────────────────────────────────────── drawing ───── */

/**
 * Grahas grouped by the rashi they occupy in a chart (D1) or in the
 * navamsa (D9): [rashi => [['abbr', 'title', 'retro'], ...]].
 */
function as_vd_by_rashi(array $chart, bool $navamsa): array
{
    $out = array_fill(0, 12, []);
    foreach (AS_VD_GRAHAS as $g) {
        $e = $chart['grahas'][$g];
        $r = $navamsa ? $e['navamsa'] : $e['rashi'];
        $out[$r][] = [
            'abbr' => AS_VD_GRAHA_INFO[$g]['abbr'],
            'deg' => $navamsa ? '' : (string) (int) floor($e['degree']) . '°',
            'title' => AS_VD_GRAHA_INFO[$g]['name'] . ($navamsa ? ' in ' . as_vd_rashi_name($r) . ' navamsa' : ' ' . as_vd_dms($e['degree'], false) . ' ' . as_vd_rashi_name($r)),
            'retro' => $e['retrograde'] && $g !== 'rahu' && $g !== 'ketu',
        ];
    }
    return $out;
}

function as_vd_svg_open(string $label): string
{
    return '<svg viewBox="0 0 400 400" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' . h($label) . '" class="w-full h-auto" font-family="ui-sans-serif, system-ui, sans-serif">'
        . '<rect x="1" y="1" width="398" height="398" fill="#fffdf9" stroke="#a3541b" stroke-width="2"/>';
}

/** Planet labels stacked around ($cx, $cy), up to $perRow per row. */
function as_vd_svg_labels(array $items, float $cx, float $cy, int $perRow, float $size, bool $withDeg): string
{
    if (!$items) return '';
    $rows = array_chunk($items, $perRow);
    $lh = $size + 4;
    $y = $cy - (count($rows) - 1) * $lh / 2;
    $o = '';
    foreach ($rows as $row) {
        $n = count($row);
        $w = $withDeg ? 46 : 26;
        $x = $cx - ($n - 1) * $w / 2;
        foreach ($row as $it) {
            $txt = h($it['abbr']) . ($it['retro'] ? '<tspan font-size="' . ($size - 3) . '" dy="-4">R</tspan>' : '');
            $deg = $withDeg && $it['deg'] !== '' ? '<tspan fill="#6b7280" font-size="' . ($size - 3) . '"' . ($it['retro'] ? ' dy="4"' : '') . '> ' . h($it['deg']) . '</tspan>' : '';
            $o .= '<text x="' . round($x, 1) . '" y="' . round($y + $size / 3, 1) . '" text-anchor="middle" font-size="' . $size . '" font-weight="600" fill="#1f2937"><title>' . h($it['title']) . ($it['retro'] ? ', retrograde' : '') . '</title>' . $txt . $deg . '</text>';
            $x += $w;
        }
        $y += $lh;
    }
    return $o;
}

/**
 * North Indian (diamond) chart. Houses are fixed (the 1st is the top diamond,
 * then counterclockwise); the sign numbers move. $first is the rashi index of
 * the 1st house (the Lagna, or the Moon's sign for a Chandra Lagna chart).
 */
function as_vd_north_svg(array $byRashi, int $first, string $firstLabel, string $title): string
{
    $S = 400;
    $h = $S / 2;
    $q = $S / 4;
    // [planet centre x, y, per row, sign number x, y]
    $pos = [
        1 => [$h, $q - 8, 3, $h, $h - 22],
        2 => [$q, 34, 3, $q, $q - 16],
        3 => [36, $q, 1, $q - 18, $q + 4],
        4 => [$q, $h - 6, 3, $h - 24, $h + 5],
        5 => [36, $S - $q, 1, $q - 18, $S - $q + 4],
        6 => [$q, $S - 32, 3, $q, $S - $q + 22],
        7 => [$h, $S - $q + 10, 3, $h, $h + 30],
        8 => [$S - $q, $S - 32, 3, $S - $q, $S - $q + 22],
        9 => [$S - 36, $S - $q, 1, $S - $q + 18, $S - $q + 4],
        10 => [$S - $q, $h - 6, 3, $h + 24, $h + 5],
        11 => [$S - 36, $q, 1, $S - $q + 18, $q + 4],
        12 => [$S - $q, 34, 3, $S - $q, $q - 16],
    ];
    $o = as_vd_svg_open($title);
    $o .= '<g stroke="#a3541b" stroke-width="1.5" fill="none">'
        . "<line x1=\"0\" y1=\"0\" x2=\"$S\" y2=\"$S\"/><line x1=\"$S\" y1=\"0\" x2=\"0\" y2=\"$S\"/>"
        . "<polygon points=\"$h,0 $S,$h $h,$S 0,$h\"/></g>";
    for ($house = 1; $house <= 12; $house++) {
        [$cx, $cy, $per, $nx, $ny] = $pos[$house];
        $r = ($first + $house - 1) % 12;
        $o .= '<text x="' . $nx . '" y="' . $ny . '" text-anchor="middle" font-size="12" fill="#a3541b"><title>' . h(as_vd_rashi_name($r)) . '</title>' . ($r + 1) . '</text>';
        $items = $byRashi[$r];
        if ($house === 1 && $firstLabel !== '') {
            array_unshift($items, ['abbr' => $firstLabel, 'deg' => '', 'title' => $firstLabel === 'As' ? 'Lagna (Ascendant)' : 'Reference sign', 'retro' => false]);
        }
        $o .= as_vd_svg_labels($items, $cx, $cy, $per, count($items) > 4 && $per === 1 ? 11 : 13, false);
    }
    return $o . '</svg>';
}

/**
 * South Indian (square) chart. Signs are fixed (Meena top left, then clockwise);
 * the Lagna is marked in its cell with a diagonal stroke and "As".
 */
function as_vd_south_svg(array $byRashi, ?int $lagna, string $title, string $center = ''): string
{
    $cell = 100;
    $grid = [11 => [0, 0], 0 => [1, 0], 1 => [2, 0], 2 => [3, 0], 3 => [3, 1], 4 => [3, 2],
        5 => [3, 3], 6 => [2, 3], 7 => [1, 3], 8 => [0, 3], 9 => [0, 2], 10 => [0, 1]];
    $o = as_vd_svg_open($title);
    $o .= '<g stroke="#a3541b" stroke-width="1.5" fill="none">';
    foreach ($grid as [$c, $r]) $o .= '<rect x="' . ($c * $cell) . '" y="' . ($r * $cell) . "\" width=\"$cell\" height=\"$cell\"/>";
    $o .= '</g>';
    foreach ($grid as $rashi => [$c, $r]) {
        $x = $c * $cell;
        $y = $r * $cell;
        $o .= '<text x="' . ($x + 6) . '" y="' . ($y + 15) . '" font-size="11" fill="#a3541b">' . h(AS_VD_RASHIS[$rashi]['skt']) . '</text>';
        $items = $byRashi[$rashi];
        if ($lagna === $rashi) {
            $o .= '<line x1="' . ($x + 70) . '" y1="' . $y . '" x2="' . ($x + $cell) . '" y2="' . ($y + 30) . '" stroke="#a3541b" stroke-width="1.5"/>';
            array_unshift($items, ['abbr' => 'As', 'deg' => '', 'title' => 'Lagna (Ascendant)', 'retro' => false]);
        }
        $o .= as_vd_svg_labels($items, $x + 50, $y + 58, 2, count($items) > 6 ? 11 : 13, true);
    }
    if ($center !== '') {
        $lines = explode("\n", $center);
        $y0 = 200 - (count($lines) - 1) * 11;
        foreach ($lines as $i => $ln) {
            $o .= '<text x="200" y="' . ($y0 + $i * 22) . '" text-anchor="middle" font-size="' . ($i === 0 ? 17 : 12) . '" fill="' . ($i === 0 ? '#1f2937' : '#6b7280') . '"' . ($i === 0 ? ' font-weight="700"' : '') . '>' . h($ln) . '</text>';
        }
    }
    return $o . '</svg>';
}

/* ───────────────────────────────────────────────────── saved charts ───── */

function as_vd_user_charts(int $userId): array
{
    $st = getDB()->prepare('SELECT * FROM as_vedic_charts WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** Parameters for a saved row (as_w_row_to_params plus node). */
function as_vd_row_to_params(array $r): array
{
    return as_w_row_to_params($r) + ['node' => ($r['node_type'] ?? 'mean') === 'true' ? 'true' : 'mean', 'style' => 'north'];
}

/** A saved Vedic chart with exactly these birth details and node, if any. */
function as_vd_find_saved(int $userId, array $p): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_vedic_charts WHERE user_id = ? AND birth_date = ? AND time_known = ?
        AND ' . ($p['t'] === null ? 'birth_time IS NULL' : 'birth_time = ?') . ' AND ABS(lat - ?) < 0.0001 AND ABS(lon - ?) < 0.0001 AND timezone = ? AND node_type = ?
        ORDER BY id LIMIT 1');
    $args = [$userId, $p['d'], $p['t'] === null ? 0 : 1];
    if ($p['t'] !== null) $args[] = $p['t'] . ':00';
    array_push($args, $p['lat'], $p['lon'], $p['tz'], $p['node']);
    $st->execute($args);
    return $st->fetch() ?: null;
}

/** Save a Vedic chart (or return the identical one already saved). Returns its id, or 0 at the cap. */
function as_vd_save_chart(int $userId, array $p, string $label): int
{
    $existing = as_vd_find_saved($userId, $p);
    if ($existing) return (int) $existing['id'];
    $db = getDB();
    $st = $db->prepare('SELECT COUNT(*) FROM as_vedic_charts WHERE user_id = ?');
    $st->execute([$userId]);
    $n = (int) $st->fetchColumn();
    if ($n >= AS_VD_MAX_CHARTS) return 0;
    $label = as_w_clean_text($label, 60);
    if ($label === '') $label = $p['n'] !== '' ? $p['n'] : ($n === 0 ? 'Me' : 'Chart ' . ($n + 1));
    $db->prepare('INSERT INTO as_vedic_charts (user_id, label, name, birth_date, birth_time, time_known, place_label, lat, lon, timezone, house_system, node_type)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
        $userId, $label, $p['n'], $p['d'], $p['t'] === null ? null : $p['t'] . ':00', $p['t'] === null ? 0 : 1,
        $p['place'], $p['lat'], $p['lon'], $p['tz'], $p['hs'], $p['node'],
    ]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

function as_vd_rename_chart(int $userId, int $id, string $label): bool
{
    $label = as_w_clean_text($label, 60);
    if ($label === '') return false;
    $st = getDB()->prepare('UPDATE as_vedic_charts SET label = ? WHERE id = ? AND user_id = ?');
    $st->execute([$label, $id, $userId]);
    $chk = getDB()->prepare('SELECT 1 FROM as_vedic_charts WHERE id = ? AND user_id = ?');
    $chk->execute([$id, $userId]);
    return (bool) $chk->fetchColumn();
}

function as_vd_delete_chart(int $userId, int $id): bool
{
    $st = getDB()->prepare('DELETE FROM as_vedic_charts WHERE id = ? AND user_id = ?');
    $st->execute([$id, $userId]);
    return $st->rowCount() > 0;
}

/**
 * Save the Vedic chart a visitor asked to keep before signing in
 * ($_SESSION['as_pending_vedic'], set by vedic-chart.php). Returns its id or 0.
 */
function claimPendingVedic(int $userId): int
{
    $pending = $_SESSION['as_pending_vedic'] ?? null;
    unset($_SESSION['as_pending_vedic']);
    if (!is_array($pending) || !is_array($pending['params'] ?? null)) return 0;
    $src = $pending['params'];
    if (($src['t'] ?? null) === null) $src['t'] = '';
    $parsed = as_vd_parse_params($src);
    if (!$parsed['params']) return 0;
    return as_vd_save_chart($userId, $parsed['params'], (string) ($pending['label'] ?? ''));
}
