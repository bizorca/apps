<?php
/**
 * Forecast building for the Western pages: personal forecasts (transits to a
 * natal chart) and sun-sign horoscopes (whole-sign solar houses, the sun sign
 * as house 1). Pure functions over the engine plus a small file cache for the
 * sun-sign pages, which every visitor of a sign shares.
 *
 * Text comes from includes/forecast-meanings.php (as_fx_*); this file only
 * picks, orders, and dates it.
 */

require_once __DIR__ . '/western-chart.php';
require_once __DIR__ . '/forecast-meanings.php';

const AS_W_PERIODS = ['daily', 'weekly', 'monthly'];
const AS_W_CACHE_VERSION = 'v2';

/* ───────────────────────────────────────────────────────────── periods ───── */

/**
 * Bounds of the day, week (Monday start), or month containing $date, in $tz.
 * ['date' (normalized Y-m-d), 'start', 'end' (exclusive, DateTimeImmutable in $tz),
 *  'start_utc', 'end_utc', 'label', 'prev', 'next' (Y-m-d or null outside 1900-2100), 'days' => [Y-m-d...]]
 */
function as_w_period(string $period, string $date, string $tz): array
{
    $zone = new DateTimeZone($tz);
    $d = new DateTimeImmutable($date . ' 00:00:00', $zone);
    if ($period === 'weekly') {
        $start = $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
        $end = $start->modify('+7 days');
        $prev = $start->modify('-7 days');
        $last = $end->modify('-1 day');
        $label = $start->format('M j') . ' to ' . ($last->format('M') === $start->format('M') ? $last->format('j, Y') : $last->format('M j, Y'));
    } elseif ($period === 'monthly') {
        $start = $d->modify('first day of this month');
        $end = $start->modify('+1 month');
        $prev = $start->modify('-1 month');
        $label = $start->format('F Y');
    } else {
        $start = $d;
        $end = $d->modify('+1 day');
        $prev = $d->modify('-1 day');
        $label = $start->format('l, F j, Y');
    }
    $days = [];
    for ($x = $start; $x < $end; $x = $x->modify('+1 day')) {
        $days[] = $x->format('Y-m-d');
    }
    $utc = new DateTimeZone('UTC');
    $p = $prev->format('Y-m-d');
    $n = $end->format('Y-m-d');
    return [
        'period' => $period,
        'date' => $start->format('Y-m-d'),
        'start' => $start,
        'end' => $end,
        'start_utc' => $start->setTimezone($utc),
        'end_utc' => $end->setTimezone($utc),
        'label' => $label,
        'prev' => as_w_valid_date($p),
        'next' => as_w_valid_date($n),
        'days' => $days,
    ];
}

/** 'Y-m-d H:i' UTC from the engine to a DateTimeImmutable in $tz. */
function as_w_utc_to(string $utc, string $tz): DateTimeImmutable
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz));
}

/* ──────────────────────────────────────────────────────────── day tone ───── */

/** Which side a conjunction falls on for the day tone: by the transiting planet. */
function as_w_conj_side(string $transit): string
{
    if (in_array($transit, ['venus', 'jupiter'], true)) {
        return 'flowing';
    }
    if (in_array($transit, ['mars', 'saturn', 'pluto'], true)) {
        return 'tense';
    }
    return '';
}

/**
 * The day tone at one moment: transits to the natal chart within 1° (the Moon
 * within 3°), as as_transit_snapshot() reports them.
 * ['tone' => as_fx_day_tone(), 'flowing', 'tense', 'snapshot'].
 */
function as_w_tone_at(array $natal, DateTimeInterface $utc): array
{
    $snap = as_transit_snapshot($natal, $utc);
    $f = 0;
    $t = 0;
    foreach ($snap['aspects'] as $a) {
        $class = as_fx_aspect_class($a['type']);
        if ($class === 'conjunction') {
            $class = as_w_conj_side($a['a']);
        }
        if ($class === 'flowing') {
            $f++;
        } elseif ($class === 'tense') {
            $t++;
        }
    }
    return ['tone' => as_fx_day_tone($f, $t), 'flowing' => $f, 'tense' => $t, 'snapshot' => $snap];
}

