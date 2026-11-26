<?php
/**
 * CLI test for includes/vedic.php (and the vd-* text files once present).
 *   php bin/test-vedic.php        exits 0 when every check passes, 1 otherwise
 *
 * References:
 *  - Swiss Ephemeris 2.10.03 (pyswisseph, Moshier mode, SE_SIDM_LAHIRI), the
 *    engine behind Jagannatha Hora, Astrodienst, and most free Jyotish
 *    calculators. Values were generated once and are written out below.
 *  - The Lahiri definition itself: 23°15'00.658" (true) on 1956 March 21.0.
 *  - Two charts published by AstroSage (Lahiri), copied from
 *    astrosage.com/celebrity-horoscope/{indira-gandhi,narendra-modi}-birth-chart.asp
 *    on 2026-11-25, with their published Vimshottari tables.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/vedic.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got, JSON_UNESCAPED_UNICODE) . ', want ' . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}
function near(string $label, float $got, float $want, float $tolArcsec): void {
    $d = abs(as_e_wrap180($got - $want)) * 3600;
    if ($d <= $tolArcsec) { check($label, true, true); return; }
    check($label, sprintf('%.5f (off %.1f")', $got, $d), sprintf('%.5f within %.0f"', $want, $tolArcsec));
}
function utc(string $s): DateTimeImmutable { return new DateTimeImmutable($s, new DateTimeZone('UTC')); }

/* ---- 1. Ayanamsa ---- */
// Swiss Ephemeris true Lahiri (swe_get_ayanamsa_ex_ut) at 0h UT.
$ayan = [
    '1900-01-01' => 22.465373, '1950-01-01' => 23.157808, '1956-03-21' => 23.250221,
    '2000-01-01' => 23.853203, '2025-01-01' => 24.206398, '2050-01-01' => 24.559827, '2100-01-01' => 25.255182,
];
foreach ($ayan as $d => $want) {
    near("ayanamsa true $d", as_vd_ayanamsa(as_julian_day(utc("$d 00:00"))), $want, 1.0);
}
// Swiss mean Lahiri (swe_get_ayanamsa_ut).
foreach (['1900-01-01' => 22.460531, '2000-01-01' => 23.857073, '2100-01-01' => 25.254268] as $d => $want) {
    near("ayanamsa mean $d", as_vd_ayanamsa_mean(as_julian_day(utc("$d 00:00"))), $want, 1.0);
}
// The definition: 23°15'00.658" true on 1956 March 21.0 (TT; 0h UT is 31 s earlier, a 0.04" difference).
near('Lahiri definition 1956-03-21', as_vd_ayanamsa(as_julian_day(utc('1956-03-21 00:00'))), 23 + 15 / 60 + 0.658 / 3600, 0.5);
check('2000-01-01 true prints 23°51\'11"', as_vd_dms(as_vd_ayanamsa(as_julian_day(utc('2000-01-01 00:00')))), "23°51'11\"");

