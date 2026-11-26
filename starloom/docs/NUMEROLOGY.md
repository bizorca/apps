# Numerology

Western (Pythagorean) numerology: the engine is `includes/numerology.php`,
its meaning text lives in `includes/meanings/nu-*.php`, and
`php bin/test-numerology.php` checks both (exit 1 on any failure).

## Files

| File | What it holds |
|---|---|
| `includes/numerology.php` | Pure functions, `as_nu_` prefix. No database, no output. |
| `includes/meanings/nu-core.php` | Life Path, Expression, and Soul Urge (1-9, 11, 22, 33; 4-6 sentences each). |
| `includes/meanings/nu-traits.php` | Personality, Maturity (1-9, 11, 22, 33), Birthday (1-31), Karmic Debt (13, 14, 16, 19), Karmic Lessons and Hidden Passion (1-9). |
| `includes/meanings/nu-cycles.php` | Personal Year (1-9, 11, 22), Personal Month and Day (1-9), Universal Year (1-9, 11, 22), Universal Month and Day (1-9), Pinnacles (1-9, 11, 22, 33), Challenges (0-8). |
| `includes/meanings/nu-keywords.php` | Keyword lists for 1-9, 11, 22, 33. |
| `bin/test-numerology.php` | Six worked examples, reduction, name folding, Y rule, cycles, and a check that every meaning entry exists and meets the length and style rules. |

## Function contract

```php
as_nu_reduce(int $n, bool $keepMasters = true): int
as_nu_profile(string $fullBirthName, int $year, int $month, int $day, array $opts = []): array
as_nu_cycles(int $month, int $day, DateTimeInterface $date): array
as_nu_m(string $kind, int $number): string
as_nu_keywords(int $number): array
```

`as_nu_profile()` returns `life_path`, `expression`, `soul_urge`,
`personality`, `birthday`, and `maturity` as blocks of
`['value', 'master', 'single', 'steps', 'karmic_debt']` (`single` is the
value reduced to 1-9; `birthday` adds `reduced`). It also returns
`karmic_lessons` and `hidden_passion` (lists of ints), `pinnacles` and
`challenges` (four `['value', 'from_age', 'to_age', 'steps']` each; the last
`to_age` is `null`), `name_used` (the folded name), and `y_mode`. The
name-based blocks are `null` when the name has no letters. An impossible date
throws `InvalidArgumentException`.

Option: `['y' => 'auto' | 'vowel' | 'consonant']` (default `auto`) forces how
every Y is read, for the visitor who knows how their name is pronounced.

`as_nu_m()` kinds: `life_path`, `expression`, `soul_urge`, `personality`,
`birthday`, `maturity`, `personal_year`, `personal_month`, `personal_day`,
`universal_year`, `universal_month`, `universal_day`, `pinnacle`,
`challenge`, `karmic_debt`, `karmic_lesson`, `hidden_passion`
(`universal_year` and `universal_month` were added beyond the original brief
so a visitor with no name still gets text for all three universal numbers).
A master number with no entry of its own for a kind falls back to its digit
(`as_nu_m('personal_month', 11)` returns the 2 text). An unknown kind or
number returns `''`.

## Conventions

Schools disagree on several steps. Each choice below follows the modern
majority (the Jordan/Campbell line most free calculators use) unless noted.

### Letters

Pythagorean table: A J S = 1, B K T = 2, C L U = 3, D M V = 4, E N W = 5,
F O X = 6, G P Y = 7, H Q Z = 8, I R = 9.

Names are folded before counting: accents are stripped (é → e, ñ → n, through
Unicode decomposition, with an iconv fallback where the intl extension is
missing), and ß → ss, æ → ae, œ → oe, ø → o, ł → l, đ/ð → d, þ → th.
Apostrophes are removed so O'Brien stays one name; every other non-letter
(spaces, hyphens, periods, digits) splits names. "Mary-Jane" therefore counts
as two names, which affects only the per-name reduction below.

Use the full name as written on the birth certificate. Suffixes such as "Jr."
are counted if the visitor types them; the page should say so.

### Reduction and master numbers

Reduce by summing digits until 1-9. With masters kept, the chain stops at 11,
22, or 33. Where each number stands:

| Number | Masters |
|---|---|
| Life Path | Month, day, and year are each reduced with masters kept, then the sum is reduced with masters kept (11, 22, 33). |
| Expression, Soul Urge, Personality | Each name is reduced with masters kept, then the total is reduced with masters kept (11, 22, 33). |
| Maturity | Life Path + Expression (their kept values), reduced with masters kept. |
| Birthday | The day itself, 1-31, with its own meaning. `master` is true on the 11th and 22nd; `reduced` gives the digit (the 29th reduces to 11). |
| Pinnacles | Month, day, and year reduced fully to 1-9 first; each pinnacle sum is then reduced with masters kept (11, 22, 33 possible). |
| Challenges | Always 0-8 (differences of single digits); no masters. |
| Personal Year, Universal Year | Keep 11 and 22. |
| Personal and Universal Month and Day | Reduced to 1-9. |
| Pinnacle ages | Use the single-digit Life Path (22 counts as 4). |

33 is kept wherever the arithmetic produces it, at the last step. Some
schools only honor 33 when 11 and 22 are also present, or never; this engine
does not add that condition. `master` and `single` let the page show "33/6".

### Life Path

Reduce month, day, and year separately, then add and reduce. Example: April 9,
1980 → 4 + 9 + (1+9+8+0 = 18 = 9) = 22. Summing every digit at once
(4+9+1+9+8+0 = 31 = 4) is the other common method; it loses masters, which is
why the separate-reduction method is the standard one.

### Name numbers

Expression (Destiny) uses all letters, Soul Urge (Heart's Desire) the vowels,
Personality the consonants. Each name (first, middle, last) is summed and
reduced on its own, then the name totals are added and reduced. Adding every
letter at once is the other method; the two agree on the digit but can
disagree on masters and karmic debt. Per-name reduction is what the major
calculators do.

### The Y rule

Y is a vowel when it sounds like one. Spelling alone cannot settle every
case, so `auto` uses three rules in order:

1. A Y that starts a name and is followed by a vowel is a consonant (Yolanda,
   Yusuf). A starting Y before a consonant is a vowel (Yvonne).
2. A Y right after A, E, I, O, or U is a consonant; the vowel before it
   carries the sound (Kay, Joy, Joyce, Raymond, Audrey, Maya).
3. Every other Y is a vowel (Lynn, Bryan, Ryan, Mary, Sydney's first Y).

Known misses: Kenya and Tanya read as vowels; some teachers count the Y in
Audrey or Murray as a vowel. The `y` option overrides every Y in the name.
W is always a consonant here (a few schools treat the W in "Owen" as a vowel).

### Karmic Debt

13, 14, 16, and 19 count when they appear in the reduction chain of a core
number's total, before the final digit: the Life Path sum (7 + 4 + 8 = 19 for
July 4, 1988), the total of the name parts for Expression, Soul Urge, and
Personality, and the Life Path + Expression sum for Maturity. A birthday on
the 13th, 14th, 16th, or 19th also carries that debt (`birthday.karmic_debt`).
A debt inside a single name's sum (YOLANDA's consonants add to 19) is not
flagged; some calculators do flag it.

### Karmic Lessons and Hidden Passion

Karmic Lessons: the values 1-9 that no letter in the full name has. Hidden
Passion: the value or values with the most letters; ties return every tied
number (the list is sorted). Both are empty when there is no name.

### Pinnacles and Challenges

With month (m), day (d), and year (y) each reduced to 1-9:

- Pinnacles: P1 = m + d, P2 = d + y, P3 = P1 + P2, P4 = m + y.
- Challenges: C1 = |m − d|, C2 = |d − y|, C3 = |C1 − C2|, C4 = |m − y|.
  (Some schools take C3 as the main challenge; the engine just returns all four.)
- Ages: the first period runs from birth to 36 minus the single-digit Life
  Path, the second and third last nine years each, and the fourth runs for the
  rest of life. A Life Path 6 gives 0-30, 31-39, 40-48, 49 on.

### Cycles

- Personal Year = month (1-9) + day (1-9) + current year (1-9), reduced, with
  11 and 22 kept. It runs on the calendar year, January 1 to December 31, the
  majority convention; a minority start it on the birthday.
- Personal Month = Personal Year digit + calendar month, reduced to 1-9.
- Personal Day = Personal Month + day of the month, reduced to 1-9.
- Universal Year = digits of the year (2026 = 10 = 1), with 11 and 22 kept;
  Universal Month = Universal Year digit + month; Universal Day = Universal
  Month + day of the month. These need no name or birth date.