/** Local noon of a Y-m-d day in $tz, as UTC. */
function as_w_noon_utc(string $day, string $tz): DateTimeImmutable
{
    return (new DateTimeImmutable($day . ' 12:00:00', new DateTimeZone($tz)))->setTimezone(new DateTimeZone('UTC'));
}

/**
 * The sky stored with a journal check-in: the Moon's sign and phase and the
 * day tone at local noon. ['moon_sign','moon_phase','score','flowing','tense'].
 */
function as_w_checkin_sky(array $natal, string $day, string $tz): array
{
    $r = as_w_tone_at($natal, as_w_noon_utc($day, $tz));
    return [
        'moon_sign' => $r['snapshot']['bodies']['moon']['sign'],
        'moon_phase' => $r['snapshot']['moon_phase']['name'],
        'score' => (int) $r['tone']['score'],
        'flowing' => $r['flowing'],
        'tense' => $r['tense'],
    ];
}

/* ───────────────────────────────────────────────────── slow transits ───── */

/**
 * For a slow transit already within 1° of an exact aspect at $jd, scan the
 * planet's motion to find the orb window around $jd and the exact hits in it.
 * Returns ['start' => jd|null, 'end' => jd|null, 'exact' => [jd...]].
 */
function as_w_slow_window(string $body, float $natalLon, int $angle, float $jd): array
{
    $off = function (float $t, int $target) use ($body, $natalLon): float {
        return as_e_wrap180(as_body_position($body, $t)['lon'] - $natalLon - $target);
    };
    $targets = ($angle === 0 || $angle === 180) ? [$angle] : [$angle, -$angle];
    $target = $targets[0];
    foreach ($targets as $tg) {
        if (abs($off($jd, $tg)) <= 1.05) {
            $target = $tg;
            break;
        }
    }
    $step = 2.0;
    $edge = function (int $dir) use ($off, $target, $jd, $step): ?float {
        $t = $jd;
        for ($i = 0; $i < 300; $i++) {
            $n = $t + $dir * $step;
            if (abs($off($n, $target)) > 1.0) {
                return $n;
            }
            $t = $n;
        }
        return null;
    };
    $start = $edge(-1);
    $end = $edge(1);
    $exact = [];
    $a = $start ?? $jd - 600;
    $b = $end ?? $jd + 600;
    $prevT = $a;
    $prevV = $off($a, $target);
    for ($t = $a + $step; $t <= $b + 0.001; $t += $step) {
        $v = $off($t, $target);
        if (($v < 0) !== ($prevV < 0) && abs($v - $prevV) < 90) {
            $lo = $prevT;
            $hi = $t;
            $flo = $prevV;
            for ($k = 0; $k < 30; $k++) {
                $mid = ($lo + $hi) / 2;
                $fm = $off($mid, $target);
                if (($fm < 0) === ($flo < 0)) {
                    $lo = $mid;
                    $flo = $fm;
                } else {
                    $hi = $mid;
                }
            }
            $exact[] = ($lo + $hi) / 2;
        }
        $prevT = $t;
        $prevV = $v;
    }
    return ['start' => $start, 'end' => $end, 'exact' => $exact];
}

/* ─────────────────────────────────────────────────── personal forecast ───── */

/** Importance of a transit: slow planets and the personal points first, tight orbs ahead. */
function as_w_transit_weight(string $transit, string $natal, float $orb): float
{
    $tw = ['pluto' => 10, 'neptune' => 9, 'uranus' => 8.5, 'saturn' => 8, 'jupiter' => 6.5, 'mars' => 4,
        'sun' => 3, 'venus' => 3, 'mercury' => 2.5, 'moon' => 1][$transit] ?? 1;
    $nw = ['sun' => 1.5, 'moon' => 1.5, 'asc' => 1.5, 'mc' => 1.2, 'mercury' => 0.6, 'venus' => 0.6, 'mars' => 0.6][$natal] ?? 0;
    return $tw + $nw - 0.8 * $orb;
}

