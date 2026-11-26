# Lenormand

How the Lenormand pages draw, encode, and read a spread. Code:
`includes/lenormand-data.php` (cards, classic pairs), `includes/lenormand.php`
(everything else). Test: `php bin/test-lenormand.php`. Sources:
`docs/SOURCES-lenormand.md`.

## The deck

36 cards in the traditional order, 1 Rider to 36 Cross. Each carries a
playing-card inset; together the insets make one 36-card piquet pack (6 to
ace in four suits), which the test checks. The German-suited inset Hechtel
printed beside each French one is kept in `german` (Hearts = Hearts,
Diamonds = Bells, Clubs = Acorns, Spades = Leaves; the German 10 is the
"Banner", the court cards Under-knave, Over-knave, King, and the ace the
"Daus").

Per card: `keywords`, `meaning` (our text), `sheet` (the near/far reading of
the 1846 Reiff sheet, in plain English from its 1903 Evening World printing), `game` (what Hechtel's 1799
board game does on that square, or null for an indifferent square), `tone`
(+1 lucky, 0 neutral, -1 unlucky), `timing` (later German-school convention,
null where there is none), and three phrases for the pair engine: `noun`,
`mod`, and `topic`.

The art (`public/img/lenormand/NN-slug.webp`, 600x900, made by
`bin/generate-lenormand-art.py` with Gemini) has no text. `as_ln_face()` lays
the inset (top left) and the number and title (a strip at the bottom) over it
in HTML, sized with container query units so they scale with the card.

## Drawing and the URL

`as_ln_draw()` shuffles 1-36 with Fisher-Yates and `random_int`, then deals
one card per position. There are no reversals: Lenormand reads every card
upright and lets the neighbors change the meaning.

    lenormand-reading.php?s=line3&c=1,27,31&q=...
    lenormand-reading.php?s=gt&c=<36 numbers>&g=29

`as_ln_decode()` rejects an unknown spread, a number outside 1-36 (or with a
leading zero), a duplicate, or the wrong count. `g` (28 Man, 29 Woman) only
matters for the Grand Tableau; anything else falls back to 29. The form on
`lenormand.php` is a GET, so drawing never starts a session.

## Pairs

The traditional rule: in a pair, the first card is the subject and the second
describes it. Ship + Rider is a journey that comes quickly; Rider + Ship is
news from far away. `as_ln_pair(a, b)` returns:

1. hand-written text if `"a-b"` is in `as_ln_classic_pairs()` (about 50
   classic combinations, each direction written separately where both are
   common), else
2. `ucfirst(noun(a)) . ', ' . mod(b) . '.'`, e.g. "A journey or a venture,
   arriving quickly, or as news."

Every one of the 1,260 ordered pairs produces text (tested).

## Spreads

- **Three-card line:** two overlapping pairs (1-2, 2-3).
- **Five-card line:** four overlapping pairs; the middle card is the theme,
  and the outer cards mirror (1 with 5, 2 with 4).
- **Nine-card box:** 3x3 around the center card. Rows are read as chains (top:
  on your mind; middle: what is happening; bottom: underneath), plus both
  diagonals through the center, the four corners together, and columns as
  past, present, and future.
- **Grand Tableau:** all 36 cards, four rows of eight and a last row of four
  under the middle (columns 3-6), as Hechtel's 1799 sheet lays them out
  ("5 rows, 4 rows of 8 and the 5th with the remaining 4").

The yes/no lean (`as_ln_lean()`) sums the tones: +2 or more leans yes, -2 or
less leans no, otherwise neither. It and the timing hints are labeled as later
convention on the page.

## Grand Tableau geometry

Position i (0-35) is at row `i div 8`, column `i mod 8` for i < 32, and row 4,
column `i - 30` for the last four. `as_ln_gt_analysis(cards, sig)` returns:

- the significator's position, row, column, and **house** (position + 1);
- its **row** and **column** cards (left on the row = behind you, right =
  ahead; above in the column = on your mind, below = underneath);
- the up-to-eight cards **touching** it, with a direction label;
- **knighting:** every card a chess knight's move away (±1,±2 or ±2,±1),
  which readers take as an indirect influence;
- each card's distance from it (Chebyshev: steps in any direction), shown as
  near (1), middle distance (2-3), or far (4+), which is how the 1846 sheet's
  near/far notes are applied;
- the four **cards of fate** (the last row).

**Houses:** position n is the house of card n (position 1 the Rider's house,
36 the Cross's). A card falling there speaks about that house's `topic`:
"Clover in the house of the Ship" is a lucky chance in matters of travel,
trade, and distance.

The board is an 8-column CSS grid with a 520px minimum width inside an
`overflow-x:auto` box, so a phone scrolls the board sideways, never the page.
Buttons switch which highlights show (`data-show` on the board); without
JavaScript every highlight shows.

## Saving

`as_lenormand_readings` (spread, cards as "1,27,31", significator, question,
note) and `as_lenormand_reading_cards` (one row per card) in migration 011.
A save within ten minutes of an identical one returns the existing row, so a
double click or a claim after a save makes no copy. Signed out, the POST puts
the reading in `$_SESSION['as_pending_lenormand']` and sends the visitor to
register or sign in; `claimPendingLenormand()` saves it on the way back.

The history page counts most-drawn cards from line and box readings only (a
Grand Tableau holds every card) and, for Grand Tableaux, the cards that most
often touch the significator and the houses it lands in. Notes are the
journal; "With a journal note" filters to readings that have one.
