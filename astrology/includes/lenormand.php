<?php
/**
 * Lenormand: spreads, drawing, the reading URL format, pair text, Grand
 * Tableau geometry, card rendering, saving, and claims.
 *
 * A drawn reading lives in its URL, so drawing needs no account and no session:
 *
 *   lenormand-reading.php?s=line3&c=1,27,31&q=Will+I+hear+back
 *   lenormand-reading.php?s=gt&c=<36 numbers>&g=29
 *
 * s is a key of as_ln_spreads(), c is one card number (1-36) per position in
 * order, g is the significator for the Grand Tableau (28 Man or 29 Woman),
 * q is the optional question. Saving needs an account; an anonymous save waits
 * in $_SESSION['as_pending_lenormand'] until auth-return.php claims it
 * (claimPendingLenormand()).
 *
 * Content (cards, classic pairs) is in lenormand-data.php; the method is in
 * docs/LENORMAND.md.
 */

require_once __DIR__ . '/lenormand-data.php';

const AS_LN_QUESTION_MAX = 500;
const AS_LN_NOTE_MAX     = 5000;
const AS_LN_MAN          = 28;
const AS_LN_WOMAN        = 29;

/* ──────────────────────────────────────────────────────────── spreads ───── */

function as_ln_spreads(): array {
    return [
        'line3' => [
            'name' => 'Three-card line', 'count' => 3, 'cols' => 3,
            'blurb' => 'A short sentence: the first card is the subject, the next two tell you what happens to it.',
            'positions' => ['The subject', 'The heart of it', 'Where it leads'],
        ],
        'line5' => [
            'name' => 'Five-card line', 'count' => 5, 'cols' => 5,
            'blurb' => 'The middle card is the theme. The two to its left are what led here; the two to its right, what comes next.',
            'positions' => ['Behind it', 'Just behind', 'The theme', 'Just ahead', 'Further ahead'],
        ],
        'box9' => [
            'name' => 'Nine-card box', 'count' => 9, 'cols' => 3,
            'blurb' => 'A 3x3 square around one central card: what is on your mind, what is happening, and what lies underneath.',
            'positions' => [
                'Past, on your mind', 'Present, on your mind', 'Future, on your mind',
                'Past', 'The heart of the matter', 'Future',
                'Past, underneath', 'Present, underneath', 'Future, underneath',
            ],
        ],
        'gt' => [
            'name' => 'Grand Tableau', 'count' => 36, 'cols' => 8,
            'blurb' => 'All 36 cards in four rows of eight and a last row of four, read around your significator. Hechtel\'s own layout from 1799.',
            'positions' => [],
        ],
    ];
}

/* ──────────────────────────────────────────────────────────── drawing ───── */

/** Shuffle the 36 cards server-side (Fisher-Yates with random_int) and deal one per position. */
function as_ln_draw(string $spread): array {
    $count = as_ln_spreads()[$spread]['count'];
    $nums = range(1, 36);
    for ($i = 35; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$nums[$i], $nums[$j]] = [$nums[$j], $nums[$i]];
    }
    return array_slice($nums, 0, $count);
}

/** Trim a question or note, drop control characters (keeping newlines in notes), and cap its length. */
function as_ln_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = str_replace("\r\n", "\n", $text);
    $text = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $text);
    return mb_substr(trim($text), 0, $max);
}

function as_ln_encode(array $cards): string {
    return implode(',', array_map('intval', $cards));
}

/**
 * Parse and validate a spread key and card list. Returns null for an unknown
 * spread, a number outside 1-36, a duplicate, or the wrong number of cards.
 *
 * @return list<int>|null
 */
function as_ln_decode(string $spread, string $c): ?array {
    $spreads = as_ln_spreads();
    if (!isset($spreads[$spread])) return null;
    $parts = $c === '' ? [] : explode(',', $c);
    if (count($parts) !== $spreads[$spread]['count']) return null;
    $cards = [];
    foreach ($parts as $p) {
        if (!preg_match('/^[1-9][0-9]?$/', $p)) return null;
        $n = (int) $p;
        if ($n > 36 || isset($cards[$n])) return null;
        $cards[$n] = true;
    }
    return array_map('intval', $parts);
}

