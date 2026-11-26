<?php
/**
 * Cardology pages: the URL format, card art with corner indices, saving, and
 * the claim.
 *
 * A profile lives in its URL, so it needs no account and no session:
 *
 *   cardology-profile.php?d=1988-07-04&tz=America/Chicago
 *
 * d is the birth date (required); tz is the visitor's zone for today's period
 * and daily cards (UTC when absent). Saving needs an account; an anonymous save
 * waits in $_SESSION['as_pending_cardology'] until auth-return.php claims it
 * (claimPendingCardology()).
 *
 * Art: public/img/cards/<ID>.webp, 600x900. The pip cards 2-10 have their
 * rank and suit painted in the corners. The painted cards (aces, courts, and
 * the Joker) do not, so as_cd_img() lays the index over them in HTML, inside
 * x 62-140 and y 62-170 of the 600x900 card, top left and (turned) bottom right.
 */

require_once AS_ROOT . '/includes/cardology.php';
require_once AS_ROOT . '/includes/cardology-data.php';
require_once AS_ROOT . '/includes/profiles.php';

const AS_CD_SUIT_ORDER = ['hearts', 'clubs', 'diamonds', 'spades'];

/** ['params' => ['b' => ...]|null, 'error' => string] */
function as_cd_params(array $src): array
{
    $b = as_pf_parse_date($src['d'] ?? '');
    if (!$b) {
        return ['params' => null, 'error' => 'Please enter a full birth date from ' . AS_PF_MIN_YEAR . ' to today.'];
    }
    return ['params' => ['b' => $b], 'error' => ''];
}

/** Path of a profile page, without a time zone (the page adds the viewer's own). */
function as_cd_url(array $p, string $tz = ''): string
{
    return url('/cardology-profile.php') . '?d=' . $p['b']['iso'] . ($tz !== '' ? '&tz=' . rawurlencode($tz) : '');
}

function as_cd_card_url(string $id): string
{
    return url('/cardology-card.php') . '?id=' . rawurlencode($id);
}

/* ─────────────────────────────────────────────────────────────── art ───── */

/** Suit glyph in text presentation (never emoji). */
function as_cd_glyph(?string $suit): string
{
    $fe0e = "\u{FE0E}";
    return match ($suit) {
        'hearts' => "\u{2665}" . $fe0e,
        'clubs' => "\u{2663}" . $fe0e,
        'diamonds' => "\u{2666}" . $fe0e,
        'spades' => "\u{2660}" . $fe0e,
        default => '',
    };
}

/** True for the cards whose art has no painted index: aces, courts, and the Joker. */
function as_cd_needs_index(string $id): bool
{
    return $id === 'JOKER' || in_array(substr($id, 0, -1), ['A', 'J', 'Q', 'K'], true);
}

/**
 * The face of a card, filling its container's width. Painted cards get their
 * rank and suit laid over the top-left and bottom-right corners.
 */
function as_cd_img(string $id, bool $lazy = true): string
{
    $card = as_cd_cards()[$id] ?? null;
    if (!$card) {
        return '';
    }
    $img = '<img src="' . h(url('/img/cards/' . rawurlencode($id) . '.webp')) . '" width="600" height="900" alt="' . h($card['name']) . '"'
        . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
    $index = '';
    if (as_cd_needs_index($id)) {
        if ($id === 'JOKER') {
            $inner = '<span class="cd-joker">' . implode('', array_map(fn($c) => '<span>' . $c . '</span>', str_split('JOKER'))) . '</span>';
            $color = 'cd-ink-joker';
        } else {
            $inner = '<span class="cd-rank">' . h($card['rank']) . '</span><span class="cd-suit">' . as_cd_glyph($card['suit']) . '</span>';
            $color = in_array($card['suit'], ['hearts', 'diamonds'], true) ? 'cd-ink-red' : 'cd-ink-black';
        }
        $index = '<span class="cd-idx cd-idx-tl ' . $color . '" aria-hidden="true">' . $inner . '</span>'
            . '<span class="cd-idx cd-idx-br ' . $color . '" aria-hidden="true">' . $inner . '</span>';
    }
    return '<span class="cd-card">' . $img . $index . '</span>';
}

