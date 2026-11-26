<?php
/**
 * Vedic astrology (Jyotish) engine: sidereal positions with the Lahiri
 * (Chitrapaksha) ayanamsa, the nine grahas, Lagna, whole-sign houses, the
 * Navamsa (D9), nakshatras and padas, Vimshottari dashas, dignities, a few
 * well-defined yogas, and the Mangal dosha check. Pure functions, no DB, no
 * output. Method and checks in docs/VEDIC.md; tests in bin/test-vedic.php.
 *
 * Tropical positions come from includes/ephemeris.php (apparent, equinox of
 * date). Sidereal longitude = tropical apparent longitude - true ayanamsa,
 * where true ayanamsa = mean Lahiri ayanamsa + nutation in longitude. That is
 * the same as subtracting the mean ayanamsa from the mean-equinox position,
 * which is how the Swiss Ephemeris (and so most Jyotish software) does it.
 *
 * Public functions use the as_vd_ prefix.
 */

declare(strict_types=1);

require_once __DIR__ . '/ephemeris.php';

/** Grahas in the traditional order (Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn, Rahu, Ketu). */
const AS_VD_GRAHAS = ['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn', 'rahu', 'ketu'];

const AS_VD_GRAHA_INFO = [
    'sun'     => ['name' => 'Sun',     'skt' => 'Surya',   'abbr' => 'Su'],
    'moon'    => ['name' => 'Moon',    'skt' => 'Chandra', 'abbr' => 'Mo'],
    'mars'    => ['name' => 'Mars',    'skt' => 'Mangala', 'abbr' => 'Ma'],
    'mercury' => ['name' => 'Mercury', 'skt' => 'Budha',   'abbr' => 'Me'],
    'jupiter' => ['name' => 'Jupiter', 'skt' => 'Guru',    'abbr' => 'Ju'],
    'venus'   => ['name' => 'Venus',   'skt' => 'Shukra',  'abbr' => 'Ve'],
    'saturn'  => ['name' => 'Saturn',  'skt' => 'Shani',   'abbr' => 'Sa'],
    'rahu'    => ['name' => 'Rahu',    'skt' => 'Rahu',    'abbr' => 'Ra'],
    'ketu'    => ['name' => 'Ketu',    'skt' => 'Ketu',    'abbr' => 'Ke'],
];

/** The twelve rashis: Sanskrit name, Western name, lord. */
const AS_VD_RASHIS = [
    ['skt' => 'Mesha',     'en' => 'Aries',       'lord' => 'mars'],
    ['skt' => 'Vrishabha', 'en' => 'Taurus',      'lord' => 'venus'],
    ['skt' => 'Mithuna',   'en' => 'Gemini',      'lord' => 'mercury'],
    ['skt' => 'Karka',     'en' => 'Cancer',      'lord' => 'moon'],
    ['skt' => 'Simha',     'en' => 'Leo',         'lord' => 'sun'],
    ['skt' => 'Kanya',     'en' => 'Virgo',       'lord' => 'mercury'],
    ['skt' => 'Tula',      'en' => 'Libra',       'lord' => 'venus'],
    ['skt' => 'Vrishchika', 'en' => 'Scorpio',    'lord' => 'mars'],
    ['skt' => 'Dhanu',     'en' => 'Sagittarius', 'lord' => 'jupiter'],
    ['skt' => 'Makara',    'en' => 'Capricorn',   'lord' => 'saturn'],
    ['skt' => 'Kumbha',    'en' => 'Aquarius',    'lord' => 'saturn'],
    ['skt' => 'Meena',     'en' => 'Pisces',      'lord' => 'jupiter'],
];

