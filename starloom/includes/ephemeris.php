<?php
/**
 * Western astrology calculation engine: planetary positions, houses, aspects,
 * transits. Pure functions, no DB, no output. See docs/EPHEMERIS.md.
 *
 * Positions are geocentric, apparent, ecliptic and equinox of date (what JPL
 * Horizons calls "ObsEcLon/ObsEcLat" with QUANTITIES=31), tropical zodiac.
 *
 * Methods (Meeus, Astronomical Algorithms, 2nd ed.):
 *   Sun, Mercury..Neptune  VSOP87D (truncated, ephemeris-data/vsop87d-*.php), ch. 32-33
 *   Moon                   ch. 47 (truncated ELP-2000/82)
 *   Pluto                  ch. 37 (J2000 series, precessed to date with ch. 21)
 *   Nutation               IAU 1980, ch. 22; obliquity by Laskar (22.3)
 *   Aberration             ch. 23 (23.2); light-time by iteration
 *   Delta T                Espenak & Meeus (NASA, 2006) polynomials
 *   Sidereal time          ch. 12, apparent (with the equation of the equinoxes)
 *
 * Public functions use the as_ prefix; internal helpers use as_e_.
 */

declare(strict_types=1);

const AS_BODIES = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'north_node'];
const AS_SIGNS = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
const AS_ELEMENTS = ['Fire', 'Earth', 'Air', 'Water'];
const AS_MODALITIES = ['Cardinal', 'Fixed', 'Mutable'];
const AS_HOUSE_SYSTEMS = ['placidus', 'koch', 'porphyry', 'equal', 'whole_sign'];
const AS_ASPECTS = ['conjunction' => 0, 'sextile' => 60, 'square' => 90, 'trine' => 120, 'opposition' => 180];
const AS_DEFAULT_ORBS = [
    'conjunction' => 8.0, 'sextile' => 5.0, 'square' => 7.0, 'trine' => 7.0, 'opposition' => 8.0,
    'luminary_bonus' => 2.0,  // added when the Sun or Moon is in the pair
    'point' => 3.0,           // orb for any pair that includes a node or an angle
];
const AS_POLAR_LIMIT = 66.5;  // above this |latitude| Placidus and Koch fall back to Porphyry

const AS_E_J2000 = 2451545.0;
const AS_E_D2R = M_PI / 180.0;
const AS_E_AS2R = M_PI / 648000.0;  // arcseconds to radians

// ---------------------------------------------------------------------------
// Small helpers
// ---------------------------------------------------------------------------

function as_e_norm(float $deg): float
{
    $d = fmod($deg, 360.0);
    if ($d < 0) $d += 360.0;
    return $d >= 360.0 ? 0.0 : $d;
}

/** Wrap to (-180, 180]. */
function as_e_wrap180(float $deg): float
{
    $d = as_e_norm($deg);
    return $d > 180.0 ? $d - 360.0 : $d;
}

function as_e_data(string $name): array
{
    static $cache = [];
    return $cache[$name] ??= require __DIR__ . '/ephemeris-data/' . $name . '.php';
}

function as_julian_day(DateTimeInterface $utc): float
{
    return 2440587.5 + ($utc->getTimestamp() + ((int) $utc->format('u')) / 1e6) / 86400.0;
}

/** JD (UT) to a UTC DateTimeImmutable, rounded to the second. */
function as_jd_to_datetime(float $jd): DateTimeImmutable
{
    $s = (int) round(($jd - 2440587.5) * 86400.0);
    return (new DateTimeImmutable('@' . $s))->setTimezone(new DateTimeZone('UTC'));
}

/** JD (UT) formatted in UTC; 'Y-m-d H:i' rounds to the nearest minute. */
function as_jd_format(float $jd, string $fmt = 'Y-m-d H:i'): string
{
    if (str_contains($fmt, 's')) return as_jd_to_datetime($jd)->format($fmt);
    $sec = (int) round(($jd - 2440587.5) * 1440.0) * 60;
    return (new DateTimeImmutable('@' . $sec))->setTimezone(new DateTimeZone('UTC'))->format($fmt);
}

/** Delta T = TT - UT in seconds (Espenak & Meeus polynomials). */
function as_delta_t(float $jdUt): float
{
    $y = 2000.0 + ($jdUt - 2451544.5) / 365.2425;
    if ($y < 1800) {
        $u = ($y - 1820) / 100;
        return -20 + 32 * $u * $u;
    }
    if ($y < 1860) {
        $t = $y - 1800;
        return 13.72 - 0.332447 * $t + 0.0068612 * $t ** 2 + 0.0041116 * $t ** 3 - 0.00037436 * $t ** 4
            + 0.0000121272 * $t ** 5 - 0.0000001699 * $t ** 6 + 0.000000000875 * $t ** 7;
    }
    if ($y < 1900) {
        $t = $y - 1860;
        return 7.62 + 0.5737 * $t - 0.251754 * $t ** 2 + 0.01680668 * $t ** 3 - 0.0004473624 * $t ** 4 + $t ** 5 / 233174;
    }
    if ($y < 1920) {
        $t = $y - 1900;
        return -2.79 + 1.494119 * $t - 0.0598939 * $t ** 2 + 0.0061966 * $t ** 3 - 0.000197 * $t ** 4;
    }
    if ($y < 1941) {
        $t = $y - 1920;
        return 21.20 + 0.84493 * $t - 0.076100 * $t ** 2 + 0.0020936 * $t ** 3;
    }
    if ($y < 1961) {
        $t = $y - 1950;
        return 29.07 + 0.407 * $t - $t ** 2 / 233 + $t ** 3 / 2547;
    }
    if ($y < 1986) {
        $t = $y - 1975;
        return 45.45 + 1.067 * $t - $t ** 2 / 260 - $t ** 3 / 718;
    }
    if ($y < 2005) {
        $t = $y - 2000;
        return 63.86 + 0.3345 * $t - 0.060374 * $t ** 2 + 0.0017275 * $t ** 3 + 0.000651814 * $t ** 4 + 0.00002373599 * $t ** 5;
    }
    // From 2005 the Espenak-Meeus polynomial (62.92 + 0.32217t + 0.005589t^2) has
    // run well ahead of reality (74.7 s predicted for 2025, 69.1 s observed), so
    // use observed IERS values (Jan 1 of each year) through 2026, then hold the
    // last value constant, which is what JPL Horizons does for future dates.
    $obs = [2005 => 64.69, 2006 => 64.85, 2007 => 65.15, 2008 => 65.46, 2009 => 65.78, 2010 => 66.07,
        2011 => 66.32, 2012 => 66.60, 2013 => 66.91, 2014 => 67.28, 2015 => 67.64, 2016 => 68.10,
        2017 => 68.59, 2018 => 68.97, 2019 => 69.22, 2020 => 69.36, 2021 => 69.36, 2022 => 69.29,
        2023 => 69.20, 2024 => 69.18, 2025 => 69.14, 2026 => 69.18];
    if ($y >= 2026) return 69.18;
    $i = (int) floor($y);
    return $obs[$i] + ($obs[$i + 1] - $obs[$i]) * ($y - $i);
}

