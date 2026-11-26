<?php
/**
 * CLI test for includes/geomancy.php and the gm-* data files.
 *   php bin/test-geomancy.php        exits 0 when every check passes, 1 otherwise
 *
 * Checks the sixteen figures against a dot table written out independently
 * below, Agrippa's correspondences (Turner 1655), a chart worked by hand
 * line by line, all 65,536 possible sets of Mothers (the Judge is always an
 * even-pointed figure, and each of the eight even figures is Judge equally
 * often), the URL codec, the sand-mark method, perfection, company, and the
 * Way of the Point on constructed charts.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/geomancy.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }
function throws(string $label, callable $fn): void {
    try { $fn(); check($label, 'no exception', 'InvalidArgumentException'); }
    catch (InvalidArgumentException $e) { check($label, true, true); }
}

$F = as_gm_figures();
$byName = [];
foreach ($F as $id => $f) $byName[$f['name']] = $id;

/* ---- reference: dots per line, head to feet, as drawn in every source ---- */
$dots = [
    'Via' => [1, 1, 1, 1], 'Populus' => [2, 2, 2, 2], 'Conjunctio' => [2, 1, 1, 2], 'Carcer' => [1, 2, 2, 1],
    'Fortuna Major' => [2, 2, 1, 1], 'Fortuna Minor' => [1, 1, 2, 2], 'Acquisitio' => [2, 1, 2, 1], 'Amissio' => [1, 2, 1, 2],
    'Laetitia' => [1, 2, 2, 2], 'Tristitia' => [2, 2, 2, 1], 'Puella' => [1, 2, 1, 1], 'Puer' => [1, 1, 2, 1],
    'Albus' => [2, 2, 1, 2], 'Rubeus' => [2, 1, 2, 2], 'Caput Draconis' => [2, 1, 1, 1], 'Cauda Draconis' => [1, 1, 1, 2],
];
check('16 figures', count($F), 16);
check('ids 0..15', array_keys($F), range(0, 15));
foreach ($dots as $name => $rows) {
    ok("figure $name exists", isset($byName[$name]));
    $id = $byName[$name] ?? -1;
    if ($id < 0) continue;
    check("rows $name", array_values($F[$id]['rows']), $rows);
    check("points $name", $F[$id]['points'], array_sum($rows));
    check("from_rows $name", as_gm_from_rows($rows), $id);
    check("slug lookup $name", as_gm_by_slug($F[$id]['slug']), $id);
}
check('slugs unique', count(array_unique(array_column($F, 'slug'))), 16);

/* ---- Agrippa's correspondences ---- */
$agrippa = [ // name => planet, sign (houses of the planet), sign_alt (his second list), element (by planet), element_alt ("vulgar")
    'Fortuna Major' => ['Sun', 'Leo', 'Taurus', 'Fire', 'Earth'],
    'Fortuna Minor' => ['Sun', 'Leo', 'Taurus', 'Air', 'Fire'],
    'Via' => ['Moon', 'Cancer', 'Virgo', 'Water', 'Water'],
    'Populus' => ['Moon', 'Cancer', 'Aquarius', 'Water', 'Water'],
    'Acquisitio' => ['Jupiter', 'Pisces', 'Aries', 'Water', 'Air'],
    'Laetitia' => ['Jupiter', 'Sagittarius', 'Gemini', 'Air', 'Air'],
    'Puella' => ['Venus', 'Taurus', 'Cancer', 'Air', 'Water'],
    'Amissio' => ['Venus', 'Libra', 'Sagittarius', 'Fire', 'Fire'],
    'Conjunctio' => ['Mercury', 'Virgo', 'Libra', 'Air', 'Air'],
    'Albus' => ['Mercury', 'Gemini', 'Leo', 'Earth', 'Water'],
    'Puer' => ['Mars', 'Aries', 'Scorpio', 'Fire', 'Air'],
    'Rubeus' => ['Mars', 'Scorpio', 'Cancer', 'Fire', 'Fire'],
    'Carcer' => ['Saturn', 'Capricorn', 'Pisces', 'Earth', 'Earth'],
    'Tristitia' => ['Saturn', 'Aquarius', 'Sagittarius', 'Earth', 'Earth'],
    'Caput Draconis' => ['North Node', 'Capricorn', 'Libra', 'Earth', 'Earth'],
    'Cauda Draconis' => ['South Node', 'Scorpio', 'Capricorn', 'Water', 'Fire'],
];
foreach ($agrippa as $name => [$planet, $sign, $signAlt, $el, $elAlt]) {
    $f = $F[$byName[$name]];
    check("planet $name", $f['planet'], $planet);
    check("sign $name", $f['sign'], $sign);
    check("sign_alt $name", $f['sign_alt'], $signAlt);
    check("element $name", $f['element'], $el);
    check("element_alt $name", $f['element_alt'], $elAlt);
}
foreach (['element', 'element_alt'] as $k) {
    $counts = array_count_values(array_column($F, $k));
    ksort($counts);
    check("$k: four figures each", $counts, ['Air' => 4, 'Earth' => 4, 'Fire' => 4, 'Water' => 4]);
}
foreach ($F as $id => $f) {
    ok("nature {$f['name']}", in_array($f['nature'], ['good', 'bad', 'mixed'], true));
    foreach (['summary', 'judge', 'agrippa', 'english'] as $k) ok("text $k {$f['name']}", is_string($f[$k]) && strlen($f[$k]) > 2);
    check("houses {$f['name']}", array_keys($f['houses']), range(1, 12));
    foreach ($f['houses'] as $h => $t) ok("house text {$f['name']} $h", strlen($t) > 10);
    ok("keywords {$f['name']}", count($f['keywords']) >= 3);
}
check('12 houses', array_keys(as_gm_houses()), range(1, 12));

