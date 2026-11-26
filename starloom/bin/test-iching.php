<?php
/**
 * CLI test for includes/iching.php and the ic-* data files.
 *   php bin/test-iching.php        exits 0 when every check passes, 1 otherwise
 *
 * Structure is checked against three independent references written out
 * below: the Unicode 4.0 names of U+4DC0..U+4DFF (also compared with
 * IntlChar::charName() when intl is loaded), a King Wen table of
 * upper/lower trigram images, and the King Wen pairing rule (each even
 * hexagram is the previous one turned upside down, or its complement when
 * the figure is symmetrical).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/iching.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got, JSON_UNESCAPED_UNICODE) . ', want ' . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }
function throws(string $label, callable $fn): void {
    try { $fn(); check($label, 'no exception', 'InvalidArgumentException'); }
    catch (InvalidArgumentException $e) { check($label, true, true); }
}

$hex = as_ic_hexagrams();
$tri = as_ic_trigrams();

/* ---- reference 1: Unicode names (Yijing Hexagram Symbols block) ---- */
$unicode = [
    1 => 'THE CREATIVE HEAVEN', 'THE RECEPTIVE EARTH', 'DIFFICULTY AT THE BEGINNING', 'YOUTHFUL FOLLY',
    'WAITING', 'CONFLICT', 'THE ARMY', 'HOLDING TOGETHER', 'SMALL TAMING', 'TREADING', 'PEACE',
    'STANDSTILL', 'FELLOWSHIP', 'GREAT POSSESSION', 'MODESTY', 'ENTHUSIASM', 'FOLLOWING',
    'WORK ON THE DECAYED', 'APPROACH', 'CONTEMPLATION', 'BITING THROUGH', 'GRACE', 'SPLITTING APART',
    'RETURN', 'INNOCENCE', 'GREAT TAMING', 'MOUTH CORNERS', 'GREAT PREPONDERANCE', 'THE ABYSMAL WATER',
    'THE CLINGING FIRE', 'INFLUENCE', 'DURATION', 'RETREAT', 'GREAT POWER', 'PROGRESS',
    'DARKENING OF THE LIGHT', 'THE FAMILY', 'OPPOSITION', 'OBSTRUCTION', 'DELIVERANCE', 'DECREASE',
    'INCREASE', 'BREAKTHROUGH', 'COMING TO MEET', 'GATHERING TOGETHER', 'PUSHING UPWARD', 'OPPRESSION',
    'THE WELL', 'REVOLUTION', 'THE CAULDRON', 'THE AROUSING THUNDER', 'THE KEEPING STILL MOUNTAIN',
    'DEVELOPMENT', 'THE MARRYING MAIDEN', 'ABUNDANCE', 'THE WANDERER', 'THE GENTLE WIND',
    'THE JOYOUS LAKE', 'DISPERSION', 'LIMITATION', 'INNER TRUTH', 'SMALL PREPONDERANCE',
    'AFTER COMPLETION', 'BEFORE COMPLETION',
];
check('64 hexagrams', array_keys($hex), range(1, 64));
$haveIntl = class_exists('IntlChar');
foreach ($unicode as $n => $uname) {
    $h = $hex[$n];
    check("char $n", $h['char'], mb_chr(0x4DC0 + $n - 1, 'UTF-8'));
    if ($haveIntl) check("intl name $n", IntlChar::charName(0x4DC0 + $n - 1), 'HEXAGRAM FOR ' . $uname);
    // Our name (or one of its alternates) must lead the Unicode name.
    $match = false;
    foreach (array_merge([$h['name']], $h['alt']) as $cand) {
        $c = strtoupper($cand);
        if ($c === $uname || strpos($uname . ' ', $c . ' ') === 0) $match = true;
        if (strpos($uname, 'KEEPING STILL') !== false && $c === 'KEEPING STILL') $match = true;
    }
    ok("name $n matches Unicode '$uname'", $match);
    check("number field $n", $h['number'], $n);
}
// The eight doubled trigrams carry their image in the Unicode name.
foreach ([1 => 'HEAVEN', 2 => 'EARTH', 29 => 'WATER', 30 => 'FIRE', 51 => 'THUNDER',
          52 => 'MOUNTAIN', 57 => 'WIND', 58 => 'LAKE'] as $n => $img) {
    check("doubled $n lower", strtoupper($tri[$hex[$n]['lower']]['image']), $img);
    check("doubled $n upper", strtoupper($tri[$hex[$n]['upper']]['image']), $img);
}