/** 28 or 29; anything else falls back to $default. */
function as_ln_sig($g, int $default = AS_LN_WOMAN): int {
    $g = (int) $g;
    return in_array($g, [AS_LN_MAN, AS_LN_WOMAN], true) ? $g : $default;
}

/** Shareable URL (path only) of an unsaved reading. */
function as_ln_reading_url(string $spread, array $cards, string $question = '', ?int $sig = null): string {
    $q = ['s' => $spread, 'c' => as_ln_encode($cards)];
    if ($spread === 'gt') $q['g'] = $sig ?? AS_LN_WOMAN;
    if ($question !== '') $q['q'] = $question;
    return url('/lenormand-reading.php') . '?' . str_replace('%2C', ',', http_build_query($q, '', '&', PHP_QUERY_RFC3986));
}

function as_ln_card_url(int $n): string {
    return url('/lenormand-card.php') . '?c=' . $n;
}

/* ──────────────────────────────────────────────────────────────── pairs ───── */

/**
 * What two cards say together. The first card is the subject and the second
 * describes it (the traditional rule), so A-B and B-A differ. Classic pairs
 * have hand-written text; the rest are built from the cards' phrases.
 *
 * @return array{text:string, classic:bool}
 */
function as_ln_pair(int $a, int $b): array {
    $classic = as_ln_classic_pairs();
    if (isset($classic["$a-$b"])) return ['text' => $classic["$a-$b"], 'classic' => true];
    $deck = as_ln_deck();
    return ['text' => ucfirst($deck[$a]['noun']) . ', ' . $deck[$b]['mod'] . '.', 'classic' => false];
}

/**
 * The later-convention yes/no lean of a set of cards: the sum of their tones.
 * Hechtel's game and the 1846 sheet sort the cards into lucky and unlucky; the
 * yes/no use of that sorting is later practice.
 */
function as_ln_lean(array $cards): string {
    $deck = as_ln_deck();
    $sum = 0;
    foreach ($cards as $n) $sum += $deck[$n]['tone'];
    if ($sum >= 2) return 'yes';
    if ($sum <= -2) return 'no';
    return 'unclear';
}

/* ──────────────────────────────────────────────────────── grand tableau ───── */

/*
 * The Grand Tableau follows the early instruction sheet as printed in The
 * Evening World, 19 October 1903 (art-src/lenormand-sheet/), with Phillippi's
 * worked sample reading as the test case (bin/test-lenormand.php):
 *
 * - Right and left are the significator's own. The figure faces the reader,
 *   so a card on the reader's left of it is on ITS right (the sample puts the
 *   Man, one column to the reader's left of the Lady, "at your right").
 * - Above means the rows above the significator ("overshadow you"); the card
 *   directly above is "above your head". Below means the rows below; the card
 *   directly below is "at your feet".
 * - Distance weights a row step as 1.5 column steps (docs/LENORMAND.md says
 *   why): kept in half-steps, a column step counts 2 and a row step 3.
 *   Touching = very near; up to 6 half-steps (3 columns, or 2 rows) = near;
 *   9 or more (3 rows, or 5 columns) = very far; in between = far.
 * - "Surrounded by" a card means that card is among the up-to-eight cards
 *   touching it.
 *
 * Houses, knighting, and the cards of fate are later convention, not from the
 * sheet, and the page labels them so.
 */

const AS_LN_GT_NEAR     = 6; // half-steps: 3 columns, or 2 rows
const AS_LN_GT_VERY_FAR = 9; // half-steps: 3 rows, or 5 columns
const AS_LN_CLOUDS      = 6;

/** Row and column of tableau position $i (0-35): four rows of eight, then four cards under the middle. */
function as_ln_gt_rc(int $i): array {
    return $i < 32 ? [intdiv($i, 8), $i % 8] : [4, $i - 32 + 2];
}

/** Position (0-35) at a row and column, or null if no card lies there. */
function as_ln_gt_at(int $r, int $c): ?int {
    if ($r >= 0 && $r < 4 && $c >= 0 && $c < 8) return $r * 8 + $c;
    if ($r === 4 && $c >= 2 && $c <= 5) return 32 + $c - 2;
    return null;
}

/** Weighted distance in half-steps: each column counts 2, each row 3. $dr, $dc are card minus significator. */
function as_ln_gt_distance(int $dr, int $dc): int {
    return max(2 * abs($dc), 3 * abs($dr));
}

