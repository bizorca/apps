<?php
/**
 * CLI test for includes/moon.php (and the moon page helpers).
 *   php bin/test-moon.php         engine checks against published tables (no database)
 *   php bin/test-moon.php --db    also the journal, home place, trends, and claim,
 *                                 inside a transaction that is rolled back
 *   php bin/test-moon.php -v      print every compared time
 * Exits 0 when every check passes, 1 otherwise.
 *
 * Known answers used:
 *   - Moon phases 2024-2027 (every New, First Quarter, Full, and Last Quarter,
 *     UT) from Fred Espenak's "Phases of the Moon: 2001 to 2100" table
 *     (astropixels.com/ephemeris/phasescat/phases2001.html), the same values
 *     USNO publishes. Must agree within 1 minute.
 *   - Eclipses 2024-2027 (date and type) from the same table's eclipse
 *     markers, which follow NASA's Five Millennium Canon (Espenak and Meeus).
 *     The engine must find exactly these and no others.
 *   - Sunrise and sunset for Chicago, London, and Sydney on five dates of 2025
 *     from NOAA's Solar Calculator table (gml.noaa.gov/grad/solcalc/table.php,
 *     local clock time with daylight saving). Must agree within 1 minute.
 *   - Folk names: 2024 Harvest Moon Sep 18 and Hunter's Moon Oct 17; 2025
 *     Corn Moon Sep 7, Harvest Moon Oct 7, Hunter's Moon Nov 5; Blue Moons
 *     2023-08-31 and 2026-05-31.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$withDb = in_array('--db', $argv, true);
$verbose = in_array('-v', $argv, true);
if (!defined('AS_ROOT')) define('AS_ROOT', dirname(__DIR__));
if ($withDb) {
    require AS_ROOT . '/includes/config.php';
} else {
    function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
    function url(string $p): string { return '/astrology' . $p; }
}
require_once AS_ROOT . '/includes/moon-pages.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }
function jd(string $utc): float { return as_julian_day(new DateTimeImmutable($utc, new DateTimeZone('UTC'))); }

/* ---- 1. phases 2024-2027 (Espenak / USNO, UT) ---- */
// One row per lunation: New | First Quarter | Full | Last Quarter; '-' where the
// phase falls in the neighbouring year's table. Eclipse markers as in the source:
// T total, A annular, P partial (solar); t total, p partial, n penumbral (lunar).
$table = [
    2024 => "- | - | - | Jan 4 03:30
Jan 11 11:57 | Jan 18 03:53 | Jan 25 17:54 | Feb 2 23:18
Feb 9 22:59 | Feb 16 15:01 | Feb 24 12:30 | Mar 3 15:24
Mar 10 09:00 | Mar 17 04:11 | Mar 25 07:00 n | Apr 2 03:15
Apr 8 18:21 T | Apr 15 19:13 | Apr 23 23:49 | May 1 11:27
May 8 03:22 | May 15 11:48 | May 23 13:53 | May 30 17:13
Jun 6 12:38 | Jun 14 05:18 | Jun 22 01:08 | Jun 28 21:53
Jul 5 22:57 | Jul 13 22:49 | Jul 21 10:17 | Jul 28 02:51
Aug 4 11:13 | Aug 12 15:19 | Aug 19 18:26 | Aug 26 09:26
Sep 3 01:56 | Sep 11 06:06 | Sep 18 02:34 p | Sep 24 18:50
Oct 2 18:49 A | Oct 10 18:55 | Oct 17 11:26 | Oct 24 08:03
Nov 1 12:47 | Nov 9 05:56 | Nov 15 21:29 | Nov 23 01:28
Dec 1 06:22 | Dec 8 15:27 | Dec 15 09:02 | Dec 22 22:18
Dec 30 22:27 | - | - | -",
    2025 => "- | Jan 6 23:56 | Jan 13 22:27 | Jan 21 20:31
Jan 29 12:36 | Feb 5 08:02 | Feb 12 13:53 | Feb 20 17:33
Feb 28 00:45 | Mar 6 16:32 | Mar 14 06:55 t | Mar 22 11:30
Mar 29 10:58 P | Apr 5 02:15 | Apr 13 00:22 | Apr 21 01:36
Apr 27 19:31 | May 4 13:52 | May 12 16:56 | May 20 11:59
May 27 03:02 | Jun 3 03:41 | Jun 11 07:44 | Jun 18 19:19
Jun 25 10:31 | Jul 2 19:30 | Jul 10 20:37 | Jul 18 00:38
Jul 24 19:11 | Aug 1 12:41 | Aug 9 07:55 | Aug 16 05:12
Aug 23 06:06 | Aug 31 06:25 | Sep 7 18:09 t | Sep 14 10:33
Sep 21 19:54 P | Sep 29 23:54 | Oct 7 03:48 | Oct 13 18:13
Oct 21 12:25 | Oct 29 16:21 | Nov 5 13:19 | Nov 12 05:28
Nov 20 06:47 | Nov 28 06:59 | Dec 4 23:14 | Dec 11 20:52
Dec 20 01:43 | Dec 27 19:10 | - | -",
    2026 => "- | - | Jan 3 10:03 | Jan 10 15:48
Jan 18 19:52 | Jan 26 04:48 | Feb 1 22:09 | Feb 9 12:43
Feb 17 12:01 A | Feb 24 12:28 | Mar 3 11:38 t | Mar 11 09:39
Mar 19 01:23 | Mar 25 19:18 | Apr 2 02:12 | Apr 10 04:52
Apr 17 11:52 | Apr 24 02:32 | May 1 17:23 | May 9 21:11
May 16 20:01 | May 23 11:11 | May 31 08:45 | Jun 8 10:01
Jun 15 02:54 | Jun 21 21:55 | Jun 29 23:57 | Jul 7 19:29
Jul 14 09:44 | Jul 21 11:06 | Jul 29 14:36 | Aug 6 02:22
Aug 12 17:37 T | Aug 20 02:46 | Aug 28 04:18 p | Sep 4 07:51
Sep 11 03:27 | Sep 18 20:44 | Sep 26 16:49 | Oct 3 13:25
Oct 10 15:50 | Oct 18 16:13 | Oct 26 04:12 | Nov 1 20:28
Nov 9 07:02 | Nov 17 11:48 | Nov 24 14:53 | Dec 1 06:09
Dec 9 00:52 | Dec 17 05:43 | Dec 24 01:28 | Dec 30 19:00",
    2027 => "Jan 7 20:24 | Jan 15 20:34 | Jan 22 12:17 | Jan 29 10:56
Feb 6 15:56 A | Feb 14 07:58 | Feb 20 23:24 n | Feb 28 05:16
Mar 8 09:29 | Mar 15 16:25 | Mar 22 10:44 | Mar 30 00:54
Apr 6 23:51 | Apr 13 22:57 | Apr 20 22:27 | Apr 28 20:18
May 6 10:59 | May 13 04:44 | May 20 10:59 | May 28 13:58
Jun 4 19:40 | Jun 11 10:56 | Jun 19 00:44 | Jun 27 04:54
Jul 4 03:02 | Jul 10 18:39 | Jul 18 15:45 | Jul 26 16:55
Aug 2 10:05 T | Aug 9 04:54 | Aug 17 07:29 n | Aug 25 02:27
Aug 31 17:41 | Sep 7 18:31 | Sep 15 23:04 | Sep 23 10:20
Sep 30 02:36 | Oct 7 11:47 | Oct 15 13:47 | Oct 22 17:29
Oct 29 13:36 | Nov 6 08:00 | Nov 14 03:26 | Nov 21 00:48
Nov 28 03:24 | Dec 6 05:22 | Dec 13 16:09 | Dec 20 09:11
Dec 27 20:12 | - | - | -",
];
$types = ['new', 'first', 'full', 'last'];
$markers = ['T' => 'total', 'A' => 'annular', 'H' => 'hybrid', 'P' => 'partial', 't' => 'total', 'p' => 'partial', 'n' => 'penumbral'];
$want = [];
$wantEcl = [];
foreach ($table as $year => $rows) {
    foreach (explode("\n", $rows) as $row) {
        foreach (array_map('trim', explode('|', $row)) as $i => $cell) {
            if ($cell === '-') continue;
            if (!preg_match('/^([A-Z][a-z]{2}) (\d+) (\d\d:\d\d)(?: ([TAHPtpn]))?$/', $cell, $m)) { echo "bad cell $cell\n"; exit(1); }
            $utc = (new DateTimeImmutable("$m[1] $m[2] $year $m[3]", new DateTimeZone('UTC')))->format('Y-m-d H:i');
            $want[] = ['utc' => $utc, 'type' => $types[$i]];
            if (!empty($m[4])) $wantEcl[] = ['date' => substr($utc, 0, 10), 'kind' => $i === 0 ? 'solar' : 'lunar', 'type' => $markers[$m[4]]];
        }
    }
}
usort($want, fn($a, $b) => strcmp($a['utc'], $b['utc']));
$t0 = jd('2024-01-01 00:00');
$t1 = jd('2028-01-01 00:00');
$got = as_mn_phases($t0, $t1);
check('phase count 2024-2027', count($got), count($want));
$maxErr = 0.0;
foreach ($want as $i => $w) {
    $g = $got[$i] ?? null;
    if (!$g) break;
    $err = abs(($g['jd'] - jd($w['utc'])) * 1440);
    $maxErr = max($maxErr, $err);
    check("phase {$w['utc']} type", $g['type'], $w['type']);
    ok("phase {$w['utc']} within 1 min (" . as_jd_format($g['jd'], 'Y-m-d H:i:s') . ')', $err <= 1.0);
    if ($verbose) printf("%-6s %s  got %s  %+.2f min\n", $w['type'], $w['utc'], as_jd_format($g['jd'], 'Y-m-d H:i:s'), ($g['jd'] - jd($w['utc'])) * 1440);
}
printf("phases: %d compared, max difference %.2f min (the table is rounded to the minute)\n", count($want), $maxErr);

