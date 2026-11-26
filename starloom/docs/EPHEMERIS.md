# Ephemeris engine

`includes/ephemeris.php` (positions, houses, aspects, transits) and `includes/geo.php` (place lookup, local time to UTC). Plain PHP 8.2, no extensions beyond curl (geocoding only), no Composer, no Swiss Ephemeris, no shelling out. Pure functions: no DB, no output. Public names use `as_`; internal helpers use `as_e_` (other `as_` files in this app use `as_fx_` and `as_m_`).

Test: `php bin/test-ephemeris.php [-v]` (exits 1 on any failure).

## Method

All positions are geocentric, apparent, ecliptic and equinox of date, tropical. That is the same quantity JPL Horizons gives as observer ecliptic longitude/latitude (`QUANTITIES='31'`).

| Part | Source |
|---|---|
| Sun, Mercury to Neptune | VSOP87D (Bretagnon and Francou 1988, IMCCE `VSOP87D.*`), truncated, then Meeus ch. 32-33: light-time by iteration, FK5 correction, annual aberration (23.2), nutation |
| Moon | Meeus ch. 47 (truncated ELP-2000/82, 60 + 60 terms) plus nutation |
| Pluto | Meeus ch. 37 (J2000 heliocentric series, valid 1885-2099), precessed to date with Meeus 21.5/21.7, then the same light-time, aberration and nutation |
| Nutation | IAU 1980, Meeus table 22.A (63 terms); mean obliquity by Laskar (22.3) |
| Lunar node | `north_node` is the **mean** node (Meeus 47.7) plus nutation. The true (osculating) node is in `as_chart()['true_node']` and `as_body_position('true_node', $jd)`, from the Moon's position and velocity |
| Delta T | Espenak and Meeus (NASA 2006) polynomials up to 2005; observed IERS yearly values 2005-2026; held at 69.18 s after 2026 |
| Sidereal time | Meeus 12.4, apparent (plus the equation of the equinoxes) |

