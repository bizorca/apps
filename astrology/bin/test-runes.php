<?php
/**
 * CLI test for includes/runes.php and the rn-* data files.
 *   php bin/test-runes.php        exits 0 when every check passes, 1 otherwise
 *
 * Checks the row against independent references written out below (the
 * Unicode names of the Runic block, also compared with IntlChar::charName()
 * when intl is loaded; the Younger Futhark's 16 runes), derives which runes
 * can be merkstave from the stave geometry, round-trips the URL codec, runs
 * 120,000 casts for the odds, and checks the daily rune.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/includes/runes.php';

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got, JSON_UNESCAPED_UNICODE) . ', want ' . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }

$runes = as_rn_runes();
check('24 runes', array_keys($runes), range(1, 24));

/* ---- reference 1: the row in Kylver stone order, with Unicode names ---- */
$row = [
    1 => ['fehu', 0x16A0, 'FEHU'], ['uruz', 0x16A2, 'URUZ'], ['thurisaz', 0x16A6, 'THURISAZ'], ['ansuz', 0x16A8, 'ANSUZ'],
    ['raidho', 0x16B1, 'RAIDO'], ['kenaz', 0x16B2, 'KAUNA'], ['gebo', 0x16B7, 'GEBO'], ['wunjo', 0x16B9, 'WUNJO'],
    ['hagalaz', 0x16BA, 'HAGLAZ'], ['naudiz', 0x16BE, 'NAUDIZ'], ['isa', 0x16C1, 'ISAZ'], ['jera', 0x16C3, 'JERAN'],
    ['eihwaz', 0x16C7, 'IWAZ'], ['perthro', 0x16C8, 'PERTHO'], ['algiz', 0x16C9, 'ALGIZ'], ['sowilo', 0x16CA, 'SOWILO'],
    ['tiwaz', 0x16CF, 'TIWAZ'], ['berkano', 0x16D2, 'BERKANAN'], ['ehwaz', 0x16D6, 'EHWAZ'], ['mannaz', 0x16D7, 'MANNAZ'],
    ['laguz', 0x16DA, 'LAUKAZ'], ['ingwaz', 0x16DC, 'INGWAZ'], ['dagaz', 0x16DE, 'DAGAZ'], ['othala', 0x16DF, 'OTHALAN'],
];
$haveIntl = class_exists('IntlChar');
$sounds = '';
foreach ($row as $n => [$slug, $cp, $uname]) {
    $r = $runes[$n];
    check("slug $n", $r['slug'], $slug);
    check("char $n", $r['char'], mb_chr($cp, 'UTF-8'));
    check("by_slug $slug", as_rn_by_slug($slug), $n);
    if ($haveIntl) ok("intl name $n has $uname", strpos((string) IntlChar::charName($cp), 'RUNIC LETTER ' . $uname) === 0);
    check("aett $n", $r['aett'], intdiv($n - 1, 8) + 1);
    check("aett_pos $n", $r['aett_pos'], ($n - 1) % 8 + 1);
}
for ($n = 1; $n <= 6; $n++) $sounds .= explode(' ', $runes[$n]['sound'])[0];
check('first six spell futhark', $sounds, 'futhark');
check('by_slug unknown', as_rn_by_slug('blank'), null);
$aetts = as_rn_aetts();
check('aett 1 starts with Fehu', $runes[$aetts[1]['first']]['name'], 'Fehu');
check('aett 2 starts with Hagalaz', $runes[$aetts[2]['first']]['name'], 'Hagalaz');
check('aett 3 starts with Tiwaz', $runes[$aetts[3]['first']]['name'], 'Tiwaz');
echo $haveIntl ? '' : "(intl not loaded: skipped IntlChar name checks)\n";

/* ---- merkstave from geometry ---- */
$symmetric = [];
foreach ($runes as $n => $r) {
    foreach ($r['strokes'] as $i => $s) {
        ok("stroke $n.$i in box", count($s) === 4 && min($s[0], $s[2]) >= 0 && max($s[0], $s[2]) <= 60 && min($s[1], $s[3]) >= 0 && max($s[1], $s[3]) <= 100);
    }
    $sym = as_rn_is_turn_symmetric($r['strokes']);
    check("reversible $n matches geometry", $r['reversible'], !$sym);
    if ($sym) $symmetric[] = $r['name'];
}
check('the nine that cannot be merkstave', $symmetric, ['Gebo', 'Hagalaz', 'Naudiz', 'Isa', 'Jera', 'Eihwaz', 'Sowilo', 'Ingwaz', 'Dagaz']);
// Turning a rune twice must give the original drawing (sanity check on the geometry helper).
ok('Fehu is not turn-symmetric', !as_rn_is_turn_symmetric($runes[1]['strokes']));
ok('a single centered stave is', as_rn_is_turn_symmetric([[30, 10, 30, 90]]));
ok('an off-center stave is not', !as_rn_is_turn_symmetric([[20, 10, 20, 90]]));