`as_nu_cycles()` uses the date it is given as-is; pass a date already in the
visitor's time zone.

## Chaldean numerology (not implemented)

The Chaldean system, popularized in English by Cheiro (William John Warner,
*Cheiro's Book of Numbers*, 1926), assigns letters values 1-8 by sound rather
than alphabet order (9 is held sacred and never assigned), reads the name the
person goes by rather than the birth name, and pays attention to the compound
number before reduction. Its table and meanings differ from the Pythagorean
ones throughout, so the two cannot be mixed. This app implements Pythagorean
only.

## Sources

Public domain (the tradition the text follows; look for scans on archive.org by
title, since no links were verified when this was written):

- L. Dow Balliett, *How to Attain Success Through the Strength of Vibration*
  (1905). The letter-to-number table and the character of the numbers 1-9.
- L. Dow Balliett, *The Philosophy of Numbers: Their Tone and Colour* (1908).
  Name vibrations, vowels as the inner self, and the meanings of 11 and 22.

Modern method (under copyright; calculation conventions only, no text used):
Juno Jordan, *Numerology: The Romance in Your Name* (1965), and Florence
Campbell, *Your Days Are Numbered* (1931), are the basis of the Life Path,
Pinnacle, Challenge, Karmic Lesson, and Personal Year methods in common use.
Conventions were confirmed against free online summaries and calculators;
nothing was copied from any of them.

Every meaning in the `nu-*.php` files is original text, written plainly for
this app in the second person. It describes tendencies, gifts, and growth
edges, never fixed fate, and makes no medical, legal, or financial
predictions.

## Worked examples (from the test)

| Name, birth date | Life Path | Expression | Soul Urge | Personality | Notes |
|---|---|---|---|---|---|
| Thomas Alva Edison, 1847-02-11 | 6 | 7 | 11 | 5 (debt 14) | Maturity 4 (debt 13), lesson 7 |
| Ana María López, 1980-04-09 | 22 | 6 | 6 | 9 | Accents folded; P1 ends at 32 |
| Lynn Bryant Kay, 1988-07-04 | 1 (debt 19) | 11 | 7 (debt 16) | 22 | Y vowel in Lynn, Bryant; consonant in Kay |
| José Muñoz, 1991-09-22 | 33 | 3 | 2 | 1 | Accented; birthday 22 |
| Yolanda Mary Joyce, 1985-11-29 | 9 | 7 | 9 | 7 (debt 16) | Y consonant, vowel, consonant |
| Mary Ellen Carter, 1972-03-14 | 9 | 8 | 6 (8 with y=consonant) | 2 (9 with y=consonant) | Birthday karmic debt 14 |

## Checked against online calculators (2026-11-25)

- **miniwebtool.com/numerology-calculator** (shows its steps). It sums every
  letter at once, reads every Y as a vowel, and does not fold accents, so only
  the parts that share a method are comparable. Thomas Alva Edison 1847-02-11:
  Life Path 6, Expression 7, Soul Urge 11, Personality 5, all matching. Life
  Paths matched for every example, including the masters (Ana María López 22,
  José Muñoz 33 from 9 + 22 + 2) and Yolanda Mary Joyce (11 + 11 + 5 = 27 = 9).
  Expressions matched for Lynn Bryant Kay (11), Yolanda Mary Joyce (7), and
  Mary Ellen Carter (8). Lynn Bryant Kay with `y=vowel` gives Soul Urge 5, as
  the site does. Mary Ellen Carter's Personality differs (the site: 47 = 11;
  here: 4 + 11 + 5 = 20 = 2) only because the site adds all letters at once.
- **Hans Decoz, worldnumerology.com** (Jordan line). Its Expression article
  reduces each name separately and keeps 11, 22, and 33 at the name level; its
  worked example, Thomas Cruise Mapother, gives 22 + 3 + 6 = 31 = 4, and so does
  this engine. Its Y article gives the same rules as `auto` here: a starting Y
  before a consonant is a vowel (Yvonne), before a vowel a consonant (Yolanda);
  a Y after a vowel is a consonant (Murray, Mickey); after a consonant or
  between consonants a vowel (Barry, Kyle, Bryan).

No engine change was needed.