**Delta T deviates from the Espenak-Meeus polynomials after 2005 on purpose.** Their 2005-2050 polynomial already runs 5.6 s ahead of reality in 2025 and reaches 200 s by 2100, while JPL Horizons holds the last observed value constant for future dates. With the polynomial, the Moon was 80" off Horizons in 2099; with the observed and constant values it is under 10" everywhere. Future Delta T is unknowable either way; the choice only matters to the Moon (about 0.5" per second of Delta T).

**Truncation:** a VSOP87D term is kept when `|A| * 0.1^alpha >= 1e-8` (rad for L and B, au for R), alpha being the power of time in millennia, so 0.1 covers 1900-2100. That keeps 9,222 of 31,577 terms. The data is generated from the IMCCE files; `ephemeris-data/` totals **380 KB** (11 PHP files returning arrays; each header names its source and term count).

Not modelled: light deflection by the Sun (under 2" except right at conjunction), topocentric parallax (the Moon is geocentric, as is usual in astrology; it can sit up to 1° from where an observer sees it).

## Measured accuracy

Against JPL Horizons (DE441) at 23 dates from 1900-01-01 to 2099-12-31, all ten bodies, stored in the test file:

| Body | Max longitude error | Max latitude error |
|---|---|---|
| Sun | 0.10" | 0.03" |
| Moon | 9.6" | 2.0" |
| Mercury | 0.11" | 0.04" |
| Venus | 0.11" | 0.05" |
| Mars | 0.17" | 0.09" |
| Jupiter | 0.61" | 0.09" |
| Saturn | 0.40" | 0.03" |
| Uranus | 1.3" | 0.14" |
| Neptune | 2.5" | 0.12" |
| Pluto | 3.2" | 0.38" |

The target was 60". Event timing checked against published times: December 2026 solstice and the 2026-12-09 new moon within 1 minute; Mercury's 2025 retrograde and direct stations within 1 minute; the 2025-03-14 full moon to the minute. Eclipse flags are right for the seven 2024-2025 lunations tested.

Houses: Raphael's table of houses (London, sidereal time 0h) matched for Asc and Placidus 11, 12, 2, 3; Einstein's chart (Astro-Databank, AA rating) matches Asc 11°38' Cancer and MC 12°50' Pisces to under 1'; for three charts (Chicago, Sydney, Reykjavik) the Asc lies on the eastern horizon and the MC on the upper meridian (independent horizontal-coordinate check, within 0.001°), and the Placidus cusps agree with a separate bisection solver to under 0.001".

Speed (PHP 8.5, Apple laptop): `as_chart` about 2 ms; `as_transit_events` over 31 days about 80 ms (worst of 24 months tested), 365 days about 0.8 s.

## Function contract

```php
const AS_BODIES = ['sun','moon','mercury','venus','mars','jupiter','saturn','uranus','neptune','pluto','north_node'];
const AS_SIGNS  = ['Aries', ..., 'Pisces'];
const AS_HOUSE_SYSTEMS = ['placidus','koch','porphyry','equal','whole_sign'];

as_julian_day(DateTimeInterface $utc): float            // JD (UT)
as_body_position(string $body, float $jdUt): array       // ['lon'=>0-360,'lat','speed'=>deg/day,'retrograde'=>bool]; also accepts 'true_node'
as_sign(float $lon): array                               // ['sign'=>'Aries','index'=>0,'degree'=>12.345,'dms'=>"12°20'"] (minutes floored)

as_chart(DateTimeInterface $utc, ?float $lat = null, ?float $lon = null, string $houseSystem = 'placidus'): array
// 'jd', 'utc' ('Y-m-d H:i:s'),
// 'bodies' => key => ['lon','lat','speed','retrograde','sign','sign_index','degree','dms','house' (int|null)] for every AS_BODIES key,
// 'true_node' => same shape (extra; not in AS_BODIES),
// 'angles' => ['asc','mc','dsc','ic'] or null, 'houses' => [1=>..., 12=>...] or null,
// 'house_system' => the system actually used (null without a place), 'house_note' => '' or why it fell back,
// 'aspects' => as_aspects() among the bodies plus asc and mc,
// 'elements' => ['Fire','Earth','Air','Water' => n], 'modalities' => ['Cardinal','Fixed','Mutable' => n]
//   (Sun to Pluto, plus the Asc when there is one; the node is not counted)

as_aspects(array $bodiesA, ?array $bodiesB = null, ?array $orbs = null): array
// each ['a','b','type','angle','orb' (abs deg),'applying'], sorted by orb.
// Orbs (AS_DEFAULT_ORBS): conjunction/opposition 8, square/trine 7, sextile 5, +2 with Sun or Moon,
// 3 for any pair with a node or an angle. $orbs overrides keys: 'conjunction'...'opposition',
// 'luminary_bonus', 'point'. Within A, angle-angle and angle-node pairs are skipped.
// With B, B is treated as fixed (natal) when judging 'applying'.

as_transit_events(array $natalChart, DateTimeInterface $startUtc, DateTimeInterface $endUtc): array
// Sorted by time. Every event has 'jd', 'type', 'utc' ('Y-m-d H:i', rounded to the minute):
//   aspect    transit (sun..pluto, Moon included), natal (AS_BODIES key, 'asc' or 'mc'), aspect, angle,
//             exact_utc, start, end (1° orb window, may lie outside the range; null if over 600 days), retrograde
//   ingress   body (sun, mercury..pluto, north_node), sign (the sign entered), retrograde
//   house     body (sun..pluto), house (the house entered), retrograde — only when the natal chart has houses
//   station   body (mercury..pluto), direction ('retrograde'|'direct'), sign, lon, degree
//   lunation  phase ('new'|'full'), sign, degree, lon, natal_house (or null), eclipse (bool), eclipse_kind
//             ('solar' | 'lunar' (umbral) | 'lunar_penumbral' | null)
//   moon_sign sign
// A retrograde loop gives one aspect event per exact hit (three hits = three events, each with the same window).

as_transit_snapshot(array $natalChart, DateTimeInterface $utc): array
// ['jd','utc','bodies' (as_chart shape; 'house' is the NATAL house),'aspects' (transit sun..pluto to natal
//  bodies, asc, mc; orb <= 1°, Moon <= 3°),'moon_phase']

as_moon_phase(DateTimeInterface $utc): array
// ['name' (New Moon, Waxing Crescent, First Quarter, Waxing Gibbous, Full Moon, Waning Gibbous, Last Quarter,
//  Waning Crescent; 45° bins centred on 0/90/180/270),'angle' (Moon minus Sun, 0-360),'illumination' (0-1)]
```

Also public: `as_houses($jdUt, $lat, $lon, $system)` (angles, cusps, `armc`, `obliquity`, `system`, `note`), `as_house_of($lon, $cusps)`, `as_delta_t($jdUt)`, `as_obliquity($jdUt)`, `as_sidereal_time($jdUt)`, `as_jd_to_datetime($jd)`, `as_jd_format($jd, $fmt)`.

### geo.php

```php
as_geocode(string $query, int $count = 5): array
// Open-Meteo geocoding; list of ['name','admin1','country','country_code','lat','lon','timezone','label'].
// 5 s timeout, [] on any failure, results without a valid PHP timezone dropped. No caching.

as_local_to_utc(string $date, ?string $time, string $timezone): array
// ['utc'=>DateTimeImmutable UTC,'time_known','offset'=>'-05:00','dst','ambiguous','nonexistent','local'=>'Y-m-d H:i']
// Unknown time = local noon. Ambiguous fall-back hour: first occurrence. Nonexistent spring-forward
// time: shifted forward by the gap (02:30 -> 03:30, see 'local'). Throws InvalidArgumentException on bad input.
```

## Notes for page builders

- Longitudes are east-positive (Open-Meteo already returns them that way; west is negative).
- Unknown birth time: pass local noon and no lat/lon. You get no houses or angles, and the Moon can be up to about 6.5° off, so flag it as approximate.
- Placidus and Koch fall back to Porphyry above 66.5° latitude; show `house_note` when it is not empty.
- `north_node` is the mean node and is always retrograde; the south node is `lon + 180`.
- A natal chart saved as JSON from `as_chart()` can be passed straight back into the transit functions; they read only `bodies[*]['lon']`, `angles` and `houses`.
- Pluto's series is rated 1885-2099 and VSOP87 was truncated for 1900-2100. Dates outside that still work but lose accuracy slowly.
- Speeds are numerical derivatives (±3 h, Moon ±1 h); a body within a day of a station can show the wrong `retrograde` flag by a hair.