function as_e_jde(float $jdUt): float
{
    return $jdUt + as_delta_t($jdUt) / 86400.0;
}

// ---------------------------------------------------------------------------
// Nutation, obliquity, sidereal time
// ---------------------------------------------------------------------------

/** [dpsi, deps] in radians (IAU 1980). */
function as_e_nutation(float $jde): array
{
    static $lastJ = null, $last = null;
    if ($lastJ === $jde) return $last;
    $T = ($jde - AS_E_J2000) / 36525.0;
    $D = (297.85036 + 445267.111480 * $T - 0.0019142 * $T * $T + $T ** 3 / 189474) * AS_E_D2R;
    $M = (357.52772 + 35999.050340 * $T - 0.0001603 * $T * $T - $T ** 3 / 300000) * AS_E_D2R;
    $Mp = (134.96298 + 477198.867398 * $T + 0.0086972 * $T * $T + $T ** 3 / 56250) * AS_E_D2R;
    $F = (93.27191 + 483202.017538 * $T - 0.0036825 * $T * $T + $T ** 3 / 327270) * AS_E_D2R;
    $O = (125.04452 - 1934.136261 * $T + 0.0020708 * $T * $T + $T ** 3 / 450000) * AS_E_D2R;
    $dpsi = 0.0;
    $deps = 0.0;
    foreach (as_e_data('nutation-iau1980') as $r) {
        $arg = $r[0] * $D + $r[1] * $M + $r[2] * $Mp + $r[3] * $F + $r[4] * $O;
        $dpsi += ($r[5] + $r[6] * $T) * sin($arg);
        $deps += ($r[7] + $r[8] * $T) * cos($arg);
    }
    $lastJ = $jde;
    return $last = [$dpsi * 1e-4 * AS_E_AS2R, $deps * 1e-4 * AS_E_AS2R];
}

/** Mean obliquity (Laskar), radians. */
function as_e_mean_obliquity(float $jde): float
{
    $U = ($jde - AS_E_J2000) / 3652500.0;
    $s = 84381.448 + $U * (-4680.93 + $U * (-1.55 + $U * (1999.25 + $U * (-51.38 + $U * (-249.67
        + $U * (-39.05 + $U * (7.12 + $U * (27.87 + $U * (5.79 + $U * 2.45)))))))));
    return $s * AS_E_AS2R;
}

/** True obliquity of the ecliptic, degrees. */
function as_obliquity(float $jdUt): float
{
    $jde = as_e_jde($jdUt);
    return (as_e_mean_obliquity($jde) + as_e_nutation($jde)[1]) / AS_E_D2R;
}

/** Greenwich apparent sidereal time, degrees. */
function as_sidereal_time(float $jdUt): float
{
    $T = ($jdUt - AS_E_J2000) / 36525.0;
    $gmst = 280.46061837 + 360.98564736629 * ($jdUt - AS_E_J2000) + 0.000387933 * $T * $T - $T ** 3 / 38710000.0;
    $jde = as_e_jde($jdUt);
    [$dpsi, $deps] = as_e_nutation($jde);
    $eps = as_e_mean_obliquity($jde) + $deps;
    return as_e_norm($gmst + $dpsi * cos($eps) / AS_E_D2R);
}

// ---------------------------------------------------------------------------
// VSOP87D, Moon, Pluto
// ---------------------------------------------------------------------------

/** Heliocentric [L, B, R] (rad, rad, au), ecliptic and equinox of date. */
function as_e_vsop(string $planet, float $jde): array
{
    $tau = ($jde - AS_E_J2000) / 365250.0;
    $d = as_e_data('vsop87d-' . $planet);
    $out = [];
    foreach (['L', 'B', 'R'] as $v) {
        $sum = 0.0;
        $tp = 1.0;
        foreach ($d[$v] as $s) {
            $acc = 0.0;
            $n = count($s);
            for ($i = 0; $i < $n; $i += 3) {
                $acc += $s[$i] * cos($s[$i + 1] + $s[$i + 2] * $tau);
            }
            $sum += $acc * $tp;
            $tp *= $tau;
        }
        $out[] = $sum;
    }
    return $out;
}

function as_e_earth(float $jde): array
{
    static $cache = [];
    $key = sprintf('%.9f', $jde);
    if (isset($cache[$key])) return $cache[$key];
    if (count($cache) > 4000) $cache = [];
    return $cache[$key] = as_e_vsop('earth', $jde);
}

/** Pluto heliocentric [L, B, R], ecliptic and equinox of date (Meeus 37 precessed with 21.5/21.7). */
function as_e_pluto_helio(float $jde): array
{
    $T = ($jde - AS_E_J2000) / 36525.0;
    $J = 34.35 + 3034.9057 * $T;
    $S = 50.08 + 1222.1138 * $T;
    $P = 238.96 + 144.96 * $T;
    $l = $b = $r = 0.0;
    foreach (as_e_data('pluto-meeus37') as $t) {
        $a = ($t[0] * $J + $t[1] * $S + $t[2] * $P) * AS_E_D2R;
        $sa = sin($a);
        $ca = cos($a);
        $l += $t[3] * $sa + $t[4] * $ca;
        $b += $t[5] * $sa + $t[6] * $ca;
        $r += $t[7] * $sa + $t[8] * $ca;
    }
    $l0 = ($l + 238.958116 + 144.96 * $T) * AS_E_D2R;
    $b0 = ($b - 3.908239) * AS_E_D2R;
    $r += 40.7241346;
    // Precession of ecliptic coordinates from J2000 to date (Meeus 21.5, 21.7)
    $eta = (47.0029 * $T - 0.03302 * $T * $T + 0.000060 * $T ** 3) * AS_E_AS2R;
    $Pi = 174.876384 * AS_E_D2R + (-869.8089 * $T + 0.03536 * $T * $T) * AS_E_AS2R;
    $p = (5029.0966 * $T + 1.11113 * $T * $T - 0.000006 * $T ** 3) * AS_E_AS2R;
    $A = cos($eta) * cos($b0) * sin($Pi - $l0) - sin($eta) * sin($b0);
    $B = cos($b0) * cos($Pi - $l0);
    $C = cos($eta) * sin($b0) + sin($eta) * cos($b0) * sin($Pi - $l0);
    return [$p + $Pi - atan2($A, $B), asin($C), $r];
}

