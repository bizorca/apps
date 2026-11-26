<?php
/**
 * Moon calendar and planetary hours engine. Pure functions: no DB, no output,
 * no session. Built on includes/ephemeris.php (apparent geocentric positions
 * within 10" of JPL Horizons). See docs/MOON.md for the method and checks.
 *
 * Times are JD (UT) floats throughout; as_mn_ts() and as_mn_fmt() turn them
 * into Unix seconds and local clock text, rounded to the minute.
 *
 *   as_mn_phases($t0, $t1)          exact New, First Quarter, Full, Last Quarter
 *   as_mn_ingresses($t0, $t1)       Moon sign changes
 *   as_mn_voc($t0, $t1, $modern)    void-of-course periods
 *   as_mn_eclipses($t0, $t1)        solar and lunar eclipses (Meeus ch. 54)
 *   as_mn_full_moon_name($jd, $tz)  the folk name of a Full Moon
 *   as_mn_day($ymd, $tz)            phase, illumination, and sign at local noon
 *   as_mn_sun_events($ymd, ...)     sunrise and sunset (altitude -0.8333°)
 *   as_mn_planetary_hours($ymd,...) the 24 unequal hours of a planetary day
 *   as_mn_hour_at($ts, ...)         the planetary hour in force at a moment
 *
 * Helpers are as_mn_ so they never collide with the engine (as_, as_e_).
 */

declare(strict_types=1);

require_once __DIR__ . '/ephemeris.php';

const AS_MN_SYNODIC = 29.530588861;
const AS_MN_EXACT = ['new' => 0.0, 'first' => 90.0, 'full' => 180.0, 'last' => 270.0];
const AS_MN_EXACT_NAMES = ['new' => 'New Moon', 'first' => 'First Quarter', 'full' => 'Full Moon', 'last' => 'Last Quarter'];
// The eight phases, each 45° of elongation centred on the four exact phases and the four midpoints.
const AS_MN_PHASE_KEYS = ['new', 'waxing_crescent', 'first_quarter', 'waxing_gibbous', 'full', 'waning_gibbous', 'last_quarter', 'waning_crescent'];
const AS_MN_PHASE_NAMES = [
    'new' => 'New Moon', 'waxing_crescent' => 'Waxing Crescent', 'first_quarter' => 'First Quarter',
    'waxing_gibbous' => 'Waxing Gibbous', 'full' => 'Full Moon', 'waning_gibbous' => 'Waning Gibbous',
    'last_quarter' => 'Last Quarter', 'waning_crescent' => 'Waning Crescent',
];
// Chaldean order, slowest to fastest: the sequence the planetary hours follow.
const AS_MN_CHALDEAN = ['saturn', 'jupiter', 'mars', 'sun', 'venus', 'mercury', 'moon'];
// Day rulers by PHP date('w'): 0 = Sunday.
const AS_MN_DAY_RULERS = ['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn'];
const AS_MN_PLANET_NAMES = [
    'sun' => 'Sun', 'moon' => 'Moon', 'mercury' => 'Mercury', 'venus' => 'Venus', 'mars' => 'Mars',
    'jupiter' => 'Jupiter', 'saturn' => 'Saturn', 'uranus' => 'Uranus', 'neptune' => 'Neptune', 'pluto' => 'Pluto',
];
// Void of course: the Moon's last Ptolemaic aspect before it leaves a sign.
// Traditional (Lilly) counts the visible planets; modern adds the outer three.
const AS_MN_VOC_TRADITIONAL = ['sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn'];
const AS_MN_VOC_OUTER = ['uranus', 'neptune', 'pluto'];
const AS_MN_ASPECT_ANGLES = [0 => 'conjunction', 60 => 'sextile', 90 => 'square', 120 => 'trine', 180 => 'opposition',
    240 => 'trine', 270 => 'square', 300 => 'sextile'];
const AS_MN_SUN_H0 = -0.8333;  // standard altitude of the Sun's centre at rise and set: refraction 34' + semidiameter 16'

