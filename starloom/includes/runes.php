<?php
/**
 * Runes (Elder Futhark) engine.
 *
 * Pure functions, `as_rn_` prefix: no database, no output, no globals beyond a
 * static cache for the data files in includes/meanings/rn-*.php. Method,
 * sources, probabilities, and every choice are in docs/RUNES.md.
 *
 * Contract:
 *   as_rn_runes(): array                  1..24 => rune (see below)
 *   as_rn_rune(int $n): array             one rune; throws on 0 or 25
 *   as_rn_by_slug(string $slug): ?int     'fehu' => 1
 *   as_rn_aetts(): array                  1..3 => ['name', 'norse', 'first', 'summary']
 *   as_rn_spreads(): array                'one' | 'norns' | 'cross' => spread
 *   as_rn_cast(string $spread): array     a fresh cast, random_int throughout
 *   as_rn_encode(array $draws): string    '4.12m.20'
 *   as_rn_decode(string $spread, string $code): ?array   the cast, or null if invalid
 *   as_rn_daily(DateTimeInterface $date): int            rune of the day, 1..24
 *   as_rn_is_turn_symmetric(array $strokes): bool        geometry check
 *
 * A rune: number, slug, name, pgmc, gloss, sound, char (the Unicode character),
 * oe, on, gothic, certain, strokes, aett (1-3), aett_pos (1-8), reversible,
 * keywords, merk_keywords, upright, merkstave, lore, ask, poems.
 *
 * A cast: ['spread' => key, 'draws' => [['rune' => n, 'merk' => bool], ...]]
 * in position order. A rune appears at most once (drawn from the bag without
 * putting it back), and 'merk' is only ever true for a reversible rune.
 */

/** Every rune, 1..24, structure merged with texts and poems. Cached. */
function as_rn_runes(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = __DIR__ . '/meanings/';
    $meta = require $dir . 'rn-runes.php';
    $texts = require $dir . 'rn-texts.php';
    $poems = require $dir . 'rn-poems.php';
    $out = [];
    foreach ($meta as $n => $m) {
        $t = $texts[$n];
        $out[$n] = $m + [
            'number'        => $n,
            'aett'          => intdiv($n - 1, 8) + 1,
            'aett_pos'      => ($n - 1) % 8 + 1,
            'reversible'    => $t['merkstave'] !== null,
            'keywords'      => $t['keywords'],
            'merk_keywords' => $t['merk_keywords'],
            'upright'       => $t['upright'],
            'merkstave'     => $t['merkstave'],
            'lore'          => $t['lore'],
            'ask'           => $t['ask'],
            'poems'         => $poems[$n] ?? [],
        ];
        $out[$n]['char'] = mb_chr($m['char'], 'UTF-8');
    }
    return $cache = $out;
}

function as_rn_rune(int $n): array {
    $all = as_rn_runes();
    if (!isset($all[$n])) throw new InvalidArgumentException("No rune $n");
    return $all[$n];
}

function as_rn_by_slug(string $slug): ?int {
    foreach (as_rn_runes() as $n => $r) {
        if ($r['slug'] === strtolower($slug)) return $n;
    }
    return null;
}

/**
 * The three ættir ("families") of eight. The grouping itself is old (the
 * Vadstena and Grumpan bracteates, 6th century, divide the row into three
 * eights); naming them for Freyr, Hagal, and Tyr after their first runes is
 * later Icelandic usage, and the summaries are modern readings.
 */
function as_rn_aetts(): array {
    return [
        1 => ['name' => 'Freyr\'s ætt', 'norse' => 'Freys ætt', 'first' => 1,
              'summary' => 'The first eight runes, from Fehu to Wunjo: the givens of a life. Wealth, strength, defense, words, travel, skill, gifts, and joy.'],
        2 => ['name' => 'Hagal\'s ætt', 'norse' => 'Hagals ætt', 'first' => 9,
              'summary' => 'The middle eight, from Hagalaz to Sowilo: forces you do not control. Hail, need, ice, harvest, the yew, chance, protection, and the sun.'],
        3 => ['name' => 'Tyr\'s ætt', 'norse' => 'Týs ætt', 'first' => 17,
              'summary' => 'The last eight, from Tiwaz to Othala: people and what they build together. Justice, growth, partnership, humanity, the deep, the seed, the day, and the home.'],
    ];
}