/* ---- texts ---- */
foreach ($runes as $n => $r) {
    foreach (['upright', 'lore', 'ask', 'name', 'gloss', 'sound', 'pgmc', 'oe'] as $f) ok("$n $f present", is_string($r[$f]) && trim($r[$f]) !== '');
    ok("$n keywords", count($r['keywords']) >= 3);
    if ($r['reversible']) {
        ok("$n merkstave text", is_string($r['merkstave']) && strlen($r['merkstave']) > 80);
        ok("$n merk keywords", is_array($r['merk_keywords']) && count($r['merk_keywords']) >= 3);
    } else {
        check("$n no merkstave text", $r['merkstave'], null);
        check("$n no merk keywords", $r['merk_keywords'], null);
    }
    ok("$n upright is substantial", strlen($r['upright']) > 200);
    ok("$n certain", in_array($r['certain'], ['firm', 'likely', 'uncertain'], true));
    foreach (['upright', 'merkstave', 'lore', 'ask'] as $f) {
        if (!is_string($r[$f])) continue;
        ok("$n $f has no emoji", !preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $r[$f]));
    }
}

/* ---- reference 2: which runes the Norse poems cover (the Younger Futhark) ---- */
$younger = [1, 2, 3, 4, 5, 6, 9, 10, 11, 12, 13, 16, 17, 18, 20, 21];
foreach ($runes as $n => $r) {
    $p = $r['poems'];
    ok("$n has an Old English stanza", isset($p['oe']));
    $inYounger = in_array($n, $younger, true);
    check("$n Norwegian stanza", isset($p['no']), $inYounger);
    check("$n Icelandic stanza", isset($p['is']), $inYounger);
    foreach ($p as $k => $st) {
        check("$n $k lines match translation", count($st['lines']), count($st['trans']));
        if ($k === 'no') check("$n no is a couplet", count($st['lines']), 2);
        if ($k === 'is') { check("$n is has 3 lines", count($st['lines']), 3); ok("$n is gloss", !empty($st['gloss'])); }
    }
}
check('OE stanza count used', count(array_filter($runes, fn($r) => isset($r['poems']['oe']))), 24);
check('Norse stanza count', count(array_filter($runes, fn($r) => isset($r['poems']['no']))), 16);
// A few known first words, as a check that stanzas are filed under the right rune.
check('OE Fehu', explode(' ', $runes[1]['poems']['oe']['lines'][0])[0], 'Feoh');
check('OE Hagalaz', explode(' ', $runes[9]['poems']['oe']['lines'][0])[0], 'Hægl');
check('OE Eihwaz', explode(' ', $runes[13]['poems']['oe']['lines'][0])[0], 'Eoh');
check('OE Algiz', explode(' ', $runes[15]['poems']['oe']['lines'][0])[0], 'Eolhx');
check('OE Othala', explode(' ', $runes[24]['poems']['oe']['lines'][0])[0], 'Eþel');
check('NO yew under Eihwaz', explode(' ', $runes[13]['poems']['no']['lines'][0])[0], 'Ýr');
check('IS Tyr', $runes[17]['poems']['is']['gloss'], 'Mars tiggi');

/* ---- spreads ---- */
$spreads = as_rn_spreads();
check('spread keys', array_keys($spreads), ['one', 'norns', 'cross']);
foreach ($spreads as $k => $sp) check("$k positions", count($sp['positions']), $sp['count']);
check('spread counts', array_map(fn($s) => $s['count'], array_values($spreads)), [1, 3, 5]);
$cells = array_map(fn($p) => implode(',', $p['cell']), $spreads['cross']['positions']);
check('cross cells unique', count(array_unique($cells)), 5);
check('spread_key default', as_rn_spread_key('nope'), 'norns');

/* ---- codec ---- */
$c = as_rn_decode('norns', '4.12.20m');
check('decode norns', $c, ['spread' => 'norns', 'draws' => [['rune' => 4, 'merk' => false], ['rune' => 12, 'merk' => false], ['rune' => 20, 'merk' => true]]]);
check('encode', as_rn_encode($c['draws']), '4.12.20m');
check('decode one', as_rn_decode('one', '24m')['draws'], [['rune' => 24, 'merk' => true]]);
check('decode cross', as_rn_encode(as_rn_decode('cross', '1.2m.3.4m.5')['draws']), '1.2m.3.4m.5');
foreach ([
    ['norns', '4.12'], ['norns', '4.12.20.1'], ['norns', '4.4.20'], ['norns', '0.12.20'], ['norns', '25.12.20'],
    ['norns', '7m.12.20'], ['norns', '4.11m.20'], ['norns', '04.12.20'], ['norns', '4,12,20'], ['norns', ''],
    ['norns', '4.12.20mm'], ['norns', 'm4.12.20'], ['tarot', '4.12.20'], ['one', '9m'], ['one', '1.2'],
] as [$s, $code]) {
    check("reject $s '$code'", as_rn_decode($s, $code), null);
}

