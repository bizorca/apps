<?php
/**
 * Geomancy engine (Western/European geomancy).
 *
 * Pure functions, `as_gm_` prefix: no database, no output, no globals beyond a
 * static cache for includes/meanings/gm-*.php. Method, sources, and every
 * choice are in docs/GEOMANCY.md.
 *
 * A figure is an int 0..15 read head to feet: bit 8 is the head, 4 the neck,
 * 2 the body, 1 the feet, and a set bit is a single point (an odd line). So
 * Via (one point in every line) is 15 and Populus (two in every line) is 0.
 * Adding two figures line by line (odd + odd = even, odd + even = odd) is XOR.
 *
 * Contract:
 *   as_gm_figures(): array                 0..15 => figure (see gm-figures.php)
 *   as_gm_houses(): array                  1..12 => house
 *   as_gm_cast(): array                    four random Mothers => chart
 *   as_gm_from_counts(array $counts): array   16 row counts (sand marks) => chart
 *   as_gm_chart(array $mothers): array     the whole shield and house chart
 *   as_gm_encode(array $mothers): string   'F0A5' (one hex digit per Mother)
 *   as_gm_decode(string $code): ?array     the inverse, or null
 *   as_gm_judgment(array $chart, int $house): array   the reading for a topic house (0 = general)
 *
 * Helpers: as_gm_figure(int), as_gm_by_slug(string), as_gm_rows(int),
 *   as_gm_points(int), as_gm_add(int, int), as_gm_invert(int),
 *   as_gm_opposite(int), as_gm_perfection(array, int), as_gm_company(int, int),
 *   as_gm_passing(array, int, int), as_gm_way_of_point(array).
 */

const AS_GM_BITS = [1 => 8, 2 => 4, 3 => 2, 4 => 1];   // line (1 head .. 4 feet) => bit
const AS_GM_LINE_NAMES = [1 => 'head', 2 => 'neck', 3 => 'body', 4 => 'feet'];

/** Shield positions, their labels, and the two figures each is added from. */
const AS_GM_POSITIONS = [
    'M1' => 'First Mother', 'M2' => 'Second Mother', 'M3' => 'Third Mother', 'M4' => 'Fourth Mother',
    'D1' => 'First Daughter', 'D2' => 'Second Daughter', 'D3' => 'Third Daughter', 'D4' => 'Fourth Daughter',
    'N1' => 'First Niece', 'N2' => 'Second Niece', 'N3' => 'Third Niece', 'N4' => 'Fourth Niece',
    'RW' => 'Right Witness', 'LW' => 'Left Witness', 'J' => 'Judge', 'R' => 'Reconciler',
];
const AS_GM_PARENTS = [
    'N1' => ['M1', 'M2'], 'N2' => ['M3', 'M4'], 'N3' => ['D1', 'D2'], 'N4' => ['D3', 'D4'],
    'RW' => ['N1', 'N2'], 'LW' => ['N3', 'N4'], 'J' => ['RW', 'LW'], 'R' => ['J', 'M1'],
];
/** House => shield position, the order Agrippa gives as "the common manner observed by Geomancers". */
const AS_GM_HOUSE_POS = [1 => 'M1', 'M2', 'M3', 'M4', 'D1', 'D2', 'D3', 'D4', 'N1', 'N2', 'N3', 'N4'];

/* ─────────────────────────────────────────────────────────────── data ───── */

/** All sixteen figures, keyed by id, with id, rows, and points added. Cached. */
function as_gm_figures(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $data = require __DIR__ . '/meanings/gm-figures.php';
    ksort($data);
    $out = [];
    foreach ($data as $id => $f) {
        $f['id'] = $id;
        $f['rows'] = as_gm_rows($id);
        $f['points'] = array_sum($f['rows']);
        $out[$id] = $f;
    }
    return $cache = $out;
}

function as_gm_figure(int $id): array {
    $all = as_gm_figures();
    if (!isset($all[$id])) throw new InvalidArgumentException("No figure $id");
    return $all[$id];
}

/** Figure id for a slug such as 'fortuna-major', or null. */
function as_gm_by_slug(string $slug): ?int {
    foreach (as_gm_figures() as $id => $f) {
        if ($f['slug'] === $slug) return $id;
    }
    return null;
}

/** The twelve houses, 1..12. Cached. */
function as_gm_houses(): array {
    static $cache = null;
    if ($cache === null) $cache = require __DIR__ . '/meanings/gm-houses.php';
    return $cache;
}

