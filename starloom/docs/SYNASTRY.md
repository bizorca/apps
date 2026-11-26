# Compatibility: synastry and the composite chart

Pages: `public/compatibility.php` (the form for two people, an explanation,
and My pairings for signed-in people) and `public/compatibility-reading.php`
(the reading; POST saves). Engine and page helpers: `includes/synastry.php`
(`as_syn_*`). Text: `includes/meanings/syn-aspects-1.php`, `syn-aspects-2.php`,
`syn-houses.php`, `syn-composite.php`; sources in `docs/SOURCES-synastry.md`.
Test: `php bin/test-synastry.php` (add `--db` to also save, find, and claim a
pairing inside a rolled-back transaction).

Positions come from the existing engine (`includes/ephemeris.php`, see
`docs/EPHEMERIS.md`) through `as_w_compute()`, so each person's chart is
exactly what `chart.php` shows for the same details.

## The URL

A pairing lives in its URL, so a reading needs no account and no session and
can be bookmarked or shared:

    compatibility-reading.php?n=Maria&d=1990-06-15&t=14:30&lat=40.71&lon=-74.006
        &tz=America/New_York&place=New+York
        &bn=Dev&bd=1988-11-02&bt=08:10&blat=51.5072&blon=-0.1276
        &btz=Europe/London&bplace=London&hs=placidus

Person A uses `chart.php`'s parameters; person B the same names with a `b`
prefix. `hs` (house system) is shared by both charts and the composite. An
empty or missing `t` / `bt` (or `tu=1` / `btu=1` from the form) means the
birth time is unknown. Without JavaScript the form sends only the typed place
names, and the reading page geocodes them and redirects to the full URL, as
`chart.php` does. "Swap inner and outer" just exchanges A and B.

## Inter-chart aspects

- Bodies: Sun through Pluto for each person, plus each Ascendant when that
  person's birth time is known. The lunar node is left out.
- Aspects: the five Ptolemaic aspects (conjunction, sextile, square, trine,
  opposition), found with the engine's `as_e_match_aspect()`.
- Orbs (tighter than natal): **6° when either body is the Sun or the Moon,
  4° for everything else**, the Ascendant included.
- Pairs read: every pair among Sun, Moon, Mercury, Venus, Mars, Jupiter,
  Saturn, and the Ascendant (same-planet pairs included), plus Uranus,
  Neptune, and Pluto against the personal points only (Sun, Moon, Mercury,
  Venus, Mars, Ascendant). Slow planets against each other (Jupiter-Uranus,
  Neptune-Pluto, Uranus-Uranus, and so on) are skipped: people born a few
  years apart share them, so they say little about two particular people.
  That leaves 54 planet pairs, each with text.
- **Direction.** Every contact is read one way: A's Venus to B's Mars is a
  different contact from B's Venus to A's Mars, and both can appear. Text is
  stored once per pair in a fixed order (`sun moon mercury venus mars jupiter
  saturn uranus neptune pluto asc`), with `{1}` the owner of the first-listed
  body and `{2}` the owner of the second; `as_syn_aspect_text()` fills in the
  names the right way round. Same-planet texts are written symmetrically.
- Each pair has three texts: conjunction, harmony (trine and sextile), and
  friction (square and opposition). A one-line note on the specific aspect
  type is added on the page (`as_syn_type_note()`).
- **Grouping.** Trines and sextiles are harmony; squares and oppositions are
  friction. A conjunction takes the nature of its planets: friction when
  Saturn, Uranus, or Pluto is involved, or Mars (except Mars with Venus or
  Jupiter, the classic attraction and enthusiasm contacts); harmony otherwise.
  One exception from tradition: a planet opposite the other person's
  Ascendant sits on their Descendant, the point of partnership, so the Sun,
  Moon, Venus, or Jupiter there counts as harmony (Mars, Saturn, and the outer
  planets stay friction), and the page says so.
- **Order and summary.** Each contact gets a weight: closeness
  (`1 - orb / (limit + 0.5)`) times the sum of the two bodies' weights (Sun,
  Moon, Venus, Mars, Ascendant 3; Mercury, Jupiter, Saturn 2; outer planets 1).
  Lists run strongest first. The "In plain words" box compares the summed
  weights of the two groups (one side at least 1.5 times the other, else
  "evenly matched"), names the traditional signatures present (Sun-Moon,
  Venus-Mars, Moon-Moon or Moon-Venus, a planet on the Descendant, Saturn on
  a personal planet, Mercuries in harmony), and lists the three strongest
  contacts. There is no score.

## House overlays

When the host's birth time is known, each of the guest's planets (Sun through
Pluto) is placed in the host's houses (the chosen house system), both ways.
Text per planet and house is in `syn-houses.php`, with `{g}` the guest and
`{h}` the host. Without the host's time the section says so instead.

## Elements and modalities

Sun, Moon, Venus, Mars, and (only when both times are known) the Ascendant,
side by side: each sign's element and modality, how far apart the signs are,
and a short reading of the element pair (same element, the compatible
fire-air and earth-water pairs, or the four mismatched pairs) and the
modality pair.

## The composite chart

A midpoint composite (the method John Townley introduced in 1973 and Robert
Hand set out in *Planets in Composite*, 1975; only the arithmetic is used
here, no text):

- Each composite planet is the midpoint of the two people's planets on the
  **shorter arc** (`as_syn_midpoint()`; an exact opposition takes the point
  90° ahead of A's planet).
- When both birth times are known, the composite **Midheaven** is the
  shorter-arc midpoint of the two MCs. Its right ascension (the RAMC) is found
  with the obliquity of the ecliptic at A's birth (the two births' obliquities
  differ by well under 0.01°), and the composite **Ascendant** and house cusps
  come from that RAMC at the **mean of the two birth latitudes** (the
  "Midheaven-midpoint" or "derived Ascendant" method, which avoids the
  midpoint of two Ascendants landing in an impossible spot). In code,
  `as_houses()` is called at A's moment with the longitude that puts the
  composite RAMC on the meridian. Placidus falls back to Porphyry above the
  polar circles as everywhere else. The test recomputes the Ascendant
  independently from the RAMC.
- The page shows the composite Sun, Moon, and Venus by sign (and house when
  both times are known), and the composite's five tightest aspects among its
  bodies, with the same 6° and 4° orbs, at least one personal point in each
  pair, and slow pairs skipped as above.

A chart compared with itself has a composite identical to the chart,
Ascendant and cusps included; the test checks this.

## Unknown birth times

A missing time makes a noon chart (as on `chart.php`):

- No Ascendant for that person, so no Ascendant contacts, no house overlays
  into that person's houses, and no Ascendant row in the comparison.
- The composite has no Ascendant or houses unless both times are known.
- Contacts involving that person's Moon are labeled "Moon approx." instead of
  showing an orb (the noon Moon can be off by about 6° either way) and drawn
  dashed on the wheel.
- The composite Moon is recomputed with each unknown Moon at 00:00 and 23:59
  of the birth date; if that changes its sign, the page names the other
  possible sign.

## Saving

POST to `compatibility-reading.php` saves the pair (both people's birth
details, the house system, and a label; the reading is never stored) to
`as_synastry_pairs` (migration `007_synastry.sql`). Saving the same two people
in the same order again returns the existing row. Cap: 50 per person.
Signed out, the pairing waits in `$_SESSION['as_pending_synastry']` while the
visitor signs in or registers, and `claimPendingSynastry()` (called from
`auth-return.php`) saves it; the redirect is the reading's own URL.
"My pairings" on `compatibility.php` lists, renames, and deletes them, always
checking ownership.
