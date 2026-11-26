<?php
/**
 * Compatibility: synastry (two charts read against each other) and the
 * midpoint composite chart. Method and orbs: docs/SYNASTRY.md. Text:
 * includes/meanings/syn-*.php (sources in docs/SOURCES-synastry.md).
 *
 * A pairing lives in its URL, so compatibility-reading.php needs no session:
 * person A uses chart.php's parameters (n d t lat lon tz place hs) and
 * person B the same names with a "b" prefix (bn bd bt blat blon btz bplace).
 * hs (the house system) is shared. Nothing computed is ever stored; a saved
 * pairing (as_synastry_pairs) is just the two people's birth details and a label.
 *
 * Helpers are as_syn_ so they never collide with the chart layer (as_w_) or
 * the engine (as_, as_e_).
 */

require_once __DIR__ . '/western-chart.php';

/** Planets compared between the charts (the node is left out; see docs/SYNASTRY.md). */
const AS_SYN_PLANETS = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto'];
/** Fixed order for text keys: the earlier body comes first ("venus|mars"). */
const AS_SYN_ORDER = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'asc'];
const AS_SYN_OUTER = ['uranus', 'neptune', 'pluto'];
const AS_SYN_PERSONAL = ['sun', 'moon', 'mercury', 'venus', 'mars', 'asc'];
/** Inter-chart orbs: tighter than natal. */
const AS_SYN_ORB_LUMINARY = 6.0;   // either body is the Sun or the Moon
const AS_SYN_ORB_OTHER = 4.0;      // everything else, the Ascendant included
const AS_SYN_MAX_PAIRS = 50;
const AS_SYN_B_KEYS = ['n', 'd', 't', 'tu', 'lat', 'lon', 'tz', 'place'];

/* ───────────────────────────────────────────────────────── parameters ───── */

/**
 * Validate both people from $_GET / $_POST.
 * Returns ['a' => params|null, 'b' => params|null, 'errors' => ['a' => [], 'b' => []]].
 */
function as_syn_parse(array $src): array
{
    $hs = (string) ($src['hs'] ?? 'placidus');
    $aSrc = [];
    $bSrc = [];
    foreach (AS_SYN_B_KEYS as $k) {
        if (array_key_exists($k, $src)) {
            $aSrc[$k] = $src[$k];
        }
        if (array_key_exists('b' . $k, $src)) {
            $bSrc[$k] = $src['b' . $k];
        }
    }
    $aSrc['hs'] = $bSrc['hs'] = $hs;
    $pa = as_w_parse_params($aSrc);
    $pb = as_w_parse_params($bSrc);
    return ['a' => $pa['params'], 'b' => $pb['params'], 'errors' => ['a' => $pa['errors'], 'b' => $pb['errors']]];
}

/** Query string for a pairing (plus extras). */
function as_syn_query(array $a, array $b, array $extra = []): string
{
    $q = [];
    parse_str(as_w_query($a), $qa);
    parse_str(as_w_query($b), $qb);
    foreach ($qa as $k => $v) {
        $q[$k] = $v;
    }
    foreach ($qb as $k => $v) {
        if ($k !== 'hs') {
            $q['b' . $k] = $v;
        }
    }
    return http_build_query($q + $extra, '', '&', PHP_QUERY_RFC3986);
}

function as_syn_reading_url(array $a, array $b, array $extra = []): string
{
    return url('/compatibility-reading.php') . '?' . as_syn_query($a, $b, $extra);
}

/** Display names: the entered names, else "Person A" / "Person B"; never two identical. */
function as_syn_names(array $a, array $b): array
{
    $na = $a['n'] !== '' ? $a['n'] : 'Person A';
    $nb = $b['n'] !== '' ? $b['n'] : 'Person B';
    if (mb_strtolower($na) === mb_strtolower($nb)) {
        $na .= ' (A)';
        $nb .= ' (B)';
    }
    return ['a' => $na, 'b' => $nb];
}

/* ──────────────────────────────────────────────────────────── geometry ───── */

/** Midpoint of two longitudes on the shorter arc (0-360). Exactly opposite: a + 90. */
function as_syn_midpoint(float $a, float $b): float
{
    $d = as_e_wrap180($b - $a);
    if (abs(abs($d) - 180.0) < 1e-9) {
        $d = 180.0;
    }
    return as_e_norm($a + $d / 2.0);
}

/** Orb allowed for an inter-chart pair. */
function as_syn_orb_limit(string $a, string $b): float
{
    return (in_array($a, ['sun', 'moon'], true) || in_array($b, ['sun', 'moon'], true)) ? AS_SYN_ORB_LUMINARY : AS_SYN_ORB_OTHER;
}

/**
 * Is this pair read at all? Slow planets against each other (Jupiter through
 * Pluto) are shared by everyone born within a few years, so they say little
 * about two particular people; Uranus, Neptune, and Pluto count only against
 * the personal points (Sun, Moon, Mercury, Venus, Mars, Ascendant).
 */
function as_syn_pair_read(string $a, string $b): bool
{
    $outerA = in_array($a, AS_SYN_OUTER, true);
    $outerB = in_array($b, AS_SYN_OUTER, true);
    if ($outerA || $outerB) {
        return in_array($outerA ? $b : $a, AS_SYN_PERSONAL, true);
    }
    return true;
}

