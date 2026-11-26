# Moon calendar and planetary hours

Engine: `includes/moon.php` (pure functions, `as_mn_` prefix, no DB, no output), built on `includes/ephemeris.php`. Page helpers: `includes/moon-pages.php` (URL params, SVG disc, place picker, home place, journal, `claimPendingMoon()`). Text: `includes/meanings/mn-signs.php`, `mn-phases.php`, `mn-planets.php` (sources in `docs/SOURCES-moon.md`).

Test: `php bin/test-moon.php [-v] [--db]` (exits 1 on any failure; `--db` runs the journal, home place, and claim checks inside a rolled-back transaction).

## Pages

| Page | URL | What it shows |
|---|---|---|
| `moon.php` | `?y=&m=&tz=[&lat=&lon=&place=][&vc=m]` | Month grid (a list on phones): each day's disc and sign at local noon, exact phase times, ingresses, eclipses, void days; the month's events in order; coming eclipses |
| `moon-day.php` | `?d=YYYY-MM-DD&tz=...` | Phase, % lit, sign and what it favors, phase text, almanac garden note, the day's events, planetary hours (if a place is known), the journal form (POST saves) |
| `planetary-hours.php` | `?lat=&lon=&tz=&place=[&d=]` | Sunrise, sunset, the 24 hours, the current hour live, each planet's uses; POST saves the place as home |
| `moon-journal.php` | signed in | Entries, mood by phase, by waxing and waning, and by sign; home place (clear); delete entries |
| `templates/moon-today-card.php` | partial | Phase, % lit, sign, void now, next exact phase, current planetary hour (needs a home place) |

All computing pages are GET-only and never start a session. Without `tz` the month and day pages reload once with the browser's zone (`as_pf_tz_script()`); without JavaScript they show UTC. A signed-in person's home place (`as_moon_home`) fills in a missing place and zone. Signed-out saves (a journal entry or a home place) wait in `$_SESSION['as_pending_moon']` until `auth-return.php` calls `claimPendingMoon($userId)`, which returns `'journal'`, `'home'`, or null.

Tables (migration `008_moon.sql`): `as_moon_home` (one row per person) and `as_moon_journal` (one row per person per local date; mood 1-5 optional; the Moon's phase, sign, and illumination at local noon stored with it).

## Method

**Positions.** Apparent geocentric longitudes of date from the ephemeris (Moon within 10" of JPL Horizons, Sun within 0.1"). Elongation is Moon minus Sun longitude.

**Exact phases.** The elongation is sampled once a day; each crossing of 0°, 90°, 180°, and 270° is refined with the Illinois variant of regula falsi on the full ephemeris (not an interpolation) to about 0.1 s. This is the definition USNO and Espenak use (equal apparent longitude for the New Moon, and so on), so no mean-lunation series is involved.

**Illumination and the disc.** `as_moon_phase()` (Meeus 48.2-48.3, from the true phase angle). The SVG disc draws the lit limb as a half circle and the terminator as a half ellipse with semi-axis r·|2k − 1|, k being the illuminated fraction. Waxing is lit on the right; when the URL's latitude is south of the equator the disc is mirrored. Each calendar day shows the Moon at local noon, the usual calendar convention. The eight phase names are 45° slices of elongation centred on the four exact phases and the four midpoints, so "Full Moon" covers about 1.8 days.

**Ingresses.** Moon longitude sampled every 6 hours; each sign boundary crossing refined the same way (the Moon is never retrograde).

**Void of course.** From the Moon's last exact Ptolemaic aspect (conjunction, sextile, square, trine, opposition) in a sign until it enters the next sign. With no aspect in the sign, the whole sign is void. **Default: the traditional rule, the Sun through Saturn**, as William Lilly counted it (Christian Astrology, 1647; the visible planets only). `vc=m` adds Uranus, Neptune, and Pluto (the modern rule used by most current calendars); the month page links both ways. Aspects are exact (zero orb): Lilly's own definition uses the planets' orbs ("moieties"), which makes void periods shorter and is rarely used today; the exact-aspect rule is the one modern void-of-course tables follow. Planet longitudes over each sign period are interpolated quadratically from three exact positions (error well under 1"); the Moon is exact. The test checks that every period ends on an ingress and starts on an exact aspect within 2".

**Eclipses.** Meeus, Astronomical Algorithms ch. 54, at every lunation: reject when |sin F| > 0.36, then the time of greatest eclipse, γ (gamma), and u from the chapter's series. Solar: |γ| < 0.9972 is central (total if u < 0, annular if u > 0.0047, hybrid between when u < 0.00464·√(1 − γ²)); up to 0.9972 + |u| non-central total or annular; up to 1.5433 + u partial (magnitude given). Lunar: penumbral magnitude (1.5573 + u − |γ|)/0.5450, umbral (1.0128 − u − |γ|)/0.5450; total at umbral ≥ 1, partial above 0, else penumbral. Times are converted TD to UT with the ephemeris's ΔT. **Checked:** exactly the 16 eclipses of 2024-2027 in Espenak's table (which follows NASA's Five Millennium Canon), each with the right date and type, and no extra ones; plus Meeus's worked example 54.a (1993 May 21 partial solar, γ = 1.1348, u = 0.0097). Meeus quotes his times of greatest eclipse as good to a few minutes, so the pages label the eclipse by its date and type and give the time as "greatest eclipse" without seconds. Visibility from the viewer's place is not computed.

