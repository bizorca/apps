<?php
/**
 * Western birth charts for the page layer: URL parameters in and out, the
 * computed chart (recomputed on every view, never stored), the server-drawn
 * SVG wheel, and saved charts (as_charts).
 *
 * A chart is fully described by its URL parameters, so chart.php and the
 * personal forecasts need no session and can be bookmarked and shared:
 *   n      name (optional)          d   birth date YYYY-MM-DD (1900-2100)
 *   t      birth time HH:MM, empty or missing = unknown
 *   lat    latitude -90..90         lon longitude -180..180 (east positive)
 *   tz     IANA time zone           place  place label (display only)
 *   hs     placidus | whole_sign | equal
 *
 * Helpers are as_w_ so they never collide with the engine (as_, as_e_) or the
 * text libraries (as_m_, as_fx_).
 */

require_once __DIR__ . '/ephemeris.php';
require_once __DIR__ . '/geo.php';
require_once __DIR__ . '/natal-meanings.php';

const AS_W_HOUSE_SYSTEMS = ['placidus' => 'Placidus', 'whole_sign' => 'Whole Sign', 'equal' => 'Equal'];
const AS_W_MIN_DATE = '1900-01-01';
const AS_W_MAX_DATE = '2100-12-31';
const AS_W_MAX_CHARTS = 50;
const AS_W_WHEEL_BODIES = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'north_node'];

/* ───────────────────────────────────────────────────────── validation ───── */

function as_w_tz_valid(string $tz): bool
{
    static $ids = null;
    if ($ids === null) {
        $ids = array_flip(DateTimeZone::listIdentifiers());
    }
    return $tz !== '' && isset($ids[$tz]);
}

/** A YYYY-MM-DD string inside 1900-2100, or null. */
function as_w_valid_date(?string $d): ?string
{
    $d = trim((string) $d);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return ($d < AS_W_MIN_DATE || $d > AS_W_MAX_DATE) ? null : $d;
}

/** Plain single-line text: control characters removed, trimmed, cut to $max characters. */
function as_w_clean_text(?string $s, int $max): string
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $s) ?? '';
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return mb_substr($s, 0, $max);
}

function as_w_valid_coord($v, float $limit): ?float
{
    if ($v === null || $v === '' || !is_numeric($v)) {
        return null;
    }
    $f = (float) $v;
    return (is_finite($f) && abs($f) <= $limit) ? round($f, 5) : null;
}

/**
 * Validate chart parameters from $_GET / $_POST.
 * Returns ['params' => array|null, 'errors' => string[]].
 */
function as_w_parse_params(array $src): array
{
    $errors = [];
    $p = [
        'n' => as_w_clean_text($src['n'] ?? '', 60),
        'd' => as_w_valid_date($src['d'] ?? ''),
        't' => null,
        'lat' => as_w_valid_coord($src['lat'] ?? null, 90),
        'lon' => as_w_valid_coord($src['lon'] ?? null, 180),
        'tz' => trim((string) ($src['tz'] ?? '')),
        'place' => as_w_clean_text($src['place'] ?? '', 160),
        'hs' => (string) ($src['hs'] ?? 'placidus'),
    ];
    if ($p['d'] === null) {
        $errors[] = 'Enter a birth date between 1900 and 2100.';
    }
    $t = trim((string) ($src['t'] ?? ''));
    if ($t !== '' && empty($src['tu'])) {
        if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m) && (int) $m[1] <= 23 && (int) $m[2] <= 59) {
            $p['t'] = sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        } else {
            $errors[] = 'Enter the birth time as hours and minutes, or tick "I don\'t know my birth time".';
        }
    }
    if (!as_w_tz_valid($p['tz'])) {
        $errors[] = 'Choose a birth place from the list so we know its time zone.';
    }
    if ($p['lat'] === null || $p['lon'] === null) {
        $errors[] = 'Choose a birth place from the list so we know where it is.';
    }
    if (!isset(AS_W_HOUSE_SYSTEMS[$p['hs']])) {
        $p['hs'] = 'placidus';
    }
    $errors = array_values(array_unique($errors));
    return ['params' => $errors ? null : $p, 'errors' => $errors];
}