/** 'self', 'very near' (touching), 'near', 'far', or 'very far'. */
function as_ln_gt_band(int $dr, int $dc): string {
    $d = as_ln_gt_distance($dr, $dc);
    if ($d === 0) return 'self';
    if (max(abs($dr), abs($dc)) === 1) return 'very near';
    if ($d <= AS_LN_GT_NEAR) return 'near';
    return $d < AS_LN_GT_VERY_FAR ? 'far' : 'very far';
}

function as_ln_gt_is_near(string $band): bool { return $band === 'very near' || $band === 'near'; }
function as_ln_gt_is_far(string $band): bool { return $band === 'far' || $band === 'very far'; }

/**
 * The significator's side of a card: a smaller column (the reader's left) is
 * the significator's right. 'right', 'left', or 'centre' (same column).
 */
function as_ln_gt_side(int $dc): string {
    return $dc < 0 ? 'right' : ($dc > 0 ? 'left' : 'centre');
}

/** Label for a card touching the significator, in the sheet's own words where it has them. */
function as_ln_gt_touch_label(int $dr, int $dc): string {
    if ($dr === -1 && $dc === 0) return 'above your head';
    if ($dr === 1 && $dc === 0) return 'at your feet';
    $side = 'your ' . as_ln_gt_side($dc);
    if ($dr === 0) return 'at ' . $side;
    return ($dr < 0 ? 'above' : 'below') . ', on ' . $side;
}

/** Positions touching position $p (up to eight). */
function as_ln_gt_neighbors(int $p): array {
    [$r, $c] = as_ln_gt_rc($p);
    $out = [];
    for ($dr = -1; $dr <= 1; $dr++) for ($dc = -1; $dc <= 1; $dc++) {
        if ($dr === 0 && $dc === 0) continue;
        $q = as_ln_gt_at($r + $dr, $c + $dc);
        if ($q !== null) $out[] = $q;
    }
    sort($out);
    return $out;
}

/**
 * Everything the Grand Tableau page needs about the significator: where it
 * lies, the cards touching it, each card's distance band, zone (above, level,
 * below), side, and the sheet's special spots, plus the later-convention
 * houses, knight's moves, and cards of fate.
 *
 * @param list<int> $cards 36 card numbers, position order
 */
function as_ln_gt_analysis(array $cards, int $sig): array {
    $pos = array_search($sig, $cards, true);
    [$r, $c] = as_ln_gt_rc($pos);
    $touch = [];
    foreach (as_ln_gt_neighbors($pos) as $p) {
        [$rp, $cp] = as_ln_gt_rc($p);
        $touch[$p] = as_ln_gt_touch_label($rp - $r, $cp - $c);
    }
    $knight = [];
    foreach ([[-2, -1], [-2, 1], [-1, -2], [-1, 2], [1, -2], [1, 2], [2, -1], [2, 1]] as [$dr, $dc]) {
        $p = as_ln_gt_at($r + $dr, $c + $dc);
        if ($p !== null) $knight[] = $p;
    }
    sort($knight);
    $row = $col = $dist = $band = $zone = $side = $spot = [];
    $head = $feet = null;
    foreach ($cards as $i => $n) {
        [$ri, $ci] = as_ln_gt_rc($i);
        $dr = $ri - $r; $dc = $ci - $c;
        if ($i !== $pos && $ri === $r) $row[] = $i;
        if ($i !== $pos && $ci === $c) $col[] = $i;
        $dist[$i] = as_ln_gt_distance($dr, $dc);
        $band[$i] = as_ln_gt_band($dr, $dc);
        $zone[$i] = $dr < 0 ? 'above' : ($dr > 0 ? 'below' : 'level');
        $side[$i] = as_ln_gt_side($dc);
        $spot[$i] = null;
        if ($dc === 0 && $dr === -1) { $spot[$i] = 'head'; $head = $i; }
        if ($dc === 0 && $dr === 1) { $spot[$i] = 'feet'; $feet = $i; }
        if ($dr === 0 && abs($dc) === 1) $spot[$i] = 'side';
    }
    return [
        'pos' => $pos, 'row' => $r, 'col' => $c,
        'house' => $pos + 1,
        'row_cards' => $row, 'col_cards' => $col,
        'touching' => $touch, 'knight' => $knight,
        'dist' => $dist, 'band' => $band, 'zone' => $zone, 'side' => $side, 'spot' => $spot,
        'head' => $head, 'feet' => $feet,
        'fate' => [32, 33, 34, 35],
    ];
}