/**
 * The spreads. 'one' and 'norns' have traditional names behind them (the
 * Norns are named in Völuspá), but every rune spread is modern practice.
 * 'cross' positions carry a grid cell for the layout: [column, row] on a 3 x 3 grid.
 */
function as_rn_spreads(): array {
    return [
        'one' => [
            'name' => 'One rune', 'count' => 1,
            'blurb' => 'A single rune for a quick question or for the day ahead.',
            'positions' => [
                ['label' => 'Your rune', 'short' => 'Rune', 'text' => 'What the moment asks you to notice.'],
            ],
        ],
        'norns' => [
            'name' => 'The three Norns', 'count' => 3,
            'blurb' => 'Three runes named for the Norns who tend the roots of the world tree: what was, what is becoming, and what shall be.',
            'positions' => [
                ['label' => 'Urðr: What was', 'short' => 'Urðr', 'text' => 'What has already been laid down: the past that shapes this.'],
                ['label' => 'Verðandi: What is becoming', 'short' => 'Verðandi', 'text' => 'What is in motion now, still taking shape.'],
                ['label' => 'Skuld: What shall be', 'short' => 'Skuld', 'text' => 'Where this is heading if nothing changes, and what will be owed.'],
            ],
        ],
        'cross' => [
            'name' => 'The five-rune cross', 'count' => 5,
            'blurb' => 'Five runes in a cross: the heart of the matter in the middle, what lies behind and ahead on either side, the root below, and what can help above.',
            'positions' => [
                ['label' => 'The heart of the matter', 'short' => 'Center', 'text' => 'The situation as it is right now.', 'cell' => [2, 2]],
                ['label' => 'What lies behind', 'short' => 'Behind', 'text' => 'The influences that brought you here.', 'cell' => [1, 2]],
                ['label' => 'What lies ahead', 'short' => 'Ahead', 'text' => 'Where things are heading.', 'cell' => [3, 2]],
                ['label' => 'The root', 'short' => 'Root', 'text' => 'What lies underneath, or what stands in the way.', 'cell' => [2, 3]],
                ['label' => 'What can help', 'short' => 'Help', 'text' => 'What you can draw on, or what to reach for.', 'cell' => [2, 1]],
            ],
        ],
    ];
}

/** A spread key from a URL or form, defaulting to the three Norns. */
function as_rn_spread_key(string $s): string {
    return isset(as_rn_spreads()[$s]) ? $s : 'norns';
}

/**
 * Cast a spread: draw runes from the bag of 24 without putting them back
 * (a partial Fisher-Yates shuffle with random_int), then for each reversible
 * rune toss a fair coin for merkstave, as a stave lands either way up.
 */
function as_rn_cast(string $spread): array {
    $spreads = as_rn_spreads();
    if (!isset($spreads[$spread])) throw new InvalidArgumentException("No spread $spread");
    $bag = range(1, 24);
    $draws = [];
    for ($i = 0; $i < $spreads[$spread]['count']; $i++) {
        $j = random_int($i, 23);
        [$bag[$i], $bag[$j]] = [$bag[$j], $bag[$i]];
        $n = $bag[$i];
        $draws[] = ['rune' => $n, 'merk' => as_rn_rune($n)['reversible'] && random_int(0, 1) === 1];
    }
    return ['spread' => $spread, 'draws' => $draws];
}

/** '4.12m.20': rune numbers in position order, 'm' after a merkstave one. */
function as_rn_encode(array $draws): string {
    return implode('.', array_map(fn($d) => $d['rune'] . ($d['merk'] ? 'm' : ''), $draws));
}

