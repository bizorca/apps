<?php
/**
 * Sound healing: the data the browser engine plays, and the saved mixes and
 * session log.
 *
 * Every sound is synthesized live in the browser by public/js/sound-engine.js
 * with the Web Audio API. Nothing here makes audio. This file holds:
 *
 *   - the frequency sets (tuning, solfeggio, chakra notes, Cousto's Cosmic Octave)
 *   - the layer types the engine knows, with their parameter ranges
 *   - the mix URL codec  (?mix=bin_200_10_40~pink_25~bowl_220_30_s_20)
 *   - the preset programs, each a timeline of stages that ramp parameters
 *   - saving mixes and logging sessions for signed-in people
 *
 * Nothing needs an account. A preset or a mix lives in its URL. Signed-out
 * "save" holds the mix or the log entry in $_SESSION['as_pending_sound'] until
 * auth-return.php calls claimPendingSound().
 *
 * Method and the honest lineage of each frequency set: docs/SOUND.md and
 * docs/SOURCES-sound.md. Tests: php bin/test-sound.php.
 */

const AS_SND_MAX_LAYERS = 8;
const AS_SND_MIX_MAX = 400;        // characters in an encoded mix
const AS_SND_NAME_MAX = 60;
const AS_SND_NOTE_MAX = 500;
const AS_SND_SAVED_CAP = 50;
const AS_SND_MAX_MINUTES = 180;

/* ─────────────────────────────────────────────────────── frequencies ───── */