/* ---- reference 2: King Wen as Upper/Lower trigram images ---------- */
$kingWen = [1 => 'Heaven/Heaven', 'Earth/Earth', 'Water/Thunder', 'Mountain/Water', 'Water/Heaven',
    'Heaven/Water', 'Earth/Water', 'Water/Earth', 'Wind/Heaven', 'Heaven/Lake', 'Earth/Heaven',
    'Heaven/Earth', 'Heaven/Fire', 'Fire/Heaven', 'Earth/Mountain', 'Thunder/Earth', 'Lake/Thunder',
    'Mountain/Wind', 'Earth/Lake', 'Wind/Earth', 'Fire/Thunder', 'Mountain/Fire', 'Mountain/Earth',
    'Earth/Thunder', 'Heaven/Thunder', 'Mountain/Heaven', 'Mountain/Thunder', 'Lake/Wind',
    'Water/Water', 'Fire/Fire', 'Lake/Mountain', 'Thunder/Wind', 'Heaven/Mountain', 'Thunder/Heaven',
    'Fire/Earth', 'Earth/Fire', 'Wind/Fire', 'Fire/Lake', 'Water/Mountain', 'Thunder/Water',
    'Mountain/Lake', 'Wind/Thunder', 'Lake/Heaven', 'Heaven/Wind', 'Lake/Earth', 'Earth/Wind',
    'Lake/Water', 'Water/Wind', 'Lake/Fire', 'Fire/Wind', 'Thunder/Thunder', 'Mountain/Mountain',
    'Wind/Mountain', 'Thunder/Lake', 'Thunder/Fire', 'Fire/Mountain', 'Wind/Wind', 'Lake/Lake',
    'Wind/Water', 'Water/Lake', 'Wind/Lake', 'Thunder/Mountain', 'Water/Fire', 'Fire/Water'];
// Trigram images to lines, written independently of ic-trigrams.php.
$imgLines = ['Heaven' => '111', 'Earth' => '000', 'Thunder' => '100', 'Water' => '010',
             'Mountain' => '001', 'Wind' => '011', 'Fire' => '101', 'Lake' => '110'];
foreach ($kingWen as $n => $pair) {
    [$up, $lo] = explode('/', $pair);
    check("lines $n ($pair)", $hex[$n]['lines'], $imgLines[$lo] . $imgLines[$up]);
    check("lower $n", $tri[$hex[$n]['lower']]['image'], $lo);
    check("upper $n", $tri[$hex[$n]['upper']]['image'], $up);
    check("by_lines $n", as_ic_by_lines($hex[$n]['lines']), $n);
}
check('64 distinct line patterns', count(array_unique(array_column($hex, 'lines'))), 64);

/* ---- reference 3: King Wen pairing rule --------------------------- */
for ($n = 1; $n <= 63; $n += 2) {
    $a = $hex[$n]['lines'];
    $b = $hex[$n + 1]['lines'];
    $want = ($a === strrev($a)) ? strtr($a, '01', '10') : strrev($a);
    check("pair $n/" . ($n + 1), $b, $want);
}