/* ───────────────────────────────────────────────────────────── helpers ───── */

/** JD (UT) to Unix seconds, rounded to the nearest minute. */
function as_mn_ts(float $jd): int
{
    return (int) round(($jd - 2440587.5) * 1440.0) * 60;
}

/** Unix seconds (float ok) to JD (UT). */
function as_mn_jd(float $ts): float
{
    return 2440587.5 + $ts / 86400.0;
}

/** A JD (UT) as local clock text in $tz, rounded to the minute. */
function as_mn_fmt(float $jd, string $tz, string $fmt = 'D M j, g:i a'): string
{
    return (new DateTimeImmutable('@' . as_mn_ts($jd)))->setTimezone(new DateTimeZone($tz))->format($fmt);
}

/** The local calendar date (Y-m-d) of a JD in $tz, after rounding to the minute. */
function as_mn_local_date(float $jd, string $tz): string
{
    return as_mn_fmt($jd, $tz, 'Y-m-d');
}

/** JD (UT) of local midnight starting $ymd in $tz. */
function as_mn_local_midnight(string $ymd, string $tz): float
{
    return as_mn_jd((float) (new DateTimeImmutable($ymd . ' 00:00:00', new DateTimeZone($tz)))->getTimestamp());
}

/**
 * A root of $g in [a, b] where g(a) and g(b) differ in sign, by the Illinois
 * variant of regula falsi (fast like the secant method, bracketed like
 * bisection). Converges to about 0.1 second of time.
 */
function as_mn_root(callable $g, float $a, float $b, ?float $ga = null, ?float $gb = null): float
{
    $ga ??= $g($a);
    $gb ??= $g($b);
    $side = 0;
    for ($i = 0; $i < 80; $i++) {
        if ($gb == $ga) break;
        $c = ($a * $gb - $b * $ga) / ($gb - $ga);
        if ($c <= min($a, $b) || $c >= max($a, $b)) $c = 0.5 * ($a + $b);
        $gc = $g($c);
        if (abs($b - $a) < 1e-6 || $gc == 0.0) return $c;
        if (($gc < 0) === ($gb < 0)) {
            $b = $c; $gb = $gc;
            if ($side === -1) $ga /= 2;
            $side = -1;
        } else {
            $a = $c; $ga = $gc;
            if ($side === 1) $gb /= 2;
            $side = 1;
        }
    }
    return 0.5 * ($a + $b);
}

/** Moon minus Sun apparent longitude, 0-360, at JD (UT). */
function as_mn_elongation(float $jd): float
{
    return as_e_norm(as_e_lon_ut('moon', $jd) - as_e_lon_ut('sun', $jd));
}

/** One of AS_MN_PHASE_KEYS for an elongation angle. */
function as_mn_phase_key(float $angle): string
{
    return AS_MN_PHASE_KEYS[(int) floor(as_e_norm($angle + 22.5) / 45.0) % 8];
}

/* ──────────────────────────────────────────────────────── lunar events ───── */

/**
 * Exact phases in [t0, t1): elongation crossing 0, 90, 180, and 270 degrees.
 * Returns [['jd' => float, 'type' => 'new'|'first'|'full'|'last'], ...] in order.
 */
function as_mn_phases(float $t0, float $t1): array
{
    $out = [];
    $t = $t0 - 1.0;
    $e0 = as_mn_elongation($t);
    while ($t < $t1) {
        $tn = $t + 1.0;
        $e1 = as_mn_elongation($tn);
        foreach (AS_MN_EXACT as $type => $q) {
            $ga = as_e_wrap180($e0 - $q);
            $gb = as_e_wrap180($e1 - $q);
            if ($ga < 0 && $gb >= 0 && $gb - $ga < 90) {
                $r = as_mn_root(fn(float $x) => as_e_wrap180(as_mn_elongation($x) - $q), $t, $tn, $ga, $gb);
                if ($r >= $t0 && $r < $t1) $out[] = ['jd' => $r, 'type' => $type];
            }
        }
        $t = $tn;
        $e0 = $e1;
    }
    usort($out, fn($x, $y) => $x['jd'] <=> $y['jd']);
    return $out;
}

