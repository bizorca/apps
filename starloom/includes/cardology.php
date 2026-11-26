<?php
/**
 * Cardology engine (playing-card astrology, Olney H. Richmond's "Order of the
 * Magi" system as popularized by Robert Lee Camp).
 *
 * Pure functions: no database, no output, no globals. Method, sources, and
 * every judgment call are in docs/CARDOLOGY.md; bin/test-cardology.php checks
 * the results against published reference values.
 *
 * Card ids:  'AH','2H',...,'10H','JH','QH','KH' (hearts), then C, D, S; 'JOKER'.
 * Spreads:   a list of 52 card ids. Index 0..48 is the 7x7 grid, laid right to
 *            left and top to bottom (index 0 = top right). Rows top to bottom
 *            and columns right to left are Mercury, Venus, Mars, Jupiter,
 *            Saturn, Uranus, Neptune. Index 49..51 is the crown ("sun line"),
 *            right to left above the Mars, Jupiter, and Saturn columns.
 *            Reading order is index order, wrapping from 51 back to 0.
 * Spread n:  the natural (Spirit) order quadrated n times; n = 1 is the Life
 *            Spread, and the yearly spread for age A is spread A + 1. Spread 90
 *            equals spread 0 (Richmond's 90-quadrate cycle).
 */

const AS_CD_PLANETS = ['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune'];
const AS_CD_FIXED = ['JH', '8C', 'KS'];
const AS_CD_SEMI_FIXED = ['AC' => '2H', '2H' => 'AC', '7D' => '9H', '9H' => '7D'];

// --- Cards -----------------------------------------------------------------

/** The 52 card ids in natural (solar value) order, AH = index 0. */
function as_cd_natural_order(): array
{
    static $order = null;
    if ($order === null) {
        $order = [];
        foreach (['H', 'C', 'D', 'S'] as $s) {
            foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $r) {
                $order[] = $r . $s;
            }
        }
    }
    return $order;
}

/** id => ['id','rank','suit','name','solar_value'] for all 52 cards plus the Joker. */
function as_cd_cards(): array
{
    static $cards = null;
    if ($cards !== null) {
        return $cards;
    }
    $rankNames = ['A' => 'Ace', '2' => 'Two', '3' => 'Three', '4' => 'Four', '5' => 'Five',
        '6' => 'Six', '7' => 'Seven', '8' => 'Eight', '9' => 'Nine', '10' => 'Ten',
        'J' => 'Jack', 'Q' => 'Queen', 'K' => 'King'];
    $suitNames = ['H' => 'hearts', 'C' => 'clubs', 'D' => 'diamonds', 'S' => 'spades'];
    $cards = [];
    foreach (as_cd_natural_order() as $i => $id) {
        $rank = substr($id, 0, -1);
        $suit = $suitNames[substr($id, -1)];
        $cards[$id] = [
            'id' => $id,
            'rank' => $rank,
            'suit' => $suit,
            'name' => $rankNames[$rank] . ' of ' . ucfirst($suit),
            'solar_value' => $i + 1,
        ];
    }
    $cards['JOKER'] = ['id' => 'JOKER', 'rank' => null, 'suit' => null, 'name' => 'Joker', 'solar_value' => 0];
    return $cards;
}

function as_cd_card_name(string $id): string
{
    return as_cd_cards()[$id]['name'] ?? $id;
}

/** Richmond's solar value: 55 - (2 x month + day). 0 = the Joker (December 31). */
function as_cd_solar_value(int $month, int $day): int
{
    return 55 - (2 * $month + $day);
}

function as_cd_birth_card(int $month, int $day): string
{
    $v = as_cd_solar_value($month, $day);
    if ($v === 0) {
        return 'JOKER';
    }
    if ($v < 0 || $v > 52 || !checkdate($month, $day, 2024)) {
        throw new InvalidArgumentException("Invalid birth date: $month-$day");
    }
    return as_cd_natural_order()[$v - 1];
}

/** 'fixed', 'semi-fixed', or null. */
function as_cd_family(string $id): ?string
{
    if (in_array($id, AS_CD_FIXED, true)) {
        return 'fixed';
    }
    return isset(AS_CD_SEMI_FIXED[$id]) ? 'semi-fixed' : null;
}

// --- Spreads ---------------------------------------------------------------

