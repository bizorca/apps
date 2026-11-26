<?php
/**
 * CLI test for includes/lenormand.php and lenormand-data.php.
 *   php bin/test-lenormand.php        exits 0 when every check passes, 1 otherwise
 *
 * The deck is checked against an independent table of the traditional order
 * and playing-card insets (Hechtel's c. 1799 deck, as catalogued for the
 * British Museum copy and repeated on nineteenth-century decks), the inset set
 * is checked to be exactly one 36-card piquet pack (6 to ace in four suits),
 * and the Grand Tableau geometry is checked on hand-worked positions.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('AS_ROOT', dirname(__DIR__));
if (!function_exists('url')) { function url(string $p): string { return '/astrology' . $p; } }
if (!function_exists('h')) { function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
require AS_ROOT . '/includes/lenormand.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }

$deck = as_ln_deck();

/* ---- the traditional order and insets, written out independently ---- */
$ref = [
    1 => ['Rider', '9H'], ['Clover', '6D'], ['Ship', '10S'], ['House', 'KH'], ['Tree', '7H'], ['Clouds', 'KC'],
    ['Snake', 'QC'], ['Coffin', '9D'], ['Bouquet', 'QS'], ['Scythe', 'JD'], ['Whip', 'JC'], ['Birds', '7D'],
    ['Child', 'JS'], ['Fox', '9C'], ['Bear', '10C'], ['Stars', '6H'], ['Stork', 'QH'], ['Dog', '10H'],
    ['Tower', '6S'], ['Garden', '8S'], ['Mountain', '8C'], ['Crossroads', 'QD'], ['Mice', '7C'], ['Heart', 'JH'],
    ['Ring', 'AC'], ['Book', '10D'], ['Letter', '7S'], ['Man', 'AH'], ['Woman', 'AS'], ['Lily', 'KS'],
    ['Sun', 'AD'], ['Moon', '8H'], ['Key', '8D'], ['Fish', 'KD'], ['Anchor', '9S'], ['Cross', '6C'],
];
check('deck size', count($deck), 36);
check('deck keys', array_keys($deck), range(1, 36));
$seen = [];
foreach ($ref as $n => [$name, $inset]) {
    $c = $deck[$n];
    check("card $n name", $c['name'], $name);
    check("card $n n", $c['n'], $n);
    check("card $n inset", $c['rank'] . strtoupper($c['suit'][0]), $inset);
    $seen[$c['rank'] . $c['suit']] = true;
    foreach (['keywords', 'meaning', 'sheet', 'noun', 'mod', 'topic', 'description', 'german'] as $f) {
        ok("card $n has $f", !empty($c[$f]));
    }
    ok("card $n tone", in_array($c['tone'], [-1, 0, 1], true));
    ok("card $n slug", (bool) preg_match('/^[a-z]+$/', $c['slug']));
    ok("card $n image", is_file(AS_ROOT . '/public/img/lenormand/' . as_ln_image_file($n)));
    ok("card $n mod lowercase", $c['mod'] === lcfirst($c['mod']));
}
ok('back image', is_file(AS_ROOT . '/public/img/lenormand/back.webp'));

// The insets make one piquet pack: 6-10, J, Q, K, A in each suit, once each.
$pack = [];
foreach (['hearts', 'diamonds', 'clubs', 'spades'] as $s) foreach (['6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'] as $r) $pack[$r . $s] = true;
check('insets are a piquet pack', array_keys($seen) == array_keys($pack) || (count($seen) === 36 && !array_diff_key($pack, $seen)), true);

// German insets follow the French ones rank for rank (Hearts=Hearts, Diamonds=Bells, Clubs=Acorns, Spades=Leaves).
$gSuit = ['hearts' => 'Hearts', 'diamonds' => 'Bells', 'clubs' => 'Acorns', 'spades' => 'Leaves'];
foreach ($deck as $n => $c) ok("card $n German suit", str_ends_with($c['german'], 'of ' . $gSuit[$c['suit']]));

// Hechtel's game-board rules that the data repeats.
ok('Anchor wins the game', str_contains($deck[35]['game'], 'winning square'));
ok('Star pays six', str_contains($deck[16]['game'], 'six marks'));
ok('Ship goes to the Birds', str_contains($deck[3]['game'], 'Birds at 12'));

// The 1846 sheet as printed in The Evening World, 19 October 1903: conditions the notes must keep.
ok('sheet: Ring right/left and far', str_contains($deck[25]['sheet'], 'right') && str_contains($deck[25]['sheet'], 'left and far'));
ok('sheet: Clouds light/dark side', str_contains($deck[6]['sheet'], 'light side') && str_contains($deck[6]['sheet'], 'dark side'));
ok('sheet: Lilies above/below', str_contains($deck[30]['sheet'], 'Above you') && str_contains($deck[30]['sheet'], 'below you'));
ok('sheet: Moon beside you', str_contains($deck[32]['sheet'], 'beside you'));
ok('sheet: Clover pain is short when near', str_contains($deck[2]['sheet'], 'near you, the pain is short'));
ok('sheet: Rider comes later', str_contains($deck[1]['sheet'], 'some time later'));
foreach ($deck as $n => $c) ok("card $n sheet has no 'The sheet' prefix", !str_starts_with($c['sheet'], 'The sheet'));

/* ---- classic pairs ---- */
foreach (as_ln_classic_pairs() as $k => $text) {
    ok("classic $k format", (bool) preg_match('/^([1-9]|[12][0-9]|3[0-6])-([1-9]|[12][0-9]|3[0-6])$/', $k));
    [$a, $b] = array_map('intval', explode('-', $k));
    ok("classic $k distinct", $a !== $b);
    ok("classic $k ends with period", str_ends_with($text, '.'));
}