/**
 * Moon sign ingresses in [t0, t1). The Moon is never retrograde, so each sign
 * boundary is crossed once, forward.
 * Returns [['jd' => float, 'sign' => 0-11 (the sign entered)], ...].
 */
function as_mn_ingresses(float $t0, float $t1): array
{
    $out = [];
    $step = 0.25;
    $t = $t0 - $step;
    $l0 = as_e_lon_ut('moon', $t);
    while ($t < $t1) {
        $tn = $t + $step;
        $l1 = as_e_lon_ut('moon', $tn);
        $s0 = (int) floor($l0 / 30.0) % 12;
        $s1 = (int) floor($l1 / 30.0) % 12;
        if ($s0 !== $s1) {
            $b = 30.0 * $s1;
            $r = as_mn_root(fn(float $x) => as_e_wrap180(as_e_lon_ut('moon', $x) - $b), $t, $tn);
            if ($r >= $t0 && $r < $t1) $out[] = ['jd' => $r, 'sign' => $s1];
        }
        $t = $tn;
        $l0 = $l1;
    }
    return $out;
}

/**
 * The Moon's last exact Ptolemaic aspect (conjunction, sextile, square, trine,
 * opposition) to any of $planets strictly between JD a and b.
 * Returns ['jd', 'planet', 'aspect'] or null if it makes none.
 *
 * Planet longitudes are interpolated quadratically from three exact positions
 * (a sign takes the Moon at most 2.8 days; over that span the error is well
 * under a second of arc even for Mercury near a station); the Moon is exact.
 */
function as_mn_last_aspect(float $a, float $b, array $planets): ?array
{
    $m = 0.5 * ($a + $b);
    $best = null;
    foreach ($planets as $p) {
        $pa = as_e_lon_ut($p, $a);
        $pm = $pa + as_e_wrap180(as_e_lon_ut($p, $m) - $pa);
        $pb = $pm + as_e_wrap180(as_e_lon_ut($p, $b) - $pm);
        $plon = function (float $t) use ($a, $m, $b, $pa, $pm, $pb): float {
            return $pa * ($t - $m) * ($t - $b) / (($a - $m) * ($a - $b))
                 + $pm * ($t - $a) * ($t - $b) / (($m - $a) * ($m - $b))
                 + $pb * ($t - $a) * ($t - $m) / (($b - $a) * ($b - $m));
        };
        $da = as_e_norm(as_e_lon_ut('moon', $a) - $pa);
        $db = $da + as_e_norm(as_e_lon_ut('moon', $b) - $pb - $da);
        for ($n = 0; $n <= 1; $n++) {
            foreach (AS_MN_ASPECT_ANGLES as $ang => $name) {
                $T = $ang + 360.0 * $n;
                if ($T <= $da + 1e-9 || $T >= $db - 1e-9) continue;
                $r = as_mn_root(fn(float $t) => as_e_wrap180(as_e_lon_ut('moon', $t) - $plon($t) - $T), $a, $b);
                if ($r > $a && $r < $b && ($best === null || $r > $best['jd'])) {
                    $best = ['jd' => $r, 'planet' => $p, 'aspect' => $name];
                }
            }
        }
    }
    return $best;
}

/**
 * Void-of-course periods overlapping [t0, t1). A period runs from the Moon's
 * last major aspect in a sign until it enters the next sign. With no aspect at
 * all in the sign, the whole sign is void.
 * Returns [['start', 'end' (JD), 'sign' (0-11, the sign being left),
 *           'next_sign', 'last' => ['jd','planet','aspect']|null], ...].
 */