/**
 * One quadration, as Richmond gives it in The Mystic Test Book (1893),
 * sections 13-16. $cards is the book from top to bottom; returns the new book
 * from top to bottom, which is also the new spread in layout order.
 *
 * 1. Deal three cards at a time, keeping their order, to the heart, club,
 *    diamond, and spade piles, four rounds; then one card to each pile.
 * 2. Pile the quarters onto the heart pile (spades on top).
 * 3. Deal one card at a time around the four quarters, thirteen each.
 * 4. Gather onto the heart pile again; the top card is laid first.
 */
function as_cd_quadrate(array $cards): array
{
    $piles = [[], [], [], []]; // each pile bottom -> top
    $i = 0;
    for ($round = 0; $round < 4; $round++) {
        for ($p = 0; $p < 4; $p++) {
            // A block of three taken from the top keeps its top card on top.
            $piles[$p][] = $cards[$i + 2];
            $piles[$p][] = $cards[$i + 1];
            $piles[$p][] = $cards[$i];
            $i += 3;
        }
    }
    for ($p = 0; $p < 4; $p++) {
        $piles[$p][] = $cards[$i++];
    }
    $book = as_cd_gather($piles);

    $piles = [[], [], [], []];
    foreach ($book as $k => $c) {
        $piles[$k % 4][] = $c;
    }
    return as_cd_gather($piles);
}

/** Stack the spade, diamond, and club piles onto the heart pile; top -> bottom. */
function as_cd_gather(array $piles): array
{
    $book = [];
    foreach ([3, 2, 1, 0] as $p) {
        foreach (array_reverse($piles[$p]) as $c) {
            $book[] = $c;
        }
    }
    return $book;
}

/** Spread $n (natural order quadrated $n times, n mod 90). Cached. */
function as_cd_spread(int $n): array
{
    static $spreads = null;
    if ($spreads === null) {
        $spreads = [as_cd_natural_order()];
        for ($k = 1; $k < 90; $k++) {
            $spreads[$k] = as_cd_quadrate($spreads[$k - 1]);
        }
    }
    return $spreads[(($n % 90) + 90) % 90];
}

/** The Spirit (natural) Spread. */
function as_cd_spirit_spread(): array
{
    return as_cd_spread(0);
}

/** The Life Spread (one quadration of the natural order). */
function as_cd_life_spread(): array
{
    return as_cd_spread(1);
}

/** The yearly spread for an age (age 0 = the Life Spread). */
function as_cd_year_spread(int $age): array
{
    return as_cd_spread($age + 1);
}

/** Planet names for a spread index: ['index','row','col','label','crown']. */
function as_cd_position(int $index): array
{
    if ($index >= 49) {
        $col = AS_CD_PLANETS[2 + ($index - 49)]; // Mars, Jupiter, Saturn
        return ['index' => $index, 'row' => 'Sun', 'col' => $col, 'label' => 'Sun/' . $col, 'crown' => true];
    }
    $row = AS_CD_PLANETS[intdiv($index, 7)];
    $col = AS_CD_PLANETS[$index % 7];
    return ['index' => $index, 'row' => $row, 'col' => $col, 'label' => $row . '/' . $col, 'crown' => false];
}

/** The $n cards that follow $id in a spread's reading order. */
function as_cd_cards_after(array $spread, string $id, int $n): array
{
    $i = array_search($id, $spread, true);
    if ($i === false) {
        return [];
    }
    $out = [];
    for ($k = 1; $k <= $n; $k++) {
        $out[] = $spread[($i + $k) % 52];
    }
    return $out;
}

/** The card just before $id in reading order (the "Moon card"). */
function as_cd_card_before(array $spread, string $id): ?string
{
    $i = array_search($id, $spread, true);
    return $i === false ? null : $spread[($i + 51) % 52];
}

// --- Signs and ruling cards -------------------------------------------------

/** Sign start dates, matching getWesternSign() in western-astrology.php. */
function as_cd_sign_starts(): array
{
    return [
        'Capricorn' => [12, 22], 'Aquarius' => [1, 20], 'Pisces' => [2, 19], 'Aries' => [3, 21],
        'Taurus' => [4, 20], 'Gemini' => [5, 21], 'Cancer' => [6, 21], 'Leo' => [7, 23],
        'Virgo' => [8, 23], 'Libra' => [9, 23], 'Scorpio' => [10, 23], 'Sagittarius' => [11, 22],
    ];
}

function as_cd_sun_sign(int $month, int $day): string
{
    $md = $month * 100 + $day;
    $sign = 'Capricorn';
    foreach (as_cd_sign_starts() as $name => [$m, $d]) {
        if ($name !== 'Capricorn' && $md >= $m * 100 + $d) {
            $sign = $name;
        }
    }
    return $md >= 1222 ? 'Capricorn' : $sign;
}

