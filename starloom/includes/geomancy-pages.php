<?php
/**
 * Geomancy for the page layer: the reading URL, the SVG drawings (figure
 * dots, the shield chart, the house chart, the sand lines), saving, and the
 * signed-out claim. The engine is includes/geomancy.php; see docs/GEOMANCY.md.
 *
 * The four Mothers fully determine a chart, so a reading lives in its URL:
 *
 *   geomancy-reading.php?m=DA3F&h=7&how=sand&q=Will+we+make+up
 *
 * m is the Mothers as four hex digits (16 bits, First Mother first); h is the
 * topic house (0 = general, 1-12); how is random | sand; q is the optional
 * question. Saving needs an account; an anonymous save waits in
 * $_SESSION['as_pending_geomancy'] until auth-return.php claims it
 * (claimPendingGeomancy()).
 */

require_once AS_ROOT . '/includes/geomancy.php';

const AS_GM_QUESTION_MAX = 500;
const AS_GM_NOTE_MAX     = 5000;
const AS_GM_METHODS      = ['random', 'sand'];

/** Trim a question or note, drop control characters (keeping newlines in notes), and cap its length. */
function as_gm_clean_text(string $text, int $max, bool $multiline = false): string {
    $text = str_replace("\r\n", "\n", $text);
    $text = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $text);
    return mb_substr(trim($text), 0, $max);
}

function as_gm_method(string $m): string {
    return in_array($m, AS_GM_METHODS, true) ? $m : 'random';
}

function as_gm_method_name(string $m): string {
    return $m === 'sand' ? 'Marked in the sand' : 'Cast at random';
}

/** A topic house from a URL or form: 0 (general) to 12, anything else is 0. */
function as_gm_house_param($h): int {
    $h = is_string($h) && ctype_digit($h) ? (int) $h : (is_int($h) ? $h : 0);
    return ($h >= 0 && $h <= 12) ? $h : 0;
}

/** Shareable URL (path only) of an unsaved reading. */
function as_gm_reading_url(string $code, int $house, string $method, string $question = '', array $extra = []): string {
    $q = ['m' => strtoupper($code), 'h' => $house, 'how' => as_gm_method($method)];
    if ($question !== '') $q['q'] = $question;
    return url('/geomancy-reading.php') . '?' . http_build_query($q + $extra, '', '&', PHP_QUERY_RFC3986);
}

function as_gm_figure_url(int $id): string {
    return url('/geomancy-figure.php') . '?f=' . rawurlencode(as_gm_figure($id)['slug']);
}