/**
 * The cast in a code, or null if the code is not a valid cast of that
 * spread: wrong count, a number outside 1..24, a repeated rune, or a
 * merkstave mark on a rune that cannot be reversed.
 */
function as_rn_decode(string $spread, string $code): ?array {
    $spreads = as_rn_spreads();
    if (!isset($spreads[$spread])) return null;
    if (!preg_match('/^\d{1,2}m?(\.\d{1,2}m?)*$/', $code)) return null;
    $parts = explode('.', $code);
    if (count($parts) !== $spreads[$spread]['count']) return null;
    $draws = [];
    $seen = [];
    foreach ($parts as $p) {
        $merk = substr($p, -1) === 'm';
        $n = (int) rtrim($p, 'm');
        if ($n < 1 || $n > 24 || isset($seen[$n]) || (string) $n !== rtrim($p, 'm')) return null;
        if ($merk && !as_rn_rune($n)['reversible']) return null;
        $seen[$n] = true;
        $draws[] = ['rune' => $n, 'merk' => $merk];
    }
    return ['spread' => $spread, 'draws' => $draws];
}

/**
 * A deterministic "rune of the day" for a calendar date (a modern
 * convenience, not a traditional practice), always upright. The date is
 * read as given, so the caller picks the time zone. Uniform over 1..24.
 */
function as_rn_daily(DateTimeInterface $date): int {
    $h = hash('sha256', 'as-runes-daily:' . $date->format('Y-m-d'));
    return (int) (hexdec(substr($h, 0, 7)) % 24) + 1;
}

/**
 * True when a stave drawing looks the same turned 180 degrees in its
 * 60 x 100 box, so it cannot be told apart upside down (no merkstave).
 */
function as_rn_is_turn_symmetric(array $strokes): bool {
    $norm = function (array $s): string {
        $a = [$s[0], $s[1]]; $b = [$s[2], $s[3]];
        if ($b < $a) [$a, $b] = [$b, $a];
        return implode(',', array_merge($a, $b));
    };
    $orig = array_map($norm, $strokes);
    $turn = array_map(fn($s) => $norm([60 - $s[0], 100 - $s[1], 60 - $s[2], 100 - $s[3]]), $strokes);
    sort($orig); sort($turn);
    return $orig === $turn;
}

/**
 * A plain-language summary of a cast: which ættir the runes came from and
 * how many landed merkstave. Returns a list of sentences.
 */
function as_rn_summary(array $cast): array {
    $aetts = as_rn_aetts();
    $count = count($cast['draws']);
    $byAett = [1 => 0, 2 => 0, 3 => 0];
    $merk = 0;
    $reversible = 0;
    foreach ($cast['draws'] as $d) {
        $r = as_rn_rune($d['rune']);
        $byAett[$r['aett']]++;
        if ($r['reversible']) $reversible++;
        if ($d['merk']) $merk++;
    }
    $out = [];
    if ($count === 1) return $out;
    arsort($byAett);
    $top = array_key_first($byAett);
    $words = [2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five'];
    if ($byAett[$top] === $count) {
        $out[] = 'Every rune comes from ' . $aetts[$top]['name'] . '. ' . $aetts[$top]['summary'];
    } elseif ($byAett[$top] >= 2 && $byAett[$top] > $count / 2) {
        $out[] = $words[$byAett[$top]] . ' of the ' . $count . ' come from ' . $aetts[$top]['name'] . '. ' . $aetts[$top]['summary'];
    } else {
        $out[] = 'The runes are spread across the ættir, so no one family of runes dominates.';
    }
    if ($merk === 0) {
        $out[] = 'Every rune landed upright.';
    } elseif ($merk === $count) {
        $out[] = 'Every rune landed merkstave. Read that as a strong sign that something here is blocked or turned against you, and go gently.';
    } else {
        $out[] = $merk . ' of the ' . $count . ' landed merkstave' . ($reversible < $count ? ' (' . ($count - $reversible) . ' cannot be reversed)' : '') . '.';
    }
    return $out;
}