/* ---- pair engine: order matters ---- */
$p = as_ln_pair(3, 1);
check('ship+rider generated', $p, ['text' => 'A journey or a venture, arriving quickly, or as news.', 'classic' => false]);
$p = as_ln_pair(1, 3);
check('rider+ship generated', $p['text'], 'News or a visitor, that comes from far away, or moves on.');
check('heart+ring classic', as_ln_pair(24, 25)['classic'], true);
ok('every pair has text', (function () { for ($a = 1; $a <= 36; $a++) for ($b = 1; $b <= 36; $b++) if ($a !== $b && as_ln_pair($a, $b)['text'] === '') return false; return true; })());

/* ---- codec ---- */
check('decode line3', as_ln_decode('line3', '1,27,31'), [1, 27, 31]);
check('decode dup', as_ln_decode('line3', '1,1,31'), null);
check('decode 37', as_ln_decode('line3', '1,37,31'), null);
check('decode 0', as_ln_decode('line3', '0,2,3'), null);
check('decode leading zero', as_ln_decode('line3', '01,2,3'), null);
check('decode count', as_ln_decode('line5', '1,2,3'), null);
check('decode spread', as_ln_decode('nope', '1,2,3'), null);
check('decode junk', as_ln_decode('line3', '1,2,3x'), null);
check('decode gt', as_ln_decode('gt', implode(',', range(1, 36))), range(1, 36));
check('sig default', as_ln_sig('5'), AS_LN_WOMAN);
check('sig man', as_ln_sig('28'), AS_LN_MAN);
foreach (array_keys(as_ln_spreads()) as $s) {
    for ($t = 0; $t < 20; $t++) {
        $d = as_ln_draw($s);
        if (as_ln_decode($s, as_ln_encode($d)) !== $d) { check("draw roundtrip $s", false, true); break; }
    }
    $passes++;
}
check('url', as_ln_reading_url('line3', [1, 27, 31], 'Will I hear back?'), '/astrology/lenormand-reading.php?s=line3&c=1,27,31&q=Will%20I%20hear%20back%3F');
check('url gt has g', str_contains(as_ln_reading_url('gt', range(1, 36), '', 28), '&g=28'), true);

/* ---- Grand Tableau geometry ---- */
check('rc 0', as_ln_gt_rc(0), [0, 0]);
check('rc 31', as_ln_gt_rc(31), [3, 7]);
check('rc 32', as_ln_gt_rc(32), [4, 2]);
check('rc 35', as_ln_gt_rc(35), [4, 5]);
check('at 4,1', as_ln_gt_at(4, 1), null);
check('at 4,3', as_ln_gt_at(4, 3), 33);
for ($i = 0; $i < 36; $i++) { [$r, $c] = as_ln_gt_rc($i); if (as_ln_gt_at($r, $c) !== $i) check("rc/at roundtrip $i", false, true); }

// Identity layout: card n sits in house n. Woman (29) is position 28: row 3, col 4.
$id = range(1, 36);
$an = as_ln_gt_analysis($id, 29);
check('woman pos', $an['pos'], 28);
check('woman house', $an['house'], 29);
check('woman rc', [$an['row'], $an['col']], [3, 4]);
// Touching: row 2 cols 3-5 (positions 19,20,21), row 3 cols 3,5 (27,29), row 4 cols 3-5 (33,34,35).
check('woman touching', array_keys($an['touching']), [19, 20, 21, 27, 29, 33, 34, 35]);
check('woman touching below', $an['touching'][34], 'below');
// Knight moves from (3,4): (1,3)=11 (1,5)=13 (2,2)=18 (2,6)=22 (4,2)=32 (4,6)=none (5,x)=none.
check('woman knight', $an['knight'], [11, 13, 18, 22, 32]);
check('woman row', $an['row_cards'], [24, 25, 26, 27, 29, 30, 31]);
check('woman col', $an['col_cards'], [4, 12, 20, 34]);
check('woman dist to 0', $an['dist'][0], 4);

// Man (28) at position 27: row 3, col 3. Corner case: a card in the top-left corner.
$layout = range(1, 36);
[$layout[0], $layout[27]] = [$layout[27], $layout[0]]; // put the Man at position 0
$an = as_ln_gt_analysis($layout, 28);
check('corner pos', $an['pos'], 0);
check('corner touching', array_keys($an['touching']), [1, 8, 9]);
check('corner knight', $an['knight'], [10, 17]);
check('corner col', $an['col_cards'], [8, 16, 24]);

// Significator in the fate row, at (4,2): touching (3,1)(3,2)(3,3) and (4,3).
$layout = range(1, 36);
[$layout[32], $layout[28]] = [$layout[28], $layout[32]]; // Woman to position 32
$an = as_ln_gt_analysis($layout, 29);
check('fate pos', [$an['row'], $an['col']], [4, 2]);
check('fate touching', array_keys($an['touching']), [25, 26, 27, 33]);
check('fate knight', $an['knight'], [17, 19, 24, 28]);
check('fate row', $an['row_cards'], [33, 34, 35]);

check('distance words', [as_ln_distance_word(1), as_ln_distance_word(3), as_ln_distance_word(4)], ['near', 'middle distance', 'far']);

/* ---- lean ---- */
check('lean yes', as_ln_lean([31, 33, 1]), 'yes');
check('lean no', as_ln_lean([8, 36, 15]), 'no');
check('lean unclear', as_ln_lean([31, 8, 1]), 'unclear');

echo "$passes passed, $fails failed\n";
exit($fails ? 1 : 0);
