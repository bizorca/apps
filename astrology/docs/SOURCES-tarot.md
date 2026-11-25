# Tarot sources

What `includes/tarot-data.php` is built from, and how each source was used.

## Primary source

**A. E. Waite, *The Pictorial Key to the Tarot* (London: Rider, 1910; public domain).**

- Reference edition: https://sacred-texts.com/tarot/pkt/index.htm (Part II has the Major Arcana symbolism, Part III the Minor Arcana descriptions and the upright and reversed "divinatory meanings").
- Working copy: sacred-texts blocks automated fetches, so the text was read from the Internet Archive's scan of the sacred-texts edition, https://archive.org/details/a.-e.-waite-the-pictorial-key-to-the-tarot (plain text: `A.E. Waite - The Pictorial Key to the Tarot_djvu.txt`).
- Used for the traditional meaning of every card (upright and reversed), the `description` of what each card shows (Waite's own descriptions of the Pamela Colman Smith designs), the Waite numbering (Strength 8, Justice 11), and the verbatim `waite` quotation on every card.
- Every `waite` field was machine-checked as an exact substring of this text. Waite's British spellings ("shew," "valour," "harmonises") are kept as he wrote them.
- A second witness for OCR errors: L. W. de Laurence's 1918 reprint, *The Illustrated Key to the Tarot* (Project Gutenberg #43548, https://www.gutenberg.org/ebooks/43548), which reproduces Waite's text almost word for word. Where the two differ (de Laurence Americanizes "shew" to "show" and "snow-storm" to "snowstorm"), the Waite scan wins. Nothing was quoted from de Laurence.

The meanings themselves are original modern English written to stay faithful to Waite. None of his archaic wording is reused outside the `waite` field.

## Correspondences

**The Golden Dawn's *Book T: The Tarot* (S. L. MacGregor Mathers, c. 1888; public domain).**

- Copy used: https://archive.org/details/book-t-the-tarot
- Used for the `astrology` field and to cross-check the tone of the minor cards. Book T gives the planet or sign of each trump, the "Root of the Powers" title for each ace, the 36 decan rulers for the pips (Chaldean order starting with Mars in Aries on the Two of Wands), and the elemental ranks of the courts. Its titles for the pips ("Lord of Dominion," "Lord of Blended Pleasure," "Lord of Shortened Force," and so on) were used as a cross-check on the traditional sense of each number.
- The `element` field for majors follows the element of the card's sign, or the element conventionally paired with its planet (Mercury Air, Moon Water, Venus Earth, Jupiter Fire, Mars Fire, Sun Fire, Saturn Earth). Minors take the element of their suit.

## Cross-checks (not copied)

These modern summaries were consulted only to confirm that each meaning sits within the current Rider-Waite-Smith consensus. No text was copied from them; both are copyrighted.

- Biddy Tarot card meanings, https://www.biddytarot.com/tarot-card-meanings/
- Labyrinthos tarot card meanings, https://labyrinthos.co/blogs/tarot-card-meanings-list
- Wikipedia, "Major Arcana," https://en.wikipedia.org/wiki/Major_Arcana (the Strength and Justice renumbering and its Golden Dawn rationale)

## Choices where the sources disagree

- **Waite's divinatory lists versus his own symbolism.** Waite's Part III lists are older cartomancy readings that he himself calls "artificial and arbitrary," and some contradict the cards' imagery. Where they clash, the meanings follow the imagery and the reading most RWS readers use, and keep Waite's list where it fits. Examples: The Star (Waite lists "loss, theft, privation" first and hope second; written as hope and healing), The Hermit (Waite lists "treason, dissimulation, roguery"; written as introspection and guidance, which is what his Part II commentary describes), and The Magician (Waite's list includes "sickness, pain, loss"; written as skill and will).
- **Reversals.** Several of Waite's reversed meanings run the opposite way from the modern reading. Wheel of Fortune reversed is "increase, abundance" in Waite and setbacks in current practice; The Empress reversed is "light, truth" in Waite and creative block today; The Sun reversed is "the same in a lesser sense." These follow the modern reading, softened toward Waite where possible (The Sun reversed reads as dimmed joy, not disaster). Where Waite's reversal is distinctive and still useful, the text says so: Four of Wands (meaning "remains unaltered"), Four of Cups (novelty, new relations), Six of Cups (the future, renewal), and Nine of Swords (doubt, suspicion).
- **Two of Cups reversed.** Waite gives no reversed meaning. The reversed text uses the common modern reading (imbalance, strained communication).
- **Outer planets.** The Golden Dawn gave The Fool, The Hanged Man, and Judgement to the elements Air, Water, and Fire (Book T calls Judgement "Spirit and Fire"). The `astrology` field uses the modern outer-planet attributions (Uranus, Neptune, Pluto) per the page contract, and the `element` field keeps the Golden Dawn element.
- **Court cards.** Golden Dawn courts are King (mounted), Queen, Prince (in a chariot), and Princess, and writers map them to RWS ranks differently. This file follows the common Golden Dawn-to-RWS mapping: Page as the Earth of the suit, Knight as Fire, Queen as Water, and King as Air. Some modern sources swap Knight and King (King as Fire). Book T's zodiac spans for the courts were left out because they depend on which mapping you use.
- **Judgement spelling.** The slug and name use "Judgement," as printed on the RWS card. Waite's book title for the card is "The Last Judgment."