/** Query string for chart parameters (plus extras such as period or date). */
function as_w_query(array $p, array $extra = []): string
{
    $q = ['d' => $p['d']];
    if ($p['t'] !== null) {
        $q['t'] = $p['t'];
    }
    $q['lat'] = $p['lat'];
    $q['lon'] = $p['lon'];
    $q['tz'] = $p['tz'];
    if ($p['place'] !== '') {
        $q['place'] = $p['place'];
    }
    if ($p['n'] !== '') {
        $q['n'] = $p['n'];
    }
    if ($p['hs'] !== 'placidus') {
        $q['hs'] = $p['hs'];
    }
    return http_build_query($q + $extra, '', '&', PHP_QUERY_RFC3986);
}

/* ──────────────────────────────────────────────────────────── compute ───── */

/**
 * The chart for validated parameters:
 *   'chart' (as_chart), 'local' (as_local_to_utc), 'time_known', 'tz_abbr',
 *   'moon_edge' (unknown time: ['early' => sign at 00:00, 'late' => sign at 23:59] when they differ, else null).
 */
function as_w_compute(array $p): array
{
    $local = as_local_to_utc($p['d'], $p['t'], $p['tz']);
    $known = $p['t'] !== null;
    $chart = $known
        ? as_chart($local['utc'], (float) $p['lat'], (float) $p['lon'], $p['hs'])
        : as_chart($local['utc']);

    $moonEdge = null;
    if (!$known) {
        $early = as_local_to_utc($p['d'], '00:00', $p['tz']);
        $late = as_local_to_utc($p['d'], '23:59', $p['tz']);
        $s1 = as_sign(as_body_position('moon', as_julian_day($early['utc']))['lon'])['sign'];
        $s2 = as_sign(as_body_position('moon', as_julian_day($late['utc']))['lon'])['sign'];
        if ($s1 !== $s2) {
            $moonEdge = ['early' => $s1, 'late' => $s2];
        }
    }
    $abbr = $local['utc']->setTimezone(new DateTimeZone($p['tz']))->format('T');
    return [
        'chart' => $chart,
        'local' => $local,
        'time_known' => $known,
        'tz_abbr' => preg_match('/^[A-Z]{2,5}$/', $abbr) ? $abbr : '',
        'moon_edge' => $moonEdge,
    ];
}

/** "14:30 CDT, UTC-05:00, daylight saving time in effect (19:30 UTC)". */
function as_w_time_note(array $p, array $c): string
{
    $l = $c['local'];
    $off = 'UTC' . $l['offset'];
    $parts = [];
    if ($c['time_known']) {
        $parts[] = 'Born at ' . substr($l['local'], 11, 5) . ($c['tz_abbr'] ? ' ' . $c['tz_abbr'] : '') . " local time in {$p['tz']}, which was $off";
    } else {
        $parts[] = "No birth time, so this is a noon chart: 12:00 local time in {$p['tz']}, which was $off";
    }
    $parts[0] .= $l['dst'] ? ' with daylight saving time in effect' : ' (standard time, no daylight saving)';
    $parts[0] .= ', or ' . $l['utc']->format('H:i') . ' UTC on ' . $l['utc']->format('M j, Y') . '.';
    if ($l['ambiguous']) {
        $parts[] = 'That clock time happened twice that night as clocks fell back, so we used the first one.';
    }
    if ($l['nonexistent']) {
        $parts[] = 'That clock time was skipped when clocks sprang forward, so we read it as ' . substr($l['local'], 11, 5) . '.';
    }
    return implode(' ', $parts);
}

/* ────────────────────────────────────────────────────────── text bits ───── */

function as_w_sign_key(string $sign): string
{
    return strtolower($sign);
}