/** Moon geocentric [lon (rad, mean equinox of date), lat (rad), distance (km)], Meeus 47. */
function as_e_moon(float $jde): array
{
    $T = ($jde - AS_E_J2000) / 36525.0;
    $Lp = (218.3164477 + 481267.88123421 * $T - 0.0015786 * $T * $T + $T ** 3 / 538841 - $T ** 4 / 65194000) * AS_E_D2R;
    $D = (297.8501921 + 445267.1114034 * $T - 0.0018819 * $T * $T + $T ** 3 / 545868 - $T ** 4 / 113065000) * AS_E_D2R;
    $M = (357.5291092 + 35999.0502909 * $T - 0.0001536 * $T * $T + $T ** 3 / 24490000) * AS_E_D2R;
    $Mp = (134.9633964 + 477198.8675055 * $T + 0.0087414 * $T * $T + $T ** 3 / 69699 - $T ** 4 / 14712000) * AS_E_D2R;
    $F = (93.2720950 + 483202.0175233 * $T - 0.0036539 * $T * $T - $T ** 3 / 3526000 + $T ** 4 / 863310000) * AS_E_D2R;
    $A1 = (119.75 + 131.849 * $T) * AS_E_D2R;
    $A2 = (53.09 + 479264.290 * $T) * AS_E_D2R;
    $A3 = (313.45 + 481266.484 * $T) * AS_E_D2R;
    $E = 1 - 0.002516 * $T - 0.0000074 * $T * $T;
    $Ef = [0 => 1.0, 1 => $E, 2 => $E * $E];
    $tab = as_e_data('moon-meeus47');
    $sl = $sr = $sb = 0.0;
    foreach ($tab['lr'] as $r) {
        $arg = $r[0] * $D + $r[1] * $M + $r[2] * $Mp + $r[3] * $F;
        $e = $Ef[(int) abs($r[1])];
        $sl += $r[4] * $e * sin($arg);
        $sr += $r[5] * $e * cos($arg);
    }
    foreach ($tab['b'] as $r) {
        $arg = $r[0] * $D + $r[1] * $M + $r[2] * $Mp + $r[3] * $F;
        $sb += $r[4] * $Ef[(int) abs($r[1])] * sin($arg);
    }
    $sl += 3958 * sin($A1) + 1962 * sin($Lp - $F) + 318 * sin($A2);
    $sb += -2235 * sin($Lp) + 382 * sin($A3) + 175 * sin($A1 - $F) + 175 * sin($A1 + $F)
        + 127 * sin($Lp - $Mp) - 115 * sin($Lp + $Mp);
    return [$Lp + $sl * 1e-6 * AS_E_D2R, $sb * 1e-6 * AS_E_D2R, 385000.56 + $sr / 1000.0];
}

/** Mean ascending node of the Moon, degrees, mean equinox of date (Meeus 47.7). */
function as_e_mean_node(float $jde): float
{
    $T = ($jde - AS_E_J2000) / 36525.0;
    return 125.0445479 - 1934.1362891 * $T + 0.0020754 * $T * $T + $T ** 3 / 467441 - $T ** 4 / 60616000;
}

/** Osculating (true) node from the Moon's position and velocity, degrees, mean equinox of date. */
function as_e_true_node(float $jde): float
{
    $h = 0.01;
    $vec = function (float $t): array {
        [$l, $b, $r] = as_e_moon($t);
        return [$r * cos($b) * cos($l), $r * cos($b) * sin($l), $r * sin($b)];
    };
    $p = $vec($jde);
    $a = $vec($jde - $h);
    $c = $vec($jde + $h);
    $v = [($c[0] - $a[0]), ($c[1] - $a[1]), ($c[2] - $a[2])];
    $hx = $p[1] * $v[2] - $p[2] * $v[1];
    $hy = $p[2] * $v[0] - $p[0] * $v[2];
    return atan2($hx, -$hy) / AS_E_D2R;
}

/**
 * Apparent geocentric ecliptic position of date for one body at JDE (TT).
 * Returns [lon deg 0-360, lat deg, distance (au; km for the Moon; 0 for nodes)].
 */