/** harmony | friction for an aspect between two bodies. */
function as_syn_group(string $type, string $a, string $b): string
{
    if (in_array($type, ['trine', 'sextile'], true)) {
        return 'harmony';
    }
    // Opposite an Ascendant is on that person's Descendant, the traditional
    // point of partnership, so a benefic or a light there draws people together.
    if ($type === 'opposition' && ($a === 'asc' || $b === 'asc')) {
        return in_array($a === 'asc' ? $b : $a, ['sun', 'moon', 'venus', 'jupiter'], true) ? 'harmony' : 'friction';
    }
    if ($type !== 'conjunction') {
        return 'friction';
    }
    // A conjunction takes the nature of the planets: Saturn, Uranus, and Pluto
    // weigh on a pair, and Mars stirs it, except where Mars meets Venus or Jupiter.
    $set = [$a, $b];
    foreach (['saturn', 'uranus', 'pluto'] as $hard) {
        if (in_array($hard, $set, true)) {
            return 'friction';
        }
    }
    if (in_array('mars', $set, true)) {
        $other = $a === 'mars' ? $b : $a;
        return in_array($other, ['venus', 'jupiter'], true) ? 'harmony' : 'friction';
    }
    return 'harmony';
}

/** How much a contact matters, for ordering and the summary: closeness times the bodies' weight. */
function as_syn_weight(string $a, string $b, float $orb, float $limit): float
{
    $w = ['sun' => 3, 'moon' => 3, 'venus' => 3, 'mars' => 3, 'asc' => 3, 'mercury' => 2, 'jupiter' => 2, 'saturn' => 2, 'uranus' => 1, 'neptune' => 1, 'pluto' => 1];
    return round((1.0 - $orb / ($limit + 0.5)) * ($w[$a] + $w[$b]), 3);
}

/**
 * Aspects between chart A's bodies and chart B's bodies.
 * $pa, $pb: key => longitude. Every entry: a (A's body), b (B's body), type,
 * orb, limit, group, weight. Sorted strongest first.
 */
function as_syn_inter_aspects(array $pa, array $pb): array
{
    $out = [];
    foreach ($pa as $ka => $la) {
        foreach ($pb as $kb => $lb) {
            if (!as_syn_pair_read($ka, $kb)) {
                continue;
            }
            $limit = as_syn_orb_limit($ka, $kb);
            $m = as_e_match_aspect((float) $la, (float) $lb, fn($t) => $limit);
            if ($m === null) {
                continue;
            }
            $out[] = ['a' => $ka, 'b' => $kb, 'type' => $m[0], 'orb' => round($m[2], 3), 'limit' => $limit,
                'group' => as_syn_group($m[0], $ka, $kb), 'weight' => as_syn_weight($ka, $kb, $m[2], $limit)];
        }
    }
    usort($out, fn($x, $y) => [$y['weight'], $x['orb']] <=> [$x['weight'], $y['orb']]);
    return $out;
}

/** Ecliptic longitudes for the bodies of a chart, with the Ascendant when the time is known. */
function as_syn_points(array $chart, bool $known, bool $withAsc = true): array
{
    $p = [];
    foreach (AS_SYN_PLANETS as $b) {
        $p[$b] = (float) $chart['bodies'][$b]['lon'];
    }
    if ($withAsc && $known && $chart['angles']) {
        $p['asc'] = (float) $chart['angles']['asc'];
    }
    return $p;
}

/**
 * The Moon's longitude range over the birth date (00:00 to 23:59 local),
 * for a chart without a birth time. [early, late] or null when the time is known.
 */
function as_syn_moon_range(array $p): ?array
{
    if ($p['t'] !== null) {
        return null;
    }
    $e = as_local_to_utc($p['d'], '00:00', $p['tz'])['utc'];
    $l = as_local_to_utc($p['d'], '23:59', $p['tz'])['utc'];
    return [as_body_position('moon', as_julian_day($e))['lon'], as_body_position('moon', as_julian_day($l))['lon']];
}

/**
 * Midpoint composite chart. Planets: shorter-arc midpoints. When both birth
 * times are known: composite MC = midpoint of the two MCs; its RAMC (the right
 * ascension of that MC, at the obliquity of A's birth) and the mean
 * of the two birth latitudes give the composite Ascendant and house cusps.
 */