/** Glyph with the text-presentation selector, so phones do not draw emoji. */
function as_w_glyph(string $g): string
{
    return preg_match('/^[A-Z]+$/', $g) ? $g : $g . "\u{FE0E}";
}

/**
 * A glyph as escaped HTML in a symbol font. Without the font stack, Chrome and
 * Safari on Apple devices draw the zodiac signs as colored emoji even with the
 * text-presentation selector.
 */
function as_w_gh(string $glyph): string
{
    return '<span style="font-family:\'Apple Symbols\',\'Segoe UI Symbol\',\'Noto Sans Symbols 2\',\'Noto Sans Symbols\',\'DejaVu Sans\',sans-serif;font-variant-emoji:text">'
        . htmlspecialchars($glyph, ENT_QUOTES, 'UTF-8') . '</span>';
}

function as_w_sign_glyph(string $sign): string
{
    return as_w_glyph(as_m_signs()[as_w_sign_key($sign)]['glyph'] ?? '');
}

function as_w_body_name(string $key): string
{
    return as_m_bodies()[$key]['name'] ?? ucfirst($key);
}

function as_w_body_glyph(string $key): string
{
    return as_w_glyph(as_m_bodies()[$key]['glyph'] ?? '');
}

function as_w_ordinal(int $n): string
{
    $s = ['th', 'st', 'nd', 'rd'];
    $v = $n % 100;
    return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
}

/** 12°34' Gemini */
function as_w_pos(float $lon): string
{
    $s = as_sign($lon);
    return $s['dms'] . ' ' . $s['sign'];
}

/* ────────────────────────────────────────────────────────────── wheel ───── */

/** Spread display angles so no two sit closer than $min degrees. Keys preserved. */
function as_w_spread(array $lons, float $min): array
{
    $n = count($lons);
    if ($n < 2) {
        return $lons;
    }
    asort($lons);
    $keys = array_keys($lons);
    $pos = array_values($lons);
    for ($iter = 0; $iter < 200; $iter++) {
        $moved = false;
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $gap = $pos[$j] - $pos[$i];
            if ($j === 0) {
                $gap += 360;
            }
            if ($gap < $min - 0.01) {
                $shift = ($min - $gap) / 2;
                $pos[$i] -= $shift;
                $pos[$j] += $shift;
                $moved = true;
            }
        }
        if (!$moved) {
            break;
        }
    }
    $out = [];
    foreach ($keys as $i => $k) {
        $out[$k] = $pos[$i];
    }
    return $out;
}

/**
 * The chart wheel as inline SVG. Aries rising when the time is unknown (no
 * houses). Ascendant on the left, signs counter-clockwise.
 */