/** Tailwind classes for a nature badge. */
function as_gm_nature_badge(string $nature): string {
    $map = ['good' => ['Favorable', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'bad' => ['Unfavorable', 'bg-rose-50 text-rose-800 border-rose-200'],
            'mixed' => ['Mixed', 'bg-amber-50 text-amber-800 border-amber-200']];
    [$label, $cls] = $map[$nature] ?? $map['mixed'];
    return '<span class="inline-block text-xs font-medium border rounded-full px-2.5 py-0.5 ' . $cls . '">' . $label . '</span>';
}

/* ─────────────────────────────────────────────────────────── drawings ───── */

/**
 * The dots of one figure inside an SVG, centered on ($cx, $cy). $gap is the
 * distance between lines, $r the dot radius. Returns SVG elements only.
 */
function as_gm_dots(int $id, float $cx, float $cy, float $gap = 14, float $r = 4.5, string $fill = '#4a2410'): string {
    $out = '';
    $rows = as_gm_rows($id);
    foreach ($rows as $line => $n) {
        $y = $cy + ($line - 2.5) * $gap;
        $xs = $n === 1 ? [$cx] : [$cx - $gap * 0.55, $cx + $gap * 0.55];
        foreach ($xs as $x) $out .= '<circle cx="' . round($x, 2) . '" cy="' . round($y, 2) . '" r="' . $r . '" fill="' . $fill . '"/>';
    }
    return $out;
}

/** One figure as a standalone SVG, $width px wide. */
function as_gm_svg(int $id, int $width = 40, string $label = '', string $fill = '#4a2410'): string {
    $f = as_gm_figure($id);
    $label = $label !== '' ? $label : $f['name'] . ' (' . $f['english'] . ')';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 64" width="' . $width . '" height="' . round($width * 1.6) . '" role="img" aria-label="' . h($label) . '" class="gm-svg">'
        . as_gm_dots($id, 20, 32, 14, 5, $fill) . '</svg>';
}

/**
 * The shield chart: Mothers and Daughters across the top (First Mother at the
 * far right, as the figures are written from right to left), the Nieces below
 * them, the two Witnesses, and the Judge in the point of the shield. Each
 * figure links to its page. $houseOf maps a position to its house number.
 */
function as_gm_shield_svg(array $chart): string {
    $W = 800;
    $cells = [];
    for ($i = 1; $i <= 4; $i++) {
        $cells[] = ['M' . $i, (8 - $i) * 100, 0, 100, 1];
        $cells[] = ['D' . $i, (4 - $i) * 100, 0, 100, 1];
        $cells[] = ['N' . $i, (4 - $i) * 200, 160, 200, 2];
    }
    $cells[] = ['RW', 400, 320, 400, 3];
    $cells[] = ['LW', 0, 320, 400, 3];
    $cells[] = ['J', 250, 480, 300, 4];
    $out = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $W . ' 700" class="gm-shield w-full h-auto" role="img" aria-label="Shield chart">'
        . '<path d="M2 2 H798 V480 Q798 600 400 698 Q2 600 2 480 Z" fill="#fdf6f0" stroke="#e8a56b" stroke-width="3"/>'
        . '<path d="M2 160 H798 M2 320 H798 M2 480 H798" stroke="#f5c9a0" stroke-width="2" fill="none"/>';
    for ($x = 100; $x < 800; $x += 100) {
        $out .= '<line x1="' . $x . '" y1="2" x2="' . $x . '" y2="160" stroke="#f5c9a0" stroke-width="' . ($x === 400 ? 3 : 1.5) . '"/>';
    }
    foreach ([200, 400, 600] as $x) $out .= '<line x1="' . $x . '" y1="160" x2="' . $x . '" y2="320" stroke="#f5c9a0" stroke-width="' . ($x === 400 ? 3 : 1.5) . '"/>';
    $out .= '<line x1="400" y1="320" x2="400" y2="480" stroke="#f5c9a0" stroke-width="3"/>';
    foreach ($cells as [$p, $x, $y, $w, $tier]) {
        $id = $chart['pos'][$p];
        $f = as_gm_figure($id);
        $cx = $x + $w / 2;
        $isJ = $p === 'J';
        $house = as_gm_pos_house($p);
        $label = AS_GM_POSITIONS[$p] . ($house ? ' · house ' . $house : '');
        $short = preg_replace_callback('/^(First|Second|Third|Fourth) (\w+)$/', fn($mm) => $mm[2] . ' ' . ['First' => 1, 'Second' => 2, 'Third' => 3, 'Fourth' => 4][$mm[1]], AS_GM_POSITIONS[$p]);
        $out .= '<a href="' . h(as_gm_figure_url($id)) . '" class="gm-cell" data-tier="' . $tier . '" data-pos="' . $p . '">'
            . '<title>' . h($label . ': ' . $f['name'] . ' (' . $f['english'] . ')') . '</title>'
            . '<rect x="' . ($x + 4) . '" y="' . ($y + 4) . '" width="' . ($w - 8) . '" height="152" rx="8" fill="transparent"/>'
            . '<text x="' . $cx . '" y="' . ($y + 24) . '" text-anchor="middle" font-size="' . ($tier === 1 ? 12 : 15) . '" fill="#8a4317" font-family="system-ui, sans-serif">' . h(strtoupper($short)) . '</text>'
            . as_gm_dots($id, $cx, $y + ($isJ ? 84 : 78), $isJ ? 17 : 14, $isJ ? 6 : 5, $isJ ? '#a3541b' : '#4a2410')
            . '<text x="' . $cx . '" y="' . ($y + ($isJ ? 146 : 140)) . '" text-anchor="middle" font-size="' . ($tier === 1 ? 15 : 18) . '" font-weight="600" fill="#1f2937" font-family="system-ui, sans-serif">' . h($tier === 1 ? str_replace(['Fortuna ', ' Draconis'], ['F. ', ''], $f['name']) : $f['name']) . '</text>'
            . '</a>';
    }
    return $out . '</svg>';
}

/**
 * The house chart in the old English square form: twelve houses around a
 * square, the first on the left (east), counting counterclockwise. House 1
 * and the topic house are tinted.
 */
function as_gm_house_svg(array $chart, int $topic = 0): string {
    $shapes = [ // house => [polygon points, figure center]
        1  => ['0,180 90,90 180,180 90,270', [90, 172]],
        2  => ['0,180 0,360 90,270', [30, 262]],
        3  => ['0,360 180,360 90,270', [90, 326]],
        4  => ['180,360 90,270 180,180 270,270', [180, 262]],
        5  => ['180,360 360,360 270,270', [270, 326]],
        6  => ['360,360 360,180 270,270', [330, 262]],
        7  => ['360,180 270,270 180,180 270,90', [270, 172]],
        8  => ['360,180 360,0 270,90', [330, 82]],
        9  => ['360,0 180,0 270,90', [270, 26]],
        10 => ['180,0 270,90 180,180 90,90', [180, 82]],
        11 => ['180,0 0,0 90,90', [90, 26]],
        12 => ['0,0 0,180 90,90', [30, 82]],
    ];
    $out = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 -2 364 364" class="gm-houses w-full h-auto" role="img" aria-label="House chart">';
    foreach ($shapes as $hNum => [$pts, [$cx, $cy]]) {
        $id = $chart['houses'][$hNum];
        $f = as_gm_figure($id);
        $fill = $hNum === 1 ? '#fae8d4' : ($hNum === $topic ? '#fef3c7' : '#ffffff');
        $out .= '<a href="' . h(as_gm_figure_url($id)) . '"><title>' . h('House ' . $hNum . ': ' . $f['name'] . ' (' . $f['english'] . ')') . '</title>'
            . '<polygon points="' . $pts . '" fill="' . $fill . '" stroke="#d4803e" stroke-width="1.5"/>'
            . as_gm_dots($id, $cx, $cy, 9, 3.1, ($hNum === 1 || $hNum === $topic) ? '#8a4317' : '#4a2410')
            . '<text x="' . $cx . '" y="' . ($cy + 32) . '" text-anchor="middle" font-size="10" fill="#6b7280" font-family="system-ui, sans-serif">' . $hNum . '</text></a>';
    }
    return $out . '</svg>';
}

/**
 * Sixteen lines of marks that give this chart, for the sand-tracing
 * animation: each count has the right parity and is otherwise picked from
 * the code, so the same reading always draws the same sand. (A reading
 * marked by hand keeps only odd or even, not the counts.)
 */
function as_gm_sand_counts(string $code): array {
    $mothers = as_gm_decode($code) ?? [0, 0, 0, 0];
    $hash = hash('sha256', 'as-gm-sand:' . strtoupper($code));
    $out = [];
    foreach ($mothers as $mi => $m) {
        foreach (AS_GM_BITS as $line => $bit) {
            $i = $mi * 4 + $line - 1;
            $k = hexdec($hash[$i]) % 5 + 2;            // 2..6 pairs
            $out[] = 2 * $k + (($m & $bit) ? 1 : 2);   // 5..14 marks
        }
    }
    return $out;
}

/** Styles shared by the geomancy pages. Print once per page, in the body. */
function as_gm_css(): string {
    return <<<'CSS'
<style>
.gm-svg { display:inline-block; vertical-align:middle; }
.gm-shield a.gm-cell rect, .gm-houses a polygon { transition: fill .15s ease; }
.gm-shield a.gm-cell:hover rect { fill:#fae8d4; }
.gm-houses a:hover polygon { fill:#f5c9a0; }
.gm-shield a:focus-visible rect { stroke:#c26a25; stroke-width:3; }
</style>
CSS;
}

/* ─────────────────────────────────────────────────────────── database ───── */

/**
 * Save a reading for a user and return its id. The same Mothers and house
 * saved by the same user in the last ten minutes (a double click, or a claim
 * after a save) return that row instead of a copy.
 */
function as_gm_save(int $userId, array $chart, int $house, string $method, string $question, string $note): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM as_geomancy_readings WHERE user_id = ? AND mothers = ? AND house = ? AND created_at >= NOW() - INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $chart['code'], $house]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;
    $db->prepare('INSERT INTO as_geomancy_readings (user_id, method, mothers, house, judge, right_witness, left_witness, first_house, question, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([$userId, as_gm_method($method), $chart['code'], $house, $chart['judge'], $chart['right_witness'], $chart['left_witness'], $chart['houses'][1],
                  $question !== '' ? $question : null, $note !== '' ? $note : null]);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/** One saved reading row, only if it belongs to $userId. */
function as_gm_load(int $userId, int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM as_geomancy_readings WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * Save the reading an anonymous visitor asked to keep before signing in.
 * Returns the saved row's id, or null if nothing was pending.
 */
function claimPendingGeomancy(int $userId): ?int {
    $pending = $_SESSION['as_pending_geomancy'] ?? null;
    unset($_SESSION['as_pending_geomancy']);
    if (!is_array($pending)) return null;
    $mothers = as_gm_decode((string) ($pending['m'] ?? ''));
    if ($mothers === null) return null;
    return as_gm_save(
        $userId,
        as_gm_chart($mothers),
        as_gm_house_param((string) ($pending['h'] ?? '0')),
        as_gm_method((string) ($pending['how'] ?? '')),
        as_gm_clean_text((string) ($pending['q'] ?? ''), AS_GM_QUESTION_MAX),
        as_gm_clean_text((string) ($pending['note'] ?? ''), AS_GM_NOTE_MAX, true)
    );
}

/** How many of $userId's saved readings have figure $id as Judge, and in the first house. */
function as_gm_times_seen(int $userId, int $id): array {
    $stmt = getDB()->prepare('SELECT COALESCE(SUM(judge = ?), 0) AS j, COALESCE(SUM(first_house = ?), 0) AS f, COUNT(*) AS n FROM as_geomancy_readings WHERE user_id = ?');
    $stmt->execute([$id, $id, $userId]);
    $row = $stmt->fetch();
    return ['judge' => (int) $row['j'], 'first' => (int) $row['f'], 'total' => (int) $row['n']];
}