function as_syn_composite(array $ca, array $cb, bool $bothKnown, array $pa, array $pb, string $hs): array
{
    $bodies = [];
    foreach (AS_SYN_PLANETS as $k) {
        $lon = as_syn_midpoint((float) $ca['bodies'][$k]['lon'], (float) $cb['bodies'][$k]['lon']);
        $s = as_sign($lon);
        $bodies[$k] = ['lon' => $lon, 'sign' => $s['sign'], 'degree' => $s['degree'], 'dms' => $s['dms'], 'house' => null];
    }
    $angles = null;
    $houses = null;
    $houseSystem = null;
    $houseNote = '';
    $lat = null;
    if ($bothKnown && $ca['angles'] && $cb['angles']) {
        $mc = as_syn_midpoint((float) $ca['angles']['mc'], (float) $cb['angles']['mc']);
        // as_houses() below works at chart A's moment, so use its obliquity too
        // (the two births' obliquities differ by well under 0.01°).
        $eps = as_obliquity((float) $ca['jd']);
        $ramc = as_e_norm(atan2(sin(deg2rad($mc)) * cos(deg2rad($eps)), cos(deg2rad($mc))) / AS_E_D2R);
        $lat = round(((float) $pa['lat'] + (float) $pb['lat']) / 2.0, 5);
        // as_houses() takes a moment and a longitude; pick the longitude that
        // puts the composite RAMC on the meridian at chart A's moment.
        $jd = (float) $ca['jd'];
        $geoLon = as_e_wrap180($ramc - as_sidereal_time($jd));
        $h = as_houses($jd, $lat, $geoLon, $hs === 'whole_sign' || $hs === 'equal' ? $hs : 'placidus');
        $angles = ['asc' => $h['asc'], 'mc' => $h['mc'], 'dsc' => $h['dsc'], 'ic' => $h['ic'], 'ramc' => $ramc, 'obliquity' => $eps];
        $houses = $h['cusps'];
        $houseSystem = $h['system'];
        $houseNote = $h['note'];
        foreach ($bodies as $k => $b) {
            $bodies[$k]['house'] = as_house_of($b['lon'], $houses);
        }
    }
    $pts = [];
    foreach ($bodies as $k => $b) {
        $pts[$k] = (float) $b['lon'];
    }
    if ($angles) {
        $pts['asc'] = (float) $angles['asc'];
    }
    // The composite's own aspects, same orbs as between the charts, slow pairs left out.
    $aspects = [];
    $keys = array_keys($pts);
    for ($i = 0; $i < count($keys); $i++) {
        for ($j = $i + 1; $j < count($keys); $j++) {
            $x = $keys[$i];
            $y = $keys[$j];
            if (!in_array($x, AS_SYN_PERSONAL, true) && !in_array($y, AS_SYN_PERSONAL, true)) {
                continue;
            }
            if (!as_syn_pair_read($x, $y)) {
                continue;
            }
            $limit = as_syn_orb_limit($x, $y);
            $m = as_e_match_aspect($pts[$x], $pts[$y], fn($t) => $limit);
            if ($m !== null) {
                $aspects[] = ['a' => $x, 'b' => $y, 'type' => $m[0], 'orb' => round($m[2], 3), 'group' => as_syn_group($m[0], $x, $y)];
            }
        }
    }
    usort($aspects, fn($p, $q) => $p['orb'] <=> $q['orb']);

    // Without a birth time on either side the composite Moon could sit in more than one sign.
    $moonSigns = [];
    $ra = as_syn_moon_range($pa) ?? [(float) $ca['bodies']['moon']['lon'], (float) $ca['bodies']['moon']['lon']];
    $rb = as_syn_moon_range($pb) ?? [(float) $cb['bodies']['moon']['lon'], (float) $cb['bodies']['moon']['lon']];
    foreach ($ra as $x) {
        foreach ($rb as $y) {
            $moonSigns[as_sign(as_syn_midpoint($x, $y))['sign']] = true;
        }
    }
    $moonSigns[$bodies['moon']['sign']] = true;

    return [
        'bodies' => $bodies, 'angles' => $angles, 'houses' => $houses, 'house_system' => $houseSystem,
        'house_note' => $houseNote, 'latitude' => $lat, 'aspects' => $aspects,
        'moon_signs' => array_keys($moonSigns),
    ];
}

/* ────────────────────────────────────────────────────────────── compute ───── */

/**
 * Everything compatibility-reading.php shows, from two validated parameter sets:
 *   a, b (as_w_compute results), names, known (a, b), aspects, harmony, friction,
 *   overlays (b_in_a, a_in_b: null when the host's time is unknown),
 *   compare (element and modality rows), composite, summary.
 */
function as_syn_compute(array $pa, array $pb): array
{
    $ca = as_w_compute($pa);
    $cb = as_w_compute($pb);
    $ka = $ca['time_known'];
    $kb = $cb['time_known'];
    $names = as_syn_names($pa, $pb);

    $aspects = as_syn_inter_aspects(as_syn_points($ca['chart'], $ka), as_syn_points($cb['chart'], $kb));
    foreach ($aspects as &$x) {
        $x['moon_approx'] = ($x['a'] === 'moon' && !$ka) || ($x['b'] === 'moon' && !$kb);
        $x['text'] = as_syn_aspect_text($x['a'], $x['b'], $x['type'], $names['a'], $names['b']);
    }
    unset($x);
    $harmony = array_values(array_filter($aspects, fn($x) => $x['group'] === 'harmony'));
    $friction = array_values(array_filter($aspects, fn($x) => $x['group'] === 'friction'));

    $overlays = [
        'b_in_a' => $ka ? as_syn_overlays($cb['chart'], $ca['chart']['houses'], $names['b'], $names['a']) : null,
        'a_in_b' => $kb ? as_syn_overlays($ca['chart'], $cb['chart']['houses'], $names['a'], $names['b']) : null,
    ];

    $composite = as_syn_composite($ca['chart'], $cb['chart'], $ka && $kb, $pa, $pb, $pa['hs']);

    return [
        'a' => $ca, 'b' => $cb, 'names' => $names, 'known' => ['a' => $ka, 'b' => $kb],
        'aspects' => $aspects, 'harmony' => $harmony, 'friction' => $friction,
        'overlays' => $overlays,
        'compare' => as_syn_compare($ca, $cb),
        'composite' => $composite,
        'summary' => as_syn_summary($aspects, $names),
    ];
}