/**
 * Everything the personal forecast page shows for one period.
 * $natal: as_chart() output. $per: as_w_period(). $tz: the zone to show times in.
 */
function as_w_personal_forecast(array $natal, bool $timeKnown, array $per, string $tz): array
{
    $period = $per['period'];
    $jd0 = as_julian_day($per['start_utc']);
    $jd1 = as_julian_day($per['end_utc']);
    $jdMid = ($jd0 + $jd1) / 2;
    $pad = $period === 'monthly' ? 25 : 20;
    $events = as_transit_events($natal, $per['start_utc']->modify("-$pad days"), $per['end_utc']->modify("+$pad days"));
    $s0 = $per['start_utc']->format('Y-m-d H:i');
    $s1 = $per['end_utc']->format('Y-m-d H:i');
    $cusps = $timeKnown ? ($natal['houses'] ?? null) : null;

    $natalLon = [];
    foreach (AS_BODIES as $b) {
        $natalLon[$b] = (float) $natal['bodies'][$b]['lon'];
    }
    if ($timeKnown && !empty($natal['angles'])) {
        $natalLon['asc'] = (float) $natal['angles']['asc'];
        $natalLon['mc'] = (float) $natal['angles']['mc'];
    }
    $midPos = [];
    foreach (array_slice(AS_BODIES, 0, 10) as $b) {
        $midPos[$b] = as_body_position($b, $jdMid);
    }

    $groups = [];
    $lunations = [];
    $stations = [];
    $houses = [];
    $ingresses = [];
    $moonPath = [];
    foreach ($events as $ev) {
        $in = $ev['jd'] >= $jd0 && $ev['jd'] < $jd1;
        switch ($ev['type']) {
            case 'aspect':
                if (!isset($natalLon[$ev['natal']]) || $ev['natal'] === 'north_node') {
                    break;
                }
                if ($ev['transit'] === 'moon') {
                    if ($period !== 'daily' || !$in) {
                        break;
                    }
                } else {
                    $overlap = ($ev['start'] === null || $ev['start'] < $s1) && ($ev['end'] === null || $ev['end'] >= $s0);
                    if (!$overlap) {
                        break;
                    }
                }
                $key = $ev['transit'] . '|' . $ev['natal'] . '|' . $ev['aspect'];
                if (!isset($groups[$key])) {
                    $groups[$key] = ['transit' => $ev['transit'], 'natal' => $ev['natal'], 'aspect' => $ev['aspect'], 'angle' => $ev['angle'],
                        'exact' => [], 'start' => $ev['start'], 'end' => $ev['end'], 'retrograde' => $ev['retrograde']];
                }
                $groups[$key]['exact'][] = $ev['exact_utc'];
                if ($ev['start'] !== null && ($groups[$key]['start'] === null || $ev['start'] < $groups[$key]['start'])) {
                    $groups[$key]['start'] = $ev['start'];
                }
                if ($ev['end'] !== null && $groups[$key]['end'] !== null && $ev['end'] > $groups[$key]['end']) {
                    $groups[$key]['end'] = $ev['end'];
                }
                break;
            case 'lunation':
                if ($in) {
                    $lunations[] = $ev;
                }
                break;
            case 'station':
                if ($in) {
                    $ev['natal_house'] = $cusps ? as_house_of((float) $ev['lon'], $cusps) : null;
                    $stations[] = $ev;
                }
                break;
            case 'house':
                if ($in && $ev['body'] !== 'moon') {
                    $houses[] = $ev;
                }
                break;
            case 'ingress':
                if ($in && $ev['body'] !== 'north_node') {
                    $ingresses[] = $ev;
                }
                break;
            case 'moon_sign':
                if ($in) {
                    $idx = array_search($ev['sign'], AS_SIGNS, true);
                    $ev['natal_house'] = $cusps ? as_house_of($idx * 30.0 + 0.01, $cusps) : null;
                    $moonPath[] = $ev;
                }
                break;
        }
    }

    // Slow transits within orb at the middle of the period whose exact hit lies outside the search range.
    $snapMid = as_transit_snapshot($natal, as_jd_to_datetime($jdMid));
    foreach ($snapMid['aspects'] as $a) {
        if (!in_array($a['a'], ['jupiter', 'saturn', 'uranus', 'neptune', 'pluto'], true) || !isset($natalLon[$a['b']]) || $a['b'] === 'north_node') {
            continue;
        }
        $key = $a['a'] . '|' . $a['b'] . '|' . $a['type'];
        if (isset($groups[$key])) {
            continue;
        }
        $w = as_w_slow_window($a['a'], $natalLon[$a['b']], (int) $a['angle'], $jdMid);
        $groups[$key] = ['transit' => $a['a'], 'natal' => $a['b'], 'aspect' => $a['type'], 'angle' => (int) $a['angle'],
            'exact' => array_map(fn($j) => as_jd_format($j), $w['exact']),
            'start' => $w['start'] === null ? null : as_jd_format($w['start']),
            'end' => $w['end'] === null ? null : as_jd_format($w['end']),
            'retrograde' => $midPos[$a['a']]['speed'] < 0];
    }

    $transits = [];
    foreach ($groups as $g) {
        $tl = $midPos[$g['transit']]['lon'];
        if ($g['transit'] === 'moon') {
            $tl = as_body_position('moon', as_julian_day(new DateTimeImmutable($g['exact'][0], new DateTimeZone('UTC'))))['lon'];
        }
        $sep = abs(as_e_wrap180($tl - $natalLon[$g['natal']]));
        $orb = abs($sep - $g['angle']);
        // The exact hit closest to the period.
        $best = null;
        $bestD = INF;
        foreach ($g['exact'] as $x) {
            $dj = abs(as_julian_day(new DateTimeImmutable($x, new DateTimeZone('UTC'))) - $jdMid);
            if ($dj < $bestD) {
                $bestD = $dj;
                $best = $x;
            }
        }
        $g['orb'] = $orb;
        $g['nearest_exact'] = $best;
        $g['exact_in_period'] = array_values(array_filter($g['exact'], fn($x) => $x >= $s0 && $x < $s1));
        $g['class'] = as_fx_aspect_class($g['aspect']);
        $g['weight'] = as_w_transit_weight($g['transit'], $g['natal'], $orb) + ($g['exact_in_period'] ? 0.5 : 0);
        $g['text'] = as_fx_aspect($g['transit'], $g['aspect'], $g['natal']);
        $g['duration'] = as_fx_duration($g['transit']);
        $g['approx'] = !$timeKnown && $g['natal'] === 'moon';
        $transits[] = $g;
    }
    usort($transits, fn($x, $y) => $y['weight'] <=> $x['weight']);

    // Day tones
    $tones = [];
    $sumF = 0;
    $sumT = 0;
    foreach ($per['days'] as $day) {
        $r = as_w_tone_at($natal, as_w_noon_utc($day, $tz));
        $tones[$day] = ['tone' => $r['tone'], 'flowing' => $r['flowing'], 'tense' => $r['tense']];
        $sumF += $r['flowing'];
        $sumT += $r['tense'];
        if ($period === 'daily') {
            $daySnap = $r['snapshot'];
        }
    }
    $overall = $period === 'daily' ? $tones[$per['days'][0]]['tone'] : as_fx_day_tone($sumF, $sumT);

    $moon = null;
    if ($period === 'daily') {
        $m = $daySnap['bodies']['moon'];
        $phase = $daySnap['moon_phase'];
        $moon = [
            'sign' => $m['sign'],
            'house' => $timeKnown ? $m['house'] : null,
            'phase' => $phase['name'],
            'illumination' => $phase['illumination'],
            'sign_text' => as_fx_moon_sign($m['sign']),
            'phase_text' => as_fx_moon_phase($phase['name']),
            'house_text' => $timeKnown && $m['house'] ? as_fx_house('moon', (int) $m['house']) : '',
        ];
    }

    return [
        'tone' => $overall,
        'tones' => $tones,
        'flowing' => $sumF,
        'tense' => $sumT,
        'moon' => $moon,
        'moon_path' => $moonPath,
        'transits' => $transits,
        'lunations' => $lunations,
        'stations' => $stations,
        'houses' => $houses,
        'ingresses' => $ingresses,
    ];
}