/* ---- 2. Charts against the Swiss Ephemeris ---- */
// [UTC, lat, lon, true ayanamsa, sidereal longitudes]
$swiss = [
    ['1917-11-19 17:41', 25.95, 81.83333333333333, 22.714681, ['sun' => 214.12518, 'moon' => 275.58805, 'mars' => 136.37493, 'mercury' => 223.22942, 'jupiter' => 45.00187, 'venus' => 261.00539, 'saturn' => 111.78741, 'rahu' => 250.56548, 'true_rahu' => 249.2045, 'lagna' => 117.50123]],
    ['1950-09-17 05:30', 23.616666666666667, 72.46666666666667, 23.168744, ['sun' => 150.59174, 'moon' => 218.80793, 'mars' => 210.92974, 'mercury' => 150.7847, 'jupiter' => 306.59481, 'venus' => 135.68727, 'saturn' => 149.65139, 'rahu' => 335.2174, 'true_rahu' => 335.21009, 'lagna' => 211.16146]],
    ['1985-03-04 09:15', 40.71278, -74.00597, 23.64654, ['sun' => 320.10077, 'moon' => 103.21407, 'mars' => 358.44001, 'mercury' => 331.54657, 'jupiter' => 282.02619, 'venus' => 356.97814, 'saturn' => 214.47111, 'rahu' => 28.19827, 'true_rahu' => 27.09868, 'lagna' => 271.87534]],
    ['2001-07-21 22:40', -33.86785, 151.20732, 23.874387, ['sun' => 95.33874, 'moon' => 111.16665, 'mars' => 231.2621, 'mercury' => 79.50846, 'jupiter' => 68.08817, 'venus' => 54.10847, 'saturn' => 47.37792, 'rahu' => 71.1174, 'true_rahu' => 72.38961, 'lagna' => 127.61083]],
    ['1969-07-20 20:17', 28.6139, 77.209, 23.4325, ['sun' => 94.47825, 'moon' => 164.4414, 'mars' => 219.34075, 'mercury' => 92.41042, 'jupiter' => 157.31374, 'venus' => 51.60493, 'saturn' => 14.6655, 'rahu' => 330.54646, 'true_rahu' => 329.04348, 'lagna' => 40.50836]],
    ['2024-12-31 23:59', 51.5074, -0.1278, 24.206398, ['sun' => 256.6065, 'moon' => 269.69759, 'mars' => 97.71169, 'mercury' => 235.66269, 'jupiter' => 49.00923, 'venus' => 303.50496, 'saturn' => 320.31766, 'rahu' => 337.29102, 'true_rahu' => 336.66828, 'lagna' => 163.21278]],
    ['2090-06-01 06:00', 64.1355, -21.8954, 25.119836, ['sun' => 46.1689, 'moon' => 83.67953, 'mars' => 22.092, 'mercury' => 33.94502, 'jupiter' => 230.32466, 'venus' => 84.91341, 'saturn' => 49.1854, 'rahu' => 151.19393, 'true_rahu' => 151.65082, 'lagna' => 80.58367]],
];
foreach ($swiss as [$when, $lat, $lon, $ay, $ref]) {
    $c = as_vd_chart(utc($when), $lat, $lon);
    $ct = as_vd_chart(utc($when), $lat, $lon, 'true');
    near("$when ayanamsa", $c['ayanamsa'], $ay, 1.0);
    // Swiss extrapolates Delta T past 2026 while ephemeris.php holds it (docs/EPHEMERIS.md),
    // which moves the Moon about half an arcsecond per second of difference.
    $late = (int) substr($when, 0, 4) > 2026;
    foreach (AS_VD_GRAHAS as $g) {
        if ($g === 'ketu') continue;
        $tol = $g === 'moon' ? ($late ? 120.0 : 30.0) : 30.0;
        near("$when $g", $c['grahas'][$g]['lon'], $ref[$g], $tol);
    }
    near("$when ketu = rahu + 180", $c['grahas']['ketu']['lon'], $ref['rahu'] + 180, 30.0);
    near("$when true rahu", $ct['grahas']['rahu']['lon'], $ref['true_rahu'], 60.0);
    near("$when lagna", $c['lagna']['lon'], $ref['lagna'], $late ? 60.0 : 30.0);
}