/** Guest planets placed in the host's houses: [['body', 'house', 'text'], ...]. */
function as_syn_overlays(array $guestChart, array $hostCusps, string $guest, string $host): array
{
    $out = [];
    foreach (AS_SYN_PLANETS as $b) {
        $house = as_house_of((float) $guestChart['bodies'][$b]['lon'], $hostCusps);
        $text = (string) (as_m_load('syn-houses')[$b][$house] ?? '');
        $out[] = ['body' => $b, 'house' => $house, 'text' => strtr($text, ['{g}' => $guest, '{h}' => $host])];
    }
    return $out;
}

/* ───────────────────────────────────────────────────────────────── text ───── */

/**
 * Text for A's body in aspect to B's body. The stored entry is keyed by the
 * pair in AS_SYN_ORDER, with {1} the owner of the first-listed body, so A's
 * Venus to B's Mars and B's Venus to A's Mars read differently.
 */
function as_syn_aspect_text(string $bodyA, string $bodyB, string $type, string $nameA, string $nameB): string
{
    $ia = array_search($bodyA, AS_SYN_ORDER, true);
    $ib = array_search($bodyB, AS_SYN_ORDER, true);
    if ($ia === false || $ib === false) {
        return '';
    }
    if ($ia <= $ib) {
        $key = "$bodyA|$bodyB";
        $map = ['{1}' => $nameA, '{2}' => $nameB];
    } else {
        $key = "$bodyB|$bodyA";
        $map = ['{1}' => $nameB, '{2}' => $nameA];
    }
    $nature = $type === 'conjunction' ? 'conjunction' : (in_array($type, ['trine', 'sextile'], true) ? 'harmony' : 'friction');
    $all = as_m_load('syn-aspects-1') + as_m_load('syn-aspects-2');
    $text = (string) ($all[$key][$nature] ?? '');
    return $text === '' ? '' : strtr($text, $map);
}

/** One line on what the aspect type itself adds between two charts. */
function as_syn_type_note(string $type, string $a = '', string $b = ''): string
{
    if ($type === 'opposition' && ($a === 'asc' || $b === 'asc')) {
        return 'Opposite the Ascendant also means on the Descendant, the point of partnership, so this contact draws the two of you together even where it rubs.';
    }
    return [
        'conjunction' => 'A conjunction puts the two planets in the same place, so this theme is strong and hard to miss for both of you.',
        'sextile' => 'A sextile is the lighter of the easy contacts: It helps most when one of you acts on it.',
        'trine' => 'A trine is the easiest contact of all, a natural fit that asks little and is easy to take for granted.',
        'square' => 'A square tends to show up as friction over daily choices, the kind that wears or sharpens depending on how you handle it.',
        'opposition' => 'An opposition works like a mirror: Each of you sees in the other what you lack, which attracts and irritates in turn.',
    ][$type] ?? '';
}

/** Name of a body or point, Ascendant included. */
function as_syn_body_name(string $k): string
{
    return $k === 'asc' ? 'Ascendant' : as_w_body_name($k);
}

/** "Maria's Venus trine Dev's Mars". */
function as_syn_aspect_label(array $x, array $names): string
{
    return $names['a'] . "'s " . as_syn_body_name($x['a']) . ' ' . $x['type'] . ' ' . $names['b'] . "'s " . as_syn_body_name($x['b']);
}

/**
 * A plain-words summary drawn from the aspects: which way the balance leans,
 * the traditional signatures present, and the strongest threads. No score.
 * Returns ['lean' => sentence, 'signatures' => [sentences], 'top' => [aspects]].
 */
function as_syn_summary(array $aspects, array $names): array
{
    $h = 0.0;
    $f = 0.0;
    foreach ($aspects as $x) {
        if ($x['group'] === 'harmony') {
            $h += $x['weight'];
        } else {
            $f += $x['weight'];
        }
    }
    $nh = count(array_filter($aspects, fn($x) => $x['group'] === 'harmony'));
    $nf = count($aspects) - $nh;
    if (!$aspects) {
        $lean = 'Few close contacts link these two charts, so the bond is shaped less by the planets between you and more by what you each bring and choose.';
    } elseif ($h >= 1.5 * $f) {
        $lean = "The easy contacts clearly outweigh the hard ones ($nh to $nf), so a lot here tends to come naturally. The work is not to coast on it.";
    } elseif ($f >= 1.5 * $h) {
        $lean = "The hard contacts carry more weight than the easy ones ($nf to $nh), so this pairing has friction built in. Friction is also what keeps two people interested and growing, if you can talk about it.";
    } else {
        $lean = "The easy and hard contacts are fairly evenly matched ($nh easy, $nf hard): real comfort alongside real friction, as in most lasting bonds.";
    }

    $has = function (array $set1, array $set2) use ($aspects): array {
        return array_values(array_filter($aspects, fn($x) => (in_array($x['a'], $set1, true) && in_array($x['b'], $set2, true)) || (in_array($x['a'], $set2, true) && in_array($x['b'], $set1, true))));
    };
    $sig = [];
    $ease = fn(array $x) => $x['group'] === 'harmony' ? 'an easy contact' : 'a hard contact, so it pulls as much as it soothes';
    if ($x = $has(['sun'], ['moon'])) {
        $sig[] = 'A Sun-Moon contact (' . as_syn_aspect_label($x[0], $names) . ', ' . $ease($x[0]) . '), the oldest sign of a lasting bond in the comparison of charts.';
    }
    if ($x = $has(['venus'], ['mars'])) {
        $sig[] = 'A Venus-Mars contact (' . as_syn_aspect_label($x[0], $names) . ', ' . $ease($x[0]) . '), the classic signature of attraction.';
    }
    if ($x = $has(['moon'], ['moon']) ?: $has(['moon'], ['venus'])) {
        $sig[] = 'A Moon contact with ' . ($x[0]['a'] === 'moon' && $x[0]['b'] === 'moon' ? 'the other Moon' : 'Venus') . ' (' . as_syn_aspect_label($x[0], $names) . ', ' . $ease($x[0]) . '), which ties the two of you together in everyday comfort and mood.';
    }
    if ($x = array_values(array_filter($aspects, fn($y) => $y['type'] === 'opposition' && ($y['a'] === 'asc' || $y['b'] === 'asc') && $y['group'] === 'harmony'))) {
        $sig[] = 'A planet on the other person\'s Descendant (' . as_syn_aspect_label($x[0], $names) . '), the traditional point of partnership.';
    }
    if ($x = $has(['saturn'], ['sun', 'moon', 'venus'])) {
        $sig[] = 'Saturn touching a personal planet (' . as_syn_aspect_label($x[0], $names) . '): staying power and a sense of duty, with some weight to carry.';
    }
    if ($x = $has(['mercury'], ['mercury'])) {
        if ($x[0]['group'] === 'harmony') {
            $sig[] = 'Your Mercuries agree (' . as_syn_aspect_label($x[0], $names) . '), so talking things through tends to work.';
        }
    }
    return ['lean' => $lean, 'signatures' => $sig, 'top' => array_slice($aspects, 0, 3)];
}

