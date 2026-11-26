<?php
/**
 * CLI test for includes/sound.php.
 *   php bin/test-sound.php          exits 0 when every check passes, 1 otherwise
 *   php bin/test-sound.php --db     also saving, logging, the cap, and the claim,
 *                                   inside a transaction that is rolled back
 *   php bin/test-sound.php --json   prints every preset program (every length and
 *                                   tuning, every planet), the layer types, and the
 *                                   codec vectors, for bin/test-sound-engine.py
 *
 * Checks: note frequencies against standard tables, Cousto's Cosmic Octave
 * tones recomputed from their periods, the day rulers, the mix codec (round
 * trips, clamping, rejection of bad input), and every preset program at every
 * length: valid layer types, params in range, stages contiguous and summing
 * to the length, every stage target naming a real layer and param.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$withDb = in_array('--db', $argv, true);
define('AS_ROOT', dirname(__DIR__));
if ($withDb) require AS_ROOT . '/includes/config.php';
if (!function_exists('url')) { function url(string $p): string { return '/astrology' . $p; } }
require AS_ROOT . '/includes/sound.php';

/** Codec vectors shared with the JS test: [mix string in, canonical string out or null]. */
function as_snd_codec_vectors(): array {
    return [
        ['bin_200_10_40', 'bin_200_10_40'],
        ['bin_200_10_40~pink_25', 'bin_200_10_40~pink_25'],
        ['bin_200.5_7.83_40', 'bin_200.5_7.83_40'],
        ['bin_200_10', 'bin_200_10_40'],                       // missing trailing param -> default
        ['bin_5000_100_400', 'bin_1000_40_100'],               // clamped
        ['bowl_220_30_r_20', 'bowl_220_30_r_20'],
        ['bowl_220_30', 'bowl_220_30_s_20'],
        ['bowl_220_30_x_20', null],                            // bad enum
        ['drone_130.81_30_p', 'drone_130.81_30_p'],
        ['ocean_35_10~rain_30~brown_30', 'ocean_35_10~rain_30~brown_30'],
        ['chime_523.25_25_6~gong_80_30_60~crys_432_30', 'chime_523.25_25_6~gong_80_30_60~crys_432_30'],
        ['iso_220_10_25~mon_200_10_30~white_20', 'iso_220_10_25~mon_200_10_30~white_20'],
        ['bin_200_10_40_9', null],                             // too many params
        ['nope_1', null],                                      // unknown type
        ['bin_abc_10_40', null],                               // not a number
        ['bin_2e2_10_40', null],                               // exponent form refused
        ['', null],
        ['pink_1~pink_2~pink_3~pink_4~pink_5~pink_6~pink_7~pink_8~pink_9', null], // nine layers
        ['BIN_200', null],                                     // upper case refused
        ['bin_200_0.333_40', 'bin_200_0.5_40'],                // clamp to beat minimum
        ['bin_199.999_10_40', 'bin_200_10_40'],                // rounds to two places
    ];
}

/** Every program the chooser can produce. */
function as_snd_all_programs(): array {
    $out = [];
    foreach (as_snd_presets() as $key => $meta) {
        foreach ($meta['lengths'] as $len) {
            foreach ($meta['tuned'] ? [440, 432] : [440] as $tune) {
                if ($key === 'planetary') {
                    foreach (as_snd_day_rulers() as $pl) $out["$key-$len-$pl"] = as_snd_program($key, $len, $tune, $pl);
                } else {
                    $out["$key-$len-$tune"] = as_snd_program($key, $len, $tune);
                }
            }
        }
    }
    $mix = as_snd_decode_mix('bin_200_10_40~pink_25~bowl_220_30_s_20~bowl_330_30_r_20~gong_80_30_60~drone_130.81_30_t~drone_98_25_p~chime_523.25_25_6');
    $out['mix-all-instruments'] = as_snd_mix_program($mix, 10);
    $mix = as_snd_decode_mix('iso_220_10_25~mon_200_10_30~white_20~brown_30~ocean_35_10~rain_30~crys_432_30');
    $out['mix-noise-and-beats'] = as_snd_mix_program($mix, 0);
    return $out;
}

