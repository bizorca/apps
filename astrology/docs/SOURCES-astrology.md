# Astrology text sources

Every interpretation in this app is original text, written fresh in plain
modern English. The sources below set the traditional meanings it follows; none
of their wording is quoted or paraphrased line by line. Modern references were
used only to confirm that a meaning is mainstream, never copied.

## Natal

Files: `includes/natal-meanings.php` and `includes/meanings/*.php` (signs,
planets and points, houses, aspects, planet-in-sign, planet-in-house, and
planet-to-planet aspect delineations; element and modality balance).

Public-domain classics (the tradition the text follows):

- Alan Leo, *Astrology for All* (1899). Sign, planet, and house natures; the
  psychological, character-first reading of a chart.
  https://archive.org/details/bub_gb_8CwSAAAAYAAJ
- Alan Leo, *How to Judge a Nativity* (1903). House meanings and aspect
  delineation. https://archive.org/details/howtojudgenativi00leoa
- Llewellyn George, *The A to Z Horoscope Maker and Delineator* (1910 and later
  editions). Planet-in-sign and planet-in-house delineations, aspect keywords.
  https://archive.org/details/newtozhoroscopem00geor
- Max Heindel, *The Message of the Stars* (1918). Planets in signs and houses,
  aspects, the spiritual reading of Neptune and the outer planets.
  https://archive.org/details/messageofstar00hein
- Evangeline Adams, *Astrology: Your Place in the Sun* (1927). Consulted for
  sign character only. Its US public-domain status depends on copyright renewal,
  which was not confirmed, so nothing from it is quoted.
  https://archive.org/details/astrologyyourpl00adam

Modern cross-checks (meanings confirmed as mainstream, no text used):

- Café Astrology, natal interpretations. https://cafeastrology.com/natal.html
- Astrodienst (astro.com), astrology articles and glossary.
  https://www.astro.com/astrology/in_glossary_e.htm

Conventions used:

- Tropical zodiac. Modern rulers for Scorpio (Pluto), Aquarius (Uranus), and
  Pisces (Neptune), with the traditional rulers (Mars, Saturn, Jupiter) kept in
  the `traditional_ruler` field.
- Sign date ranges are typical; the exact Sun ingress shifts by a day from year
  to year.
- Uranus, Neptune, and Pluto (and to a lesser degree Jupiter and Saturn) are
  read as generational as much as personal, as Leo and Heindel already did with
  the slower planets.
- No medical, legal, or financial predictions; no gendered assumptions.

## Forecasts

Files: `includes/forecast-meanings.php` (lookup functions) and
`includes/meanings/fx-*.php` (data): `fx-aspects-a.php` (transiting Moon, Sun,
Mercury, Venus), `fx-aspects-b.php` (Mars, Jupiter, Saturn), `fx-aspects-c.php`
(Uranus, Neptune, Pluto), `fx-houses.php` (transits through houses, also used
as whole-sign solar houses for sun-sign horoscopes), `fx-ingress.php` (sign
ingresses), `fx-lunar.php` (Moon signs, Moon phases, new and full moons by sign
and house, eclipse notes), and `fx-misc.php` (stations, sun-sign openers).

Public-domain classics (the tradition the text follows):

- Alan Leo, *The Progressed Horoscope* (1906). Transits and directions, the
  timing and weight of each planet's passage, lunations falling on natal
  points, and the reading of stations. Search: https://archive.org/search?query=%22progressed+horoscope%22+leo
- Llewellyn George, *The A to Z Horoscope Maker and Delineator* (1910 and later
  editions). Transit keywords, Moon-sign guidance for daily affairs, and the
  traditional rulerships, exaltations, detriments, and falls used in the
  ingress texts. https://archive.org/details/newtozhoroscopem00geor
- Max Heindel, *The Message of the Stars* (1918). Planetary natures, and the
  reading of the outer planets as slow, generational influences.
  https://archive.org/details/messageofstar00hein
- Traditional almanac and planting-calendar lunation lore (waxing Moon to begin
  and build, waning Moon to finish and release; eclipses watched for about six
  months), common to 19th- and early 20th-century farmers' almanacs.

Modern cross-checks (the mainstream consensus the meanings were checked
against from general knowledge; no text used, and none of these was opened
while writing):

- Robert Hand, *Planets in Transit* (1976, copyrighted). Cross-check only;
  nothing copied or paraphrased.
- Café Astrology, transit and Moon-sign articles. https://cafeastrology.com
- Astrodienst (astro.com), transit articles and glossary.
  https://www.astro.com/astrology/in_glossary_e.htm

Conventions used:

- Aspects are stored by class (conjunction; flowing = sextile, trine; tense =
  square, opposition). `as_fx_aspect()` appends one sentence that tells a
  square from an opposition and a trine from a sextile.
- Timescales match each body's speed: the Moon a few hours, the Sun and Mercury
  a day or two, Venus a few days, Mars several days, Jupiter a few weeks, Saturn
  several weeks to a few months, Uranus, Neptune, and Pluto a year or more.
- Transits between slow planets (for example Pluto to natal Neptune) are
  described as shared by an age group. Planetary returns are named as such
  (Saturn return, Jupiter return, Uranus return at about 84).
- House texts avoid anything true only of natal houses, so they also read
  correctly as whole-sign solar houses (the reader's sun sign as house 1).
- Mercury retrograde gets the traditional practical advice (review, back up,
  reread, allow extra time) without the usual panic.
- Tense transits are framed as real friction to work with, never doom. No
  medical, legal, or financial predictions; no guaranteed outcomes; no gendered
  assumptions.