function as_w_wheel_svg(array $chart, bool $timeKnown): string
{
    $C = 340.0;
    $rOut = 300.0;   // outer edge of the zodiac band
    $rZin = 252.0;   // inner edge of the zodiac band
    $rSign = 276.0;  // sign glyphs
    $rPlanet = 222.0;
    $rLabel = 188.0;
    $rAsp = 128.0;   // aspect circle
    $rHouseNum = 141.0;

    $houses = $timeKnown ? ($chart['houses'] ?? null) : null;
    $angles = $timeKnown ? ($chart['angles'] ?? null) : null;
    $asc = $angles ? (float) $angles['asc'] : 0.0;

    $xy = function (float $lon, float $r) use ($C, $asc): array {
        $a = deg2rad(180.0 + $lon - $asc);
        return [round($C + $r * cos($a), 2), round($C - $r * sin($a), 2)];
    };
    $line = function (float $lon, float $r1, float $r2, string $attrs) use ($xy): string {
        [$x1, $y1] = $xy($lon, $r1);
        [$x2, $y2] = $xy($lon, $r2);
        return "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" $attrs/>";
    };

    $elFill = ['Fire' => '#fbe6dc', 'Earth' => '#efeadb', 'Air' => '#e8eef5', 'Water' => '#dfe8f2'];
    $elInk = ['Fire' => '#b1401b', 'Earth' => '#6f5b22', 'Air' => '#3d6987', 'Water' => '#28588a'];
    $signs = as_m_signs();

    $o = [];
    $o[] = '<svg viewBox="0 0 680 680" xmlns="http://www.w3.org/2000/svg" role="img" class="w-full h-auto"'
        . ' aria-label="Birth chart wheel" font-family="\'Apple Symbols\',\'Segoe UI Symbol\',\'Noto Sans Symbols 2\',\'Noto Sans Symbols\',\'DejaVu Sans\',sans-serif">';
    $o[] = '<circle cx="340" cy="340" r="' . $rOut . '" fill="#fff" stroke="#57534e" stroke-width="1.5"/>';

    // Zodiac band
    $i = 0;
    foreach ($signs as $key => $s) {
        $l0 = $i * 30.0;
        $l1 = $l0 + 30.0;
        [$ax, $ay] = $xy($l0, $rOut);
        [$bx, $by] = $xy($l1, $rOut);
        [$cx, $cy] = $xy($l1, $rZin);
        [$dx, $dy] = $xy($l0, $rZin);
        $o[] = "<path d=\"M$ax $ay A$rOut $rOut 0 0 0 $bx $by L$cx $cy A$rZin $rZin 0 0 1 $dx $dy Z\" fill=\"{$elFill[$s['element']]}\" stroke=\"#a8a29e\" stroke-width=\"1\"/>";
        [$gx, $gy] = $xy($l0 + 15.0, $rSign);
        $o[] = "<text x=\"$gx\" y=\"$gy\" font-size=\"31\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"{$elInk[$s['element']]}\">" . as_w_glyph($s['glyph']) . '</text>';
        $i++;
    }
    // Degree ticks on the inner edge of the band
    $ticks = [];
    for ($d = 0; $d < 360; $d++) {
        $len = $d % 10 === 0 ? 9 : ($d % 5 === 0 ? 6 : 3);
        $ticks[] = $line((float) $d, $rZin, $rZin - $len, '');
    }
    $o[] = '<g stroke="#a8a29e" stroke-width="0.8">' . implode('', $ticks) . '</g>';
    $o[] = '<circle cx="340" cy="340" r="' . $rZin . '" fill="none" stroke="#78716c" stroke-width="1"/>';
    $o[] = '<circle cx="340" cy="340" r="' . $rAsp . '" fill="#fafaf9" stroke="#a8a29e" stroke-width="1"/>';

    // Houses
    if ($houses) {
        for ($h = 1; $h <= 12; $h++) {
            $cusp = (float) $houses[$h];
            $isAngle = in_array($h, [1, 4, 7, 10], true);
            if (!$isAngle) {
                $o[] = $line($cusp, $rAsp, $rZin, 'stroke="#a8a29e" stroke-width="1"');
            }
            $next = (float) $houses[$h % 12 + 1];
            $span = fmod($next - $cusp + 360.0, 360.0);
            [$hx, $hy] = $xy($cusp + $span / 2, $rHouseNum);
            $o[] = "<text x=\"$hx\" y=\"$hy\" font-size=\"17\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"#78716c\">$h</text>";
        }
    }
    if ($angles) {
        foreach (['asc' => 'AC', 'mc' => 'MC', 'dsc' => 'DC', 'ic' => 'IC'] as $k => $lab) {
            $lon = (float) $angles[$k];
            $major = $k === 'asc' || $k === 'mc';
            $o[] = $line($lon, $rAsp, $major ? $rOut + 10 : $rOut, 'stroke="#44403c" stroke-width="' . ($major ? '2.4' : '1.6') . '"');
            if ($major) {
                [$tx, $ty] = $xy($lon, $rOut + 24);
                $o[] = "<text x=\"$tx\" y=\"$ty\" font-size=\"18\" font-weight=\"700\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"#292524\">$lab</text>";
            }
        }
    }

    // Aspect lines (Sun to Pluto plus the angles; the node is left out to keep it readable)
    $pts = [];
    foreach (array_slice(AS_W_WHEEL_BODIES, 0, 10) as $b) {
        $pts[$b] = (float) $chart['bodies'][$b]['lon'];
    }
    if ($angles) {
        $pts['asc'] = (float) $angles['asc'];
        $pts['mc'] = (float) $angles['mc'];
    }
    $asp = [];
    foreach ($chart['aspects'] as $a) {
        if (!isset($pts[$a['a']], $pts[$a['b']])) {
            continue;
        }
        if (!$timeKnown && ($a['a'] === 'moon' || $a['b'] === 'moon') && $a['orb'] > 6) {
            continue;
        }
        $w = max(0.7, 2.2 - 0.18 * (float) $a['orb']);
        if ($a['type'] === 'conjunction') {
            $mid = $pts[$a['a']] + as_e_wrap180($pts[$a['b']] - $pts[$a['a']]) / 2;
            [$mx, $my] = $xy($mid, $rAsp);
            $asp[] = "<circle cx=\"$mx\" cy=\"$my\" r=\"4\" fill=\"#a16207\" opacity=\"0.85\"/>";
            continue;
        }
        $flow = in_array($a['type'], ['trine', 'sextile'], true);
        [$x1, $y1] = $xy($pts[$a['a']], $rAsp);
        [$x2, $y2] = $xy($pts[$a['b']], $rAsp);
        $col = $flow ? '#4338ca' : '#c2410c';
        $asp[] = "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"$col\" stroke-width=\"" . round($w, 2) . "\" stroke-opacity=\"0.8\"/>";
    }
    $o[] = '<g>' . implode('', $asp) . '</g>';

    // Planets with collision avoidance
    $lons = [];
    foreach (AS_W_WHEEL_BODIES as $b) {
        $lons[$b] = (float) $chart['bodies'][$b]['lon'];
    }
    $disp = as_w_spread($lons, 11.5);
    foreach ($lons as $b => $lon) {
        $body = $chart['bodies'][$b];
        $dl = $disp[$b];
        $o[] = $line($lon, $rZin, $rZin - 12, 'stroke="#292524" stroke-width="1.6"');
        if (abs(as_e_wrap180($dl - $lon)) > 0.8) {
            [$x1, $y1] = $xy($lon, $rZin - 12);
            [$x2, $y2] = $xy($dl, $rPlanet + 15);
            $o[] = "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"#a8a29e\" stroke-width=\"1\"/>";
        }
        [$px, $py] = $xy($dl, $rPlanet);
        $ink = $b === 'north_node' ? '#57534e' : '#1c1917';
        $o[] = "<text x=\"$px\" y=\"$py\" font-size=\"31\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"$ink\"><title>"
            . htmlspecialchars(as_w_body_name($b) . ' ' . as_w_pos($lon) . ($body['retrograde'] && $b !== 'north_node' ? ' retrograde' : ''), ENT_QUOTES)
            . '</title>' . as_w_body_glyph($b) . '</text>';
        [$lx, $ly] = $xy($dl, $rLabel);
        $deg = (int) floor($body['degree']);
        $retro = $body['retrograde'] && $b !== 'north_node'
            ? '<tspan fill="#c2410c" font-size="15" dx="1">℞</tspan>' : '';
        $o[] = "<text x=\"$lx\" y=\"$ly\" font-size=\"18\" font-weight=\"600\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"#44403c\">{$deg}°$retro</text>";
    }
    $o[] = '</svg>';
    return implode("\n", $o);
}