/** Where a card lies from the significator, in words: "near, in the rows above you, on your right". */
function as_ln_gt_where(array $an, int $i): string {
    if ($i === $an['pos']) return 'you';
    if (isset($an['touching'][$i])) return 'very near, ' . $an['touching'][$i];
    $parts = [$an['band'][$i]];
    if ($an['zone'][$i] === 'above') $parts[] = 'in the rows above you';
    if ($an['zone'][$i] === 'below') $parts[] = 'in the rows below you';
    if ($an['zone'][$i] === 'level') $parts[] = 'on your row';
    if ($an['side'][$i] === 'centre') $parts[] = $an['zone'][$i] === 'above' ? 'straight above you' : 'straight below you';
    else $parts[] = 'on your ' . $an['side'][$i];
    return implode(', ', $parts);
}

/**
 * Which of the sheet's conditions applies to the card at position $p, worked
 * out from the layout. Returns ['clause' => key, 'text' => plain English,
 * 'computed' => false when the condition cannot be read from the layout (the
 * Clouds' light or dark side is in the art, the Book's "position" is not
 * defined, several Trees "together" is not defined)], or null for the
 * significator and the other figure.
 *
 * "Surrounded by clouds" = the Clouds touch it. "Surrounded by unlucky cards"
 * = more unlucky than lucky cards touch it ('tone', the sheet's own lucky and
 * unlucky sorting), and "lucky cards surround it" the reverse.
 */