/** Equal-tempered frequency of a note like 'C4' or 'F#3' at A4 = $a4. */
function as_snd_note(string $name, float $a4 = 440.0): float {
    if (!preg_match('/^([A-G])(#|b)?(-?\d)$/', $name, $m)) {
        throw new InvalidArgumentException("Bad note name: $name");
    }
    $semis = ['C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11][$m[1]];
    if ($m[2] === '#') $semis++;
    if ($m[2] === 'b') $semis--;
    $midi = 12 * ((int) $m[3] + 1) + $semis;
    return round($a4 * 2 ** (($midi - 69) / 12), 2);
}

/** The two tunings offered. */
function as_snd_tunings(): array {
    return [
        440 => 'A = 440 Hz (the international standard)',
        432 => 'A = 432 Hz (a popular alternative)',
    ];
}

function as_snd_tuning($v): int {
    return (int) $v === 432 ? 432 : 440;
}

/** The nine "solfeggio" frequencies, with the syllable names the modern set borrows. */
function as_snd_solfeggio(): array {
    return [
        174 => '',  285 => '',
        396 => 'Ut', 417 => 'Re', 528 => 'Mi', 639 => 'Fa', 741 => 'Sol', 852 => 'La',
        963 => '',
    ];
}

/**
 * The seven chakras in the modern Western scheme, root to crown, with the
 * C-major note each is commonly paired with today and the color of the
 * twentieth-century rainbow scheme. The note pairing is a modern convention,
 * not part of the Sanskrit sources (docs/SOURCES-sound.md).
 */
function as_snd_chakras(): array {
    return [
        ['key' => 'root',   'name' => 'Root',         'sanskrit' => 'Muladhara',    'note' => 'C', 'color' => '#b91c1c', 'place' => 'base of the spine'],
        ['key' => 'sacral', 'name' => 'Sacral',       'sanskrit' => 'Svadhisthana', 'note' => 'D', 'color' => '#c2410c', 'place' => 'below the navel'],
        ['key' => 'solar',  'name' => 'Solar plexus', 'sanskrit' => 'Manipura',     'note' => 'E', 'color' => '#ca8a04', 'place' => 'above the navel'],
        ['key' => 'heart',  'name' => 'Heart',        'sanskrit' => 'Anahata',      'note' => 'F', 'color' => '#15803d', 'place' => 'center of the chest'],
        ['key' => 'throat', 'name' => 'Throat',       'sanskrit' => 'Vishuddha',    'note' => 'G', 'color' => '#0369a1', 'place' => 'throat'],
        ['key' => 'brow',   'name' => 'Third eye',    'sanskrit' => 'Ajna',         'note' => 'A', 'color' => '#4338ca', 'place' => 'between the brows'],
        ['key' => 'crown',  'name' => 'Crown',        'sanskrit' => 'Sahasrara',    'note' => 'B', 'color' => '#7e22ce', 'place' => 'top of the head'],
    ];
}

/**
 * Hans Cousto's Cosmic Octave tones (1978). Each is 1 / period, doubled until
 * it lands in the audible range: f = 2^n / T. `days` is the period used
 * (sidereal orbits for the planets, the synodic month for the Moon, the mean
 * solar day and tropical year for the Earth). The Sun's 126.22 Hz is Cousto's
 * published figure, which he derived differently, so it carries no period.
 * bin/test-sound.php recomputes every tone that has one.
 */
function as_snd_cosmic(): array {
    return [
        'sun'     => ['name' => 'Sun',     'hz' => 126.22, 'days' => null,       'octaves' => null, 'basis' => 'Cousto\'s published Sun tone'],
        'moon'    => ['name' => 'Moon',    'hz' => 210.42, 'days' => 29.530589,  'octaves' => 29,   'basis' => 'the synodic month, new Moon to new Moon'],
        'mercury' => ['name' => 'Mercury', 'hz' => 141.27, 'days' => 87.969,     'octaves' => 30,   'basis' => 'Mercury\'s orbit'],
        'venus'   => ['name' => 'Venus',   'hz' => 221.23, 'days' => 224.701,    'octaves' => 32,   'basis' => 'Venus\'s orbit'],
        'mars'    => ['name' => 'Mars',    'hz' => 144.72, 'days' => 686.980,    'octaves' => 33,   'basis' => 'Mars\'s orbit'],
        'jupiter' => ['name' => 'Jupiter', 'hz' => 183.58, 'days' => 4332.59,    'octaves' => 36,   'basis' => 'Jupiter\'s orbit'],
        'saturn'  => ['name' => 'Saturn',  'hz' => 147.85, 'days' => 10759.22,   'octaves' => 37,   'basis' => 'Saturn\'s orbit'],
        'earth_day'  => ['name' => 'Earth day',  'hz' => 194.18, 'days' => 1.0,        'octaves' => 24, 'basis' => 'one mean solar day'],
        'earth_year' => ['name' => 'Earth year', 'hz' => 136.10, 'days' => 365.242199, 'octaves' => 32, 'basis' => 'the tropical year (often called the "Om" tone)'],
    ];
}

/** The traditional (Chaldean) day rulers, Sunday = 0. */
function as_snd_day_rulers(): array {
    return ['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn'];
}

/** What a beat rate is named after. Bands follow the usual EEG convention. */
function as_snd_band(float $hz): string {
    if ($hz < 4) return 'delta';
    if ($hz < 8) return 'theta';
    if ($hz < 13) return 'alpha';
    if ($hz < 30) return 'beta';
    return 'gamma';
}

function as_snd_bands(): array {
    return [
        'delta' => ['range' => '0.5 to 4 Hz', 'text' => 'the slow waves of deep, dreamless sleep'],
        'theta' => ['range' => '4 to 8 Hz',   'text' => 'drowsiness, the edge of sleep, and some kinds of meditation'],
        'alpha' => ['range' => '8 to 13 Hz',  'text' => 'relaxed wakefulness, often with the eyes closed'],
        'beta'  => ['range' => '13 to 30 Hz', 'text' => 'ordinary alert, busy thinking'],
        'gamma' => ['range' => '30 Hz and up','text' => 'fast activity linked in research with attention and binding'],
    ];
}

/* ─────────────────────────────────────────────────────── layer types ───── */

/**
 * The layer types the engine plays. Each param is
 *   [name, min, max, default, unit]            for a number
 *   [name, 'enum', [values...], default, label] for a letter choice
 * in the order they appear in the URL. `vol` is always 0-100.
 */
function as_snd_types(): array {
    $vol = ['vol', 0, 100, 40, '%'];
    return [
        'bin'   => ['label' => 'Binaural beat',    'group' => 'Beats',  'headphones' => true,
                    'blurb' => 'A slightly different tone in each ear. The brain hears a slow beat between them. Headphones only.',
                    'params' => [['carrier', 40, 1000, 200, 'Hz'], ['beat', 0.5, 40, 10, 'Hz'], $vol]],
        'iso'   => ['label' => 'Isochronic pulse', 'group' => 'Beats',
                    'blurb' => 'One tone that softly pulses on and off. Works on speakers.',
                    'params' => [['carrier', 40, 1000, 220, 'Hz'], ['rate', 0.5, 40, 10, 'Hz'], ['vol', 0, 100, 25, '%']]],
        'mon'   => ['label' => 'Monaural beat',    'group' => 'Beats',
                    'blurb' => 'Two close tones mixed together, so the beat is in the air. Works on speakers.',
                    'params' => [['carrier', 40, 1000, 200, 'Hz'], ['beat', 0.5, 40, 10, 'Hz'], ['vol', 0, 100, 30, '%']]],
        'bowl'  => ['label' => 'Singing bowl',     'group' => 'Instruments',
                    'blurb' => 'A metal bowl, struck now and then, or "rimmed" for a long sustained ring.',
                    'params' => [['freq', 60, 1000, 220, 'Hz'], ['vol', 0, 100, 40, '%'], ['mode', 'enum', ['s', 'r'], 's', 'Struck or rimmed'], ['every', 8, 120, 20, 's']]],
        'crys'  => ['label' => 'Crystal bowl',     'group' => 'Instruments',
                    'blurb' => 'A nearly pure, sustained tone with a slow shimmer.',
                    'params' => [['freq', 100, 1500, 432, 'Hz'], ['vol', 0, 100, 30, '%']]],
        'gong'  => ['label' => 'Gong wash',        'group' => 'Instruments',
                    'blurb' => 'A slow, rolled gong that blooms and fades.',
                    'params' => [['freq', 40, 300, 80, 'Hz'], ['vol', 0, 100, 30, '%'], ['every', 20, 300, 60, 's']]],
        'drone' => ['label' => 'Drone',            'group' => 'Instruments',
                    'blurb' => 'A tanpura-style plucked drone, or a soft held pad.',
                    'params' => [['root', 40, 400, 130.81, 'Hz'], ['vol', 0, 100, 30, '%'], ['mode', 'enum', ['t', 'p'], 't', 'Tanpura or pad']]],
        'chime' => ['label' => 'Chimes',           'group' => 'Instruments',
                    'blurb' => 'Wind chimes on a five-note scale, at random.',
                    'params' => [['key', 200, 2000, 523.25, 'Hz'], ['vol', 0, 100, 25, '%'], ['density', 1, 30, 6, 'per min']]],
        'white' => ['label' => 'White noise',      'group' => 'Noise',  'blurb' => 'Even hiss across every pitch.', 'params' => [['vol', 0, 100, 20, '%']]],
        'pink'  => ['label' => 'Pink noise',       'group' => 'Noise',  'blurb' => 'Softer than white, like steady wind.', 'params' => [['vol', 0, 100, 25, '%']]],
        'brown' => ['label' => 'Brown noise',      'group' => 'Noise',  'blurb' => 'Deep and rumbly, like a distant waterfall.', 'params' => [['vol', 0, 100, 30, '%']]],
        'ocean' => ['label' => 'Ocean',            'group' => 'Nature', 'blurb' => 'Filtered noise in slow swells.',
                    'params' => [['vol', 0, 100, 35, '%'], ['period', 4, 20, 10, 's']]],
        'rain'  => ['label' => 'Rain',             'group' => 'Nature', 'blurb' => 'Soft steady rain with scattered drops.', 'params' => [['vol', 0, 100, 30, '%']]],
    ];
}

/** A layer with every param at its default. */
function as_snd_default_layer(string $type): array {
    $p = [];
    foreach (as_snd_types()[$type]['params'] as $spec) $p[$spec[0]] = $spec[3];
    return ['type' => $type, 'p' => $p];
}

/** Clamp/validate one param value against its spec. Null if it cannot be read. */
function as_snd_param_value(array $spec, $raw) {
    if ($spec[1] === 'enum') {
        $raw = (string) $raw;
        return in_array($raw, $spec[2], true) ? $raw : null;
    }
    if (is_string($raw) && !preg_match('/^-?\d+(\.\d+)?$/', $raw)) return null;
    if (!is_numeric($raw)) return null;
    $v = (float) $raw;
    $v = max((float) $spec[1], min((float) $spec[2], $v));
    return round($v, 2);
}

/** A number as the URL writes it: up to two decimals, no trailing zeros. */
function as_snd_num($v): string {
    if (is_string($v)) return $v;
    $s = number_format((float) $v, 2, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return $s === '-0' ? '0' : $s;
}

/* ─────────────────────────────────────────────────────────── codec ───── */

/**
 * Encode layers [['type' => 'bin', 'p' => [...]], ...] as
 * "bin_200_10_40~pink_25". Params go in spec order; a missing one is its default.
 */
function as_snd_encode_mix(array $layers): string {
    $types = as_snd_types();
    $out = [];
    foreach (array_slice(array_values($layers), 0, AS_SND_MAX_LAYERS) as $l) {
        $t = $l['type'] ?? '';
        if (!isset($types[$t])) continue;
        $parts = [$t];
        foreach ($types[$t]['params'] as $spec) {
            $v = as_snd_param_value($spec, $l['p'][$spec[0]] ?? $spec[3]);
            $parts[] = as_snd_num($v ?? $spec[3]);
        }
        $out[] = implode('_', $parts);
    }
    return implode('~', $out);
}

/**
 * Decode a mix string. Returns the layers (clamped to range, trailing params
 * defaulted) or null if anything is unreadable: an unknown type, a non-number,
 * too many params, too many layers, or an empty mix.
 */
function as_snd_decode_mix(string $s): ?array {
    if ($s === '' || strlen($s) > AS_SND_MIX_MAX) return null;
    if (!preg_match('/^[a-z0-9_.~-]+$/', $s)) return null;
    $types = as_snd_types();
    $parts = explode('~', $s);
    if (count($parts) > AS_SND_MAX_LAYERS) return null;
    $layers = [];
    foreach ($parts as $part) {
        $f = explode('_', $part);
        $t = array_shift($f);
        if (!isset($types[$t])) return null;
        $specs = $types[$t]['params'];
        if (count($f) > count($specs)) return null;
        $p = [];
        foreach ($specs as $i => $spec) {
            if (!isset($f[$i]) || $f[$i] === '') { $p[$spec[0]] = $spec[3]; continue; }
            $v = as_snd_param_value($spec, $f[$i]);
            if ($v === null) return null;
            $p[$spec[0]] = $v;
        }
        $layers[] = ['type' => $t, 'p' => $p];
    }
    return $layers;
}

/** Clean free text for a name or note. */
function as_snd_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = $multiline ? preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $text)) : preg_replace('/\p{C}/u', '', $text);
    $text = trim((string) $text);
    return mb_substr($text, 0, $max);
}