/* ────────────────────────────────────────────────────────── geocoding ───── */

/**
 * Per-IP sliding window in private_html/data. Returns false when over a limit.
 * $upstream counts a lookup that goes to Open-Meteo.
 */
function as_w_geo_rate_ok(bool $upstream): bool
{
    $dir = defined('TL_PRIVATE') ? TL_PRIVATE . '/data' : sys_get_temp_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        $dir = sys_get_temp_dir();
    }
    $file = $dir . '/astrology-geocode-rate.json';
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    $id = hash('sha256', 'as-geo|' . $ip);
    $now = time();
    $ok = true;
    $fh = @fopen($file, 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) {
        return true; // never block lookups on a broken limiter
    }
    $all = json_decode((string) stream_get_contents($fh), true) ?: [];
    $cut = $now - 600;
    foreach ($all as $k => $v) {
        $v['a'] = array_values(array_filter((array) ($v['a'] ?? []), fn($t) => $t > $cut));
        $v['u'] = array_values(array_filter((array) ($v['u'] ?? []), fn($t) => $t > $cut));
        if (!$v['a'] && !$v['u']) {
            unset($all[$k]);
        } else {
            $all[$k] = $v;
        }
    }
    $me = $all[$id] ?? ['a' => [], 'u' => []];
    if (count($me['a']) >= 120 || ($upstream && count($me['u']) >= 40)) {
        $ok = false;
    } else {
        $me['a'][] = $now;
        if ($upstream) {
            $me['u'][] = $now;
        }
        $all[$id] = $me;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, (string) json_encode($all));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/**
 * as_geocode() with the 30-day as_geo_cache and the per-IP limit.
 * Returns the result list, or null when the visitor is over the limit.
 */
