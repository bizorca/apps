# Sound healing: sources

What the frequency sets, the instrument models, and the copy on `sound.php`
rest on. All page text is written fresh. Where a set of numbers is a modern
invention, the page says so.

## Public-domain primary sources

- **Lord Rayleigh (J. W. Strutt), *The Theory of Sound*, vol. 1, London:
  Macmillan, 1877.** Flexural vibration of rings (the inharmonic overtone
  ratios n(n²−1)/√(n²+1), which the singing-bowl partials approximate) and of
  free bars (1 : 2.756 : 5.404, used for the chimes).
- **Arthur Avalon (Sir John Woodroffe), *The Serpent Power*, London: Luzac,
  1919.** English translation of Purnananda's *Ṣaṭ-cakra-nirūpaṇa* (1577),
  the source of the seven-chakra names and places used on the pages. It
  contains no musical notes or rainbow colors; the page says those are
  twentieth-century Western additions.
- **C. V. Raman, "On some Indian stringed instruments," *Proceedings of the
  Indian Association for the Cultivation of Science* 7 (1921).** The
  curved bridge (jawari) of the tanpura and the buzzing, swelling brightness
  it gives each pluck, which the tanpura voice imitates with a filter sweep.
- **Heinrich Wilhelm Dove, 1839.** First description of binaural beats. Cited
  from the standard histories of psychoacoustics; the original paper was not
  consulted, so the page gives only the name and year.
- ***Ut queant laxis*,** the eighth-century hymn to John the Baptist
  (attributed to Paul the Deacon), whose line openings Guido of Arezzo used
  for the syllables Ut, Re, Mi, Fa, Sol, La (Epistola de ignoto cantu,
  c. 1025).

## Facts and measurements used for cross-checking (not copied)

- **Gerald Oster, "Auditory beats in the brain," *Scientific American* 229
  (1973): 94-102.** Popularized binaural beats; the page names the date only.
- **Hans Berger, "Über das Elektrenkephalogramm des Menschen," *Archiv für
  Psychiatrie* 87 (1929).** First human EEG recordings; the band names are the
  later standard convention (delta below 4 Hz, theta 4-8, alpha 8-13, beta
  13-30, gamma above 30).
- **Hans Cousto, *Die kosmische Oktave* (1984; idea dated 1978).** The method
  f = 2ⁿ / T. Only the method and the resulting numbers are used (facts, not
  expression). `bin/test-sound.php` recomputes every tone that has a period
  from standard orbital data (sidereal periods: Mercury 87.969 d, Venus
  224.701 d, Mars 686.980 d, Jupiter 4332.59 d, Saturn 10759.22 d; synodic
  month 29.530589 d; tropical year 365.242199 d; mean solar day). The Sun's
  126.22 Hz is Cousto's published figure, which he derived differently; it is
  labeled that way.
- **Tuning standard:** the 1939 London conference that set A = 440 Hz and
  ISO 16 (1955, revised 1975). Verdi's 1884 letter favoring a lower pitch
  near A = 432 is cited as history only.
- **Solfeggio frequencies:** Joseph Puleo's claim (1974) and Leonard G.
  Horowitz and Joseph S. Puleo, *Healing Codes for the Biological Apocalypse*
  (1999), read only to describe where the numbers came from. Their health
  claims are explicitly not repeated; the page says they have no evidence.
- **Singing-bowl acoustics:** published measurements of Tibetan bowls (for
  example O. Inácio, L. Henrique, and J. Antunes, "The dynamics of Tibetan
  singing bowls," *Acta Acustica united with Acustica* 92, 2006) report
  partial ratios near 1 : 2.7 : 5.1 : 8.3 and the split doublets that cause
  beating. Used to choose the ratios and beat rates, which are rounded.
- **Evidence on beats and mood:** the page summarizes the literature as mixed
  (some small studies report modest relaxation or anxiety effects, others find
  none). No study is quoted.

## Code

- **Paul Kellet's refined pink-noise filter,** posted to the music-dsp mailing
  list in 1999 and released into the public domain.
- **Slack Tide's `beats.js`** (`hypnosis/slacktide/public/assets/beats.js`,
  Jassen's own code): the hard-routed ChannelMerger for binaural beats and the
  rule that every gain change is a linear ramp. Read only; nothing there was
  changed.
- **mulberry32** (a public-domain 32-bit PRNG by Tommy Ettinger) for
  reproducible noise and event timing.
