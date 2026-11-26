<?php
/**
 * CLI test for includes/synastry.php and the syn-* text files.
 *   php bin/test-synastry.php         engine and text checks (no database)
 *   php bin/test-synastry.php --db    also save, find, and claim a pairing
 *                                     inside a transaction that is rolled back
 * Exits 0 when every check passes, 1 otherwise.
 *
 * Known answers used: hand-worked midpoints (including the wrap past 0°
 * Aries), a chart compared with itself (every planet conjunct its twin at
 * orb 0, and its composite is the chart itself, Ascendant included), and the
 * composite Ascendant recomputed independently from its RAMC with as_e_asc().
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$withDb = in_array('--db', $argv, true);
if ($withDb) {
    define('AS_ROOT', dirname(__DIR__));
    require AS_ROOT . '/includes/config.php';
}
require_once dirname(__DIR__) . '/includes/synastry.php';
if (!function_exists('url')) {
    function url(string $p): string { return '/astrology' . $p; }
}

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got, JSON_UNESCAPED_UNICODE) . ', want ' . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }
function near(string $label, float $got, float $want, float $tol = 1e-6): void {
    $d = abs(as_e_wrap180($got - $want));
    ok("$label (got $got, want $want)", $d <= $tol);
}

/* ---- midpoints ---- */
near('midpoint 10/50', as_syn_midpoint(10, 50), 30);
near('midpoint wraps past Aries', as_syn_midpoint(350, 20), 5);
near('midpoint order does not matter', as_syn_midpoint(20, 350), 5);
near('midpoint shorter arc', as_syn_midpoint(100, 300), 20);
near('midpoint exact opposition is a + 90', as_syn_midpoint(0, 180), 90);

/* ---- orbs, pair filter, grouping ---- */
check('orb with Sun', as_syn_orb_limit('sun', 'mars'), 6.0);
check('orb with Moon', as_syn_orb_limit('venus', 'moon'), 6.0);
check('orb otherwise', as_syn_orb_limit('venus', 'mars'), 4.0);
check('orb Ascendant', as_syn_orb_limit('asc', 'saturn'), 4.0);
ok('Pluto-Venus read', as_syn_pair_read('pluto', 'venus'));
ok('Pluto-Ascendant read', as_syn_pair_read('asc', 'pluto'));
ok('Pluto-Neptune skipped', !as_syn_pair_read('pluto', 'neptune'));
ok('Uranus-Saturn skipped', !as_syn_pair_read('uranus', 'saturn'));
ok('Jupiter-Saturn read', as_syn_pair_read('jupiter', 'saturn'));
check('trine is harmony', as_syn_group('trine', 'mars', 'saturn'), 'harmony');
check('square is friction', as_syn_group('square', 'venus', 'jupiter'), 'friction');
check('Venus-Mars conjunction harmony', as_syn_group('conjunction', 'mars', 'venus'), 'harmony');
check('Sun-Mars conjunction friction', as_syn_group('conjunction', 'sun', 'mars'), 'friction');
check('Moon-Saturn conjunction friction', as_syn_group('conjunction', 'saturn', 'moon'), 'friction');
check('Sun-Moon conjunction harmony', as_syn_group('conjunction', 'sun', 'moon'), 'harmony');
check('Venus on the Descendant harmony', as_syn_group('opposition', 'venus', 'asc'), 'harmony');
check('Saturn on the Descendant friction', as_syn_group('opposition', 'asc', 'saturn'), 'friction');

$asp = as_syn_inter_aspects(['sun' => 10.0, 'venus' => 100.0], ['moon' => 75.0, 'mars' => 103.5, 'saturn' => 196.0]);
$found = array_map(fn($x) => $x['a'] . '>' . $x['b'] . ':' . $x['type'], $asp);
sort($found);
check('inter aspects found (Venus-Saturn 6° square is outside the 4° orb)', $found, ['sun>mars:square', 'sun>moon:sextile', 'sun>saturn:opposition', 'venus>mars:conjunction']);
$asp2 = as_syn_inter_aspects(['sun' => 10.0], ['moon' => 75.0]);
check('Sun-Moon sextile at 5° found (6° luminary orb)', $asp2[0]['type'] ?? null, 'sextile');
$asp3 = as_syn_inter_aspects(['venus' => 10.0], ['mars' => 75.0]);
check('Venus-Mars sextile at 5° not found (4° orb)', $asp3, []);

/* ---- text: both directions differ, placeholders filled ---- */
$t1 = as_syn_aspect_text('venus', 'mars', 'trine', 'Ann', 'Bo');
$t2 = as_syn_aspect_text('mars', 'venus', 'trine', 'Ann', 'Bo');
ok('Venus-Mars text present', $t1 !== '');
ok('direction changes the text', $t1 !== $t2);
ok('no leftover placeholders', !str_contains($t1 . $t2, '{'));