function as_w_geocode_cached(string $q): ?array
{
    $q = mb_substr(trim($q), 0, 80);
    $key = mb_strtolower($q);
    $hash = hash('sha256', $key);
    $db = getDB();
    $st = $db->prepare('SELECT results_json FROM as_geo_cache WHERE query_hash = ? AND created_at > (NOW() - INTERVAL 30 DAY)');
    $st->execute([$hash]);
    $cached = $st->fetchColumn();

    if ($cached !== false) {
        if (!as_w_geo_rate_ok(false)) {
            return null;
        }
        return json_decode((string) $cached, true) ?: [];
    }

    if (!as_w_geo_rate_ok(true)) {
        return null;
    }

    $results = as_geocode($q, 8);
    if ($results) {
        // Cache only real answers, so a network blip is not remembered for a month.
        $db->prepare('INSERT INTO as_geo_cache (query_hash, query, results_json) VALUES (?, ?, ?) AS new
            ON DUPLICATE KEY UPDATE results_json = new.results_json, created_at = CURRENT_TIMESTAMP')
            ->execute([$hash, $key, json_encode($results, JSON_UNESCAPED_UNICODE)]);
        if (random_int(1, 100) === 1) {
            $db->exec('DELETE FROM as_geo_cache WHERE created_at < (NOW() - INTERVAL 30 DAY)');
        }
    }
    return $results;
}

/* ─────────────────────────────────────────────────────── saved charts ───── */

/** The Sun's sign ('Gemini') for chart parameters. */
function as_w_sun_sign(array $p): string
{
    $utc = as_local_to_utc($p['d'], $p['t'], $p['tz'])['utc'];
    return as_sign(as_body_position('sun', as_julian_day($utc))['lon'])['sign'];
}

function as_w_row_to_params(array $r): array
{
    return [
        'n' => (string) $r['name'],
        'd' => (string) $r['birth_date'],
        't' => ($r['time_known'] && $r['birth_time'] !== null) ? substr((string) $r['birth_time'], 0, 5) : null,
        'lat' => round((float) $r['lat'], 5),
        'lon' => round((float) $r['lon'], 5),
        'tz' => (string) $r['timezone'],
        'place' => (string) $r['place_label'],
        'hs' => isset(AS_W_HOUSE_SYSTEMS[$r['house_system']]) ? (string) $r['house_system'] : 'placidus',
    ];
}

function as_w_user_charts(int $userId): array
{
    $st = getDB()->prepare('SELECT * FROM as_charts WHERE user_id = ? ORDER BY is_primary DESC, label, id');
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** One chart, only if it belongs to $userId. */
function as_w_get_chart(int $userId, int $chartId): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_charts WHERE id = ? AND user_id = ?');
    $st->execute([$chartId, $userId]);
    return $st->fetch() ?: null;
}

function as_w_primary_chart(int $userId): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_charts WHERE user_id = ? ORDER BY is_primary DESC, id LIMIT 1');
    $st->execute([$userId]);
    return $st->fetch() ?: null;
}