/** The 27 nakshatras of 13°20' each, from 0° sidereal Aries. */
const AS_VD_NAKSHATRAS = [
    1 => ['name' => 'Ashwini',           'lord' => 'ketu',    'deity' => 'the Ashvins, the twin horse-headed healers', 'symbol' => "a horse's head"],
    ['name' => 'Bharani',           'lord' => 'venus',   'deity' => 'Yama, lord of death and of dharma', 'symbol' => 'the yoni, the womb'],
    ['name' => 'Krittika',          'lord' => 'sun',     'deity' => 'Agni, the sacred fire', 'symbol' => 'a razor or a flame'],
    ['name' => 'Rohini',            'lord' => 'moon',    'deity' => 'Prajapati (Brahma), the creator', 'symbol' => 'an ox cart'],
    ['name' => 'Mrigashira',        'lord' => 'mars',    'deity' => 'Soma, the Moon and the nectar of the gods', 'symbol' => "a deer's head"],
    ['name' => 'Ardra',             'lord' => 'rahu',    'deity' => 'Rudra, the storm', 'symbol' => 'a teardrop'],
    ['name' => 'Punarvasu',         'lord' => 'jupiter', 'deity' => 'Aditi, mother of the gods', 'symbol' => 'a quiver of arrows'],
    ['name' => 'Pushya',            'lord' => 'saturn',  'deity' => 'Brihaspati, teacher of the gods', 'symbol' => "a cow's udder"],
    ['name' => 'Ashlesha',          'lord' => 'mercury', 'deity' => 'the Nagas, the serpent beings', 'symbol' => 'a coiled serpent'],
    ['name' => 'Magha',             'lord' => 'ketu',    'deity' => 'the Pitris, the ancestors', 'symbol' => 'a royal throne'],
    ['name' => 'Purva Phalguni',    'lord' => 'venus',   'deity' => 'Bhaga, giver of delight and fortune', 'symbol' => 'the front legs of a bed'],
    ['name' => 'Uttara Phalguni',   'lord' => 'sun',     'deity' => 'Aryaman, god of contracts and friendship', 'symbol' => 'the back legs of a bed'],
    ['name' => 'Hasta',             'lord' => 'moon',    'deity' => 'Savitr, the creative Sun', 'symbol' => 'a hand'],
    ['name' => 'Chitra',            'lord' => 'mars',    'deity' => 'Tvashtr, the divine craftsman', 'symbol' => 'a bright jewel'],
    ['name' => 'Swati',             'lord' => 'rahu',    'deity' => 'Vayu, the wind', 'symbol' => 'a young shoot in the wind'],
    ['name' => 'Vishakha',          'lord' => 'jupiter', 'deity' => 'Indra and Agni', 'symbol' => 'a triumphal arch'],
    ['name' => 'Anuradha',          'lord' => 'saturn',  'deity' => 'Mitra, god of friendship', 'symbol' => 'a lotus'],
    ['name' => 'Jyeshtha',          'lord' => 'mercury', 'deity' => 'Indra, king of the gods', 'symbol' => 'an earring or talisman'],
    ['name' => 'Mula',              'lord' => 'ketu',    'deity' => 'Nirriti, goddess of dissolution', 'symbol' => 'a bundle of roots'],
    ['name' => 'Purva Ashadha',     'lord' => 'venus',   'deity' => 'Apas, the waters', 'symbol' => 'a fan'],
    ['name' => 'Uttara Ashadha',    'lord' => 'sun',     'deity' => 'the Vishvedevas, the universal gods', 'symbol' => "an elephant's tusk"],
    ['name' => 'Shravana',          'lord' => 'moon',    'deity' => 'Vishnu, the preserver', 'symbol' => 'an ear'],
    ['name' => 'Dhanishta',         'lord' => 'mars',    'deity' => 'the eight Vasus', 'symbol' => 'a drum'],
    ['name' => 'Shatabhisha',       'lord' => 'rahu',    'deity' => 'Varuna, lord of the cosmic waters', 'symbol' => 'an empty circle'],
    ['name' => 'Purva Bhadrapada',  'lord' => 'jupiter', 'deity' => 'Aja Ekapada, the one-footed goat', 'symbol' => 'the front of a funeral cot'],
    ['name' => 'Uttara Bhadrapada', 'lord' => 'saturn',  'deity' => 'Ahir Budhnya, the serpent of the deep', 'symbol' => 'the back of a funeral cot'],
    ['name' => 'Revati',            'lord' => 'mercury', 'deity' => 'Pushan, the nourisher and guide', 'symbol' => 'a fish'],
];

