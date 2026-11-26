<?php
/**
 * CLI test for includes/lenormand.php and lenormand-data.php.
 *   php bin/test-lenormand.php        exits 0 when every check passes, 1 otherwise
 *
 * The deck is checked against an independent table of the traditional order
 * and playing-card insets (Hechtel's c. 1799 deck, as catalogued for the
 * British Museum copy and repeated on nineteenth-century decks), the inset set
 * is checked to be exactly one 36-card piquet pack (6 to ace in four suits),
 * the Grand Tableau geometry is checked on hand-worked positions, and
 * Phillippi's sample tableau from The Evening World, 19 October 1903, is laid
 * out and every card the sample mentions is checked against what it says.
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
check('woman touching below', $an['touching'][34], 'at your feet');
check('woman touching above', $an['touching'][20], 'above your head');
check('woman touching reader-left is her right', $an['touching'][27], 'at your right');
check('woman touching below reader-right is her left', $an['touching'][35], 'below, on your left');
// Knight moves from (3,4): (1,3)=11 (1,5)=13 (2,2)=18 (2,6)=22 (4,2)=32 (4,6)=none (5,x)=none.
check('woman knight', $an['knight'], [11, 13, 18, 22, 32]);
check('woman row', $an['row_cards'], [24, 25, 26, 27, 29, 30, 31]);
check('woman col', $an['col_cards'], [4, 12, 20, 34]);
check('woman dist to 0 (3 rows, 4 cols)', $an['dist'][0], 9);
check('woman band to 0', $an['band'][0], 'very far');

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

// Distance: half-steps, a column counts 2 and a row 3.
check('band self', as_ln_gt_band(0, 0), 'self');
check('band touching diagonal', as_ln_gt_band(1, 1), 'very near');
check('band 2 cols', as_ln_gt_band(0, 2), 'near');
check('band 3 cols', as_ln_gt_band(0, -3), 'near');
check('band 3 cols, 1 row', as_ln_gt_band(1, 3), 'near');
check('band 2 rows, 2 cols', as_ln_gt_band(2, 2), 'near');
check('band 2 rows, 3 cols', as_ln_gt_band(-2, 3), 'near');
check('band 4 cols', as_ln_gt_band(0, 4), 'far');
check('band 2 rows, 4 cols', as_ln_gt_band(2, 4), 'far');
check('band 5 cols', as_ln_gt_band(0, 5), 'very far');
check('band 3 rows', as_ln_gt_band(3, 0), 'very far');
check('side: reader-left is the significator\'s right', [as_ln_gt_side(-1), as_ln_gt_side(1), as_ln_gt_side(0)], ['right', 'left', 'centre']);
check('neighbors of 0', as_ln_gt_neighbors(0), [1, 8, 9]);
check('neighbors of 26 (row 4, col 3, over the fate row)', as_ln_gt_neighbors(26), [17, 18, 19, 25, 27, 32, 33]);
check('neighbors of 33 (fate row)', as_ln_gt_neighbors(33), [26, 27, 28, 32, 34]);

/* ---- Phillippi's sample reading, The Evening World, 19 October 1903 ----
 * The tableau exactly as printed (the scan agrees with the transcription;
 * the [?] marks are on numbers in the reading, not in the diagram).
 * Strict checks: every positional statement the sample makes, plus the sheet's
 * condition for each card where the sample's reading agrees. KNOWN lines are
 * where the sample cannot be matched, with the reason; they don't fail. */
$sample = [
    9, 32, 3, 16, 31, 5, 30, 22,
    12, 4, 24, 28, 29, 13, 1, 2,
    19, 21, 20, 15, 33, 18, 23, 34,
    14, 10, 25, 27, 17, 35, 26, 11,
    8, 6, 7, 36,
];
check('sample decodes', as_ln_decode('gt', implode(',', $sample)), $sample);
$an = as_ln_gt_analysis($sample, 29);
$at = array_flip($sample); // card => position
$known = [];
$note = fn(int $n) => as_ln_gt_sheet_note($sample, $an, $at[$n]);