/* ---- 2. eclipses 2024-2027 ---- */
$ecl = as_mn_eclipses($t0, $t1);
check('eclipse count 2024-2027', count($ecl), count($wantEcl));
foreach ($wantEcl as $i => $w) {
    $e = $ecl[$i] ?? null;
    if (!$e) break;
    check("eclipse {$w['date']} date", as_jd_format($e['jd'], 'Y-m-d'), $w['date']);
    check("eclipse {$w['date']} kind", $e['kind'], $w['kind']);
    check("eclipse {$w['date']} type", $e['type'], $w['type']);
    if ($verbose) printf("%s %s %s gamma %.4f u %.4f\n", as_jd_format($e['jd']), $e['kind'], $e['type'], $e['gamma'], $e['u']);
}
// Meeus example 54.a: the 1993 May 21 partial solar eclipse, gamma +1.1348, u 0.0097.
$m93 = as_mn_eclipse_at(-82.0);
ok('Meeus 1993-05-21 found', $m93 !== null);
if ($m93) {
    check('Meeus 1993-05-21 type', $m93['type'], 'partial');
    ok('Meeus 1993-05-21 gamma', abs($m93['gamma'] - 1.1348) < 0.0005);
    ok('Meeus 1993-05-21 u', abs($m93['u'] - 0.0097) < 0.0005);
    check('Meeus 1993-05-21 date', as_jd_format($m93['jd'], 'Y-m-d'), '1993-05-21');
}

