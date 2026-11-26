<?php
/**
 * CLI test for includes/oracle.php and the Financial Oracle data.
 *   php bin/test-oracle.php        exits 0 when every check passes, 1 otherwise
 *
 * Checks the deck against an independent list of the 36 card names in printed
 * order (No. 1-36), that oracle-data.php still matches Jassen's source files
 * word for word (when the Reflections web copy is present on this machine),
 * that every card has a draft message following the house rules, the URL
 * codec, the draw, the card of the day, and that every image exists.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('AS_ROOT', dirname(__DIR__));
if (!function_exists('url')) { function url(string $p): string { return '/astrology' . $p; } }
if (!function_exists('h')) { function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
require AS_ROOT . '/includes/oracle.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }

$deck = as_or_deck();

/* ---- the printed order, written out independently (dtc-tarot/finance/contact-sheet.png) ---- */
$ref = [1 => 'Ballast', 'The Doorframe', 'Low Tide', 'The Lantern', 'Ember', 'The Unsent Letter', 'Weathervane',
    'The Long Table', 'Sediment', 'The Second Draft', 'Fault Line', 'The Lighthouse', 'Driftwood', 'The Open Hand',
    'Scaffolding', 'The Wintering', 'Undertow', 'The Kiln', 'Salt', 'The Hinge', 'Fallow', 'The Ferryman', 'Thaw',
    'The Whetstone', 'Stowaway', 'The Clearing', 'The Ledger', 'The Trellis', 'Echo', 'The Bell', 'The Loom',
    'Watershed', 'The Cairn', 'The Aperture', 'The Starter', 'Nightwatch'];
check('deck size', count($deck), 36);
check('deck keys', array_keys($deck), range(1, 36));
foreach ($ref as $n => $name) {
    $c = $deck[$n];
    check("card $n name", $c['name'], $name);
    check("card $n n", $c['n'], $n);
    foreach (['slug', 'meaning', 'sit', 'keep', 'message'] as $f) ok("card $n has $f", trim((string) $c[$f]) !== '');
    ok("card $n slug", (bool) preg_match('/^[a-z][a-z-]*$/', $c['slug']));
    check("card $n by slug", as_or_by_slug($c['slug']), $n);
    ok("card $n image", is_file(AS_ROOT . '/public/img/oracle/' . as_or_image_file($n)));
    $file = AS_ROOT . '/public/img/oracle/' . as_or_image_file($n);
    if (is_file($file)) {
        $size = getimagesize($file);
        check("card $n image size", [$size[0] ?? 0, $size[1] ?? 0], [600, 1037]);
    }
    // Spot checks on the keeplines, as printed on the faces.
}
ok('back image', is_file(AS_ROOT . '/public/img/oracle/back.webp'));
check('keepline 1', $deck[1]['keep'], 'Not all of my dead weight is dead. Some of it is ballast.');
check('keepline 27', $deck[27]['keep'], 'The real number is less frightening than my estimate of it.');
check('keepline 36', $deck[36]['keep'], 'Keeping the watch is real work, and I am allowed to be relieved.');

/* ---- the deck text is Jassen's, verbatim ---- */
$src = dirname(AS_ROOT, 2) . '/hypnosis/website/apps/reflections/includes';
if (is_file($src . '/cards.php') && is_file($src . '/editions/finance.php')) {
    require_once $src . '/cards.php';
    $cards = reflection_cards();
    $fin = require $src . '/editions/finance.php';
    foreach ($cards as $i => $c) {
        $n = $i + 1;
        check("card $n slug matches source", $deck[$n]['slug'], $c['slug']);
        check("card $n name matches source", $deck[$n]['name'], $c['name']);
        foreach (['meaning', 'sit', 'keep'] as $f) {
            check("card $n $f matches source", $deck[$n][$f], $fin['cards'][$c['slug']][$f]);
        }
    }
} else {
    echo "note: Reflections source not on this machine; skipped the verbatim check\n";
}

/* ---- the draft messages follow the rules ---- */
$messages = require AS_ROOT . '/includes/meanings/or-messages.php';
check('36 messages', count($messages), 36);
check('message keys are the slugs', array_keys($messages), array_map(fn($c) => $c['slug'], array_values($deck)));
$banned = '/\b(universe|manifest\w*|abundance will|will bring you|windfall|you will (?:get|receive|win|be rich)|guarantee\w*|lottery|jackpot)\b/i';
foreach ($messages as $slug => $m) {
    ok("message $slug no prediction words", !preg_match($banned, $m));
    ok("message $slug at most one em dash", substr_count($m, "\u{2014}") <= 1);
    $w = str_word_count($m);
    ok("message $slug length ($w words)", $w >= 40 && $w <= 90);
    ok("message $slug no emoji", !preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $m));
}

/* ---- spreads ---- */
$spreads = as_or_spreads();
check('spread keys', array_keys($spreads), ['day', 'one', 'three', 'five']);
foreach ($spreads as $k => $sp) {
    check("spread $k positions", count($sp['positions']), $sp['count']);
    foreach ($sp['positions'] as $p) ok("spread $k position has label and lens", count($p) === 2 && $p[0] !== '' && $p[1] !== '');
}
ok('day is not drawable', $spreads['day']['drawable'] === false);