check('sample: Lady at row 2, column 5', [$an['row'], $an['col']], [1, 4]);
// "The Sun, No. 31, which is placed above your head"
check('sample: 31 above your head', $an['spot'][$at[31]], 'head');
check('sample: 31 touch label', $an['touching'][$at[31]], 'above your head');
check('sample: 31 Sun near, happiness', $note(31)['clause'], 'near');
// "the Star, No. 16, which is on your right" (reader's upper left)
check('sample: 16 on your right', $an['side'][$at[16]], 'right');
check('sample: 16 Star, no clouds, good luck', $note(16)['clause'], 'good luck');
// "Your husband, No. 28, who is at your right"
check('sample: 28 at your right', $an['touching'][$at[28]], 'at your right');
// "the child, No. 13, which is at your left"
check('sample: 13 at your left', $an['touching'][$at[13]], 'at your left');
// "The Lilies and Flowers, which overshadow you in Nos. 30 and 9"
check('sample: 30 overshadows (rows above)', $an['zone'][$at[30]], 'above');
check('sample: 9 overshadows (rows above)', $an['zone'][$at[9]], 'above');
check('sample: 30 Lily above, virtuous', $note(30)['clause'], 'above');
// "Fate also employs the Cavalier, No. 1, to speak in your praise": no position given; the sheet's good news holds.
check('sample: 1 Rider good news (4 lucky, 1 unlucky touching)', $note(1)['clause'], 'good news');
// "cards Nos. 2, 3, 24, 4, 5 [?], 32, 27, 18, 26, 21, 20, 15 and 34, which surround you"
foreach ([2, 3, 24, 4, 5, 32, 27, 18, 26, 21, 20, 15, 34] as $n) {
    ok("sample: $n surrounds you (near)", as_ln_gt_is_near($an['band'][$at[$n]]));
}
check('sample: 2 Clover good news', $note(2)['clause'], 'good news');
check('sample: 4 House success, not under you', $note(4)['clause'], 'success');
check('sample: 18 Dog near, faithful friends', $note(18)['clause'], 'near');
check('sample: 34 Fish near, success', $note(34)['clause'], 'near');
// "5 [?]" could be read as 6, but the Clouds are among the cards "far distant", 3 rows down.
check('sample: 5 [?] read as 5 (6 would be very far)', $an['band'][$at[6]], 'very far');
// "The Tower, No. 19, promises you a happy old age"
check('sample: 19 Tower, no clouds, happy old age', $note(19)['clause'], 'old age');
// "No. 17 tells you that you will soon change your place of residence" (sooner the nearer)
ok('sample: 17 Stork near, soon', as_ln_gt_is_near($an['band'][$at[17]]));
// "you will overcome it by the means of No. 25": the Ring on your right, a rich and happy marriage
check('sample: 25 Ring on your right', $note(25)['clause'], 'right');
// "the Key, No. 33, which is placed at your feet"
check('sample: 33 at your feet', $an['spot'][$at[33]], 'feet');
check('sample: 33 touch label', $an['touching'][$at[33]], 'at your feet');
check('sample: 33 Key near, success', $note(33)['clause'], 'near');
// "Nos. 8, 6, 7 and 36, are far distant from you"
foreach ([8, 6, 7, 36] as $n) check("sample: $n far distant", $an['band'][$at[$n]], 'very far');
check('sample: 8 Coffin far, less dangerous', $note(8)['clause'], 'farther');
check('sample: 36 Cross not very near', $note(36)['clause'], 'bad');
check('sample: 6 Clouds left as text', $note(6)['computed'], false);
// The measure separates the sample's classes: the farthest "surrounding" card is nearer than the nearest "far distant" one.
$maxNear = max(array_map(fn($n) => $an['dist'][$at[$n]], [2, 3, 24, 4, 5, 32, 27, 18, 26, 21, 20, 15, 34]));
$minFar = min(array_map(fn($n) => $an['dist'][$at[$n]], [8, 6, 7, 36]));
ok("sample: surround ($maxNear) < far distant ($minFar)", $maxNear < $minFar);

// What the sample says that our rules cannot reproduce.
$known[] = '33 Key: listed among the envious cards (14, 12, 35 [?], 33 [?]) and also "at your feet", helping you; the sample contradicts itself, or the [?] number is misread.';
$known[] = 'Envious cards 14, 12, 35, 33 lie ' . implode(', ', array_map(fn($n) => $an['band'][$at[$n]], [14, 12, 35, 33]))
    . ': no position or distance groups them, so "envious" is the reader\'s theme (Fox, Birds), not a rule. By the sheet, Fox far = nothing to fear (' . $note(14)['clause'] . '), Birds far = a pleasant journey (' . $note(12)['clause'] . ').';