/* ---- 3. sunrise and sunset (NOAA Solar Calculator, local time) ---- */
$noaa = [
    ['Chicago', 41.85, -87.65, 'America/Chicago', ['2025-01-01' => ['07:18', '16:31'], '2025-03-20' => ['06:53', '19:03'],
        '2025-06-21' => ['05:16', '20:29'], '2025-09-22' => ['06:38', '18:47'], '2025-12-21' => ['07:15', '16:23']]],
    ['London', 51.5074, -0.1278, 'Europe/London', ['2025-01-01' => ['08:06', '16:02'], '2025-03-20' => ['06:03', '18:14'],
        '2025-06-21' => ['04:43', '21:22'], '2025-09-22' => ['06:47', '18:58'], '2025-12-21' => ['08:04', '15:54']]],
    ['Sydney', -33.8688, 151.2093, 'Australia/Sydney', ['2025-01-01' => ['05:48', '20:09'], '2025-03-20' => ['06:58', '19:07'],
        '2025-06-21' => ['07:00', '16:54'], '2025-09-22' => ['05:45', '17:51'], '2025-12-21' => ['05:41', '20:06']]],
];
$toMin = fn(string $hm) => (int) substr($hm, 0, 2) * 60 + (int) substr($hm, 3, 2);
foreach ($noaa as [$city, $lat, $lon, $tz, $days]) {
    foreach ($days as $d => [$rise, $set]) {
        $e = as_mn_sun_events($d, $lat, $lon, $tz);
        check("$city $d state", $e['state'], 'normal');
        $gr = as_mn_fmt($e['rise'], $tz, 'H:i');
        $gs = as_mn_fmt($e['set'], $tz, 'H:i');
        ok("$city $d sunrise $gr vs NOAA $rise", abs($toMin($gr) - $toMin($rise)) <= 1);
        ok("$city $d sunset $gs vs NOAA $set", abs($toMin($gs) - $toMin($set)) <= 1);
        if ($verbose) echo "$city $d rise $gr ($rise) set $gs ($set)\n";
    }
}
// Polar: Tromsø (69.65 N) has polar night at the December solstice and midnight sun in June.
check('Tromso Dec 21 polar night', as_mn_sun_events('2025-12-21', 69.65, 18.96, 'Europe/Oslo')['state'], 'polar_night');
check('Tromso Jun 21 polar day', as_mn_sun_events('2025-06-21', 69.65, 18.96, 'Europe/Oslo')['state'], 'polar_day');
$e = as_mn_sun_events('2025-03-20', 69.65, 18.96, 'Europe/Oslo');
check('Tromso equinox normal', $e['state'], 'normal');
ok('Tromso equinox day near 12 h', abs(($e['set'] - $e['rise']) * 24 - 12.3) < 0.4);
$eq = as_mn_sun_events('2025-03-20', 0.0, 0.0, 'UTC');
ok('equator equinox: sunrise near 06:04 UTC', abs(($eq['rise'] - jd('2025-03-20 06:04')) * 1440) < 3);