function as_e_apparent(string $body, float $jde): array
{
    [$dpsi] = as_e_nutation($jde);
    if ($body === 'moon') {
        [$l, $b, $r] = as_e_moon($jde);
        return [as_e_norm(($l + $dpsi) / AS_E_D2R), $b / AS_E_D2R, $r];
    }
    if ($body === 'north_node' || $body === 'mean_node') {
        return [as_e_norm(as_e_mean_node($jde) + $dpsi / AS_E_D2R), 0.0, 0.0];
    }
    if ($body === 'true_node') {
        return [as_e_norm(as_e_true_node($jde) + $dpsi / AS_E_D2R), 0.0, 0.0];
    }
    $T = ($jde - AS_E_J2000) / 36525.0;
    [$L0, $B0, $R0] = as_e_earth($jde);
    if ($body === 'sun') {
        $lam = $L0 + M_PI;
        $bet = -$B0;
        $dist = $R0;
    } else {
        $x0 = $R0 * cos($B0) * cos($L0);
        $y0 = $R0 * cos($B0) * sin($L0);
        $z0 = $R0 * sin($B0);
        $tau = 0.0;
        $x = $y = $z = $dist = 0.0;
        for ($i = 0; $i < 3; $i++) {
            [$L, $B, $R] = $body === 'pluto' ? as_e_pluto_helio($jde - $tau) : as_e_vsop($body, $jde - $tau);
            $x = $R * cos($B) * cos($L) - $x0;
            $y = $R * cos($B) * sin($L) - $y0;
            $z = $R * sin($B) - $z0;
            $dist = sqrt($x * $x + $y * $y + $z * $z);
            $newTau = 0.0057755183 * $dist;
            if (abs($newTau - $tau) < 1e-6) break;
            $tau = $newTau;
        }
        $lam = atan2($y, $x);
        $bet = atan2($z, sqrt($x * $x + $y * $y));
    }
    // VSOP87 dynamical frame to FK5 (Meeus 32.3); Meeus's Pluto is FK5 already
    if ($body !== 'pluto') {
        $lp = $lam - (1.397 * $T + 0.00031 * $T * $T) * AS_E_D2R;
        $lam += (-0.09033 + 0.03916 * (cos($lp) + sin($lp)) * tan($bet)) * AS_E_AS2R;
        $bet += 0.03916 * (cos($lp) - sin($lp)) * AS_E_AS2R;
    }
    // Annual aberration (Meeus 23.2)
    if ($body === 'sun') {
        $lam += -20.4898 / $R0 * AS_E_AS2R;
    } else {
        $k = 20.49552 * AS_E_AS2R;
        $sun = $L0 + M_PI;
        $e = 0.016708634 - 0.000042037 * $T - 0.0000001267 * $T * $T;
        $pi = (102.93735 + 1.71946 * $T + 0.00046 * $T * $T) * AS_E_D2R;
        $dl = (-$k * cos($sun - $lam) + $e * $k * cos($pi - $lam)) / cos($bet);
        $db = -$k * sin($bet) * (sin($sun - $lam) - $e * sin($pi - $lam));
        $lam += $dl;
        $bet += $db;
    }
    return [as_e_norm(($lam + $dpsi) / AS_E_D2R), $bet / AS_E_D2R, $dist];
}

/** Apparent longitude (deg) at JD (UT). */
function as_e_lon_ut(string $body, float $jdUt): float
{
    return as_e_apparent($body, as_e_jde($jdUt))[0];
}

/**
 * Position of a body at JD (UT). $body is one of AS_BODIES, or 'true_node'.
 * Returns ['lon' => deg 0-360, 'lat' => deg, 'speed' => deg/day, 'retrograde' => bool].
 */
function as_body_position(string $body, float $jdUt): array
{
    if (!in_array($body, AS_BODIES, true) && $body !== 'true_node' && $body !== 'mean_node') {
        throw new InvalidArgumentException("Unknown body: $body");
    }
    $jde = as_e_jde($jdUt);
    [$lon, $lat] = as_e_apparent($body, $jde);
    $h = $body === 'moon' ? 1.0 / 24.0 : ($body === 'true_node' ? 0.25 : 0.125);
    $a = as_e_apparent($body, $jde - $h)[0];
    $b = as_e_apparent($body, $jde + $h)[0];
    $speed = as_e_wrap180($b - $a) / (2 * $h);
    return ['lon' => $lon, 'lat' => $lat, 'speed' => $speed, 'retrograde' => $speed < 0];
}

function as_sign(float $lon): array
{
    $lon = as_e_norm($lon);
    $i = (int) floor($lon / 30.0);
    if ($i > 11) $i = 11;
    $deg = $lon - 30.0 * $i;
    $d = (int) floor($deg);
    $m = (int) floor(($deg - $d) * 60.0 + 1e-9);
    if ($m >= 60) { $m = 59; }
    return ['sign' => AS_SIGNS[$i], 'index' => $i, 'degree' => $deg, 'dms' => sprintf("%d°%02d'", $d, $m)];
}

// ---------------------------------------------------------------------------
// Houses and angles
// ---------------------------------------------------------------------------

/** Ecliptic longitude rising in the east for a given RAMC (all degrees). */
function as_e_asc(float $ramc, float $eps, float $lat): float
{
    $r = $ramc * AS_E_D2R;
    $e = $eps * AS_E_D2R;
    $f = $lat * AS_E_D2R;
    return as_e_norm(atan2(cos($r), -(sin($r) * cos($e) + tan($f) * sin($e))) / AS_E_D2R);
}

function as_e_mc(float $ramc, float $eps): float
{
    $r = $ramc * AS_E_D2R;
    return as_e_norm(atan2(sin($r), cos($r) * cos($eps * AS_E_D2R)) / AS_E_D2R);
}

/** Ecliptic longitude of the point on the ecliptic with right ascension $ra (deg). */
function as_e_ra_to_lon(float $ra, float $eps): float
{
    $r = $ra * AS_E_D2R;
    return as_e_norm(atan2(sin($r), cos($r) * cos($eps * AS_E_D2R)) / AS_E_D2R);
}

/** Diurnal semi-arc (deg) of the ecliptic point $lon. Null if circumpolar. */
function as_e_dsa(float $lon, float $eps, float $lat): ?float
{
    $dec = asin(sin($eps * AS_E_D2R) * sin($lon * AS_E_D2R));
    $x = -tan($lat * AS_E_D2R) * tan($dec);
    if (abs($x) > 1) return null;
    return acos($x) / AS_E_D2R;
}

/** Placidus intermediate cusp: $n in {11, 12, 2, 3}. Null if it fails to converge. */
function as_e_placidus_cusp(int $n, float $ramc, float $eps, float $lat): ?float
{
    $guess = ['11' => 30, '12' => 60, '2' => 120, '3' => 150][(string) $n];
    $lon = as_e_ra_to_lon($ramc + $guess, $eps);
    for ($i = 0; $i < 100; $i++) {
        $dsa = as_e_dsa($lon, $eps, $lat);
        if ($dsa === null) return null;
        $nsa = 180.0 - $dsa;
        $ra = match ($n) {
            11 => $ramc + $dsa / 3.0,
            12 => $ramc + 2.0 * $dsa / 3.0,
            2 => $ramc + 180.0 - 2.0 * $nsa / 3.0,
            3 => $ramc + 180.0 - $nsa / 3.0,
        };
        $new = as_e_ra_to_lon($ra, $eps);
        if (abs(as_e_wrap180($new - $lon)) < 1e-10) return $new;
        $lon = $new;
    }
    return $lon;
}

/**
 * Angles and house cusps.
 * Returns ['asc','mc','dsc','ic','armc','obliquity','cusps'=>[1..12],'system','note'].
 * $lon is east-positive.
 */
