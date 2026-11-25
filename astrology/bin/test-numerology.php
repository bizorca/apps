<?php
/**
 * CLI test for includes/numerology.php and the nu-* meaning files.
 *   php bin/test-numerology.php        exits 0 when every check passes, 1 otherwise
 *
 * Worked examples were computed by hand with the conventions in
 * docs/NUMEROLOGY.md (each expected value has its arithmetic beside it).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/numerology.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}

/* ---- reduce -------------------------------------------------------- */
check('reduce 1985', as_nu_reduce(1985), 5);              // 23 -> 5
check('reduce 29 keeps 11', as_nu_reduce(29), 11);
check('reduce 29 no masters', as_nu_reduce(29, false), 2);
check('reduce 1993 keeps 22', as_nu_reduce(1993), 22);    // 1+9+9+3 = 22
check('reduce 1993 no masters', as_nu_reduce(1993, false), 4);
check('reduce 33', as_nu_reduce(33), 33);
check('reduce 0', as_nu_reduce(0), 0);
check('reduce 38 passes through 11', as_nu_reduce(38), 11); // 3+8 = 11
check('letters A J S', [as_nu_letter_value('A'), as_nu_letter_value('J'), as_nu_letter_value('S')], [1, 1, 1]);
check('letters I R Z', [as_nu_letter_value('I'), as_nu_letter_value('R'), as_nu_letter_value('Z')], [9, 9, 8]);

/* ---- name folding -------------------------------------------------- */
check('fold accents', as_nu_name_words('José Muñoz'), ['JOSE', 'MUNOZ']);
check('fold special letters', as_nu_name_words('Søren Weiß-Ærø'), ['SOREN', 'WEISS', 'AERO']);
check('apostrophe joins', as_nu_name_words("Siobhán O'Brien Jr."), ['SIOBHAN', 'OBRIEN', 'JR']);
check('empty name', as_nu_name_words(' 123 - '), []);

/* ---- Y heuristic --------------------------------------------------- */
$yv = fn(string $w, int $i) => as_nu_y_is_vowel($w, $i);
check('Y in LYNN is a vowel', $yv('LYNN', 1), true);
check('Y in BRYAN is a vowel', $yv('BRYAN', 2), true);
check('Y in MARY is a vowel', $yv('MARY', 3), true);
check('Y in YVONNE is a vowel', $yv('YVONNE', 0), true);
check('Y in YOLANDA is a consonant', $yv('YOLANDA', 0), false);
check('Y in KAY is a consonant', $yv('KAY', 2), false);
check('Y in JOYCE is a consonant', $yv('JOYCE', 2), false);

/* ---- Worked example 1: Thomas Alva Edison, 1847-02-11 ---------------
 * LP: month 2; day 11 (master kept); year 1847 = 20 = 2; 2+11+2 = 15 = 6.
 * Expression: THOMAS 2+8+6+4+1+1 = 22 (kept); ALVA 1+3+4+1 = 9;
 *   EDISON 5+4+9+1+6+5 = 30 = 3; 22+9+3 = 34 = 7.
 * Soul Urge: O6 A1 = 7; A1 A1 = 2; E5 I9 O6 = 20 = 2; 7+2+2 = 11 (master).
 * Personality: T2 H8 M4 S1 = 15 = 6; L3 V4 = 7; D4 S1 N5 = 10 = 1; 6+7+1 = 14
 *   (karmic debt 14) = 5.
 * Maturity: 6+7 = 13 (karmic debt 13) = 4.
 * Lessons: no G, P, or Y (value 7). Passion: 1 (A, A, A, S, S = five 1s).
 * Pinnacles: m2 d2 y2 -> 4, 4, 8, 4; challenges all 0; P1 to age 36-6 = 30. */
$p = as_nu_profile('Thomas Alva Edison', 1847, 2, 11);
check('E1 life path', $p['life_path']['value'], 6);
check('E1 expression', $p['expression']['value'], 7);
check('E1 soul urge', [$p['soul_urge']['value'], $p['soul_urge']['master']], [11, true]);
check('E1 personality', [$p['personality']['value'], $p['personality']['karmic_debt']], [5, 14]);
check('E1 birthday', [$p['birthday']['value'], $p['birthday']['master']], [11, true]);
check('E1 maturity', [$p['maturity']['value'], $p['maturity']['karmic_debt']], [4, 13]);
check('E1 karmic lessons', $p['karmic_lessons'], [7]);
check('E1 hidden passion', $p['hidden_passion'], [1]);
check('E1 pinnacles', array_column($p['pinnacles'], 'value'), [4, 4, 8, 4]);
check('E1 challenges', array_column($p['challenges'], 'value'), [0, 0, 0, 0]);
check('E1 pinnacle ages', array_map(fn($x) => [$x['from_age'], $x['to_age']], $p['pinnacles']),
    [[0, 30], [31, 39], [40, 48], [49, null]]);