/* ---- drawing ---- */
foreach (['one', 'three', 'five'] as $s) {
    for ($t = 0; $t < 200; $t++) {
        $cards = as_or_draw($s);
        if (count($cards) !== $spreads[$s]['count'] || count(array_unique($cards)) !== count($cards) || min($cards) < 1 || max($cards) > 36) {
            ok("draw $s valid", false);
            break;
        }
        if (as_or_decode($s, as_or_encode($cards)) !== $cards) { ok("draw $s round-trips", false); break; }
    }
    $passes++;
}
// Every card can come up: 3000 single draws should hit all 36.
$seen = [];
for ($t = 0; $t < 3000; $t++) $seen[as_or_draw('one')[0]] = true;
check('all 36 cards drawable', count($seen), 36);

/* ---- the codec ---- */
check('decode three', as_or_decode('three', '4,27,12'), [4, 27, 12]);
check('decode five', as_or_decode('five', '1,2,3,4,36'), [1, 2, 3, 4, 36]);
check('decode bad spread', as_or_decode('ten', '1'), null);
check('decode too few', as_or_decode('three', '1,2'), null);
check('decode too many', as_or_decode('one', '1,2'), null);
check('decode duplicate', as_or_decode('three', '5,5,6'), null);
check('decode zero', as_or_decode('one', '0'), null);
check('decode 37', as_or_decode('one', '37'), null);
check('decode leading zero', as_or_decode('one', '07'), null);
check('decode junk', as_or_decode('three', '1,2,x'), null);
check('decode empty', as_or_decode('one', ''), null);
check('url three', as_or_reading_url('three', [4, 27, 12], 'Am I ok?'), '/astrology/oracle-reading.php?s=three&c=4,27,12&q=Am%20I%20ok%3F');
check('url new', as_or_reading_url('one', [9], '', null, ['new' => 1]), '/astrology/oracle-reading.php?s=one&c=9&new=1');
check('card url', as_or_card_url(12), '/astrology/oracle-card.php?c=12');

/* ---- card of the day ---- */
$d1 = new DateTimeImmutable('2026-11-25', new DateTimeZone(AS_OR_DAILY_TZ));
$n1 = as_or_daily($d1);
ok('daily in range', $n1 >= 1 && $n1 <= 36);
check('daily is stable', as_or_daily(new DateTimeImmutable('2026-11-25 23:59', new DateTimeZone(AS_OR_DAILY_TZ))), $n1);
// The hash is fixed, so today's card never changes between releases.
check('daily 2026-11-25', $n1, (int) (hexdec(substr(hash('sha256', 'as-oracle-daily:2026-11-25'), 0, 7)) % 36) + 1);
$counts = array_fill(1, 36, 0);
$d = new DateTimeImmutable('2026-01-01');
for ($i = 0; $i < 3650; $i++) { $counts[as_or_daily($d)]++; $d = $d->modify('+1 day'); }
ok('daily covers every card in ten years', min($counts) > 0);
ok('daily roughly even (each 50-160 of 3650)', min($counts) >= 50 && max($counts) <= 160);
$changes = 0; $d = new DateTimeImmutable('2026-01-01'); $prev = as_or_daily($d);
for ($i = 0; $i < 365; $i++) { $d = $d->modify('+1 day'); $c = as_or_daily($d); if ($c !== $prev) $changes++; $prev = $c; }
ok('daily changes most days', $changes > 330);
check('day url', as_or_day_url($d1), '/astrology/oracle-reading.php?s=day&c=' . $n1 . '&d=2026-11-25');
check('decode day', as_or_decode('day', (string) $n1, '2026-11-25'), [$n1]);
check('decode day wrong card', as_or_decode('day', (string) ($n1 % 36 + 1), '2026-11-25'), null);
check('decode day no date', as_or_decode('day', (string) $n1, null), null);
check('decode day bad date', as_or_decode('day', (string) $n1, '2026-02-30'), null);
check('parse day', as_or_parse_day('2026-02-29'), null);
ok('parse day ok', as_or_parse_day('2028-02-29') instanceof DateTimeImmutable);
// Chicago, not UTC: at 03:00 UTC on Nov 26 it is still Nov 25 in Chicago.
$chicago = (new DateTimeImmutable('2026-11-26 03:00', new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(AS_OR_DAILY_TZ));
check('daily date is Chicago', $chicago->format('Y-m-d'), '2026-11-25');

/* ---- text cleaning ---- */
check('clean question', as_or_clean_text("  Hi\tthere\n ", 500), 'Hi there');
check('clean note keeps newlines', as_or_clean_text("a\nb", 500, true), "a\nb");
check('clean caps length', mb_strlen(as_or_clean_text(str_repeat('é', 600), 500)), 500);

/* ---- rendering ---- */
$face = as_or_face(27);
ok('face has image', str_contains($face, '/astrology/img/oracle/27-the-ledger.webp'));
ok('face alt has keepline', str_contains($face, 'less frightening than my estimate of it'));
ok('back has image', str_contains(as_or_back(), 'back.webp'));

echo ($fails ? "$fails FAILED, " : '') . "$passes passed\n";
exit($fails ? 1 : 0);