/* ──────────────────────────────────────────────── elements and modalities ───── */

/** Rows comparing Sun, Moon, Venus, Mars, and (both times known) the Ascendant. */
function as_syn_compare(array $ca, array $cb): array
{
    $factors = [
        'sun' => 'Core purpose and style',
        'moon' => 'Emotional needs',
        'venus' => 'How each gives and receives affection',
        'mars' => 'How each acts, wants, and argues',
        'asc' => 'First impressions and approach',
    ];
    $signs = as_m_signs();
    $rows = [];
    foreach ($factors as $k => $what) {
        if ($k === 'asc') {
            if (!$ca['time_known'] || !$cb['time_known']) {
                continue;
            }
            $sa = as_sign((float) $ca['chart']['angles']['asc'])['sign'];
            $sb = as_sign((float) $cb['chart']['angles']['asc'])['sign'];
        } else {
            $sa = $ca['chart']['bodies'][$k]['sign'];
            $sb = $cb['chart']['bodies'][$k]['sign'];
        }
        $ia = $signs[strtolower($sa)];
        $ib = $signs[strtolower($sb)];
        $rows[] = [
            'body' => $k, 'what' => $what, 'sign_a' => $sa, 'sign_b' => $sb,
            'element_a' => $ia['element'], 'element_b' => $ib['element'],
            'modality_a' => $ia['modality'], 'modality_b' => $ib['modality'],
            'relation' => as_syn_sign_relation($sa, $sb),
            'element_text' => as_syn_element_text($ia['element'], $ib['element']),
            'modality_text' => as_syn_modality_text($ia['modality'], $ib['modality']),
            'approx' => $k === 'moon' && (!$ca['time_known'] || !$cb['time_known']),
        ];
    }
    return $rows;
}

/** same sign | opposite signs | n signs apart. */
function as_syn_sign_relation(string $sa, string $sb): string
{
    $d = abs(array_search($sa, AS_SIGNS, true) - array_search($sb, AS_SIGNS, true));
    $d = min($d, 12 - $d);
    return match ($d) {
        0 => 'Same sign',
        6 => 'Opposite signs',
        4 => 'Same element, four signs apart',
        default => $d . ' sign' . ($d === 1 ? '' : 's') . ' apart',
    };
}

function as_syn_element_text(string $x, string $y): string
{
    if ($x === $y) {
        return [
            'Fire' => 'Both fire: Shared enthusiasm and quick starts, and two tempers that flare at the same time.',
            'Earth' => 'Both earth: A shared practical streak and patience, and a risk of settling into routine without noticing.',
            'Air' => 'Both air: Easy conversation and shared ideas, and a habit of talking about feelings rather than feeling them.',
            'Water' => 'Both water: Deep, wordless understanding, and moods that can feed each other.',
        ][$x];
    }
    $pair = [$x, $y];
    sort($pair);
    return [
        'Air|Fire' => 'Fire and air feed each other: Ideas turn into action and action into new ideas. Watch for both of you skipping the follow-through.',
        'Earth|Water' => 'Earth and water make a good garden: One gives shape and the other gives feeling. The risk is getting stuck in comfort.',
        'Earth|Fire' => 'Fire and earth run at different speeds: One wants to start now, the other wants a plan. Each supplies what the other lacks once you stop racing.',
        'Fire|Water' => 'Fire and water are the most different pair: Bold action meets deep feeling. It can steam or it can warm, depending on how gently you each speak.',
        'Air|Earth' => 'Air and earth think differently: One lives in ideas, the other in what is real and touchable. Respect for the other way of knowing is the bridge.',
        'Air|Water' => 'Air and water: One wants to talk it through, the other needs to feel it through. Patience with the other approach keeps this from turning into misunderstanding.',
    ][implode('|', $pair)];
}