/**
 * Signs whose ruler applies to a birthday: one sign, or two on a cusp. A cusp
 * day is the first day of a sign or the day before it, because the Sun's
 * ingress moves across those two days from year to year.
 */
function as_cd_signs_for_date(int $month, int $day): array
{
    $sign = as_cd_sun_sign($month, $day);
    $starts = as_cd_sign_starts();
    $names = array_keys($starts);
    [$sm, $sd] = $starts[$sign];
    if ($month === $sm && $day === $sd) {
        $prev = $names[(array_search($sign, $names, true) + 11) % 12];
        return [$prev, $sign];
    }
    $next = $names[(array_search($sign, $names, true) + 1) % 12];
    $nextStart = (new DateTimeImmutable(sprintf('2023-%02d-%02d', $starts[$next][0], $starts[$next][1])))->modify('-1 day');
    if ((int) $nextStart->format('n') === $month && (int) $nextStart->format('j') === $day) {
        return [$sign, $next];
    }
    return [$sign];
}

/** Ruling planets by sign, as cardology uses them (Scorpio has two). */
function as_cd_sign_rulers(): array
{
    return [
        'Aries' => ['Mars'], 'Taurus' => ['Venus'], 'Gemini' => ['Mercury'], 'Cancer' => ['Moon'],
        'Leo' => ['Sun'], 'Virgo' => ['Mercury'], 'Libra' => ['Venus'], 'Scorpio' => ['Mars', 'Pluto'],
        'Sagittarius' => ['Jupiter'], 'Capricorn' => ['Saturn'], 'Aquarius' => ['Uranus'], 'Pisces' => ['Neptune'],
    ];
}

/** Steps from the birth card in the Life Spread for each ruling planet. */
function as_cd_planet_offset(string $planet): int
{
    return ['Sun' => 0, 'Moon' => -1, 'Mercury' => 1, 'Venus' => 2, 'Mars' => 3, 'Jupiter' => 4,
        'Saturn' => 5, 'Uranus' => 6, 'Neptune' => 7, 'Pluto' => 8][$planet];
}

/**
 * Ruling cards with their reasons: list of ['card','planet','sign'].
 * Leo (Sun) gives the birth card itself; Cancer (Moon) gives the card before
 * the birth card; the Joker rules itself.
 */
function as_cd_ruling_detail(int $month, int $day): array
{
    $birth = as_cd_birth_card($month, $day);
    if ($birth === 'JOKER') {
        return [['card' => 'JOKER', 'planet' => null, 'sign' => 'Capricorn']];
    }
    $life = as_cd_life_spread();
    $pos = array_search($birth, $life, true);
    $rulers = as_cd_sign_rulers();
    $out = [];
    $seen = [];
    foreach (as_cd_signs_for_date($month, $day) as $sign) {
        foreach ($rulers[$sign] as $planet) {
            $card = $life[(($pos + as_cd_planet_offset($planet)) % 52 + 52) % 52];
            if (!isset($seen[$card])) {
                $seen[$card] = true;
                $out[] = ['card' => $card, 'planet' => $planet, 'sign' => $sign];
            }
        }
    }
    return $out;
}

function as_cd_ruling_cards(int $month, int $day): array
{
    return array_column(as_cd_ruling_detail($month, $day), 'card');
}

// --- Karma and profile -------------------------------------------------------

/**
 * Lifetime karma cards. 'displaces': the Spirit-spread card whose place the
 * birth card takes in the Life Spread (the first karma card, a debt or
 * challenge). 'displaced_by': the Life-spread card sitting in the birth card's
 * Spirit place (the second karma card, a gift owed). Fixed cards and the Joker
 * have none.
 */
function as_cd_karma(string $id): array
{
    if ($id === 'JOKER' || as_cd_family($id) === 'fixed') {
        return ['displaces' => [], 'displaced_by' => []];
    }
    $spirit = as_cd_spirit_spread();
    $life = as_cd_life_spread();
    return [
        'displaces' => [$spirit[array_search($id, $life, true)]],
        'displaced_by' => [$life[array_search($id, $spirit, true)]],
    ];
}

