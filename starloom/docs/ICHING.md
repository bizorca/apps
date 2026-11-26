# I Ching

The engine is `includes/iching.php`, its data lives in
`includes/meanings/ic-*.php`, and `php bin/test-iching.php` checks both
(exit 1 on any failure). Pure functions, `as_ic_` prefix, no database, no
output. PHP 8.2 syntax only (the Cloudways server runs 8.2.36).

## Files

| File | What it holds |
|---|---|
| `includes/iching.php` | Engine: data loading, casting, relating hexagram, Zhu Xi focus, daily hexagram. |
| `includes/meanings/ic-hexagrams.php` | The 64 in King Wen order: English name, alternate names, pinyin, traditional characters, six-line pattern. |
| `includes/meanings/ic-trigrams.php` | The eight trigrams: name, pinyin, characters, Unicode symbol, lines, image, attribute, family member, Later and Earlier Heaven directions, summary. |
| `includes/meanings/ic-texts-1.php` to `ic-texts-4.php` | Hexagrams 1-16, 17-32, 33-48, 49-64: keywords, judgment, image, reading, six line texts, all-lines text (1 and 2 only), and one Legge quotation. |
| `bin/test-iching.php` | Structure against Unicode and King Wen references, every text field, 100,000-cast probability runs, the focus rules, daily hexagram. |

## Function contract

```php
as_ic_hexagrams(): array        // 1..64 => hexagram
as_ic_trigrams(): array         // 'qian','kun','zhen','kan','gen','xun','li','dui' => trigram
as_ic_by_lines(string $lines): int
as_ic_cast(string $method = 'coins'): array           // 'coins' | 'yarrow'
as_ic_from_values(array $values, string $method = 'given'): array
as_ic_daily(DateTimeInterface $date): int
```

Helpers: `as_ic_hexagram(int)`, `as_ic_trigram(string)`,
`as_ic_line_value(string $method)`, `as_ic_focus(int $primary, array $changing, ?int $relating)`,
`as_ic_line_label(int $value, int $position)` ("Nine in the second place").

A hexagram is `['number', 'name', 'alt', 'pinyin', 'chinese', 'char', 'lines',
'lower', 'upper', 'keywords', 'judgment', 'image', 'reading', 'line_texts' =>
[1..6], 'all_lines', 'legge']`. `lines` is a six-character string, **bottom
line first**, `1` = yang (solid), `0` = yin (broken). `lower` and `upper` are
trigram keys, derived from the first and last three characters. `char` is
U+4DC0 + n - 1. `all_lines` is a string for 1 and 2 and `null` for the rest.

A cast is `['method', 'values' => [6 ints, bottom first], 'primary',
'primary_lines', 'changing' => [line numbers 1-6], 'relating' (int or null),
'relating_lines' (string or null), 'focus']`. `as_ic_from_values()` returns the
same shape from saved values, so a page can put the six digits in a URL
(`?v=789667`) and rebuild the reading; it accepts ints or digit strings and
throws `InvalidArgumentException` unless there are exactly six values in 6-9.

## Line values

| Value | Name | Line | Changes to |
|---|---|---|---|
| 6 | old yin | broken, changing | solid |
| 7 | young yang | solid | stays |
| 8 | young yin | broken | stays |
| 9 | old yang | solid, changing | broken |

The primary hexagram reads every line as it is; the relating (transformed)
hexagram flips the 6s and 9s. With no changing lines there is no relating
hexagram (`null`).

## Casting and probabilities

Every draw uses `random_int()` (a CSPRNG).

**Three coins.** Each coin is heads = 3 or tails = 2, and the line is their sum,
as in the common modern method. One way in eight to get 6 (three tails) or 9
(three heads), three in eight for 7 or 8: **6 = 1/8, 7 = 3/8, 8 = 3/8, 9 = 1/8**.
The code really tosses three coins.