/* ---- figure arithmetic ---- */
check('Puer + Amissio = Caput', as_gm_add($byName['Puer'], $byName['Amissio']), $byName['Caput Draconis']);
check('Via + Via = Populus', as_gm_add($byName['Via'], $byName['Via']), $byName['Populus']);
check('X + Populus = X', as_gm_add($byName['Rubeus'], $byName['Populus']), $byName['Rubeus']);
$opposites = [ // the traditional table of opposite figures
    ['Populus', 'Via'], ['Carcer', 'Conjunctio'], ['Fortuna Major', 'Fortuna Minor'], ['Acquisitio', 'Amissio'],
    ['Tristitia', 'Laetitia'], ['Albus', 'Rubeus'], ['Puella', 'Puer'], ['Caput Draconis', 'Cauda Draconis'],
];
foreach ($opposites as [$a, $b]) {
    check("opposite $a", as_gm_opposite($byName[$a]), $byName[$b]);
    check("opposite $b", as_gm_opposite($byName[$b]), $byName[$a]);
}
foreach ($F as $id => $f) check("invert twice {$f['name']}", as_gm_invert(as_gm_invert($id)), $id);
check('invert Laetitia = Tristitia', as_gm_invert($byName['Laetitia']), $byName['Tristitia']);

/* ---- a chart worked by hand ----
   Mothers: Puer (1 1 2 1), Amissio (1 2 1 2), Fortuna Major (2 2 1 1), Via (1 1 1 1).
   Daughters, reading across the Mothers' lines:
     heads 1 1 2 1 Puer, necks 1 2 2 1 Carcer, bodies 2 1 1 1 Caput, feet 1 2 1 1 Puella.
   Nieces: Puer+Amissio = 2 1 1 1 Caput; Fortuna Major+Via = 1 1 2 2 Fortuna Minor;
           Puer+Carcer = 2 1 2 2 Rubeus; Caput+Puella = 1 1 2 2 Fortuna Minor.
   Right Witness: Caput+Fortuna Minor = 1 2 1 1 Puella.
   Left Witness: Rubeus+Fortuna Minor = 1 2 2 2 Laetitia.
   Judge: Puella+Laetitia = 2 2 1 1 Fortuna Major (6 points).
   Reconciler: Fortuna Major+Puer = 1 1 1 2 Cauda Draconis. */