function as_cd_profile(int $month, int $day): array
{
    $birth = as_cd_birth_card($month, $day);
    $profile = [
        'birth' => $birth,
        'birth_name' => as_cd_card_name($birth),
        'solar_value' => as_cd_solar_value($month, $day),
        'sign' => as_cd_sun_sign($month, $day),
        'cusp' => count(as_cd_signs_for_date($month, $day)) > 1,
        'ruling' => as_cd_ruling_cards($month, $day),
        'ruling_detail' => as_cd_ruling_detail($month, $day),
        'karma' => as_cd_karma($birth),
        'family' => $birth === 'JOKER' ? null : as_cd_family($birth),
        'semi_fixed_partner' => AS_CD_SEMI_FIXED[$birth] ?? null,
        'life_spread_position' => null,
        'spirit_spread_position' => null,
        'life_cards' => null,
    ];
    if ($birth === 'JOKER') {
        return $profile;
    }
    $life = as_cd_life_spread();
    $profile['life_spread_position'] = as_cd_position(array_search($birth, $life, true));
    $profile['spirit_spread_position'] = as_cd_position(array_search($birth, as_cd_spirit_spread(), true));
    $next = as_cd_cards_after($life, $birth, 9);
    $cards = ['moon' => as_cd_card_before($life, $birth)];
    foreach (AS_CD_PLANETS as $k => $planet) {
        $cards[strtolower($planet)] = $next[$k];
    }
    $cards['pluto'] = $next[7];
    $cards['result'] = $next[8];
    $profile['life_cards'] = $cards;
    return $profile;
}

// --- Dates ---------------------------------------------------------------------

/** The birthday in a given year; February 29 falls on February 28 in common years. */
function as_cd_birthday_in(int $year, int $month, int $day): DateTimeImmutable
{
    if ($month === 2 && $day === 29 && !checkdate(2, 29, $year)) {
        $day = 28;
    }
    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
}

/** Completed years on $today for someone born $year-$month-$day. */
function as_cd_age(int $year, int $month, int $day, DateTimeInterface $today): int
{
    $y = (int) $today->format('Y');
    $todayDate = new DateTimeImmutable($today->format('Y-m-d'));
    return $todayDate < as_cd_birthday_in($y, $month, $day) ? $y - $year - 1 : $y - $year;
}

/**
 * The seven 52-day periods of the year that starts on the birthday in
 * $startYear. Each starts 52 days after the last; Neptune runs to the day
 * before the next birthday (53 or 54 days).
 */
function as_cd_periods(int $month, int $day, int $startYear): array
{
    $start = as_cd_birthday_in($startYear, $month, $day);
    $next = as_cd_birthday_in($startYear + 1, $month, $day);
    $out = [];
    foreach (AS_CD_PLANETS as $k => $planet) {
        $s = $start->modify('+' . (52 * $k) . ' days');
        $e = $k === 6 ? $next->modify('-1 day') : $s->modify('+51 days');
        $out[] = [
            'planet' => $planet,
            'start' => $s->format('n-j'),
            'end' => $e->format('n-j'),
            'start_date' => $s->format('Y-m-d'),
            'end_date' => $e->format('Y-m-d'),
            'days' => (int) $s->diff($e)->days + 1,
        ];
    }
    return $out;
}

// --- Yearly spreads -----------------------------------------------------------

/**
 * Cards for one year of life (birthday to birthday).
 *
 * In the yearly spread for $age: the seven period cards are the seven cards
 * after the birth card, then Pluto and Result. Long Range comes from the
 * seven-year spread (spread floor(age/7) + 1), counting (age mod 7) + 1 cards
 * from the birth card. Environment is the yearly card sitting in the birth
 * card's Life Spread place; Displacement is the Life Spread card whose place
 * the birth card occupies this year (none for the fixed cards).
 *
 * Period dates use $birthYear + $age when $birthYear is given, else a common
 * (non-leap) reference year, so 'start_date'/'end_date' are only meaningful
 * with a real birth year.
 */
