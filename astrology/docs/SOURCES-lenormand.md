# Lenormand sources

What `includes/lenormand-data.php` is built from, and how each source was
used. All card text (meanings, sheet paraphrases, game notes, pair text) is
written fresh in modern English; nothing is copied from any modern book or
translation.

## Primary sources (public domain)

**J. K. Hechtel, *Das Spiel der Hoffnung* ("The Game of Hope"), Nuremberg:
G. P. J. Bieling, c. 1799.** A 36-card illustrated game with a four-page
instruction leaflet. A copy of the cards and leaflet is in the British Museum
(reg. 1896,0501.495); Bieling's advertisement listing the game is dated 1799.

- Used for: the order and names of the 36 cards, the French and German
  playing-card insets printed at the top of each card, every card's role on
  the game board (`game`: which squares pay, cost, send the player back, or
  win), the forfeit and song squares, and the oracle layout itself (shuffle,
  cut, lay out four rows of eight and a fifth row of four, then tell the story
  from the Woman, 29, or the Man, 28, and the cards around them), which is the
  Grand Tableau the pages build.
- Read through: the English translation of the leaflet by Steph Myriel
  Es-Tragon (Tarot Professionals Ltd, 2012),
  https://www.tarotassociation.net/lenormand/GameofHope.pdf. The translation
  is copyrighted, so it was used only to learn what the 1799 rules say; no
  wording was taken from it, and the game notes are our own paraphrase of the
  rules.
- Inset table cross-checked against the Hechtel article on Wikipedia,
  https://en.wikipedia.org/wiki/Johann_Kaspar_Hechtel (French and German
  suits for all 36 cards). `bin/test-lenormand.php` writes the table out
  independently and checks the data against it.

**The "Philippe Lenormand" instruction sheet, Germany, c. 1846.** The one-page
sheet sold with most nineteenth-century Petit Lenormand decks in German and,
in American editions, in English translation (for example the decks of
Charles Magnus, New York, c. 1855, and McLoughlin Bros., New York, from 1867;
*The Evening World*, New York, reproduced it on October 19, 1903). It is the
first written list of the cards' fortune-telling meanings and the source of
reading a card by its distance from the person.

- Used for: the `sheet` field (each card near and far from the significator),
  the lucky/unlucky sorting behind `tone`, and the practice of judging
  distance in the Grand Tableau.
- Caveat, stated plainly: no scan or full transcription of the sheet could be
  fetched during this work (Project Gutenberg was down, and the blogs that
  discuss it refused automated access). The `sheet` notes were written from
  the widely repeated content of the sheet and checked against secondary
  summaries (Mary K. Greer, "19th Century American Lenormand Decks," 2015,
  https://marykgreer.com/2015/03/26/19th-century-american-lenormand-decks/,
  and articles on the Fox and Coffin entries at globalspiritualstudies.com).
  Before treating any single near/far note as a quotation of 1846, check it
  against a facsimile of the sheet. The Tree, Garden, and Mountain notes are
  the ones most worth checking.

## Later conventions (labeled as such on the pages)

- **Timing** (`timing`) and the **yes/no lean** come from twentieth-century
  German-school reading practice, built on the old lucky/unlucky sorting.
  Pages say so wherever they show them.
- **The pair rule** (first card is the subject, second describes it),
  **houses** (position n is the house of card n), **knighting**, and the
  **cards of fate** (the last row of four) are standard modern Grand Tableau
  technique. The method is described in `docs/LENORMAND.md`; the code and its
  wording are original.
- **Classic pairs** (`as_ln_classic_pairs()`): combinations readers commonly
  give the same meaning (Heart + Ring, Fish + Mice, Stork + House). The
  pairings are common knowledge; each line of text is ours.

## Art

Painted with Gemini (`gemini-3-pro-image`) by `bin/generate-lenormand-art.py`
from scene descriptions of the traditional emblems; original images, no
reference images used. Every image was reviewed and the ones with stray
panels, wrong borders, or a thin subject were regenerated
(`art-src/lenormand/generation-log.tsv` lists every call).