/** Vimshottari order and years (120 in all). */
const AS_VD_DASHA_ORDER = ['ketu', 'venus', 'sun', 'moon', 'mars', 'rahu', 'jupiter', 'saturn', 'mercury'];
const AS_VD_DASHA_YEARS = ['ketu' => 7, 'venus' => 20, 'sun' => 6, 'moon' => 10, 'mars' => 7, 'rahu' => 18, 'jupiter' => 16, 'saturn' => 19, 'mercury' => 17];
const AS_VD_YEAR_DAYS = 365.25;  // Julian year, the most common convention (see docs/VEDIC.md)

const AS_VD_NAK_SPAN = 360.0 / 27.0;   // 13°20'
const AS_VD_PADA_SPAN = 360.0 / 108.0; // 3°20'

/**
 * Lahiri: the Indian Calendar Reform Committee (1955) fixed the mean ayanamsa
 * at 23°15'00.658" on 1956 March 21.0 TT (true, with nutation); the Swiss
 * Ephemeris stores the mean value at that epoch as 23.250182778° - 0.004658035°.
 */
const AS_VD_LAHIRI_T0 = 2435553.5;
const AS_VD_LAHIRI_A0 = 23.245524743;

/* ─────────────────────────────────────────────────────────── ayanamsa ───── */

/** General precession in longitude from J2000, degrees (IAU 2006, Capitaine et al. 2003). */
function as_vd_precession(float $jde): float
{
    $T = ($jde - AS_E_J2000) / 36525.0;
    return (5028.796195 * $T + 1.1054348 * $T ** 2 + 0.00007964 * $T ** 3 - 0.000023857 * $T ** 4 - 0.0000000383 * $T ** 5) / 3600.0;
}

/** Mean Lahiri ayanamsa (degrees) at JD (UT). */
function as_vd_ayanamsa_mean(float $jdUt): float
{
    return AS_VD_LAHIRI_A0 + as_vd_precession(as_e_jde($jdUt)) - as_vd_precession(AS_VD_LAHIRI_T0);
}

/** True Lahiri ayanamsa (mean + nutation in longitude), the value Indian ephemerides print. */
function as_vd_ayanamsa(float $jdUt): float
{
    return as_vd_ayanamsa_mean($jdUt) + as_e_nutation(as_e_jde($jdUt))[0] / AS_E_D2R;
}

/** "23°51'11"" */
function as_vd_dms(float $deg, bool $seconds = true): string
{
    $neg = $deg < 0;
    $deg = abs($deg);
    $total = $seconds ? (int) round($deg * 3600) : (int) floor($deg * 60 + 1e-7) * 60;
    $d = intdiv($total, 3600);
    $m = intdiv($total % 3600, 60);
    $s = $total % 60;
    return ($neg ? '-' : '') . ($seconds ? sprintf("%d°%02d'%02d\"", $d, $m, $s) : sprintf("%d°%02d'", $d, $m));
}

/* ───────────────────────────────────────────────────── small lookups ───── */

/** Rashi index 0-11 for a sidereal longitude. */
function as_vd_rashi_of(float $lon): int
{
    return min(11, (int) floor(as_e_norm($lon) / 30.0));
}