/* ─────────────────────────────────────────────────────────── figures ───── */

/** Points in each line, head first: [1 => 1|2, 2 => .., 3 => .., 4 => ..]. */
function as_gm_rows(int $id): array {
    if ($id < 0 || $id > 15) throw new InvalidArgumentException("No figure $id");
    $rows = [];
    foreach (AS_GM_BITS as $line => $bit) $rows[$line] = ($id & $bit) ? 1 : 2;
    return $rows;
}

/** Total points (4 to 8). */
function as_gm_points(int $id): int {
    return array_sum(as_gm_rows($id));
}

/** Figure id from four line counts, head first. Any positive count works: Only odd or even matters. */
function as_gm_from_rows(array $rows): int {
    $rows = array_values($rows);
    if (count($rows) !== 4) throw new InvalidArgumentException('A figure has four lines');
    $id = 0;
    foreach ($rows as $i => $n) {
        if (!is_int($n) || $n < 1) throw new InvalidArgumentException('Line counts must be positive integers');
        if ($n % 2 === 1) $id |= AS_GM_BITS[$i + 1];
    }
    return $id;
}

/** Add two figures line by line: odd + odd and even + even make even, odd + even makes odd. */
function as_gm_add(int $a, int $b): int {
    return ($a ^ $b) & 15;
}

/** The figure turned upside down (feet become head). */
function as_gm_invert(int $id): int {
    $out = 0;
    foreach (AS_GM_BITS as $line => $bit) {
        if ($id & $bit) $out |= AS_GM_BITS[5 - $line];
    }
    return $out;
}

/**
 * The traditional opposite: the figure turned upside down, or, for the four
 * figures that read the same either way (Via, Populus, Carcer, Conjunctio),
 * its complement (every line flipped).
 */
function as_gm_opposite(int $id): int {
    $inv = as_gm_invert($id);
    return $inv !== $id ? $inv : (~$id & 15);
}

/* ──────────────────────────────────────────────────────────── casting ───── */

/** Four Mothers drawn with random_int (each of the 16 figures equally likely, as with fair marks). */
function as_gm_cast(): array {
    return as_gm_chart([random_int(0, 15), random_int(0, 15), random_int(0, 15), random_int(0, 15)]);
}

/**
 * The chart from sixteen lines of marks, as in the traditional method: lines
 * 1-4 make the First Mother (head to feet), 5-8 the Second, and so on. Each
 * count is the number of marks in a line; only odd or even matters.
 */
function as_gm_from_counts(array $counts): array {
    $counts = array_values($counts);
    if (count($counts) !== 16) throw new InvalidArgumentException('Sixteen lines of marks are needed');
    $mothers = [];
    for ($m = 0; $m < 4; $m++) $mothers[] = as_gm_from_rows(array_slice($counts, $m * 4, 4));
    return as_gm_chart($mothers);
}

/**
 * Derive the whole chart from the four Mothers.
 *   Daughters: Daughter n is line n of each Mother in turn (the Mothers' heads make the First Daughter).
 *   Nieces: Mothers 1+2, 3+4, Daughters 1+2, 3+4.
 *   Witnesses: Right = Nieces 1+2, Left = Nieces 3+4. Judge = Right + Left.
 *   Reconciler (Sentence): Judge + First Mother.
 *   Houses 1-12: Mothers, Daughters, Nieces in order.
 *
 * Returns ['code', 'pos' => ['M1' => id, ..., 'R' => id], 'houses' => [1..12 => id],
 *          'mothers', 'daughters', 'nieces' (each [1..4]), 'right_witness', 'left_witness',
 *          'judge', 'reconciler'].
 */