function as_ln_gt_sheet_note(array $cards, array $an, int $p): ?array {
    $deck = as_ln_deck();
    $n = $cards[$p];
    if ($p === $an['pos'] || $n === AS_LN_MAN || $n === AS_LN_WOMAN) return null;
    $band = $an['band'][$p];
    $near = as_ln_gt_is_near($band);
    $far = as_ln_gt_is_far($band);
    $around = array_map(fn($q) => $cards[$q], as_ln_gt_neighbors($p));
    $clouds = in_array(AS_LN_CLOUDS, $around, true);
    $tones = array_map(fn($m) => $deck[$m]['tone'], $around);
    $unlucky = count(array_filter($tones, fn($t) => $t < 0));
    $lucky = count(array_filter($tones, fn($t) => $t > 0));
    $cloudsPos = array_search(AS_LN_CLOUDS, $cards, true);
    $cloudsNearYou = as_ln_gt_is_near($an['band'][$cloudsPos]);
    $r = fn(string $clause, string $text, bool $computed = true) => ['clause' => $clause, 'text' => $text, 'computed' => $computed];

    switch ($n) {
        case 1:
            return $unlucky > $lucky
                ? $r('surrounded unlucky', 'Unlucky cards surround it, so the sheet\'s good news does not hold.')
                : $r('good news', 'Unlucky cards don\'t surround it: good news, from home or from abroad, but some time later.');
        case 2:
            if ($clouds) return $near
                ? $r('clouds near', 'The Clouds surround it, but it lies near you: pain, but short, and it soon turns out well.')
                : $r('clouds', 'The Clouds surround it: great pain.');
            return $r('good news', 'No clouds surround it: good news.');
        case 3:
            return $near
                ? $r('near', 'Great wealth through trade or inheritance, and lying near you, a journey soon.')
                : $r('not near', 'Great wealth through trade or inheritance. It isn\'t near you, so no early journey.');
        case 4:
            [$hr, $hc] = as_ln_gt_rc($p);
            return ($an['zone'][$p] === 'below' && $hc >= 2 && $hc <= 5)
                ? $r('centre under', 'It lies in the centre, under you: beware of the people around you.')
                : $r('success', 'Success and prosperity in everything you undertake; even if the present is unpleasant, the future is bright.');
        case 5:
            return $far
                ? $r('far', 'Far from you: good health.')
                : $r('near', 'It lies near you, and the sheet only speaks of the Tree far away. (Several Trees together means every reasonable wish comes true.)');
        case 6:
            return $r('side', 'The sheet reads the Clouds by which side faces you: light side toward you, a lucky sign; dark side toward you, something unpleasant soon. That depends on the art, so look at the card.', false);
        case 7:
            return $r($band, 'Misfortune, deceit, infidelity, and sorrow, worse the nearer it lies. It lies ' . $band . '.');
        case 8:
            return $band === 'very near'
                ? $r('very near', 'Very near you: dangerous illness, death, or the total loss of your fortune.')
                : $r('farther', 'It lies ' . $band . ', not very near, so it is less dangerous.');
        case 10:
            return $lucky > $unlucky
                ? $r('lucky around', 'Lucky cards surround it, so the great danger is avoided.')
                : $r('danger', 'Great danger, and lucky cards don\'t surround it.');
        case 12:
            return $far
                ? $r('far', 'Far from you: a pleasant journey that goes well.')
                : $r('near', 'Hardships to overcome, but short ones.');
        case 14:
            return $near
                ? $r('near', 'Near you: distrust the people you deal with; some are trying to deceive you.')
                : $r('far', 'Far away: nothing to fear.');
        case 16:
            return $clouds
                ? $r('clouds', 'The Clouds touch it: a long run of mishaps.')
                : $r('good luck', 'No clouds near it: good luck in everything you undertake.');
        case 17:
            return $r($band, 'A change of home, sooner the nearer the Stork lies. It lies ' . $band . '.');
        case 18:
            if ($near) return $r('near', 'Near you: your friends are faithful and sincere.');
            if ($band === 'very far' && $clouds) return $r('very far clouds', 'Very far from you and surrounded by clouds: be careful about trusting people who call themselves your friends.');
            return $r('neither', 'It lies ' . $band . ($band === 'very far' ? ' but without clouds' : '') . ', so neither of the sheet\'s readings applies.');
        case 19:
            return $clouds
                ? $r('clouds', 'The Clouds surround it: illness, and depending on the other cards, even death.')
                : $r('old age', 'No clouds surround it: the hope of a happy old age.');
        case 20:
            if ($band === 'very near') return $r('very near', 'Very near you: a close friendship forms.');
            if ($far) return $r('far', 'Far from you: a warning of false friends.');
            return $r('company', 'You will visit very respectable company.');
        case 21:
            return $near
                ? $r('near', 'Near you: a warning against a powerful enemy.')
                : $r('far', 'Far away: you can count on powerful friends.');
        case 22:
            if ($clouds) return $r('clouds', 'The Clouds surround it: disaster.');
            return $far
                ? $r('far', 'No clouds and far from you: you will find a way to avoid the danger that threatens.')
                : $r('neither', 'No clouds, but it lies near you, so neither of the sheet\'s readings applies.');
        case 23:
            return $near
                ? $r('near', 'Theft or loss, and lying near you, what was lost comes back.')
                : $r('far', 'Theft or loss, and lying far away, the loss is permanent.');
        case 25:
            if ($an['side'][$p] === 'right') return $r('right', 'On your right: a rich and happy marriage.');
            if ($an['side'][$p] === 'left' && $far) return $r('left far', 'On your left and far away: a falling-out with the one you love, a marriage called off.');
            return $r('neither', $an['side'][$p] === 'left'
                ? 'On your left but near, so neither of the sheet\'s readings applies.'
                : 'Straight above or below you, neither right nor left, so neither of the sheet\'s readings applies.');
        case 26:
            return $r('position', 'You are about to discover a secret, and the sheet says its position shows how, without saying what each position means. Go carefully. It lies ' . as_ln_gt_where($an, $p) . '.', false);
        case 27:
            if ($cloudsNearYou) return $r('clouds near you', 'The Clouds lie near you: if their dark side is toward you, expect much grief. (The side is in the art; look at the card.)');
            if (!$clouds) return $r('luck', 'No clouds near it: luck, through good news from far away.');
            return $r('neither', 'The Clouds touch the Letter but are not near you, so neither of the sheet\'s readings applies.');
        case 30:
            $bits = [];
            if ($clouds) $bits[] = 'the Clouds surround it: sorrow in the family';
            if ($an['zone'][$p] === 'above') $bits[] = 'it lies above you: you are virtuous';
            if ($an['zone'][$p] === 'below') $bits[] = 'it lies below you: your morals are in doubt';
            if (!$bits) $bits[] = 'a happy life (it lies on your row, neither above nor below you)';
            $clause = $an['zone'][$p] . ($clouds ? ' clouds' : '');
            return $r($clause, ucfirst(implode('; ', $bits)) . '.');
        case 31:
            return $near
                ? $r('near', 'Near you: happiness and pleasure.')
                : $r('far', 'Far away: misfortune and sorrow.');
        case 32:
            if ($an['spot'][$p] === 'side') return $r('side', 'At your side: great honors, fortune, and fame.');
            if ($far) return $r('far', 'Far away: grief and misery.');
            return $r('neither', 'Near, but not at your side, so neither of the sheet\'s readings applies.');
        case 33:
            return $near
                ? $r('near', 'Near you: a wish or a plan certainly succeeds.')
                : $r('far', 'Far away: the opposite, a wish or plan that fails.');
        case 34:
            return $near
                ? $r('near', 'Near you: a large fortune from ventures at sea, and a run of successful undertakings.')
                : $r('far', 'Far away: any speculation fails, however well planned.');
        case 35:
            return $far
                ? $r('far', 'Far away: bitter disappointment in your ideas, and fickleness in love.')
                : $r('near', 'Success in a venture at sea, an advantage in trade, and true love.');
        case 36:
            return $band === 'very near'
                ? $r('very near', 'Always a bad sign, but very near you: the misfortune won\'t last long.')
                : $r('bad', 'Always a bad sign.');
        default: // 9, 11, 13, 15, 24: no positional condition on the sheet
            return $r('plain', $deck[$n]['sheet']);
    }
}

