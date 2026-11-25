<?php
/**
 * I Ching engine.
 *
 * Pure functions, `as_ic_` prefix: no database, no output, no globals beyond a
 * static cache for the data files in includes/meanings/ic-*.php.
 * Method, sources, probabilities, and every choice are in docs/ICHING.md.
 *
 * Contract:
 *   as_ic_hexagrams(): array               1..64 => hexagram (see below)
 *   as_ic_trigrams(): array                'qian','kun','zhen','kan','gen','xun','li','dui' => trigram
 *   as_ic_by_lines(string $lines): int     '111111' (bottom to top) => King Wen number
 *   as_ic_cast(string $method = 'coins'): array
 *   as_ic_from_values(array $values, string $method = 'given'): array
 *   as_ic_daily(DateTimeInterface $date): int
 *
 * Helpers: as_ic_hexagram(int $n), as_ic_trigram(string $key),
 *   as_ic_line_value(string $method), as_ic_focus(int $primary, array $changing, ?int $relating),
 *   as_ic_line_label(int $value, int $position).
 *
 * A hexagram: number, name, alt, pinyin, chinese, char, lines, lower, upper,
 * keywords, judgment, image, reading, line_texts (1..6), all_lines (1 and 2
 * only, else null), legge.
 *
 * Line values (bottom to top): 6 old yin (changing), 7 young yang,
 * 8 young yin, 9 old yang (changing).
 */

const AS_IC_METHODS = ['coins', 'yarrow'];

/** Every hexagram, 1..64, structure merged with its texts. Cached. */
function as_ic_hexagrams(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = __DIR__ . '/meanings/';
    $meta = require $dir . 'ic-hexagrams.php';
    $texts = [];
    foreach (['ic-texts-1.php', 'ic-texts-2.php', 'ic-texts-3.php', 'ic-texts-4.php'] as $f) {
        $texts += require $dir . $f;
    }
    $byLines = [];
    foreach (as_ic_trigrams() as $key => $t) $byLines[$t['lines']] = $key;
    $out = [];
    foreach ($meta as $n => $m) {
        $t = $texts[$n] ?? [];
        $out[$n] = [
            'number'     => $n,
            'name'       => $m['name'],
            'alt'        => $m['alt'],
            'pinyin'     => $m['pinyin'],
            'chinese'    => $m['chinese'],
            'char'       => mb_chr(0x4DC0 + $n - 1, 'UTF-8'),
            'lines'      => $m['lines'],
            'lower'      => $byLines[substr($m['lines'], 0, 3)],
            'upper'      => $byLines[substr($m['lines'], 3, 3)],
            'keywords'   => $t['keywords'] ?? [],
            'judgment'   => $t['judgment'] ?? '',
            'image'      => $t['image'] ?? '',
            'reading'    => $t['reading'] ?? '',
            'line_texts' => $t['line_texts'] ?? [],
            'all_lines'  => $t['all_lines'] ?? null,
            'legge'      => $t['legge'] ?? '',
        ];
    }
    return $cache = $out;
}

/** The eight trigrams keyed qian, kun, zhen, kan, gen, xun, li, dui. Cached. */
function as_ic_trigrams(): array {
    static $cache = null;
    if ($cache === null) $cache = require __DIR__ . '/meanings/ic-trigrams.php';
    return $cache;
}

/** One hexagram by King Wen number. */
function as_ic_hexagram(int $n): array {
    $all = as_ic_hexagrams();
    if (!isset($all[$n])) throw new InvalidArgumentException("No hexagram $n");
    return $all[$n];
}

/** One trigram by key. */
function as_ic_trigram(string $key): array {
    $all = as_ic_trigrams();
    if (!isset($all[$key])) throw new InvalidArgumentException("No trigram $key");
    return $all[$key];
}