function as_gm_chart(array $mothers): array {
    $mothers = array_values($mothers);
    if (count($mothers) !== 4) throw new InvalidArgumentException('A chart needs four Mothers');
    foreach ($mothers as $i => $m) {
        if (!is_int($m) || $m < 0 || $m > 15) throw new InvalidArgumentException('Mothers must be figures 0-15');
    }
    $pos = [];
    foreach ($mothers as $i => $m) $pos['M' . ($i + 1)] = $m;
    for ($d = 1; $d <= 4; $d++) {
        $bit = AS_GM_BITS[$d];
        $rows = [];
        foreach ($mothers as $m) $rows[] = ($m & $bit) ? 1 : 2;
        $pos['D' . $d] = as_gm_from_rows($rows);
    }
    foreach (['N1', 'N2', 'N3', 'N4', 'RW', 'LW', 'J', 'R'] as $p) {
        [$a, $b] = AS_GM_PARENTS[$p];
        $pos[$p] = as_gm_add($pos[$a], $pos[$b]);
    }
    $houses = [];
    foreach (AS_GM_HOUSE_POS as $h => $p) $houses[$h] = $pos[$p];
    $pick = fn(string $prefix) => [1 => $pos[$prefix . '1'], $pos[$prefix . '2'], $pos[$prefix . '3'], $pos[$prefix . '4']];
    return [
        'code'          => as_gm_encode($mothers),
        'pos'           => $pos,
        'houses'        => $houses,
        'mothers'       => $pick('M'),
        'daughters'     => $pick('D'),
        'nieces'        => $pick('N'),
        'right_witness' => $pos['RW'],
        'left_witness'  => $pos['LW'],
        'judge'         => $pos['J'],
        'reconciler'    => $pos['R'],
    ];
}

/** Four Mothers as four uppercase hex digits, First Mother first ('F0A5'). 16 bits in all. */
function as_gm_encode(array $mothers): string {
    $s = '';
    foreach (array_values($mothers) as $m) $s .= strtoupper(dechex($m & 15));
    return $s;
}

/** Mothers from a four-hex-digit code (either case), or null if it is not one. */
function as_gm_decode(string $code): ?array {
    if (!preg_match('/^[0-9A-Fa-f]{4}$/', $code)) return null;
    return array_map('hexdec', str_split($code));
}

/* ────────────────────────────────────────────────────────── judgment ───── */

/** The two houses either side of $h on the wheel (12 and 1 are neighbors). */
function as_gm_neighbors(int $h): array {
    return [$h === 1 ? 12 : $h - 1, $h === 12 ? 1 : $h + 1];
}

/**
 * The modes of perfection between the querent (house 1) and the quesited
 * house $q (2..12). Each mode found is ['mode', 'houses' => [...], 'figure'
 * (id or null), 'by' ('querent'|'quesited'|null)], strongest first:
 *   occupation   the same figure in house 1 and house q
 *   conjunction  the querent's figure in a house next to q (by querent), or
 *                the quesited's figure in a house next to 1 (by quesited)
 *   mutation     the two figures side by side in two other neighboring houses
 *   translation  one figure in a house next to 1 and again in a house next to q
 * Houses 1 and q themselves never count as the neighbors. Returns
 * ['querent', 'quesited', 'modes', 'perfects' (bool)].
 */
function as_gm_perfection(array $chart, int $q): array {
    if ($q < 2 || $q > 12) throw new InvalidArgumentException('The quesited house must be 2-12');
    $H = $chart['houses'];
    $a = $H[1];
    $b = $H[$q];
    $modes = [];
    if ($a === $b) $modes[] = ['mode' => 'occupation', 'houses' => [1, $q], 'figure' => $a, 'by' => null];

    $nearQ = array_values(array_diff(as_gm_neighbors($q), [1, $q]));
    $near1 = array_values(array_diff(as_gm_neighbors(1), [1, $q]));
    foreach ($nearQ as $h) {
        if ($H[$h] === $a) $modes[] = ['mode' => 'conjunction', 'houses' => [$h], 'figure' => $a, 'by' => 'querent'];
    }
    foreach ($near1 as $h) {
        if ($H[$h] === $b && $a !== $b) $modes[] = ['mode' => 'conjunction', 'houses' => [$h], 'figure' => $b, 'by' => 'quesited'];
    }
    if ($a !== $b) {
        for ($h = 1; $h <= 12; $h++) {
            $n = $h === 12 ? 1 : $h + 1;
            if (in_array($h, [1, $q], true) || in_array($n, [1, $q], true)) continue;
            if (($H[$h] === $a && $H[$n] === $b) || ($H[$h] === $b && $H[$n] === $a)) {
                $modes[] = ['mode' => 'mutation', 'houses' => [$h, $n], 'figure' => null, 'by' => null];
            }
        }
    }
    foreach ($near1 as $h1) {
        foreach ($nearQ as $hq) {
            if ($h1 === $hq) continue;
            $x = $H[$h1];
            if ($x === $H[$hq] && $x !== $a && $x !== $b) {
                $modes[] = ['mode' => 'translation', 'houses' => [$h1, $hq], 'figure' => $x, 'by' => null];
            }
        }
    }
    return ['querent' => $a, 'quesited' => $b, 'modes' => $modes, 'perfects' => (bool) $modes];
}

