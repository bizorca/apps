<?php
/**
 * Numerology engine (Western / Pythagorean).
 *
 * Pure functions, `as_nu_` prefix: no database, no output, no globals beyond a
 * static cache for the meaning files in includes/meanings/nu-*.php.
 * Method, sources, and every convention are documented in docs/NUMEROLOGY.md.
 *
 * Contract:
 *   as_nu_reduce(int $n, bool $keepMasters = true): int
 *   as_nu_profile(string $fullBirthName, int $year, int $month, int $day, array $opts = []): array
 *   as_nu_cycles(int $month, int $day, DateTimeInterface $date): array
 *   as_nu_m(string $kind, int $number): string
 *   as_nu_keywords(int $number): array
 *
 * Options for as_nu_profile():
 *   'y' => 'auto' (default) | 'vowel' | 'consonant'   how to treat every Y
 */

const AS_NU_MASTERS = [11, 22, 33];
const AS_NU_KARMIC_DEBT = [13, 14, 16, 19];
const AS_NU_VOWELS = ['A', 'E', 'I', 'O', 'U'];

/* ------------------------------------------------------------------ */
/* Reduction                                                           */
/* ------------------------------------------------------------------ */

/** Sum of the decimal digits of a non-negative integer. */
function as_nu_digit_sum(int $n): int {
    $n = abs($n);
    $s = 0;
    while ($n > 0) {
        $s += $n % 10;
        $n = intdiv($n, 10);
    }
    return $s;
}

/** Is $n one of the master numbers 11, 22, 33? */
function as_nu_is_master(int $n): bool {
    return in_array($n, AS_NU_MASTERS, true);
}

/**
 * Reduce by repeated digit sums to 1-9 (0 stays 0). With $keepMasters,
 * stop at 11, 22, or 33 when the chain reaches one.
 */
function as_nu_reduce(int $n, bool $keepMasters = true): int {
    $n = abs($n);
    while ($n > 9 && !($keepMasters && as_nu_is_master($n))) {
        $n = as_nu_digit_sum($n);
    }
    return $n;
}

/**
 * Every value a reduction passes through, starting with $n itself.
 * as_nu_chain(1985) => [1985, 23, 5]; as_nu_chain(29) => [29, 11].
 */
function as_nu_chain(int $n, bool $keepMasters = true): array {
    $n = abs($n);
    $chain = [$n];
    while ($n > 9 && !($keepMasters && as_nu_is_master($n))) {
        $n = as_nu_digit_sum($n);
        $chain[] = $n;
    }
    return $chain;
}

/** "1985 = 1+9+8+5 = 23 = 2+3 = 5" style text for a reduction chain. */
function as_nu_chain_text(int $n, bool $keepMasters = true): string {
    $chain = as_nu_chain($n, $keepMasters);
    $parts = [(string)$chain[0]];
    for ($i = 1; $i < count($chain); $i++) {
        $parts[] = implode('+', str_split((string)$chain[$i - 1]));
        $parts[] = (string)$chain[$i];
    }
    $text = implode(' = ', $parts);
    $last = end($chain);
    if ($keepMasters && as_nu_is_master($last)) {
        $text .= ' (master number, kept)';
    }
    return $text;
}

/** First karmic debt number (13, 14, 16, 19) in a chain, or null. */
function as_nu_debt_in_chain(array $chain): ?int {
    foreach ($chain as $v) {
        if (in_array($v, AS_NU_KARMIC_DEBT, true)) return $v;
    }
    return null;
}

/** Build the standard result block for one core number. */
function as_nu_block(int $value, string $steps, ?int $debt = null, array $extra = []): array {
    return array_merge([
        'value'       => $value,
        'master'      => as_nu_is_master($value),
        'single'      => as_nu_reduce($value, false),
        'steps'       => $steps,
        'karmic_debt' => $debt,
    ], $extra);
}

/* ------------------------------------------------------------------ */
/* Names and letters                                                   */
/* ------------------------------------------------------------------ */

/** Pythagorean value of an A-Z letter: A=1 ... I=9, J=1 ... R=9, S=1 ... Z=8. */
function as_nu_letter_value(string $letter): int {
    $o = ord(strtoupper($letter)) - 65;
    if ($o < 0 || $o > 25) return 0;
    return ($o % 9) + 1;
}

/**
 * Fold a name to plain A-Z words. Accents are stripped (é -> E), a few
 * letters are expanded (ß -> SS, Æ -> AE, Œ -> OE), apostrophes are dropped
 * so "O'Brien" stays one word, and anything else that is not a letter splits
 * words (spaces, hyphens, periods). Returns a list of uppercase words.
 */