function as_houses(float $jdUt, float $lat, float $lon, string $system = 'placidus'): array
{
    $system = strtolower($system);
    if (!in_array($system, AS_HOUSE_SYSTEMS, true)) {
        throw new InvalidArgumentException("Unknown house system: $system");
    }
    $eps = as_obliquity($jdUt);
    $ramc = as_e_norm(as_sidereal_time($jdUt) + $lon);
    $asc = as_e_asc($ramc, $eps, $lat);
    $mc = as_e_mc($ramc, $eps);
    $note = '';
    if (($system === 'placidus' || $system === 'koch') && abs($lat) > AS_POLAR_LIMIT) {
        $note = ucfirst($system) . ' houses are undefined above ' . AS_POLAR_LIMIT . '° latitude, so Porphyry houses are used instead.';
        $system = 'porphyry';
    }
    $c = [];
    if ($system === 'placidus') {
        $c[10] = $mc;
        $c[1] = $asc;
        foreach ([11, 12, 2, 3] as $n) {
            $v = as_e_placidus_cusp($n, $ramc, $eps, $lat);
            if ($v === null) { $c = []; break; }
            $c[$n] = $v;
        }
        if (!$c) {
            $note = 'Placidus houses are undefined for this latitude and time, so Porphyry houses are used instead.';
            $system = 'porphyry';
        }
    } elseif ($system === 'koch') {
        $dec = asin(sin($eps * AS_E_D2R) * sin($mc * AS_E_D2R));
        $x = tan($lat * AS_E_D2R) * tan($dec);
        if (abs($x) >= 1) {
            $note = 'Koch houses are undefined for this latitude and time, so Porphyry houses are used instead.';
            $system = 'porphyry';
        } else {
            $ad3 = asin($x) / AS_E_D2R / 3.0;
            $c[10] = $mc;
            $c[1] = $asc;
            $c[11] = as_e_asc($ramc + 30 - 2 * $ad3 - 90, $eps, $lat);
            $c[12] = as_e_asc($ramc + 60 - $ad3 - 90, $eps, $lat);
            $c[2] = as_e_asc($ramc + 120 + $ad3 - 90, $eps, $lat);
            $c[3] = as_e_asc($ramc + 150 + 2 * $ad3 - 90, $eps, $lat);
        }
    }
    if ($system === 'porphyry') {
        $q1 = as_e_norm($asc - $mc);
        $q2 = 180.0 - $q1;
        $c = [10 => $mc, 1 => $asc,
            11 => as_e_norm($mc + $q1 / 3), 12 => as_e_norm($mc + 2 * $q1 / 3),
            2 => as_e_norm($asc + $q2 / 3), 3 => as_e_norm($asc + 2 * $q2 / 3)];
    }
    if ($system === 'equal' || $system === 'whole_sign') {
        $start = $system === 'equal' ? $asc : floor($asc / 30.0) * 30.0;
        for ($i = 1; $i <= 12; $i++) $c[$i] = as_e_norm($start + 30.0 * ($i - 1));
    } else {
        foreach ([4 => 10, 5 => 11, 6 => 12, 7 => 1, 8 => 2, 9 => 3] as $i => $opp) {
            $c[$i] = as_e_norm($c[$opp] + 180.0);
        }
    }
    ksort($c);
    return [
        'asc' => $asc, 'mc' => $mc, 'dsc' => as_e_norm($asc + 180), 'ic' => as_e_norm($mc + 180),
        'armc' => $ramc, 'obliquity' => $eps, 'cusps' => $c, 'system' => $system, 'note' => $note,
    ];
}

/** Which house (1-12) a longitude falls in, given cusps [1..12]. */
function as_house_of(float $lon, array $cusps): int
{
    $lon = as_e_norm($lon);
    for ($i = 1; $i <= 12; $i++) {
        $a = $cusps[$i];
        $b = $cusps[$i % 12 + 1];
        $span = as_e_norm($b - $a);
        if (as_e_norm($lon - $a) < $span) return $i;
    }
    return 1;
}

// ---------------------------------------------------------------------------
// Aspects
// ---------------------------------------------------------------------------

function as_e_is_point(string $key): bool
{
    return in_array($key, ['north_node', 'south_node', 'true_node', 'asc', 'mc', 'dsc', 'ic'], true);
}

function as_e_orb_limit(string $type, string $a, string $b, array $orbs): float
{
    if (as_e_is_point($a) || as_e_is_point($b)) return (float) $orbs['point'];
    $o = (float) $orbs[$type];
    if (in_array($a, ['sun', 'moon'], true) || in_array($b, ['sun', 'moon'], true)) $o += (float) $orbs['luminary_bonus'];
    return $o;
}

/** Closest Ptolemaic aspect between two longitudes: [type, angle, orb] or null if none within $limitFn. */
function as_e_match_aspect(float $la, float $lb, callable $limitFn): ?array
{
    $sep = abs(as_e_wrap180($la - $lb));
    $best = null;
    foreach (AS_ASPECTS as $type => $angle) {
        $orb = abs($sep - $angle);
        if ($orb <= $limitFn($type) && ($best === null || $orb < $best[2])) $best = [$type, $angle, $orb];
    }
    return $best;
}

/** Is the aspect tightening? B is held fixed when $bFixed. */
function as_e_applying(array $pa, array $pb, int $angle, bool $bFixed): bool
{
    $dt = 0.01;
    $sa = (float) ($pa['speed'] ?? 0);
    $sb = $bFixed ? 0.0 : (float) ($pb['speed'] ?? 0);
    $now = abs(abs(as_e_wrap180($pa['lon'] - $pb['lon'])) - $angle);
    $next = abs(abs(as_e_wrap180($pa['lon'] + $sa * $dt - $pb['lon'] - $sb * $dt)) - $angle);
    return $next < $now;
}

/**
 * Ptolemaic aspects. $bodiesA/$bodiesB: key => ['lon'=>, 'speed'=>].
 * $bodiesB null: pairs within A. Otherwise A x B, with B held fixed for 'applying' (natal).
 * $orbs overrides any of AS_DEFAULT_ORBS' keys.
 */