/** King Wen number for a six-character 0/1 string, bottom line first. */
function as_ic_by_lines(string $lines): int {
    static $index = null;
    if ($index === null) {
        $index = [];
        foreach (as_ic_hexagrams() as $n => $h) $index[$h['lines']] = $n;
    }
    if (!preg_match('/^[01]{6}$/', $lines) || !isset($index[$lines])) {
        throw new InvalidArgumentException('Lines must be six characters of 0 and 1, bottom first');
    }
    return $index[$lines];
}

/**
 * One line value, 6/7/8/9, drawn with random_int.
 *  coins:  three coins, heads = 3 and tails = 2, summed. P(6,7,8,9) = 1/8, 3/8, 3/8, 1/8.
 *  yarrow: one draw from 16 that reproduces the yarrow-stalk odds. P = 1/16, 5/16, 7/16, 3/16.
 */
function as_ic_line_value(string $method): int {
    if ($method === 'coins') {
        return random_int(2, 3) + random_int(2, 3) + random_int(2, 3);
    }
    if ($method === 'yarrow') {
        $r = random_int(1, 16);
        if ($r === 1) return 6;      // 1 in 16
        if ($r <= 6) return 7;       // 5 in 16
        if ($r <= 13) return 8;      // 7 in 16
        return 9;                    // 3 in 16
    }
    throw new InvalidArgumentException("Unknown casting method $method");
}

/** Cast a full reading: six lines, bottom to top. */
function as_ic_cast(string $method = 'coins'): array {
    if (!in_array($method, AS_IC_METHODS, true)) {
        throw new InvalidArgumentException("Unknown casting method $method");
    }
    $values = [];
    for ($i = 0; $i < 6; $i++) $values[] = as_ic_line_value($method);
    return as_ic_from_values($values, $method);
}

/**
 * Build the reading for six given line values (bottom to top), e.g. from a URL.
 * Throws InvalidArgumentException unless there are exactly six values in 6..9.
 */
function as_ic_from_values(array $values, string $method = 'given'): array {
    $values = array_values($values);
    if (count($values) !== 6) throw new InvalidArgumentException('A cast needs six line values');
    $primary = '';
    $relating = '';
    $changing = [];
    foreach ($values as $i => $v) {
        if (is_string($v) && ctype_digit($v)) $v = (int) $v;
        if (!is_int($v) || $v < 6 || $v > 9) {
            throw new InvalidArgumentException('Line values must be 6, 7, 8, or 9');
        }
        $values[$i] = $v;
        $yang = ($v === 7 || $v === 9);
        $primary .= $yang ? '1' : '0';
        if ($v === 6 || $v === 9) {
            $changing[] = $i + 1;
            $relating .= $yang ? '0' : '1';
        } else {
            $relating .= $yang ? '1' : '0';
        }
    }
    $p = as_ic_by_lines($primary);
    $r = $changing ? as_ic_by_lines($relating) : null;
    return [
        'method'         => $method,
        'values'         => $values,
        'primary'        => $p,
        'primary_lines'  => $primary,
        'changing'       => $changing,
        'relating'       => $r,
        'relating_lines' => $changing ? $relating : null,
        'focus'          => as_ic_focus($p, $changing, $r),
    ];
}

/**
 * Which text to emphasize, after Zhu Xi (Yixue Qimeng, 1186):
 *   0 changing: the primary hexagram's Judgment.
 *   1: that changing line of the primary.
 *   2: both changing lines of the primary; the upper one leads.
 *   3: the Judgments of the primary and the relating hexagram; the primary leads.
 *   4: the two unchanging lines, read in the relating hexagram; the lower one leads.
 *   5: the one unchanging line, read in the relating hexagram.
 *   6: the relating hexagram's Judgment; for 1 and 2 the primary's all-lines text.
 *
 * Returns ['rule', 'count', 'summary', 'items' => [['hexagram', 'part'
 * ('judgment'|'line'|'all_lines'), 'line' (int|null), 'primary' (bool),
 * 'label', 'text'], ...]] with the leading item first.
 */
