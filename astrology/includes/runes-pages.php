<?php
/**
 * Runes for the page layer: the cast URL format, the stone-tile SVG, saving,
 * and the signed-out claim. The engine (data, casting, codec, daily rune) is
 * includes/runes.php; see docs/RUNES.md.
 *
 * A cast lives in its URL, so casting needs no account and no session:
 *
 *   runes-reading.php?s=norns&c=4.12m.20&q=Should+I+move
 *
 * s is the spread (one | norns | cross); c is the rune numbers in position
 * order, 'm' after a merkstave rune; q is the optional question. Saving needs
 * an account; an anonymous save waits in $_SESSION['as_pending_runes'] until
 * auth-return.php claims it (claimPendingRunes()).
 */

require_once AS_ROOT . '/includes/runes.php';

const AS_RN_QUESTION_MAX = 500;
const AS_RN_NOTE_MAX     = 5000;
const AS_RN_DAILY_TZ     = 'America/Chicago';

/** Trim a question or note, drop control characters (keeping newlines in notes), and cap its length. */
function as_rn_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = str_replace("\r\n", "\n", $text);
    $text = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $text);
    return mb_substr(trim($text), 0, $max);
}

/** Shareable URL (path only) of an unsaved cast. */
function as_rn_reading_url(array $cast, string $question = '', array $extra = []): string {
    $q = ['s' => $cast['spread'], 'c' => as_rn_encode($cast['draws'])];
    if ($question !== '') $q['q'] = $question;
    return url('/runes-reading.php') . '?' . http_build_query($q + $extra, '', '&', PHP_QUERY_RFC3986);
}

function as_rn_rune_url(int $n): string {
    return url('/rune.php') . '?r=' . rawurlencode(as_rn_rune($n)['slug']);
}

/** "Fehu" or "Fehu, merkstave". */
function as_rn_label(int $n, bool $merk): string {
    return as_rn_rune($n)['name'] . ($merk ? ', merkstave' : '');
}

/**
 * The rune carved on a stone tile, as inline SVG. The stave is drawn from
 * its stroke list (never from a font); merkstave turns it 180 degrees on the
 * tile. $n = 0 draws a blank tile (the back, for the casting animation).
 * Needs as_rn_defs() once on the page for the stone texture.
 */
function as_rn_tile(int $n, bool $merk = false, int $width = 80, string $class = ''): string {
    $h = (int) round($width * 1.5);
    if ($n === 0) {
        $label = 'A rune tile, face down';
        $glyph = '';
    } else {
        $r = as_rn_rune($n);
        $label = $r['name'] . ' (' . $r['char'] . ')' . ($merk ? ', merkstave' : '');
        $hi = ''; $cut = '';
        foreach ($r['strokes'] as [$x1, $y1, $x2, $y2]) {
            $hi .= 'M' . ($x1 + 0.9) . ' ' . ($y1 + 1.3) . 'L' . ($x2 + 0.9) . ' ' . ($y2 + 1.3);
            $cut .= 'M' . $x1 . ' ' . $y1 . 'L' . $x2 . ' ' . $y2;
        }
        $glyph = '<g transform="translate(10 10)' . ($merk ? ' rotate(180 30 50)' : '') . '" fill="none" stroke-linecap="round" stroke-linejoin="round">'
            . '<path d="' . $hi . '" stroke="#fffaf0" stroke-opacity=".55" stroke-width="7"/>'
            . '<path d="' . $cut . '" stroke="#3a1a10" stroke-opacity=".35" stroke-width="7.5"/>'
            . '<path d="' . $cut . '" stroke="#8c2f1c" stroke-width="5.2"/>'
            . '</g>';
    }
    // A little irregularity per rune so the tiles do not all look stamped from one mold.
    $k = $n === 0 ? 0 : $n * 7 % 5;
    $tile = '<path d="M' . (14 + $k) . ' 3 C' . (40) . ' ' . (1 + $k % 2) . ' ' . (62 - $k) . ' 2 ' . (70 - $k % 3) . ' 9 C78 17 ' . (77 - $k % 2) . ' 45 77 62 C' . (78 - $k % 3) . ' 85 79 105 71 112 C' . (62 + $k % 2) . ' 119 ' . (22 + $k) . ' 119 10 113 C2 106 ' . (3 + $k % 2) . ' 80 3 60 C3 38 ' . (1 + $k % 3) . ' 14 ' . (14 + $k) . ' 3 Z"';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 120" width="' . $width . '" height="' . $h . '" role="img" aria-label="' . h($label) . '" class="rn-tile ' . h($class) . '">'
        . $tile . ' fill="#5d564d" transform="translate(1.5 2.5)" opacity=".35"/>'
        . $tile . ' fill="url(#rn-stone)"/>'
        . $tile . ' fill="#000" filter="url(#rn-grain)" opacity=".22"/>'
        . $tile . ' fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1.2"/>'
        . $glyph
        . '</svg>';
}