function as_mn_voc(float $t0, float $t1, bool $modern = false): array
{
    $planets = $modern ? array_merge(AS_MN_VOC_TRADITIONAL, AS_MN_VOC_OUTER) : AS_MN_VOC_TRADITIONAL;
    $ing = as_mn_ingresses($t0 - 3.2, $t1 + 3.2);
    $out = [];
    for ($i = 1; $i < count($ing); $i++) {
        $a = $ing[$i - 1]['jd'];
        $b = $ing[$i]['jd'];
        if ($b <= $t0) continue;
        if ($a >= $t1) break;
        $last = as_mn_last_aspect($a, $b, $planets);
        $start = $last ? $last['jd'] : $a;
        if ($start >= $t1) continue;
        $out[] = ['start' => $start, 'end' => $b, 'sign' => $ing[$i - 1]['sign'], 'next_sign' => $ing[$i]['sign'], 'last' => $last];
    }
    return $out;
}

/**
 * Eclipse at lunation k (an integer for a New Moon, k + 0.5 for a Full Moon),
 * by Meeus, Astronomical Algorithms ch. 54. Returns null, or
 *   ['kind' => 'solar'|'lunar', 'type' => 'total'|'annular'|'hybrid'|'partial'|'penumbral',
 *    'jd' => JD (UT) of greatest eclipse, 'gamma', 'u', 'magnitude' (umbral for lunar,
 *    null for central solar), 'penumbral_magnitude' (lunar only), 'central' (solar only)].
 */
function as_mn_eclipse_at(float $k): ?array
{
    $lunar = abs($k - floor($k) - 0.5) < 1e-6;
    $T = $k / 1236.85;
    $T2 = $T * $T;
    $d = AS_E_D2R;
    $F = (160.7108 + 390.67050284 * $k - 0.0016118 * $T2 - 0.00000227 * $T2 * $T + 0.000000011 * $T2 * $T2) * $d;
    if (abs(sin($F)) > 0.36) return null;
    $jde = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $T2 - 0.000000150 * $T2 * $T + 0.00000000073 * $T2 * $T2;
    $M = (2.5534 + 29.10535670 * $k - 0.0000014 * $T2 - 0.00000011 * $T2 * $T) * $d;
    $Mp = (201.5643 + 385.81693528 * $k + 0.0107582 * $T2 + 0.00001238 * $T2 * $T - 0.000000058 * $T2 * $T2) * $d;
    $Om = (124.7746 - 1.56375588 * $k + 0.0020672 * $T2 + 0.00000215 * $T2 * $T) * $d;
    $E = 1 - 0.002516 * $T - 0.0000074 * $T2;
    $F1 = $F - 0.02665 * $d * sin($Om);
    $A1 = (299.77 + 0.107408 * $k - 0.009173 * $T2) * $d;

    $jde += ($lunar ? -0.4065 : -0.4075) * sin($Mp) + ($lunar ? 0.1727 : 0.1721) * $E * sin($M)
        + 0.0161 * sin(2 * $Mp) - 0.0097 * sin(2 * $F1) + 0.0073 * $E * sin($Mp - $M) - 0.0050 * $E * sin($Mp + $M)
        - 0.0023 * sin($Mp - 2 * $F1) + 0.0021 * $E * sin(2 * $M) + 0.0012 * sin($Mp + 2 * $F1)
        + 0.0006 * $E * sin(2 * $Mp + $M) - 0.0004 * sin(3 * $Mp) - 0.0003 * $E * sin($M + 2 * $F1)
        + 0.0003 * sin($A1) - 0.0002 * $E * sin($M - 2 * $F1) - 0.0002 * $E * sin(2 * $Mp - $M) - 0.0002 * sin($Om);

    $P = 0.2070 * $E * sin($M) + 0.0024 * $E * sin(2 * $M) - 0.0392 * sin($Mp) + 0.0116 * sin(2 * $Mp)
        - 0.0073 * $E * sin($Mp + $M) + 0.0067 * $E * sin($Mp - $M) + 0.0118 * sin(2 * $F1);
    $Q = 5.2207 - 0.0048 * $E * cos($M) + 0.0020 * $E * cos(2 * $M) - 0.3299 * cos($Mp)
        - 0.0060 * $E * cos($Mp + $M) + 0.0041 * $E * cos($Mp - $M);
    $W = abs(cos($F1));
    $gamma = ($P * cos($F1) + $Q * sin($F1)) * (1 - 0.0048 * $W);
    $u = 0.0059 + 0.0046 * $E * cos($M) - 0.0182 * cos($Mp) + 0.0004 * cos(2 * $Mp) - 0.0005 * cos($M + $Mp);
    $jd = $jde - as_delta_t($jde) / 86400.0;
    $g = abs($gamma);

    if ($lunar) {
        $pen = (1.5573 + $u - $g) / 0.5450;
        $umb = (1.0128 - $u - $g) / 0.5450;
        if ($pen <= 0) return null;
        $type = $umb >= 1.0 ? 'total' : ($umb > 0 ? 'partial' : 'penumbral');
        return ['kind' => 'lunar', 'type' => $type, 'jd' => $jd, 'gamma' => $gamma, 'u' => $u,
            'magnitude' => $umb > 0 ? $umb : null, 'penumbral_magnitude' => $pen];
    }
    if ($g > 1.5433 + $u) return null;
    if ($g < 0.9972) {
        if ($u < 0) $type = 'total';
        elseif ($u > 0.0047) $type = 'annular';
        else $type = $u < 0.00464 * sqrt(1 - $gamma * $gamma) ? 'hybrid' : 'annular';
        return ['kind' => 'solar', 'type' => $type, 'jd' => $jd, 'gamma' => $gamma, 'u' => $u, 'magnitude' => null, 'central' => true];
    }
    // Between 0.9972 and 0.9972 + |u| the eclipse is total or annular but not
    // central (the shadow axis misses the Earth); Meeus calls these rare. Most
    // listings name them by their type, so we do too.
    if ($g < 0.9972 + abs($u)) {
        return ['kind' => 'solar', 'type' => $u < 0 ? 'total' : 'annular', 'jd' => $jd, 'gamma' => $gamma, 'u' => $u, 'magnitude' => null, 'central' => false];
    }
    return ['kind' => 'solar', 'type' => 'partial', 'jd' => $jd, 'gamma' => $gamma, 'u' => $u,
        'magnitude' => (1.5433 + $u - $g) / (0.5461 + 2 * $u), 'central' => false];
}