if (in_array('--json', $argv, true)) {
    echo json_encode([
        'types' => as_snd_types(),
        'vectors' => as_snd_codec_vectors(),
        'programs' => as_snd_all_programs(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit(0);
}

$fails = 0;
$passes = 0;
function check(string $label, $got, $want): void {
    global $fails, $passes;
    if ($got === $want) { $passes++; return; }
    $fails++;
    echo "FAIL $label: got " . json_encode($got) . ', want ' . json_encode($want) . "\n";
}
function ok(string $label, bool $cond): void { check($label, $cond, true); }
function near(string $label, float $got, float $want, float $tol): void {
    ok("$label (got $got, want $want ±$tol)", abs($got - $want) <= $tol);
}

/* ---- notes (standard equal-temperament tables, A4 = 440) ---- */
near('A4', as_snd_note('A4'), 440.0, 0.001);
near('C4', as_snd_note('C4'), 261.63, 0.005);
near('C3', as_snd_note('C3'), 130.81, 0.005);
near('A2', as_snd_note('A2'), 110.0, 0.005);
near('E4', as_snd_note('E4'), 329.63, 0.005);
near('B4', as_snd_note('B4'), 493.88, 0.005);
near('F#3', as_snd_note('F#3'), 185.0, 0.005);
near('Bb3', as_snd_note('Bb3'), 233.08, 0.005);
near('C5', as_snd_note('C5'), 523.25, 0.005);
near('A4 at 432', as_snd_note('A4', 432), 432.0, 0.001);
near('C4 at 432', as_snd_note('C4', 432), 256.87, 0.005);   // 261.626 * 432/440
check('tuning 432', as_snd_tuning('432'), 432);
check('tuning junk', as_snd_tuning('431'), 440);

/* ---- Cousto's Cosmic Octave, recomputed: f = 2^n / (days * 86400) ---- */
foreach (as_snd_cosmic() as $k => $c) {
    if ($c['days'] === null) continue;
    $f = 2 ** $c['octaves'] / ($c['days'] * 86400);
    near("cosmic $k", round($f, 2), $c['hz'], 0.011);
    ok("cosmic $k audible", $c['hz'] > 100 && $c['hz'] < 250);
}
check('day rulers', as_snd_day_rulers(), ['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn']);
check('solfeggio', array_keys(as_snd_solfeggio()), [174, 285, 396, 417, 528, 639, 741, 852, 963]);
check('chakras', count(as_snd_chakras()), 7);
check('chakra notes', array_column(as_snd_chakras(), 'note'), ['C', 'D', 'E', 'F', 'G', 'A', 'B']);
check('bands', [as_snd_band(1), as_snd_band(4), as_snd_band(7.9), as_snd_band(10), as_snd_band(14), as_snd_band(40)],
      ['delta', 'theta', 'theta', 'alpha', 'beta', 'gamma']);

/* ---- codec ---- */
foreach (as_snd_codec_vectors() as [$in, $want]) {
    $dec = as_snd_decode_mix($in);
    check("decode '$in'", $dec === null ? null : as_snd_encode_mix($dec), $want);
    if ($want !== null) check("idempotent '$want'", as_snd_encode_mix(as_snd_decode_mix($want)), $want);
}
$all = [];
foreach (as_snd_types() as $t => $spec) {
    $all[] = as_snd_default_layer($t);
    ok("type $t has vol", in_array('vol', array_column($spec['params'], 0), true));
    foreach ($spec['params'] as $p) {
        if ($p[1] === 'enum') { ok("$t.{$p[0]} default in enum", in_array($p[3], $p[2], true)); continue; }
        ok("$t.{$p[0]} default in range", $p[3] >= $p[1] && $p[3] <= $p[2]);
    }
}
$enc = as_snd_encode_mix(array_slice($all, 0, 8));
check('defaults round trip', as_snd_encode_mix(as_snd_decode_mix($enc)), $enc);
ok('encoded fits the column', strlen(as_snd_encode_mix(array_fill(0, 8, ['type' => 'chime', 'p' => ['key' => 1999.99, 'vol' => 99.99, 'density' => 29.99]]))) <= AS_SND_MIX_MAX);
check('encode drops unknown', as_snd_encode_mix([['type' => 'zzz', 'p' => []], ['type' => 'pink', 'p' => ['vol' => 10]]]), 'pink_10');
check('mix url', as_snd_mix_url('bin_200_10_40~pink_25', 20, 5.5, 'Night owl'),
      '/astrology/sound-play.php?mix=bin_200_10_40~pink_25&t=20&br=5.5&n=Night%20owl');
check('minutes clamp', [as_snd_minutes(-3), as_snd_minutes('25'), as_snd_minutes(999)], [0, 25, 180]);
check('breath clamp', [as_snd_breath(0), as_snd_breath(1), as_snd_breath(5.4), as_snd_breath(20)], [0.0, 3.0, 5.5, 10.0]);
check('rating', [as_snd_rating(''), as_snd_rating('7'), as_snd_rating(12), as_snd_rating('x')], [null, 7, 10, null]);
check('log program', [as_snd_log_program('sleep'), as_snd_log_program('mix'), as_snd_log_program('nope')], ['sleep', 'mix', null]);
check('clean name', as_snd_clean_text("  Night\x07 owl  ", 60), 'Night owl');

/* ---- presets ---- */
$types = as_snd_types();
foreach (as_snd_all_programs() as $label => $prog) {
    ok("$label built", is_array($prog));
    if (!is_array($prog)) continue;
    $ids = [];
    foreach ($prog['layers'] as $l) {
        ok("$label layer {$l['id']} type", isset($types[$l['type']]));
        ok("$label layer {$l['id']} unique", !isset($ids[$l['id']]));
        $ids[$l['id']] = $l['type'];
        foreach ($types[$l['type']]['params'] as $spec) {
            ok("$label {$l['id']}.{$spec[0]} present", array_key_exists($spec[0], $l['p']));
            if (array_key_exists($spec[0], $l['p'])) {
                check("$label {$l['id']}.{$spec[0]} in range", as_snd_param_value($spec, $l['p'][$spec[0]]), is_string($l['p'][$spec[0]]) ? $l['p'][$spec[0]] : round((float) $l['p'][$spec[0]], 2));
            }
        }
        ok("$label {$l['id']} no extra params", count($l['p']) === count($types[$l['type']]['params']));
    }
    ok("$label layer count", count($prog['layers']) >= 1 && count($prog['layers']) <= AS_SND_MAX_LAYERS);
    if ($prog['key'] === 'mix') continue;
    $t = 0.0;
    foreach ($prog['stages'] as $i => $s) {
        near("$label stage $i start", $s['start'], $t, 0.15);
        ok("$label stage $i sec > 0", $s['sec'] > 0);
        ok("$label stage $i glide within stage", $s['glide'] >= 0 && $s['glide'] <= $s['sec'] + 0.001);
        ok("$label stage $i has a name", $s['name'] !== '');
        foreach ($s['set'] as $id => $ps) {
            ok("$label stage $i layer $id exists", isset($ids[$id]));
            if (!isset($ids[$id])) continue;
            $specs = [];
            foreach ($types[$ids[$id]]['params'] as $sp) $specs[$sp[0]] = $sp;
            foreach ($ps as $pn => $pv) {
                ok("$label stage $i $id.$pn is a param", isset($specs[$pn]) && $specs[$pn][1] !== 'enum');
                if (isset($specs[$pn]) && $specs[$pn][1] !== 'enum') {
                    ok("$label stage $i $id.$pn=$pv in range", $pv >= $specs[$pn][1] && $pv <= $specs[$pn][2]);
                }
            }
        }
        $t += $s['sec'];
    }
    near("$label stages sum to length", $t, (float) $prog['sec'], 0.01);
    check("$label sec", $prog['sec'], $prog['len'] * 60);
    ok("$label fades", $prog['fade_in'] > 0 && $prog['fade_out'] > 0 && $prog['fade_in'] + $prog['fade_out'] < $prog['sec']);
    // A program that uses a binaural layer must say so (the headphones note).
    ok("$label headphones flag", $prog['headphones'] === in_array('bin', array_column($prog['layers'], 'type'), true));
}

// Specific shapes the brief asks for.
$sleep = as_snd_program('sleep', 45);
$last = end($sleep['stages']);
check('sleep ends in delta', as_snd_band((float) $last['set']['b']['beat']), 'delta');
check('sleep ends on brown noise', $last['set']['n']['vol'] > 0 && $last['set']['k']['vol'] == 0 && $last['set']['d']['vol'] == 0, true);
check('sleep 30 scaled', as_snd_program('sleep', 30)['sec'], 1800);
check('sleep starts alpha', as_snd_band((float) $sleep['layers'][0]['p']['beat']), 'alpha');
check('chakra seven stages', count(as_snd_program('chakra')['stages']), 7);
$ch = as_snd_program('chakra', 21, 440);
near('chakra root bowl is C4', (float) $ch['stages'][0]['set']['w']['freq'], 261.63, 0.01);
near('chakra crown bowl is B4', (float) $ch['stages'][6]['set']['w']['freq'], 493.88, 0.01);
near('chakra 432 root bowl', (float) as_snd_program('chakra', 21, 432)['stages'][0]['set']['w']['freq'], 256.87, 0.01);
check('focus is 25', as_snd_program('focus')['sec'], 1500);
check('focus work is beta', as_snd_band((float) as_snd_program('focus')['stages'][1]['set']['b']['beat']), 'beta');
check('meditation theta', as_snd_band((float) as_snd_program('meditation')['stages'][1]['set']['b']['beat']), 'theta');
near('planetary venus tone', (float) as_snd_program('planetary', 15, 440, 'venus')['layers'][1]['p']['root'], 221.23, 0.001);
check('planetary title', as_snd_program('planetary', 15, 440, 'mars')['name'], 'Planetary tone: Mars');
ok('planetary default ruler', in_array(as_snd_program('planetary')['planet'], as_snd_day_rulers(), true));
check('money is short', as_snd_program('money')['sec'] <= 300, true);
check('unknown preset', as_snd_program('nope'), null);
check('bad length falls back', as_snd_program('calm', 99)['len'], 15);
check('program to mix', as_snd_decode_mix(as_snd_program_to_mix(as_snd_program('calm'))) !== null, true);
check('tuning ignored when fixed', as_snd_program('focus', 25, 432)['tuning'], null);

/* ---- database (rolled back) ---- */
if ($withDb) {
    $db = getDB();
    $db->beginTransaction();
    try {
        $db->prepare("INSERT INTO users (email, password_hash, name) VALUES (?, 'x', 'Sound Test')")->execute(['sound-test-' . bin2hex(random_bytes(4)) . '@example.invalid']);
        $uid = (int) $db->lastInsertId();
        $id = as_snd_save_mix($uid, 'bin_200_10_40~pink_25', 'Night', 20, 5.5);
        ok('mix saved', $id > 0);
        check('same mix renames, not duplicates', as_snd_save_mix($uid, 'bin_200_10_40~pink_25', 'Night owl', 20, 5.5), $id);
        $m = as_snd_mixes($uid);
        check('one mix', count($m), 1);
        check('renamed', $m[0]['name'], 'Night owl');
        check('breath kept', (float) $m[0]['breath'], 5.5);
        for ($i = 0; $i < AS_SND_SAVED_CAP + 2; $i++) as_snd_save_mix($uid, 'pink_' . ($i % 100), 'm' . $i, 0, 0.0);
        check('cap holds', count(as_snd_mixes($uid)), AS_SND_SAVED_CAP);
        $s1 = as_snd_log($uid, 'sleep', '', 44.6, 3, 7, 'out by stage two');
        ok('log saved', $s1 > 0);
        check('double post is one row', as_snd_log($uid, 'sleep', '', 44.6, 3, 7), $s1);
        $s2 = as_snd_log($uid, 'mix', 'pink_25', 0.1, null, null);
        $row = $db->query('SELECT minutes, calm_before, calm_after, mix FROM as_sound_sessions WHERE id = ' . $s2)->fetch();
        check('minutes floor', (float) $row['minutes'], 0.5);
        check('blank ratings null', [$row['calm_before'], $row['calm_after']], [null, null]);
        check('mix stored', $row['mix'], 'pink_25');
        $_SESSION['as_pending_sound'] = ['kind' => 'log', 'program' => 'calm', 'minutes' => 15, 'before' => '4', 'after' => '8', 'note' => ''];
        check('claim log', claimPendingSound($uid), 'log');
        ok('claim cleared', !isset($_SESSION['as_pending_sound']));
        $row = $db->query("SELECT calm_before, calm_after FROM as_sound_sessions WHERE user_id = $uid AND program = 'calm'")->fetch();
        check('claimed ratings', [(int) $row['calm_before'], (int) $row['calm_after']], [4, 8]);
        $db->exec("DELETE FROM as_sound_mixes WHERE user_id = $uid");
        $_SESSION['as_pending_sound'] = ['kind' => 'mix', 'mix' => 'rain_30~bowl_220_30_r_20', 'name' => 'Porch', 'minutes' => 30, 'breath' => 0];
        check('claim mix', claimPendingSound($uid), 'mix');
        check('claimed mix name', as_snd_mixes($uid)[0]['name'], 'Porch');
        $_SESSION['as_pending_sound'] = ['kind' => 'mix', 'mix' => 'nope_1'];
        check('bad pending mix ignored', claimPendingSound($uid), null);
        check('nothing pending', claimPendingSound($uid), null);
        // removeAstrologyMember() must reach these tables (the coordinator adds them).
        $cfg = file_get_contents(AS_ROOT . '/includes/config.php');
        if (strpos($cfg, 'as_sound_sessions') === false) echo "NOTE removeAstrologyMember() does not list as_sound_mixes, as_sound_sessions yet (coordinator wires it)\n";
    } finally {
        $db->rollBack();
    }
}

echo "$passes passed, $fails failed" . ($withDb ? '' : ' (database checks skipped; use --db)') . "\n";
exit($fails ? 1 : 0);
