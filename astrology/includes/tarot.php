<?php
/**
 * Tarot: drawing, the reading URL format, card rendering, saving, and trends.
 *
 * A drawn reading lives in its URL, so drawing needs no account and no session:
 *
 *   tarot-reading.php?s=three&c=the-fool,r:death,the-star&q=Should+I+move
 *
 * s is a key of as_tarot_spreads(), c is one slug per position in order ("r:"
 * marks a reversed card), q is the optional question. Saving needs an account;
 * an anonymous save waits in $_SESSION['as_pending_tarot'] until auth-return.php
 * claims it (claimPendingTarot()).
 *
 * Content (meanings, spreads, groups) is in tarot-data.php.
 */

require_once AS_ROOT . '/includes/tarot-data.php';

const AS_TAROT_QUESTION_MAX = 500;
const AS_TAROT_NOTE_MAX     = 5000;

/* ──────────────────────────────────────────────────────────── drawing ───── */

/**
 * Shuffle the whole deck server-side (Fisher-Yates with random_int) and deal
 * one card per position. Each card is reversed with probability 1/2 when
 * reversals are on.
 *
 * @return list<array{slug:string, reversed:bool}>
 */
function as_tarot_draw(string $spread, bool $allowReversed): array {
    $spreads = as_tarot_spreads();
    $count = count($spreads[$spread]['positions']);
    $slugs = array_keys(as_tarot_deck());
    for ($i = count($slugs) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$slugs[$i], $slugs[$j]] = [$slugs[$j], $slugs[$i]];
    }
    $cards = [];
    foreach (array_slice($slugs, 0, $count) as $slug) {
        $cards[] = ['slug' => $slug, 'reversed' => $allowReversed && random_int(0, 1) === 1];
    }
    return $cards;
}

/** Trim a question or note, drop control characters (keeping newlines in notes), and cap its length. */
function as_tarot_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = str_replace("\r\n", "\n", $text);
    $text = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $text);
    $text = trim($text);
    return mb_substr($text, 0, $max);
}

/** "the-fool,r:death,the-star" */
function as_tarot_encode(array $cards): string {
    return implode(',', array_map(fn($c) => ($c['reversed'] ? 'r:' : '') . $c['slug'], $cards));
}

/**
 * Parse and validate a spread key and card list. Returns null for an unknown
 * spread, an unknown slug, a duplicate card, or the wrong number of cards.
 *
 * @return list<array{slug:string, reversed:bool}>|null
 */
function as_tarot_decode(string $spread, string $c): ?array {
    $spreads = as_tarot_spreads();
    if (!isset($spreads[$spread])) return null;
    $deck = as_tarot_deck();
    $parts = $c === '' ? [] : explode(',', $c);
    if (count($parts) !== count($spreads[$spread]['positions'])) return null;
    $cards = [];
    $seen = [];
    foreach ($parts as $part) {
        $reversed = str_starts_with($part, 'r:');
        $slug = $reversed ? substr($part, 2) : $part;
        if (!isset($deck[$slug]) || isset($seen[$slug])) return null;
        $seen[$slug] = true;
        $cards[] = ['slug' => $slug, 'reversed' => $reversed];
    }
    return $cards;
}

/** Shareable URL (path only) of an unsaved reading. */
function as_tarot_reading_url(string $spread, array $cards, string $question = ''): string {
    $q = ['s' => $spread, 'c' => as_tarot_encode($cards)];
    if ($question !== '') $q['q'] = $question;
    // Keep the commas and colons readable; they are safe in a query string.
    return url('/tarot-reading.php') . '?' . str_replace(['%2C', '%3A'], [',', ':'], http_build_query($q, '', '&', PHP_QUERY_RFC3986));
}

/* ─────────────────────────────────────────────────────────── rendering ───── */

