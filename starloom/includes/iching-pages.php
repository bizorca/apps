<?php
/**
 * I Ching for the page layer: the cast URL format, the SVG line drawing,
 * saving, and the signed-out claim. The engine (casting, texts, the Zhu Xi
 * focus) is includes/iching.php; see docs/ICHING.md.
 *
 * A cast lives in its URL, so casting needs no account and no session:
 *
 *   iching-reading.php?v=789667&m=coins&q=Should+I+move
 *
 * v is the six line values 6-9, bottom line first; m is coins | yarrow; q is
 * the optional question. Saving needs an account; an anonymous save waits in
 * $_SESSION['as_pending_iching'] until auth-return.php claims it
 * (claimPendingIching()).
 */

require_once AS_ROOT . '/includes/iching.php';

const AS_IC_QUESTION_MAX = 500;
const AS_IC_NOTE_MAX     = 5000;
const AS_IC_DAILY_TZ     = 'America/Chicago';

/** Trim a question or note, drop control characters (keeping newlines in notes), and cap its length. */
function as_ic_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = str_replace("\r\n", "\n", $text);
    $text = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $text);
    return mb_substr(trim($text), 0, $max);
}

/** A method from a URL or form, defaulting to coins. */
function as_ic_method(string $m): string {
    return in_array($m, AS_IC_METHODS, true) ? $m : 'coins';
}

/** The cast for a six-digit value string, or null if it is not valid. */
function as_ic_decode(string $v, string $method): ?array {
    if (!preg_match('/^[6-9]{6}$/', $v)) return null;
    return as_ic_from_values(str_split($v), as_ic_method($method));
}

/** Shareable URL (path only) of an unsaved cast. */
function as_ic_reading_url(array $values, string $method, string $question = '', array $extra = []): string {
    $q = ['v' => implode('', $values), 'm' => as_ic_method($method)];
    if ($question !== '') $q['q'] = $question;
    return url('/iching-reading.php') . '?' . http_build_query($q + $extra, '', '&', PHP_QUERY_RFC3986);
}

function as_ic_method_name(string $method): string {
    return $method === 'yarrow' ? 'Yarrow stalks' : 'Three coins';
}

/**
 * The hexagram as an SVG line drawing, top line first as it is read on the
 * page. $lines is the bottom-first 0/1 string; $changing lists line numbers
 * (1-6) to highlight, marked the traditional way: a circle on a changing yang
 * line, a cross on a changing yin line. $width is the drawing's width in px.
 */
function as_ic_svg(string $lines, array $changing = [], int $width = 160, string $label = ''): string {
    $lineH = 14; $gap = 10; $markW = $changing ? 26 : 0;
    $w = 120; $h = 6 * $lineH + 5 * $gap;
    $vbW = $w + $markW;
    $out = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vbW . ' ' . $h . '" width="' . $width . '" height="' . round($width * $h / $vbW) . '"'
        . ' role="img" aria-label="' . h($label !== '' ? $label : 'Hexagram') . '" class="ic-svg">';
    for ($pos = 6; $pos >= 1; $pos--) {
        $y = (6 - $pos) * ($lineH + $gap);
        $yang = $lines[$pos - 1] === '1';
        $hot = in_array($pos, $changing, true);
        $fill = $hot ? '#c26a25' : '#4a2410';
        $cls = 'ic-line' . ($hot ? ' ic-line-changing' : '');
        $out .= '<g class="' . $cls . '" data-pos="' . $pos . '">';
        if ($yang) {
            $out .= '<rect x="0" y="' . $y . '" width="' . $w . '" height="' . $lineH . '" rx="2" fill="' . $fill . '"/>';
        } else {
            $out .= '<rect x="0" y="' . $y . '" width="52" height="' . $lineH . '" rx="2" fill="' . $fill . '"/>'
                  . '<rect x="68" y="' . $y . '" width="52" height="' . $lineH . '" rx="2" fill="' . $fill . '"/>';
        }
        if ($hot) {
            $cx = $w + 15; $cy = $y + $lineH / 2;
            $out .= $yang
                ? '<circle cx="' . $cx . '" cy="' . $cy . '" r="6" fill="none" stroke="#c26a25" stroke-width="2.5"/>'
                : '<path d="M' . ($cx - 5.5) . ' ' . ($cy - 5.5) . 'L' . ($cx + 5.5) . ' ' . ($cy + 5.5) . 'M' . ($cx + 5.5) . ' ' . ($cy - 5.5) . 'L' . ($cx - 5.5) . ' ' . ($cy + 5.5) . '" stroke="#c26a25" stroke-width="2.5" stroke-linecap="round"/>';
        }
        $out .= '</g>';
    }
    return $out . '</svg>';
}

/** Styles shared by the I Ching pages. Print once per page, in the body. */
function as_ic_css(): string {
    return <<<'CSS'
<style>
.ic-glyph { font-family: "Noto Sans Symbols 2", "Segoe UI Symbol", "Apple Symbols", serif; line-height: 1; }
.ic-svg { display:block; max-width:100%; height:auto; }
</style>
CSS;
}

/* ─────────────────────────────────────────────────────────── database ───── */

/**
 * Save a cast for a user and return its id. The same values saved by the same
 * user in the last ten minutes (a double click, or a claim after a save)
 * return that row instead of a copy.
 */
function as_ic_save(int $userId, array $cast, string $question, string $note): int {
    $db = getDB();
    $v = implode('', $cast['values']);
    $stmt = $db->prepare('SELECT id FROM as_iching_readings WHERE user_id = ? AND line_values = ? AND created_at >= NOW() - INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $v]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;
    $db->prepare('INSERT INTO as_iching_readings (user_id, method, line_values, primary_hex, relating_hex, changing_count, question, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([$userId, as_ic_method($cast['method']), $v, $cast['primary'], $cast['relating'], count($cast['changing']),
                  $question !== '' ? $question : null, $note !== '' ? $note : null]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/** One saved cast row, only if it belongs to $userId. */
function as_ic_load(int $userId, int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM as_iching_readings WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * Save the cast an anonymous visitor asked to keep before signing in.
 * Returns the saved row's id, or null if nothing was pending.
 */
function claimPendingIching(int $userId): ?int {
    $pending = $_SESSION['as_pending_iching'] ?? null;
    unset($_SESSION['as_pending_iching']);
    if (!is_array($pending)) return null;
    $cast = as_ic_decode((string) ($pending['v'] ?? ''), (string) ($pending['m'] ?? ''));
    if ($cast === null) return null;
    return as_ic_save(
        $userId,
        $cast,
        as_ic_clean_text((string) ($pending['q'] ?? ''), AS_IC_QUESTION_MAX),
        as_ic_clean_text((string) ($pending['note'] ?? ''), AS_IC_NOTE_MAX, true)
    );
}

/** How many saved casts of $userId have hexagram $n as primary, and as relating. */
function as_ic_times_cast(int $userId, int $n): array {
    $stmt = getDB()->prepare('SELECT COALESCE(SUM(primary_hex = ?), 0) AS p, COALESCE(SUM(relating_hex = ?), 0) AS r FROM as_iching_readings WHERE user_id = ?');
    $stmt->execute([$n, $n, $userId]);
    $row = $stmt->fetch();
    return ['primary' => (int) $row['p'], 'relating' => (int) $row['r']];
}