/** ['index' => 1-27, 'pada' => 1-4, 'fraction' => 0..1 elapsed] for a sidereal longitude. */
function as_vd_nakshatra_of(float $lon): array
{
    $lon = as_e_norm($lon);
    $i = min(26, (int) floor($lon / AS_VD_NAK_SPAN + 1e-12));
    $within = $lon - $i * AS_VD_NAK_SPAN;
    if ($within < 0) $within = 0.0;
    $pada = min(4, (int) floor($within / AS_VD_PADA_SPAN + 1e-12) + 1);
    return ['index' => $i + 1, 'pada' => $pada, 'fraction' => $within / AS_VD_NAK_SPAN];
}

/** Navamsa (D9) rashi index for a sidereal longitude: each sign split in nine, counted on from Aries. */
function as_vd_navamsa_of(float $lon): int
{
    return ((int) floor(as_e_norm($lon) / (30.0 / 9.0) + 1e-12)) % 12;
}

/** Whole-sign house 1-12 of rashi $r counted from rashi $first. */
function as_vd_house_from(int $r, int $first): int
{
    return (($r - $first) % 12 + 12) % 12 + 1;
}

/* ─────────────────────────────────────────────────────────── dignity ───── */

const AS_VD_EXALT = ['sun' => [0, 10], 'moon' => [1, 3], 'mars' => [9, 28], 'mercury' => [5, 15], 'jupiter' => [3, 5], 'venus' => [11, 27], 'saturn' => [6, 20]];
const AS_VD_MOOLA = ['sun' => [4, 0, 20], 'moon' => [1, 3, 30], 'mars' => [0, 0, 12], 'mercury' => [5, 15, 20], 'jupiter' => [8, 0, 10], 'venus' => [6, 0, 15], 'saturn' => [10, 0, 20]];

/** Natural friendships (naisargika maitri) after Brihat Parashara Hora / Brihat Jataka 2.15-17. */
const AS_VD_FRIENDS = [
    'sun' => ['friends' => ['moon', 'mars', 'jupiter'], 'enemies' => ['venus', 'saturn']],
    'moon' => ['friends' => ['sun', 'mercury'], 'enemies' => []],
    'mars' => ['friends' => ['sun', 'moon', 'jupiter'], 'enemies' => ['mercury']],
    'mercury' => ['friends' => ['sun', 'venus'], 'enemies' => ['moon']],
    'jupiter' => ['friends' => ['sun', 'moon', 'mars'], 'enemies' => ['mercury', 'venus']],
    'venus' => ['friends' => ['mercury', 'saturn'], 'enemies' => ['sun', 'moon']],
    'saturn' => ['friends' => ['mercury', 'venus'], 'enemies' => ['sun', 'moon', 'mars']],
];

/**
 * Dignity of a graha at a sidereal longitude:
 *   ['key' => exalted|moolatrikona|own|friend|neutral|enemy|debilitated|node, 'label' => ..., 'exact' => bool].
 * Exaltation and debilitation take the whole sign (the deepest degree is noted);
 * Mercury in Kanya is exalted to 15°, moolatrikona 15-20°, own sign after;
 * the Moon in Vrishabha is exalted to 3°, moolatrikona after.
 */