function as_cd_year(int $month, int $day, int $age, ?int $birthYear = null): array
{
    if ($age < 0) {
        throw new InvalidArgumentException('Age must be 0 or more');
    }
    $birth = as_cd_birth_card($month, $day);
    $startYear = $birthYear !== null ? $birthYear + $age : 2025;
    $periods = as_cd_periods($month, $day, $startYear);
    $out = [
        'age' => $age,
        'birth' => $birth,
        'spread_index' => ($age + 1) % 90,
        'long_range' => null, 'pluto' => null, 'result' => null,
        'environment' => null, 'displacement' => null,
        'periods' => [],
        'seven_year' => null,
        'supported' => $birth !== 'JOKER',
    ];
    if ($birth === 'JOKER') {
        foreach ($periods as $p) {
            $out['periods'][] = ['card' => null] + $p;
        }
        return $out;
    }
    $year = as_cd_year_spread($age);
    $next = as_cd_cards_after($year, $birth, 9);
    foreach ($periods as $k => $p) {
        $out['periods'][] = ['planet' => $p['planet'], 'card' => $next[$k]] + $p;
    }
    $out['pluto'] = $next[7];
    $out['result'] = $next[8];
    $sevenIndex = intdiv($age, 7) + 1;
    $seven = as_cd_spread($sevenIndex);
    $sevenCards = as_cd_cards_after($seven, $birth, 9);
    $out['long_range'] = $sevenCards[$age % 7];
    $life = as_cd_life_spread();
    $fixed = as_cd_family($birth) === 'fixed';
    if (!$fixed) {
        $out['environment'] = $year[array_search($birth, $life, true)];
        $out['displacement'] = $life[array_search($birth, $year, true)];
    }
    // The seven-year spread these Long Range cards come from.
    $out['seven_year'] = [
        'cycle' => intdiv($age, 7),
        'ages' => [7 * intdiv($age, 7), 7 * intdiv($age, 7) + 6],
        'spread_index' => $sevenIndex % 90,
        'year_in_cycle' => ($age % 7) + 1,
        'planet' => AS_CD_PLANETS[$age % 7],
        'cards' => array_slice($sevenCards, 0, 7),
        'pluto' => $sevenCards[7],
        'result' => $sevenCards[8],
        'environment' => $fixed ? null : $seven[array_search($birth, $life, true)],
        'displacement' => $fixed ? null : $life[array_search($birth, $seven, true)],
    ];
    return $out;
}

/**
 * Where someone is today: age, this year's cards, and the current 52-day
 * period. $year/$month/$day is the birth date.
 */
function as_cd_current(int $year, int $month, int $day, DateTimeInterface $today): array
{
    $age = as_cd_age($year, $month, $day, $today);
    if ($age < 0) {
        throw new InvalidArgumentException('Date is before the birth date');
    }
    $spread = as_cd_year($month, $day, $age, $year);
    $todayStr = $today->format('Y-m-d');
    $current = null;
    foreach ($spread['periods'] as $p) {
        if ($todayStr >= $p['start_date'] && $todayStr <= $p['end_date']) {
            $current = $p;
            break;
        }
    }
    $first = $spread['periods'][0]['start_date'];
    return [
        'age' => $age,
        'year_start' => $first,
        'year_end' => $spread['periods'][6]['end_date'],
        'day_of_year' => (int) (new DateTimeImmutable($first))->diff(new DateTimeImmutable($todayStr))->days + 1,
        'spread' => $spread,
        'period' => $current,
    ];
}

// --- Daily cards ----------------------------------------------------------------

/**
 * Daily cards.
 *
 * 'calendar_card' is Richmond's card of the day: the same card a person born
 * on that date would have (traditional; the same for everyone).
 *
 * 'personal' is a modern method (not in Richmond or Camp's published books),
 * the one free calculators commonly use: each week of life since birth moves
 * to the next spread (week 0 = the Life Spread), and the seven cards after the
 * birth card in that spread fall on Monday through Sunday. It needs the birth
 * date, so it is null without $birthDate or for the Joker.
 */
function as_cd_daily(string $birthId, DateTimeInterface $date, ?DateTimeInterface $birthDate = null): ?array
{
    if (!isset(as_cd_cards()[$birthId])) {
        return null;
    }
    $d = new DateTimeImmutable($date->format('Y-m-d'));
    $out = [
        'date' => $d->format('Y-m-d'),
        'calendar_card' => as_cd_birth_card((int) $d->format('n'), (int) $d->format('j')),
        'personal' => null,
        'method' => 'Calendar card: Richmond (traditional). Personal card: weekly spreads, a modern method.',
    ];
    if ($birthDate === null || $birthId === 'JOKER') {
        return $out;
    }
    $b = new DateTimeImmutable($birthDate->format('Y-m-d'));
    if ($d < $b) {
        return $out;
    }
    $weeks = intdiv((int) $b->diff($d)->days, 7);
    $weekday = (int) $d->format('N') - 1; // Monday = 0
    $spreadIndex = ($weeks + 1) % 90;
    $out['personal'] = [
        'card' => as_cd_cards_after(as_cd_spread($spreadIndex), $birthId, 7)[$weekday],
        'planet' => AS_CD_PLANETS[$weekday],
        'weekday' => $d->format('l'),
        'weeks_lived' => $weeks,
        'spread_index' => $spreadIndex,
    ];
    return $out;
}
