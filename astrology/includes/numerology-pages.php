<?php
/**
 * Numerology pages: the URL format, display helpers, saving, and the claim.
 *
 * A profile lives in its URL, so it needs no account and no session:
 *
 *   numerology-profile.php?d=1988-07-04&n=Lynn+Bryant+Kay&y=vowel&tz=America/Chicago
 *
 * d is the birth date (required), n the full birth name (optional), y the Y
 * rule (auto when absent; see docs/NUMEROLOGY.md), tz the visitor's zone for
 * today's Personal Year, Month, and Day (UTC when absent). Saving needs an
 * account; an anonymous save waits in $_SESSION['as_pending_numerology'] until
 * auth-return.php claims it (claimPendingNumerology()).
 */

require_once AS_ROOT . '/includes/numerology.php';
require_once AS_ROOT . '/includes/profiles.php';

const AS_NU_NAME_MAX = 120;
const AS_NU_Y_MODES = ['auto', 'vowel', 'consonant'];

/** The core numbers in page order: key => [title, also called, what it comes from]. */
const AS_NU_CORE = [
    'life_path'   => ['Life Path', '', 'Your full birth date. The road you walk and the lessons that keep coming back.'],
    'birthday'    => ['Birthday', '', 'The day of the month you were born. A particular gift you carry along the Life Path.'],
    'expression'  => ['Expression', 'Destiny', 'Every letter of your birth name. Your talents and the way you naturally go about things.'],
    'soul_urge'   => ['Soul Urge', 'Heart\'s Desire', 'The vowels in your name. What you want most, often privately.'],
    'personality' => ['Personality', '', 'The consonants in your name. The side of you other people meet first.'],
    'maturity'    => ['Maturity', '', 'Life Path plus Expression. What grows stronger from midlife on.'],
];

/**
 * Parse profile parameters from GET or POST. Returns ['params' => [...]|null, 'error' => string].
 * params: b (as_pf_parse_date result), n (clean name), y (Y mode).
 */
function as_nu_params(array $src): array
{
    $b = as_pf_parse_date($src['d'] ?? '');
    if (!$b) {
        return ['params' => null, 'error' => 'Please enter a full birth date from ' . AS_PF_MIN_YEAR . ' to today.'];
    }
    $y = (string) ($src['y'] ?? 'auto');
    if (!in_array($y, AS_NU_Y_MODES, true)) {
        $y = 'auto';
    }
    return ['params' => ['b' => $b, 'n' => as_pf_clean($src['n'] ?? '', AS_NU_NAME_MAX), 'y' => $y], 'error' => ''];
}

/** Query string for a profile (tz only when given). */
function as_nu_query(array $p, string $tz = ''): string
{
    $q = ['d' => $p['b']['iso']];
    if ($p['n'] !== '') {
        $q['n'] = $p['n'];
    }
    if ($p['y'] !== 'auto') {
        $q['y'] = $p['y'];
    }
    if ($tz !== '') {
        $q['tz'] = $tz;
    }
    return str_replace('%2F', '/', http_build_query($q, '', '&', PHP_QUERY_RFC3986));
}

/** Path of a profile page, without a time zone (the page adds the viewer's own). */
function as_nu_url(array $p): string
{
    return url('/numerology-profile.php') . '?' . as_nu_query($p);
}

function as_nu_compute(array $p): array
{
    return as_nu_profile($p['n'], $p['b']['y'], $p['b']['m'], $p['b']['d'], ['y' => $p['y']]);
}

/** "33/6" for a master number, "7" otherwise. */
function as_nu_fmt(int $value): string
{
    return as_nu_is_master($value) ? $value . '/' . as_nu_reduce($value, false) : (string) $value;
}

/** The Birthday number as shown: "4", "14/5", "29/11", "22/4". */
function as_nu_fmt_birthday(array $block): string
{
    $day = (int) $block['value'];
    if ($day <= 9) {
        return (string) $day;
    }
    if (as_nu_is_master($day)) {
        return as_nu_fmt($day);
    }
    return $day . '/' . (int) $block['reduced'];
}

/** Every karmic debt in a profile: list of ['number', 'where']. */
function as_nu_debts(array $profile): array
{
    $where = ['life_path' => 'Life Path', 'birthday' => 'Birthday', 'expression' => 'Expression',
        'soul_urge' => 'Soul Urge', 'personality' => 'Personality', 'maturity' => 'Maturity'];
    $out = [];
    foreach ($where as $key => $label) {
        $debt = $profile[$key]['karmic_debt'] ?? null;
        if ($debt) {
            $out[$debt][] = $label;
        }
    }
    $list = [];
    foreach ($out as $n => $labels) {
        $list[] = ['number' => (int) $n, 'where' => $labels];
    }
    return $list;
}

/** Does the folded name contain a Y (so the Y rule matters)? */
function as_nu_has_y(array $profile): bool
{
    return str_contains((string) $profile['name_used'], 'Y');
}

/** Human description of a Y mode. */
function as_nu_y_label(string $y): string
{
    return match ($y) {
        'vowel' => 'every Y counted as a vowel',
        'consonant' => 'every Y counted as a consonant',
        default => 'each Y read by how it sounds',
    };
}

/* ───────────────────────────────────────────────────────────── saving ───── */

/** Save (or find) a profile. Returns its id, or 0 at the cap. */
function as_nu_save(int $userId, array $p, string $label): int
{
    $fields = ['full_name' => $p['n'], 'birth_date' => $p['b']['iso'], 'y_mode' => $p['y']];
    $first = $p['n'] !== '' ? explode(' ', $p['n'])[0] : '';
    return as_pf_save('as_nu_profiles', $userId, $fields, $fields, $label, $first);
}

/** The saved profile with exactly these details, if any. */
function as_nu_find_saved(int $userId, array $p): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_nu_profiles WHERE user_id = ? AND full_name = ? AND birth_date = ? AND y_mode = ? ORDER BY id LIMIT 1');
    $st->execute([$userId, $p['n'], $p['b']['iso'], $p['y']]);
    return $st->fetch() ?: null;
}

/** Profile parameters for a saved row. */
function as_nu_row_params(array $row): ?array
{
    return as_nu_params(['d' => $row['birth_date'], 'n' => $row['full_name'], 'y' => $row['y_mode']])['params'];
}

/**
 * Save the profile a visitor asked to keep before signing in
 * ($_SESSION['as_pending_numerology'], set by numerology-profile.php).
 * Returns the saved id, or 0.
 */
function claimPendingNumerology(int $userId): int
{
    $pending = $_SESSION['as_pending_numerology'] ?? null;
    unset($_SESSION['as_pending_numerology']);
    if (!is_array($pending)) {
        return 0;
    }
    $p = as_nu_params($pending)['params'];
    if (!$p) {
        return 0;
    }
    return as_nu_save($userId, $p, (string) ($pending['label'] ?? ''));
}

/* ─────────────────────────────────────────────────────────── rendering ───── */

function as_nu_css(): string
{
    return <<<'CSS'
<style>
.nu-math { display:none; }
.show-math .nu-math { display:block; }
.nu-num { font-family:Georgia, 'Times New Roman', serif; font-variant-numeric:lining-nums; }
</style>
<noscript><style>.nu-math { display:block; } .js-only { display:none; }</style></noscript>
CSS;
}

/** Steps text ("a; b; c") as lines of escaped HTML. */
function as_nu_steps_html(string $steps): string
{
    $lines = array_map('h', explode('; ', $steps));
    return implode('<br>', $lines);
}