/* ---- Worked example 2: master Life Path 22, Ana María López, 1980-04-09
 * LP: 4 + 9 + (1980 = 18 = 9) = 22, kept. (Summing every digit, 4+9+1+9+8+0
 * = 31 = 4, would lose the master; that is why the parts are reduced first.)
 * Accent: MARÍA -> MARIA, LÓPEZ -> LOPEZ.
 * Expression: ANA 7; MARIA 4+1+9+9+1 = 24 = 6; LOPEZ 3+6+7+5+8 = 29 = 11;
 *   7+6+11 = 24 = 6. Soul: 2 + 11 + 11 = 24 = 6. Personality: 5 + 4 + 9 = 18 = 9.
 * Maturity: 22 + 6 = 28 = 10 = 1. Lessons: 2 (no B, K, or T).
 * Pinnacles: m4 d9 y9: 13=4, 18=9, 13=4, 13=4; challenges 5, 0, 5, 5;
 *   P1 to age 36-4 = 32 (22 counts as 4 for the age). */
$p = as_nu_profile('Ana María López', 1980, 4, 9);
check('E2 life path', [$p['life_path']['value'], $p['life_path']['master'], $p['life_path']['single']], [22, true, 4]);
check('E2 name used', $p['name_used'], 'ANA MARIA LOPEZ');
check('E2 expression', $p['expression']['value'], 6);
check('E2 soul urge', $p['soul_urge']['value'], 6);
check('E2 personality', $p['personality']['value'], 9);
check('E2 maturity', $p['maturity']['value'], 1);
check('E2 karmic lessons', $p['karmic_lessons'], [2]);
check('E2 pinnacles', array_column($p['pinnacles'], 'value'), [4, 9, 4, 4]);
check('E2 challenges', array_column($p['challenges'], 'value'), [5, 0, 5, 5]);
check('E2 first pinnacle ends', $p['pinnacles'][0]['to_age'], 32);

/* ---- Worked example 3: karmic debt 19 and Y as a vowel,
 * Lynn Bryant Kay, 1988-07-04.
 * LP: 7 + 4 + (1988 = 26 = 8) = 19 (karmic debt 19) = 10 = 1.
 * Y: vowel in LYNN and BRYANT, consonant in KAY.
 * Expression: LYNN 3+7+5+5 = 20 = 2; BRYANT 2+9+7+1+5+2 = 26 = 8;
 *   KAY 2+1+7 = 10 = 1; 2+8+1 = 11 (master).
 * Soul: Y7; Y7 A1 = 8; A1; 7+8+1 = 16 (karmic debt 16) = 7.
 * Personality: L3 N5 N5 = 13 = 4; B2 R9 N5 T2 = 18 = 9; K2 Y7 = 9; 22 (master).
 * Pinnacles: m7 d4 y8: 11 (kept), 12=3, 11+3 = 14 = 5, 15=6; P1 to 35.
 * Challenges: 3, 4, 1, 1. Lessons 4, 6, 8. Passion: 2, 5, and 7 tie (three each). */
$p = as_nu_profile('Lynn Bryant Kay', 1988, 7, 4);
check('E3 life path', [$p['life_path']['value'], $p['life_path']['karmic_debt']], [1, 19]);
check('E3 expression', [$p['expression']['value'], $p['expression']['master']], [11, true]);
check('E3 soul urge', [$p['soul_urge']['value'], $p['soul_urge']['karmic_debt']], [7, 16]);
check('E3 personality', $p['personality']['value'], 22);
check('E3 maturity', $p['maturity']['value'], 3); // 1 + 11 = 12 = 3
check('E3 pinnacles', array_column($p['pinnacles'], 'value'), [11, 3, 5, 6]);
check('E3 challenges', array_column($p['challenges'], 'value'), [3, 4, 1, 1]);
check('E3 first pinnacle ends', $p['pinnacles'][0]['to_age'], 35);
check('E3 karmic lessons', $p['karmic_lessons'], [4, 6, 8]);
check('E3 hidden passion', $p['hidden_passion'], [2, 5, 7]);

/* ---- Worked example 4: master Life Path 33 and accented name,
 * José Muñoz, 1991-09-22.
 * LP: 9 + 22 (kept) + (1991 = 20 = 2) = 33 (kept). Single digit 6, so P1 to 30.
 * Expression: JOSE 1+6+1+5 = 13 = 4; MUNOZ 4+3+5+6+8 = 26 = 8; 12 = 3.
 * Soul: O6 E5 = 11; U3 O6 = 9; 20 = 2. Personality: J1 S1 = 2; M4 N5 Z8 = 17 = 8; 10 = 1.
 * Pinnacles: m9 d4 y2: 13=4, 6, 10=1, 11 (kept). Challenges 5, 2, 3, 7. */