function as_aspects(array $bodiesA, ?array $bodiesB = null, ?array $orbs = null): array
{
    $orbs = array_merge(AS_DEFAULT_ORBS, $orbs ?? []);
    $out = [];
    $pairs = [];
    if ($bodiesB === null) {
        $keys = array_keys($bodiesA);
        for ($i = 0; $i < count($keys); $i++) {
            for ($j = $i + 1; $j < count($keys); $j++) $pairs[] = [$keys[$i], $bodiesA[$keys[$i]], $keys[$j], $bodiesA[$keys[$j]]];
        }
    } else {
        foreach ($bodiesA as $ka => $pa) foreach ($bodiesB as $kb => $pb) $pairs[] = [$ka, $pa, $kb, $pb];
    }
    foreach ($pairs as [$ka, $pa, $kb, $pb]) {
        if ($bodiesB === null && as_e_is_point($ka) && as_e_is_point($kb)) {
            // Asc/MC/node among themselves are geometry, not aspects
            continue;
        }
        $m = as_e_match_aspect((float) $pa['lon'], (float) $pb['lon'], fn($t) => as_e_orb_limit($t, (string) $ka, (string) $kb, $orbs));
        if ($m === null) continue;
        $out[] = ['a' => $ka, 'b' => $kb, 'type' => $m[0], 'angle' => $m[1], 'orb' => round($m[2], 4),
            'applying' => as_e_applying($pa, $pb, $m[1], $bodiesB !== null)];
    }
    usort($out, fn($x, $y) => $x['orb'] <=> $y['orb']);
    return $out;
}

// ---------------------------------------------------------------------------
// Charts
// ---------------------------------------------------------------------------

function as_e_body_entry(string $body, float $jd, ?array $cusps): array
{
    $p = as_body_position($body, $jd);
    $s = as_sign($p['lon']);
    return $p + ['sign' => $s['sign'], 'sign_index' => $s['index'], 'degree' => $s['degree'], 'dms' => $s['dms'],
        'house' => $cusps ? as_house_of($p['lon'], $cusps) : null];
}

function as_chart(DateTimeInterface $utc, ?float $lat = null, ?float $lon = null, string $houseSystem = 'placidus'): array
{
    $jd = as_julian_day($utc);
    $hasPlace = $lat !== null && $lon !== null;
    $h = $hasPlace ? as_houses($jd, $lat, $lon, $houseSystem) : null;
    $cusps = $h['cusps'] ?? null;
    $bodies = [];
    foreach (AS_BODIES as $b) $bodies[$b] = as_e_body_entry($b, $jd, $cusps);
    $tn = as_body_position('true_node', $jd);
    $tns = as_sign($tn['lon']);

    $asp = [];
    foreach ($bodies as $k => $b) $asp[$k] = ['lon' => $b['lon'], 'speed' => $b['speed']];
    if ($h) {
        $asp['asc'] = ['lon' => $h['asc'], 'speed' => 0.0];
        $asp['mc'] = ['lon' => $h['mc'], 'speed' => 0.0];
    }
    $elements = array_fill_keys(AS_ELEMENTS, 0);
    $modalities = array_fill_keys(AS_MODALITIES, 0);
    $counted = array_slice(AS_BODIES, 0, 10);
    $idx = array_map(fn($b) => $bodies[$b]['sign_index'], $counted);
    if ($h) $idx[] = as_sign($h['asc'])['index'];
    foreach ($idx as $i) {
        $elements[AS_ELEMENTS[$i % 4]]++;
        $modalities[AS_MODALITIES[$i % 3]]++;
    }
    return [
        'jd' => $jd,
        'utc' => as_jd_to_datetime($jd)->format('Y-m-d H:i:s'),
        'bodies' => $bodies,
        'true_node' => $tn + ['sign' => $tns['sign'], 'sign_index' => $tns['index'], 'degree' => $tns['degree'], 'dms' => $tns['dms'],
            'house' => $cusps ? as_house_of($tn['lon'], $cusps) : null],
        'angles' => $h ? ['asc' => $h['asc'], 'mc' => $h['mc'], 'dsc' => $h['dsc'], 'ic' => $h['ic']] : null,
        'houses' => $cusps,
        'house_system' => $h ? $h['system'] : null,
        'house_note' => $h ? $h['note'] : '',
        'aspects' => as_aspects($asp),
        'elements' => $elements,
        'modalities' => $modalities,
    ];
}

function as_moon_phase(DateTimeInterface $utc): array
{
    $jde = as_e_jde(as_julian_day($utc));
    $sun = as_e_apparent('sun', $jde);
    $moon = as_e_apparent('moon', $jde);
    $angle = as_e_norm($moon[0] - $sun[0]);
    // Phase angle (Sun-Moon-Earth) for illumination, Meeus 48.2-48.3
    $psi = acos(cos($moon[1] * AS_E_D2R) * cos(($moon[0] - $sun[0]) * AS_E_D2R));
    $R = $sun[2] * 149597870.7;
    $D = $moon[2];
    $i = atan2($R * sin($psi), $D - $R * cos($psi));
    $names = ['New Moon', 'Waxing Crescent', 'First Quarter', 'Waxing Gibbous', 'Full Moon', 'Waning Gibbous', 'Last Quarter', 'Waning Crescent'];
    return ['name' => $names[(int) floor(as_e_norm($angle + 22.5) / 45.0) % 8], 'angle' => $angle,
        'illumination' => (1 + cos($i)) / 2];
}

// ---------------------------------------------------------------------------
// Transits
// ---------------------------------------------------------------------------

/** Grid step in days per body for the transit sampler. */
function as_e_step(string $body): float
{
    return match ($body) {
        'moon' => 1.0 / 24.0,
        'sun', 'mercury', 'venus' => 0.25,
        'mars' => 0.5,
        'jupiter', 'saturn', 'north_node' => 1.0,
        default => 2.0,
    };
}

/** Sampler state: positions on a fixed grid (JD UT), computed on demand. */
function as_e_sampler(string $body, float $ref): array
{
    return ['body' => $body, 'h' => as_e_step($body), 'ref' => $ref, 'n' => []];
}

function as_e_node(array &$s, int $k): float
{
    return $s['n'][$k] ??= as_e_lon_ut($s['body'], $s['ref'] + $k * $s['h']);
}