$n = fn(array $ids) => array_map(fn($i) => $F[$i]['name'], array_values($ids));
$c = as_gm_chart([$byName['Puer'], $byName['Amissio'], $byName['Fortuna Major'], $byName['Via']]);
check('hand: code', $c['code'], 'DA3F');
check('hand: daughters', $n($c['daughters']), ['Puer', 'Carcer', 'Caput Draconis', 'Puella']);
check('hand: nieces', $n($c['nieces']), ['Caput Draconis', 'Fortuna Minor', 'Rubeus', 'Fortuna Minor']);
check('hand: right witness', $F[$c['right_witness']]['name'], 'Puella');
check('hand: left witness', $F[$c['left_witness']]['name'], 'Laetitia');
check('hand: judge', $F[$c['judge']]['name'], 'Fortuna Major');
check('hand: reconciler', $F[$c['reconciler']]['name'], 'Cauda Draconis');
check('hand: houses', $n($c['houses']), ['Puer', 'Amissio', 'Fortuna Major', 'Via', 'Puer', 'Carcer', 'Caput Draconis', 'Puella', 'Caput Draconis', 'Fortuna Minor', 'Rubeus', 'Fortuna Minor']);
check('hand: decode', as_gm_decode('DA3F'), [13, 10, 3, 15]);
check('hand: decode lowercase', as_gm_decode('da3f'), [13, 10, 3, 15]);
// The same chart from sand marks: odd counts make one point, even two.
$marks = [7, 13, 4, 9,   5, 8, 11, 2,   6, 10, 3, 15,   1, 9, 7, 11];
check('hand: from counts', as_gm_from_counts($marks)['code'], 'DA3F');
// Perfection in the hand chart: house 5 holds Puer, as does house 1 (occupation).
$p = as_gm_perfection($c, 5);
check('hand: occupation 1-5', $p['modes'][0]['mode'] ?? null, 'occupation');
// House 10 (Fortuna Minor): the same figure stands in house 12, beside house 1 (conjunction, the matter comes to you).
check('hand: house 10 conjunction', array_map(fn($m) => [$m['mode'], $m['by'], $m['houses']], as_gm_perfection($c, 10)['modes']), [['conjunction', 'quesited', [12]]]);
check('hand: house 10 outcome', as_gm_judgment($c, 10)['outcome'], 'yes');
// House 7 (Caput): Puer is not beside 7, Caput is not beside 1, they never meet, and 12/2 match neither 6 nor 8.
check('hand: house 7 denied', as_gm_perfection($c, 7)['perfects'], false);
check('hand: house 7 outcome', as_gm_judgment($c, 7)['outcome'], 'no_but');
check('hand: house 5 outcome', as_gm_judgment($c, 5)['outcome'], 'yes');
check('hand: general outcome', as_gm_judgment($c, 0)['outcome'], 'favorable');

/* ---- every possible set of Mothers ---- */
$even = [];
foreach ($F as $id => $f) if ($f['points'] % 2 === 0) $even[] = $id;
check('eight even-pointed figures', $n($even), ['Populus', 'Fortuna Major', 'Acquisitio', 'Conjunctio', 'Carcer', 'Amissio', 'Fortuna Minor', 'Via']);
$judgeCount = array_fill(0, 16, 0);
$oddJudges = 0;
$transposeBad = 0;
$codecBad = 0;
for ($code = 0; $code < 65536; $code++) {
    $m = [($code >> 12) & 15, ($code >> 8) & 15, ($code >> 4) & 15, $code & 15];
    $ch = as_gm_chart($m);
    $judgeCount[$ch['judge']]++;
    if (as_gm_points($ch['judge']) % 2 !== 0) $oddJudges++;
    // Daughter d, line l = Mother l, line d.
    foreach ([1, 2, 3, 4] as $d) foreach ([1, 2, 3, 4] as $l) {
        if (as_gm_rows($ch['daughters'][$d])[$l] !== as_gm_rows($ch['mothers'][$l])[$d]) $transposeBad++;
    }
    if (as_gm_decode($ch['code']) !== $m) $codecBad++;
}
check('judge always even-pointed (65,536 charts)', $oddJudges, 0);
foreach ($F as $id => $f) {
    check("judge count {$f['name']}", $judgeCount[$id], in_array($id, $even, true) ? 8192 : 0);
}
check('daughters are the transposed Mothers', $transposeBad, 0);
check('encode/decode round trip', $codecBad, 0);

/* ---- codec and input validation ---- */
foreach (['', 'DA3', 'DA3FF', 'DA3G', 'DA 3', '12345'] as $bad) check("decode rejects '$bad'", as_gm_decode($bad), null);
throws('chart needs four', fn() => as_gm_chart([1, 2, 3]));
throws('chart range', fn() => as_gm_chart([1, 2, 3, 16]));
throws('counts need sixteen', fn() => as_gm_from_counts(array_fill(0, 15, 3)));
throws('counts positive', fn() => as_gm_from_counts(array_merge([0], array_fill(0, 15, 3))));
throws('perfection house range', fn() => as_gm_perfection($c, 1));
throws('judgment house range', fn() => as_gm_judgment($c, 13));
$hits = array_fill(0, 16, 0);
for ($i = 0; $i < 16000; $i++) $hits[as_gm_cast()['mothers'][1]]++;
ok('random Mothers cover all 16 figures, roughly evenly', min($hits) > 700 && max($hits) < 1300);

/* ---- perfection on constructed house charts ---- */
$mk = function (array $houses): array { return ['houses' => array_combine(range(1, 12), $houses)]; };
$V = $byName['Via']; $P = $byName['Populus']; $A = $byName['Acquisitio']; $L = $byName['Laetitia'];
$T = $byName['Tristitia']; $C = $byName['Carcer']; $X = $byName['Albus']; $Y = $byName['Rubeus'];
// Fill unused houses with a pattern that repeats nothing relevant.
$base = [$A, $X, $Y, $byName['Puer'], $byName['Puella'], $byName['Amissio'], $byName['Conjunctio'], $byName['Fortuna Major'],
         $byName['Fortuna Minor'], $byName['Caput Draconis'], $byName['Cauda Draconis'], $T];
