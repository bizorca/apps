<?php
/**
 * Place lookup (Open-Meteo geocoding, free, no key) and local birth time to UTC
 * using PHP's bundled tzdata, so historical offsets and DST rules apply.
 * No caching here: the page layer caches geocoding results.
 */

declare(strict_types=1);

/**
 * Search places by name. Returns a list of
 * ['name','admin1','country','country_code','lat','lon','timezone','label'], or [] on any failure.
 */
function as_geocode(string $query, int $count = 5): array
{
    $query = trim($query);
    if ($query === '' || !function_exists('curl_init')) return [];
    $count = max(1, min(20, $count));
    $url = 'https://geocoding-api.open-meteo.com/v1/search?' . http_build_query([
        'name' => $query, 'count' => $count, 'language' => 'en', 'format' => 'json',
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT => 'BizorcaAstrology/1.0 (+https://tools.bizorca.com/astrology)',
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (!is_string($body) || $code !== 200) return [];
    $data = json_decode($body, true);
    if (!is_array($data) || empty($data['results']) || !is_array($data['results'])) return [];
    $out = [];
    foreach ($data['results'] as $r) {
        if (!isset($r['latitude'], $r['longitude'], $r['name'])) continue;
        $tz = (string) ($r['timezone'] ?? '');
        if ($tz === '' || !in_array($tz, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) continue;
        $parts = array_values(array_unique(array_filter([
            (string) $r['name'], (string) ($r['admin1'] ?? ''), (string) ($r['country'] ?? ''),
        ], fn($p) => $p !== '')));
        $out[] = [
            'name' => (string) $r['name'],
            'admin1' => (string) ($r['admin1'] ?? ''),
            'country' => (string) ($r['country'] ?? ''),
            'country_code' => (string) ($r['country_code'] ?? ''),
            'lat' => (float) $r['latitude'],
            'lon' => (float) $r['longitude'],
            'timezone' => $tz,
            'label' => implode(', ', $parts),
        ];
    }
    return $out;
}

/**
 * Local civil date/time in $timezone to UTC.
 * $time 'H:i' or null (unknown: local noon is used).
 * Returns ['utc'=>DateTimeImmutable (UTC), 'time_known'=>bool, 'offset'=>'-05:00', 'dst'=>bool,
 *          'ambiguous'=>bool (repeated fall-back hour; the first occurrence is used),
 *          'nonexistent'=>bool (skipped spring-forward time; shifted forward by the gap)].
 * Throws InvalidArgumentException on a bad date, time or zone.
 */
function as_local_to_utc(string $date, ?string $time, string $timezone): array
{
    $timeKnown = $time !== null && trim($time) !== '';
    $time = $timeKnown ? trim($time) : '12:00';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $d) || !checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
        throw new InvalidArgumentException("Bad date: $date");
    }
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $time, $t) || (int) $t[1] > 23 || (int) $t[2] > 59) {
        throw new InvalidArgumentException("Bad time: $time");
    }
    try {
        $tz = new DateTimeZone($timezone);
    } catch (Exception $e) {
        throw new InvalidArgumentException("Bad timezone: $timezone");
    }
    $utcTz = new DateTimeZone('UTC');
    // The wall-clock reading as if it were UTC; real UTC = naive - offset.
    $naive = (new DateTimeImmutable(sprintf('%s %02d:%02d:00', $date, (int) $t[1], (int) $t[2]), $utcTz))->getTimestamp();

    // Every offset in force within two days either side of the date.
    $offsets = [$tz->getOffset(new DateTimeImmutable('@' . $naive))];
    $trans = $tz->getTransitions($naive - 2 * 86400, $naive + 2 * 86400);
    foreach ($trans ?: [] as $tr) $offsets[] = (int) $tr['offset'];
    $offsets = array_values(array_unique($offsets));

    $valid = [];
    foreach ($offsets as $o) {
        $cand = $naive - $o;
        if ($tz->getOffset(new DateTimeImmutable('@' . $cand)) === $o) $valid[] = $cand;
    }
    sort($valid);
    $ambiguous = count($valid) > 1;
    $nonexistent = false;
    if ($valid) {
        $ts = $valid[0];
    } else {
        // In a spring-forward gap: read the time with the offset from before the gap,
        // which lands the same distance after the transition (02:30 -> 03:30).
        $nonexistent = true;
        $before = $tz->getOffset(new DateTimeImmutable('@' . ($naive - 86400)));
        $ts = $naive - $before;
    }
    $utc = (new DateTimeImmutable('@' . $ts))->setTimezone($utcTz);
    $local = $utc->setTimezone($tz);
    return [
        'utc' => $utc,
        'time_known' => $timeKnown,
        'offset' => $local->format('P'),
        'dst' => $local->format('I') === '1',
        'ambiguous' => $ambiguous,
        'nonexistent' => $nonexistent,
        'local' => $local->format('Y-m-d H:i'),
    ];
}