/** Cubic interpolation of longitude: returns [lon 0-360, speed deg/day]. */
function as_e_interp(array &$s, float $jd): array
{
    $x = ($jd - $s['ref']) / $s['h'];
    $k = (int) floor($x);
    $u = $x - $k;
    $p1 = as_e_node($s, $k);
    $p0 = $p1 + as_e_wrap180(as_e_node($s, $k - 1) - $p1);
    $p2 = $p1 + as_e_wrap180(as_e_node($s, $k + 1) - $p1);
    $p3 = $p2 + as_e_wrap180(as_e_node($s, $k + 2) - $p2);
    $v = $p0 * (-$u * ($u - 1) * ($u - 2) / 6) + $p1 * (($u + 1) * ($u - 1) * ($u - 2) / 2)
        + $p2 * (-($u + 1) * $u * ($u - 2) / 2) + $p3 * (($u + 1) * $u * ($u - 1) / 6);
    $d = $p0 * (-(3 * $u * $u - 6 * $u + 2) / 6) + $p1 * ((3 * $u * $u - 4 * $u - 1) / 2)
        + $p2 * (-(3 * $u * $u - 2 * $u - 2) / 2) + $p3 * ((3 * $u * $u - 1) / 6);
    return [as_e_norm($v), $d / $s['h']];
}

/** Bisection for a sign change of $f on [a, b]; f(a) and f(b) given. */
function as_e_bisect(callable $f, float $a, float $b, float $fa): float
{
    for ($i = 0; $i < 40 && ($b - $a) > 2e-5; $i++) {
        $m = 0.5 * ($a + $b);
        $fm = $f($m);
        if (($fm < 0) === ($fa < 0)) { $a = $m; $fa = $fm; } else { $b = $m; }
    }
    return 0.5 * ($a + $b);
}

/**
 * Roots of g(t) = wrap180(lon(t) - target(t)) in [t0, t1], scanning the sampler's grid.
 * $targetFn(jd) returns the target longitude. Returns a list of JDs.
 */
function as_e_crossings(array &$s, float $t0, float $t1, callable $offsetFn): array
{
    $h = $s['h'];
    $k0 = (int) floor(($t0 - $s['ref']) / $h);
    $k1 = (int) ceil(($t1 - $s['ref']) / $h);
    $roots = [];
    $prevT = null;
    $prevG = null;
    $f = function (float $t) use (&$s, $offsetFn) { return $offsetFn($t, as_e_interp($s, $t)[0]); };
    for ($k = $k0; $k <= $k1; $k++) {
        $t = $s['ref'] + $k * $h;
        $g = $offsetFn($t, as_e_node($s, $k));
        if ($prevG !== null && abs($g) < 90 && abs($prevG) < 90 && (($g < 0) !== ($prevG < 0) || $g == 0.0)) {
            $r = as_e_bisect($f, $prevT, $t, $prevG);
            if ($r >= $t0 && $r < $t1) $roots[] = $r;
        }
        $prevT = $t;
        $prevG = $g;
    }
    return $roots;
}

/** Edge of the |offset| <= $orb window starting at root $r, walking in $dir (-1 or +1). */
function as_e_window_edge(array &$s, float $r, int $dir, callable $offsetFn, float $orb, float $maxDays = 600.0): ?float
{
    $h = $s['h'];
    $k = $dir > 0 ? (int) floor(($r - $s['ref']) / $h) + 1 : (int) ceil(($r - $s['ref']) / $h) - 1;
    $prev = $r;
    $f = function (float $t) use (&$s, $offsetFn, $orb) { return abs($offsetFn($t, as_e_interp($s, $t)[0])) - $orb; };
    while (abs($s['ref'] + $k * $h - $r) <= $maxDays) {
        $t = $s['ref'] + $k * $h;
        if (abs($offsetFn($t, as_e_node($s, $k))) > $orb) {
            [$a, $b] = $dir > 0 ? [$prev, $t] : [$t, $prev];
            return as_e_bisect($f, $a, $b, $f($a));
        }
        $prev = $t;
        $k += $dir;
    }
    return null;
}

/** Eclipse check at a lunation (Meeus ch. 54 gamma limits, approximate). */
function as_e_eclipse(float $jd, string $phase): ?string
{
    [, $lat, $dist] = as_e_apparent('moon', as_e_jde($jd));
    $gamma = abs(sin($lat * AS_E_D2R) * $dist / 6378.137);
    if ($phase === 'new') return $gamma < 1.5433 + 0.0046 ? 'solar' : null;
    if ($gamma < 1.0128 - 0.0046) return 'lunar';  // umbral (partial or total)
    return $gamma < 1.5573 + 0.0046 ? 'lunar_penumbral' : null;
}