/* ---- 4. planetary hours ---- */
$ph = as_mn_planetary_hours('2025-06-21', 41.85, -87.65, 'America/Chicago'); // a Saturday
check('Saturday ruler', $ph['day_ruler'], 'saturn');
check('method', $ph['method'], 'unequal');
check('24 hours', count($ph['hours']), 24);
check('first hour is the day ruler', $ph['hours'][0]['ruler'], 'saturn');
check('second hour Jupiter (Chaldean order)', $ph['hours'][1]['ruler'], 'jupiter');
check('first night hour', $ph['hours'][12]['ruler'], 'mercury');
check('hour 1 starts at sunrise', $ph['hours'][0]['start'], $ph['sunrise']);
check('hour 13 starts at sunset', $ph['hours'][12]['start'], $ph['sunset']);
check('hour 24 ends at next sunrise', $ph['hours'][23]['end'], $ph['next_sunrise']);
$contig = true;
for ($i = 1; $i < 24; $i++) if (abs($ph['hours'][$i]['start'] - $ph['hours'][$i - 1]['end']) > 1e-9) $contig = false;
ok('hours are contiguous', $contig);
ok('June day hours longer than night hours', $ph['day_hour_min'] > 70 && $ph['night_hour_min'] < 50);
// The hour after the 24th continues the order into the next day's ruler (Sunday: the Sun).
$after = AS_MN_CHALDEAN[(array_search('mars', AS_MN_CHALDEAN, true) + 1) % 7];
check('24th hour Mars', $ph['hours'][23]['ruler'], 'mars');
check('order continues to Sunday\'s Sun', $after, as_mn_planetary_hours('2025-06-22', 41.85, -87.65, 'America/Chicago')['hours'][0]['ruler']);
foreach (['2025-06-22' => 'sun', '2025-06-23' => 'moon', '2025-06-24' => 'mars', '2025-06-25' => 'mercury', '2025-06-26' => 'jupiter', '2025-06-27' => 'venus'] as $d => $r) {
    check("day ruler $d", as_mn_planetary_hours($d, 41.85, -87.65, 'America/Chicago')['day_ruler'], $r);
}
$pol = as_mn_planetary_hours('2025-12-21', 69.65, 18.96, 'Europe/Oslo');
check('polar night falls back to equal hours', $pol['method'], 'equal');
ok('equal hours are 60 minutes', abs($pol['day_hour_min'] - 60) < 1e-6 && abs($pol['night_hour_min'] - 60) < 1e-6);
check('polar fallback keeps the ruler', $pol['hours'][0]['ruler'], 'sun');
check('midnight sun falls back too', as_mn_planetary_hours('2025-06-21', 69.65, 18.96, 'Europe/Oslo')['method'], 'equal');
// Before sunrise the hour belongs to the previous planetary day.
$early = (new DateTimeImmutable('2025-06-22 03:00', new DateTimeZone('America/Chicago')))->getTimestamp();
$at = as_mn_hour_at($early, 41.85, -87.65, 'America/Chicago');
check('3 am Sunday is still Saturday\'s night', $at['day']['date'], '2025-06-21');
ok('3 am hour found', $at['hour'] !== null && !$at['hour']['day']);

