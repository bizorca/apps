# Vedic astrology (Jyotish): method

Engine: `includes/vedic.php` (pure functions, `as_vd_` prefix). Page layer:
`includes/vedic-pages.php`. Text: `includes/meanings/vd-*.php` (sources in
`docs/SOURCES-vedic.md`). Tests: `php bin/test-vedic.php`.

## Positions

Tropical positions come from `includes/ephemeris.php` (apparent, geocentric,
ecliptic and equinox of date; within 10" of JPL Horizons 1900-2100, see
`docs/EPHEMERIS.md`). A sidereal longitude is

    sidereal = tropical apparent - true ayanamsa
    true ayanamsa = mean Lahiri ayanamsa + nutation in longitude

which equals the mean-equinox position minus the mean ayanamsa. That is how the
Swiss Ephemeris (and so Jagannatha Hora, Astrodienst, and most free Jyotish
calculators) does it, and it is the "true" value Indian ephemerides print.

## The Lahiri (Chitrapaksha) ayanamsa

The Indian Calendar Reform Committee (1955) defined it as 23°15'00.658" on
1956 March 21.0 (true, with nutation), chosen so Spica (Chitra) sits near 0°
Libra. The Swiss Ephemeris stores the mean value at that epoch,
23.250182778° - 0.004658035° = 23.245524743° at JD 2435553.5. We carry it to
any date with the IAU 2006 general precession in longitude (Capitaine et al.
2003, P03):

    p_A = 5028.796195 T + 1.1054348 T² + 0.00007964 T³ - 0.000023857 T⁴ - 0.0000000383 T⁵  (arcsec, T in Julian centuries TT from J2000)
    mean ayanamsa(t) = 23.245524743° + p_A(t) - p_A(1956-03-21)

Checked against Swiss Ephemeris 2.10 `SE_SIDM_LAHIRI` from 1900 to 2100: the
mean and true values agree within 1" (the residual is about 0.1").

| Date (0h UT) | True (prints in panchangs) | Mean |
|---|---|---|
| 1900-01-01 | 22°27'55" | 22°27'38" |
| 1956-03-21 | 23°15'01" (the definition: 23°15'00.658") | 23°14'44" |
| 2000-01-01 | 23°51'11" | 23°51'25" |
| 2025-01-01 | 24°12'23" | 24°12'23" |
| 2100-01-01 | 25°15'19" | 25°15'15" |

The commonly quoted "23°51'" for 2000 is the true value, 23°51'11".

## Grahas, Lagna, houses

- The seven visible grahas from the ephemeris; retrograde from the sign of the
  daily motion (never for the Sun and Moon).
- Rahu is the Moon's **mean** ascending node by default (Meeus 47.7), or the
  osculating true node with `?node=true`; Ketu is exactly opposite. The two
  differ by up to about 1.7°.
- The Lagna is the tropical Ascendant (true obliquity, apparent sidereal time)
  minus the same ayanamsa.