/* ─────────────────────────────────────────────────── sun-sign horoscope ───── */

function as_w_sign_index(string $sign): int
{
    $i = array_search(ucfirst(strtolower($sign)), AS_SIGNS, true);
    return $i === false ? -1 : (int) $i;
}

/** Whole-sign solar house of $signName for a reader whose sun sign index is $sunIdx. */
function as_w_solar_house(string $signName, int $sunIdx): int
{
    return ((as_w_sign_index($signName) - $sunIdx + 12) % 12) + 1;
}

function as_w_cache_dir(): ?string
{
    static $dir = false;
    if ($dir !== false) {
        return $dir;
    }
    $dir = null;
    $candidates = [];
    if (defined('TL_PRIVATE')) {
        $candidates[] = TL_PRIVATE . '/data/astrology-horoscopes';
    }
    $candidates[] = sys_get_temp_dir() . '/astrology-horoscopes';
    foreach ($candidates as $c) {
        if (is_dir($c) || @mkdir($c, 0775, true)) {
            if (is_writable($c)) {
                $dir = $c;
                break;
            }
        }
    }
    return $dir;
}

/**
 * A sun-sign horoscope for $sign (aries..pisces) and the period holding $date.
 * Days are UTC days, since every reader of a sign shares the page. Cached as JSON.
 */