/** Where the public files are: astrology/public in the repo, public_html/astrology on the server. */
function as_tarot_public_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    foreach ([AS_ROOT . '/public', dirname(AS_ROOT, 2) . '/public_html/astrology'] as $d) {
        if (is_file($d . '/_bootstrap.php')) return $dir = $d;
    }
    return $dir = AS_ROOT . '/public';
}

function as_tarot_has_image(string $slug): bool {
    return is_file(as_tarot_public_dir() . '/img/tarot/' . $slug . '.webp');
}

function as_tarot_image_url(string $slug): string {
    return url('/img/tarot/' . rawurlencode($slug) . '.webp');
}

/** Suit glyphs (text presentation, never emoji). */
function as_tarot_glyph(?string $suit): string {
    $fe0e = "\u{FE0E}";
    return match ($suit) {
        'wands'     => "\u{2663}" . $fe0e,
        'cups'      => "\u{2665}" . $fe0e,
        'swords'    => "\u{2660}" . $fe0e,
        'pentacles' => "\u{2666}" . $fe0e,
        default     => "\u{2726}",
    };
}

function as_tarot_roman(int $n): string {
    if ($n === 0) return '0';
    $map = ['X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
    $out = '';
    foreach ($map as $r => $v) {
        while ($n >= $v) { $out .= $r; $n -= $v; }
    }
    return $out;
}

/** "XIII" for a major, "Ace", "7", "Queen" for a minor. */
function as_tarot_rank(array $card): string {
    if ($card['arcana'] === 'major') return as_tarot_roman((int) $card['number']);
    return match ((int) $card['number']) {
        1 => 'Ace', 11 => 'Page', 12 => 'Knight', 13 => 'Queen', 14 => 'King',
        default => (string) $card['number'],
    };
}

/** Group key of a card: 'major' or its suit. */
function as_tarot_group_of(array $card): string {
    return $card['arcana'] === 'major' ? 'major' : (string) $card['suit'];
}

/**
 * The face of a card: the art if it exists, otherwise a cream placeholder with
 * the rank, suit glyph, and name. $size is 'xs' | 'sm' | 'md' | 'lg' and only
 * scales the placeholder's type. The element fills its container's width.
 */
function as_tarot_face(string $slug, bool $reversed = false, string $size = 'md', bool $lazy = true): string {
    $card = as_tarot_deck()[$slug];
    $alt = $card['name'] . ($reversed ? ', reversed' : '');
    $rev = $reversed ? ' tarot-reversed' : '';
    if (as_tarot_has_image($slug)) {
        return '<img src="' . h(as_tarot_image_url($slug)) . '" width="600" height="900" alt="' . h($alt) . '"'
            . ($lazy ? ' loading="lazy"' : '') . ' decoding="async" class="tarot-img' . $rev . '">';
    }
    return '<div class="tarot-ph tarot-ph-' . h($size) . $rev . '" role="img" aria-label="' . h($alt) . '">'
        . '<span class="tarot-ph-rank">' . h(as_tarot_rank($card)) . '</span>'
        . '<span class="tarot-ph-glyph" aria-hidden="true">' . as_tarot_glyph($card['suit']) . '</span>'
        . '<span class="tarot-ph-name">' . h($card['name']) . '</span>'
        . '</div>';
}

/** The card back, or a plain patterned back if back.webp is missing. */
function as_tarot_back(bool $lazy = false): string {
    if (as_tarot_has_image('back')) {
        return '<img src="' . h(as_tarot_image_url('back')) . '" width="600" height="900" alt="A face-down card"'
            . ($lazy ? ' loading="lazy"' : '') . ' decoding="async" class="tarot-img">';
    }
    return '<div class="tarot-ph tarot-ph-back" role="img" aria-label="A face-down card"><span aria-hidden="true">' . "\u{2726}" . '</span></div>';
}

/** Styles for card faces, placeholders, and the flip. Print once per page, in the body. */
function as_tarot_css(): string {
    return <<<'CSS'
<style>
.tarot-img { display:block; width:100%; height:auto; aspect-ratio:2/3; border-radius:6% / 4%; box-shadow:0 1px 3px rgba(0,0,0,.18); background:#f3e9d8; }
.tarot-reversed { transform:rotate(180deg); }
.tarot-ph { width:100%; aspect-ratio:2/3; border-radius:6% / 4%; background:#fbf5ea; border:3px solid #c26a25; box-shadow:inset 0 0 0 4px #fbf5ea, inset 0 0 0 5px #e8a56b;
  display:flex; flex-direction:column; align-items:center; justify-content:space-between; padding:10% 6%; text-align:center; color:#6e3514; font-family:Georgia, 'Times New Roman', serif; overflow:hidden; }
.tarot-ph-rank { font-weight:700; letter-spacing:.06em; }
.tarot-ph-glyph { color:#c26a25; line-height:1; }
.tarot-ph-name { line-height:1.15; }
.tarot-ph-xs { border-width:2px; padding:8% 4%; } .tarot-ph-xs .tarot-ph-rank { font-size:.55rem; } .tarot-ph-xs .tarot-ph-glyph { font-size:1rem; } .tarot-ph-xs .tarot-ph-name { font-size:.5rem; }
.tarot-ph-sm .tarot-ph-rank { font-size:.7rem; } .tarot-ph-sm .tarot-ph-glyph { font-size:1.6rem; } .tarot-ph-sm .tarot-ph-name { font-size:.7rem; }
.tarot-ph-md .tarot-ph-rank { font-size:.95rem; } .tarot-ph-md .tarot-ph-glyph { font-size:2.6rem; } .tarot-ph-md .tarot-ph-name { font-size:.95rem; }
.tarot-ph-lg .tarot-ph-rank { font-size:1.4rem; } .tarot-ph-lg .tarot-ph-glyph { font-size:4.5rem; } .tarot-ph-lg .tarot-ph-name { font-size:1.4rem; }
.tarot-ph-back { justify-content:center; background:repeating-linear-gradient(45deg,#8a4317 0 6px,#a3541b 6px 12px); border-color:#4a2410; color:#fae8d4; font-size:2rem; }
.tarot-flip { perspective:1000px; background:none; border:0; padding:0; width:100%; cursor:pointer; display:block; }
.tarot-flip:focus-visible { outline:3px solid #c26a25; outline-offset:4px; border-radius:8px; }
.tarot-flip-inner { position:relative; display:block; transition:transform .7s cubic-bezier(.3,.7,.3,1); transform-style:preserve-3d; }
.tarot-flip.is-flipped { cursor:default; }
.tarot-flip.is-flipped .tarot-flip-inner { transform:rotateY(180deg); }
.tarot-face { display:block; backface-visibility:hidden; -webkit-backface-visibility:hidden; }
.tarot-face-front { position:absolute; inset:0; transform:rotateY(180deg); }
.tarot-detail-body { display:none; }
.tarot-detail.is-open .tarot-detail-body { display:block; }
.tarot-detail.is-open .tarot-detail-wait { display:none; }
@media (prefers-reduced-motion: reduce) {
  .tarot-flip-inner { transition:none; }
}
</style>
CSS;
}

/* ─────────────────────────────────────────────────────────── database ───── */

/**
 * Save a reading for a user and return its id. If the same user saved the same
 * spread with the same cards in the last ten minutes (a double click, or a
 * claim after a save), that reading is returned instead of a copy.
 */
function as_tarot_save(int $userId, string $spread, array $cards, string $question, string $note): int {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT r.id, GROUP_CONCAT(CONCAT(IF(c.reversed, 'r:', ''), c.slug) ORDER BY c.position SEPARATOR ',') AS cards
           FROM as_tarot_readings r JOIN as_tarot_reading_cards c ON c.reading_id = r.id
          WHERE r.user_id = ? AND r.spread = ? AND r.created_at >= NOW() - INTERVAL 10 MINUTE
          GROUP BY r.id"
    );
    $stmt->execute([$userId, $spread]);
    $encoded = as_tarot_encode($cards);
    foreach ($stmt->fetchAll() as $row) {
        if ($row['cards'] === $encoded) return (int) $row['id'];
    }

    $db->beginTransaction();
    $db->prepare('INSERT INTO as_tarot_readings (user_id, spread, question, note) VALUES (?, ?, ?, ?)')
       ->execute([$userId, $spread, $question !== '' ? $question : null, $note !== '' ? $note : null]);
    $id = (int) $db->lastInsertId();
    $ins = $db->prepare('INSERT INTO as_tarot_reading_cards (reading_id, position, slug, reversed) VALUES (?, ?, ?, ?)');
    foreach (array_values($cards) as $i => $c) {
        $ins->execute([$id, $i + 1, $c['slug'], $c['reversed'] ? 1 : 0]);
    }
    $db->commit();
    return $id;
}

/**
 * One saved reading with its cards, only if it belongs to $userId.
 *
 * @return array{id:int, spread:string, question:?string, note:?string, created_at:string, cards:list<array{slug:string, reversed:bool}>}|null
 */
function as_tarot_load(int $userId, int $readingId): ?array {
    $stmt = getDB()->prepare('SELECT id, spread, question, note, created_at FROM as_tarot_readings WHERE id = ? AND user_id = ?');
    $stmt->execute([$readingId, $userId]);
    $r = $stmt->fetch();
    if (!$r) return null;
    $r['cards'] = as_tarot_cards_for([(int) $r['id']])[(int) $r['id']] ?? [];
    return $r;
}

/** Cards of several readings, keyed by reading id, in position order. */
function as_tarot_cards_for(array $readingIds): array {
    if (!$readingIds) return [];
    $in = implode(',', array_fill(0, count($readingIds), '?'));
    $stmt = getDB()->prepare("SELECT reading_id, slug, reversed FROM as_tarot_reading_cards WHERE reading_id IN ($in) ORDER BY reading_id, position");
    $stmt->execute(array_values($readingIds));
    $out = [];
    $deck = as_tarot_deck();
    foreach ($stmt->fetchAll() as $row) {
        if (!isset($deck[$row['slug']])) continue;
        $out[(int) $row['reading_id']][] = ['slug' => $row['slug'], 'reversed' => (bool) $row['reversed']];
    }
    return $out;
}

/**
 * Save the reading an anonymous visitor asked to keep before signing in.
 * Returns the saved reading's id, or null if nothing was pending.
 */
function claimPendingTarot(int $userId): ?int {
    $pending = $_SESSION['as_pending_tarot'] ?? null;
    unset($_SESSION['as_pending_tarot']);
    if (!is_array($pending)) return null;
    $spread = (string) ($pending['spread'] ?? '');
    $cards = as_tarot_decode($spread, (string) ($pending['cards'] ?? ''));
    if ($cards === null) return null;
    return as_tarot_save(
        $userId,
        $spread,
        $cards,
        as_tarot_clean_text((string) ($pending['question'] ?? ''), AS_TAROT_QUESTION_MAX),
        as_tarot_clean_text((string) ($pending['note'] ?? ''), AS_TAROT_NOTE_MAX, true)
    );
}

/** How many times $userId has drawn $slug in saved readings, and how many of those were reversed. */
function as_tarot_times_drawn(int $userId, string $slug): array {
    $stmt = getDB()->prepare(
        'SELECT COUNT(*) AS n, COALESCE(SUM(c.reversed), 0) AS rev
           FROM as_tarot_reading_cards c JOIN as_tarot_readings r ON r.id = c.reading_id
          WHERE r.user_id = ? AND c.slug = ?'
    );
    $stmt->execute([$userId, $slug]);
    $row = $stmt->fetch();
    return ['n' => (int) $row['n'], 'reversed' => (int) $row['rev']];
}
