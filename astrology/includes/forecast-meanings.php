<?php
/**
 * Forecast (transit) interpretation library.
 *
 * Text lookups for daily, weekly, and monthly forecasts: transit-to-natal
 * aspects, transits through houses (natal or whole-sign solar), Moon signs and
 * phases, lunations, sign ingresses, stations, a day-tone helper, and sun-sign
 * page openers. All functions return '' (or an empty array) for invalid keys.
 *
 * Data lives in includes/meanings/fx-*.php. Sources: docs/SOURCES-astrology.md
 * ("Forecasts").
 */

/** Load (once) and return one fx data file. */
function as_fx_data(string $name): array
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $file = __DIR__ . '/meanings/fx-' . $name . '.php';
        $cache[$name] = is_file($file) ? (require $file) : [];
    }
    return $cache[$name];
}

/** Merged transit-to-natal aspect table: [transit][class][natal] => text. */
function as_fx_aspect_table(): array
{
    static $table = null;
    if ($table === null) {
        $table = as_fx_data('aspects-a') + as_fx_data('aspects-b') + as_fx_data('aspects-c');
    }
    return $table;
}

function as_fx_transit_bodies(): array
{
    return ['moon', 'sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto'];
}

function as_fx_natal_points(): array
{
    return ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'asc', 'mc'];
}

function as_fx_signs(): array
{
    return ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];
}

/** Map an aspect type to its class: conjunction, flowing, or tense ('' if unknown). */
function as_fx_aspect_class(string $aspectType): string
{
    return match (strtolower(trim($aspectType))) {
        'conjunction' => 'conjunction',
        'sextile', 'trine' => 'flowing',
        'square', 'opposition' => 'tense',
        default => '',
    };
}

/**
 * Transit-to-natal aspect text. The stored entry is per class; a short closing
 * phrase distinguishes square from opposition and trine from sextile.
 */
function as_fx_aspect(string $transit, string $aspectType, string $natal): string
{
    $transit = strtolower(trim($transit));
    $natal = strtolower(trim($natal));
    $type = strtolower(trim($aspectType));
    $class = as_fx_aspect_class($type);
    if ($class === '') {
        return '';
    }
    $text = as_fx_aspect_table()[$transit][$class][$natal] ?? '';
    if ($text === '') {
        return '';
    }
    $tail = match ($type) {
        'square' => 'As a square, the friction tends to come from inside your own plans and pushes you toward a decision.',
        'opposition' => 'As an opposition, it tends to show up through other people, so look for the middle ground.',
        'trine' => 'As a trine, it comes easily, so put it to deliberate use rather than letting it slide by.',
        'sextile' => 'As a sextile, the opening is real but modest, and it rewards a small step.',
        default => '',
    };
    return $tail === '' ? $text : $text . ' ' . $tail;
}

/** How long a transit by this body typically stays in effect. */
function as_fx_duration(string $transit): string
{
    return match (strtolower(trim($transit))) {
        'moon' => 'a few hours',
        'sun', 'mercury' => 'a day or two',
        'venus' => 'a few days',
        'mars' => 'several days',
        'jupiter' => 'a few weeks',
        'saturn' => 'several weeks to a few months',
        'uranus', 'neptune', 'pluto' => 'a year or more',
        default => '',
    };
}

/** A transiting body (moon..pluto) moving through house 1-12. */
function as_fx_house(string $transit, int $house): string
{
    return as_fx_data('houses')[strtolower(trim($transit))][$house] ?? '';
}

/** The day's emotional weather for the Moon in a sign. */
function as_fx_moon_sign(string $sign): array
{
    return as_fx_data('lunar')['moon_sign'][strtolower(trim($sign))] ?? [];
}

/** One of the eight Moon phases ('New Moon' ... 'Waning Crescent'; case and _/- tolerant). */
function as_fx_moon_phase(string $phase): string
{
    $key = ucwords(strtolower(str_replace(['_', '-'], ' ', trim($phase))));
    return as_fx_data('lunar')['moon_phase'][$key] ?? '';
}