function as_cd_back(): string
{
    return '<span class="cd-card"><img src="' . h(url('/img/cards/back.webp')) . '" width="600" height="900" alt="A face-down card" decoding="async"></span>';
}

/** Styles for card faces. Print once per page. */
function as_cd_css(): string
{
    return <<<'CSS'
<style>
.cd-card { position:relative; display:block; width:100%; container-type:inline-size; border-radius:5% / 3.3%; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,.18); background:#f3e9d8; }
.cd-card img { display:block; width:100%; height:auto; aspect-ratio:2/3; }
.cd-idx { position:absolute; left:10.33%; top:6.89%; width:13%; height:12%; display:flex; flex-direction:column; align-items:center; justify-content:flex-start; padding-top:1%;
  font-family:Georgia, 'Times New Roman', serif; font-weight:700; line-height:1; background:rgba(251,245,234,.88); border-radius:14%; }
.cd-idx-br { left:auto; top:auto; right:10.33%; bottom:6.89%; transform:rotate(180deg); }
.cd-rank { font-size:7.2cqw; letter-spacing:-.04em; }
.cd-suit { font-size:6.4cqw; margin-top:.6cqw; }
.cd-joker { display:flex; flex-direction:column; align-items:center; font-size:3.1cqw; line-height:1.05; padding-top:.6cqw; }
.cd-ink-red { color:#b3362b; } .cd-ink-black { color:#262626; } .cd-ink-joker { color:#6e3514; }
</style>
CSS;
}

/** Small linked card with a label above: used in rows of cards. */
function as_cd_tile(string $id, string $label, string $sub = ''): string
{
    $name = as_cd_card_name($id);
    return '<a href="' . h(as_cd_card_url($id)) . '" class="group block text-center">'
        . '<span class="block text-xs font-semibold text-gray-600 mb-1.5">' . h($label) . '</span>'
        . '<span class="block transition group-hover:-translate-y-0.5">' . as_cd_img($id) . '</span>'
        . '<span class="block text-xs sm:text-sm text-gray-800 group-hover:text-brand-700 mt-1.5 leading-tight">' . h($name) . '</span>'
        . ($sub !== '' ? '<span class="block text-[11px] text-gray-500 mt-0.5">' . h($sub) . '</span>' : '')
        . '</a>';
}

/** Every month/day whose birth card is $id, as "January 1" strings. */
function as_cd_birthdays_for(string $id): array
{
    $out = [];
    $d = new DateTimeImmutable('2024-01-01');
    for ($i = 0; $i < 366; $i++) {
        if (as_cd_birth_card((int) $d->format('n'), (int) $d->format('j')) === $id) {
            $out[] = $d->format('F j');
        }
        $d = $d->modify('+1 day');
    }
    return $out;
}

/* ───────────────────────────────────────────────────────────── saving ───── */

function as_cd_save(int $userId, array $p, string $label): int
{
    $fields = ['birth_date' => $p['b']['iso']];
    return as_pf_save('as_cd_profiles', $userId, $fields, $fields, $label, '');
}

function as_cd_find_saved(int $userId, array $p): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_cd_profiles WHERE user_id = ? AND birth_date = ? ORDER BY id LIMIT 1');
    $st->execute([$userId, $p['b']['iso']]);
    return $st->fetch() ?: null;
}

function as_cd_row_params(array $row): ?array
{
    return as_cd_params(['d' => $row['birth_date']])['params'];
}

/**
 * Save the profile a visitor asked to keep before signing in
 * ($_SESSION['as_pending_cardology'], set by cardology-profile.php).
 * Returns the saved id, or 0.
 */
function claimPendingCardology(int $userId): int
{
    $pending = $_SESSION['as_pending_cardology'] ?? null;
    unset($_SESSION['as_pending_cardology']);
    if (!is_array($pending)) {
        return 0;
    }
    $p = as_cd_params($pending)['params'];
    if (!$p) {
        return 0;
    }
    return as_cd_save($userId, $p, (string) ($pending['label'] ?? ''));
}