/**
 * Company between the two figures of a house pair (1-2, 3-4, ... 11-12):
 *   simple       the same figure
 *   compound     opposite figures (as_gm_opposite)
 *   demi_simple  different figures of the same planet
 *   capitular    the same head line (and none of the above)
 * or null for no company.
 */
function as_gm_company(int $a, int $b): ?string {
    if ($a === $b) return 'simple';
    if (as_gm_opposite($a) === $b) return 'compound';
    if (as_gm_figure($a)['planet'] === as_gm_figure($b)['planet']) return 'demi_simple';
    if (($a & 8) === ($b & 8)) return 'capitular';
    return null;
}

/** The pair a house belongs to: 1 and 2, 3 and 4, and so on. */
function as_gm_pair(int $h): array {
    $first = $h % 2 === 1 ? $h : $h - 1;
    return [$first, $first + 1];
}

/** Every other house (1..12, excluding $from) where figure $fig also appears. */
function as_gm_passing(array $chart, int $fig, int $from): array {
    $out = [];
    foreach ($chart['houses'] as $h => $f) {
        if ($h !== $from && $f === $fig) $out[] = $h;
    }
    return $out;
}

/**
 * The Way of the Point: from the Judge, climb to each parent whose head line
 * matches the Judge's head line, and keep climbing while it matches. Each path
 * is a list of positions from 'J' upward; it stops where neither parent
 * matches or at the top row. Returns [] when neither Witness matches (the
 * matter is what it appears to be).
 */
function as_gm_way_of_point(array $chart): array {
    $pos = $chart['pos'];
    $head = $pos['J'] & 8;
    $paths = [];
    $walk = function (array $path) use (&$walk, &$paths, $pos, $head) {
        $at = end($path);
        $parents = AS_GM_PARENTS[$at] ?? null;
        $next = $parents ? array_values(array_filter($parents, fn($p) => ($pos[$p] & 8) === $head)) : [];
        if (!$next) {
            if (count($path) > 1) $paths[] = $path;
            return;
        }
        foreach ($next as $p) $walk(array_merge($path, [$p]));
    };
    $walk(['J']);
    return $paths;
}

/** The house a top-row or Niece position fills, or null (Witnesses, Judge). */
function as_gm_pos_house(string $p): ?int {
    $h = array_search($p, AS_GM_HOUSE_POS, true);
    return $h === false ? null : (int) $h;
}

/** 1 good, 0 mixed, -1 bad. */
function as_gm_score(int $id): int {
    $n = as_gm_figure($id)['nature'];
    return $n === 'good' ? 1 : ($n === 'bad' ? -1 : 0);
}

/**
 * The full reading for a chart and a topic house: 0 = a general question
 * (the Judge and Witnesses only), 1 = a question about yourself, 2..12 = a
 * question about that house, judged by perfection.
 *
 * Returns ['house', 'outcome', 'headline', 'summary', 'perfection' (or null),
 * 'perfection_text' => [strings], 'witnesses' => string, 'reconciler' =>
 * ['used' (bool), 'text'], 'company' => [['pair', 'type', 'text'], ...],
 * 'passing' => ['querent' => [houses], 'quesited' => [houses]], 'way' => paths,
 * 'way_text', 'warnings' => [strings]].
 */