$all = as_m_load('syn-aspects-1') + as_m_load('syn-aspects-2');
$order = AS_SYN_ORDER;
$needed = 0;
foreach ($order as $i => $x) {
    foreach (array_slice($order, $i) as $y) {
        if (!as_syn_pair_read($x, $y)) continue;
        $needed++;
        foreach (['conjunction', 'harmony', 'friction'] as $n) {
            $t = (string) ($all["$x|$y"][$n] ?? '');
            ok("text $x|$y $n", $t !== '' && str_contains($t, '{1}') && str_contains($t, '{2}'));
        }
    }
}
check('every read pair has text (54 pairs)', $needed, 54);
check('no extra aspect entries', count($all), 54);
$houses = as_m_load('syn-houses');
foreach (AS_SYN_PLANETS as $p) {
    for ($h = 1; $h <= 12; $h++) {
        $t = (string) ($houses[$p][$h] ?? '');
        ok("house text $p $h", $t !== '' && str_contains($t, '{g}') && str_contains($t, '{h}'));
    }
}
$compText = as_m_load('syn-composite');
foreach (['sun', 'moon', 'venus'] as $p) {
    foreach (AS_SIGNS as $s) {
        ok("composite text $p $s", ($compText[$p][strtolower($s)] ?? '') !== '');
    }
}
foreach (['Fire', 'Earth', 'Air', 'Water'] as $e1) {
    foreach (['Fire', 'Earth', 'Air', 'Water'] as $e2) {
        ok("element text $e1/$e2", as_syn_element_text($e1, $e2) !== '');
    }
}
foreach (AS_MODALITIES as $m1) {
    foreach (AS_MODALITIES as $m2) {
        ok("modality text $m1/$m2", as_syn_modality_text($m1, $m2) !== '');
    }
}
check('sign relation same', as_syn_sign_relation('Leo', 'Leo'), 'Same sign');
check('sign relation opposite', as_syn_sign_relation('Aries', 'Libra'), 'Opposite signs');
check('sign relation wrap', as_syn_sign_relation('Pisces', 'Aries'), '1 sign apart');

/* ---- URL codec ---- */
$src = ['n' => 'Maria', 'd' => '1990-06-15', 't' => '14:30', 'lat' => '40.71', 'lon' => '-74.006', 'tz' => 'America/New_York', 'place' => 'New York',
    'bn' => 'Dev', 'bd' => '1988-11-02', 'bt' => '08:10', 'btu' => '1', 'blat' => '51.5072', 'blon' => '-0.1276', 'btz' => 'Europe/London', 'bplace' => 'London', 'hs' => 'whole_sign'];
$p = as_syn_parse($src);
ok('pair parses', $p['a'] !== null && $p['b'] !== null);
check('B unknown time honored', $p['b']['t'], null);
check('house system shared', $p['b']['hs'], 'whole_sign');
parse_str(as_syn_query($p['a'], $p['b']), $round);
$p2 = as_syn_parse($round);
check('query round trip A', $p2['a'], $p['a']);
check('query round trip B', $p2['b'], $p['b']);
$bad = as_syn_parse(['d' => '1990-06-15', 'lat' => '1', 'lon' => '1', 'tz' => 'UTC']);
ok('missing B is an error', $bad['b'] === null && $bad['errors']['b'] !== [] && $bad['a'] !== null);
check('names default', as_syn_names(['n' => ''] + $p['a'], ['n' => ''] + $p['b']), ['a' => 'Person A', 'b' => 'Person B']);
check('names same', as_syn_names($p['a'], ['n' => 'maria'] + $p['b']), ['a' => 'Maria (A)', 'b' => 'maria (B)']);

/* ---- a chart against itself ---- */
$a = $p['a'];
$self = as_syn_compute($a, $a);
$conj = array_filter($self['aspects'], fn($x) => $x['a'] === $x['b'] && $x['type'] === 'conjunction' && $x['orb'] == 0.0);
check('every planet read and the Ascendant conjunct its twin at orb 0 (outer-outer pairs skipped)', count($conj), 8);
$cc = $self['composite'];
$natal = $self['a']['chart'];
foreach (AS_SYN_PLANETS as $b) {
    near("self composite $b", $cc['bodies'][$b]['lon'], (float) $natal['bodies'][$b]['lon']);
}
near('self composite MC', $cc['angles']['mc'], (float) $natal['angles']['mc'], 1e-6);
near('self composite Ascendant', $cc['angles']['asc'], (float) $natal['angles']['asc'], 1e-6);
for ($h = 1; $h <= 12; $h++) {
    near("self composite cusp $h", (float) $cc['houses'][$h], (float) $natal['houses'][$h], 1e-6);
}
check('self composite Moon has one sign', count($cc['moon_signs']), 1);

