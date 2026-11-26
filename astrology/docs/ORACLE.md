# Financial Oracle

Jassen Bowman's Reflection Deck, Financial Reflections edition, read as an
oracle. Added 2026-11-25. Same rules as the other modalities: no account to
draw, the reading lives in its URL, an account only to save.

**The oracle messages are a DRAFT.** Every other word on these pages is
Jassen's, copied verbatim from his deck; the 36 messages in
`includes/meanings/or-messages.php` are Claude's first draft in his voice and
are waiting for him to rewrite them. Nothing marks them as draft on the site.

## Where the words come from

| Field | On the page as | Source | Status |
|---|---|---|---|
| `name` | card title | `cards.php` | Jassen's, verbatim |
| `meaning` | "The card" / "The card's full reading" | `editions/finance.php` | Jassen's, verbatim |
| `sit` | "Sit with this" | `editions/finance.php` | Jassen's, verbatim |
| `keep` | the quoted line, and printed on the card face | `editions/finance.php` | Jassen's, verbatim |
| `message` | "The message" | `includes/meanings/or-messages.php` | **DRAFT, new writing** |
| spread positions and lenses | labels over each card | `as_or_spreads()` in `includes/oracle.php` | new writing, also worth his review |

The source files are the web copy at
`hypnosis/website/apps/reflections/includes/` (`cards.php` and
`editions/finance.php`), which is newer than `writer/reflections/` (edited
2026-10-27, American "gray" where the book copy says "grey"; that is the only
difference). `bin/build-oracle-data.php` copies them into
`includes/oracle-data.php`; never edit that file by hand. If the deck's words
change, re-run the script (it only runs on the Mac, where the source exists)
and `php bin/test-oracle.php`, which compares every field to the source.

To rewrite a message, edit `includes/meanings/or-messages.php` (keyed by card
slug, one paragraph each). The test checks each message for 40-90 words, at
most one em dash, no emoji, and no prediction words (universe, manifest,
windfall, guarantee, "you will get/receive/win").

## The deck

36 cards, upright only. The deck has no reversed meanings, so the oracle has
none. The order is the printed order (No. 1 Ballast to No. 36 Nightwatch),
which is the order of `cards.php`. The deck has no suits or sections.

## Spreads

- **Card of the day** (`s=day`): one card for everyone, the same all day in
  America/Chicago. `as_or_daily()` is the first 28 bits of
  `sha256('as-oracle-daily:YYYY-MM-DD')` mod 36, plus 1, the same method as
  the I Ching's daily hexagram. Ten years of dates hit every card 50-160 times
  (the test checks this). A day link carries its date (`&d=`), and the page
  refuses a card that is not that date's card, so a day link cannot be forged
  into a different card.
- **One card** (`s=one`).
- **Three cards** (`s=three`): Where your money has been, Where it is now,
  What it is asking of you.
- **The money check-in** (`s=five`): five positions in the order of the
  deck's own year-end review (`includes/yearend.php` in the Reflections code,
  whose arc runs settle before judging, see what the year exposed, name what
  held, put down what is not yours, take one step): What needs to settle first,
  What has been exposed, What is holding you steady, What is not yours to
  carry, The next step.

Each position has a one-sentence "lens" shown above that card's message.
Multi-card readings end with the keeplines in order, as one short paragraph.

Draws shuffle the 36 numbers server-side (Fisher-Yates with `random_int`) and
deal one per position. No card appears twice in a reading.

## URLs

```
oracle.php?s=three&q=...&draw=1      shuffles, 303s to the reading with &new=1
oracle-reading.php?s=three&c=4,27,12&q=What+am+I+avoiding
oracle-reading.php?s=day&c=29&d=2026-11-25
oracle-reading.php?id=123            a saved reading (owner only)
oracle-card.php?c=27
oracle-cards.php
oracle-history.php[?card=N|?journal=1|?page=N]
```

`&new=1` starts the cards face down and turns them over one by one (tap to turn
one sooner, or "Turn over all"); the reading opens when the last card is up,
and `new=1` is then removed from the address bar so a reload or a shared link
shows the finished reading. Without JavaScript the cards are face up.

## Saving

POST to `oracle-reading.php` with CSRF. Signed in: saved now (a repeat save of
the same cards within ten minutes returns the same row). Signed out: held in
`$_SESSION['as_pending_oracle']` and claimed by `claimPendingOracle()` from
`auth-return.php`. Notes are edited and readings deleted on
`oracle-history.php` (POST, CSRF, PRG, scoped to the user).

Tables (migration `013_oracle.sql`): `as_oracle_readings` (spread, cards,
`day` for a card of the day, question, note) and `as_oracle_reading_cards`
(one row per card, for most-drawn counts and the history filter). The history
page shows most-drawn cards, the cards that most often land in the last
position of three-card readings and check-ins ("what your money keeps asking of
you"), and the journal.

## Art

`public/img/oracle/NN-slug.webp` and `back.webp`, 600 x 1037, 15-40 KB each,
made by `python3 bin/build-oracle-art.py` from Jassen's printed oracle tarot
deck (`writer/reflections/dtc-tarot/finance/`, built 2026-11-13 by
`build-oracle.sh`): each 900 x 1500 face has its 1/8in bleed cut off (leaving
the 2.75 x 4.75in trim) and is scaled to 600 wide. The faces carry the
watercolour, the name, the keepline, and "No. N", so the page lays nothing over
them; the alt text repeats the name and keepline. No Gemini: every card had
art. The paintings are the originals in `art/watercolor/<slug>.jpg`, the same
ones the paperback uses, not the four `-2` alternates.

## Outbound link

The landing page says the deck is also a printed deck and a book by Jassen and
links to https://financialhypnosis.com/reflections. That is the only outbound
link (Jassen's own site).

## Tests

`php bin/test-oracle.php`: the 36 names in printed order (written out
independently), every field against the Reflections source, every image at
600 x 1037, the draft-message rules, the codec (bad spreads, duplicates, 0,
37, leading zeros, day links with the wrong card or date), 200 draws per
spread, all 36 reachable, the daily card's stability, spread, and Chicago date,
text cleaning, and the face markup. `php bin/build-oracle-data.php --check`
says whether `oracle-data.php` is current.