**Yarrow stalks.** The traditional 49-stalk procedure (Xici, Great Treatise,
part 1, chapter 9) gives **6 = 1/16, 7 = 5/16, 8 = 7/16, 9 = 3/16**; yang lines
change more often than yin ones, which is the method's best-known difference
from coins. The engine does not simulate the stalks. It draws one number from
1-16 and maps 1 to 6, 2-6 to 7, 7-13 to 8, and 14-16 to 9, which reproduces the
probabilities exactly. Both methods give young lines 3/4 of the time, so
roughly 18% of coin casts and 18% of yarrow casts have no changing lines.

The test runs 100,000 casts (600,000 lines) per method and requires every
observed frequency within 0.005 of its target (about 8 standard errors). A
sample run:

```
coins, 100000 casts: 6=0.1248, 7=0.3745, 8=0.3751, 9=0.1256
yarrow, 100000 casts: 6=0.0621, 7=0.3127, 8=0.4375, 9=0.1877
```

## Which text to read: the Zhu Xi rules

When lines change, the classic texts give no single rule for which words
answer the question. This engine follows Zhu Xi's *Yixue Qimeng* (Introduction
to the Study of the Yi, 1186), the convention most modern guides repeat.
`focus` is `['rule', 'count', 'summary', 'items']`, and each item is
`['hexagram', 'part' ('judgment' | 'line' | 'all_lines'), 'line', 'primary'
(true for the leading text), 'label', 'text']`, leading item first.

| Changing | `rule` | Read | Leads |
|---|---|---|---|
| 0 | `judgment` | the primary hexagram's Judgment | it |
| 1 | `line` | that line of the primary | it |
| 2 | `lines` | both changing lines of the primary | the upper one |
| 3 | `both_judgments` | the Judgments of the primary and the relating hexagram | the primary |
| 4 | `relating_lines` | the two **unchanging** lines, in the relating hexagram | the lower one |
| 5 | `relating_line` | the one unchanging line, in the relating hexagram | it |
| 6 | `relating_judgment` | the relating hexagram's Judgment | it |
| 6 in 1 or 2 | `all_lines` | the primary's "use nines" / "use sixes" text | it |