**Folk Full Moon names.** The North American names popularized by the Old Farmer's Almanac and the Maine Farmer's Almanac (Wolf, Snow, Worm, Pink, Flower, Strawberry, Buck, Sturgeon, Corn, Hunter's, Beaver, Cold), by the month of the Full Moon in the viewer's zone. The Harvest Moon is the Full Moon nearest the September equinox (solved from the Sun's longitude) and replaces its month's name; the Hunter's Moon is the next one. An October Full Moon that is neither is the "Falling Leaves Moon". A second Full Moon in one calendar month is also flagged as a Blue Moon (the calendar-month definition). These are Northern Hemisphere names.

**Sunrise and sunset.** The moments the Sun's centre is at altitude −0.8333° (34' refraction plus 16' semidiameter, the convention of NOAA's Solar Calculator and Meeus ch. 15), at sea level, for a geocentric observer. Altitude comes from the ephemeris Sun's apparent RA and declination and the apparent sidereal time. The local civil day (midnight to midnight, so 23 or 25 hours on clock-change days) is sampled every 15 minutes and every sign change refined. No crossing means polar day or polar night (decided by the altitude at midnight). A day can, near the polar circles, have a sunset without a sunrise; that is reported as `partial`. **Checked** against NOAA's table (`gml.noaa.gov/grad/solcalc/table.php`) for Chicago, London, and Sydney on 2025-01-01, 03-20, 06-21, 09-22, and 12-21: all 30 times agree to the minute. Tromsø (69.65° N) gives polar night at the December solstice and midnight sun in June.

**Planetary hours.** The planetary day runs from sunrise to the next sunrise. Sunrise to sunset is divided into twelve equal parts and sunset to the next sunrise into twelve more (unequal, "temporal" hours that change with the season). The first hour belongs to the weekday's ruler (Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn for Sunday through Saturday) and each later hour to the next planet in the Chaldean order Saturn, Jupiter, Mars, Sun, Venus, Mercury, Moon; after 24 steps the next sunrise lands on the next day's ruler (tested). Before sunrise the current hour belongs to the previous date's night. **Polar fallback:** when the Sun does not both rise and set (or the next sunrise is more than 36 hours away), the page says so and uses equal 60-minute hours from 06:00 local mean solar time (12:00 at the place's meridian minus 6 hours). The weekday ruler and the order are kept. Tradition has no answer for the polar day; this is a labeled convenience.

**Live highlight.** The planetary hours page embeds each hour's start and end in milliseconds and a small script marks the current one every 20 seconds and fills the "Now" card. Without JavaScript the server's own "now" is shown when the page is drawn.

## Accuracy, measured

| Check | Result |
|---|---|
| 198 phases 2024-2027 vs Espenak/USNO (UT, rounded to the minute) | all within 1 min, max 0.74 min |
| 16 eclipses 2024-2027 (date, solar/lunar, type) | all match, none extra |
| 30 sunrise and sunset times vs NOAA | all to the minute |
| Ingress: Moon on the boundary | within 1" |
| Void of course: starts on an exact aspect | within 2" |

Speed (PHP 8.5, Apple laptop): a month page about 50 ms; a day page or planetary hours under 10 ms.

## Not modelled

Topocentric parallax (the Moon's position is geocentric, as usual in astrology; illumination differs by under 1% between observers), moonrise and moonset, eclipse visibility and local circumstances, sunrise above sea level, and the true (osculating) node for eclipse seasons (not needed: Meeus's method works from the lunation directly).