/* ---- 3. Published AstroSage charts ---- */
// Rashi index, degree in sign (d, m, s), nakshatra number, pada.
$published = [
    'Indira Gandhi' => ['utc' => '1917-11-19 17:41', 'lat' => 25 + 57 / 60, 'lon' => 81 + 50 / 60, 'tz' => 'Asia/Kolkata', 'rows' => [
        'lagna' => [3, 27, 29, 48, 9, 4], 'sun' => [7, 4, 7, 59, 17, 1], 'moon' => [9, 5, 35, 20, 21, 3],
        'mars' => [4, 16, 23, 6, 11, 1], 'mercury' => [7, 13, 14, 36, 17, 3], 'jupiter' => [1, 14, 58, 3, 4, 2],
        'venus' => [8, 21, 0, 39, 20, 3], 'saturn' => [3, 21, 53, 28, 9, 2], 'rahu' => [8, 10, 33, 52, 19, 4], 'ketu' => [2, 10, 33, 52, 6, 2]],
        'balance' => ['sun', [1, 11, 25]],
        'mahas' => ['moon' => '1919-11-14', 'mars' => '1929-11-14', 'rahu' => '1936-11-14', 'jupiter' => '1954-11-14', 'saturn' => '1970-11-14', 'mercury' => '1989-11-14']],
    'Narendra Modi' => ['utc' => '1950-09-17 05:30', 'lat' => 23 + 37 / 60, 'lon' => 72 + 28 / 60, 'tz' => 'Asia/Kolkata', 'rows' => [
        'lagna' => [7, 1, 9, 24, 16, 4], 'sun' => [5, 0, 35, 47, 12, 2], 'moon' => [7, 8, 48, 22, 17, 2],
        'mars' => [7, 0, 56, 47, 16, 4], 'mercury' => [5, 0, 46, 46, 12, 2], 'jupiter' => [10, 6, 36, 36, 23, 4],
        'venus' => [4, 15, 41, 47, 11, 1], 'saturn' => [4, 29, 39, 13, 12, 1], 'rahu' => [11, 5, 12, 55, 26, 1], 'ketu' => [5, 5, 12, 55, 12, 3]],
        'balance' => ['saturn', [11, 2, 12]],
        'mahas' => ['mercury' => '1961-11-30', 'ketu' => '1978-11-30', 'venus' => '1985-11-30', 'sun' => '2005-11-30', 'moon' => '2011-11-30', 'mars' => '2021-11-30']],
];
foreach ($published as $who => $pub) {
    $c = as_vd_chart(utc($pub['utc']), $pub['lat'], $pub['lon']);
    foreach ($pub['rows'] as $g => [$r, $d, $m, $s, $nak, $pada]) {
        $e = $g === 'lagna' ? $c['lagna'] : $c['grahas'][$g];
        check("$who $g rashi", $e['rashi'], $r);
        check("$who $g nakshatra", $e['nakshatra'], $nak);
        check("$who $g pada", $e['pada'], $pada);
        // AstroSage's degrees agree with the Swiss Ephemeris to about 2'; its Jupiter for
        // Indira Gandhi is 2'04" off, so the tolerance is 3'. AstroSage prints Indira Gandhi's Saturn at 21°53'; the Swiss Ephemeris and PanchangBodh
        // (21.79°) both put it at 21°47', so that one row is held to the Swiss value above instead.
        if (!($who === 'Indira Gandhi' && $g === 'saturn')) {
            near("$who $g degree", $e['degree'], $d + $m / 60 + $s / 3600, 180.0);
        }
    }
    $b = as_vd_dasha_balance($c['grahas']['moon']['lon']);
    check("$who balance lord", $b['lord'], $pub['balance'][0]);
    [$y, $mo, $dd] = as_vd_ymd($b['balance']);
    [$py, $pm, $pd] = $pub['balance'][1];
    check("$who balance within 2 days", abs(($y * 360 + $mo * 30 + $dd) - ($py * 360 + $pm * 30 + $pd)) <= 2, true);
    $tz = new DateTimeZone($pub['tz']);
    foreach (as_vd_dashas($c['jd'], $c['grahas']['moon']['lon']) as $mh) {
        if (!isset($pub['mahas'][$mh['lord']])) continue;
        $got = as_jd_to_datetime($mh['start'])->setTimezone($tz);
        $days = abs(($got->getTimestamp() - (new DateTimeImmutable($pub['mahas'][$mh['lord']], $tz))->getTimestamp()) / 86400);
        check("$who {$mh['lord']} maha start within 2 days of {$pub['mahas'][$mh['lord']]}", $days <= 2, true);
    }
}