Choices made, for the page builder: the primary hexagram's Judgment, Image, and
reading are always worth showing; `focus` only says what to emphasize. Zhu Xi
read three changing lines with the primary as the main text and the relating
hexagram as secondary, and that is the order here. For six changing lines in
hexagrams 1 and 2 the all-lines text belongs to the primary (1 changing
entirely to 2 reads 1's text, and the reverse).

## Daily hexagram

`as_ic_daily($date)` is a **modern convenience, not a traditional practice**:
a fixed "hexagram of the day" so a visitor has something to reflect on without
casting. It hashes `as-iching-daily:YYYY-MM-DD` with SHA-256 and takes the first
28 bits modulo 64 (2^28 is a multiple of 64, so all 64 are equally likely). The
date is read as given, so the caller chooses the time zone; every visitor in
that zone sees the same hexagram all day. It has no changing lines, so it reads
the Judgment.

## Structure and how it is verified

King Wen sequence 1-64. The trigrams, bottom line first:

| Key | Image | Lines | Attribute | Family | Later Heaven | Earlier Heaven |
|---|---|---|---|---|---|---|
| qian 乾 ☰ | Heaven | 111 | Strong | Father | Northwest | South |
| kun 坤 ☷ | Earth | 000 | Yielding | Mother | Southwest | North |
| zhen 震 ☳ | Thunder | 100 | Movement | Eldest son | East | Northeast |
| kan 坎 ☵ | Water | 010 | Dangerous | Middle son | North | West |
| gen 艮 ☶ | Mountain | 001 | Resting | Youngest son | Northeast | Northwest |
| xun 巽 ☴ | Wind | 011 | Penetrating | Eldest daughter | Southeast | Southwest |
| li 離 ☲ | Fire | 101 | Light-giving | Middle daughter | South | East |
| dui 兌 ☱ | Lake | 110 | Joyful | Youngest daughter | West | Southeast |

`direction` is the Later Heaven (King Wen) arrangement of the Shuo Gua, the
one that goes with the received text; `direction_early` is the Earlier Heaven
(Fu Xi) arrangement. Family members and attributes are from the Shuo Gua.

The test checks the 64 line patterns three independent ways:

1. **Unicode names.** The test holds the names of U+4DC0-U+4DFF (and compares
   them with `IntlChar::charName()` when intl is loaded, as it is locally and on
   the server). Each hexagram's name or an alternate must lead its Unicode
   name, and the eight doubled hexagrams (1, 2, 29, 30, 51, 52, 57, 58), whose
   Unicode names end in the trigram image, must have that trigram top and
   bottom. Trigram symbols are checked against U+2630-U+2637 the same way.
2. **A King Wen table** of upper/lower trigram images (3 = Water over Thunder,
   and so on), with its own image-to-lines map, written separately from the
   data files.
3. **The King Wen pairing rule:** every even hexagram is the odd one before it
   turned upside down, or, for the four symmetrical pairs (1/2, 27/28, 29/30,
   61/62), its complement. Any single misplaced line breaks a pair.

It also checks that all 64 patterns are distinct, that `as_ic_by_lines()`
inverts them, and that each hexagram's lower and upper trigram keys match its
line string.

## Names

`name` follows the Unicode character names, which are the English names in
widest use (The Creative, The Receptive, Difficulty at the Beginning, ...),
with two changes for readability: 27 is "Nourishment" (Unicode "Mouth
Corners", kept in `alt`) and 52 is "Keeping Still" (Unicode "The Keeping Still
Mountain"). `alt` lists other common English names, such as "Force" for 1 and
"Field" for 2. Pinyin carries tone marks; characters are traditional, as in the
received text (訟, 師, 謙, and so on).

## Sources

- **James Legge, *The Yî King*** (Sacred Books of the East vol. 16, Oxford,
  1882; public domain): the primary source for every Judgment and line text.
  sacred-texts.com/ich/ blocks automated fetches, so the 64 text pages were
  read from the Internet Archive's Wayback Machine copies of
  `sacred-texts.com/ich/ic01.htm` to `ic64.htm` (fetched 2026-11-25).
- **The Image (Da Xiang) texts** are the traditional "Great Symbolism"
  commentary (Legge's Appendix II); the Images here are written fresh from it.
- **Zhu Xi, *Yixue Qimeng*** (1186): the changing-line reading rules.
- **The Xici (Great Treatise)**, part 1, chapter 9: the yarrow-stalk procedure
  whose probabilities are reproduced.
- **Unicode 4.0**, Yijing Hexagram Symbols (U+4DC0-U+4DFF) and the trigram
  symbols (U+2630-U+2637): names and characters.
- Cross-checks only, nothing copied: the Wilhelm/Baynes translation (1950) and
  modern popular guides, to confirm each reading is mainstream.

## The texts

All readings are **original text written for this app** in plain, warm, modern
English, faithful to Legge's Judgment and line texts and to the traditional
Image. Where a familiar modern image differs from Legge (Wilhelm's "hamster"
for Legge's marmot in 35.4, his melon and willow in 44.5, "ten days" in 55.1,
fine clothes in 63.4), the text follows Legge. Per hexagram: 3-5 keywords, a
Judgment of 3-5 sentences, an Image of 2-3, a reading of 3-5 sentences on what
it means for the question asked, six line texts of 1-3 sentences (384 in all),
and for 1 and 2 the all-lines text. About 14,500 words in total.

`legge` is one short **verbatim** quotation from Legge's translation, with his
romanization (Khien, Thâi, Ming Î) and his parenthetical insertions kept as
printed. All 64 were checked as exact substrings of the fetched Legge text for
that hexagram. It is the only text in these files that is not original.

Writing rules: second person where natural; about timing and right action;
balanced, with no fatalism ("misfortune" is always paired with what to do
about it); no medical, legal, or financial predictions (Legge's sickness in
16.5 and 25.5 became a lingering pressure and an unasked-for trouble, the
lawsuits, penalties, and executions in the Images of 55, 56, and 61 became
fair, clear, and merciful judgment); Oxford comma; a capital after a colon when a full sentence
follows; no em dashes (the rule allows one per entry); no emojis. The test
enforces the sentence ranges, the em dash limit, and the emoji ban.
