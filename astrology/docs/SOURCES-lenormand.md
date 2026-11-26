# Lenormand sources

What `includes/lenormand-data.php` is built from, and how each source was
used. All card text (meanings, sheet notes, game notes, pair text) is
written fresh in modern English; nothing is copied from any modern book or
translation. The sheet notes restate the public-domain 1903 English text.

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
Charles Magnus, New York, c. 1855, and McLoughlin Bros., New York, from 1867).
It is the first written list of the cards' fortune-telling meanings and the
source of reading a card by its distance from the person. The 1848 Weigel
catalogue names the original German edition: *Erklärung des Kartenspiels d.
berühmten Wahrsagerin Mlle. Lenormand*, Coblenz: Reiff, 1846. No copy of the
German sheet was found online in full.

- Used for: the `sheet` field (each card's conditions: near and far from the
  significator, the clouds' light and dark sides, left and right, above and
  below, and neighboring cards), the lucky/unlucky sorting behind `tone`, and
  the practice of judging distance in the Grand Tableau.
- Read through: the English printing in *The Evening World* (New York),
  "The Evening World's Home Magazine," Monday, October 19, 1903, "How to Tell
  Fortunes No. 1 With Fortune-Telling Cards." It gives all 36 cards in the
  usual nineteenth-century English translation, the dealing instructions, a
  sample Grand Tableau for a woman, and "Phillippi's" reading of it. A U.S.
  newspaper of 1903, so in the public domain. Scan: the photo of the page in
  Mary K. Greer, "19th Century American Lenormand Decks" (2015),
  https://marykgreer.com/2015/03/26/19th-century-american-lenormand-decks/
  (local copy `art-src/lenormand-sheet/evening-world-1903-10-19-scan.jpg`).
  Original: Library of Congress, Chronicling America, *The Evening World*,
  LCCN sn83030193, issue of 1903-10-19 (the Home Magazine page; page number
  not confirmed).
- Verbatim transcription: `art-src/lenormand-sheet/philippe-sheet-evening-world-1903-verbatim.txt`,
  spot-checked against the scan for every card; a modern gloss is beside it.
- How the `sheet` notes were written: each note restates, in plain modern
  English, every condition the 1903 text gives for that card and nothing it
  doesn't (2026-11-25; the earlier notes, written from secondary summaries,
  were replaced wherever they differed). They are our wording, not quotations.
  Two limits remain. The 1903 text is a translation of the German, so a
  nuance of the 1846 original may differ; and a few figures in the sample
  reading are hard to read in the scan (marked `[?]` in the transcription).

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