function as_syn_modality_text(string $x, string $y): string
{
    if ($x === $y) {
        return [
            'Cardinal' => 'Both cardinal: Two starters who each like to set the direction, so take turns leading.',
            'Fixed' => 'Both fixed: Loyal and steady, and just as stubborn when you disagree.',
            'Mutable' => 'Both mutable: Flexible and easy to be around, though decisions can drift with no one to pin them down.',
        ][$x];
    }
    $pair = [$x, $y];
    sort($pair);
    return [
        'Cardinal|Fixed' => 'Cardinal and fixed: One starts and the other sustains, a useful pairing when neither tries to rush or stall the other.',
        'Cardinal|Mutable' => 'Cardinal and mutable: One sets the course and the other adapts it, which works well as long as plans can bend.',
        'Fixed|Mutable' => 'Fixed and mutable: One holds steady and the other keeps things moving, a good balance between staying power and change.',
    ][implode('|', $pair)];
}

/** What a composite planet stands for in the relationship (for the composite's aspects). */
function as_syn_composite_role(string $k): string
{
    return [
        'sun' => 'the sense of purpose', 'moon' => 'the emotional life', 'mercury' => 'the way you talk and decide',
        'venus' => 'the affection', 'mars' => 'the drive and the way you fight',
        'jupiter' => 'the optimism and growth', 'saturn' => 'the commitments and limits',
        'uranus' => 'the need for freedom and change', 'neptune' => 'the shared ideals',
        'pluto' => 'the intensity', 'asc' => 'the face you show as a pair',
    ][$k] ?? $k;
}

/** Composed text for an aspect within the composite chart. */
function as_syn_composite_aspect_text(array $x): string
{
    $ra = as_syn_composite_role($x['a']);
    $rb = as_syn_composite_role($x['b']);
    if ($x['type'] === 'conjunction') {
        return "In this relationship, $ra and $rb are fused: One is rarely stirred without the other.";
    }
    if ($x['group'] === 'harmony') {
        return "In this relationship, $ra and $rb support each other. It is one of the things this bond does without trying.";
    }
    return "In this relationship, $ra and $rb pull against each other, so this is where the two of you keep having to negotiate.";
}

/* ───────────────────────────────────────────────────────────────── wheel ───── */

/**
 * The bi-wheel as inline SVG: chart A inside (with A's houses when its time is
 * known), chart B in the outer ring, and lines for the inter-chart aspects
 * (at most $maxLines, strongest first). A's Ascendant on the left; without
 * A's time, 0° Aries is on the left.
 */