$modes = fn(array $h, int $q) => array_map(fn($m) => $m['mode'] . ($m['by'] ? ':' . $m['by'] : '') . '@' . implode(',', $m['houses']), as_gm_perfection($mk($h), $q)['modes']);
check('constructed: denial', $modes($base, 7), []);
$h = $base; $h[6] = $A;                     // house 7 = house 1's figure
check('constructed: occupation', $modes($h, 7), ['occupation@1,7']);
$h = $base; $h[7] = $A;                     // querent's figure in house 8, beside 7
check('constructed: conjunction by querent', $modes($h, 7), ['conjunction:querent@8']);
$h = $base; $h[1] = $base[6];               // quesited's figure in house 2, beside 1
check('constructed: conjunction by quesited', $modes($h, 7), ['conjunction:quesited@2']);
$h = $base; $h[3] = $A; $h[4] = $base[6];   // querent's and quesited's figures side by side in 4 and 5
check('constructed: mutation', $modes($h, 7), ['mutation@4,5']);
$h = $base; $h[11] = $V; $h[5] = $V;        // Via next to 1 (house 12) and next to 7 (house 6)
check('constructed: translation', $modes($h, 7), ['translation@12,6']);
$h = $base; $h[11] = $V; $h[2] = $V;        // q = 2: neighbors of 1 are 12 only, of 2 are 3 only
check('constructed: translation q=2', $modes($h, 2), ['translation@12,3']);
$h = $base; $h[11] = $base[11]; $h[0] = $T; // q = 12 and house 1 the same figure
check('constructed: occupation q=12', $modes($h, 12), ['occupation@1,12']);

/* ---- company ---- */
check('company simple', as_gm_company($V, $V), 'simple');
check('company compound', as_gm_company($L, $T), 'compound');
check('company compound (complement)', as_gm_company($C, $byName['Conjunctio']), 'compound');
check('company demi-simple', as_gm_company($A, $L), 'demi_simple');
check('company capitular', as_gm_company($byName['Puer'], $V), 'capitular');      // both single heads, different planets
check('no company', as_gm_company($A, $byName['Puer']), null);                     // heads 2 and 1, different planets, not opposite
check('pair of 7', as_gm_pair(7), [7, 8]);
check('pair of 12', as_gm_pair(12), [11, 12]);

/* ---- Way of the Point ---- */
// Every step of every path keeps the Judge's head line; every path ends where it must.
$bad = 0; $emptyOk = 0; $checked = 0;
for ($code = 0; $code < 65536; $code += 37) {
    $ch = as_gm_chart([($code >> 12) & 15, ($code >> 8) & 15, ($code >> 4) & 15, $code & 15]);
    $head = $ch['pos']['J'] & 8;
    $paths = as_gm_way_of_point($ch);
    $checked++;
    if (!$paths) {
        if (($ch['pos']['RW'] & 8) !== $head && ($ch['pos']['LW'] & 8) !== $head) $emptyOk++;
        else $bad++;
        continue;
    }
    foreach ($paths as $path) {
        if ($path[0] !== 'J') $bad++;
        foreach ($path as $p) if (($ch['pos'][$p] & 8) !== $head) $bad++;
        $end = end($path);
        if (isset(AS_GM_PARENTS[$end])) {
            foreach (AS_GM_PARENTS[$end] as $pp) if (($ch['pos'][$pp] & 8) === $head) $bad++;
        }
    }
}
check('way of the point consistent', $bad, 0);
ok('way of the point sometimes empty', $emptyOk > 0);
// Hand chart: Judge Fortuna Major has a double head; Right Witness Puella single, Left Laetitia single: no path.
check('hand: way of the point', as_gm_way_of_point($c), []);

/* ---- judgment smoke test over many charts and every house ---- */
$outcomes = [];
for ($code = 0; $code < 65536; $code += 911) {
    $ch = as_gm_chart(as_gm_decode(sprintf('%04X', $code)));
    for ($q = 0; $q <= 12; $q++) {
        $j = as_gm_judgment($ch, $q);
        $outcomes[$j['outcome']] = true;
        if ($q >= 2 && !$j['perfection_text']) { check("judgment text $code/$q", 'none', 'some'); }
        if ($j['summary'] === '' || $j['witnesses'] === '') check("judgment empty $code/$q", 'empty', 'text');
    }
}
ksort($outcomes);
check('judgment outcomes seen', array_keys($outcomes), ['favorable', 'mixed', 'no', 'no_but', 'unfavorable', 'yes', 'yes_but']);

echo ($fails ? "FAILED: $fails" : 'OK') . " ($passes checks passed)\n";
exit($fails ? 1 : 0);