/* ---- 5. ingresses and void of course ---- */
$a = jd('2025-01-01 00:00');
$b = jd('2025-03-01 00:00');
$ing = as_mn_ingresses($a, $b);
ok('about 13 ingresses a month', count($ing) >= 25 && count($ing) <= 28);
$seq = true; $exactIng = true;
foreach ($ing as $i => $x) {
    if ($i && $x['sign'] !== ($ing[$i - 1]['sign'] + 1) % 12) $seq = false;
    if (abs(as_e_wrap180(as_e_lon_ut('moon', $x['jd']) - 30 * $x['sign'])) > 1 / 3600) $exactIng = false;
}
ok('ingresses step through the signs in order', $seq);
ok('Moon is on the sign boundary at each ingress (within 1")', $exactIng);
$voc = as_mn_voc($a, $b);
$ingJd = array_map(fn($x) => $x['jd'], as_mn_ingresses($a - 4, $b + 4));
$vocOk = true; $aspOk = true;
foreach ($voc as $v) {
    if (!($v['start'] <= $v['end']) || min(array_map(fn($j) => abs($j - $v['end']), $ingJd)) > 1e-5) $vocOk = false;
    if ($v['last']) {
        $sep = as_e_norm(as_e_lon_ut('moon', $v['start']) - as_e_lon_ut($v['last']['planet'], $v['start']));
        $best = min(array_map(fn($ang) => abs(as_e_wrap180($sep - $ang)), array_keys(AS_MN_ASPECT_ANGLES)));
        if ($best > 2 / 3600) $aspOk = false;
    }
}
ok('void periods end at an ingress', $vocOk);
ok('void periods start at an exact aspect (within 2")', $aspOk);
check('one void period per sign', count($voc), count($ing));
$vocM = as_mn_voc($a, $b, true);
$later = true;
foreach ($vocM as $i => $v) if (isset($voc[$i]) && $v['start'] < $voc[$i]['start'] - 1e-9) $later = false;
ok('modern rule never starts a void period earlier', $later);