/* ---- 4. Nakshatra and navamsa boundaries ---- */
$span = 40 / 3;
check('0° Ashwini 1', [as_vd_nakshatra_of(0.0)['index'], as_vd_nakshatra_of(0.0)['pada']], [1, 1]);
check('3°19\'59" Ashwini 1', as_vd_nakshatra_of(10 / 3 - 1 / 3600)['pada'], 1);
check('3°20\' Ashwini 2', as_vd_nakshatra_of(10 / 3)['pada'], 2);
check('13°19\'59" Ashwini 4', [as_vd_nakshatra_of($span - 1 / 3600)['index'], as_vd_nakshatra_of($span - 1 / 3600)['pada']], [1, 4]);
check('13°20\' Bharani 1', [as_vd_nakshatra_of($span)['index'], as_vd_nakshatra_of($span)['pada']], [2, 1]);
check('Chitra midpoint is 180° (Chitrapaksha: Spica at 0° Libra sidereal)', [as_vd_nakshatra_of(180.0 - 1e-6)['index'], as_vd_nakshatra_of(180.0)['index']], [14, 14]);
check('180° is Chitra pada 3', as_vd_nakshatra_of(180.0)['pada'], 3);
check('359°59\'59" Revati 4', [as_vd_nakshatra_of(360 - 1 / 3600)['index'], as_vd_nakshatra_of(360 - 1 / 3600)['pada']], [27, 4]);
for ($k = 1; $k <= 27; $k++) {
    check("start of nakshatra $k", as_vd_nakshatra_of(($k - 1) * $span + 1e-7)['index'], $k);
}
check('27 nakshatras with lords in Vimshottari order', array_map(fn($n) => $n['lord'], array_values(AS_VD_NAKSHATRAS)), array_merge(AS_VD_DASHA_ORDER, AS_VD_DASHA_ORDER, AS_VD_DASHA_ORDER));
// Navamsa: movable signs start from themselves, fixed from the 9th, dual from the 5th.
foreach ([[0, 0], [30, 9], [60, 6], [90, 3], [120, 0], [150, 9], [359.9, 11], [3.33, 0], [3.34, 1], [26.7, 8]] as [$lon, $want]) {
    check("navamsa of $lon", as_vd_navamsa_of((float) $lon), $want);
}
check('vargottama: 28° Mesha is Dhanu navamsa', as_vd_navamsa_of(28.0), 8);
check('whole-sign house', [as_vd_house_from(3, 3), as_vd_house_from(2, 3), as_vd_house_from(0, 9)], [1, 12, 4]);