function as_syn_biwheel_svg(array $ca, array $cb, bool $ka, bool $kb, array $aspects, array $names, int $maxLines = 14): string
{
    $C = 340.0;
    $rOut = 300.0;
    $rZin = 258.0;
    $rSign = 279.0;
    $rMid = 196.0;
    $rB = 236.0;
    $rBd = 211.0;
    $rA = 174.0;
    $rAd = 147.0;
    $rAsp = 120.0;
    $rHouseNum = 129.0;
    $inkA = '#1c1917';
    $inkB = '#0f766e';

    $houses = $ka ? ($ca['houses'] ?? null) : null;
    $angles = $ka ? ($ca['angles'] ?? null) : null;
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

    $o = [];
    $o[] = '<svg viewBox="0 0 680 680" xmlns="http://www.w3.org/2000/svg" role="img" class="w-full h-auto"'
        . ' aria-label="' . htmlspecialchars('Bi-wheel: ' . $names['a'] . ' inside, ' . $names['b'] . ' outside', ENT_QUOTES) . '"'
        . ' font-family="\'Apple Symbols\',\'Segoe UI Symbol\',\'Noto Sans Symbols 2\',\'Noto Sans Symbols\',\'DejaVu Sans\',sans-serif">';
    $o[] = '<circle cx="340" cy="340" r="' . $rOut . '" fill="#fff" stroke="#57534e" stroke-width="1.5"/>';
    $i = 0;
    foreach (as_m_signs() as $s) {
        $l0 = $i * 30.0;
        $l1 = $l0 + 30.0;
        [$ax, $ay] = $xy($l0, $rOut);
        [$bx, $by] = $xy($l1, $rOut);
        [$cx, $cy] = $xy($l1, $rZin);
        [$dx, $dy] = $xy($l0, $rZin);
        $o[] = "<path d=\"M$ax $ay A$rOut $rOut 0 0 0 $bx $by L$cx $cy A$rZin $rZin 0 0 1 $dx $dy Z\" fill=\"{$elFill[$s['element']]}\" stroke=\"#a8a29e\" stroke-width=\"1\"/>";
        [$gx, $gy] = $xy($l0 + 15.0, $rSign);
        $o[] = "<text x=\"$gx\" y=\"$gy\" font-size=\"27\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"{$elInk[$s['element']]}\">" . as_w_glyph($s['glyph']) . '</text>';
        $i++;
    }
    $ticks = [];
    for ($d = 0; $d < 360; $d += 5) {
        $ticks[] = $line((float) $d, $rZin, $rZin - ($d % 10 === 0 ? 7 : 4), '');
    }
    $o[] = '<g stroke="#a8a29e" stroke-width="0.8">' . implode('', $ticks) . '</g>';
    $o[] = '<circle cx="340" cy="340" r="' . $rZin . '" fill="#f0fdfa" fill-opacity="0.45" stroke="#78716c" stroke-width="1"/>';
    $o[] = '<circle cx="340" cy="340" r="' . $rMid . '" fill="#fff" stroke="#78716c" stroke-width="1"/>';
    $o[] = '<circle cx="340" cy="340" r="' . $rAsp . '" fill="#fafaf9" stroke="#a8a29e" stroke-width="1"/>';

    if ($houses) {
        for ($h = 1; $h <= 12; $h++) {
            $cusp = (float) $houses[$h];
            if (!in_array($h, [1, 4, 7, 10], true)) {
                $o[] = $line($cusp, $rAsp, $rMid, 'stroke="#a8a29e" stroke-width="1"');
            }
            $next = (float) $houses[$h % 12 + 1];
            $span = fmod($next - $cusp + 360.0, 360.0);
            [$hx, $hy] = $xy($cusp + $span / 2, $rHouseNum);
            $o[] = "<text x=\"$hx\" y=\"$hy\" font-size=\"13\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"#a8a29e\">$h</text>";
        }
    }
    if ($angles) {
        foreach (['asc' => 'AC', 'mc' => 'MC', 'dsc' => 'DC', 'ic' => 'IC'] as $k => $lab) {
            $lon = (float) $angles[$k];
            $major = $k === 'asc' || $k === 'mc';
            $o[] = $line($lon, $rAsp, $major ? $rOut + 10 : $rMid, 'stroke="#44403c" stroke-width="' . ($major ? '2.2' : '1.5') . '"');
            if ($major) {
                [$tx, $ty] = $xy($lon, $rOut + 24);
                $o[] = "<text x=\"$tx\" y=\"$ty\" font-size=\"17\" font-weight=\"700\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"$inkA\">$lab</text>";
            }
        }
    }

    // Aspect lines between A's (inner) and B's (outer) positions, drawn on the inner circle.
    $pa = as_syn_points($ca, $ka);
    $pb = as_syn_points($cb, $kb);
    $lines = [];
    foreach (array_slice($aspects, 0, $maxLines) as $x) {
        if (!isset($pa[$x['a']], $pb[$x['b']])) {
            continue;
        }
        $w = max(0.8, 2.4 - 0.3 * (float) $x['orb']);
        $col = $x['group'] === 'harmony' ? '#4338ca' : '#c2410c';
        if ($x['type'] === 'conjunction') {
            $mid = as_syn_midpoint($pa[$x['a']], $pb[$x['b']]);
            [$mx, $my] = $xy($mid, $rAsp);
            $lines[] = "<circle cx=\"$mx\" cy=\"$my\" r=\"4.5\" fill=\"$col\" opacity=\"0.85\"/>";
            continue;
        }
        [$x1, $y1] = $xy($pa[$x['a']], $rAsp);
        [$x2, $y2] = $xy($pb[$x['b']], $rAsp);
        $dash = $x['moon_approx'] ?? false ? ' stroke-dasharray="5 4"' : '';
        $lines[] = "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"$col\" stroke-width=\"" . round($w, 2) . "\" stroke-opacity=\"0.8\"$dash/>";
    }
    $o[] = '<g>' . implode('', $lines) . '</g>';

    // Planet rings
    $ring = function (array $chart, bool $known, float $rTick0, float $rGlyph, float $rDeg, float $minGap, string $ink, string $who) use ($xy, $line): array {
        $o = [];
        $lons = [];
        foreach (AS_SYN_PLANETS as $b) {
            $lons[$b] = (float) $chart['bodies'][$b]['lon'];
        }
        $disp = as_w_spread($lons, $minGap);
        foreach ($lons as $b => $lon) {
            $body = $chart['bodies'][$b];
            $dl = $disp[$b];
            $o[] = $line($lon, $rTick0, $rTick0 - 9, 'stroke="' . $ink . '" stroke-width="1.6"');
            if (abs(as_e_wrap180($dl - $lon)) > 0.8) {
                [$x1, $y1] = $xy($lon, $rTick0 - 9);
                [$x2, $y2] = $xy($dl, $rGlyph + 13);
                $o[] = "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"#a8a29e\" stroke-width=\"1\"/>";
            }
            [$px, $py] = $xy($dl, $rGlyph);
            $approx = ($b === 'moon' && !$known) ? ' (approximate, no birth time)' : '';
            $o[] = "<text x=\"$px\" y=\"$py\" font-size=\"25\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"$ink\"><title>"
                . htmlspecialchars($who . "'s " . as_w_body_name($b) . ' ' . as_w_pos($lon) . ($body['retrograde'] ? ' retrograde' : '') . $approx, ENT_QUOTES)
                . '</title>' . as_w_body_glyph($b) . '</text>';
            [$lx, $ly] = $xy($dl, $rDeg);
            $deg = (int) floor($body['degree']);
            $o[] = "<text x=\"$lx\" y=\"$ly\" font-size=\"14\" font-weight=\"600\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"$ink\">{$deg}°</text>";
        }
        return $o;
    };
    $o = array_merge($o, $ring($cb, $kb, $rZin, $rB, $rBd, 10.5, $inkB, $names['b']));
    $o = array_merge($o, $ring($ca, $ka, $rMid, $rA, $rAd, 13.5, $inkA, $names['a']));
    if ($kb && $cb['angles']) {
        $bAsc = (float) $cb['angles']['asc'];
        $o[] = $line($bAsc, $rZin, $rMid, 'stroke="' . $inkB . '" stroke-width="1.6" stroke-dasharray="4 3"');
        [$tx, $ty] = $xy($bAsc, $rOut + 24);
        $o[] = "<text x=\"$tx\" y=\"$ty\" font-size=\"14\" font-weight=\"700\" font-family=\"system-ui,sans-serif\" text-anchor=\"middle\" dominant-baseline=\"central\" fill=\"$inkB\"><title>"
            . htmlspecialchars($names['b'] . "'s Ascendant " . as_w_pos($bAsc), ENT_QUOTES) . '</title>AC</text>';
        $o[] = $line($bAsc, $rOut, $rOut + 12, 'stroke="' . $inkB . '" stroke-width="2"');
    }
    $o[] = '</svg>';
    return implode("\n", $o);
}