/** Minutes for a timer: 0 (no limit) or 1-180. */
function as_snd_minutes($v): int {
    $m = (int) $v;
    return max(0, min(AS_SND_MAX_MINUTES, $m));
}

/** Breath pacer rate: 0 (off) or 3-10 breaths a minute, to the half. */
function as_snd_breath($v): float {
    $b = round(((float) $v) * 2) / 2;
    if ($b <= 0) return 0.0;
    return max(3.0, min(10.0, $b));
}

/** The player URL for a mix. */
function as_snd_mix_url(string $mix, int $minutes = 0, float $breath = 0.0, string $name = ''): string {
    $q = ['mix' => $mix];
    if ($minutes) $q['t'] = $minutes;
    if ($breath > 0) $q['br'] = as_snd_num($breath);
    if ($name !== '') $q['n'] = $name;
    return url('/sound-play.php') . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}

/** The player URL for a preset. */
function as_snd_preset_url(string $key, array $opts = []): string {
    $q = ['p' => $key];
    foreach (['len', 'tune', 'pl'] as $k) {
        if (isset($opts[$k]) && $opts[$k] !== '' && $opts[$k] !== null) $q[$k] = $opts[$k];
    }
    return url('/sound-play.php') . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}

/* ────────────────────────────────────────────────────────── presets ───── */