function as_nu_name_words(string $name): array {
    $map = [
        'ß' => 'ss', 'ẞ' => 'SS', 'æ' => 'ae', 'Æ' => 'AE', 'œ' => 'oe', 'Œ' => 'OE',
        'ø' => 'o', 'Ø' => 'O', 'ł' => 'l', 'Ł' => 'L', 'đ' => 'd', 'Đ' => 'D',
        'ð' => 'd', 'Ð' => 'D', 'þ' => 'th', 'Þ' => 'TH', 'ı' => 'i',
    ];
    $s = strtr($name, $map);
    if (class_exists('Normalizer')) {
        $n = Normalizer::normalize($s, Normalizer::FORM_D);
        if ($n !== false) $s = $n;
        $s = preg_replace('/\p{Mn}+/u', '', $s) ?? $s;
    } else {
        // Fallback when intl is missing: transliterate, then drop leftovers.
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($t !== false) $s = $t;
    }
    $s = str_replace(["'", '’', '‘', '`', '´'], '', $s);
    $s = strtoupper($s);
    $words = preg_split('/[^A-Z]+/', $s, -1, PREG_SPLIT_NO_EMPTY);
    return $words ?: [];
}

/**
 * Is the Y at position $i of $word a vowel? Three-rule heuristic (see docs):
 *   1. A Y that starts a word and is followed by a vowel is a consonant
 *      (Yolanda, Yusuf). A starting Y before a consonant is a vowel (Yvonne).
 *   2. A Y right after A, E, I, O, or U is a consonant; the vowel before it
 *      carries the sound (Kay, Joy, Raymond, Audrey, Maya).
 *   3. Every other Y is a vowel (Lynn, Bryan, Ryan, Mary, Sydney's first Y).
 * Spelling cannot settle every case (Kenya reads as a vowel here), so callers
 * can force every Y with the 'y' option of as_nu_profile().
 */
function as_nu_y_is_vowel(string $word, int $i): bool {
    $prev = $i > 0 ? $word[$i - 1] : '';
    $next = $i + 1 < strlen($word) ? $word[$i + 1] : '';
    $prevVowel = $prev !== '' && in_array($prev, AS_NU_VOWELS, true);
    $nextVowel = $next !== '' && in_array($next, AS_NU_VOWELS, true);
    if ($i === 0) return !$nextVowel;      // Yolanda: consonant; Yvonne: vowel
    if ($prevVowel) return false;          // Kay, Joy, Maya, Raymond
    return true;                            // Lynn, Bryan, Ryan, Mary, Sydney
}

/** Classify each letter of a word: list of [letter, value, isVowel]. */
function as_nu_classify(string $word, string $yMode = 'auto'): array {
    $out = [];
    $len = strlen($word);
    for ($i = 0; $i < $len; $i++) {
        $ch = $word[$i];
        if ($ch === 'Y') {
            $v = match ($yMode) {
                'vowel'     => true,
                'consonant' => false,
                default     => as_nu_y_is_vowel($word, $i),
            };
        } else {
            $v = in_array($ch, AS_NU_VOWELS, true);
        }
        $out[] = [$ch, as_nu_letter_value($ch), $v];
    }
    return $out;
}

/**
 * One name number (Expression, Soul Urge, or Personality). Each word is summed
 * and reduced on its own (masters kept), then the word totals are summed and
 * reduced again (masters kept). $filter: 'all' | 'vowels' | 'consonants'.
 */
function as_nu_name_number(array $words, string $filter, string $yMode): ?array {
    $wordTotals = [];
    $lines = [];
    foreach ($words as $w) {
        $sum = 0;
        $letters = [];
        foreach (as_nu_classify($w, $yMode) as [$ch, $val, $isVowel]) {
            if ($filter === 'vowels' && !$isVowel) continue;
            if ($filter === 'consonants' && $isVowel) continue;
            $sum += $val;
            $letters[] = "$ch=$val";
        }
        if (!$letters) continue;
        $red = as_nu_reduce($sum);
        $wordTotals[] = $red;
        $lines[] = $w . ': ' . implode(' ', $letters) . ' -> ' . as_nu_chain_text($sum);
    }
    if (!$wordTotals) return null;
    $total = array_sum($wordTotals);
    $chain = as_nu_chain($total);
    $value = end($chain);
    $steps = implode('; ', $lines) . '; total ' . implode(' + ', $wordTotals)
        . ' = ' . as_nu_chain_text($total);
    return as_nu_block($value, $steps, as_nu_debt_in_chain($chain));
}