/** Eclipses with greatest eclipse in [t0, t1), in order. Each also carries 'sign' (0-11) of the Moon. */
function as_mn_eclipses(float $t0, float $t1): array
{
    $k0 = (int) floor(($t0 - 2451550.09766) / AS_MN_SYNODIC) - 1;
    $k1 = (int) ceil(($t1 - 2451550.09766) / AS_MN_SYNODIC) + 1;
    $out = [];
    for ($k = $k0; $k <= $k1; $k++) {
        foreach ([$k, $k + 0.5] as $kk) {
            $e = as_mn_eclipse_at((float) $kk);
            if ($e && $e['jd'] >= $t0 && $e['jd'] < $t1) {
                $e['sign'] = (int) floor(as_e_lon_ut('moon', $e['jd']) / 30.0) % 12;
                $out[] = $e;
            }
        }
    }
    usort($out, fn($x, $y) => $x['jd'] <=> $y['jd']);
    return $out;
}

/** Display name of an eclipse: "Total solar eclipse". */
function as_mn_eclipse_label(array $e): string
{
    return ucfirst($e['type']) . ' ' . $e['kind'] . ' eclipse';
}

/* ────────────────────────────────────────────────────── full moon names ───── */

/** JD (UT) of the September equinox (apparent solar longitude 180°) in $year. */
function as_mn_september_equinox(int $year): float
{
    static $cache = [];
    if (isset($cache[$year])) return $cache[$year];
    $a = as_julian_day(new DateTimeImmutable(sprintf('%04d-09-18 00:00:00', $year), new DateTimeZone('UTC')));
    $b = $a + 9.0;
    return $cache[$year] = as_mn_root(fn(float $t) => as_e_wrap180(as_e_lon_ut('sun', $t) - 180.0), $a, $b);
}