function as_w_horoscope(string $sign, string $period, string $date): array
{
    $per = as_w_period($period, $date, 'UTC');
    $dir = as_w_cache_dir();
    $file = $dir ? $dir . '/' . AS_W_CACHE_VERSION . "-$period-{$per['date']}-$sign.json" : null;
    if ($file && is_file($file)) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            return $data;
        }
    }
    $data = as_w_build_horoscope($sign, $per);
    if ($file) {
        @file_put_contents($file . '.tmp', json_encode($data));
        @rename($file . '.tmp', $file);
        // Now and then, clear entries older than 90 days.
        if (random_int(1, 200) === 1) {
            foreach (glob($dir . '/*.json') ?: [] as $f) {
                if (filemtime($f) < time() - 90 * 86400) {
                    @unlink($f);
                }
            }
        }
    }
    return $data;
}

function as_w_build_horoscope(string $sign, array $per): array
{
    $period = $per['period'];
    $idx = as_w_sign_index($sign);
    $houses = [];
    for ($h = 1; $h <= 12; $h++) {
        $houses[$h] = fmod(($idx + $h - 1) * 30.0, 360.0);
    }
    // The sun sign stands in for the Sun: aspects are measured to the middle of the sign.
    $pseudo = ['bodies' => ['sun' => ['lon' => $idx * 30.0 + 15.0]], 'angles' => null, 'houses' => $houses];
    $events = as_transit_events($pseudo, $per['start_utc'], $per['end_utc']);

    $highlights = [];
    $moonPath = [];
    foreach ($events as $ev) {
        $when = $ev['utc'];
        switch ($ev['type']) {
            case 'lunation':
                $h = as_w_solar_house($ev['sign'], $idx);
                $highlights[] = ['utc' => $when, 'kind' => 'lunation',
                    'title' => ($ev['phase'] === 'new' ? 'New Moon' : 'Full Moon') . ' in ' . $ev['sign'] . ($ev['eclipse'] ? ' (' . ($ev['eclipse_kind'] === 'solar' ? 'solar eclipse' : 'lunar eclipse') . ')' : '') . ', your ' . as_w_ordinal($h) . ' house',
                    'text' => trim(as_fx_lunation($ev['phase'], $ev['sign'], (bool) $ev['eclipse']) . ' ' . as_fx_lunation_house($ev['phase'], $h))];
                break;
            case 'ingress':
                if ($ev['body'] === 'north_node') {
                    break;
                }
                if (in_array($ev['body'], ['jupiter', 'saturn', 'uranus', 'neptune', 'pluto'], true) || in_array($ev['body'], ['sun', 'mercury', 'venus', 'mars'], true)) {
                    $h = as_w_solar_house($ev['sign'], $idx);
                    $highlights[] = ['utc' => $when, 'kind' => 'ingress',
                        'title' => as_w_body_name($ev['body']) . ($ev['retrograde'] ? ' backs into ' : ' enters ') . $ev['sign'] . ', your ' . as_w_ordinal($h) . ' house',
                        'text' => trim(as_fx_house($ev['body'], $h) . ' ' . as_fx_ingress($ev['body'], $ev['sign']))];
                }
                break;
            case 'station':
                $h = as_w_solar_house($ev['sign'], $idx);
                $highlights[] = ['utc' => $when, 'kind' => 'station',
                    'title' => as_w_body_name($ev['body']) . ' turns ' . $ev['direction'] . ' in ' . $ev['sign'] . ', your ' . as_w_ordinal($h) . ' house',
                    'text' => as_fx_station($ev['body'], $ev['direction'])];
                break;
            case 'aspect':
                // The Moon is too quick for a sun-sign page, and the Sun on the
                // sign's middle reads as a birthday, which it is not for most readers.
                if ($ev['transit'] === 'moon' || ($ev['transit'] === 'sun' && $ev['aspect'] === 'conjunction')) {
                    break;
                }
                $highlights[] = ['utc' => $when, 'kind' => 'aspect', 'class' => as_fx_aspect_class($ev['aspect']),
                    'title' => as_w_body_name($ev['transit']) . ' ' . ($ev['aspect'] === 'conjunction' ? 'meets' : $ev['aspect'] . 's') . ' the heart of ' . AS_SIGNS[$idx],
                    'text' => as_fx_aspect($ev['transit'], $ev['aspect'], 'sun')];
                break;
            case 'moon_sign':
                $h = as_w_solar_house($ev['sign'], $idx);
                $moonPath[] = ['utc' => $when, 'sign' => $ev['sign'], 'house' => $h, 'theme' => as_m_houses()[$h]['theme']];
                break;
        }
    }

    $jdMid = (as_julian_day($per['start_utc']) + as_julian_day($per['end_utc'])) / 2;
    $planets = [];
    foreach (['sun', 'mercury', 'venus', 'mars'] as $b) {
        $pos = as_body_position($b, $jdMid);
        $sg = as_sign($pos['lon']);
        $h = as_w_solar_house($sg['sign'], $idx);
        $planets[] = ['body' => $b, 'sign' => $sg['sign'], 'house' => $h, 'retrograde' => $pos['retrograde'],
            'theme' => as_m_houses()[$h]['theme'], 'text' => as_fx_house($b, $h)];
    }

    $moon = null;
    if ($period === 'daily') {
        $noon = $per['start_utc']->modify('+12 hours');
        $m = as_body_position('moon', as_julian_day($noon));
        $sg = as_sign($m['lon']);
        $ph = as_moon_phase($noon);
        $h = as_w_solar_house($sg['sign'], $idx);
        $moon = ['sign' => $sg['sign'], 'house' => $h, 'theme' => as_m_houses()[$h]['theme'],
            'phase' => $ph['name'], 'illumination' => $ph['illumination'],
            'sign_text' => as_fx_moon_sign($sg['sign']), 'house_text' => as_fx_house('moon', $h), 'phase_text' => as_fx_moon_phase($ph['name'])];
    }

    return [
        'sign' => AS_SIGNS[$idx],
        'period' => $period,
        'date' => $per['date'],
        'label' => $per['label'],
        'prev' => $per['prev'],
        'next' => $per['next'],
        'intro' => as_fx_sun_sign_intro($sign, $period),
        'moon' => $moon,
        'moon_path' => $moonPath,
        'highlights' => $highlights,
        'planets' => $planets,
    ];
}