/**
 * The preset programs: what the chooser lists. `lengths` are the minute
 * choices (the first is not necessarily the default; `len` is). `tuned` means
 * the tuning choice changes its pitches.
 */
function as_snd_presets(): array {
    return [
        'sleep'      => ['name' => 'Sleep', 'len' => 45, 'lengths' => [30, 45], 'tuned' => true, 'headphones' => true,
                         'blurb' => 'A slow slide from alpha into delta, ending in plain brown noise.'],
        'calm'       => ['name' => 'Calm', 'len' => 15, 'lengths' => [10, 15, 20], 'tuned' => true, 'headphones' => true,
                         'blurb' => 'Ocean swells, a rimmed bowl, and a breath pacer for an anxious stretch.'],
        'focus'      => ['name' => 'Focus', 'len' => 25, 'lengths' => [25], 'tuned' => false, 'headphones' => false,
                         'blurb' => 'One 25-minute work block: soft pink noise and a low-beta pulse, a bowl to finish.'],
        'meditation' => ['name' => 'Meditation', 'len' => 20, 'lengths' => [10, 20, 30], 'tuned' => true, 'headphones' => true,
                         'blurb' => 'Theta beat, a tanpura drone, and two bowls struck now and then.'],
        'morning'    => ['name' => 'Morning energy', 'len' => 12, 'lengths' => [8, 12], 'tuned' => true, 'headphones' => false,
                         'blurb' => 'Chimes and a pulse that climbs from alpha into beta.'],
        'chakra'     => ['name' => 'Chakra journey', 'len' => 21, 'lengths' => [14, 21, 35], 'tuned' => true, 'headphones' => false,
                         'blurb' => 'Seven stages from root to crown, a bowl and drone for each.'],
        'grounding'  => ['name' => 'Grounding', 'len' => 15, 'lengths' => [10, 15, 20], 'tuned' => false, 'headphones' => true,
                         'blurb' => 'A low drone, brown noise, and the Earth tones from Cousto\'s Cosmic Octave.'],
        'planetary'  => ['name' => 'Planetary tone of the day', 'len' => 15, 'lengths' => [10, 15], 'tuned' => false, 'headphones' => true,
                         'blurb' => 'The Cosmic Octave tone of the planet that rules today.'],
        'money'      => ['name' => 'Money calm', 'len' => 4, 'lengths' => [4], 'tuned' => false, 'headphones' => false,
                         'blurb' => 'Four minutes to settle before you check a bank balance.'],
    ];
}

/**
 * Build a stage. $set maps layer id => [param => target]. $glide is how many
 * seconds the ramp to the targets takes from the stage start; 'all' means the
 * whole stage.
 */
function as_snd_stage(string $name, float $minutes, array $set, $glide = 20, string $note = ''): array {
    return ['name' => $name, 'min' => $minutes, 'set' => $set, 'glide' => $glide, 'note' => $note];
}

/**
 * A preset as a playable program for the engine:
 *   key, name, sec, fade_in, fade_out, breath, headphones, tuning,
 *   layers: [{id, type, p}], stages: [{name, note, start, sec, glide, set}]
 *
 * Stage minutes are written for the preset's default length and scaled to
 * $len. Returns null for an unknown preset.
 */
