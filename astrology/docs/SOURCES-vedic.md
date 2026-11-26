# Vedic astrology (Jyotish) text sources

Every interpretation in the Vedic section is original text, written fresh in
plain modern English, in the second person. The sources below set the
traditional meanings it follows (dignities, house significations, nakshatra
deities and symbols, dasha themes); none of their wording is quoted or
paraphrased line by line. Classical texts often speak of "wife" and "sons" and
predict illness, death, or ruin outright; the text here modernizes the first to
partners and children and recasts the second as tendencies that take effort
and care. Modern references were used only to confirm that a meaning is
mainstream, never copied.

## Public-domain sources (the tradition the text follows)

All links below were confirmed to exist on archive.org (metadata checked on
2026-11-25).

- Varahamihira, *Brihat Jataka*, translated by N. Chidambaram Iyer (Madras:
  Foster Press, 1885). Dignities, sign natures, the Lagna, and the effects of
  grahas in houses (ch. 20).
  https://archive.org/details/brihatjatakavar00iyergoog (Harvard copy, scanned
  by Google) and https://archive.org/details/b2488442x
- The same translation, second edition (Madras: Thompson & Co., 1905).
  https://archive.org/details/brihatjataka00varaiala
- Varahamihira, *The Brihajjatakam of Varaha Mihira*, translated by Swami
  Vijnanananda (Hari Prasanna Chatterjee) (Allahabad: Panini Office, 1912;
  Sacred Books of the Hindus). The archive.org scan is the 1979 Oriental Books
  Reprint Corporation reissue, whose imprint page states "First published in
  1912 by Panini Office, Allahabad"; only the 1912 text was relied on.
  https://archive.org/details/BrihatJatakaOfVarahamihiraBySwamiVijnananda

Also on archive.org, not relied on:

- B. Suryanarain Rao, *Brihat Jataka*, English translation. The Digital Library
  of India metadata dates it 1919; the edition was not checked further.
  https://archive.org/details/in.ernet.dli.2015.406251

Checked and not used as a source:

- Sepharial, *Hindu Astrology*. No book by that title dated 1920 could be
  confirmed. Sepharial's Hindu material is Book IV ("Hindu Astrology") of his
  *Manual of Astrology* (first published in the 1890s as *A New Manual of
  Astrology*; the first-edition date was not confirmed). The only scan found on
  archive.org is W. Foulsham's 1979 reissue (copyright Foulsham, with later
  additions such as Pluto), so it was not used:
  https://archive.org/details/sepharial-manual-of-astrology . Bookseller
  reprints titled *Hindu Astrology* are extracts of that Book IV. Sepharial's
  1920 book is *Astrology: How to Make and Read Your Own Horoscope*, a Western
  manual (Project Gutenberg #46963).
- Kalyana Varma, *Saravali*. Only the Sanskrit text edited by V. Subrahmanya
  Sastri (Bombay: Nirnaya Sagar, 1907) was found
  (https://archive.org/details/saravali00kalyuoft). No pre-1929 English
  translation could be confirmed, so Saravali is not listed as a source.
- *Brihat Parashara Hora Shastra* (BPHS). No pre-1929 English translation could
  be confirmed. The well-known English translation, by R. Santhanam (Ranjan
  Publications, 1984), is copyrighted; it is not a source for this text and
  nothing was taken from it.
- sacred-texts.com refused automated requests (HTTP 403), so no sacred-texts
  page could be confirmed.

## Modern cross-checks (no text used)

Meanings were checked against the mainstream consensus from general knowledge;
none of these was opened while writing, and nothing was copied or paraphrased:

- B. V. Raman, *A Manual of Hindu Astrology* (1935) and *Hindu Predictive
  Astrology* (1938), copyrighted. Dignities and dasha lengths.
- R. Santhanam's BPHS translation (1984, copyrighted), for the standard dignity
  scheme and dasha order only.
- Common modern nakshatra references for deity and symbol lists, which vary a
  little between authors (for example Krittika's razor or flame, Jyeshtha's
  earring or talisman).

## Files

### `includes/meanings/vd-rashi.php`

The nine grahas and the Lagna in each of the 12 sidereal signs (keys 0..11 =
Mesha..Meena). Follows the classical dignities: exaltation, debilitation, own
sign, and moolatrikona where it matters (Sun in Simha, Moon in Vrishabha, Mars
in Mesha, Mercury in Kanya, Jupiter in Dhanu, Venus in Tula, Saturn in Kumbha).
Other signs are colored by their lord. Rahu and Ketu get little in the classical
texts; their text says the sign lord flavors the node and names the
disagreement over node exaltations instead of picking a scheme. Lagna text
describes temperament and manner, without physical predictions.

### `includes/meanings/vd-bhava.php`

House names, titles, and topics for the 12 whole-sign bhavas counted from the
Lagna (`alt` holds the second classical name for 4, 6, 7, and 8), and the nine
grahas in each bhava, in the manner of *Brihat Jataka* ch. 20. Follows the
classical rules that malefics (Sun, Mars, Saturn, Rahu, Ketu) do well in the
upachaya houses 3, 6, 10, and 11, that 6, 8, and 12 are dusthanas, and that the
Sun and Mars have directional strength in the 10th. Hard placements are
written as effort, lessons, or areas needing care.

### `includes/meanings/vd-nakshatra.php`

The 27 nakshatras from Ashwini to Revati: keywords and text for the Moon or a
graha placed there, drawing on each nakshatra's deity and symbol.

### `includes/meanings/vd-dasha.php`

Vimshottari mahadasha and antardasha texts for the nine grahas, with period
lengths (Sun 6, Moon 10, Mars 7, Rahu 18, Jupiter 16, Saturn 19, Mercury 17,
Ketu 7, Venus 20 years). Each mahadasha text notes that results depend on the
lord's dignity and house. Saturn, Rahu, and Ketu periods are described as work
and change, never as doom.

### Conventions

- Sidereal zodiac, whole-sign houses from the Lagna.
- No medical, legal, or financial predictions; no predictions of death,
  disease, or divorce; no gendered assumptions.

## Engine

The calculations are documented in `docs/VEDIC.md`. The Lahiri ayanamsa follows
the Indian Calendar Reform Committee's 1955 definition (23°15'00.658" on 1956
March 21) as stored in the Swiss Ephemeris, carried forward with the IAU 2006
precession (Capitaine et al. 2003). Positions, nakshatras, and dashas were
checked against Swiss Ephemeris 2.10 (pyswisseph, run locally and not shipped)
and two charts published by AstroSage (astrosage.com celebrity pages for Indira
Gandhi and Narendra Modi, read 2026-11-25). The yoga explanations and the Mangal
dosha note in `public/vedic-chart.php` are written fresh from the same
Brihat Jataka translations.