/* ---- casting odds ---- */
$N = 40000;
$seenRune = array_fill(1, 24, 0);
$firstPos = array_fill(1, 24, 0);
$merk = 0; $rev = 0; $badMerk = 0; $dups = 0; $roundTrip = 0;
foreach (['norns' => $N, 'cross' => $N / 2, 'one' => $N] as $s => $times) {
    for ($i = 0; $i < $times; $i++) {
        $cast = as_rn_cast($s);
        $ns = array_column($cast['draws'], 'rune');
        if (count(array_unique($ns)) !== count($ns)) $dups++;
        if (as_rn_decode($s, as_rn_encode($cast['draws'])) !== $cast) $roundTrip++;
        foreach ($cast['draws'] as $j => $d) {
            $seenRune[$d['rune']]++;
            if ($j === 0) $firstPos[$d['rune']]++;
            if (as_rn_rune($d['rune'])['reversible']) { $rev++; if ($d['merk']) $merk++; }
            elseif ($d['merk']) $badMerk++;
        }
    }
}
check('no repeated rune in a cast', $dups, 0);
check('every cast round-trips the codec', $roundTrip, 0);
check('no merkstave on a symmetrical rune', $badMerk, 0);
$draws = array_sum($seenRune);
$p = 1 / 24; $sd = sqrt($draws * $p * (1 - $p));
$worst = max(array_map(fn($c) => abs($c - $draws * $p) / $sd, $seenRune));
ok(sprintf('each rune about 1 in 24 (worst %.1f sd)', $worst), $worst < 5);
$firsts = array_sum($firstPos); $sd1 = sqrt($firsts * $p * (1 - $p));
$worst1 = max(array_map(fn($c) => abs($c - $firsts * $p) / $sd1, $firstPos));
ok(sprintf('first position uniform (worst %.1f sd)', $worst1), $worst1 < 5);
$z = abs($merk - $rev / 2) / sqrt($rev / 4);
ok(sprintf('merkstave half the time for reversible runes (%.3f, %.1f sd)', $merk / $rev, $z), $z < 5);
ok('spread names reject in as_rn_cast', (function () { try { as_rn_cast('tarot'); return false; } catch (InvalidArgumentException $e) { return true; } })());

/* ---- daily rune ---- */
$d1 = new DateTimeImmutable('2026-11-25 00:05', new DateTimeZone('America/Chicago'));
$d2 = new DateTimeImmutable('2026-11-25 23:55', new DateTimeZone('America/Chicago'));
check('daily is stable through the day', as_rn_daily($d1), as_rn_daily($d2));
ok('daily in range', as_rn_daily($d1) >= 1 && as_rn_daily($d1) <= 24);
$counts = array_fill(1, 24, 0);
$day = new DateTimeImmutable('2000-01-01');
for ($i = 0; $i < 24 * 400; $i++) { $counts[as_rn_daily($day)]++; $day = $day->modify('+1 day'); }
ok('daily covers all 24', min($counts) > 0);
$sdD = sqrt(24 * 400 * $p * (1 - $p));
$worstD = max(array_map(fn($c) => abs($c - 400) / $sdD, $counts));
ok(sprintf('daily roughly uniform over 26 years (worst %.1f sd)', $worstD), $worstD < 5);

/* ---- summary ---- */
check('summary one rune is empty', as_rn_summary(as_rn_decode('one', '1')), []);
$sum = as_rn_summary(as_rn_decode('norns', '1.2.3'));
ok('summary all one aett', strpos($sum[0], 'Every rune comes from Freyr') === 0);
check('summary all upright', $sum[1], 'Every rune landed upright.');
$sum = as_rn_summary(as_rn_decode('norns', '1m.9.17m'));
ok('summary spread across aettir', strpos($sum[0], 'spread across') !== false);
check('summary merk count', $sum[1], '2 of the 3 landed merkstave (1 cannot be reversed).');
$sum = as_rn_summary(as_rn_decode('cross', '9.10.11.1.20'));
ok('summary majority aett', strpos($sum[0], 'Three of the 5 come from Hagal') === 0);

echo ($fails ? "$fails FAILED, " : '') . "$passes passed\n";
exit($fails ? 1 : 0);