/* ───────────────────────────────────────────────────────── saved pairs ───── */

/** Columns for one person: prefix a_ or b_. */
function as_syn_person_cols(array $p, string $px): array
{
    return [
        $px . 'name' => $p['n'], $px . 'birth_date' => $p['d'], $px . 'birth_time' => $p['t'] === null ? null : $p['t'] . ':00',
        $px . 'time_known' => $p['t'] === null ? 0 : 1, $px . 'place_label' => $p['place'],
        $px . 'lat' => $p['lat'], $px . 'lon' => $p['lon'], $px . 'timezone' => $p['tz'],
    ];
}

/** Parameters for person a or b of a saved row. */
function as_syn_row_params(array $r, string $who): array
{
    $px = $who . '_';
    return as_w_row_to_params([
        'name' => $r[$px . 'name'], 'birth_date' => $r[$px . 'birth_date'], 'birth_time' => $r[$px . 'birth_time'],
        'time_known' => $r[$px . 'time_known'], 'lat' => $r[$px . 'lat'], 'lon' => $r[$px . 'lon'],
        'timezone' => $r[$px . 'timezone'], 'place_label' => $r[$px . 'place_label'], 'house_system' => $r['house_system'],
    ]);
}

function as_syn_user_pairs(int $userId): array
{
    $st = getDB()->prepare('SELECT * FROM as_synastry_pairs WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}

function as_syn_get_pair(int $userId, int $id): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_synastry_pairs WHERE id = ? AND user_id = ?');
    $st->execute([$id, $userId]);
    return $st->fetch() ?: null;
}

/** A saved pairing with exactly these two people (in this order), if any. */
function as_syn_find_pair(int $userId, array $a, array $b): ?array
{
    $where = [];
    $args = [$userId];
    foreach (['a' => $a, 'b' => $b] as $who => $p) {
        $where[] = "{$who}_birth_date = ? AND {$who}_time_known = ? AND " . ($p['t'] === null ? "{$who}_birth_time IS NULL" : "{$who}_birth_time = ?")
            . " AND ABS({$who}_lat - ?) < 0.0001 AND ABS({$who}_lon - ?) < 0.0001 AND {$who}_timezone = ?";
        array_push($args, $p['d'], $p['t'] === null ? 0 : 1);
        if ($p['t'] !== null) {
            $args[] = $p['t'] . ':00';
        }
        array_push($args, $p['lat'], $p['lon'], $p['tz']);
    }
    $st = getDB()->prepare('SELECT * FROM as_synastry_pairs WHERE user_id = ? AND ' . implode(' AND ', $where) . ' ORDER BY id LIMIT 1');
    $st->execute($args);
    return $st->fetch() ?: null;
}

/** Save a pairing (or return the identical one already saved). Returns its id, or 0 at the cap. */
function as_syn_save_pair(int $userId, array $a, array $b, string $label): int
{
    $existing = as_syn_find_pair($userId, $a, $b);
    if ($existing) {
        return (int) $existing['id'];
    }
    $db = getDB();
    $st = $db->prepare('SELECT COUNT(*) FROM as_synastry_pairs WHERE user_id = ?');
    $st->execute([$userId]);
    if ((int) $st->fetchColumn() >= AS_SYN_MAX_PAIRS) {
        return 0;
    }
    $label = as_w_clean_text($label, 80);
    if ($label === '') {
        $n = as_syn_names($a, $b);
        $label = mb_substr($n['a'] . ' & ' . $n['b'], 0, 80);
    }
    $cols = ['user_id' => $userId, 'label' => $label, 'house_system' => $a['hs']] + as_syn_person_cols($a, 'a_') + as_syn_person_cols($b, 'b_');
    $db->prepare('INSERT INTO as_synastry_pairs (' . implode(', ', array_keys($cols)) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
        ->execute(array_values($cols));
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/**
 * Save the pairing a visitor asked to keep before signing in
 * ($_SESSION['as_pending_synastry'], set by compatibility-reading.php).
 * Returns its id, or 0 when nothing valid was pending (or at the cap).
 */
function claimPendingSynastry(int $userId): int
{
    $pending = $_SESSION['as_pending_synastry'] ?? null;
    unset($_SESSION['as_pending_synastry']);
    if (!is_array($pending) || !is_array($pending['a'] ?? null) || !is_array($pending['b'] ?? null)) {
        return 0;
    }
    $src = [];
    foreach (['a' => '', 'b' => 'b'] as $who => $px) {
        foreach (AS_SYN_B_KEYS as $k) {
            if ($k === 'tu') {
                continue;
            }
            $v = $pending[$who][$k] ?? '';
            $src[$px . $k] = $v === null ? '' : $v;
        }
    }
    $src['hs'] = (string) ($pending['a']['hs'] ?? 'placidus');
    $parsed = as_syn_parse($src);
    if (!$parsed['a'] || !$parsed['b']) {
        return 0;
    }
    return as_syn_save_pair($userId, $parsed['a'], $parsed['b'], (string) ($pending['label'] ?? ''));
}
