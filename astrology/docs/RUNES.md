# Runes (Elder Futhark)

The engine is `includes/runes.php`, its data lives in `includes/meanings/rn-*.php`,
the page helpers are in `includes/runes-pages.php`, and `php bin/test-runes.php`
checks the engine and data (exit 1 on any failure). Pure functions, `as_rn_`
prefix, no database and no output in the engine. PHP 8.2 syntax only.

## Files

| File | What it holds |
|---|---|
| `includes/runes.php` | Engine: data loading, ættir, spreads, casting, URL codec, daily rune, turn-symmetry check, cast summary. |
| `includes/runes-pages.php` | Page layer: reading URLs, the stone-tile SVG, save/load, `claimPendingRunes()`, history helpers. |
| `includes/meanings/rn-runes.php` | The 24 in Kylver order: reconstructed name, gloss, sound, Unicode code point, Old English, Old Norse, and Gothic names, how certain the name is, and the stave as line segments. |
| `includes/meanings/rn-poems.php` | The three rune poems stanza by stanza, original text plus our own translation. |
| `includes/meanings/rn-texts.php` | Keywords, upright and merkstave meanings, the "what is known" note, and a question for each rune. All written fresh. |
| `bin/test-runes.php` | Row and Unicode references, geometry, texts, poem coverage, codec, 100,000-cast odds, daily rune, summary. |
| `migrations/009_runes.sql` | `as_rune_casts`. |

## Pages

- `runes.php`: introduction ("what is old here, and what is new"), rune of the day, and the cast form. The form is a GET; `?cast=1&s=norns&q=` casts with `as_rn_cast()` and 303s to the reading with `&new=1`.
- `runes-reading.php?s=norns&c=4.13.20m&q=`: one reading, rendered from the URL with no session. `&new=1` plays the casting animation once (skipped under `prefers-reduced-motion`; a "Show all at once" button ends it) and is then removed from the address bar. `?id=` is a saved cast, owner only. POST saves (signed out: stashed as `$_SESSION['as_pending_runes']` and sent to register or sign-in).
- `runes-list.php`: all 24 by ætt.
- `rune.php?r=fehu` (or `?r=1`): one rune, upright and merkstave tiles, names, sound, poem stanzas, meanings, and what is known. Signed in, it shows how often the rune turned up in saved casts.
- `runes-history.php`: signed in. Most-drawn runes against chance, merkstave ratio against chance, ætt shares, and the question journal (filter by rune or by "with a question", 20 per page, notes and delete).

## Function contract

```php
as_rn_runes(): array                 // 1..24 => rune
as_rn_rune(int $n): array
as_rn_by_slug(string $slug): ?int
as_rn_aetts(): array                 // 1..3
as_rn_spreads(): array               // 'one' | 'norns' | 'cross'
as_rn_cast(string $spread): array
as_rn_encode(array $draws): string
as_rn_decode(string $spread, string $code): ?array
as_rn_daily(DateTimeInterface $date): int
as_rn_is_turn_symmetric(array $strokes): bool
as_rn_summary(array $cast): array    // sentences
```

A cast is `['spread' => key, 'draws' => [['rune' => 1..24, 'merk' => bool], ...]]`
in position order.

## The URL format

`s` is the spread key and `c` the cast code: rune numbers 1-24 in position order,
joined with dots, with `m` after a merkstave rune (`4.13.20m`). `as_rn_decode()`
rejects a code with the wrong count for the spread, a number outside 1-24, a
leading zero, a repeated rune, or an `m` on one of the nine runes that cannot be
reversed, so a hand-edited link cannot produce an impossible cast. The question
`q` is optional and capped at 500 characters.

## How a cast is drawn

1. The 24 runes go in a bag. For each position, `random_int()` picks one of the
   runes still in the bag (a partial Fisher-Yates shuffle), so a rune appears at
   most once per cast, as with a physical set.
2. For each rune that can be reversed, a second `random_int(0, 1)` decides
   whether it landed merkstave: an even chance, as a stave falls either way.
3. The nine symmetrical runes are always upright.

Odds that follow (checked by the test over 100,000 casts): each rune is equally
likely in every position (1 in 24); a reversible rune is merkstave half the time;
across all draws about 31% are merkstave (15 of 24 runes times one half).

The rune of the day hashes the date (`sha256('as-runes-daily:YYYY-MM-DD')`) in
America/Chicago, like the I Ching's hexagram of the day. It is always upright.
It is labeled on the page as a modern convenience.

## Merkstave and symmetry

A rune can only be read merkstave if you can tell it landed upside down, so the
rule is geometric: A rune is reversible when its drawing turned 180 degrees
differs from itself. Each stave is stored as line segments in a 60 x 100 box;
`as_rn_is_turn_symmetric()` turns them and compares, and the test checks that the
`reversible` flag (set by whether `rn-texts.php` has a merkstave meaning) agrees
for every rune.

The result is nine runes that cannot be reversed: **Gebo, Hagalaz, Naudiz, Isa,
Jera, Eihwaz, Sowilo, Ingwaz, and Dagaz**. The brief listed eight and left out
Naudiz; its single stave with a slash through the middle is unchanged by a half
turn, so Meridian treats it as symmetrical too. Many popular lists agree on nine.
(Someone who reads mirror images would treat Naudiz, Sowilo, and Jera differently,
since their mirror images differ, but tiles turn rather than flip.)