/* ---- trigrams ------------------------------------------------------ */
check('trigram keys', array_keys($tri), ['qian', 'kun', 'zhen', 'kan', 'gen', 'xun', 'li', 'dui']);
$triRef = [
    'qian' => ['Heaven', 'Father', 'Northwest', '☰', 'HEAVEN'], 'kun' => ['Earth', 'Mother', 'Southwest', '☷', 'EARTH'],
    'zhen' => ['Thunder', 'Eldest son', 'East', '☳', 'THUNDER'], 'kan' => ['Water', 'Middle son', 'North', '☵', 'WATER'],
    'gen' => ['Mountain', 'Youngest son', 'Northeast', '☶', 'MOUNTAIN'], 'xun' => ['Wind', 'Eldest daughter', 'Southeast', '☴', 'WIND'],
    'li' => ['Fire', 'Middle daughter', 'South', '☲', 'FIRE'], 'dui' => ['Lake', 'Youngest daughter', 'West', '☱', 'LAKE'],
];
foreach ($triRef as $k => [$img, $fam, $dir, $ch, $uname]) {
    $t = $tri[$k];
    check("trigram $k image", $t['image'], $img);
    check("trigram $k family", $t['family'], $fam);
    check("trigram $k direction", $t['direction'], $dir);
    check("trigram $k char", $t['char'], $ch);
    check("trigram $k lines", $t['lines'], $imgLines[$img]);
    if ($haveIntl) check("trigram $k intl", IntlChar::charName(mb_ord($ch, 'UTF-8')), 'TRIGRAM FOR ' . $uname);
    foreach (['name', 'pinyin', 'chinese', 'attribute', 'direction_early', 'summary'] as $f) {
        ok("trigram $k $f", isset($t[$f]) && $t[$f] !== '');
    }
}
foreach ($hex as $n => $h) {
    check("split lower $n", $tri[$h['lower']]['lines'], substr($h['lines'], 0, 3));
    check("split upper $n", $tri[$h['upper']]['lines'], substr($h['lines'], 3, 3));
}

