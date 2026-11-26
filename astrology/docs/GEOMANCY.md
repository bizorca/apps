# Geomancy

Western (European) geomancy: sixteen lines of marks make four Mothers, and
the Mothers decide every other figure in the chart. The engine is
`includes/geomancy.php`, its data lives in `includes/meanings/gm-*.php`, the
page helpers are in `includes/geomancy-pages.php`, and
`php bin/test-geomancy.php` checks the engine (exit 1 on any failure). Pure
functions, `as_gm_` prefix, no database, no output. PHP 8.2 syntax only.
Sources are in `docs/SOURCES-geomancy.md`.

## Files

| File | What it holds |
|---|---|
| `includes/geomancy.php` | Engine: figure arithmetic, casting, the chart, perfection, company, the Way of the Point, the judgment. |
| `includes/meanings/gm-figures.php` | The sixteen figures: name, English name, planet, sign, element, the alternative sign and element, nature, keywords, summary, meaning as Judge, one Turner quotation, and a sentence for each of the twelve houses. |
| `includes/meanings/gm-houses.php` | The twelve houses: label, topics, example questions. |
| `includes/geomancy-pages.php` | URL codec, SVG drawings (figure dots, shield chart, house chart), sand counts for the animation, save/load, `claimPendingGeomancy()`. |
| `bin/test-geomancy.php` | Dot table, Agrippa's correspondences, a chart worked by hand, all 65,536 Mother sets, perfection and company on constructed charts, the Way of the Point. |

## Figures as numbers

A figure is an int 0-15 read head to feet: bit 8 is the head, 4 the neck, 2
the body, 1 the feet, and a set bit is **one point (odd)**. Via (one point in
every line) is 15, Populus (two in every line) is 0.

| Figure | Dots (head to feet) | Id | Figure | Dots | Id |
|---|---|---|---|---|---|
| Populus | 2 2 2 2 | 0 | Rubeus | 2 1 2 2 | 4 |
| Tristitia | 2 2 2 1 | 1 | Acquisitio | 2 1 2 1 | 5 |
| Albus | 2 2 1 2 | 2 | Conjunctio | 2 1 1 2 | 6 |
| Fortuna Major | 2 2 1 1 | 3 | Caput Draconis | 2 1 1 1 | 7 |
| Laetitia | 1 2 2 2 | 8 | Puella | 1 2 1 1 | 11 |
| Carcer | 1 2 2 1 | 9 | Fortuna Minor | 1 1 2 2 | 12 |
| Amissio | 1 2 1 2 | 10 | Puer | 1 1 2 1 | 13 |
| Cauda Draconis | 1 1 1 2 | 14 | Via | 1 1 1 1 | 15 |

Adding two figures line by line (odd + odd = even, even + even = even, odd +
even = odd) is XOR on these numbers.

## Building the chart

`as_gm_chart([m1, m2, m3, m4])`:

- **Mothers**: the four figures given. With random casting each is
  `random_int(0, 15)`, which is exactly what fair marks give (each line odd or
  even with probability one half). In "mark the sand" mode the visitor taps
  sixteen lines in the browser; the counts go to the server (`?c=7,13,...`)
  and `as_gm_from_counts()` keeps only odd or even. Lines 1-4 make the First
  Mother, head to feet; 5-8 the second; and so on.
- **Daughters**: Daughter *n* is line *n* of each Mother in turn (the Mothers'
  heads, First Mother first, make the First Daughter).
- **Nieces**: Mothers 1+2, 3+4, Daughters 1+2, 3+4.
- **Witnesses**: Right = Nieces 1+2, Left = Nieces 3+4.
- **Judge**: Right + Left.
- **Reconciler** (Sentence): Judge + First Mother.
- **Houses**: 1-4 the Mothers, 5-8 the Daughters, 9-12 the Nieces. This is
  the order Agrippa calls "the common manner observed by Geomancers." He also
  gives an astrological arrangement (Mothers to the angles, Daughters to the
  succedent houses); that is documented here but not implemented.

**The Judge is always even-pointed.** The Judge is the sum of all eight
Mothers and Daughters, and the Daughters hold the same sixteen bits as the
Mothers, transposed. So the parity of the Judge's four lines together is the
parity of every Mother bit counted twice, which is even: the Judge has an
even number of odd lines, hence 4, 6, or 8 points. Only Populus, Via,
Conjunctio, Carcer, the two Fortunes, Acquisitio, and Amissio can be Judge.
The test checks all 65,536 Mother sets: no odd Judge, and each of the eight
possible Judges appears exactly 8,192 times.

## URL

`geomancy-reading.php?m=DA3F&h=7&how=random&q=...`. `m` is the four Mothers
as hex digits, First Mother first (16 bits, the whole chart). `h` is the topic
house, 0 for a general question. `how` is `random` or `sand` (display only).
`&new=1` plays the sand-tracing animation once and is then removed from the
address bar. A saved reading is `?id=` (owner only).

The sand drawn in the animation is a stand-in: `as_gm_sand_counts()` picks
5-14 marks per line with the right parity, seeded from the code, so the same
link always shows the same sand. A hand-marked reading keeps only odd and
even, not the counts.

## Judging a question

`as_gm_judgment($chart, $house)`. With a topic house of 2-12, the querent is
house 1 and the quesited is the topic house. The **modes of perfection**
implemented, strongest first (`as_gm_perfection()`):

- **Occupation**: the same figure in house 1 and the quesited house.
- **Conjunction**: the querent's figure appears in a house next to the
  quesited house (you go to it, with effort), or the quesited's figure appears
  next to house 1 (it comes to you). Houses 12 and 1 are neighbors.