/** A saved chart with exactly these birth details, if any. */
function as_w_find_saved(int $userId, array $p): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_charts WHERE user_id = ? AND birth_date = ? AND time_known = ?
        AND ' . ($p['t'] === null ? 'birth_time IS NULL' : 'birth_time = ?') . ' AND ABS(lat - ?) < 0.0001 AND ABS(lon - ?) < 0.0001 AND timezone = ?
        ORDER BY is_primary DESC, id LIMIT 1');
    $args = [$userId, $p['d'], $p['t'] === null ? 0 : 1];
    if ($p['t'] !== null) {
        $args[] = $p['t'] . ':00';
    }
    array_push($args, $p['lat'], $p['lon'], $p['tz']);
    $st->execute($args);
    return $st->fetch() ?: null;
}

/** Save a chart (or return the existing identical one). Returns the chart id, or 0 at the cap. */
function as_w_save_chart(int $userId, array $p, string $label): int
{
    $existing = as_w_find_saved($userId, $p);
    if ($existing) {
        return (int) $existing['id'];
    }
    $db = getDB();
    $st = $db->prepare('SELECT COUNT(*) AS n, SUM(is_primary) AS p FROM as_charts WHERE user_id = ?');
    $st->execute([$userId]);
    $row = $st->fetch();
    if ((int) $row['n'] >= AS_W_MAX_CHARTS) {
        return 0;
    }
    $primary = (int) $row['p'] === 0 ? 1 : 0;
    $label = as_w_clean_text($label, 60);
    if ($label === '') {
        $label = $primary ? 'Me' : ($p['n'] !== '' ? $p['n'] : 'Chart ' . ((int) $row['n'] + 1));
    }
    $db->prepare('INSERT INTO as_charts (user_id, label, name, birth_date, birth_time, time_known, place_label, lat, lon, timezone, house_system, is_primary)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
        $userId, $label, $p['n'], $p['d'], $p['t'] === null ? null : $p['t'] . ':00', $p['t'] === null ? 0 : 1,
        $p['place'], $p['lat'], $p['lon'], $p['tz'], $p['hs'], $primary,
    ]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

function as_w_set_primary(int $userId, int $chartId): bool
{
    if (!as_w_get_chart($userId, $chartId)) {
        return false;
    }
    $db = getDB();
    $db->beginTransaction();
    $db->prepare('UPDATE as_charts SET is_primary = 0 WHERE user_id = ?')->execute([$userId]);
    $db->prepare('UPDATE as_charts SET is_primary = 1 WHERE id = ? AND user_id = ?')->execute([$chartId, $userId]);
    $db->commit();
    return true;
}

/**
 * Save the chart a visitor asked to keep before signing in
 * ($_SESSION['as_pending_chart'], set by chart-save.php). Returns the chart id or 0.
 */
function claimPendingChart(int $userId): int
{
    $pending = $_SESSION['as_pending_chart'] ?? null;
    unset($_SESSION['as_pending_chart']);
    if (!is_array($pending) || !is_array($pending['params'] ?? null)) {
        return 0;
    }
    $src = $pending['params'];
    if (($src['t'] ?? null) === null) {
        $src['t'] = '';
    }
    $parsed = as_w_parse_params($src);
    if (!$parsed['params']) {
        return 0;
    }
    return as_w_save_chart($userId, $parsed['params'], (string) ($pending['label'] ?? ''));
}