function as_snd_program(string $key, ?int $len = null, int $tune = 440, ?string $planet = null): ?array {
    $presets = as_snd_presets();
    if (!isset($presets[$key])) return null;
    $meta = $presets[$key];
    $len = in_array($len, $meta['lengths'], true) ? $len : $meta['len'];
    $tune = as_snd_tuning($tune);
    $n = function (string $note) use ($tune) { return as_snd_note($note, (float) $tune); };
    $cos = as_snd_cosmic();
    $fadeIn = 8;
    $fadeOut = 45;
    $breath = 0.0;
    $title = $meta['name'];

    switch ($key) {
        case 'sleep':
            $layers = [
                ['id' => 'b', 'type' => 'bin',   'p' => ['carrier' => $n('A3') / 1.5, 'beat' => 10, 'vol' => 30]],
                ['id' => 'd', 'type' => 'drone', 'p' => ['root' => $n('A2'), 'vol' => 22, 'mode' => 'p']],
                ['id' => 'k', 'type' => 'pink',  'p' => ['vol' => 22]],
                ['id' => 'n', 'type' => 'brown', 'p' => ['vol' => 0]],
            ];
            $stages = [
                as_snd_stage('Settle', 8,  ['b' => ['beat' => 8]], 'all', 'Alpha, easing down. Lie back and let the day go quiet.'),
                as_snd_stage('Drift',  12, ['b' => ['beat' => 5.5], 'k' => ['vol' => 14], 'n' => ['vol' => 22]], 'all', 'Into theta, the edge of sleep.'),
                as_snd_stage('Sink',   12, ['b' => ['beat' => 2.5, 'vol' => 24], 'd' => ['vol' => 8], 'k' => ['vol' => 4], 'n' => ['vol' => 34]], 'all', 'Delta. Nothing to do now.'),
                as_snd_stage('Deep',   13, ['b' => ['beat' => 1.5, 'vol' => 12], 'd' => ['vol' => 0], 'k' => ['vol' => 0], 'n' => ['vol' => 38]], 'all', 'Brown noise carries on alone and fades at the end.'),
            ];
            $fadeIn = 20;
            $fadeOut = 180;
            break;

        case 'calm':
            $layers = [
                ['id' => 'b', 'type' => 'bin',   'p' => ['carrier' => $n('E3') * 1.0, 'beat' => 10, 'vol' => 28]],
                ['id' => 'o', 'type' => 'ocean', 'p' => ['vol' => 32, 'period' => 10]],
                ['id' => 'w', 'type' => 'bowl',  'p' => ['freq' => $n('A3'), 'vol' => 0, 'mode' => 'r', 'every' => 20]],
                ['id' => 's', 'type' => 'bowl',  'p' => ['freq' => $n('E4'), 'vol' => 0, 'mode' => 's', 'every' => 45]],
            ];
            $stages = [
                as_snd_stage('Arrive', 3, ['w' => ['vol' => 26]], 40, 'Alpha at 10 Hz. Follow the circle: in as it grows, out as it shrinks.'),
                as_snd_stage('Slow',   5, ['b' => ['beat' => 8]], 'all', 'The beat slows with your breathing.'),
                as_snd_stage('Rest',   5, ['b' => ['beat' => 7], 'w' => ['vol' => 18], 's' => ['vol' => 30]], 'all', 'Low alpha into theta. A bowl now and then.'),
                as_snd_stage('Return', 2, ['b' => ['beat' => 10], 'w' => ['vol' => 10]], 'all', 'Back up gently. Notice your feet on the floor.'),
            ];
            $breath = 6.0;
            break;

        case 'focus':
            $layers = [
                ['id' => 'k', 'type' => 'pink', 'p' => ['vol' => 26]],
                ['id' => 'b', 'type' => 'bin',  'p' => ['carrier' => 220, 'beat' => 10, 'vol' => 22]],
                ['id' => 'i', 'type' => 'iso',  'p' => ['carrier' => 330, 'rate' => 10, 'vol' => 10]],
                ['id' => 'e', 'type' => 'bowl', 'p' => ['freq' => 329.63, 'vol' => 0, 'mode' => 's', 'every' => 30]],
            ];
            $stages = [
                as_snd_stage('Warm up',   2,  ['b' => ['beat' => 12], 'i' => ['rate' => 12]], 'all', 'Settle in and pick the one task.'),
                as_snd_stage('Work',      21, ['b' => ['beat' => 14], 'i' => ['rate' => 14]], 60, 'Low beta. One task until the bowl.'),
                as_snd_stage('Wind down', 2,  ['b' => ['beat' => 10, 'vol' => 12], 'i' => ['rate' => 10, 'vol' => 0], 'e' => ['vol' => 34]], 10, 'Done. Stand up and take a five-minute break.'),
            ];
            $fadeOut = 20;
            break;

        case 'meditation':
            $layers = [
                ['id' => 'b', 'type' => 'bin',   'p' => ['carrier' => $n('C3') * 1.0, 'beat' => 9, 'vol' => 26]],
                ['id' => 'd', 'type' => 'drone', 'p' => ['root' => $n('C3'), 'vol' => 22, 'mode' => 't']],
                ['id' => 'l', 'type' => 'bowl',  'p' => ['freq' => $n('G3'), 'vol' => 32, 'mode' => 's', 'every' => 30]],
                ['id' => 'h', 'type' => 'bowl',  'p' => ['freq' => $n('C5'), 'vol' => 0, 'mode' => 's', 'every' => 47]],
            ];
            $stages = [
                as_snd_stage('Arrive', 4,  ['b' => ['beat' => 6]], 'all', 'From alpha down to theta. Sit comfortably.'),
                as_snd_stage('Sit',    13, ['b' => ['beat' => 5], 'h' => ['vol' => 24]], 60, 'Theta. When the mind wanders, the next bowl is your cue to come back.'),
                as_snd_stage('Return', 3,  ['b' => ['beat' => 9], 'h' => ['vol' => 0], 'd' => ['vol' => 14]], 'all', 'Back toward alpha. Open your eyes when you are ready.'),
            ];
            $fadeOut = 60;
            break;

        case 'morning':
            $layers = [
                ['id' => 'c', 'type' => 'chime', 'p' => ['key' => $n('C5'), 'vol' => 34, 'density' => 6]],
                ['id' => 'i', 'type' => 'iso',   'p' => ['carrier' => $n('E4'), 'rate' => 8, 'vol' => 20]],
                ['id' => 'y', 'type' => 'crys',  'p' => ['freq' => $n('G4'), 'vol' => 26]],
                ['id' => 'k', 'type' => 'pink',  'p' => ['vol' => 10]],
            ];
            $stages = [
                as_snd_stage('Wake', 3, ['i' => ['rate' => 10]], 'all', 'Alpha. Sit up, stretch, a glass of water.'),
                as_snd_stage('Rise', 5, ['i' => ['rate' => 15], 'c' => ['density' => 10]], 'all', 'Climbing into beta.'),
                as_snd_stage('Go',   4, ['i' => ['rate' => 18, 'vol' => 14], 'c' => ['density' => 14], 'y' => ['vol' => 10]], 'all', 'Low beta. Pick the first thing you will do today.'),
            ];
            $fadeOut = 20;
            break;

        case 'chakra':
            $ch = as_snd_chakras();
            $layers = [
                ['id' => 'w', 'type' => 'bowl',  'p' => ['freq' => $n($ch[0]['note'] . '4'), 'vol' => 46, 'mode' => 's', 'every' => 18]],
                ['id' => 'd', 'type' => 'drone', 'p' => ['root' => $n($ch[0]['note'] . '3'), 'vol' => 28, 'mode' => 'p']],
                ['id' => 'n', 'type' => 'brown', 'p' => ['vol' => 14]],
            ];
            $stages = [];
            foreach ($ch as $i => $c) {
                $stages[] = as_snd_stage(
                    $c['name'] . ' (' . $c['sanskrit'] . ') · ' . $c['note'],
                    3,
                    ['w' => ['freq' => $n($c['note'] . '4')], 'd' => ['root' => $n($c['note'] . '3')]],
                    $i === 0 ? 0 : 8,
                    'Rest your attention at the ' . $c['place'] . '.'
                );
            }
            break;

        case 'grounding':
            $ey = $cos['earth_year']['hz'];
            $ed = $cos['earth_day']['hz'];
            $layers = [
                ['id' => 'd', 'type' => 'drone', 'p' => ['root' => round($ey / 2, 2), 'vol' => 26, 'mode' => 't']],
                ['id' => 'n', 'type' => 'brown', 'p' => ['vol' => 28]],
                ['id' => 'b', 'type' => 'bin',   'p' => ['carrier' => $ey, 'beat' => 7, 'vol' => 22]],
                ['id' => 'w', 'type' => 'bowl',  'p' => ['freq' => $ed, 'vol' => 0, 'mode' => 's', 'every' => 40]],
            ];
            $stages = [
                as_snd_stage('Feet',   4, ['w' => ['vol' => 28]], 30, 'Earth-year tone (136.10 Hz). Feel the weight of your feet and seat.'),
                as_snd_stage('Weight', 8, ['b' => ['beat' => 5]], 'all', 'Theta. Let the floor hold you up.'),
                as_snd_stage('Stand',  3, ['b' => ['beat' => 8], 'n' => ['vol' => 18]], 'all', 'Back to the room.'),
            ];
            break;

        case 'planetary':
            $rulers = as_snd_day_rulers();
            $planet = in_array($planet, $rulers, true) ? $planet : $rulers[(int) (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('w')];
            $hz = $cos[$planet]['hz'];
            $title = 'Planetary tone: ' . $cos[$planet]['name'];
            $layers = [
                ['id' => 'y', 'type' => 'crys',  'p' => ['freq' => $hz * 2, 'vol' => 0]],
                ['id' => 'd', 'type' => 'drone', 'p' => ['root' => $hz, 'vol' => 24, 'mode' => 'p']],
                ['id' => 'b', 'type' => 'bin',   'p' => ['carrier' => $hz, 'beat' => 8, 'vol' => 20]],
                ['id' => 'w', 'type' => 'bowl',  'p' => ['freq' => $hz * 2, 'vol' => 0, 'mode' => 's', 'every' => 35]],
            ];
            $stages = [
                as_snd_stage('Tune in', 3, ['y' => ['vol' => 22]], 'all', $cos[$planet]['name'] . ' at ' . as_snd_num($hz) . ' Hz, from ' . $cos[$planet]['basis'] . '.'),
                as_snd_stage('Hold',    9, ['b' => ['beat' => 6], 'w' => ['vol' => 26]], 'all', 'Theta. The bowl is tuned an octave above the planet tone.'),
                as_snd_stage('Release', 3, ['b' => ['beat' => 9], 'w' => ['vol' => 0], 'y' => ['vol' => 12]], 'all', 'Back toward alpha.'),
            ];
            break;

        case 'money':
            $layers = [
                ['id' => 'o', 'type' => 'ocean', 'p' => ['vol' => 30, 'period' => 10]],
                ['id' => 'w', 'type' => 'bowl',  'p' => ['freq' => 196.0, 'vol' => 26, 'mode' => 'r', 'every' => 20]],
                ['id' => 'i', 'type' => 'iso',   'p' => ['carrier' => 196.0, 'rate' => 10, 'vol' => 8]],
                ['id' => 's', 'type' => 'bowl',  'p' => ['freq' => 392.0, 'vol' => 0, 'mode' => 's', 'every' => 60]],
            ];
            $stages = [
                as_snd_stage('Land',    1, [], 20, 'Put the phone face down for a minute. Let your shoulders drop.'),
                as_snd_stage('Breathe', 2, ['i' => ['rate' => 8], 'w' => ['vol' => 18]], 'all', 'In as the circle grows, out as it shrinks. Out a little longer than in.'),
                as_snd_stage('Look',    1, ['s' => ['vol' => 30], 'i' => ['vol' => 0]], 5, 'Open the app when the bowl rings. It is a number, and you can work with a number.'),
            ];
            $breath = 6.0;
            $fadeIn = 4;
            $fadeOut = 20;
            break;

        default:
            return null;
    }

    // Scale stage minutes to the chosen length, then resolve start, sec, glide.
    $written = array_sum(array_column($stages, 'min'));
    $scale = ($len * 60) / ($written * 60);
    $t = 0.0;
    foreach ($stages as $i => &$s) {
        $sec = round($s['min'] * 60 * $scale, 1);
        if ($i === count($stages) - 1) $sec = round($len * 60 - $t, 1);
        $s['start'] = round($t, 1);
        $s['sec'] = $sec;
        $s['glide'] = $s['glide'] === 'all' ? $sec : min((float) $s['glide'], $sec);
        unset($s['min']);
        $t += $sec;
    }
    unset($s);
    foreach ($layers as &$l) {
        foreach ($l['p'] as $k => $v) if (!is_string($v)) $l['p'][$k] = round((float) $v, 2);
    }
    unset($l);
    foreach ($stages as &$s) {
        foreach ($s['set'] as $id => $ps) foreach ($ps as $k => $v) $s['set'][$id][$k] = round((float) $v, 2);
    }
    unset($s);

    $headphones = false;
    foreach ($layers as $l) if (!empty(as_snd_types()[$l['type']]['headphones'])) $headphones = true;

    return [
        'key' => $key, 'name' => $title, 'sec' => $len * 60, 'len' => $len,
        'fade_in' => $fadeIn, 'fade_out' => min($fadeOut, $len * 60 / 4),
        'breath' => $breath, 'headphones' => $headphones, 'tuning' => $meta['tuned'] ? $tune : null,
        'planet' => $key === 'planetary' ? $planet : null,
        'layers' => $layers, 'stages' => $stages,
    ];
}

/**
 * A free-form mix as a program: one open stage. $minutes = 0 plays until
 * stopped. Layer ids are L0, L1, ... in mix order.
 */
function as_snd_mix_program(array $layers, int $minutes = 0, float $breath = 0.0, string $name = ''): array {
    $out = [];
    $headphones = false;
    foreach (array_values($layers) as $i => $l) {
        $out[] = ['id' => 'L' . $i, 'type' => $l['type'], 'p' => $l['p']];
        if (!empty(as_snd_types()[$l['type']]['headphones'])) $headphones = true;
    }
    $sec = $minutes * 60;
    return [
        'key' => 'mix', 'name' => $name !== '' ? $name : 'Your mix', 'sec' => $sec, 'len' => $minutes,
        'fade_in' => 6, 'fade_out' => $sec ? min(30, $sec / 4) : 0,
        'breath' => $breath, 'headphones' => $headphones, 'tuning' => null, 'planet' => null,
        'layers' => $out,
        'stages' => [['name' => 'Mix', 'note' => '', 'start' => 0, 'sec' => $sec, 'glide' => 0, 'set' => []]],
    ];
}

/** The layers of a program at its first stage, as a mix (for "open in the mixer"). */
function as_snd_program_to_mix(array $program): string {
    return as_snd_encode_mix(array_map(function ($l) { return ['type' => $l['type'], 'p' => $l['p']]; }, $program['layers']));
}

/** Short words for a program's sounds, for cards and the history list. */
function as_snd_describe_layers(array $layers): string {
    $types = as_snd_types();
    $names = [];
    foreach ($layers as $l) $names[$types[$l['type']]['label']] = true;
    return implode(', ', array_keys($names));
}

/* ─────────────────────────────────────────────────────────── saving ───── */

/** Save a mix. Returns its id; an identical mix saved already is renamed instead. */
function as_snd_save_mix(int $userId, string $mix, string $name, int $minutes, float $breath): int {
    $db = getDB();
    $name = $name !== '' ? $name : 'My mix';
    $stmt = $db->prepare('SELECT id FROM as_sound_mixes WHERE user_id = ? AND mix = ? AND minutes = ? AND breath = ? LIMIT 1');
    $stmt->execute([$userId, $mix, $minutes, $breath]);
    if ($id = $stmt->fetchColumn()) {
        $db->prepare('UPDATE as_sound_mixes SET name = ? WHERE id = ? AND user_id = ?')->execute([$name, $id, $userId]);
        return (int) $id;
    }
    $stmt = $db->prepare('SELECT COUNT(*) FROM as_sound_mixes WHERE user_id = ?');
    $stmt->execute([$userId]);
    if ((int) $stmt->fetchColumn() >= AS_SND_SAVED_CAP) return 0;
    $db->prepare('INSERT INTO as_sound_mixes (user_id, name, mix, minutes, breath) VALUES (?, ?, ?, ?, ?)')
       ->execute([$userId, $name, $mix, $minutes, $breath]);
    return (int) $db->lastInsertId();
}

function as_snd_mixes(int $userId): array {
    $stmt = getDB()->prepare('SELECT id, name, mix, minutes, breath, created_at FROM as_sound_mixes WHERE user_id = ? ORDER BY updated_at DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** A program key for the log: a preset key or 'mix'. */
function as_snd_log_program(string $p): ?string {
    return ($p === 'mix' || isset(as_snd_presets()[$p])) ? $p : null;
}

/** A calm rating 0-10, or null when left blank. */
function as_snd_rating($v): ?int {
    if ($v === null || $v === '') return null;
    if (!is_numeric($v)) return null;
    return max(0, min(10, (int) round((float) $v)));
}

/**
 * Log a session. $minutes is what was listened to (0.5 to 600). A duplicate
 * posted within two minutes (a double click, a resubmit) returns the first id.
 */
function as_snd_log(int $userId, string $program, string $mix, float $minutes, ?int $before, ?int $after, string $note = ''): int {
    $db = getDB();
    $minutes = max(0.5, min(600.0, round($minutes, 1)));
    $stmt = $db->prepare('SELECT id FROM as_sound_sessions WHERE user_id = ? AND program = ? AND minutes = ? AND created_at >= NOW() - INTERVAL 2 MINUTE LIMIT 1');
    $stmt->execute([$userId, $program, $minutes]);
    if ($id = $stmt->fetchColumn()) return (int) $id;
    $db->prepare('INSERT INTO as_sound_sessions (user_id, program, mix, minutes, calm_before, calm_after, note) VALUES (?, ?, ?, ?, ?, ?, ?)')
       ->execute([$userId, $program, $program === 'mix' && $mix !== '' ? $mix : null, $minutes, $before, $after, $note !== '' ? $note : null]);
    return (int) $db->lastInsertId();
}

/**
 * After sign-in: save the mix or the log entry the visitor asked to keep.
 * Returns 'mix', 'log', or null.
 */
function claimPendingSound(int $userId): ?string {
    $pending = $_SESSION['as_pending_sound'] ?? null;
    unset($_SESSION['as_pending_sound']);
    if (!is_array($pending)) return null;
    $kind = $pending['kind'] ?? '';
    if ($kind === 'mix') {
        $layers = as_snd_decode_mix((string) ($pending['mix'] ?? ''));
        if ($layers === null) return null;
        $id = as_snd_save_mix($userId, as_snd_encode_mix($layers),
            as_snd_clean_text((string) ($pending['name'] ?? ''), AS_SND_NAME_MAX),
            as_snd_minutes($pending['minutes'] ?? 0), as_snd_breath($pending['breath'] ?? 0));
        return $id ? 'mix' : null;
    }
    if ($kind === 'log') {
        $program = as_snd_log_program((string) ($pending['program'] ?? ''));
        if ($program === null) return null;
        $mix = '';
        if ($program === 'mix') {
            $layers = as_snd_decode_mix((string) ($pending['mix'] ?? ''));
            $mix = $layers ? as_snd_encode_mix($layers) : '';
        }
        as_snd_log($userId, $program, $mix, (float) ($pending['minutes'] ?? 0),
            as_snd_rating($pending['before'] ?? null), as_snd_rating($pending['after'] ?? null),
            as_snd_clean_text((string) ($pending['note'] ?? ''), AS_SND_NOTE_MAX, true));
        return 'log';
    }
    return null;
}

/** Asset URL with a cache-busting version. */
function as_snd_js_url(): string {
    $file = __DIR__ . '/../public/js/sound-engine.js';
    $alt = defined('AS_ROOT') ? dirname(AS_ROOT, 2) . '/public_html/astrology/js/sound-engine.js' : '';
    $v = is_file($file) ? filemtime($file) : (($alt && is_file($alt)) ? filemtime($alt) : 1);
    return url('/js/sound-engine.js') . '?v=' . $v;
}