- Houses are **whole signs** from the Lagna: the Lagna's sign is the 1st house.
- Without a birth time there is no Lagna; the chart is cast for local noon and
  drawn as a Chandra Lagna chart (the Moon's sign in the 1st place). The page
  says so, names both nakshatras when the Moon changed nakshatra that day, and
  skips house readings and the Pancha Mahapurusha yogas.

## Divisions

- **Nakshatras:** 27 of 13°20' from 0° sidereal Aries, four padas of 3°20'.
  Lords run Ketu, Venus, Sun, Moon, Mars, Rahu, Jupiter, Saturn, Mercury three
  times over. Deities and symbols follow the standard list (Taittiriya
  Brahmana deities; the symbols as given in most modern references).
- **Navamsa (D9):** each sign split into nine parts of 3°20' counted on from
  Aries without a break: navamsa sign = floor(longitude / 3°20') mod 12. This
  is the classical rule restated (movable signs start from themselves, fixed
  signs from the 9th, dual signs from the 5th). A graha in the same sign in D1
  and D9 is flagged vargottama.

## Vimshottari dasha

Years: Ketu 7, Venus 20, Sun 6, Moon 10, Mars 7, Rahu 18, Jupiter 16, Saturn 19,
Mercury 17 (120). The first mahadasha is the lord of the Moon's nakshatra. If
the Moon has covered fraction f of its nakshatra, the dasha began f × its years
before birth and (1 - f) × its years remain (the balance). Antardashas run from
the mahadasha lord in the same order, each lasting maha years × antar years / 120.

A dasha year is **365.25 days** (the Julian year), the most common convention;
with it, both AstroSage charts in the tests land within a day of AstroSage's
printed dates. Some astrologers use 360
days (a "savana" year) or the tropical year of 365.2422 days, which moves dates
late in life by days (365.2422) or by more than a year (360). The balance at
birth is printed in the usual 12 × 30-day month form (`as_vd_ymd()`), so it
matches printed horoscopes; dates themselves come from the exact day count.

## Dignity

Whole-sign exaltation and debilitation (deepest degrees: Sun 10° Mesha, Moon 3°
Vrishabha, Mars 28° Makara, Mercury 15° Kanya, Jupiter 5° Karka, Venus 27°
Meena, Saturn 20° Tula, flagged when within 1°), moolatrikona ranges from Brihat
Parashara Hora (Sun Simha 0-20°, Moon Vrishabha 3-30°, Mars Mesha 0-12°, Mercury
Kanya 15-20°, Jupiter Dhanu 0-10°, Venus Tula 0-15°, Saturn Kumbha 0-20°),
own signs, then the sign lord's natural friendship (naisargika maitri). Mercury
in Kanya is exalted to 15°, moolatrikona to 20°, own sign after; the Moon in
Vrishabha is exalted to 3°, moolatrikona after. Rahu and Ketu get no dignity,
because the classical authorities disagree.

## Yogas and Mangal dosha

- **Gajakesari:** Jupiter in the 1st, 4th, 7th, or 10th sign from the Moon.
- **Budhaditya:** the Sun and Mercury in the same sign.
- **Pancha Mahapurusha** (Ruchaka, Bhadra, Hamsa, Malavya, Shasha): Mars,
  Mercury, Jupiter, Venus, or Saturn in its own or exaltation sign and in a
  kendra (1, 4, 7, 10) from the Lagna. Needs a birth time.
- **Mangal dosha:** Mars in the 1st, 2nd, 4th, 7th, 8th, or 12th house from
  the Lagna, the Moon, and Venus, reported as a fact with the common
  cancellations and the observation that most charts have it by some count.

No other yogas are claimed. Many classical yogas have conflicting definitions,
and the page says the list is a small sample.

## Verification (bin/test-vedic.php)

1. Ayanamsa at seven dates (true) and three dates (mean) against the Swiss
   Ephemeris, within 1"; the 1956 definition within 0.5".
2. Seven charts (1917-2090, both hemispheres, 64° N) against the Swiss
   Ephemeris: every graha within 30" (the Moon within 2' for 2090, where Swiss
   extrapolates Delta T and we hold it), true node within 1', Lagna within 30"
   (1' for 2090). In practice the agreement is a few arcseconds.
3. Two published AstroSage charts (Indira Gandhi, 19 Nov 1917 23:11 IST,
   Allahabad; Narendra Modi, 17 Sep 1950 11:00 IST, Mehsana): every rashi,
   nakshatra, and pada matches, degrees within 3' (AstroSage's own figures sit
   up to 2' from the Swiss Ephemeris; its Saturn for 1917 is 6' off and is
   checked against Swiss instead), the dasha balance within 2 days, and six
   mahadasha start dates each within 2 days.
4. Nakshatra and pada boundaries, the Chitra midpoint at 180°, navamsa rules,
   whole-sign houses.
5. Dasha math: balances at known fractions, 120-year coverage, contiguous
   periods, antardashas that start with the maha lord and fill it exactly.
6. Every dignity rule, yogas and Mangal dosha on built charts, and the
   presence of every text entry.