function as_gm_judgment(array $chart, int $house): array {
    if ($house < 0 || $house > 12) throw new InvalidArgumentException('The topic house must be 0-12');
    $H = $chart['houses'];
    $houses = as_gm_houses();
    $J = as_gm_figure($chart['judge']);
    $R = as_gm_figure($chart['reconciler']);
    $rw = $chart['right_witness'];
    $lw = $chart['left_witness'];
    $js = as_gm_score($chart['judge']);
    $name = fn(int $id) => as_gm_figure($id)['name'] . ' (' . as_gm_figure($id)['english'] . ')';
    $hn = fn(int $h) => 'house ' . $h . ' (' . strtolower($houses[$h]['label']) . ')';
    $natureWord = fn(int $id) => ['good' => 'favorable', 'bad' => 'unfavorable', 'mixed' => 'mixed'][as_gm_figure($id)['nature']];

    // Witnesses: the right is the querent's side and the past, the left the other side and the future.
    $ws = [as_gm_score($rw), as_gm_score($lw)];
    $witnessText = 'The Right Witness, ' . $name($rw) . ', is ' . $natureWord($rw) . ' and shows your side of the matter and how it began. '
        . 'The Left Witness, ' . $name($lw) . ', is ' . $natureWord($lw) . ' and shows the other side and where it is heading. ';
    if ($ws[0] > 0 && $ws[1] > 0) $witnessText .= 'Both are favorable: The matter began well and keeps going well.';
    elseif ($ws[0] < 0 && $ws[1] < 0) $witnessText .= 'Both are unfavorable, so whatever the Judge says comes out of a difficult process.';
    elseif ($ws[0] > $ws[1]) $witnessText .= 'The story starts better than it continues: Expect the road ahead to be rougher than the road behind.';
    elseif ($ws[0] < $ws[1]) $witnessText .= 'The story improves as it goes: A hard or uncertain start gives way to something better.';
    else $witnessText .= 'Neither leans clearly one way, so the Judge carries the answer.';

    $perf = null;
    $perfText = [];
    $warnings = [];
    if ($H[1] === 4 || $H[1] === 14) {
        $warnings[] = as_gm_figure($H[1])['name'] . ' stands in the first house. Many later geomancers (not Agrippa) took this as a sign that the question was asked in the wrong spirit or at the wrong time, and set the chart aside to ask again another day.';
    }

    if ($house >= 2) {
        $perf = as_gm_perfection($chart, $house);
        foreach ($perf['modes'] as $m) {
            if ($m['mode'] === 'occupation') {
                $perfText[] = 'Occupation: The same figure, ' . $name($m['figure']) . ', holds both your first house and ' . $hn($house) . '. You and the matter already share ground, the strongest sign that it comes about.';
            } elseif ($m['mode'] === 'conjunction' && $m['by'] === 'querent') {
                $perfText[] = 'Conjunction: Your figure, ' . $name($m['figure']) . ', also appears in house ' . $m['houses'][0] . ', right beside the house of the matter. You go to it: It comes about, with effort on your part.';
            } elseif ($m['mode'] === 'conjunction') {
                $perfText[] = 'Conjunction: The matter\'s figure, ' . $name($m['figure']) . ', also appears in house ' . $m['houses'][0] . ', right beside your first house. The matter comes to you, with little effort needed.';
            } elseif ($m['mode'] === 'mutation') {
                $perfText[] = 'Mutation: Your figure and the matter\'s figure meet side by side in houses ' . $m['houses'][0] . ' and ' . $m['houses'][1] . '. It comes about, but by an unexpected route, through ' . strtolower($houses[$m['houses'][0]]['label']) . ' or ' . strtolower($houses[$m['houses'][1]]['label']) . '.';
            } else {
                $perfText[] = 'Translation: ' . $name($m['figure']) . ' stands beside you (house ' . $m['houses'][0] . ') and beside the matter (house ' . $m['houses'][1] . '), carrying one to the other. It comes about through a go-between or outside help'
                    . (as_gm_score($m['figure']) < 0 ? ', though the helper is an unfavorable figure, so expect some unpleasantness on the way.' : '.');
            }
        }
        if (!$perf['perfects']) {
            $perfText[] = 'Denial: None of the four ways of perfection appears. Nothing in the chart joins your first house to ' . $hn($house) . ', which by the old rules leans toward no.';
        }
    }

    // Outcome.
    $useRec = false;
    $qs = $house >= 2 ? as_gm_score($H[$house]) : 0;
    if ($house >= 2) {
        if ($perf['perfects']) {
            if ($js > 0) { $outcome = 'yes'; $headline = 'Yes'; $summary = 'The chart perfects and the Judge is favorable: What you asked about comes about, and you will be glad it did.'; }
            elseif ($js < 0) { $outcome = 'yes_but'; $headline = 'Yes, but at a cost'; $summary = 'The chart perfects, so it comes about, but the Judge is unfavorable: It may cost more than it gives, or not turn out as you hoped.'; }
            else { $outcome = 'yes'; $headline = 'Yes, probably'; $summary = 'The chart perfects, so it comes about. The Judge is a mixed figure and leaves the quality of the result open.'; $useRec = true; }
        } else {
            if ($js > 0) { $outcome = 'no_but'; $headline = 'Not as asked, but well'; $summary = 'The chart does not perfect, so it does not come about in the form you asked. The Judge is favorable, though: The overall outcome is kind, perhaps by another route.'; $useRec = true; }
            elseif ($js < 0) { $outcome = 'no'; $headline = 'No'; $summary = 'The chart does not perfect and the Judge is unfavorable: It does not come about, and pressing for it would not help.'; }
            else { $outcome = 'no'; $headline = 'Probably not'; $summary = 'The chart does not perfect, and the Judge is a mixed figure that does not change that.'; $useRec = true; }
        }
        $summary .= ' The figure in ' . $hn($house) . ' is ' . $name($H[$house]) . ', which is ' . $natureWord($H[$house]) . ' there.';
        if ($qs !== 0 && $qs !== $js && $perf['perfects']) $useRec = true;
    } else {
        if ($js > 0) { $outcome = 'favorable'; $headline = 'Favorable'; }
        elseif ($js < 0) { $outcome = 'unfavorable'; $headline = 'Unfavorable'; }
        else { $outcome = 'mixed'; $headline = 'Mixed'; $useRec = true; }
        $summary = 'The Judge is ' . $name($chart['judge']) . ', a ' . $natureWord($chart['judge']) . ' figure. ' . $J['judge'];
        if ($house === 1) $summary .= ' Your first house holds ' . $name($H[1]) . ': ' . as_gm_figure($H[1])['houses'][1];
    }
    $recText = 'The Reconciler is the Judge added to the First Mother: ' . $name($chart['reconciler']) . ', a ' . $natureWord($chart['reconciler']) . ' figure. ';
    $recText .= $useRec
        ? 'Because the Judge leaves the answer open here, let it tip the balance: ' . $R['judge']
        : 'The Judge is clear enough that it is not needed, but it shows how the outcome lands on you personally.';

    // Company for the pair holding house 1 and the pair holding the quesited house.
    $company = [];
    $pairs = [as_gm_pair(1)];
    if ($house >= 3) $pairs[] = as_gm_pair($house);
    foreach ($pairs as [$p1, $p2]) {
        $type = as_gm_company($H[$p1], $H[$p2]);
        $f1 = as_gm_figure($H[$p1]);
        $f2 = as_gm_figure($H[$p2]);
        $about = $p1 === 1 ? 'you and the people and resources closest to you' : 'the matter and the people around it';
        $texts = [
            'simple'      => 'Simple company: The same figure fills both houses, so ' . $about . ' move together as one.',
            'compound'    => 'Compound company: ' . $f1['name'] . ' and ' . $f2['name'] . ' are opposites, so ' . $about . ' are bound together but pull in different directions.',
            'demi_simple' => 'Demi-simple company: ' . $f1['name'] . ' and ' . $f2['name'] . ' share a ruler (' . $f1['planet'] . '), so ' . $about . ' have a common nature and help each other along.',
            'capitular'   => 'Capitular company: ' . $f1['name'] . ' and ' . $f2['name'] . ' share the same head, so ' . $about . ' start from the same place.',
        ];
        $text = $type !== null ? $texts[$type] : 'No company: ' . $f1['name'] . ' and ' . $f2['name'] . ' have nothing in common, so others are not deeply involved in this part of the matter.';
        $company[] = ['pair' => [$p1, $p2], 'type' => $type, 'text' => $text];
    }

    $way = as_gm_way_of_point($chart);
    if (!$way) {
        $wayText = 'No path climbs from the Judge: Neither Witness shares its head line. By this later technique, the matter is what it appears to be, with no hidden root.';
    } else {
        $ends = [];
        foreach ($way as $path) {
            $end = end($path);
            $h = as_gm_pos_house($end);
            $ends[] = $name($chart['pos'][$end]) . ' as the ' . AS_GM_POSITIONS[$end] . ($h ? ', ' . $hn($h) : '');
        }
        $ends = array_values(array_unique($ends));
        $wayText = 'Following the Judge\'s head line upward leads to ' . (count($ends) === 1 ? $ends[0] : implode(' and to ', $ends)) . '. By this later technique, that is where the root of the matter lies.';
    }

    return [
        'house'           => $house,
        'outcome'         => $outcome,
        'headline'        => $headline,
        'summary'         => $summary,
        'perfection'      => $perf,
        'perfection_text' => $perfText,
        'witnesses'       => $witnessText,
        'reconciler'      => ['used' => $useRec, 'text' => $recText],
        'company'         => $company,
        'passing'         => [
            'querent'  => as_gm_passing($chart, $H[1], 1),
            'quesited' => $house >= 2 ? as_gm_passing($chart, $H[$house], $house) : [],
        ],
        'way'             => $way,
        'way_text'        => $wayText,
        'warnings'        => $warnings,
    ];
}