/* ------------------------------------------------------------------ */
/* Profile                                                             */
/* ------------------------------------------------------------------ */

/**
 * Full numerology profile. Name-based entries are null when the name has no
 * letters. Throws InvalidArgumentException on an impossible date.
 */
function as_nu_profile(string $fullBirthName, int $year, int $month, int $day, array $opts = []): array {
    if ($year < 1 || !checkdate($month, $day, $year)) {
        throw new InvalidArgumentException("Invalid birth date $year-$month-$day");
    }
    $yMode = $opts['y'] ?? 'auto';
    if (!in_array($yMode, ['auto', 'vowel', 'consonant'], true)) $yMode = 'auto';

    // Life Path: month, day, and year reduced separately (masters kept), then summed.
    $m = as_nu_reduce($month);
    $d = as_nu_reduce($day);
    $y = as_nu_reduce(as_nu_digit_sum($year));
    $lpTotal = $m + $d + $y;
    $lpChain = as_nu_chain($lpTotal);
    $lp = end($lpChain);
    $lpSteps = 'Month ' . as_nu_chain_text($month)
        . '; Day ' . as_nu_chain_text($day)
        . '; Year ' . as_nu_chain_text($year)
        . "; $m + $d + $y = " . as_nu_chain_text($lpTotal);
    $lifePath = as_nu_block($lp, $lpSteps, as_nu_debt_in_chain($lpChain));

    // Birthday: the day itself (1-31), with its reduction for reference.
    $birthday = as_nu_block($day, 'Day ' . as_nu_chain_text($day),
        in_array($day, AS_NU_KARMIC_DEBT, true) ? $day : null,
        ['reduced' => as_nu_reduce($day)]);
    $birthday['master'] = in_array($day, [11, 22], true);

    $words = as_nu_name_words($fullBirthName);
    $expression  = as_nu_name_number($words, 'all', $yMode);
    $soulUrge    = as_nu_name_number($words, 'vowels', $yMode);
    $personality = as_nu_name_number($words, 'consonants', $yMode);

    $maturity = null;
    if ($expression) {
        $mt = $lp + $expression['value'];
        $mChain = as_nu_chain($mt);
        $maturity = as_nu_block(end($mChain),
            "Life Path $lp + Expression {$expression['value']} = " . as_nu_chain_text($mt),
            as_nu_debt_in_chain($mChain));
    }

    // Letter counts by value, for Karmic Lessons and Hidden Passion.
    $counts = array_fill(1, 9, 0);
    foreach ($words as $w) {
        foreach (str_split($w) as $ch) $counts[as_nu_letter_value($ch)]++;
    }
    $lessons = [];
    $passion = [];
    if ($words) {
        foreach ($counts as $n => $c) if ($c === 0) $lessons[] = $n;
        $max = max($counts);
        foreach ($counts as $n => $c) if ($c === $max) $passion[] = $n;
    }

    // Pinnacles and Challenges: month, day, and year fully reduced (1-9).
    $ms = as_nu_reduce($month, false);
    $ds = as_nu_reduce($day, false);
    $ys = as_nu_reduce($year, false);
    $lpSingle = as_nu_reduce($lp, false);
    $end1 = 36 - $lpSingle;
    $ages = [[0, $end1], [$end1 + 1, $end1 + 9], [$end1 + 10, $end1 + 18], [$end1 + 19, null]];

    $p1 = as_nu_reduce($ms + $ds);
    $p2 = as_nu_reduce($ds + $ys);
    $p3 = as_nu_reduce($p1 + $p2);
    $p4 = as_nu_reduce($ms + $ys);
    $c1 = abs($ms - $ds);
    $c2 = abs($ds - $ys);
    $c3 = abs($c1 - $c2);
    $c4 = abs($ms - $ys);
    $pin = [$p1, $p2, $p3, $p4];
    $chal = [$c1, $c2, $c3, $c4];
    $pinSteps = ["$ms + $ds", "$ds + $ys", "$p1 + $p2", "$ms + $ys"];
    $chalSteps = ["|$ms - $ds|", "|$ds - $ys|", "|$c1 - $c2|", "|$ms - $ys|"];
    $pinnacles = [];
    $challenges = [];
    for ($i = 0; $i < 4; $i++) {
        $pinnacles[] = ['value' => $pin[$i], 'from_age' => $ages[$i][0], 'to_age' => $ages[$i][1],
            'steps' => $pinSteps[$i] . ' = ' . $pin[$i]];
        $challenges[] = ['value' => $chal[$i], 'from_age' => $ages[$i][0], 'to_age' => $ages[$i][1],
            'steps' => $chalSteps[$i] . ' = ' . $chal[$i]];
    }

    return [
        'name_used'      => implode(' ', $words),
        'y_mode'         => $yMode,
        'life_path'      => $lifePath,
        'expression'     => $expression,
        'soul_urge'      => $soulUrge,
        'personality'    => $personality,
        'birthday'       => $birthday,
        'maturity'       => $maturity,
        'karmic_lessons' => $lessons,
        'hidden_passion' => $passion,
        'pinnacles'      => $pinnacles,
        'challenges'     => $challenges,
    ];
}