/**
 * The traditional (North American folk, Old Farmer's Almanac style) name of
 * the Full Moon at $jd, read in the viewer's zone $tz. The Harvest Moon is the
 * Full Moon nearest the September equinox and the Hunter's Moon the one after
 * it; each takes the place of its month's usual name. A second Full Moon in
 * one calendar month is also a Blue Moon.
 * Returns ['name' => "Wolf Moon", 'blue' => bool].
 */
function as_mn_full_moon_name(float $jd, string $tz): array
{
    static $month = [1 => 'Wolf Moon', 'Snow Moon', 'Worm Moon', 'Pink Moon', 'Flower Moon', 'Strawberry Moon',
        'Buck Moon', 'Sturgeon Moon', 'Corn Moon', "Hunter's Moon", 'Beaver Moon', 'Cold Moon'];
    $local = (new DateTimeImmutable('@' . as_mn_ts($jd)))->setTimezone(new DateTimeZone($tz));
    $y = (int) $local->format('Y');
    $m = (int) $local->format('n');
    $name = $month[$m];
    if ($m >= 8 && $m <= 11) {
        $eq = as_mn_september_equinox($y);
        $near = array_values(array_filter(as_mn_phases($eq - 15.5, $eq + 15.5), fn($p) => $p['type'] === 'full'));
        usort($near, fn($p, $q) => abs($p['jd'] - $eq) <=> abs($q['jd'] - $eq));
        if ($near) {
            $harvest = $near[0]['jd'];
            $hunter = $harvest + AS_MN_SYNODIC;
            if (abs($jd - $harvest) < 1.0) $name = 'Harvest Moon';
            elseif (abs($jd - $hunter) < 2.0) $name = "Hunter's Moon";
            elseif ($m === 9) $name = 'Corn Moon';
            elseif ($m === 10) $name = 'Falling Leaves Moon';
        }
    }
    // Blue Moon: another Full Moon earlier in the same local calendar month.
    $blue = false;
    foreach (as_mn_phases($jd - 31.0, $jd - 26.0) as $p) {
        if ($p['type'] === 'full' && substr(as_mn_local_date($p['jd'], $tz), 0, 7) === $local->format('Y-m')) $blue = true;
    }
    return ['name' => $name, 'blue' => $blue];
}

/* ─────────────────────────────────────────────────────────── the day ───── */

/** The Moon at a JD: elongation, phase key and name, illumination 0-1, longitude, sign, waxing. */
function as_mn_moon_at(float $jd): array
{
    $ph = as_moon_phase(as_jd_to_datetime($jd));
    $lon = as_e_lon_ut('moon', $jd);
    $key = as_mn_phase_key($ph['angle']);
    $sg = as_sign($lon);
    return [
        'jd' => $jd,
        'angle' => $ph['angle'],
        'phase' => $key,
        'phase_name' => AS_MN_PHASE_NAMES[$key],
        'illumination' => $ph['illumination'],
        'waxing' => $ph['angle'] < 180.0,
        'age' => $ph['angle'] / 360.0 * AS_MN_SYNODIC,  // days since New Moon, approximate
        'lon' => $lon,
        'sign' => $sg['index'],
        'sign_name' => $sg['sign'],
        'dms' => $sg['dms'],
    ];
}

/** The Moon at local noon on $ymd in $tz (the convention calendars use for a day's phase). */
function as_mn_day(string $ymd, string $tz): array
{
    $noon = as_mn_jd((float) (new DateTimeImmutable($ymd . ' 12:00:00', new DateTimeZone($tz)))->getTimestamp());
    return as_mn_moon_at($noon) + ['date' => $ymd];
}