$p = as_nu_profile('José Muñoz', 1991, 9, 22);
check('E4 life path', [$p['life_path']['value'], $p['life_path']['master']], [33, true]);
check('E4 expression', $p['expression']['value'], 3);
check('E4 soul urge', $p['soul_urge']['value'], 2);
check('E4 personality', $p['personality']['value'], 1);
check('E4 birthday', [$p['birthday']['value'], $p['birthday']['master'], $p['birthday']['reduced']], [22, true, 22]);
check('E4 maturity', $p['maturity']['value'], 9); // 33 + 3 = 36 = 9
check('E4 pinnacles', array_column($p['pinnacles'], 'value'), [4, 6, 1, 11]);
check('E4 challenges', array_column($p['challenges'], 'value'), [5, 2, 3, 7]);
check('E4 first pinnacle ends', $p['pinnacles'][0]['to_age'], 30);

/* ---- Worked example 5: Y in three positions, Yolanda Mary Joyce, 1985-11-29.
 * LP: 11 (kept) + 29 = 11 (kept) + (1985 = 23 = 5) = 27 = 9.
 * Y: consonant in YOLANDA (start, before O) and JOYCE (after O), vowel in MARY.
 * Soul: O6 A1 A1 = 8; A1 Y7 = 8; O6 E5 = 11; 27 = 9.
 * Personality: Y7 L3 N5 D4 = 19 = 1; M4 R9 = 13 = 4; J1 Y7 C3 = 11; 16 (debt) = 7.
 * Expression: 27 = 9; 21 = 3; 22 (kept); 34 = 7. */
$p = as_nu_profile('Yolanda Mary Joyce', 1985, 11, 29);
check('E5 life path', $p['life_path']['value'], 9);
check('E5 expression', $p['expression']['value'], 7);
check('E5 soul urge', $p['soul_urge']['value'], 9);
check('E5 personality', [$p['personality']['value'], $p['personality']['karmic_debt']], [7, 16]);
check('E5 birthday', [$p['birthday']['value'], $p['birthday']['reduced']], [29, 11]);

/* ---- Worked example 6: birthday karmic debt and the Y override,
 * Mary Ellen Carter, 1972-03-14.
 * LP: 3 + (14 = 5) + (1972 = 19 = 10 = 1) = 9. Birthday 14 is karmic debt 14.
 * Expression: MARY 21 = 3; ELLEN 21 = 3; CARTER 29 = 11; 17 = 8.
 * Soul (auto, Y vowel): A1 Y7 = 8; E5 E5 = 10 = 1; A1 E5 = 6; 15 = 6.
 * Personality (auto): M4 R9 = 13 = 4; L3 L3 N5 = 11; C3 R9 T2 R9 = 23 = 5; 20 = 2.
 * With y=consonant: soul 1 + 1 + 6 = 8; personality MARY 20 = 2, 2+11+5 = 18 = 9. */
$p = as_nu_profile('Mary Ellen Carter', 1972, 3, 14);
check('E6 life path', [$p['life_path']['value'], $p['life_path']['karmic_debt']], [9, null]);
check('E6 birthday debt', [$p['birthday']['value'], $p['birthday']['karmic_debt'], $p['birthday']['reduced']], [14, 14, 5]);
check('E6 expression', $p['expression']['value'], 8);
check('E6 soul urge auto', $p['soul_urge']['value'], 6);
check('E6 personality auto', $p['personality']['value'], 2);
check('E6 maturity', $p['maturity']['value'], 8); // 9 + 8 = 17 = 8
$p = as_nu_profile('Mary Ellen Carter', 1972, 3, 14, ['y' => 'consonant']);
check('E6 soul urge y=consonant', $p['soul_urge']['value'], 8);
check('E6 personality y=consonant', $p['personality']['value'], 9);
check('E6 expression unchanged by Y', $p['expression']['value'], 8);
$p = as_nu_profile('Joyce Kay', 1972, 3, 14, ['y' => 'vowel']);
check('Y override vowel', $p['soul_urge']['value'], as_nu_reduce(as_nu_reduce(6 + 7 + 5) + as_nu_reduce(1 + 7)));

/* ---- No name, bad dates ------------------------------------------- */
$p = as_nu_profile('', 2000, 1, 1);
check('no name: expression null', $p['expression'], null);
check('no name: lessons empty', $p['karmic_lessons'], []);
check('no name: life path', $p['life_path']['value'], 4); // 1 + 1 + 2
$threw = false;
try { as_nu_profile('X', 2001, 2, 29); } catch (InvalidArgumentException $e) { $threw = true; }
check('invalid date throws', $threw, true);