/* ---- text fields ---------------------------------------------------- */
function sentences(string $s): int {
    return count(preg_split('/(?<=[.!?])\s+(?=[A-Z"\'(])/', trim($s)));
}
$words = 0;
$lineCount = 0;
foreach ($hex as $n => $h) {
    foreach (['pinyin', 'chinese', 'judgment', 'image', 'reading', 'legge'] as $f) {
        ok("$n $f present", is_string($h[$f]) && trim($h[$f]) !== '');
    }
    ok("$n keywords 3-5", is_array($h['keywords']) && count($h['keywords']) >= 3 && count($h['keywords']) <= 5);
    $j = sentences($h['judgment']);
    ok("$n judgment 3-5 sentences ($j)", $j >= 3 && $j <= 5);
    $i = sentences($h['image']);
    ok("$n image 2-3 sentences ($i)", $i >= 2 && $i <= 3);
    $r = sentences($h['reading']);
    ok("$n reading 3-5 sentences ($r)", $r >= 3 && $r <= 5);
    check("$n six line texts", array_keys($h['line_texts']), [1, 2, 3, 4, 5, 6]);
    $all = implode(' ', array_filter([$h['judgment'], $h['image'], $h['reading'], (string) $h['all_lines']]));
    foreach ($h['line_texts'] as $k => $lt) {
        $lineCount++;
        $c = sentences($lt);
        ok("$n line $k 1-3 sentences ($c)", trim($lt) !== '' && $c >= 1 && $c <= 3);
        $all .= ' ' . $lt;
    }
    if ($n === 1 || $n === 2) {
        ok("$n all_lines present", is_string($h['all_lines']) && trim($h['all_lines']) !== '');
    } else {
        check("$n all_lines null", $h['all_lines'], null);
    }
    ok("$n at most one em dash", substr_count($all, "\u{2014}") <= 1);
    ok("$n no emoji", !preg_match('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $all . ' ' . $h['legge']));
    ok("$n no double spaces", strpos($all, '  ') === false);
    $words += str_word_count($all);
}
check('384 line texts', $lineCount, 384);
echo "Reading text: $words words across 64 hexagrams.\n";

/* ---- casting probabilities ---------------------------------------- */
$want = ['coins' => [6 => 1 / 8, 7 => 3 / 8, 8 => 3 / 8, 9 => 1 / 8],
         'yarrow' => [6 => 1 / 16, 7 => 5 / 16, 8 => 7 / 16, 9 => 3 / 16]];
$casts = 100000;
foreach ($want as $method => $p) {
    $counts = [6 => 0, 7 => 0, 8 => 0, 9 => 0];
    $bad = 0;
    for ($c = 0; $c < $casts; $c++) {
        $cast = as_ic_cast($method);
        foreach ($cast['values'] as $v) $counts[$v]++;
        if ($cast['method'] !== $method || count($cast['values']) !== 6) $bad++;
    }
    check("$method cast shape", $bad, 0);
    $total = $casts * 6;
    $msg = [];
    foreach ($p as $v => $prob) {
        $got = $counts[$v] / $total;
        $msg[] = sprintf('%d=%.4f (want %.4f)', $v, $got, $prob);
        ok(sprintf('%s P(%d) %.4f vs %.4f', $method, $v, $got, $prob), abs($got - $prob) < 0.005);
    }
    echo "$method, $casts casts: " . implode(', ', $msg) . "\n";
}
throws('unknown method', fn() => as_ic_cast('dice'));

/* ---- from_values: primary, relating, changing --------------------- */
$c = as_ic_from_values([7, 7, 7, 7, 7, 7]);
check('all 7 primary', $c['primary'], 1);
check('all 7 relating', $c['relating'], null);
check('all 7 changing', $c['changing'], []);
$c = as_ic_from_values([8, 8, 8, 8, 8, 8]);
check('all 8 primary', $c['primary'], 2);
$c = as_ic_from_values([9, 7, 7, 7, 7, 7]);
check('1.1 changing -> 44', [$c['primary'], $c['changing'], $c['relating']], [1, [1], 44]);
$c = as_ic_from_values([6, 8, 8, 8, 8, 8]);
check('2.1 changing -> 24', [$c['primary'], $c['changing'], $c['relating']], [2, [1], 24]);
$c = as_ic_from_values(['9', '8', '9', '8', '9', '8']);  // 101010 = 63, yang lines change -> 000000
check('string values accepted', [$c['primary'], $c['relating']], [63, 2]);
throws('five values', fn() => as_ic_from_values([7, 7, 7, 7, 7]));
throws('value 5', fn() => as_ic_from_values([7, 7, 5, 7, 7, 7]));
throws('value 10', fn() => as_ic_from_values([7, 7, 7, 10, 7, 7]));
throws('by_lines bad', fn() => as_ic_by_lines('11111'));
throws('by_lines chars', fn() => as_ic_by_lines('11a111'));

/* ---- Zhu Xi focus rules ------------------------------------------- */
function focus_sig(array $cast): array {
    return array_map(fn($i) => [$i['hexagram'], $i['part'], $i['line'], $i['primary']], $cast['focus']['items']);
}
// 0 changing: primary Judgment.
$c = as_ic_from_values([7, 8, 7, 8, 7, 8]);            // 101010 = 63
check('focus 0 rule', $c['focus']['rule'], 'judgment');
check('focus 0 items', focus_sig($c), [[63, 'judgment', null, true]]);
// 1 changing: that line of the primary.
$c = as_ic_from_values([7, 8, 9, 8, 7, 8]);            // 63, line 3 -> 101010 ^ 001000 = 100010 = 3
check('focus 1 relating', $c['relating'], 3);
check('focus 1 items', focus_sig($c), [[63, 'line', 3, true]]);
// 2 changing: both lines of the primary, upper leads.
$c = as_ic_from_values([7, 6, 7, 8, 9, 8]);            // changing 2 and 5
check('focus 2 rule', $c['focus']['rule'], 'lines');
check('focus 2 items', focus_sig($c), [[63, 'line', 5, true], [63, 'line', 2, false]]);
// 3 changing: Judgments of both, primary leads.
$c = as_ic_from_values([9, 9, 9, 8, 8, 8]);            // 111000 = 11 -> 000000 = 2
check('focus 3 hexes', [$c['primary'], $c['relating']], [11, 2]);
check('focus 3 items', focus_sig($c), [[11, 'judgment', null, true], [2, 'judgment', null, false]]);
// 4 changing: the two unchanging lines in the relating hexagram, lower leads.
$c = as_ic_from_values([9, 6, 7, 6, 8, 9]);            // changing 1,2,4,6; still 3,5
check('focus 4 changing', $c['changing'], [1, 2, 4, 6]);
check('focus 4 items', focus_sig($c), [[$c['relating'], 'line', 3, true], [$c['relating'], 'line', 5, false]]);
// 5 changing: the single unchanging line in the relating hexagram.
$c = as_ic_from_values([9, 9, 9, 7, 9, 9]);            // still line 4; 111111 -> 000100 = 16
check('focus 5 relating', $c['relating'], 16);
check('focus 5 items', focus_sig($c), [[16, 'line', 4, true]]);
// 6 changing in 1 and 2: the all-lines text.
$c = as_ic_from_values([9, 9, 9, 9, 9, 9]);
check('focus 6 qian', [$c['relating'], focus_sig($c)], [2, [[1, 'all_lines', null, true]]]);
check('focus 6 qian text', $c['focus']['items'][0]['text'], $hex[1]['all_lines']);
$c = as_ic_from_values([6, 6, 6, 6, 6, 6]);
check('focus 6 kun', [$c['relating'], focus_sig($c)], [1, [[2, 'all_lines', null, true]]]);
// 6 changing elsewhere: the relating Judgment.
$c = as_ic_from_values([9, 6, 9, 6, 9, 6]);            // 63 -> 64
check('focus 6 other', focus_sig($c), [[64, 'judgment', null, true]]);
check('focus 6 rule', $c['focus']['rule'], 'relating_judgment');
// Every count from a real cast gives the right number of items and texts.
$sizes = [0 => 1, 1 => 1, 2 => 2, 3 => 2, 4 => 2, 5 => 1, 6 => 1];
$seen = [];
for ($k = 0; $k < 20000 && count($seen) < 7; $k++) {
    $c = as_ic_cast('coins');
    $n = count($c['changing']);
    $seen[$n] = true;
    check("cast focus size ($n)", count($c['focus']['items']), $sizes[$n]);
    check("cast focus count ($n)", $c['focus']['count'], $n);
    foreach ($c['focus']['items'] as $it) ok("cast focus text ($n)", $it['text'] !== '');
}
check('saw all changing counts 0-6', count($seen), 7);

/* ---- labels and daily --------------------------------------------- */
check('label 9/1', as_ic_line_label(9, 1), 'Nine at the beginning');
check('label 6/3', as_ic_line_label(6, 3), 'Six in the third place');
check('label 8/6', as_ic_line_label(8, 6), 'Six at the top');
$d = new DateTimeImmutable('2026-11-25');
check('daily deterministic', as_ic_daily($d), as_ic_daily(new DateTime('2026-11-25 23:59:00')));
$daily = [];
for ($i = 0; $i < 365; $i++) {
    $v = as_ic_daily($d->modify("+$i day"));
    ok("daily range $i", $v >= 1 && $v <= 64);
    $daily[$v] = true;
}
ok('daily spreads over the year (' . count($daily) . ' distinct)', count($daily) >= 50);

echo ($fails ? "FAILED: $fails" : 'OK') . " ($passes passed)\n";
exit($fails ? 1 : 0);