/* ───────────────────────────────────────────────────── sunrise, sunset ───── */

/** Apparent altitude (degrees, no refraction) of the Sun's centre at JD (UT) from lat/lon (east +). */
function as_mn_sun_altitude(float $jd, float $lat, float $lon): float
{
    [$l, $b] = as_e_apparent('sun', as_e_jde($jd));
    $eps = as_obliquity($jd) * AS_E_D2R;
    $l *= AS_E_D2R;
    $b *= AS_E_D2R;
    $ra = atan2(sin($l) * cos($eps) - tan($b) * sin($eps), cos($l));
    $dec = asin(sin($b) * cos($eps) + cos($b) * sin($eps) * sin($l));
    $H = (as_sidereal_time($jd) + $lon) * AS_E_D2R - $ra;
    $phi = $lat * AS_E_D2R;
    return asin(sin($phi) * sin($dec) + cos($phi) * cos($dec) * cos($H)) / AS_E_D2R;
}

/**
 * Sunrise and sunset on the local date $ymd in $tz: the moments the Sun's
 * centre crosses altitude -0.8333° (the NOAA and Meeus convention), found by
 * sampling the local day every 15 minutes and refining each crossing.
 * Returns ['rises' => [jd...], 'sets' => [jd...], 'rise' => first rise|null,
 *          'set' => first set|null, 'state' => 'normal'|'polar_day'|'polar_night'|'partial'].
 */
function as_mn_sun_events(string $ymd, float $lat, float $lon, string $tz): array
{
    $t0 = as_mn_local_midnight($ymd, $tz);
    $t1 = as_mn_local_midnight((new DateTimeImmutable($ymd))->modify('+1 day')->format('Y-m-d'), $tz);
    $f = fn(float $t) => as_mn_sun_altitude($t, $lat, $lon) - AS_MN_SUN_H0;
    $n = (int) round(($t1 - $t0) * 96);
    $rises = $sets = [];
    $pt = $t0;
    $pv = $f($t0);
    $above = $pv > 0;
    for ($i = 1; $i <= $n; $i++) {
        $t = $t0 + ($t1 - $t0) * $i / $n;
        $v = $f($t);
        if (($v > 0) !== ($pv > 0)) {
            $r = as_mn_root($f, $pt, $t, $pv, $v);
            if ($v > 0) $rises[] = $r; else $sets[] = $r;
        }
        $pt = $t;
        $pv = $v;
    }
    if (!$rises && !$sets) $state = $above ? 'polar_day' : 'polar_night';
    else $state = ($rises && $sets) ? 'normal' : 'partial';
    return ['rises' => $rises, 'sets' => $sets, 'rise' => $rises[0] ?? null, 'set' => $sets[0] ?? null, 'state' => $state];
}

/* ──────────────────────────────────────────────────── planetary hours ───── */

/**
 * The planetary day that begins at sunrise on the local date $ymd: twelve
 * unequal day hours from sunrise to sunset and twelve night hours from sunset
 * to the next sunrise, ruled in Chaldean order starting with the weekday's
 * ruler. Where the Sun does not rise or set (polar day or night, or a day
 * where one of the three events is missing) it falls back to equal hours
 * from 6:00 to 18:00 local mean solar time and says so ('method' => 'equal').
 *
 * Returns ['date', 'weekday', 'day_ruler', 'method' => 'unequal'|'equal',
 *   'sunrise', 'sunset', 'next_sunrise' (JD or null), 'state' (from as_mn_sun_events),
 *   'day_hour_min', 'night_hour_min', 'hours' => [['n' => 1-24, 'day' => bool,
 *   'ruler' => planet, 'start' => JD, 'end' => JD], ...]].
 */
