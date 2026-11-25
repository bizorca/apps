<?php
/**
 * Cardology engine and meanings test. Run: php bin/test-cardology.php
 * Exits 1 on any failure. Reference values and where each came from are in
 * docs/CARDOLOGY.md ("Verification").
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/cardology.php';
require dirname(__DIR__) . '/includes/cardology-data.php';

$fails = 0;
$passes = 0;
function check(bool $ok, string $what): void
{
    global $fails, $passes;
    if ($ok) {
        $passes++;
    } else {
        $fails++;
        fwrite(STDERR, "FAIL: $what\n");
    }
}
function same($got, $want, string $what): void
{
    check($got === $want, $what . ' (got ' . json_encode($got) . ', want ' . json_encode($want) . ')');
}
function ids(string $s): array
{
    return preg_split('/\s+/', trim($s));
}

// --- 1. Birth cards: every day of a leap year -------------------------------
$order = as_cd_natural_order();
$counts = [];
$d = new DateTimeImmutable('2024-01-01');
for ($i = 0; $i < 366; $i++, $d = $d->modify('+1 day')) {
    $m = (int) $d->format('n');
    $day = (int) $d->format('j');
    $v = 55 - (2 * $m + $day);
    $want = $v === 0 ? 'JOKER' : $order[$v - 1];
    $got = as_cd_birth_card($m, $day);
    same($got, $want, "birth card $m/$day");
    $counts[$got] = ($counts[$got] ?? 0) + 1;
}
same(count($counts), 53, 'all 52 cards plus the Joker occur in a leap year');
same($counts['JOKER'], 1, 'Joker occurs once (December 31)');
// Anchors from the sources.
same(as_cd_birth_card(7, 23), '5C', 'Richmond 1893 worked example: July 23 = Five of Clubs');
same(as_cd_birth_card(12, 31), 'JOKER', 'Richmond: the Jester rules December 31');
same(as_cd_birth_card(1, 15), 'QD', 'cardblueprints methodology: January 15 = Queen of Diamonds');
same(as_cd_birth_card(2, 29), '9C', 'cardblueprints: February 29 = Nine of Clubs');
same(as_cd_birth_card(2, 25), 'KC', 'createtheleap: February 25 = King of Clubs');
same(as_cd_birth_card(12, 30), 'AH', 'December 30 = Ace of Hearts');
same(as_cd_birth_card(1, 1), 'KS', 'January 1 = King of Spades');
same(count(as_cd_cards()), 53, 'as_cd_cards has 53 entries');
same(as_cd_cards()['10D']['name'], 'Ten of Diamonds', 'card name');
same(as_cd_cards()['JOKER']['solar_value'], 0, 'Joker solar value 0');

// --- 2. Quadration and spreads ---------------------------------------------
// cardblueprints.com publishes its spreads as one position permutation
// (new display position o takes old display position P[o]; display order is
// each grid row left to right, then the crown left to right). It was derived
// independently of this code; all 90 spreads must agree.
$P = [37,34,17,42,24,7,4,5,43,27,10,47,30,0,14,51,21,18,1,38,8,22,6,44,41,11,48,31,32,15,12,35,19,2,39,40,23,20,45,28,25,50,9,46,16,13,36,33,3,49,29,26];
$toDisplay = function (array $s): array {
    $out = [];
    for ($r = 0; $r < 7; $r++) {
        foreach (array_reverse(array_slice($s, $r * 7, 7)) as $c) {
            $out[] = $c;
        }
    }
    return array_merge($out, [$s[51], $s[50], $s[49]]);
};
$x = $toDisplay(as_cd_spread(0));
$allMatch = true;
for ($k = 1; $k <= 90; $k++) {
    $y = [];
    for ($o = 0; $o < 52; $o++) {
        $y[$o] = $x[$P[$o]];
    }
    $x = $y;
    if ($toDisplay(as_cd_spread($k)) !== $x) {
        $allMatch = false;
        fwrite(STDERR, "spread $k differs from cardblueprints\n");
    }
}
check($allMatch, 'all 90 quadrated spreads match cardblueprints.com');
same(as_cd_spread(90), as_cd_spread(0), 'Richmond: 90 quadrates return every card to its solar place');
$fixedOk = true;
for ($k = 1; $k < 90; $k++) {
    foreach (AS_CD_FIXED as $c) {
        $fixedOk = $fixedOk && array_search($c, as_cd_spread($k), true) === array_search($c, as_cd_spread(0), true);
    }
}
check($fixedOk, 'JH, 8C, and KS never move');
$life = as_cd_life_spread();
$spirit = as_cd_spirit_spread();
foreach (['AC' => '2H', '7D' => '9H'] as $a => $b) {
    same($life[array_search($a, $spirit, true)], $b, "semi-fixed: $b takes $a's place");
    same($life[array_search($b, $spirit, true)], $a, "semi-fixed: $a takes $b's place");
    same(as_cd_spread(2)[array_search($a, $spirit, true)], $a, "semi-fixed: $a returns home in spread 2");
}
same(implode(' ', array_slice($life, 0, 7)), '3H AC QC 10S 5C 3D AS', 'Life Spread Mercury row');
same([$life[49], $life[50], $life[51]], ['10C', '8D', 'KS'], 'Life Spread crown');
same(as_cd_position(26)['label'], 'Jupiter/Uranus', 'position naming (AH in the Life Spread)');
same(as_cd_position(51)['label'], 'Sun/Saturn', 'crown naming (KS)');

// Life Spread cards (Mercury..Neptune, Pluto, Result) for all 52 cards,
// from aquariusmaximus.com's cardology tables (independent source).
$AM_LIFE = 'AH:AD QD 5H 3C 3S 9H 7C 5D QS;2H:KH KD 6H 4C 2D JS 8C 6D 4S;3H:AC QC 10S 5C 3D AS 7H 7D 5S;4H:4D 2S 8H 6C 6S QH 10C 8D KS;5H:3C 3S 9H 7C 5D QS JC 9D 7S;6H:4C 2D JS 8C 6D 4S 10H 10D 8S;7H:7D 5S JH 9C 9S 2H KH KD 6H;8H:6C 6S QH 10C 8D KS 3H AC QC;9H:7C 5D QS JC 9D 7S 2C KC JD;10H:10D 8S AH AD QD 5H 3C 3S 9H;JH:9C 9S 2H KH KD 6H 4C 2D JS;QH:10C 8D KS 3H AC QC 10S 5C 3D;KH:KD 6H 4C 2D JS 8C 6D 4S 10H;AC:QC 10S 5C 3D AS 7H 7D 5S JH;2C:KC JD 4H 4D 2S 8H 6C 6S QH;3C:3S 9H 7C 5D QS JC 9D 7S 2C;4C:2D JS 8C 6D 4S 10H 10D 8S AH;5C:3D AS 7H 7D 5S JH 9C 9S 2H;6C:6S QH 10C 8D KS 3H AC QC 10S;7C:5D QS JC 9D 7S 2C KC JD 4H;8C:6D 4S 10H 10D 8S AH AD QD 5H;9C:9S 2H KH KD 6H 4C 2D JS 8C;10C:8D KS 3H AC QC 10S 5C 3D AS;JC:9D 7S 2C KC JD 4H 4D 2S 8H;QC:10S 5C 3D AS 7H 7D 5S JH 9C;KC:JD 4H 4D 2S 8H 6C 6S QH 10C;AD:QD 5H 3C 3S 9H 7C 5D QS JC;2D:JS 8C 6D 4S 10H 10D 8S AH AD;3D:AS 7H 7D 5S JH 9C 9S 2H KH;4D:2S 8H 6C 6S QH 10C 8D KS 3H;5D:QS JC 9D 7S 2C KC JD 4H 4D;6D:4S 10H 10D 8S AH AD QD 5H 3C;7D:5S JH 9C 9S 2H KH KD 6H 4C;8D:KS 3H AC QC 10S 5C 3D AS 7H;9D:7S 2C KC JD 4H 4D 2S 8H 6C;10D:8S AH AD QD 5H 3C 3S 9H 7C;JD:4H 4D 2S 8H 6C 6S QH 10C 8D;QD:5H 3C 3S 9H 7C 5D QS JC 9D;KD:6H 4C 2D JS 8C 6D 4S 10H 10D;AS:7H 7D 5S JH 9C 9S 2H KH KD;2S:8H 6C 6S QH 10C 8D KS 3H AC;3S:9H 7C 5D QS JC 9D 7S 2C KC;4S:10H 10D 8S AH AD QD 5H 3C 3S;5S:JH 9C 9S 2H KH KD 6H 4C 2D;6S:QH 10C 8D KS 3H AC QC 10S 5C;7S:2C KC JD 4H 4D 2S 8H 6C 6S;8S:AH AD QD 5H 3C 3S 9H 7C 5D;9S:2H KH KD 6H 4C 2D JS 8C 6D;10S:5C 3D AS 7H 7D 5S JH 9C 9S;JS:8C 6D 4S 10H 10D 8S AH AD QD;QS:JC 9D 7S 2C KC JD 4H 4D 2S;KS:3H AC QC 10S 5C 3D AS 7H 7D';
foreach (explode(';', $AM_LIFE) as $row) {
    [$card, $cards] = explode(':', $row);
    same(as_cd_cards_after($life, $card, 9), ids($cards), "Life Spread cards for $card");
}
// Card Psychology's worked Life Spread example (Two of Spades).
same(as_cd_cards_after($life, '2S', 9), ids('8H 6C 6S QH 10C 8D KS 3H AC'), 'Card Psychology: 2S Life Spread');

// Karma cards (aquariusmaximus.com "karma wheel": next = displaced_by, previous = displaces).
$AM_KARMA = 'AH:3H AD;2H:AC AC;3H:QC AH;4H:10S 4S;5H:5C 4D;6H:3D 4C;7H:AS 8H;8H:7H 7S;9H:7D 7D;10H:5S JC;QH:9C 10S;KH:9S 2C;AC:2H 2H;2C:KH AS;3C:KD 5D;4C:6H 5C;5C:4C 5H;6C:2D 8S;7C:JS 8D;9C:6D QH;10C:4S JS;JC:10H JD;QC:10D 3H;KC:8S 2S;AD:AH 2D;2D:AD 6C;3D:QD 6H;4D:5H 5S;5D:3C 9D;6D:3S 9C;7D:9H 9H;8D:7C QS;9D:5D QD;10D:QS QC;JD:JC 3S;QD:9D 3D;KD:7S 3C;AS:2C 7H;2S:KC 6S;3S:JD 6D;4S:4H 10C;5S:4D 10H;6S:2S 9S;7S:8H KD;8S:6C KC;9S:6S KH;10S:QH 4H;JS:10C 7C;QS:8D 10D';
foreach (explode(';', $AM_KARMA) as $row) {
    [$card, $pair] = explode(':', $row);
    [$next, $prev] = ids($pair);
    same(as_cd_karma($card), ['displaces' => [$prev], 'displaced_by' => [$next]], "karma cards for $card");
}
same(as_cd_karma('KS'), ['displaces' => [], 'displaced_by' => []], 'fixed cards have no karma cards');

// --- 3. Ruling cards ---------------------------------------------------------
// Non-cusp values agree with cardblueprints.com's published 366-date table;
// cusp values follow the rule in CARDOLOGY.md (and also match that table).
$ruling = [
    [1, 1, ['5C']],          // Capricorn, Saturn
    [2, 2, ['5S']],          // Aquarius, Uranus
    [3, 5, ['6H']],          // Pisces, Neptune
    [4, 7, ['5S']],          // Aries, Mars
    [5, 5, ['7D']],          // Taurus, Venus
    [6, 9, ['KS']],          // Gemini, Mercury
    [7, 4, ['KC']],          // Cancer, Moon (card before the birth card)
    [8, 12, ['AD']],         // Leo, Sun (the birth card itself)
    [9, 9, ['JS']],          // Virgo, Mercury
    [10, 10, ['5C']],        // Libra, Venus
    [11, 11, ['KH', 'JS']],  // Scorpio, Mars and Pluto
    [12, 12, ['8D']],        // Sagittarius, Jupiter
    [3, 21, ['8S', '6D']],   // Pisces/Aries cusp
    [8, 23, ['3C', '3S']],   // Leo/Virgo cusp
    [9, 22, ['KC', 'JD']],   // Virgo/Libra cusp
    [10, 23, ['8D', 'KS', '5C']], // Libra/Scorpio cusp: Venus, Mars, Pluto
    [12, 21, ['AD', 'QD']],  // Sagittarius/Capricorn cusp
    [12, 31, ['JOKER']],
];
foreach ($ruling as [$m, $day, $want]) {
    same(as_cd_ruling_cards($m, $day), $want, "ruling cards $m/$day");
}
$p = as_cd_profile(12, 30);
same($p['birth'], 'AH', 'profile birth');
same($p['life_spread_position']['label'], 'Jupiter/Uranus', 'profile Life Spread position');
same($p['family'], null, 'AH has no family');
same(as_cd_profile(9, 26)['family'], 'fixed', 'JH is fixed');
same(as_cd_profile(1, 20)['family'], 'semi-fixed', '7D (January 20) is semi-fixed');
same(as_cd_profile(1, 20)['semi_fixed_partner'], '9H', '7D partner is 9H');

// --- 4. Yearly spreads ----------------------------------------------------------
// Card Psychology (cardpsychology.substack.com), King of Hearts (born June 30).
$y = as_cd_year(6, 30, 1);
same(array_column($y['periods'], 'card'), ids('8S JC 10S 5H KC 7H 2D'), 'KH age 1 period cards');
same([$y['pluto'], $y['result']], ['2S', '9C'], 'KH age 1 Pluto and Result');
same([$y['environment'], $y['displacement']], ['9S', '2C'], 'KH age 1 Environment and Displacement');
$y = as_cd_year(6, 30, 6);
same(array_column($y['periods'], 'card'), ids('KD 3C QS 9C 8C 4D 3S'), 'KH age 6 period cards');
same([$y['pluto'], $y['result']], ['6H', '4S'], 'KH age 6 Pluto and Result');
// Card Psychology, Eight of Diamonds (born June 9): Long Range by age.
$lr = [];
foreach (range(0, 6) as $a) {
    $lr[] = as_cd_year(6, 9, $a)['long_range'];
}
same($lr, ids('KS 3H AC QC 10S 5C 3D'), '8D Long Range ages 0-6');
$s0 = as_cd_year(6, 9, 0)['seven_year'];
same([$s0['pluto'], $s0['result']], ['AS', '7H'], '8D seven-year Pluto and Result, ages 0-6');
$lr = [];
foreach (range(42, 48) as $a) {
    $lr[] = as_cd_year(6, 9, $a)['long_range'];
}
same($lr, ids('8H 9D 2C 5H 9H QH AS'), '8D Long Range ages 42-48');
$s6 = as_cd_year(6, 9, 42)['seven_year'];
same([$s6['environment'], $s6['displacement']], ['10S', 'AD'], '8D seven-year Environment and Displacement, ages 42-48');
// createtheleap.com (Empowered Cardology): Seven of Clubs (born March 29).
$lr = [];
foreach ([28, 29, 32, 33, 34] as $a) {
    $lr[] = as_cd_year(3, 29, $a)['long_range'];
}
same($lr, ids('3S QD 9S 7D 4C'), '7C Long Range ages 28, 29, 32, 33, 34');
// createtheleap.com: King of Clubs, born February 25.
$lr = [];
foreach ([59, 60, 61] as $a) {
    $lr[] = as_cd_year(2, 25, $a)['long_range'];
}
same($lr, ids('JD 9C KS'), 'KC Long Range ages 59-61');
$noSelf = true;
foreach (range(0, 89) as $a) {
    $noSelf = $noSelf && as_cd_year(6, 9, $a)['long_range'] !== '8D';
}
check($noSelf, 'a birth card is never its own Long Range card');
same(as_cd_year(9, 26, 3)['environment'], null, 'fixed cards have no Environment card');
same(as_cd_year(12, 31, 5)['supported'], false, 'Joker has no yearly spread');

// --- 5. 52-day periods -----------------------------------------------------------
$pp = as_cd_periods(1, 1, 2025);
same(array_column($pp, 'start'), ['1-1', '2-22', '4-15', '6-6', '7-28', '9-18', '11-9'], 'January 1 period starts');
same($pp[6]['end'], '12-31', 'Neptune ends the day before the birthday');
same(array_sum(array_column($pp, 'days')), 365, 'periods cover a common year');
same(as_cd_periods(9, 3, 2025)[1]['start'], '10-25', 'Card Psychology: September 3 birthday, Venus starts October 25');
same(array_sum(array_column(as_cd_periods(1, 1, 2024), 'days')), 366, 'periods cover a leap year');
same(as_cd_periods(2, 29, 2025)[0]['start_date'], '2025-02-28', 'February 29 birthday falls on February 28 in common years');

// --- 6. Current and daily ------------------------------------------------------------
$c = as_cd_current(1990, 6, 30, new DateTimeImmutable('1991-08-01'));
same($c['age'], 1, 'current age');
same([$c['period']['planet'], $c['period']['card']], ['Mercury', '8S'], 'current period card');
same(as_cd_current(1990, 6, 30, new DateTimeImmutable('1991-06-29'))['age'], 0, 'age before birthday');
$dl = as_cd_daily('KH', new DateTimeImmutable('2026-07-23'));
same($dl['calendar_card'], '5C', 'calendar card for July 23');
same($dl['personal'], null, 'no personal daily card without a birth date');
$dl = as_cd_daily('KH', new DateTimeImmutable('1990-07-02'), new DateTimeImmutable('1990-06-30'));
// Week 0 uses the Life Spread; July 2, 1990 is a Monday, so the Mercury card.
same($dl['personal']['card'], as_cd_cards_after($life, 'KH', 1)[0], 'personal daily card, week 0, Monday');
same(as_cd_daily('XX', new DateTimeImmutable()), null, 'unknown card gives null');

// --- 7. Meanings ---------------------------------------------------------------------
$emDash = "\u{2014}";
foreach (array_keys(as_cd_cards()) as $id) {
    $m = as_cd_m_card($id);
    check(is_array($m), "meaning exists for $id");
    if (!is_array($m)) {
        continue;
    }
    foreach (['name', 'keywords', 'as_birth_card', 'as_ruling_card', 'in_period', 'shadow'] as $f) {
        check(!empty($m[$f]), "$id has $f");
    }
    same($m['name'], as_cd_card_name($id), "$id meaning name");
    $all = implode(' ', array_filter($m, 'is_string'));
    check(substr_count($all, $emDash) <= 1, "$id has at most one em dash");
    check(!preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $all), "$id has no emoji");
}
foreach (['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Long Range', 'Pluto', 'Result', 'Environment', 'Displacement'] as $pl) {
    check(is_string(as_cd_m_planet($pl)) && as_cd_m_planet($pl) !== '', "planet meaning $pl");
}
foreach (['hearts', 'clubs', 'diamonds', 'spades'] as $s) {
    check(is_string(as_cd_m_suit($s)) && as_cd_m_suit($s) !== '', "suit meaning $s");
}
foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $r) {
    check(is_string(as_cd_m_rank($r)) && as_cd_m_rank($r) !== '', "rank meaning $r");
}

echo "$passes passed, $fails failed\n";
exit($fails > 0 ? 1 : 0);