/* ---- 5. Vimshottari math ---- */
check('years total 120', array_sum(AS_VD_DASHA_YEARS), 120);
$b = as_vd_dasha_balance(0.0);
check('Moon at 0° Ashwini: all 7 years of Ketu', [$b['lord'], round($b['balance'], 9)], ['ketu', 7.0]);
$b = as_vd_dasha_balance($span * 1.5);
check('Moon halfway through Bharani: 10 of 20 Venus years', [$b['lord'], round($b['balance'], 9)], ['venus', 10.0]);
$b = as_vd_dasha_balance($span * 26 + $span * 0.75);
check('Moon three quarters through Revati: 4.25 Mercury years', [$b['lord'], round($b['balance'], 9)], ['mercury', 4.25]);
check('ymd 4.25 = 4y 3m 0d', as_vd_ymd(4.25), [4, 3, 0]);
check('ymd 1.9876 (Indira) = 1y 11m 25d', as_vd_ymd(1 + 11 / 12 + 25.5 / 360), [1, 11, 25]);
$jd0 = 2451545.0;
$ds = as_vd_dashas($jd0, $span * 1.5);
check('nine mahas', count($ds), 9);
check('first maha starts 10 Venus years before birth', round(($jd0 - $ds[0]['start']) / AS_VD_YEAR_DAYS, 9), 10.0);
check('mahas cover 120 years', round(($ds[8]['end'] - $ds[0]['start']) / AS_VD_YEAR_DAYS, 6), 120.0);
$contig = true;
$antarOk = true;
foreach ($ds as $i => $m) {
    if ($i > 0 && abs($m['start'] - $ds[$i - 1]['end']) > 1e-6) $contig = false;
    if ($m['antar'][0]['lord'] !== $m['lord'] || abs($m['antar'][8]['end'] - $m['end']) > 1e-6 || abs($m['antar'][0]['start'] - $m['start']) > 1e-6) $antarOk = false;
}
check('mahas are contiguous', $contig, true);
check('antars start with the maha lord and fill it exactly', $antarOk, true);
check('Venus-Venus antar is 3 years 4 months', as_vd_ymd(($ds[0]['antar'][0]['end'] - $ds[0]['antar'][0]['start']) / AS_VD_YEAR_DAYS), [3, 4, 0]);
check('Venus-Sun antar is 1 year', round(($ds[0]['antar'][1]['end'] - $ds[0]['antar'][1]['start']) / AS_VD_YEAR_DAYS, 9), 1.0);
check('Sun-Sun antar is 3 months 18 days', as_vd_ymd(($ds[1]['antar'][0]['end'] - $ds[1]['antar'][0]['start']) / AS_VD_YEAR_DAYS), [0, 3, 18]);
$cur = as_vd_current_dasha($ds, $jd0);
check('current dasha at birth is the running Venus maha', $ds[$cur['maha']]['lord'], 'venus');
check('outside 120 years is null', as_vd_current_dasha($ds, $ds[8]['end'] + 1), null);

/* ---- 6. Dignities ---- */
$dg = fn(string $g, float $lon) => as_vd_dignity($g, $lon)['key'];
check('Sun 10° Mesha exalted, deepest', as_vd_dignity('sun', 10.0), ['key' => 'exalted', 'label' => 'Exalted', 'exact' => true]);
check('Sun Tula debilitated', $dg('sun', 190.0), 'debilitated');
check('Sun 15° Simha moolatrikona', $dg('sun', 135.0), 'moolatrikona');
check('Sun 25° Simha own', $dg('sun', 145.0), 'own');
check('Moon 2° Vrishabha exalted', $dg('moon', 32.0), 'exalted');
check('Moon 10° Vrishabha moolatrikona', $dg('moon', 40.0), 'moolatrikona');
check('Moon Karka own', $dg('moon', 100.0), 'own');
check('Moon Vrishchika debilitated', $dg('moon', 220.0), 'debilitated');
check('Mercury 10° Kanya exalted', $dg('mercury', 160.0), 'exalted');
check('Mercury 17° Kanya moolatrikona', $dg('mercury', 167.0), 'moolatrikona');
check('Mercury 25° Kanya own', $dg('mercury', 175.0), 'own');
check('Mercury Meena debilitated', $dg('mercury', 340.0), 'debilitated');
check('Mars Makara exalted', $dg('mars', 298.0), 'exalted');
check('Mars Karka debilitated', $dg('mars', 100.0), 'debilitated');
check('Mars 20° Mesha own (past moolatrikona)', $dg('mars', 20.0), 'own');
check('Jupiter Karka exalted', $dg('jupiter', 95.0), 'exalted');
check('Jupiter Meena own', $dg('jupiter', 345.0), 'own');
check('Venus Meena exalted', $dg('venus', 357.0), 'exalted');
check('Venus Kanya debilitated', $dg('venus', 170.0), 'debilitated');
check('Saturn Tula exalted', $dg('saturn', 200.0), 'exalted');
check('Saturn Mesha debilitated', $dg('saturn', 10.0), 'debilitated');
check('Saturn 10° Kumbha moolatrikona', $dg('saturn', 310.0), 'moolatrikona');
check('Saturn Simha enemy', $dg('saturn', 130.0), 'enemy');
check('Jupiter Simha friend', $dg('jupiter', 130.0), 'friend');
check('Moon Mesha neutral', $dg('moon', 5.0), 'neutral');
check('nodes have no dignity', $dg('rahu', 50.0), 'node');