- **Mutation**: the two figures sit side by side in two other neighboring
  houses (it happens by an unexpected route).
- **Translation**: one figure, other than the two significators, appears both
  next to house 1 and next to the quesited house (it happens through a third
  party).
- **Denial**: none of these.

Houses 1 and the quesited house themselves never count as "neighbors" in
these tests. The answer combines perfection with the Judge: perfects + good
Judge "Yes", perfects + bad Judge "Yes, but at a cost", no perfection + good
Judge "Not as asked, but well", no perfection + bad Judge "No"; a mixed Judge
(Via, Populus) defers to perfection and calls on the Reconciler. With house 0
or 1 the Judge alone answers ("Favorable", "Unfavorable", "Mixed").

Also reported:

- **Witnesses**: Right is the querent's side and the past, Left the other side
  and the future; the text compares their natures.
- **Reconciler**: shown always; marked as tipping the balance when the Judge is
  mixed, or when perfection and the Judge (or the quesited figure) disagree.
- **Passing**: other houses where the querent's or quesited's figure appears.
  Agrippa: the figure of the thing asked about, if it "multiply himself by the
  other places of the figures," makes those houses partners in the judgment.
- **Company** for the pair holding house 1 (1-2) and the pair holding the
  quesited house: simple (same figure), compound (opposite figures),
  demi-simple (same planet), capitular (same head line), or none. Opposites
  are the figure turned upside down, or every line flipped for the four
  symmetrical figures (Via/Populus, Carcer/Conjunctio).
- **Way of the Point** (a later technique): from the Judge, climb to each
  parent whose head line matches the Judge's, and keep going; the figures
  where the paths end show the root of the matter. No path means the matter
  is what it appears to be.
- **Warnings**: Rubeus or Cauda Draconis in the first house. A later custom
  (not Agrippa) sets such a chart aside; the page says so and still shows it.

## Attributions (which system, and why)

Planets, signs, and elements follow **Agrippa** as Turner printed him in 1655:

- **Planets**: Fortunes Sun; Via and Populus Moon; Acquisitio and Laetitia
  Jupiter; Puella and Amissio Venus; Conjunctio and Albus Mercury; Puer and
  Rubeus Mars; Carcer and Tristitia Saturn; Caput and Cauda the Moon's nodes.
- **Signs** (each figure in a house of its planet): Fortunes Leo, Via and
  Populus Cancer, Acquisitio Pisces, Laetitia Sagittarius, Puella Taurus,
  Amissio Libra, Conjunctio Virgo, Albus Gemini, Puer Aries, Rubeus Scorpio,
  Carcer Capricorn, Tristitia Aquarius, Caput Capricorn, Cauda Scorpio.
  Turner's text says "Puella and Rubeus have for their signe Scorpio," an
  evident slip for Puer: Puella already has Taurus, and Agrippa's own
  triplicity list a few lines later puts Puer in the fiery triplicity, so Puer
  takes Aries, Mars's other house.
- **Element**: the scheme Agrippa says to prefer, "according to the nature of
  the Planets": Fire Fortuna Major, Rubeus, Puer, Amissio; Air Fortuna Minor,
  Puella, Laetitia, Conjunctio; Water Acquisitio, Cauda, Via, Populus; Earth
  Carcer, Tristitia, Albus, Caput.

The other systems, shown on each figure's page as "older sign list" and
"common element scheme":

- `sign_alt`: the second list Agrippa reports ("They doe likewise distribute
  these Figures to the twelve signes"), usually credited to Gerard of Cremona:
  Acquisitio Aries, Fortunes Taurus, Laetitia Gemini, Puella and Rubeus
  Cancer, Albus Leo, Via Virgo, Caput and Conjunctio Libra, Puer Scorpio,
  Tristitia and Amissio Sagittarius, Cauda Capricorn, Populus Aquarius, Carcer
  Pisces.
- `element_alt`: the scheme Agrippa calls the one "vulgarly ... used," still
  the most common today: Fire Cauda, Fortuna Minor, Amissio, Rubeus; Air
  Acquisitio, Laetitia, Puer, Conjunctio; Water Populus, Via, Albus, Puella;
  Earth Caput, Fortuna Major, Carcer, Tristitia.
- **Golden Dawn**: the same planet-house principle as Agrippa's signs, but
  with two pairs swapped: Acquisitio Sagittarius and Laetitia Pisces, Puella
  Libra and Amissio Taurus. Not stored; noted on the figures page.

**Nature**: good: both Fortunes, Acquisitio, Laetitia, Puella, Conjunctio,
Albus, Caput Draconis. Bad: Amissio, Rubeus, Carcer, Tristitia, Cauda
Draconis. Mixed: Via, Populus, Puer. Conjunctio and Albus are good because
Agrippa says so ("both good"); Puer is mixed because his Mars is "benevolent"
but the figure is rash. Via and Populus take the color of their neighbors.

## Text

All text is fresh modern English. The house sentences follow Agrippa's
house-by-house judgments figure by figure, with the archaic parts updated
(princes become people in power, physicians healers, servants helpers) and
some details left out (the sex of unborn children, grisly deaths). Cauda
Draconis has no house texts in Agrippa, who says only that it "giveth the
contrary judgement to Caput"; its house sentences are the Head's reversed.
Each figure carries one short verbatim Turner quotation (`agrippa`), all
machine-checked against the source text when written.

## Deliberately left out

- Agrippa's "true figure" house arrangement and his point-count Judge (divide
  the total marks by twelve and count from the Ascendant). The second needs
  the raw counts, which random casting does not have.
- Projecting the figures' signs and planets into the houses to read them as a
  horoscope.
- Aspects between houses, and the Reconciler's alternative formula (Judge plus
  the quesited figure).
