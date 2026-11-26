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
the 1846 Reiff sheet, in plain English from its 1903 Evening World printing;
in the Grand Tableau, `as_ln_gt_sheet_note()` picks the clause that applies), `game` (what Hechtel's 1799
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

## Grand Tableau: how it is read

The Grand Tableau follows the early instruction sheet as printed in The
Evening World (New York), 19 October 1903 ("How to Deal and Read the
Cards", `art-src/lenormand-sheet/philippe-sheet-evening-world-1903-verbatim.txt`,
scan beside it). Its worked sample reading by "Phillippi" is the spec, and
`bin/test-lenormand.php` lays that tableau out and checks every card the
sample mentions.

Position i (0-35) is at row `i div 8`, column `i mod 8` for i < 32, and row 4,
columns 2-5 for the last four ("under the middle of the other rows").

### Right and left are the significator's own

The figure on the card faces the reader, so its right is the reader's left.
The sample proves it: the Man lies one column to the reader's left of the Lady
and is "at your right"; the Child, one column to the reader's right, is "at
your left"; the Star, up and to the reader's left, is "on your right". So a
card in a smaller column than the significator is on its right, a larger column
on its left, in any row. The page always says "your right" in this sense and
adds "(to the reader's left)" where it lists them.

The earlier version read the row as time (reader's left = behind you, right =
ahead). The sheet has no such reading and it put the sides backwards, so it is
gone, along with the "reading ahead along your row" chain.

### Above and below

"Above" is every row above the significator: the sample's Lilies and Bouquet,
in the row above at columns 7 and 1, "overshadow you". The card straight above
(touching, same column) is "above your head" (the Sun in the sample); "below"
is every row below, and the card straight below is "at your feet" (the Key).

### Distance

The sample gives two classes to fit, around the Lady at row 2, column 5:

- **"Surround you"** (2, 3, 24, 4, 5, 32, 27, 18, 26, 21, 20, 15, 34): up to
  three columns away on her own row or the next (4 and 32 are 3 columns out,
  34 is 3 columns and 1 row), and two rows down at one or two columns (27, 26).
- **"Far distant"** (8, 6, 7, 36): the last row, three rows down, zero to two
  columns across.

Steps in any direction counted alike (the old Chebyshev measure) can't do it:
26 (2 rows) and 4 (3 columns) surround her while 7 (3 rows, straight down) is
far distant. Rows have to count for more than columns. With a row step worth w
columns and "near" meaning a weighted distance of 3 or less, the sample needs
3 columns to be near (true for any w), 2 rows to be near (2w ≤ 3, so w ≤ 1.5),
and 3 rows to be far (3w > 3, so w > 1). Any weight above 1 and up to 1.5
fits; we take 1.5, the most the sample allows, which also keeps the arithmetic
in whole numbers. In half-steps:

    distance = max(2 × columns, 3 × rows)

- **very near:** touching, one step in any direction, diagonals included
  (in the sample: Sun, Star, Man, Child, Tree, Bear, Key, Dog).
- **near:** distance 6 or less, so up to 3 columns on rows within 1, or 2 rows
  within 3 columns (every "surround you" card).
- **far:** 7 or 8, which is 4 columns away within 2 rows (the sample says
  nothing about these; Birds, Fox, Tower, and Bouquet lie here).
- **very far:** 9 or more, so 3 rows, or 5 or more columns (every "far
  distant" card).

The sheet's "very near" (Coffin, Park, Cross) is the touching band and its
"very distant" (Dog) the very far band; plain "near" covers very near and
near, "distant" far and very far. The far/very far line for sideways distance
(5 columns) is an extrapolation: the sample's only "far distant" cards are
three rows down.

### Conditions computed from the layout

`as_ln_gt_sheet_note(cards, analysis, position)` picks the clause of each
card's sheet note that applies:

- near/far by the bands above (Ship, Tree, Snake, Coffin, Birds, Fox, Stork,
  Dog, Park, Mountain, Crossroads, Mice, Sun, Moon far, Key, Fish, Anchor, Cross);
- above/below for the Lily (above = virtuous, below = morals in doubt) and the
  House ("in the centre of the cards, under the Person": a row below the
  significator and in the middle four columns 3-6, the span the last row is
  dealt under);
- right/left for the Ring (on your right = a rich and happy marriage; on your
  left and far = a falling-out; on the left but near, or straight above or
  below, neither);
- the Moon "at the side of the Person" = touching on the same row;
- **"surrounded by" = among the touching cards.** "Surrounded by clouds" (Clover,
  Dog, Tower, Crossroads, Lily) and the Star "near clouds" and the Letter
  "without clouds" mean the Clouds touch that card. "Surrounded by unlucky
  cards" (Rider) means more unlucky than lucky cards touch it, "lucky cards
  surround it" (Scythe) the reverse, by each card's `tone`. The Letter's
  "dark clouds near the Person" uses the Clouds' own band from the significator.

Left as text: the Clouds' light or dark side (it depends on which way the art
faces, so the page tells you to look at the card, and the Letter's grief is
worded "if their dark side is toward you"), the Book's "according to its
position", and the Tree's "more trees together". The Bouquet, Whip, Child,
Bear, and Heart have no positional condition and show their plain note.

### The sample reading, card by card

Matched (strict checks in the test): Sun above your head and near (lasting
happiness); Star on your right with no clouds (good luck); Man at your right;
Child at your left; Lilies and Bouquet overshadowing, Lily above (virtue); all
13 "surround you" cards near; Rider's good news (4 lucky, 1 unlucky touching);
Clover's good news; House not under her (success); Dog near (faithful friends);
Fish near; Tower without clouds (happy old age); Stork near (a move soon);
Ring on her right; Key at your feet and near (success); Coffin, Clouds, Snake,
and Cross very far. The "5 [?]" in the surround list must be the Tree: the
alternative reading, 6, is the Clouds, which the sample calls far distant.

The sample's own inconsistencies, and what our rules can't reproduce (printed
as KNOWN lines by the test, not failures):

- The Key appears among the envious cards (14, 12, 35 [?], 33 [?]) and also
  "at your feet", helping her overcome the Scythe. Either the sample
  contradicts itself or the uncertain number is misread.
- The envious cards share no position: Fox and Birds are far, Anchor near, Key
  touching. "Envious" is the reader's theme, not a rule; by the sheet, a far
  Fox means nothing to fear and far Birds a pleasant journey.
- The Anchor is near (2 rows, 1 column; it must be, since the Book at 2 rows, 2
  columns surrounds her), where the sheet gives success and true love, yet the
  sample counts it envious.
- The Mountain surrounds her among the good cards, but near, the sheet warns of
  a mighty enemy.
- The Letter surrounds her among the good cards, but the Clouds touch it
  diagonally from the last row, so its "without clouds" luck fails.
- The Moon surrounds her but isn't at her side, so neither Moon clause applies.
- The Scythe's mischief is "overcome by the means of No. 25, aided by the Key".
  The Ring touches the Scythe, but so do three unlucky cards, and the Key
  doesn't, so by the sheet's rule the danger stands.

### Later convention, labeled on the page

None of this is in the 1903 sheet, and each section says so:

- **Houses:** position n is the house of card n (position 1 the Rider's house,
  36 the Cross's). A card falling there speaks about that house's `topic`.
- **Knighting:** every card a chess knight's move away (±1,±2 or ±2,±1).
- **Cards of fate:** the last four cards. The sheet only says where to deal them.
- **Pairs** with the significator on the touching cards.

`as_ln_gt_analysis(cards, sig)` returns the significator's position, row,
column, house, row and column cards, `touching` (position => label such as
"above your head", "at your right", "below, on your left"), `knight`, and per
position `dist` (half-steps), `band`, `zone` (above/level/below), `side`
(right/left/centre, the significator's), `spot` (head/feet/side), plus `head`,
`feet`, and `fate`.

The board is an 8-column CSS grid with a 520px minimum width inside an
`overflow-x:auto` box, so a phone scrolls the board sideways, never the page.
Each cell shows its band under the card. Buttons switch which highlights show
(`data-show` on the board: near and far, touching, knight's moves, cards of
fate); without JavaScript every highlight shows.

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
