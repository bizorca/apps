# Moon calendar and planetary hours: sources

What the text in `includes/meanings/mn-*.php` and the engine in `includes/moon.php` are built from. All text is written fresh in modern English; nothing is copied from the sources below, and no copyrighted modern book was used for wording.

## Traditional text (public domain)

- **William Lilly, *Christian Astrology* (London, 1647).** Book I for the natures of the signs and planets, the Moon's dignities (rulership in Cancer, exaltation in Taurus, detriment in Capricorn, fall in Scorpio), and the definition of the Moon "void of course" (making no aspect before leaving her sign), with his note that matters then come to little. Book III for the planets' general significations used in the hour texts. Reference edition: the 1647 facsimile on the Internet Archive (archive.org, "Christian Astrology" by William Lilly).
- **Heinrich Cornelius Agrippa, *Three Books of Occult Philosophy* (1531-1533; English translation by J. F., London, 1651), Book II.** The planets' natures and the kinds of work each governs; the planetary hours and their Chaldean order. Reference edition: the 1651 English edition (Internet Archive; also transcribed at esotericarchives.com, "Agrippa, Occult Philosophy Book II").
- **The *Heptameron, or Magical Elements*, attributed to Peter of Abano (English by Robert Turner, London, 1655).** The day and night planetary hours, their rulers, and the matters each planet's day and hour favors (honors and riches to Jupiter, love to Venus, journeys to the Moon, and so on). Reference edition: the esotericarchives.com transcription of Turner's 1655 translation.
- **Llewellyn George, *Moon Sign Book* and the planting guides in his *A to Z Horoscope Maker* and almanacs (Llewellyn, editions before 1929).** The almanac grading of signs as fruitful (Cancer, Scorpio, Pisces), productive (Taurus, Capricorn), semi-fruitful (Libra), and barren (Aries, Gemini, Leo, Virgo, Sagittarius, Aquarius); planting above-ground crops in the increasing Moon and root crops in the decreasing Moon; the fourth quarter in a barren sign for weeding and clearing.
- **American farmers' almanacs of the nineteenth and early twentieth centuries (Old Farmer's Almanac style).** The "Man of Signs" body correspondences (Aries the head through Pisces the feet), the quarter-by-quarter planting lore, and the North American folk Full Moon names (Wolf, Snow, Worm, Pink, Flower, Strawberry, Buck, Sturgeon, Corn or Harvest, Hunter's, Beaver, Cold). These names are folk tradition with no single author; the modern almanacs that popularized them are cross-checks only.

## Astronomy

- **Jean Meeus, *Astronomical Algorithms*, 2nd ed. (Willmann-Bell, 1998).** Ch. 15 (rising and setting, standard altitude −0°50'), ch. 48 (illuminated fraction), ch. 54 (eclipses: γ, u, types and magnitudes, time of greatest eclipse). The eclipse routine follows ch. 54 term for term; the positions themselves come from `includes/ephemeris.php` (see `docs/EPHEMERIS.md`).
- **NOAA Global Monitoring Laboratory, Solar Calculator** (gml.noaa.gov/grad/solcalc/), the −0.833° convention and the reference sunrise and sunset table used in the test.
- **Fred Espenak, "Phases of the Moon: 2001 to 2100"** (astropixels.com/ephemeris/phasescat/phases2001.html), UT phase times with eclipse markers, the reference for the 2024-2027 phase and eclipse checks. The eclipse types follow Espenak and Meeus, *Five Millennium Canon of Solar Eclipses* (NASA TP-2006-214141) and the matching lunar canon (NASA TP-2009-214172).
- **U.S. Naval Observatory, Astronomical Applications** (aa.usno.navy.mil), "Phases of the Moon". Its API refused connections when the tests were written (2026-11-25), so Espenak's table, which publishes the same quantity to the minute, is the stored reference. Comparing against USNO directly is a worthwhile follow-up.

## Honest note on how the text was written

The sign, phase, and planet texts were written from working knowledge of these traditions, not transcribed from a particular copy during this build. The traditional facts they rest on (sign rulers and dignities, the fertile and barren signs, the Man of Signs, the planets' days and hour uses, the Chaldean order) are standard and agree across the sources above; anyone reviewing the text should check it against Lilly and Agrippa before quoting either by name.

## Choices where the sources disagree

- **Void of course.** Lilly's definition uses orbs; modern tables use the last exact aspect and usually include the outer planets. The default here is exact aspects to the Sun through Saturn (Lilly's planets, modern exactness), with the outer planets one click away.
- **Fertile signs.** Some almanacs rank Taurus and Capricorn with the fruitful signs; Llewellyn George grades them a step lower ("productive"), and that grading is kept. Libra is semi-fruitful in both.
- **Planetary hours at the poles.** None of the sources address it. The fallback to equal hours from 6:00 local mean solar time is a modern convenience and the page labels it.
- **October Full Moon name.** When the Harvest Moon falls in October and the Hunter's Moon in November, a remaining October Full Moon (rare) is labeled "Falling Leaves Moon", one of the alternative folk names.