/* ---- the Maria and Dev example ---- */
$src2 = $src;
unset($src2['btu']);
$p3 = as_syn_parse($src2);
$r = as_syn_compute($p3['a'], $p3['b']);
$c = $r['composite'];
foreach (AS_SYN_PLANETS as $k) {
    near("composite $k is the midpoint", $c['bodies'][$k]['lon'],
        as_syn_midpoint((float) $r['a']['chart']['bodies'][$k]['lon'], (float) $r['b']['chart']['bodies'][$k]['lon']));
}
$mcMid = as_syn_midpoint((float) $r['a']['chart']['angles']['mc'], (float) $r['b']['chart']['angles']['mc']);
near('composite MC is the midpoint of the MCs', $c['angles']['mc'], $mcMid, 1e-6);
check('composite latitude is the mean', $c['latitude'], round((40.71 + 51.5072) / 2, 5));
$ascCheck = as_e_asc($c['angles']['ramc'], $c['angles']['obliquity'], $c['latitude']);
near('composite Ascendant from RAMC (independent)', $c['angles']['asc'], $ascCheck, 1e-3);
ok('Ascendant is east of the MC by 0-180°', as_e_norm($c['angles']['asc'] - $c['angles']['mc']) > 0 && as_e_norm($c['angles']['asc'] - $c['angles']['mc']) < 180);
check('overlays both ways with times', [count($r['overlays']['b_in_a']), count($r['overlays']['a_in_b'])], [10, 10]);
foreach ($r['aspects'] as $x) {
    ok('aspect within orb ' . $x['a'] . '-' . $x['b'], $x['orb'] <= $x['limit']);
    ok('aspect has text ' . $x['a'] . '-' . $x['b'], $x['text'] !== '' && !str_contains($x['text'], '{'));
}
check('harmony + friction = all', count($r['harmony']) + count($r['friction']), count($r['aspects']));
check('compare has five rows with both times', count($r['compare']), 5);
ok('summary has a lean sentence', $r['summary']['lean'] !== '');

/* ---- unknown birth times ---- */
$ru = as_syn_compute($p['a'], $p['b']); // B's time unknown
check('no overlays into B without B time', $ru['overlays']['a_in_b'], null);
check('overlays into A still there', count($ru['overlays']['b_in_a']), 10);
check('no composite angles', $ru['composite']['angles'], null);
check('no composite houses', $ru['composite']['bodies']['sun']['house'], null);
ok('no B Ascendant contacts', !array_filter($ru['aspects'], fn($x) => $x['b'] === 'asc'));
foreach ($ru['aspects'] as $x) {
    check('Moon approx flag ' . $x['a'] . '-' . $x['b'], $x['moon_approx'], $x['b'] === 'moon');
}
check('compare drops the Ascendant', count($ru['compare']), 4);
ok('composite Moon sign list includes its sign', in_array($ru['composite']['bodies']['moon']['sign'], $ru['composite']['moon_signs'], true));

/* ---- bi-wheel renders ---- */
$svg = as_syn_biwheel_svg($r['a']['chart'], $r['b']['chart'], true, true, $r['aspects'], $r['names']);
ok('bi-wheel is SVG', str_starts_with($svg, '<svg') && str_ends_with($svg, '</svg>'));
ok('bi-wheel names escaped', str_contains($svg, 'Maria inside, Dev outside'));
$svgU = as_syn_biwheel_svg($ru['a']['chart'], $ru['b']['chart'], true, false, $ru['aspects'], $ru['names']);
ok('bi-wheel without B time has one AC label', substr_count($svgU, '>AC</text>') === 1);

/* ---- database: save, find, claim (rolled back) ---- */
if ($withDb) {
    $db = getDB();
    $db->beginTransaction();
    try {
        $db->prepare("INSERT INTO users (email, password_hash, name) VALUES (?, 'x', 'Synastry Test')")->execute(['syn-test-' . bin2hex(random_bytes(4)) . '@example.invalid']);
        $uid = (int) $db->lastInsertId();
        $id = as_syn_save_pair($uid, $p['a'], $p['b'], '');
        ok('saved', $id > 0);
        $row = as_syn_get_pair($uid, $id);
        check('default label', $row['label'], 'Maria & Dev');
        check('row round trip A', as_syn_row_params($row, 'a'), $p['a']);
        check('row round trip B', as_syn_row_params($row, 'b'), $p['b']);
        check('identical save returns the same id', as_syn_save_pair($uid, $p['a'], $p['b'], 'Again'), $id);
        check('find', (int) as_syn_find_pair($uid, $p['a'], $p['b'])['id'], $id);
        check('reversed pair is a different pairing', as_syn_find_pair($uid, $p['b'], $p['a']), null);
        check('other user cannot load it', as_syn_get_pair($uid + 1000000, $id), null);
        $_SESSION['as_pending_synastry'] = ['a' => $p3['a'], 'b' => $p3['b'], 'label' => 'Claimed'];
        $cid = claimPendingSynastry($uid);
        ok('claim saves', $cid > 0 && $cid !== $id);
        check('claim label', as_syn_get_pair($uid, $cid)['label'], 'Claimed');
        check('claim clears the session', isset($_SESSION['as_pending_synastry']), false);
        check('claim with nothing pending', claimPendingSynastry($uid), 0);
        $_SESSION['as_pending_synastry'] = ['a' => ['d' => 'bad'], 'b' => $p3['b']];
        check('claim with bad data', claimPendingSynastry($uid), 0);
        check('list', count(as_syn_user_pairs($uid)), 2);
    } finally {
        $db->rollBack();
    }
}

echo ($fails ? "FAILED: $fails" : 'OK') . " ($passes passed)" . ($withDb ? '' : ', database checks skipped (use --db)') . "\n";
exit($fails ? 1 : 0);