function as_vd_dignity(string $g, float $lon): array
{
    if ($g === 'rahu' || $g === 'ketu') {
        return ['key' => 'node', 'label' => 'Shadow planet', 'exact' => false];
    }
    $r = as_vd_rashi_of($lon);
    $deg = as_e_norm($lon) - 30 * $r;
    [$exR, $exD] = AS_VD_EXALT[$g];
    $debR = ($exR + 6) % 12;
    [$mR, $m0, $m1] = AS_VD_MOOLA[$g];
    $own = [];
    foreach (AS_VD_RASHIS as $i => $rs) if ($rs['lord'] === $g) $own[] = $i;

    if ($g === 'mercury' && $r === 5) {
        if ($deg < 15) return ['key' => 'exalted', 'label' => 'Exalted', 'exact' => abs($deg - $exD) < 1];
        if ($deg < 20) return ['key' => 'moolatrikona', 'label' => 'Moolatrikona', 'exact' => false];
        return ['key' => 'own', 'label' => 'Own sign', 'exact' => false];
    }
    if ($g === 'moon' && $r === 1) {
        return $deg < 3 ? ['key' => 'exalted', 'label' => 'Exalted', 'exact' => abs($deg - $exD) < 1]
            : ['key' => 'moolatrikona', 'label' => 'Moolatrikona', 'exact' => false];
    }
    if ($r === $exR) return ['key' => 'exalted', 'label' => 'Exalted', 'exact' => abs($deg - $exD) < 1];
    if ($r === $debR) return ['key' => 'debilitated', 'label' => 'Debilitated', 'exact' => abs($deg - $exD) < 1];
    if ($r === $mR && $deg >= $m0 && $deg < $m1) return ['key' => 'moolatrikona', 'label' => 'Moolatrikona', 'exact' => false];
    if (in_array($r, $own, true)) return ['key' => 'own', 'label' => 'Own sign', 'exact' => false];
    $lord = AS_VD_RASHIS[$r]['lord'];
    if (in_array($lord, AS_VD_FRIENDS[$g]['friends'], true)) return ['key' => 'friend', 'label' => "Friend's sign", 'exact' => false];
    if (in_array($lord, AS_VD_FRIENDS[$g]['enemies'], true)) return ['key' => 'enemy', 'label' => "Enemy's sign", 'exact' => false];
    return ['key' => 'neutral', 'label' => 'Neutral sign', 'exact' => false];
}

/* ────────────────────────────────────────────────────────────── chart ───── */

/**
 * A sidereal chart.
 *   $utc   birth moment in UTC
 *   $lat/$lon  place (east positive); null for no Lagna
 *   $node  'mean' (default) or 'true'
 * Returns ['jd', 'ayanamsa' (true), 'ayanamsa_mean', 'node', 'grahas' => [key => entry],
 *          'lagna' => entry|null], where an entry is
 *   ['lon' sidereal 0-360, 'tropical', 'speed', 'retrograde', 'rashi' 0-11, 'degree' in sign,
 *    'nakshatra' 1-27, 'pada' 1-4, 'nak_fraction', 'navamsa' 0-11, 'dignity', 'house' 1-12|null].
 */
function as_vd_chart(DateTimeInterface $utc, ?float $lat = null, ?float $lon = null, string $node = 'mean'): array
{
    $jd = as_julian_day($utc);
    $ayan = as_vd_ayanamsa($jd);
    $entry = function (float $trop, float $speed, bool $retro, string $g) use ($ayan): array {
        $sid = as_e_norm($trop - $ayan);
        $r = as_vd_rashi_of($sid);
        $n = as_vd_nakshatra_of($sid);
        return ['lon' => $sid, 'tropical' => as_e_norm($trop), 'speed' => $speed, 'retrograde' => $retro,
            'rashi' => $r, 'degree' => $sid - 30 * $r, 'nakshatra' => $n['index'], 'pada' => $n['pada'],
            'nak_fraction' => $n['fraction'], 'navamsa' => as_vd_navamsa_of($sid),
            'dignity' => $g === 'lagna' ? null : as_vd_dignity($g, $sid), 'house' => null];
    };
    $grahas = [];
    foreach (['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn'] as $g) {
        $p = as_body_position($g, $jd);
        $grahas[$g] = $entry($p['lon'], $p['speed'], $p['retrograde'] && !in_array($g, ['sun', 'moon'], true), $g);
    }
    $np = as_body_position($node === 'true' ? 'true_node' : 'north_node', $jd);
    $grahas['rahu'] = $entry($np['lon'], $np['speed'], $np['speed'] < 0, 'rahu');
    $grahas['ketu'] = $entry($np['lon'] + 180.0, $np['speed'], $np['speed'] < 0, 'ketu');

    $lagna = null;
    if ($lat !== null && $lon !== null) {
        $h = as_houses($jd, $lat, $lon, 'equal');
        $lagna = $entry($h['asc'], 0.0, false, 'lagna');
        $lagna['house'] = 1;
        foreach ($grahas as $g => $e) {
            $grahas[$g]['house'] = as_vd_house_from($e['rashi'], $lagna['rashi']);
        }
    }
    return [
        'jd' => $jd,
        'ayanamsa' => $ayan,
        'ayanamsa_mean' => as_vd_ayanamsa_mean($jd),
        'node' => $node === 'true' ? 'true' : 'mean',
        'grahas' => $grahas,
        'lagna' => $lagna,
    ];
}