function as_transit_events(array $natalChart, DateTimeInterface $startUtc, DateTimeInterface $endUtc): array
{
    $t0 = as_julian_day($startUtc);
    $t1 = as_julian_day($endUtc);
    if ($t1 <= $t0) return [];
    $ref = floor($t0) + 0.5;
    $transit = array_slice(AS_BODIES, 0, 10);
    $samplers = [];
    foreach (array_merge($transit, ['north_node']) as $b) $samplers[$b] = as_e_sampler($b, $ref);
    $cusps = $natalChart['houses'] ?? null;

    $natal = [];
    foreach (AS_BODIES as $b) {
        if (isset($natalChart['bodies'][$b]['lon'])) $natal[$b] = (float) $natalChart['bodies'][$b]['lon'];
    }
    if (!empty($natalChart['angles'])) {
        $natal['asc'] = (float) $natalChart['angles']['asc'];
        $natal['mc'] = (float) $natalChart['angles']['mc'];
    }
    $events = [];
    $fmt = fn(?float $jd) => $jd === null ? null : as_jd_format($jd);

    foreach ($transit as $tb) {
        $s = &$samplers[$tb];
        // Aspects to natal points
        foreach ($natal as $nk => $nl) {
            foreach (AS_ASPECTS as $type => $angle) {
                $targets = ($angle === 0 || $angle === 180) ? [$angle] : [$angle, -$angle];
                foreach ($targets as $a) {
                    $off = fn(float $t, float $l) => as_e_wrap180($l - $nl - $a);
                    foreach (as_e_crossings($s, $t0, $t1, $off) as $r) {
                        $start = as_e_window_edge($s, $r, -1, $off, 1.0);
                        $end = as_e_window_edge($s, $r, 1, $off, 1.0);
                        $sp = as_e_interp($s, $r)[1];
                        $events[] = ['jd' => $r, 'type' => 'aspect', 'utc' => $fmt($r), 'transit' => $tb, 'natal' => $nk,
                            'aspect' => $type, 'angle' => $angle, 'exact_utc' => $fmt($r), 'start' => $fmt($start), 'end' => $fmt($end),
                            'retrograde' => $sp < 0];
                    }
                }
            }
        }
        // Sign changes
        for ($i = 0; $i < 12; $i++) {
            $off = fn(float $t, float $l) => as_e_wrap180($l - 30.0 * $i);
            foreach (as_e_crossings($s, $t0, $t1, $off) as $r) {
                $sp = as_e_interp($s, $r)[1];
                $sign = AS_SIGNS[$sp >= 0 ? $i : ($i + 11) % 12];
                if ($tb === 'moon') {
                    $events[] = ['jd' => $r, 'type' => 'moon_sign', 'utc' => $fmt($r), 'sign' => $sign];
                } else {
                    $events[] = ['jd' => $r, 'type' => 'ingress', 'utc' => $fmt($r), 'body' => $tb, 'sign' => $sign, 'retrograde' => $sp < 0];
                }
            }
        }
        // House entries
        if ($cusps) {
            for ($i = 1; $i <= 12; $i++) {
                $c = (float) $cusps[$i];
                $off = fn(float $t, float $l) => as_e_wrap180($l - $c);
                foreach (as_e_crossings($s, $t0, $t1, $off) as $r) {
                    $sp = as_e_interp($s, $r)[1];
                    $house = $sp >= 0 ? $i : ($i + 10) % 12 + 1;
                    $events[] = ['jd' => $r, 'type' => 'house', 'utc' => $fmt($r), 'body' => $tb, 'house' => $house, 'retrograde' => $sp < 0];
                }
            }
        }
        // Stations
        if (!in_array($tb, ['sun', 'moon'], true)) {
            $h = $s['h'];
            $k0 = (int) floor(($t0 - $ref) / $h);
            $k1 = (int) ceil(($t1 - $ref) / $h);
            $spd = function (float $t) use (&$s) { return as_e_interp($s, $t)[1]; };
            $prev = null;
            for ($k = $k0; $k <= $k1; $k++) {
                $t = $ref + $k * $h;
                $v = $spd($t);
                if ($prev !== null && ($v < 0) !== ($prev[1] < 0)) {
                    $r = as_e_bisect($spd, $prev[0], $t, $prev[1]);
                    if ($r >= $t0 && $r < $t1) {
                        $l = as_e_interp($s, $r)[0];
                        $sg = as_sign($l);
                        $events[] = ['jd' => $r, 'type' => 'station', 'utc' => $fmt($r), 'body' => $tb,
                            'direction' => $prev[1] > 0 ? 'retrograde' : 'direct', 'sign' => $sg['sign'], 'lon' => $l, 'degree' => $sg['degree']];
                    }
                }
                $prev = [$t, $v];
            }
        }
        unset($s);
    }

    // Mean node sign changes
    $ns = &$samplers['north_node'];
    for ($i = 0; $i < 12; $i++) {
        $off = fn(float $t, float $l) => as_e_wrap180($l - 30.0 * $i);
        foreach (as_e_crossings($ns, $t0, $t1, $off) as $r) {
            $sp = as_e_interp($ns, $r)[1];
            $events[] = ['jd' => $r, 'type' => 'ingress', 'utc' => $fmt($r), 'body' => 'north_node',
                'sign' => AS_SIGNS[$sp >= 0 ? $i : ($i + 11) % 12], 'retrograde' => $sp < 0];
        }
    }
    unset($ns);

    // Lunations: Moon minus Sun elongation through 0 and 180
    $ms = &$samplers['moon'];
    $ss = &$samplers['sun'];
    foreach (['new' => 0.0, 'full' => 180.0] as $phase => $a) {
        $off = function (float $t, float $l) use (&$ss, $a) { return as_e_wrap180($l - as_e_interp($ss, $t)[0] - $a); };
        foreach (as_e_crossings($ms, $t0, $t1, $off) as $r) {
            $l = as_e_interp($ms, $r)[0];
            $sg = as_sign($l);
            $ecl = as_e_eclipse($r, $phase);
            $events[] = ['jd' => $r, 'type' => 'lunation', 'utc' => $fmt($r), 'phase' => $phase, 'sign' => $sg['sign'],
                'degree' => $sg['degree'], 'lon' => $l, 'natal_house' => $cusps ? as_house_of($l, $cusps) : null,
                'eclipse' => $ecl !== null, 'eclipse_kind' => $ecl];
        }
    }
    unset($ms, $ss);

    usort($events, fn($x, $y) => $x['jd'] <=> $y['jd']);
    return $events;
}

function as_transit_snapshot(array $natalChart, DateTimeInterface $utc): array
{
    $jd = as_julian_day($utc);
    $cusps = $natalChart['houses'] ?? null;
    $bodies = [];
    foreach (AS_BODIES as $b) $bodies[$b] = as_e_body_entry($b, $jd, $cusps);
    $natal = [];
    foreach (AS_BODIES as $b) {
        if (isset($natalChart['bodies'][$b])) $natal[$b] = ['lon' => $natalChart['bodies'][$b]['lon'], 'speed' => 0.0];
    }
    if (!empty($natalChart['angles'])) {
        $natal['asc'] = ['lon' => $natalChart['angles']['asc'], 'speed' => 0.0];
        $natal['mc'] = ['lon' => $natalChart['angles']['mc'], 'speed' => 0.0];
    }
    $aspects = [];
    foreach (array_slice(AS_BODIES, 0, 10) as $tb) {
        $limit = $tb === 'moon' ? 3.0 : 1.0;
        foreach ($natal as $nk => $np) {
            $m = as_e_match_aspect($bodies[$tb]['lon'], (float) $np['lon'], fn($t) => $limit);
            if ($m === null) continue;
            $aspects[] = ['a' => $tb, 'b' => $nk, 'type' => $m[0], 'angle' => $m[1], 'orb' => round($m[2], 4),
                'applying' => as_e_applying($bodies[$tb], $np, $m[1], true)];
        }
    }
    usort($aspects, fn($x, $y) => $x['orb'] <=> $y['orb']);
    return [
        'jd' => $jd,
        'utc' => as_jd_to_datetime($jd)->format('Y-m-d H:i:s'),
        'bodies' => $bodies,
        'aspects' => $aspects,
        'moon_phase' => as_moon_phase($utc),
    ];
}