/** Normalize 'new' / 'New Moon' / 'full' / 'Full Moon' to new|full. */
function as_fx_lunation_key(string $phase): string
{
    $p = strtolower(trim($phase));
    if ($p === 'new' || $p === 'new moon') {
        return 'new';
    }
    if ($p === 'full' || $p === 'full moon') {
        return 'full';
    }
    return '';
}

/** New or full moon in a sign; an eclipse adds a sentence. */
function as_fx_lunation(string $phase, string $sign, bool $eclipse = false): string
{
    $p = as_fx_lunation_key($phase);
    if ($p === '') {
        return '';
    }
    $data = as_fx_data('lunar');
    $text = $data['lunation'][$p][strtolower(trim($sign))] ?? '';
    if ($text !== '' && $eclipse) {
        $text .= ' ' . $data['eclipse'][$p];
    }
    return $text;
}

/** New or full moon falling in house 1-12. */
function as_fx_lunation_house(string $phase, int $house): string
{
    $p = as_fx_lunation_key($phase);
    return $p === '' ? '' : (as_fx_data('lunar')['lunation_house'][$p][$house] ?? '');
}

/** A planet (sun..pluto) entering a sign: collective weather. */
function as_fx_ingress(string $body, string $sign): string
{
    return as_fx_data('ingress')[strtolower(trim($body))][strtolower(trim($sign))] ?? '';
}

/** A planet (mercury..pluto) stationing retrograde or direct. */
function as_fx_station(string $body, string $direction): string
{
    $d = strtolower(trim($direction));
    if ($d === 'rx' || $d === 'r') {
        $d = 'retrograde';
    } elseif ($d === 'd') {
        $d = 'direct';
    }
    return as_fx_data('misc')['station'][strtolower(trim($body))][$d] ?? '';
}

/**
 * Overall tone of a day (or period) from counts of active flowing and tense
 * aspects. Conjunctions are not counted here; callers may add a conjunction
 * to whichever side its planets suggest.
 */
function as_fx_day_tone(int $flowing, int $tense): array
{
    $flowing = max(0, $flowing);
    $tense = max(0, $tense);
    $total = $flowing + $tense;

    if ($total === 0) {
        return ['score' => 1, 'label' => 'Mostly easy', 'summary' => 'Few strong aspects are active, so the day is largely yours to shape.'];
    }
    if ($tense === 0 && $flowing >= 2) {
        return ['score' => 2, 'label' => 'Smooth', 'summary' => 'The sky is cooperative, so lean on the easy openings and get something meaningful done.'];
    }
    if ($flowing > $tense) {
        return ['score' => 1, 'label' => 'Mostly easy', 'summary' => $tense > 0
            ? 'Support outweighs friction, so a snag or two should be easy to work around.'
            : 'One helpful influence is active, which makes a good nudge to act on what you want.'];
    }
    if ($flowing === $tense) {
        return ['score' => 0, 'label' => 'Mixed', 'summary' => 'Help and friction arrive in equal measure, so use the easy openings to handle the harder moments.'];
    }
    if ($tense >= 3 && $tense >= 2 * $flowing) {
        return ['score' => -2, 'label' => 'Intense', 'summary' => 'Several pressures peak at once, so slow down, keep plans simple, and treat friction as information rather than a verdict.'];
    }
    return ['score' => -1, 'label' => 'Demanding', 'summary' => 'Friction outweighs ease, which means extra effort and patience will carry you further than force.'];
}

/** One-sentence opener for a sun-sign horoscope page. */
function as_fx_sun_sign_intro(string $sign, string $period): string
{
    return as_fx_data('misc')['sun_sign_intro'][strtolower(trim($sign))][strtolower(trim($period))] ?? '';
}