$known[] = '35 Anchor: near you (' . $an['band'][$at[35]] . ', 2 rows down, 1 column), so the sheet gives success and true love (' . $note(35)['clause'] . '); the sample counts it envious. It must be near, since 26 (2 rows, 2 columns) "surrounds" her.';
$known[] = '21 Mountain: the sample counts it among the good cards that surround her, so it is near, and near the sheet warns of a mighty enemy (' . $note(21)['clause'] . ').';
$known[] = '27 Letter: among the good surrounding cards, but the Clouds (6) touch it diagonally from the bottom row, so "without clouds" fails and neither clause applies (' . $note(27)['clause'] . ').';
$known[] = '32 Moon: surrounds her (near) but is not "at the side" (same row, touching), so neither of the sheet\'s readings applies (' . $note(32)['clause'] . ').';
$known[] = '10 Scythe: the sample says its mischief is overcome by 25 and 33; by the sheet it needs lucky cards around it, and only the Ring touches it against 3 unlucky (' . $note(10)['clause'] . '). The Key does not touch it.';
$known[] = '11 Whip ("vanquished"), 14 Fox and 12 Birds (envious): named with no position; 3 Ship, 15 Bear, 20 Garden, 24 Heart, 26 Book only as surrounding cards, which they are. Nothing to match beyond that (3 near = a journey soon; 20 near but not touching = respectable company; 26 Book\'s "position" left as text).';
foreach ($known as $k) echo "KNOWN $k\n";

/* ---- sheet conditions on built layouts ---- */
// Every card but the two figures gets a note, on 50 random tableaux, for both significators.
for ($t = 0; $t < 50; $t++) {
    $d = as_ln_draw('gt');
    foreach ([28, 29] as $g) {
        $a = as_ln_gt_analysis($d, $g);
        foreach ($d as $i => $n) {
            $nt = as_ln_gt_sheet_note($d, $a, $i);
            if (($nt === null) !== in_array($n, [28, 29], true) || ($nt !== null && $nt['text'] === '')) { check("note for $n in draw $t", false, true); break 3; }
        }
    }
}
$passes++;
// Swap two cards of the sample and re-read: helper.
$swap = function (array $l, int $a, int $b): array { $pa = array_search($a, $l, true); $pb = array_search($b, $l, true); [$l[$pa], $l[$pb]] = [$l[$pb], $l[$pa]]; return $l; };
$noteIn = function (array $l, int $n): array { $a = as_ln_gt_analysis($l, 29); return as_ln_gt_sheet_note($l, $a, array_search($n, $l, true)); };
// House at (3,4), straight below the Lady and in the middle columns: beware.
check('House centre under you', $noteIn($swap($sample, 4, 17), 4)['clause'], 'centre under');
// House at (3,0): below but not in the centre.
check('House below, not centre', $noteIn($swap($sample, 4, 14), 4)['clause'], 'success');
// Ring at (1,0): on your row, 4 columns to the reader's left = her right, far: still the happy marriage.
check('Ring right and far', $noteIn($swap($sample, 25, 12), 25)['clause'], 'right');
// Every left-hand card in the sample is near (3 columns at most), so move the Lady to (1,0) and the Ring to (1,7), 7 columns to her left.
$l = $swap($swap($sample, 29, 12), 25, 2);
check('Ring left and far', $noteIn($l, 25)['clause'], 'left far');
// Ring at (1,5): her left, touching: neither.
check('Ring left and near', $noteIn($swap($sample, 25, 13), 25)['clause'], 'neither');
// Lily at (3,6), below: morals in doubt.
check('Lily below', $noteIn($swap($sample, 30, 26), 30)['clause'], 'below');
// Lily next to the Clouds at (4,2): below and surrounded by clouds.
check('Lily below with clouds', $noteIn($swap($sample, 30, 8), 30)['clause'], 'below clouds');
// Moon at the Lady's side.
check('Moon at your side', $noteIn($swap($sample, 32, 13), 32)['clause'], 'side');
// Coffin touching: very near.
check('Coffin very near', $noteIn($swap($sample, 8, 15), 8)['clause'], 'very near');
// Letter with the Clouds near the Lady: grief (if the dark side faces her).
check('Letter, clouds near you', $noteIn($swap($sample, 6, 15), 27)['clause'], 'clouds near you');
// Dog very far and surrounded by clouds: put the Dog at (4,2) beside the Clouds.
check('Dog very far with clouds', $noteIn($swap($sample, 18, 8), 18)['clause'], 'very far clouds');

/* ---- lean ---- */
check('lean yes', as_ln_lean([31, 33, 1]), 'yes');
check('lean no', as_ln_lean([8, 36, 15]), 'no');
check('lean unclear', as_ln_lean([31, 8, 1]), 'unclear');

echo "$passes passed, $fails failed\n";
exit($fails ? 1 : 0);