/* ────────────────────────────────────────────────────────── Vimshottari ───── */

/**
 * The dasha balance at birth from the Moon's sidereal longitude:
 *   ['lord', 'years' total, 'elapsed' years, 'balance' years, 'nakshatra', 'fraction'].
 */
function as_vd_dasha_balance(float $moonLon): array
{
    $n = as_vd_nakshatra_of($moonLon);
    $lord = AS_VD_DASHA_ORDER[($n['index'] - 1) % 9];
    $years = AS_VD_DASHA_YEARS[$lord];
    return ['lord' => $lord, 'years' => $years, 'elapsed' => $n['fraction'] * $years,
        'balance' => (1 - $n['fraction']) * $years, 'nakshatra' => $n['index'], 'fraction' => $n['fraction']];
}

/** Years (float) to [years, months, days] in the 12 x 30-day month reckoning AstroSage and most printouts use. */
function as_vd_ymd(float $years): array
{
    $y = (int) floor($years + 1e-9);
    $rest = ($years - $y) * 12;
    $m = (int) floor($rest + 1e-9);
    $d = (int) floor(($rest - $m) * 30 + 1e-6);
    return [$y, $m, $d];
}

/**
 * Vimshottari mahadashas with their antardashas, from the start of the
 * dasha running at birth (which began before birth) through 120 years.
 * Each period: ['lord', 'start' JD, 'end' JD, 'antar' => [['lord', 'start', 'end'], ...]].
 */
function as_vd_dashas(float $birthJd, float $moonLon): array
{
    $b = as_vd_dasha_balance($moonLon);
    $start = $birthJd - $b['elapsed'] * AS_VD_YEAR_DAYS;
    $i0 = array_search($b['lord'], AS_VD_DASHA_ORDER, true);
    $out = [];
    for ($k = 0; $k < 9; $k++) {
        $lord = AS_VD_DASHA_ORDER[($i0 + $k) % 9];
        $len = AS_VD_DASHA_YEARS[$lord] * AS_VD_YEAR_DAYS;
        $antar = [];
        $a = $start;
        $j0 = array_search($lord, AS_VD_DASHA_ORDER, true);
        for ($j = 0; $j < 9; $j++) {
            $sub = AS_VD_DASHA_ORDER[($j0 + $j) % 9];
            $alen = $len * AS_VD_DASHA_YEARS[$sub] / 120.0;
            $antar[] = ['lord' => $sub, 'start' => $a, 'end' => $a + $alen];
            $a += $alen;
        }
        $out[] = ['lord' => $lord, 'start' => $start, 'end' => $start + $len, 'antar' => $antar];
        $start += $len;
    }
    return $out;
}

/** The maha and antar dasha running at JD $jd: ['maha' => index, 'antar' => index] or null outside the 120 years. */
function as_vd_current_dasha(array $dashas, float $jd): ?array
{
    foreach ($dashas as $i => $m) {
        if ($jd >= $m['start'] && $jd < $m['end']) {
            foreach ($m['antar'] as $j => $a) {
                if ($jd >= $a['start'] && $jd < $a['end']) return ['maha' => $i, 'antar' => $j];
            }
            return ['maha' => $i, 'antar' => 8];
        }
    }
    return null;
}

/* ───────────────────────────────────────────────────────────── yogas ───── */

