<?php
/**
 * Checks the ephemeris engine (includes/ephemeris.php) and geo helpers.
 * Usage: php bin/test-ephemeris.php [-v]     Exit code 0 = all pass.
 *
 * Reference positions: JPL Horizons API (DE441), fetched 2026-11-25 with
 * EPHEM_TYPE=OBSERVER, CENTER='500@399' (geocentre), TIME_TYPE=UT, QUANTITIES='31'
 * (observer ecliptic longitude/latitude of date, apparent), EXTRA_PREC=YES.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/ephemeris.php';
require dirname(__DIR__) . '/includes/geo.php';

$verbose = in_array('-v', $argv, true);
$fails = 0;
$utc = new DateTimeZone('UTC');
function check(bool $ok, string $msg): void { global $fails; if (!$ok) { $fails++; echo "FAIL  $msg\n"; } }
function dt(string $s): DateTimeImmutable { return new DateTimeImmutable($s, new DateTimeZone('UTC')); }

// date (UTC) => body => [ecliptic lon, ecliptic lat] (degrees)
$HORIZONS = [
  ['1900-01-01 00:00', ['sun'=>[280.1532941, 0.0000648], 'moon'=>[272.4162663, 1.1082671], 'mercury'=>[258.9977026, 1.1264220], 'venus'=>[306.3743725, -1.6830905], 'mars'=>[283.8676754, -0.9254021], 'jupiter'=>[241.1358830, 0.8142907], 'saturn'=>[267.7167387, 1.0076898], 'uranus'=>[250.1391591, 0.0634029], 'neptune'=>[85.2186599, -1.2996533], 'pluto'=>[75.2513936, -9.7769714]]],
  ['1910-06-15 06:00', ['sun'=>[83.2484804, 0.0000855], 'moon'=>[179.6501592, 4.4736522], 'mercury'=>[61.5820737, -3.9555313], 'venus'=>[43.1936814, -2.2382198], 'mars'=>[117.5738063, 1.2811632], 'jupiter'=>[184.8813757, 1.3771068], 'saturn'=>[33.1549870, -2.3250647], 'uranus'=>[294.4240762, -0.5120156], 'neptune'=>[108.0760108, -0.6438067], 'pluto'=>[86.3033176, -6.6467319]]],
  ['1923-03-03 12:30', ['sun'=>[341.9164539, 0.0000276], 'moon'=>[167.1984204, -0.3099871], 'mercury'=>[316.5090432, -1.1836916], 'venus'=>[296.9406402, 1.5954567], 'mars'=>[29.6395150, 0.2447092], 'jupiter'=>[228.9311487, 1.2448559], 'saturn'=>[199.2006359, 2.6931051], 'uranus'=>[343.4520305, -0.7358342], 'neptune'=>[136.1289116, 0.1917259], 'pluto'=>[99.1672809, -2.7730963]]],
  ['1934-09-20 18:00', ['sun'=>[177.0757763, 0.0001021], 'moon'=>[323.7155263, 1.2776686], 'mercury'=>[196.2069631, -0.6182513], 'venus'=>[161.8745099, 1.3418355], 'mars'=>[133.3293745, 1.1701514], 'jupiter'=>[205.7092216, 1.0548266], 'saturn'=>[322.5422687, -1.4738311], 'uranus'=>[30.6961809, -0.5667858], 'neptune'=>[162.6891858, 0.8901201], 'pluto'=>[115.7936114, 1.5542648]]],
  ['1947-12-07 03:15', ['sun'=>[254.1667574, 0.0001174], 'moon'=>[190.6829880, 3.5677027], 'mercury'=>[239.4193713, 0.9639931], 'venus'=>[278.0367288, -1.3423899], 'mars'=>[151.9128586, 2.5026881], 'jupiter'=>[249.6475236, 0.5707264], 'saturn'=>[142.6698017, 1.0480292], 'uranus'=>[84.5550926, 0.1448842], 'neptune'=>[192.5682212, 1.5098651], 'pluto'=>[134.8601050, 7.2197825]]],
  ['1955-05-25 21:00', ['sun'=>[63.8695424, -0.0000816], 'moon'=>[119.4822639, -2.8668829], 'mercury'=>[85.6768044, 1.7054578], 'venus'=>[37.6206819, -1.6221666], 'mars'=>[89.8954057, 1.0129586], 'jupiter'=>[116.6667696, 0.5082468], 'saturn'=>[226.6558034, 2.4985537], 'uranus'=>[114.8478032, 0.5145602], 'neptune'=>[205.9249545, 1.7670702], 'pluto'=>[144.3876866, 10.3133760]]],
  ['1962-11-11 09:45', ['sun'=>[228.5223371, -0.0001233], 'moon'=>[41.3291535, -4.9627827], 'mercury'=>[220.2546300, 0.9908335], 'venus'=>[230.8327473, -4.3900857], 'mars'=>[134.4189995, 1.8229431], 'jupiter'=>[333.1029433, -1.2619285], 'saturn'=>[305.6476888, -0.7508983], 'uranus'=>[154.8915925, 0.7455427], 'neptune'=>[223.4190996, 1.7164733], 'pluto'=>[161.8659870, 13.2293199]]],
  ['1971-08-01 00:00', ['sun'=>[128.1139783, -0.0002787], 'moon'=>[235.4172429, -5.1880709], 'mercury'=>[155.1531764, -1.6497410], 'venus'=>[120.7564219, 0.7947704], 'mars'=>[319.3493165, -6.6483421], 'jupiter'=>[236.6760425, 0.7729249], 'saturn'=>[64.4557878, -1.9456319], 'uranus'=>[190.2802740, 0.6585054], 'neptune'=>[240.3396788, 1.6808843], 'pluto'=>[177.7434638, 15.7716060]]],
  ['1980-02-29 15:20', ['sun'=>[340.1999945, 0.0000101], 'moon'=>[146.7442426, -0.2398476], 'mercury'=>[350.4905622, 3.4122003], 'venus'=>[23.0046634, 0.6818540], 'mars'=>[154.0390363, 4.3149663], 'jupiter'=>[154.6482475, 1.3158958], 'saturn'=>[174.6959814, 2.3902170], 'uranus'=>[235.5697259, 0.2852657], 'neptune'=>[262.5138233, 1.3659561], 'pluto'=>[201.4132323, 17.5679241]]],
  ['1988-10-17 07:00', ['sun'=>[204.1293381, -0.0001623], 'moon'=>[278.4395085, -4.6828351], 'mercury'=>[192.4478922, 0.2335014], 'venus'=>[164.8727906, 0.9921479], 'mars'=>[0.6677855, -3.1832194], 'jupiter'=>[65.2734782, -1.0500306], 'saturn'=>[267.7320749, 0.8466797], 'uranus'=>[267.7806546, -0.2141909], 'neptune'=>[277.6421949, 0.9360016], 'pluto'=>[221.7732328, 15.4475314]]],
  ['1990-06-15 19:30', ['sun'=>[84.4280072, 0.0001185], 'moon'=>[349.5511989, 3.4221863], 'mercury'=>[66.2291552, -1.6067922], 'venus'=>[49.1451244, -1.9402904], 'mars'=>[11.2659112, -1.9870320], 'jupiter'=>[105.9572012, 0.1860617], 'saturn'=>[294.0135550, 0.1161747], 'uranus'=>[278.1530198, -0.3238415], 'neptune'=>[283.7092335, 0.8762392], 'pluto'=>[225.3952000, 15.8517180]]],
  ['1995-04-04 23:59', ['sun'=>[14.7474913, -0.0000744], 'moon'=>[69.4565124, -2.9351640], 'mercury'=>[5.0173255, -1.8917932], 'venus'=>[339.3298697, -0.9809609], 'mars'=>[133.9073156, 2.9770683], 'jupiter'=>[255.3643676, 0.8244532], 'saturn'=>[348.6062835, -1.8039265], 'uranus'=>[300.0917769, -0.5230743], 'neptune'=>[295.4054269, 0.5496099], 'pluto'=>[240.3240882, 13.8640293]]],
  ['2000-01-01 12:00', ['sun'=>[280.3689092, 0.0002381], 'moon'=>[223.3237860, 5.1707422], 'mercury'=>[271.8892699, -0.9948190], 'venus'=>[241.5657794, 2.0663548], 'mars'=>[327.9632921, -1.0677752], 'jupiter'=>[25.2530685, -1.2621868], 'saturn'=>[40.3956366, -2.4448533], 'uranus'=>[314.8091680, -0.6583240], 'neptune'=>[303.1930007, 0.2350026], 'pluto'=>[251.4547644, 10.8552605]]],
  ['2006-07-22 04:30', ['sun'=>[119.2520448, 0.0001380], 'moon'=>[84.0895156, 5.0731122], 'mercury'=>[113.1168247, -4.8667129], 'venus'=>[93.7081229, -0.5735132], 'mars'=>[149.6274398, 1.1047579], 'jupiter'=>[219.3530536, 1.0599532], 'saturn'=>[132.7676427, 0.7887779], 'uranus'=>[344.3130758, -0.8008341], 'neptune'=>[318.9482014, -0.2049583], 'pluto'=>[264.5666995, 7.5606272]]],
  ['2013-12-09 16:00', ['sun'=>[257.7450759, 0.0000587], 'moon'=>[348.1678451, 3.9048465], 'mercury'=>[246.9971491, 0.2320983], 'venus'=>[296.1741736, -2.0138689], 'mars'=>[180.9253339, 1.9320393], 'jupiter'=>[108.8126420, 0.0696282], 'saturn'=>[228.1046965, 2.1312055], 'uranus'=>[8.6173242, -0.7000554], 'neptune'=>[332.7708819, -0.6758645], 'pluto'=>[280.4878328, 2.7848473]]],
  ['2021-05-26 11:11', ['sun'=>[65.4274634, 0.0001071], 'moon'=>[245.3989714, 0.4930937], 'mercury'=>[84.2481387, 1.0105113], 'venus'=>[81.3299695, 0.6817057], 'mars'=>[110.1083673, 1.3790873], 'jupiter'=>[331.1872897, -0.8487816], 'saturn'=>[313.5095982, -0.6395806], 'uranus'=>[42.1284129, -0.4033421], 'neptune'=>[352.9523834, -1.1044330], 'pluto'=>[296.6183817, -1.4751872]]],
  ['2030-03-15 02:00', ['sun'=>[354.5336624, -0.0001100], 'moon'=>[115.2056989, -2.8577260], 'mercury'=>[359.4471462, -1.0313551], 'venus'=>[308.0062854, 2.4742179], 'mars'=>[11.7615942, -0.4935915], 'jupiter'=>[237.6299534, 1.1454630], 'saturn'=>[50.7467700, -1.9959019], 'uranus'=>[74.7249759, 0.0467610], 'neptune'=>[10.1901428, -1.4618209], 'pluto'=>[311.3049051, -5.7691287]]],
  ['2042-08-30 20:00', ['sun'=>[157.5862776, -0.0001033], 'moon'=>[334.1077589, -3.6196155], 'mercury'=>[183.1126721, -3.3712496], 'venus'=>[201.3929865, -3.6158440], 'mars'=>[203.3607399, -0.0316500], 'jupiter'=>[234.7790863, 0.7393796], 'saturn'=>[212.5609480, 2.2896156], 'uranus'=>[134.6106013, 0.6324003], 'neptune'=>[40.2812054, -1.7910634], 'pluto'=>[328.5961342, -11.0139684]]],
  ['2055-01-12 13:00', ['sun'=>[292.2861906, -0.0001189], 'moon'=>[99.7258016, -3.3482827], 'mercury'=>[308.7843979, 0.6993020], 'venus'=>[314.4554725, -1.6068737], 'mars'=>[78.6647107, 3.2796839], 'jupiter'=>[264.9973050, 0.4003867], 'saturn'=>[352.3477910, -2.1206551], 'uranus'=>[194.6643565, 0.6922223], 'neptune'=>[64.8284448, -1.6523639], 'pluto'=>[343.9985003, -13.8195385]]],
  ['2067-06-28 08:30', ['sun'=>[96.7773677, 0.0000215], 'moon'=>[294.1010193, 2.9084034], 'mercury'=>[77.9515299, -4.2214843], 'venus'=>[87.5771465, -0.0687149], 'mars'=>[354.2871284, -3.3258899], 'jupiter'=>[278.0339663, 0.0961864], 'saturn'=>[156.4415899, 1.7478780], 'uranus'=>[247.1022964, 0.0809134], 'neptune'=>[94.0968258, -1.0628295], 'pluto'=>[1.1588304, -16.0563392]]],
  ['2079-11-14 22:00', ['sun'=>[232.6816228, 0.0001005], 'moon'=>[131.1364626, 4.9175926], 'mercury'=>[213.5746947, 2.3191296], 'venus'=>[190.0020955, 1.7077573], 'mars'=>[187.6701539, 1.2857642], 'jupiter'=>[285.0840951, -0.2550762], 'saturn'=>[299.0233472, -0.4127107], 'uranus'=>[298.3174287, -0.5506025], 'neptune'=>[123.2161061, -0.3476688], 'pluto'=>[12.4714773, -17.2501711]]],
  ['2088-04-01 05:00', ['sun'=>[12.4564145, -0.0002280], 'moon'=>[133.8820911, -5.1995007], 'mercury'=>[15.0504908, -0.7863427], 'venus'=>[0.4415845, -1.4723466], 'mars'=>[345.0049850, -1.1627880], 'jupiter'=>[194.2108109, 1.5888050], 'saturn'=>[42.4619513, -2.1204856], 'uranus'=>[336.0588741, -0.7324117], 'neptune'=>[138.3397327, 0.2226229], 'pluto'=>[21.7107373, -16.7961976]]],
  ['2099-12-31 18:00', ['sun'=>[280.3494728, 0.0000974], 'moon'=>[153.9103758, 1.3921923], 'mercury'=>[287.6001651, -2.1066708], 'venus'=>[319.7697630, -1.8578920], 'mars'=>[29.4238661, 0.9468927], 'jupiter'=>[201.1796617, 1.2756890], 'saturn'=>[205.6171156, 2.4211899], 'uranus'=>[17.7401962, -0.6296219], 'neptune'=>[167.2923015, 0.9637141], 'pluto'=>[32.4043924, -16.9226472]]],
];

// ---------------------------------------------------------------- positions
echo "Positions vs JPL Horizons (" . count($HORIZONS) . " dates, 1900-2099), tolerance 60\":\n";
$max = [];
foreach ($HORIZONS as [$d, $bodies]) {
    $jd = as_julian_day(dt($d));
    foreach ($bodies as $b => [$lon, $lat]) {
        $p = as_body_position($b, $jd);
        $e = abs(as_e_wrap180($p['lon'] - $lon)) * 3600;
        $el = abs($p['lat'] - $lat) * 3600;
        if ($e > ($max[$b]['lon'] ?? -1)) $max[$b]['lon'] = $e;
        $max[$b]['when'] ??= $d;
        if ($e >= $max[$b]['lon']) $max[$b]['when'] = $d;
        $max[$b]['lat'] = max($max[$b]['lat'] ?? 0, $el);
        check($e < 60, sprintf('%s %s lon off by %.1f"', $b, $d, $e));
        check($el < 60, sprintf('%s %s lat off by %.1f"', $b, $d, $el));
    }
}
foreach ($max as $b => $m) printf("  %-8s max lon error %5.2f\" (%s), max lat error %5.2f\"\n", $b, $m['lon'], $m['when'], $m['lat']);

// ---------------------------------------------------------------- houses
echo "Houses:\n";
// 1. Raphael's Tables of Houses, London (51N32), sidereal time 0h: 10 Ari 0, 11 Tau 9, 12 Gem 22, Asc Can 26°36', 2 Leo 12, 3 Vir 3.
$e = 23.45; $l = 51 + 32 / 60;
check(abs(as_e_wrap180(as_e_asc(0, $e, $l) - (90 + 26 + 36 / 60))) < 0.02, 'Raphael London Asc');
foreach ([11 => 39, 12 => 82, 2 => 132, 3 => 153] as $n => $want) {
    check(abs(as_e_wrap180(as_e_placidus_cusp($n, 0, $e, $l) - $want)) < 1.0, "Raphael London Placidus cusp $n");
}
// 2. Albert Einstein, 1879-03-14 11:30 LMT Ulm (48N24, 10E00) = 10:50 UT. Astro-Databank (AA): Asc 11°38' Cancer, MC 12°50' Pisces, Sun 23°30' Pisces, Moon 14°31' Sagittarius.
$c = as_chart(dt('1879-03-14 10:50'), 48.4, 10.0);
foreach (['asc' => 90 + 11 + 38 / 60, 'mc' => 330 + 12 + 50 / 60] as $k => $want) {
    $err = abs(as_e_wrap180($c['angles'][$k] - $want)) * 60;
    check($err < 2, "Einstein $k off by $err'");
    printf("  Einstein %s %s %s (published %s), error %.1f'\n", $k, as_sign($c['angles'][$k])['sign'], as_sign($c['angles'][$k])['dms'], as_sign($want)['dms'], $err);
}
check($c['bodies']['sun']['dms'] === "23°30'" && $c['bodies']['moon']['dms'] === "14°31'", 'Einstein Sun/Moon');

// 3. Independent geometry for three charts: the Asc must sit on the eastern horizon,
// the MC on the upper meridian, and each Placidus cusp must satisfy its semi-arc
// condition, solved here by bisection rather than the engine's fixed-point iteration.
function horizon(float $lon, float $jd, float $lat, float $geoLon): array {
    $eps = as_obliquity($jd) * AS_E_D2R;
    $l = $lon * AS_E_D2R;
    $ra = atan2(sin($l) * cos($eps), cos($l));
    $dec = asin(sin($eps) * sin($l));
    $H = (as_sidereal_time($jd) + $geoLon) * AS_E_D2R - $ra;
    $f = $lat * AS_E_D2R;
    $alt = asin(sin($f) * sin($dec) + cos($f) * cos($dec) * cos($H));
    $az = atan2(sin($H), cos($H) * sin($f) - tan($dec) * cos($f)); // from south, westward
    return [$alt / AS_E_D2R, as_e_norm($az / AS_E_D2R + 180), as_e_wrap180($H / AS_E_D2R)];
}
function placidus_bisect(int $n, float $ramc, float $eps, float $lat): float {
    // g(lon) = (RA(lon) - RAMC) - target(DSA(lon)); search the quadrant the cusp lives in
    $g = function (float $lon) use ($n, $ramc, $eps, $lat) {
        $l = $lon * AS_E_D2R; $e = $eps * AS_E_D2R;
        $ra = as_e_norm(atan2(sin($l) * cos($e), cos($l)) / AS_E_D2R);
        $dec = asin(sin($e) * sin($l));
        $dsa = acos(-tan($lat * AS_E_D2R) * tan($dec)) / AS_E_D2R;
        $t = [11 => $dsa / 3, 12 => 2 * $dsa / 3, 2 => $dsa + (180 - $dsa) / 3, 3 => $dsa + 2 * (180 - $dsa) / 3][$n];
        return as_e_wrap180(as_e_norm($ra - $ramc) - $t);
    };
    $mc = as_e_mc($ramc, $eps);
    $a = $n >= 11 ? $mc : as_e_asc($ramc, $eps, $lat);
    $b = $n >= 11 ? as_e_asc($ramc, $eps, $lat) : $mc + 180;
    $span = as_e_norm($b - $a);
    $lo = 0.0; $hi = $span; $glo = $g($a);
    for ($i = 0; $i < 60; $i++) { $m = ($lo + $hi) / 2; $gm = $g($a + $m); if (($gm < 0) === ($glo < 0)) { $lo = $m; $glo = $gm; } else { $hi = $m; } }
    return as_e_norm($a + $lo);
}
$charts = [
    'Chicago 1990-06-15 19:30 UT' => ['1990-06-15 19:30', 41.85003, -87.65005],
    'Sydney 1975-08-20 04:00 UT' => ['1975-08-20 04:00', -33.8688, 151.2093],
    'Reykjavik 2010-01-05 23:15 UT' => ['2010-01-05 23:15', 64.1466, -21.9426],
];
foreach ($charts as $name => [$d, $lat, $lon]) {
    $jd = as_julian_day(dt($d));
    $h = as_houses($jd, $lat, $lon, 'placidus');
    [$alt, $az] = horizon($h['asc'], $jd, $lat, $lon);
    [, , $Hmc] = horizon($h['mc'], $jd, $lat, $lon);
    [$altMc] = horizon($h['mc'], $jd, $lat, $lon);
    check(abs($alt) < 0.001 && $az > 0 && $az < 180, "$name Asc not on the eastern horizon (alt $alt, az $az)");
    check(abs($Hmc) < 0.001 && $altMc > 0, "$name MC not on the upper meridian (H $Hmc)");
    $worst = 0;
    foreach ([11, 12, 2, 3] as $n) {
        $ind = placidus_bisect($n, $h['armc'], $h['obliquity'], $lat);
        $err = abs(as_e_wrap180($h['cusps'][$n] - $ind)) * 3600;
        $worst = max($worst, $err);
        check($err < 1, "$name Placidus cusp $n differs from bisection by $err\"");
    }
    printf("  %s: Asc %s %s alt %.5f° az %.1f°, MC H %.5f°, Placidus vs bisection max %.3f\"\n", $name,
        as_sign($h['asc'])['sign'], as_sign($h['asc'])['dms'], $alt, $az, $Hmc, $worst);
    // other systems share the angles and are ordered
    foreach (AS_HOUSE_SYSTEMS as $sys) {
        $hs = as_houses($jd, $lat, $lon, $sys);
        $sum = 0;
        for ($i = 1; $i <= 12; $i++) $sum += as_e_norm($hs['cusps'][$i % 12 + 1] - $hs['cusps'][$i]);
        check(abs($sum - 360) < 1e-6, "$name $sys cusps out of order");
        if ($sys !== 'whole_sign') check(abs(as_e_wrap180($hs['cusps'][1] - $h['asc'])) < 1e-9, "$name $sys cusp 1 != Asc");
    }
}
$polar = as_chart(dt('2000-06-01 12:00'), 69.65, 18.96); // Tromso
check($polar['house_system'] === 'porphyry' && $polar['house_note'] !== '', 'polar Placidus should fall back to Porphyry');
echo "  Tromso 69.65N: house_system={$polar['house_system']} note=\"{$polar['house_note']}\"\n";

// ---------------------------------------------------------------- Horizons sanity chart
$chi = as_chart(dt('1990-06-15 19:30'), 41.85003, -87.65005);
foreach ($HORIZONS as [$d, $bodies]) if ($d === '1990-06-15 19:30') foreach ($bodies as $b => [$lon]) {
    check(abs(as_e_wrap180($chi['bodies'][$b]['lon'] - $lon)) * 3600 < 60, "Chicago chart $b");
}

// ---------------------------------------------------------------- transits
echo "Transits:\n";
$t = microtime(true);
$ev = as_transit_events($chi, dt('2026-12-01'), dt('2027-01-01'));
$secs = microtime(true) - $t;
printf("  31-day as_transit_events: %.0f ms, %d events\n", $secs * 1000, count($ev));
check($secs < 1.5, 'transit events too slow');
$find = function (array $ev, array $want) { foreach ($ev as $e) { if (array_intersect_assoc($want, $e) == $want) return $e; } return null; };
$near = function (?array $e, string $when, int $tolMin, string $what) {
    if ($e === null) { check(false, "$what not found"); return; }
    $diff = abs(as_julian_day(dt($e['utc'])) - as_julian_day(dt($when))) * 1440;
    check($diff <= $tolMin, "$what at {$e['utc']}, expected $when");
    printf("  %-38s %s (published %s UTC, diff %.0f min)\n", $what, $e['utc'], $when, $diff);
};
$near($find($ev, ['type' => 'ingress', 'body' => 'sun', 'sign' => 'Capricorn']), '2026-12-21 20:50', 5, 'December solstice 2026');
$near($find($ev, ['type' => 'lunation', 'phase' => 'new']), '2026-12-09 00:51', 5, 'New moon 2026-12-09');
// Mercury retrograde, March-April 2025, over a natal point at 5 Aries (three passes)
$fake = ['bodies' => ['sun' => ['lon' => 5.0]], 'angles' => null, 'houses' => null];
$ev2 = as_transit_events($fake, dt('2025-02-20'), dt('2025-05-15'));
$hits = array_values(array_filter($ev2, fn($e) => $e['type'] === 'aspect' && $e['transit'] === 'mercury' && $e['aspect'] === 'conjunction'));
check(count($hits) === 3, 'Mercury retrograde loop should give three conjunctions, got ' . count($hits));
echo "  Mercury conjunct 5° Aries, 2025: " . implode(', ', array_map(fn($e) => $e['utc'] . ($e['retrograde'] ? ' (R)' : ''), $hits)) . "\n";
$near($find($ev2, ['type' => 'station', 'body' => 'mercury', 'direction' => 'retrograde']), '2025-03-15 06:46', 30, 'Mercury stations retrograde 2025');
$near($find($ev2, ['type' => 'station', 'body' => 'mercury', 'direction' => 'direct']), '2025-04-07 11:08', 30, 'Mercury stations direct 2025');
$near($find($ev2, ['type' => 'lunation', 'phase' => 'full']), '2025-03-14 06:55', 5, 'Full moon 2025-03-14 (total lunar ecl.)');
$e3 = as_transit_events($fake, dt('2024-03-15'), dt('2024-05-15'));
$lun = array_values(array_filter(array_merge($e3, $ev2), fn($e) => $e['type'] === 'lunation'));
$want = ['2024-03-25' => true, '2024-04-08' => true, '2024-04-23' => false, '2024-05-08' => false, '2025-03-14' => true, '2025-03-29' => true, '2025-04-13' => false];
foreach ($lun as $l) {
    $day = substr($l['utc'], 0, 10);
    if (!array_key_exists($day, $want)) continue;
    check($l['eclipse'] === $want[$day], "eclipse flag wrong for $day lunation");
    if ($verbose) echo "  lunation $day {$l['phase']} eclipse=" . var_export($l['eclipse'], true) . " ({$l['eclipse_kind']})\n";
}
$snap = as_transit_snapshot($chi, dt('2026-11-25 12:00'));
check(count($snap['bodies']) === count(AS_BODIES) && isset($snap['bodies']['sun']['house']), 'snapshot shape');
foreach ($snap['aspects'] as $a) check($a['orb'] <= ($a['a'] === 'moon' ? 3 : 1), 'snapshot orb limit');

// ---------------------------------------------------------------- misc
$ph = as_moon_phase(dt('2024-04-08 18:21'));
check($ph['name'] === 'New Moon' && $ph['illumination'] < 0.01, 'moon phase at new moon');
$ph = as_moon_phase(dt('2025-03-14 06:55'));
check($ph['name'] === 'Full Moon' && $ph['illumination'] > 0.99, 'moon phase at full moon');
check(as_sign(359.999)['sign'] === 'Pisces' && as_sign(30.0)['sign'] === 'Taurus' && as_sign(12.345)['dms'] === "12°20'", 'as_sign');
$r = as_local_to_utc('2024-11-03', '01:30', 'America/Chicago');
check($r['ambiguous'] && $r['utc']->format('H:i') === '06:30', 'fall-back hour is ambiguous, first occurrence');
$r = as_local_to_utc('2024-03-10', '02:30', 'America/Chicago');
check($r['nonexistent'] && $r['utc']->format('H:i') === '08:30', 'spring-forward gap shifts forward');
$r = as_local_to_utc('1990-06-15', null, 'America/Chicago');
check(!$r['time_known'] && $r['utc']->format('H:i') === '17:00' && $r['dst'] && $r['offset'] === '-05:00', 'unknown time is local noon');

$t = microtime(true);
for ($i = 0; $i < 20; $i++) as_chart(dt('1990-06-15 19:30'), 41.85, -87.65);
printf("as_chart: %.1f ms each\n", (microtime(true) - $t) * 50);

echo $fails ? "\n$fails check(s) FAILED\n" : "\nAll checks passed.\n";
exit($fails ? 1 : 0);