/* ---- 6. day data and names ---- */
$full = as_mn_moon_at(jd('2025-03-14 06:55'));
ok('Full Moon illumination > 99%', $full['illumination'] > 0.99);
check('Full Moon phase key', $full['phase'], 'full');
check('2025-03-14 Full Moon in Virgo', $full['sign_name'], 'Virgo');
$new = as_mn_moon_at(jd('2025-03-29 10:58'));
ok('New Moon illumination < 1%', $new['illumination'] < 0.01);
$fq = as_mn_moon_at(jd('2025-04-05 02:15'));
ok('First Quarter about half lit', abs($fq['illumination'] - 0.5) < 0.02);
check('First Quarter phase key', $fq['phase'], 'first_quarter');
check('2024-09-18 Harvest', as_mn_full_moon_name(jd('2024-09-18 02:34'), 'America/New_York')['name'], 'Harvest Moon');
check('2024-10-17 Hunter', as_mn_full_moon_name(jd('2024-10-17 11:26'), 'America/New_York')['name'], "Hunter's Moon");
check('2025-09-07 Corn', as_mn_full_moon_name(jd('2025-09-07 18:09'), 'America/New_York')['name'], 'Corn Moon');
check('2025-10-07 Harvest', as_mn_full_moon_name(jd('2025-10-07 03:48'), 'America/New_York')['name'], 'Harvest Moon');
check('2025-11-05 Hunter', as_mn_full_moon_name(jd('2025-11-05 13:19'), 'America/New_York')['name'], "Hunter's Moon");
check('2025-01-13 Wolf', as_mn_full_moon_name(jd('2025-01-13 22:27'), 'America/New_York')['name'], 'Wolf Moon');
check('2026-05-31 Blue Moon', as_mn_full_moon_name(jd('2026-05-31 08:45'), 'America/New_York')['blue'], true);
check('2026-05-01 not blue', as_mn_full_moon_name(jd('2026-05-01 17:23'), 'America/New_York')['blue'], false);
check('2023-08-31 Blue Moon', as_mn_full_moon_name(jd('2023-08-31 01:36'), 'America/New_York')['blue'], true);
check('local-noon day', as_mn_day('2025-03-14', 'America/Chicago')['phase'], 'full');

/* ---- 7. drawing and text ---- */
$svg = as_mn_disc_svg(0.5, true, 40);
ok('disc is SVG', str_starts_with($svg, '<svg') && str_ends_with($svg, '</svg>'));
ok('quarter terminator is a straight line (rx 0)', str_contains($svg, 'A0 50'));
ok('full disc has no path', !str_contains(as_mn_disc_svg(1.0, true), '<path'));
ok('new disc has no lit part', !str_contains(as_mn_disc_svg(0.0, true), '#f8f1dc'));
ok('waxing crescent lit limb on the right', str_contains(as_mn_disc_svg(0.2, true), ' 0 0 1 50 100'));
ok('southern hemisphere mirrors', str_contains(as_mn_disc_svg(0.2, true, 40, true), ' 0 0 0 50 100'));
$signs = as_mn_text('signs');
check('12 sign texts', count($signs), 12);
foreach ($signs as $i => $s) {
    ok("sign $i fields", isset($s['nature'], $s['favors'], $s['less'], $s['garden'], $s['fertility'], $s['body']));
    ok("sign $i fertility", in_array($s['fertility'], ['fruitful', 'productive', 'semi-fruitful', 'barren'], true));
}
check('fruitful signs', array_keys(array_filter($signs, fn($s) => $s['fertility'] === 'fruitful')), [3, 7, 11]);
check('8 phase texts', array_keys(as_mn_text('phases')), AS_MN_PHASE_KEYS);
check('7 planet texts', array_keys(as_mn_text('planets')), AS_MN_CHALDEAN);
$allText = json_encode([as_mn_text('signs'), as_mn_text('phases'), as_mn_text('planets')]);
ok('no em dashes in the text', !str_contains($allText, '\u2014'));

