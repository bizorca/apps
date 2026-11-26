# Rune sources

What `includes/meanings/rn-*.php` is built from, and how each source was used.

## The poems (primary)

**Bruce Dickins, *Runic and Heroic Poems of the Old Teutonic Peoples* (Cambridge University Press, 1915).**

- Copy used: Internet Archive scan of the Cornell copy, https://archive.org/details/cu31924026361612 (plain text `cu31924026361612_djvu.txt`).
- Used for the original text of all three poems: the Old English Rune Poem (pp. 12-23), the Old Norwegian Rune Rhyme (pp. 24-27), and the Old Icelandic Rune Poem (pp. 28-33), including the Icelandic Latin glosses and alliterating "chieftain" words. The OCR garbles the special letters (þ comes out as "]?" and similar), so each stanza was corrected by hand against the standard edited text and its letters restored (þ, ð, æ, ǫ, and long vowels in the Norse). Dickins's emendations are kept (for example "on middum," supplied by Grein, in the Perthro stanza, shown in brackets). The page images were not re-checked; a spot check against the scan is worth doing before quoting these elsewhere.
- The medieval poems themselves are in the public domain. Dickins's edition was published in 1915 and is in the public domain in the United States (published before 1931). Dickins died in 1978, so his own translation may still be in copyright in the UK and other life-plus-70 countries. For that reason **none of his translations are reproduced**: every translation in `rn-poems.php` is our own, made line by line from the original, with Dickins's English used only as a check on sense. His notes informed the "what is known" text (the aurochs, os as Latin "mouth," the poplar in the birch stanza, the yew rune's shape).
- The underlying witnesses Dickins edits: George Hickes, *Linguarum Veterum Septentrionalium Thesaurus* (1705), for the Old English poem (the manuscript, Cotton Otho B.x, burned in 1731); Ole Worm's 1636 copy for the Norwegian poem; and AM 687d 4to (c. 1500) and later manuscripts for the Icelandic poem.

## Other primary texts (public domain)

- **Tacitus, *Germania*, chapter 10** (98 CE), on casting lots: "virgam frugiferae arbori decisam in surculos amputant eosque notis quibusdam discretos super candidam vestem temere ac fortuito spargunt." Paraphrased on `runes.php` and in `docs/RUNES.md`. Cross-checked against the Church and Brodribb translation (1868, public domain).
- **Völuspá, stanza 20** (Poetic Edda, Codex Regius, c. 1270), naming the Norns Urðr, Verðandi, and Skuld, who "skáru á skíði" (carved on wood). Used for the three-rune spread's position names.
- **Hávamál, stanza 47**, the source of the Icelandic poem's "maðr er manns gaman."
- **Codex Vindobonensis 795** (9th century), the Gothic letter names in the `gothic` field, as reported by Dickins and standard references.

## Reference facts (cross-checked, not copied)

- The Unicode Standard, Runic block (U+16A0-U+16FF), for code points and character names; `bin/test-runes.php` checks the names with `IntlChar::charName()`.
- The Kylver stone (Gotland, c. 400) and the Vadstena and Grumpan bracteates for the order and the three groups of eight; standard handbook descriptions (for example R. I. Page, *Runes*, British Museum Press, 1987) were consulted for dates and for which names are firm and which are reconstructed. No text was copied.
- Ralph Blum, *The Book of Runes* (1982), cited only as the origin of the blank rune. Not used for any meaning.
- Popular modern rune books and websites were consulted only to see where modern practice agrees (which runes are listed as non-reversible, the common five-rune cross). All keywords and meanings in `rn-texts.php` were written fresh from the rune names and the poems.

## What was written fresh

All upright and merkstave meanings, keywords, "what is known" notes, questions, spread position texts, ætt summaries, and poem translations are original to Starloom (2026).