/* ─────────────────────────────────────────────────────────── rendering ───── */

/** Where the public files are: astrology/public in the repo, public_html/astrology on the server. */
function as_ln_public_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    foreach ([AS_ROOT . '/public', dirname(AS_ROOT, 2) . '/public_html/astrology'] as $d) {
        if (is_file($d . '/_bootstrap.php')) return $dir = $d;
    }
    return $dir = AS_ROOT . '/public';
}

function as_ln_image_file(int $n): string {
    return $n === 0 ? 'back.webp' : sprintf('%02d-%s.webp', $n, as_ln_deck()[$n]['slug']);
}

function as_ln_has_image(int $n): bool {
    return is_file(as_ln_public_dir() . '/img/lenormand/' . as_ln_image_file($n));
}

/** Suit glyphs in text presentation (never emoji). */
function as_ln_glyph(string $suit): string {
    $g = ['hearts' => "\u{2665}", 'diamonds' => "\u{2666}", 'clubs' => "\u{2663}", 'spades' => "\u{2660}"][$suit] ?? '';
    return $g . "\u{FE0E}";
}

function as_ln_inset_label(array $card): string {
    $rank = ['J' => 'Jack', 'Q' => 'Queen', 'K' => 'King', 'A' => 'Ace'][$card['rank']] ?? $card['rank'];
    return $rank . ' of ' . ucfirst($card['suit']);
}

/**
 * The face of a card: the painted art with the playing-card inset in the top
 * left and the number and title in a strip along the bottom, laid over in
 * HTML (the art has no text). $mode 'full' shows both overlays, 'mini' only
 * the number (for the Grand Tableau). Fills its container's width.
 */
function as_ln_face(int $n, string $mode = 'full', bool $lazy = true): string {
    $card = as_ln_deck()[$n];
    $alt = $n . '. ' . $card['name'] . ' (' . as_ln_inset_label($card) . ')';
    $red = in_array($card['suit'], ['hearts', 'diamonds'], true) ? 'ln-red' : 'ln-black';
    $art = as_ln_has_image($n)
        ? '<img src="' . h(url('/img/lenormand/' . as_ln_image_file($n))) . '" width="600" height="900" alt="' . h($alt) . '"'
          . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">'
        : '<span class="ln-ph" role="img" aria-label="' . h($alt) . '"></span>';
    if ($mode === 'mini') {
        return '<span class="ln-card ln-mini">' . $art . '<span class="ln-num" aria-hidden="true">' . $n . '</span></span>';
    }
    return '<span class="ln-card">' . $art
        . '<span class="ln-inset ' . $red . '" aria-hidden="true"><span class="ln-rank">' . h($card['rank']) . '</span><span class="ln-suit">' . as_ln_glyph($card['suit']) . '</span></span>'
        . '<span class="ln-title" aria-hidden="true"><span class="ln-title-n">' . $n . '</span> ' . h($card['name']) . '</span>'
        . '</span>';
}