/* ---- Cycles -------------------------------------------------------- */
// Birth 7/4 on 2026-11-25: PY 7+4+(2026 = 10 = 1) = 12 = 3; PM 3+11 = 14 = 5;
// PD 5+25 = 30 = 3. UY 1; UM 1+11 = 12 = 3; UD 3+25 = 28 = 10 = 1.
check('cycles 2026-11-25', as_nu_cycles(7, 4, new DateTimeImmutable('2026-11-25')), [
    'personal_year' => 3, 'personal_month' => 5, 'personal_day' => 3,
    'universal_year' => 1, 'universal_month' => 3, 'universal_day' => 1,
]);
// Birth 2/9 in 2009: 2+9+(2009 = 11 -> 2) = 13 = 4. Universal year 2009 = 11 (kept).
$c = as_nu_cycles(2, 9, new DateTimeImmutable('2009-01-01'));
check('universal year 11', $c['universal_year'], 11);
check('universal month in 11 year', $c['universal_month'], 3); // 2 + 1
check('personal year 4', $c['personal_year'], 4);
// Birth 9/4 in 2009: 9 + 4 + 2 = 15 = 6.
check('personal year 6', as_nu_cycles(9, 4, new DateTimeImmutable('2009-06-01'))['personal_year'], 6);
// Personal year 11: birth 1/1 in 2025 (9): 1+1+9 = 11, kept.
check('personal year 11', as_nu_cycles(1, 1, new DateTimeImmutable('2025-03-01'))['personal_year'], 11);
// Personal year 22: birth 9/9 in 2029 (13 = 4): 9+9+4 = 22, kept.
check('personal year 22', as_nu_cycles(9, 9, new DateTimeImmutable('2029-03-01'))['personal_year'], 22);

/* ---- Every meaning entry exists, and the style rules hold --------- */
$r = range(1, 9);
$m3 = array_merge($r, [11, 22, 33]);
$m2 = array_merge($r, [11, 22]);
$spec = [
    // kind => [numbers, min sentences, max sentences]
    'life_path' => [$m3, 4, 6], 'expression' => [$m3, 4, 6], 'soul_urge' => [$m3, 4, 6],
    'personality' => [$m3, 2, 3], 'maturity' => [$m3, 2, 3], 'birthday' => [range(1, 31), 2, 3],
    'personal_year' => [$m2, 3, 4], 'personal_month' => [$r, 1, 2], 'personal_day' => [$r, 1, 2],
    'universal_year' => [$m2, 1, 2], 'universal_month' => [$r, 1, 2], 'universal_day' => [$r, 1, 2],
    'pinnacle' => [$m3, 2, 3], 'challenge' => [range(0, 8), 2, 3],
    'karmic_debt' => [[13, 14, 16, 19], 2, 3], 'karmic_lesson' => [$r, 2, 3], 'hidden_passion' => [$r, 2, 3],
];
$entries = 0;
$counts = [];
foreach ($spec as $kind => [$nums, $min, $max]) {
    $file = AS_NU_KIND_FILES[$kind];
    $table = as_nu_data($file)[$kind] ?? [];
    check("$kind has no extra keys", array_values(array_diff(array_keys($table), $nums)), []);
    foreach ($nums as $n) {
        $t = $table[$n] ?? '';
        if ($t === '') { check("$kind $n exists", false, true); continue; }
        $entries++;
        $counts[$kind] = ($counts[$kind] ?? 0) + 1;
        check("$kind $n via as_nu_m", as_nu_m($kind, $n), $t);
        $sentences = preg_match_all('/[.!?](?=\s+[A-Z]|$)/', $t);
        if ($sentences < $min || $sentences > $max) {
            check("$kind $n sentence count ($sentences)", false, true);
        }
        if (substr_count($t, '—') > 1) check("$kind $n em dashes", false, true);
        if (preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $t)) check("$kind $n emoji", false, true);
        // A colon followed by a lowercase word that starts a full clause is a style miss.
        if (preg_match('/: (it|you|they|this|that|the) \w+ (is|are|was|will|can)\b/', $t)) {
            check("$kind $n capital after colon", false, true);
        }
    }
}
foreach ($m3 as $n) {
    if (count(as_nu_keywords($n)) < 4) check("keywords $n", false, true);
    else $passes++;
}
check('master fallback (pinnacle uses own 11)', as_nu_m('pinnacle', 11) !== as_nu_m('pinnacle', 2), true);
check('master fallback (personal_month 11 -> 2)', as_nu_m('personal_month', 11), as_nu_m('personal_month', 2));
check('unknown kind', as_nu_m('nope', 1), '');
check('birthday 32 missing', as_nu_m('birthday', 32), '');

echo "Meaning entries: $entries\n";
foreach ($counts as $k => $c) echo "  $k: $c\n";
echo "Checks passed: $passes, failed: $fails\n";
exit($fails ? 1 : 0);