/** Shared SVG defs (stone gradient and grain) and styles. Print once per page, in the body. */
function as_rn_defs(): string {
    return <<<'HTML'
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <radialGradient id="rn-stone" cx="38%" cy="30%" r="80%">
      <stop offset="0" stop-color="#d8d2c6"/>
      <stop offset=".55" stop-color="#b3aa9b"/>
      <stop offset="1" stop-color="#8a8275"/>
    </radialGradient>
    <filter id="rn-grain" x="0" y="0" width="100%" height="100%">
      <feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="3" seed="7" result="n"/>
      <feColorMatrix in="n" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1.4 -.55"/>
      <feComposite in2="SourceGraphic" operator="in"/>
    </filter>
  </defs>
</svg>
<style>
.rn-tile { display:block; max-width:100%; height:auto; filter: drop-shadow(0 2px 3px rgba(60,45,30,.25)); }
.rn-char { font-family: "Noto Sans Runic", "Segoe UI Historic", "Segoe UI Symbol", serif; }
.rn-orig { font-family: Georgia, "Times New Roman", serif; }
</style>
HTML;
}

/** Keyword chips. */
function as_rn_chips(array $words, bool $merk = false): string {
    $cls = $merk ? 'bg-stone-100 text-stone-700 border-stone-200' : 'bg-brand-50 text-brand-800 border-brand-100';
    $out = '';
    foreach ($words as $w) $out .= '<span class="text-xs border rounded-full px-2.5 py-0.5 ' . $cls . '">' . h($w) . '</span>';
    return $out;
}

const AS_RN_POEM_NAMES = [
    'oe' => ['Old English Rune Poem', 'Old English, 8th to 10th century'],
    'no' => ['Old Norwegian Rune Rhyme', 'Old Norwegian, 13th century'],
    'is' => ['Old Icelandic Rune Poem', 'Old Icelandic, 15th century'],
];

/* ─────────────────────────────────────────────────────────── database ───── */

/**
 * Save a cast for a user and return its id. The same cast saved by the same
 * user in the last ten minutes (a double click, or a claim after a save)
 * returns that row instead of a copy.
 */
function as_rn_save(int $userId, array $cast, string $question, string $note): int {
    $db = getDB();
    $code = as_rn_encode($cast['draws']);
    $stmt = $db->prepare('SELECT id FROM as_rune_casts WHERE user_id = ? AND spread = ? AND runes = ? AND created_at >= NOW() - INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $cast['spread'], $code]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;
    $merk = count(array_filter($cast['draws'], fn($d) => $d['merk']));
    $db->prepare('INSERT INTO as_rune_casts (user_id, spread, runes, merkstave_count, question, note) VALUES (?, ?, ?, ?, ?, ?)')
       ->execute([$userId, $cast['spread'], $code, $merk, $question !== '' ? $question : null, $note !== '' ? $note : null]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/** One saved cast row, only if it belongs to $userId. */
function as_rn_load(int $userId, int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM as_rune_casts WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * Save the cast an anonymous visitor asked to keep before signing in.
 * Returns the saved row's id, or null if nothing was pending.
 */
function claimPendingRunes(int $userId): ?int {
    $pending = $_SESSION['as_pending_runes'] ?? null;
    unset($_SESSION['as_pending_runes']);
    if (!is_array($pending)) return null;
    $cast = as_rn_decode((string) ($pending['s'] ?? ''), (string) ($pending['c'] ?? ''));
    if ($cast === null) return null;
    return as_rn_save(
        $userId,
        $cast,
        as_rn_clean_text((string) ($pending['q'] ?? ''), AS_RN_QUESTION_MAX),
        as_rn_clean_text((string) ($pending['note'] ?? ''), AS_RN_NOTE_MAX, true)
    );
}

/** Every saved cast of $userId, decoded, as [row, cast] pairs; rows that no longer decode are skipped. */
function as_rn_user_casts(int $userId, string $sinceSql = ''): array {
    $stmt = getDB()->prepare("SELECT id, spread, runes, created_at FROM as_rune_casts WHERE user_id = ?{$sinceSql}");
    $stmt->execute([$userId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $cast = as_rn_decode((string) $row['spread'], (string) $row['runes']);
        if ($cast) $out[] = [$row, $cast];
    }
    return $out;
}

/** How many times $userId's saved casts drew rune $n: ['upright' => x, 'merk' => y]. */
function as_rn_times_drawn(int $userId, int $n): array {
    $out = ['upright' => 0, 'merk' => 0];
    foreach (as_rn_user_casts($userId) as [, $cast]) {
        foreach ($cast['draws'] as $d) {
            if ($d['rune'] === $n) $out[$d['merk'] ? 'merk' : 'upright']++;
        }
    }
    return $out;
}