/* ------------------------------------------------------------------ */
/* Cycles                                                              */
/* ------------------------------------------------------------------ */

/**
 * Personal and Universal cycles for a calendar date. The Personal Year runs
 * January 1 to December 31 (calendar convention, see docs). Personal Year and
 * Universal Year keep 11 and 22; months and days reduce to 1-9.
 */
function as_nu_cycles(int $month, int $day, DateTimeInterface $date): array {
    if (!checkdate($month, $day, 2000)) {
        throw new InvalidArgumentException("Invalid birth month/day $month-$day");
    }
    $cy = (int)$date->format('Y');
    $cm = (int)$date->format('n');
    $cd = (int)$date->format('j');

    $uy = as_nu_reduce(as_nu_digit_sum($cy));               // 2026 -> 10 -> 1
    $uySingle = as_nu_reduce($uy, false);
    $um = as_nu_reduce($uySingle + $cm, false);
    $ud = as_nu_reduce($um + $cd, false);

    $py = as_nu_reduce(as_nu_reduce($month, false) + as_nu_reduce($day, false) + as_nu_reduce($cy, false));
    $pySingle = as_nu_reduce($py, false);
    $pm = as_nu_reduce($pySingle + $cm, false);
    $pd = as_nu_reduce($pm + $cd, false);

    return [
        'personal_year'   => $py,
        'personal_month'  => $pm,
        'personal_day'    => $pd,
        'universal_year'  => $uy,
        'universal_month' => $um,
        'universal_day'   => $ud,
    ];
}

/* ------------------------------------------------------------------ */
/* Meanings and keywords                                               */
/* ------------------------------------------------------------------ */

/** Which meaning file holds each kind. */
const AS_NU_KIND_FILES = [
    'life_path' => 'nu-core', 'expression' => 'nu-core', 'soul_urge' => 'nu-core',
    'personality' => 'nu-traits', 'birthday' => 'nu-traits', 'maturity' => 'nu-traits',
    'karmic_debt' => 'nu-traits', 'karmic_lesson' => 'nu-traits', 'hidden_passion' => 'nu-traits',
    'personal_year' => 'nu-cycles', 'personal_month' => 'nu-cycles', 'personal_day' => 'nu-cycles',
    'universal_year' => 'nu-cycles', 'universal_month' => 'nu-cycles', 'universal_day' => 'nu-cycles',
    'pinnacle' => 'nu-cycles', 'challenge' => 'nu-cycles',
];

/** Load (and cache) a nu-*.php meaning file. */
function as_nu_data(string $file): array {
    static $cache = [];
    if (!isset($cache[$file])) {
        $path = __DIR__ . '/meanings/' . $file . '.php';
        $data = is_file($path) ? require $path : [];
        $cache[$file] = is_array($data) ? $data : [];
    }
    return $cache[$file];
}

/**
 * Meaning text for a number of a given kind. A master number with no entry of
 * its own for that kind falls back to its reduced digit (11 -> 2). Returns ''
 * for an unknown kind or number.
 */
function as_nu_m(string $kind, int $number): string {
    $file = AS_NU_KIND_FILES[$kind] ?? null;
    if ($file === null) return '';
    $table = as_nu_data($file)[$kind] ?? [];
    if (isset($table[$number])) return $table[$number];
    if ($kind !== 'birthday' && $number > 9) {
        $r = as_nu_reduce($number, false);
        if (isset($table[$r])) return $table[$r];
    }
    return '';
}

/** Short keyword list for a number (1-9, 11, 22, 33; others reduce). */
function as_nu_keywords(int $number): array {
    $kw = as_nu_data('nu-keywords');
    if (isset($kw[$number])) return $kw[$number];
    return $kw[as_nu_reduce($number, false)] ?? [];
}
