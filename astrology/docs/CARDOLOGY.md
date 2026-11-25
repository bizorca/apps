# Cardology: method, sources, and decisions

Playing-card astrology as Olney H. Richmond laid it out for his Order of the
Magi, in the form Robert Lee Camp later popularized (birth card, ruling card,
Life Spread, karma cards, yearly spreads, 52-day periods).

Files:

- `includes/cardology.php`: the engine (pure functions, `as_cd_` prefix).
- `includes/cardology-data.php`: meaning lookups, plus the Joker, planet/position,
  suit, and rank text.
- `includes/meanings/cd-{hearts,clubs,diamonds,spades}.php`: the 52 card meanings.
- `bin/test-cardology.php`: 1,104 checks against published reference values
  (`php bin/test-cardology.php`, exits 1 on any failure).

## Sources

Primary (public domain):

- Olney H. Richmond, *The Mystic Test Book; or, The Magic of the Cards* (1893).
  Full text: https://archive.org/details/mystictestbookor00rich. Used for the
  solar values, the Joker (solar value 0, "on the 31st of December the Jester
  rules supreme"), the day/birth card (his worked example: July 23 = Five of
  Clubs), the quadration deal (sections 13-16, "Quadration of the Test Book",
  "The Single Quadrate", "Laying the Grand Spread"), the 90-quadrate cycle
  ("90 quadrates ... you will find every emblem in its original solar place"),
  and the traditional card definitions under each planet (pp. 76-180), which
  the meaning text draws on.
- Richmond, *Mystic Test Book Supplement* (1896),
  http://iapsop.com/ssoc/1896__richmond___mystic_test_book_supplement.pdf
  (located, not needed: the 1893 deal reproduces every modern spread).

Independent calculators and published worked examples, used only to verify
numbers (no meaning text taken from any of them, nor from Camp's books):

- cardblueprints.com: its client-side engine (spread permutation, ruling-card
  table for all 366 dates, yearly and weekly logic).
- aquariusmaximus.com/apps/cardology: Life Spread cards (Mercury through
  Result) and karma cards for every card.
- Card Psychology (cardpsychology.substack.com), "How to find your yearly
  cards" and "How to find your 7 year cards": King of Hearts at ages 1 and 6,
  Eight of Diamonds seven-year cards at ages 0-6 and 42-48, Two of Spades Life
  Spread, and a September 3 period date.
- Empowered Cardology (createtheleap.com), "Using your yearly forecast Long
  Range cards": Seven of Clubs at ages 28-34, King of Clubs (Feb 25) at 59-61.
- A Card Cosmology class manual (vedicosmology.com) and a metasymbology
  LiveJournal summary, for the period dates and ruling-card conventions.

## The method

**Birth card.** Solar value = 55 - (2 x month + day). 1-13 hearts A-K, 14-26
clubs, 27-39 diamonds, 40-52 spades; 0 (December 31) is the Joker. This is
the same card Richmond's "astral power" tables give; his worked July 23
example lands on the Five of Clubs either way.

**Quadration (Richmond, sections 13-16).** Start from the natural order, Ace of
Hearts on top. Deal three cards at a time, keeping their order, to the heart,
club, diamond, and spade quarters for four rounds, then one card to each.
Pile the quarters onto the heart pile (spades end on top). Deal one card at a
time around the four quarters until each holds 13, and gather onto the heart
pile the same way. Lay the book out from the top: seven cards right to left
across the top row, seven rows, then the last three cards right to left in the
crown ("sun line") above the Mars, Jupiter, and Saturn columns. Applied to the
natural order this gives the Life Spread; repeated, it gives 90 distinct
spreads and then returns to the natural order, exactly as Richmond says. The
three fixed cards (Jack of Hearts, Eight of Clubs, King of Spades) never move,
and the two semi-fixed pairs (Ace of Clubs / Two of Hearts, Seven of
Diamonds / Nine of Hearts) trade places every quadration. Of the 32
variants of Richmond's wording tested (pile order, block order, deck facing), only this one has a 90-spread
cycle with those fixed cards, and it matches cardblueprints.com on all 90
spreads.

**Positions and reading order.** Rows top to bottom and columns right to left
are Mercury, Venus, Mars, Jupiter, Saturn, Uranus, Neptune; a position is named
row/column (the Ace of Hearts sits at Jupiter/Uranus in the Life Spread), and
the crown is Sun/Mars, Sun/Jupiter, Sun/Saturn. Cards are read right to left,
top to bottom, then the crown, wrapping back to the top right. The cards after
a birth card are its Mercury, Venus, ... Neptune cards, then Pluto, then
Result.

**Spreads by number.** Spread 0 is the natural order (the Spirit Spread),
spread 1 the Life Spread. The yearly spread for age A is spread A + 1 (the
"Age A spread"; the Life Spread is the age 0 spread). Spread 90 = spread 0.

**Ruling card.** Find the birth card in the Life Spread and step forward by the
sign ruler: Mercury 1, Venus 2, Mars 3, Jupiter 4, Saturn 5, Uranus 6,
Neptune 7, Pluto 8. Cancer (Moon) takes the card just before the birth card,
the "Moon card". Leo (Sun) takes the birth card itself. Scorpio takes two,
Mars and Pluto. Aquarius uses Uranus and Pisces Neptune. Cusp birthdays take
the rulers of both signs (see below). The Joker rules itself.

**Karma cards.** `displaces`: the Spirit Spread card whose place the birth card
takes in the Life Spread (the first karma card, the challenge). `displaced_by`:
the Life Spread card sitting in the birth card's Spirit place (the second
karma card, the gift). The semi-fixed cards have each other as both. The fixed
cards and the Joker have none. Matches aquariusmaximus.com for all 49 others.