/**
 * The well-defined yogas this app checks. Each found yoga:
 *   ['key', 'name', 'grahas' => [...], 'detail' => plain sentence of why it applies].
 * Gajakesari and Budhaditya need no birth time; the Pancha Mahapurusha yogas
 * need the Lagna (kendras counted from it), so they are skipped without one.
 */
function as_vd_yogas(array $chart): array
{
    $g = $chart['grahas'];
    $L = $chart['lagna'];
    $name = fn(string $k) => AS_VD_GRAHA_INFO[$k]['name'];
    $rashi = fn(int $r) => AS_VD_RASHIS[$r]['skt'] . ' (' . AS_VD_RASHIS[$r]['en'] . ')';
    $out = [];

    $fromMoon = as_vd_house_from($g['jupiter']['rashi'], $g['moon']['rashi']);
    if (in_array($fromMoon, [1, 4, 7, 10], true)) {
        $out[] = ['key' => 'gajakesari', 'name' => 'Gajakesari yoga', 'grahas' => ['jupiter', 'moon'],
            'detail' => 'Jupiter is in the ' . as_vd_ordinal($fromMoon) . ' sign from the Moon, an angle (kendra) from it.'];
    }
    if ($g['sun']['rashi'] === $g['mercury']['rashi']) {
        $out[] = ['key' => 'budhaditya', 'name' => 'Budhaditya yoga', 'grahas' => ['sun', 'mercury'],
            'detail' => 'The Sun and Mercury share ' . $rashi($g['sun']['rashi']) . '.'];
    }
    if ($L) {
        $mp = ['mars' => ['ruchaka', 'Ruchaka yoga'], 'mercury' => ['bhadra', 'Bhadra yoga'], 'jupiter' => ['hamsa', 'Hamsa yoga'],
            'venus' => ['malavya', 'Malavya yoga'], 'saturn' => ['shasha', 'Shasha yoga']];
        foreach ($mp as $k => [$key, $label]) {
            $e = $g[$k];
            $strong = AS_VD_RASHIS[$e['rashi']]['lord'] === $k || AS_VD_EXALT[$k][0] === $e['rashi'];
            if ($strong && in_array($e['house'], [1, 4, 7, 10], true)) {
                $how = AS_VD_EXALT[$k][0] === $e['rashi'] ? 'exalted' : 'in its own sign';
                $out[] = ['key' => $key, 'name' => $label, 'grahas' => [$k],
                    'detail' => $name($k) . ' is ' . $how . ', ' . $rashi($e['rashi']) . ', in the ' . as_vd_ordinal($e['house']) . ' house, an angle (kendra) from the Lagna.'];
            }
        }
    }
    return $out;
}

/**
 * Mangal (Kuja) dosha check: Mars in the 1st, 2nd, 4th, 7th, 8th, or 12th
 * house counted from the Lagna, the Moon, and Venus (whole signs).
 * Returns ['from' => ['lagna' => house|null, 'moon' => house, 'venus' => house],
 *          'present' => ['lagna' => bool|null, 'moon' => bool, 'venus' => bool],
 *          'mars_own_or_exalted' => bool].
 */
function as_vd_mangal(array $chart): array
{
    $g = $chart['grahas'];
    $m = $g['mars']['rashi'];
    $houses = [1, 2, 4, 7, 8, 12];
    $from = [
        'lagna' => $chart['lagna'] ? as_vd_house_from($m, $chart['lagna']['rashi']) : null,
        'moon' => as_vd_house_from($m, $g['moon']['rashi']),
        'venus' => as_vd_house_from($m, $g['venus']['rashi']),
    ];
    $present = [];
    foreach ($from as $k => $h) $present[$k] = $h === null ? null : in_array($h, $houses, true);
    return ['from' => $from, 'present' => $present,
        'mars_own_or_exalted' => in_array($g['mars']['dignity']['key'], ['own', 'moolatrikona', 'exalted'], true)];
}

function as_vd_ordinal(int $n): string
{
    $s = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');
    return $n . $s;
}