function as_ic_focus(int $primary, array $changing, ?int $relating): array {
    $changing = array_values($changing);
    sort($changing);
    $count = count($changing);
    $unchanging = array_values(array_diff([1, 2, 3, 4, 5, 6], $changing));
    $item = function (int $hex, string $part, ?int $line, bool $lead): array {
        $h = as_ic_hexagram($hex);
        if ($part === 'judgment') {
            $label = "Judgment of {$h['number']}, {$h['name']}";
            $text = $h['judgment'];
        } elseif ($part === 'all_lines') {
            $label = "All lines changing in {$h['number']}, {$h['name']}";
            $text = (string) $h['all_lines'];
        } else {
            $label = 'Line ' . $line . ' of ' . $h['number'] . ', ' . $h['name'];
            $text = $h['line_texts'][$line];
        }
        return ['hexagram' => $hex, 'part' => $part, 'line' => $line, 'primary' => $lead,
                'label' => $label, 'text' => $text];
    };
    switch ($count) {
        case 0:
            $rule = 'judgment';
            $summary = 'No lines are changing, so the Judgment of the hexagram speaks for the whole situation.';
            $items = [$item($primary, 'judgment', null, true)];
            break;
        case 1:
            $rule = 'line';
            $summary = 'One line is changing, so its line text is the heart of the answer.';
            $items = [$item($primary, 'line', $changing[0], true)];
            break;
        case 2:
            $rule = 'lines';
            $summary = 'Two lines are changing. Read both line texts, and let the upper one lead.';
            $items = [$item($primary, 'line', $changing[1], true), $item($primary, 'line', $changing[0], false)];
            break;
        case 3:
            $rule = 'both_judgments';
            $summary = 'Three lines are changing, so the situation is in full transition. Read the Judgments of both hexagrams, with the first one leading.';
            $items = [$item($primary, 'judgment', null, true), $item($relating, 'judgment', null, false)];
            break;
        case 4:
            $rule = 'relating_lines';
            $summary = 'Four lines are changing. Read the two lines that stay still, in the relating hexagram, and let the lower one lead.';
            $items = [$item($relating, 'line', $unchanging[0], true), $item($relating, 'line', $unchanging[1], false)];
            break;
        case 5:
            $rule = 'relating_line';
            $summary = 'Five lines are changing. The one line that stays still, read in the relating hexagram, carries the answer.';
            $items = [$item($relating, 'line', $unchanging[0], true)];
            break;
        default:
            if ($primary === 1 || $primary === 2) {
                $rule = 'all_lines';
                $summary = 'All six lines are changing in a pure hexagram, which has its own text for exactly this case.';
                $items = [$item($primary, 'all_lines', null, true)];
            } else {
                $rule = 'relating_judgment';
                $summary = 'All six lines are changing, so the situation turns into its opposite. The Judgment of the relating hexagram leads.';
                $items = [$item($relating, 'judgment', null, true)];
            }
    }
    return ['rule' => $rule, 'count' => $count, 'summary' => $summary, 'items' => $items];
}

/** Traditional line label: "Nine in the second place", "Six at the top", etc. */
function as_ic_line_label(int $value, int $position): string {
    $kind = ($value === 7 || $value === 9) ? 'Nine' : 'Six';
    if ($position === 1) return "$kind at the beginning";
    if ($position === 6) return "$kind at the top";
    $ord = [2 => 'second', 3 => 'third', 4 => 'fourth', 5 => 'fifth'][$position];
    return "$kind in the $ord place";
}

/**
 * A deterministic "hexagram of the day" for a calendar date (a modern
 * convenience, not a traditional practice). The date is read as given, so the
 * caller picks the time zone. Uniform over 1..64.
 */
function as_ic_daily(DateTimeInterface $date): int {
    $h = hash('sha256', 'as-iching-daily:' . $date->format('Y-m-d'));
    return (int) (hexdec(substr($h, 0, 7)) % 64) + 1;
}