/* ---- 8. parameters ---- */
$pp = as_mn_params(['tz' => 'Not/AZone', 'lat' => '95', 'lon' => '10']);
check('bad zone becomes UTC', $pp['tz'], 'UTC');
check('bad latitude drops the place', $pp['has_loc'], false);
$pp = as_mn_params([], ['lat' => '47.6', 'lon' => '-122.3', 'place_label' => 'Seattle', 'timezone' => 'America/Los_Angeles']);
check('home fills place', [$pp['place'], $pp['tz'], $pp['from_home']], ['Seattle', 'America/Los_Angeles', true]);
check('home place is not copied into links', as_mn_query($pp, ['d' => '2026-01-01']), 'd=2026-01-01&tz=America%2FLos_Angeles');
check('date range', [as_mn_valid_date('1899-12-31'), as_mn_valid_date('2025-02-29'), as_mn_valid_date('2025-02-28')], [null, null, '2025-02-28']);

/* ---- 9. database (rolled back) ---- */
if ($withDb) {
    $db = getDB();
    $db->beginTransaction();
    try {
        $db->prepare("INSERT INTO users (email, password_hash, name) VALUES (?, 'x', 'Moon Test')")->execute(['moon-test-' . bin2hex(random_bytes(4)) . '@example.invalid']);
        $uid = (int) $db->lastInsertId();
        $id = as_mn_journal_save($uid, '2025-03-14', 'America/Chicago', 4, 'Bright night');
        ok('journal saved', $id > 0);
        $row = as_mn_journal_get($uid, '2025-03-14');
        check('journal phase stored', $row['phase'], 'full');
        check('journal sign stored', (int) $row['moon_sign'], 5);
        check('same day replaces', as_mn_journal_save($uid, '2025-03-14', 'America/Chicago', 2, 'Changed'), $id);
        check('replaced mood', (int) as_mn_journal_get($uid, '2025-03-14')['mood'], 2);
        as_mn_journal_save($uid, '2025-03-29', 'America/Chicago', 5, '');
        as_mn_journal_save($uid, '2025-03-30', 'America/Chicago', null, 'No mood');
        $tr = as_mn_journal_trends($uid);
        check('trend full', [$tr['phase']['full']['n'], $tr['phase']['full']['avg']], [1, 2.0]);
        check('trend new (Mar 29 and 30 are both within 22.5° of New)', $tr['phase']['new']['n'], 2);
        check('entry without mood counted', array_sum(array_column($tr['phase'], 'n')), 3);
        check('list', count(as_mn_journal_list($uid)), 3);
        check('other user cannot delete', as_mn_journal_delete($uid + 1000000, $id), false);
        check('delete', as_mn_journal_delete($uid, $id), true);
        $_SESSION['as_pending_moon'] = ['kind' => 'journal', 'd' => '2025-04-05', 'tz' => 'UTC', 'mood' => 3, 'note' => 'claimed'];
        check('claim journal', claimPendingMoon($uid), 'journal');
        check('claimed entry', as_mn_journal_get($uid, '2025-04-05')['note'], 'claimed');
        check('claim clears session', isset($_SESSION['as_pending_moon']), false);
        check('claim nothing', claimPendingMoon($uid), null);
        $_SESSION['as_pending_moon'] = ['kind' => 'home', 'lat' => 41.85, 'lon' => -87.65, 'tz' => 'America/Chicago', 'place' => 'Chicago'];
        check('claim home', claimPendingMoon($uid), 'home');
        check('home saved', as_mn_home($uid)['place_label'], 'Chicago');
        as_mn_home_save($uid, 'Tromso', 69.65, 18.96, 'Europe/Oslo');
        check('home replaced', as_mn_home($uid)['timezone'], 'Europe/Oslo');
        as_mn_home_clear($uid);
        check('home cleared', as_mn_home($uid), null);
        $_SESSION['as_pending_moon'] = ['kind' => 'journal', 'd' => 'nope'];
        check('claim bad date', claimPendingMoon($uid), null);
    } finally {
        $db->rollBack();
    }
}

echo ($fails ? "FAILED: $fails" : 'OK') . " ($passes passed)" . ($withDb ? '' : ', database checks skipped (use --db)') . "\n";
exit($fails ? 1 : 0);