function as_mn_planetary_hours(string $ymd, float $lat, float $lon, string $tz): array
{
    $next = (new DateTimeImmutable($ymd))->modify('+1 day')->format('Y-m-d');
    $after = (new DateTimeImmutable($ymd))->modify('+2 day')->format('Y-m-d');
    $ev = as_mn_sun_events($ymd, $lat, $lon, $tz);
    $evN = as_mn_sun_events($next, $lat, $lon, $tz);
    $rise = $ev['rise'];
    $set = $nextRise = null;
    if ($rise !== null) {
        $sets = array_merge($ev['sets'], $evN['sets']);
        foreach ($sets as $s) { if ($s > $rise) { $set = $s; break; } }
        if ($set !== null) {
            $rs = array_merge($ev['rises'], $evN['rises']);
            foreach ($rs as $r) { if ($r > $set) { $nextRise = $r; break; } }
            if ($nextRise === null) {
                $evA = as_mn_sun_events($after, $lat, $lon, $tz);
                foreach ($evA['rises'] as $r) { if ($r > $set) { $nextRise = $r; break; } }
            }
        }
    }
    $w = (int) (new DateTimeImmutable($ymd))->format('w');
    $ruler = AS_MN_DAY_RULERS[$w];
    $method = 'unequal';
    // An unequal scheme needs all three events, and the next sunrise within two days.
    if ($rise === null || $set === null || $nextRise === null || $nextRise - $rise > 1.5) {
        $method = 'equal';
        // Local mean solar time: 12:00 at the meridian of $lon. Noon UT of the date, less lon/15 hours.
        $noon = as_julian_day(new DateTimeImmutable($ymd . ' 12:00:00', new DateTimeZone('UTC'))) - $lon / 360.0;
        $rise = $noon - 0.25;
        $set = $noon + 0.25;
        $nextRise = $noon + 0.75;
    }
    $dayLen = ($set - $rise) / 12.0;
    $nightLen = ($nextRise - $set) / 12.0;
    $start = array_search($ruler, AS_MN_CHALDEAN, true);
    $hours = [];
    for ($i = 0; $i < 24; $i++) {
        $isDay = $i < 12;
        $s = $isDay ? $rise + $i * $dayLen : $set + ($i - 12) * $nightLen;
        $e = $isDay ? ($i === 11 ? $set : $s + $dayLen) : ($i === 23 ? $nextRise : $s + $nightLen);
        $hours[] = ['n' => $i + 1, 'day' => $isDay, 'ruler' => AS_MN_CHALDEAN[($start + $i) % 7], 'start' => $s, 'end' => $e];
    }
    return [
        'date' => $ymd,
        'weekday' => (new DateTimeImmutable($ymd))->format('l'),
        'day_ruler' => $ruler,
        'method' => $method,
        'sunrise' => $method === 'unequal' ? $rise : null,
        'sunset' => $method === 'unequal' ? $set : null,
        'next_sunrise' => $method === 'unequal' ? $nextRise : null,
        'state' => $ev['state'],
        'events' => $ev,
        'day_hour_min' => $dayLen * 1440.0,
        'night_hour_min' => $nightLen * 1440.0,
        'hours' => $hours,
    ];
}

/**
 * The planetary day and hour in force at Unix time $ts. Before sunrise, the
 * hour belongs to the previous date's planetary day (its night hours).
 * Returns ['day' => as_mn_planetary_hours(...), 'hour' => one of its hours|null].
 */
function as_mn_hour_at(int $ts, float $lat, float $lon, string $tz): array
{
    $jd = as_mn_jd((float) $ts);
    $ymd = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone($tz))->format('Y-m-d');
    $day = as_mn_planetary_hours($ymd, $lat, $lon, $tz);
    if ($jd < $day['hours'][0]['start']) {
        $day = as_mn_planetary_hours((new DateTimeImmutable($ymd))->modify('-1 day')->format('Y-m-d'), $lat, $lon, $tz);
    }
    $hour = null;
    foreach ($day['hours'] as $h) {
        if ($jd >= $h['start'] && $jd < $h['end']) { $hour = $h; break; }
    }
    return ['day' => $day, 'hour' => $hour];
}