function as_ln_back(bool $lazy = false): string {
    if (as_ln_has_image(0)) {
        return '<span class="ln-card"><img src="' . h(url('/img/lenormand/back.webp')) . '" width="600" height="900" alt="A face-down card"'
            . ($lazy ? ' loading="lazy"' : '') . ' decoding="async"></span>';
    }
    return '<span class="ln-card"><span class="ln-ph ln-ph-back" role="img" aria-label="A face-down card"></span></span>';
}

/** Card faces, the flip, and the Grand Tableau board. Print once per page. */
function as_ln_css(): string {
    return <<<'CSS'
<style>
.ln-card { position:relative; display:block; width:100%; container-type:inline-size; border-radius:5% / 3.3%; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,.2); background:#f3e9d8; }
.ln-card img { display:block; width:100%; height:auto; aspect-ratio:2/3; }
.ln-ph { display:block; width:100%; aspect-ratio:2/3; background:#fbf5ea; border:4px solid #2b2a55; border-radius:inherit; }
.ln-ph-back { background:repeating-linear-gradient(45deg,#2b2a55 0 6px,#3a3970 6px 12px); }
.ln-inset { position:absolute; left:10%; top:6.5%; width:15%; padding:2.5cqw 0 2cqw; display:flex; flex-direction:column; align-items:center; line-height:1;
  font-family:Georgia,'Times New Roman',serif; font-weight:700; background:rgba(251,245,234,.92); border-radius:12%; box-shadow:0 0 0 1px rgba(110,53,20,.25); }
.ln-rank { font-size:8cqw; letter-spacing:-.04em; } .ln-suit { font-size:7.5cqw; margin-top:.8cqw; }
.ln-red { color:#b3362b; } .ln-black { color:#1f1f2e; }
.ln-title { position:absolute; left:9%; right:9%; bottom:6%; padding:1.6cqw 2cqw; text-align:center; font-family:Georgia,'Times New Roman',serif; font-size:7.4cqw; line-height:1.1;
  color:#3b1d0b; background:rgba(251,245,234,.9); border-radius:3cqw; box-shadow:0 0 0 1px rgba(110,53,20,.25); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ln-title-n { font-weight:700; color:#a3541b; }
.ln-num { position:absolute; left:6%; top:4%; min-width:30%; padding:2cqw 3cqw; text-align:center; font:700 16cqw/1 Georgia,serif; color:#3b1d0b; background:rgba(251,245,234,.92); border-radius:6cqw; }
.ln-flip { perspective:1000px; background:none; border:0; padding:0; width:100%; cursor:pointer; display:block; }
.ln-flip:focus-visible { outline:3px solid #c26a25; outline-offset:4px; border-radius:8px; }
.ln-flip-inner { position:relative; display:block; transition:transform .7s cubic-bezier(.3,.7,.3,1); transform-style:preserve-3d; }
.ln-flip.is-flipped { cursor:default; }
.ln-flip.is-flipped .ln-flip-inner { transform:rotateY(180deg); }
.ln-face { display:block; backface-visibility:hidden; -webkit-backface-visibility:hidden; }
.ln-face-front { position:absolute; inset:0; transform:rotateY(180deg); }
.ln-reveal { display:none; } .is-open .ln-reveal { display:block; } .is-open .ln-wait { display:none; }
/* Grand Tableau: the board scrolls sideways inside itself on a phone. */
.gt-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; padding:6px 2px 10px; }
.gt-board { display:grid; grid-template-columns:repeat(8, minmax(58px, 1fr)); gap:6px; min-width:520px; }
.gt-cell { position:relative; display:block; border-radius:7px; padding:3px; text-decoration:none; }
.gt-cell .gt-house { display:block; font-size:10px; line-height:1.2; color:#6b7280; text-align:center; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.gt-cell .gt-name { display:block; font-size:11px; line-height:1.15; color:#1f2937; text-align:center; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.gt-mark { position:absolute; right:2px; top:2px; font-size:13px; line-height:1; background:#fff; border-radius:999px; padding:2px 3px; color:#5b21b6; box-shadow:0 0 0 1px #ddd6fe; display:none; }
.gt-board[data-show="all"] .is-near, .gt-board[data-show="near"] .is-near { background:#fdf2e6; }
.gt-board[data-show="near"] .is-touch { background:#fde7c8; }
.gt-board[data-show="near"] .is-vfar { opacity:.5; }
.gt-board[data-show="all"] .is-touch, .gt-board[data-show="touch"] .is-touch { background:#fde7c8; box-shadow:inset 0 0 0 2px #e8a56b; }
.gt-board[data-show="all"] .is-knight .gt-mark, .gt-board[data-show="knight"] .is-knight .gt-mark { display:block; }
.gt-board[data-show="knight"] .is-knight { background:#ede9fe; }
.gt-board .is-sig { background:#c26a25 !important; box-shadow:0 0 0 3px #8a4317 !important; }
.gt-board .is-sig .gt-name, .gt-board .is-sig .gt-house { color:#fff; }
.gt-board[data-show="fate"] .is-fate { background:#e0e7ff; box-shadow:inset 0 0 0 2px #818cf8; }
@media (prefers-reduced-motion: reduce) { .ln-flip-inner { transition:none; } }
</style>
CSS;
}

/* ─────────────────────────────────────────────────────────── database ───── */

/**
 * Save a reading for a user and return its id. The same user saving the same
 * cards in the last ten minutes (a double click, or a claim after a save) gets
 * that reading back instead of a copy.
 */
function as_ln_save(int $userId, string $spread, array $cards, ?int $sig, string $question, string $note): int {
    $db = getDB();
    $encoded = as_ln_encode($cards);
    $sig = $spread === 'gt' ? as_ln_sig($sig) : null;
    $stmt = $db->prepare(
        'SELECT id FROM as_lenormand_readings
          WHERE user_id = ? AND spread = ? AND cards = ? AND created_at >= NOW() - INTERVAL 10 MINUTE
          ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId, $spread, $encoded]);
    if ($id = $stmt->fetchColumn()) return (int) $id;

    $db->beginTransaction();
    $db->prepare('INSERT INTO as_lenormand_readings (user_id, spread, cards, significator, question, note) VALUES (?, ?, ?, ?, ?, ?)')
       ->execute([$userId, $spread, $encoded, $sig, $question !== '' ? $question : null, $note !== '' ? $note : null]);
    $id = (int) $db->lastInsertId();
    $ins = $db->prepare('INSERT INTO as_lenormand_reading_cards (reading_id, position, card) VALUES (?, ?, ?)');
    foreach (array_values($cards) as $i => $n) {
        $ins->execute([$id, $i + 1, $n]);
    }
    $db->commit();
    return $id;
}

/** One saved reading, only if it belongs to $userId; null if missing or its cards no longer decode. */
function as_ln_load(int $userId, int $id): ?array {
    $stmt = getDB()->prepare('SELECT id, spread, cards, significator, question, note, created_at FROM as_lenormand_readings WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    $r = $stmt->fetch();
    if (!$r) return null;
    $r['card_list'] = as_ln_decode((string) $r['spread'], (string) $r['cards']);
    return $r['card_list'] === null ? null : $r;
}

/** Save the reading an anonymous visitor asked to keep before signing in. Returns its id, or null. */
function claimPendingLenormand(int $userId): ?int {
    $pending = $_SESSION['as_pending_lenormand'] ?? null;
    unset($_SESSION['as_pending_lenormand']);
    if (!is_array($pending)) return null;
    $spread = (string) ($pending['spread'] ?? '');
    $cards = as_ln_decode($spread, (string) ($pending['cards'] ?? ''));
    if ($cards === null) return null;
    return as_ln_save(
        $userId,
        $spread,
        $cards,
        isset($pending['sig']) ? (int) $pending['sig'] : null,
        as_ln_clean_text((string) ($pending['question'] ?? ''), AS_LN_QUESTION_MAX),
        as_ln_clean_text((string) ($pending['note'] ?? ''), AS_LN_NOTE_MAX, true)
    );
}

/** How many saved small spreads (not Grand Tableaux, which hold every card) include card $n. */
function as_ln_times_drawn(int $userId, int $n): int {
    $stmt = getDB()->prepare(
        "SELECT COUNT(*) FROM as_lenormand_reading_cards c JOIN as_lenormand_readings r ON r.id = c.reading_id
          WHERE r.user_id = ? AND c.card = ? AND r.spread <> 'gt'"
    );
    $stmt->execute([$userId, $n]);
    return (int) $stmt->fetchColumn();
}