/* ---- 7. Yogas and Mangal dosha on a built chart ---- */
$fake = function (array $rashis, ?int $lagna): array {
    $g = [];
    foreach ($rashis as $k => $r) {
        $lon = $r * 30 + 10.0;
        $g[$k] = ['lon' => $lon, 'rashi' => $r, 'dignity' => as_vd_dignity($k, $lon), 'house' => $lagna === null ? null : as_vd_house_from($r, $lagna)];
    }
    return ['grahas' => $g, 'lagna' => $lagna === null ? null : ['rashi' => $lagna]];
};
$c = $fake(['sun' => 0, 'moon' => 3, 'mars' => 9, 'mercury' => 0, 'jupiter' => 0, 'venus' => 11, 'saturn' => 6, 'rahu' => 2, 'ketu' => 8], 0);
$keys = array_column(as_vd_yogas($c), 'key');
sort($keys);
// Jupiter 10th from the Moon; Sun+Mercury together; Mars exalted in 10; Venus exalted in 12 (not a kendra);
// Saturn exalted in 7; Jupiter in Mesha is neither own nor exalted.
check('yogas found', $keys, ['budhaditya', 'gajakesari', 'ruchaka', 'shasha']);
$c2 = $fake(['sun' => 0, 'moon' => 3, 'mars' => 9, 'mercury' => 1, 'jupiter' => 5, 'venus' => 11, 'saturn' => 6, 'rahu' => 2, 'ketu' => 8], null);
check('no Lagna: no Mahapurusha yogas, no Gajakesari (Jupiter 3rd from Moon)', as_vd_yogas($c2), []);
$m = as_vd_mangal($c);
check('Mangal: Mars 10th from Lagna, 7th from Moon, 11th from Venus', [$m['from'], $m['present']], [['lagna' => 10, 'moon' => 7, 'venus' => 11], ['lagna' => false, 'moon' => true, 'venus' => false]]);
check('Mangal: Mars exalted noted', $m['mars_own_or_exalted'], true);

/* ---- 8. Text files, when present ---- */
$dir = dirname(__DIR__) . '/includes/meanings/';
if (is_file($dir . 'vd-rashi.php')) {
    $t = require $dir . 'vd-rashi.php';
    foreach (array_merge(AS_VD_GRAHAS, ['lagna']) as $g) for ($r = 0; $r < 12; $r++) check("rashi text $g $r", trim((string) ($t[$g][$r] ?? '')) !== '', true);
    $t = require $dir . 'vd-bhava.php';
    for ($h = 1; $h <= 12; $h++) check("house $h named", trim((string) ($t['houses'][$h]['name'] ?? '')) !== '', true);
    foreach (AS_VD_GRAHAS as $g) for ($h = 1; $h <= 12; $h++) check("bhava text $g $h", trim((string) ($t[$g][$h] ?? '')) !== '', true);
    $t = require $dir . 'vd-nakshatra.php';
    for ($k = 1; $k <= 27; $k++) check("nakshatra text $k", trim((string) ($t[$k]['text'] ?? '')) !== '', true);
    $t = require $dir . 'vd-dasha.php';
    foreach (AS_VD_GRAHAS as $g) check("dasha text $g", trim((string) ($t[$g]['maha'] ?? '')) !== '' && trim((string) ($t[$g]['antar'] ?? '')) !== '', true);
} else {
    echo "note: includes/meanings/vd-*.php not found, text checks skipped\n";
}

echo ($fails ? "FAILED" : "OK") . ": $passes passed, $fails failed\n";
exit($fails ? 1 : 0);