**Yearly cards (age A).** In spread A + 1:

- Period cards: the seven cards after the birth card, Mercury through Neptune.
- Pluto and Result: the eighth and ninth cards.
- Environment: the card sitting in the birth card's Life Spread place.
- Displacement: the Life Spread card whose place the birth card holds this
  year. (Fixed cards get neither; they never leave home.)
- Long Range: from the seven-year spread, spread floor(A / 7) + 1; count
  (A mod 7) + 1 cards from the birth card. So ages 0-6 read the first seven
  cards after the birth card in the Life Spread, ages 7-13 those in spread 2,
  and so on. A birth card is never its own Long Range card.

`as_cd_year()` also returns `seven_year`: that seven-year spread's seven
cards, its Pluto and Result, and its Environment and Displacement.

**52-day periods.** Mercury starts on the birthday; each period starts 52 days
after the last; Neptune runs to the day before the next birthday (53 days, or
54 in a year containing February 29). A January 1 birthday gives Jan 1, Feb 22,
Apr 15, Jun 6, Jul 28, Sep 18, Nov 9. Dates come from the real calendar year
when a birth year is known; otherwise `as_cd_year()` uses a common year.

**Daily card.** Richmond's card of the day is the birth card of anyone born on
that date ("the day card ruling upon any particular date is the birth card of
any person born at that time"), the same for everyone; this is
`calendar_card`. A personal daily card is a modern invention (not in Richmond
or Camp's published method). `personal` implements the one free calculators
use (cardblueprints.com): each week of life since birth moves to the next
spread (week 0 = the Life Spread), and the seven cards after the birth card
fall on Monday through Sunday. It needs the birth date. Label it as modern on
the page.

## Where the sources disagree, and what this code does

1. **Two ruling cards for Aquarius and Pisces.** The brief expected two
   (Saturn/Uranus, Jupiter/Neptune). The cardology sources say otherwise:
   cardblueprints.com's table uses Uranus only for every non-cusp Aquarius
   date and Neptune only for Pisces, and the metasymbology summary says
   Scorpio is the one sign with two. Chosen: one card (modern ruler) for
   Aquarius and Pisces, two for Scorpio. The traditional rulers are one line
   in `as_cd_sign_rulers()` if Jassen wants them.
2. **Which days are cusps.** Camp's system gives cusp birthdays both rulers
   because the Sun's ingress date moves from year to year, but published
   tables differ on the days. Chosen: the first day of each sign (using the
   same sign dates as `getWesternSign()`, so the page never contradicts the
   app's own sun sign) and the day before it. cardblueprints.com agrees on
   324 of 365 dates; every disagreement is a cusp-day choice or an error in
   its table (its July 10-31 entries are shifted one day, and 1/21, 6/19,
   10/20, and 11/9 do not follow its own rule).
3. **Leo.** Some summaries say Leos "have no ruling card"; others say the
   ruling card is the birth card. Same thing in practice. Chosen: return the
   birth card, so the page always has a card to show; explain it with the
   `Sun` entry in `as_cd_m_planet()`.
4. **52-day period boundaries.** Card Psychology (Sept 3 birthday, Venus starts
   Oct 25) and cardblueprints.com count forward from the birthday, so Neptune
   absorbs the extra day. The Card Cosmology manual counts back from the next
   birthday, so Mercury is 53 days (its Dec 5 example starts Venus on Jan 27).
   Chosen: forward, the majority and the simpler rule.
5. **Spirit Spread.** Most sources treat the natural order as the Spirit
   Spread. aquariusmaximus.com uses spread 45, which is the natural order with
   the two semi-fixed pairs swapped (the 90-cycle splits into one 45-card
   cycle, two pairs, and three fixed cards). Chosen: the natural order.
6. **Fixed cards' karma.** cardblueprints.com gives them none;
   aquariusmaximus.com lists karma cards for the Jack of Hearts (9C, 10S) and
   Eight of Clubs (6D, QH) by a rule it doesn't state. Chosen: none.
7. **February 29.** It is the Nine of Clubs (the formula works). In common
   years the birthday is taken as February 28 for ages and periods, as
   cardblueprints.com does.
8. **Joker.** No spreads, no karma, no yearly cards (`supported` false); it
   rules itself. Richmond says it "counted as nothing" in the quadration.
9. **Environment and Displacement reference spread.** The year's spread is
   compared with the Life Spread. Comparing spread A with the natural order
   gives the same answer, because each quadration moves every position the
   same way. This matches both Card Psychology examples (KH age 1: 9S and 2C;
   8D ages 42-48: 10S and AD).

Not implemented (no verified source): vertical/underlying cards, karma
cousins, and cosmic lesson cards.

## Verification (bin/test-cardology.php)

- Birth cards for all 366 days of 2024, plus anchors from Richmond (July 23),
  cardblueprints.com (Jan 15, Feb 29), and createtheleap.com (Feb 25).
- All 90 spreads against cardblueprints.com's permutation; the 90-cycle,
  fixed cards, and semi-fixed swaps.
- Life Spread cards (Mercury through Result) for all 52 cards and karma cards
  for 49 against aquariusmaximus.com.
- Ruling cards for 18 dates covering every sign, five cusps, and the Joker.
- Yearly spreads: KH (June 30) ages 1 and 6, 8D (June 9) Long Range ages 0-6
  and 42-48 with seven-year Pluto, Result, Environment, and Displacement,
  7C (March 29) ages 28-34, KC (Feb 25) ages 59-61.
- Period dates, leap years, ages, the current period, and daily cards.
- Every card has all meaning fields, at most one em dash, and no emoji.

## Writing conventions

Second person, plain and warm, balanced between gift and challenge. No
fatalism and no medical, legal, or financial predictions: diamonds are about
values and choices, spades about energy, effort, and rest. Oxford comma; a
capital after a colon when a full sentence follows; at most one em dash per
entry; no emojis.