Merkstave readings themselves are modern. "Merkstave" is a 20th-century coinage
from Old Norse elements, popularized in the 1980s.

## The stave art

Every rune is drawn from its stroke list as inline SVG on a stone-colored tile
(radial gradient, an `feTurbulence` grain, a soft shadow), with the cuts in a
red-ochre stroke over a darker groove and a pale highlight. Red follows the
runestone practice of painting the carved runes. The Unicode Runic block
(U+16A0-U+16FF) is used only in the SVG's `aria-label` and as a small decorative
glyph on the rune page, because many fonts lack it. A merkstave rune is the same
drawing turned 180 degrees on the tile. Tiles vary their outline a little by
rune so a row of them does not look stamped from one mold.

Shapes follow the common modern rendering of the Elder Futhark: the zigzag
Sowilo, the closed-diamond Ingwaz, the hooked Jera, and the cup-shaped Perthro.

## Spreads

| Key | Runes | Positions |
|---|---|---|
| `one` | 1 | Your rune: what the moment asks you to notice. |
| `norns` | 3 | Urðr (what was), Verðandi (what is becoming), Skuld (what shall be). |
| `cross` | 5 | Center (the heart of the matter), Behind (what lies behind), Ahead (what lies ahead), Root, below (what lies underneath or stands in the way), Help, above (what can help). |

The Norns are named in Völuspá stanza 20 ("Urð hétu eina, aðra Verðandi, ... Skuld
ina þriðju"), which also says they carved on wood (*skáru á skíði*). The
three-rune spread named for them is modern, as is every rune spread. The cross
is laid out on a 3 x 3 grid in the order above (center first, then left, right,
below, above); the reading page says to read the center first.

The summary under a cast notes when most of the runes come from one ætt (with a
modern one-line reading of that ætt) and how many landed merkstave.

## What is attested and what is modern

Attested:
- The Elder Futhark itself, about 150-800 CE, and its order (the Kylver stone,
  Gotland, c. 400; the Vadstena and Grumpan bracteates, 6th century, which split
  the row into three groups of eight and swap the last two runes).
- The rune names in Old English and Old Norse, and Gothic letter names in a
  9th-century manuscript (Codex Vindobonensis 795). The Proto-Germanic names
  are reconstructions from these; each rune records how firm its reconstruction is.
- The three rune poems: the Old English Rune Poem (known only from Hickes's
  1705 printing; the manuscript burned in 1731), the Old Norwegian Rune Rhyme
  (13th century), and the Old Icelandic Rune Poem (c. 1500). They are mnemonic
  verses for an alphabet.
- Tacitus, *Germania* 10 (98 CE): lots cut from a fruit-bearing tree, marked
  with signs, scattered on a white cloth, three picked up and read. He does not
  say the signs were runes.

Modern:
- The names of the ættir after Freyr, Hagal, and Tyr (later Icelandic usage).
- Every divinatory meaning, the merkstave reading, the spreads, and the rune of
  the day. Divinatory rune use took shape in the 20th century (Guido von List's
  Armanen system in 1908, then a wave of popular books from the 1980s).
- The blank rune. It first appears in Ralph Blum's *The Book of Runes* (1982)
  and has no older source; Meridian does not include one, and the intro page
  says so.

Two of the runes have been used by 20th-century extremist movements (Sowilo,
Othala); their rune pages note that and describe the old sense.

## Poem coverage and choices

- The Old English poem covers all 24 Elder runes (plus five English additions not
  used here). The two Norse poems are written for the 16-rune Younger Futhark and
  skip Gebo, Wunjo, Perthro, Algiz, Ehwaz, Ingwaz, Dagaz, and Othala.
- The Younger rune ýr means yew, but its shape descends from Algiz. Meridian files
  the Norse yew stanzas under Eihwaz, whose name means yew; the Algiz and Eihwaz
  pages both explain this.
- Kenaz: The Old English poem says torch and the Norse poems say sore. Upright
  follows the torch, merkstave the sore. That split is our choice.
- The Old English os (Ansuz) may be the Latin word for mouth; the Norwegian óss
  is a river mouth; the Icelandic óss is the god Odin. All three are shown.
- Order: Kylver's, ending Ingwaz, Dagaz, Othala.

## Database

`as_rune_casts` (migration 009): `user_id`, `spread`, `runes` (the cast code),
`merkstave_count`, `question`, `note`, `created_at`. One row per saved cast; the
same cast saved twice within ten minutes returns the existing row. The history
page decodes `runes` in PHP for patterns and filters the journal by rune with a
`REGEXP` on the code. Rows cascade when the user is deleted; add the table to
`removeAstrologyMember()`.

## Test

`php bin/test-runes.php`. Over 880 checks: the slugs and Unicode code points in
Kylver order (with `IntlChar::charName()` when intl is loaded), "futhark" from the
first six sounds, the ættir, stroke geometry and the nine symmetrical runes, every
text field, poem coverage against the Younger Futhark list, the codec (valid and
fifteen invalid codes), 100,000 casts for uniformity and the merkstave rate, the
daily rune over 26 years, and the cast summary.
