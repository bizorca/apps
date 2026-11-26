<?php
/**
 * The 24 runes of the Elder Futhark in the order of the Kylver stone
 * (Gotland, c. 400), which ends ...Ingwaz, Dagaz, Othala. Some inscriptions
 * (the Vadstena and Grumpan bracteates) swap the last two; see docs/RUNES.md.
 *
 * Keys, 1..24:
 *   slug      URL key
 *   name      the reconstructed Proto-Germanic name, as modern books spell it
 *   pgmc      the scholarly reconstruction (starred: never written down)
 *   gloss     what the reconstructed name means
 *   sound     the sound the rune stands for in inscriptions
 *   char      Unicode Runic block code point (alt text only, never the art)
 *   oe, on    the attested Old English and Old Norse rune names (null where
 *             the Younger Futhark dropped the rune)
 *   gothic    the letter name in the Gothic alphabet list of Codex
 *             Vindobonensis 795 (9th century), where one is recorded
 *   certain   how sure the name reconstruction is: 'firm' (the Old English,
 *             Norse, and Gothic names agree), 'likely', or 'uncertain'
 *   strokes   the stave as straight line segments [x1, y1, x2, y2] in a
 *             60 x 100 box, y downward. Merkstave is the same drawing turned
 *             180 degrees; bin/test-runes.php checks the reversible flag in
 *             includes/runes.php against this geometry.
 */
return [
    1 => ['slug' => 'fehu', 'name' => 'Fehu', 'pgmc' => '*fehu', 'gloss' => 'cattle, wealth', 'sound' => 'f', 'char' => 0x16A0,
          'oe' => 'feoh', 'on' => 'fé', 'gothic' => 'fe', 'certain' => 'firm',
          'strokes' => [[22, 10, 22, 90], [22, 30, 44, 12], [22, 50, 44, 32]]],
    2 => ['slug' => 'uruz', 'name' => 'Uruz', 'pgmc' => '*ūruz', 'gloss' => 'aurochs (the wild ox)', 'sound' => 'u', 'char' => 0x16A2,
          'oe' => 'ūr', 'on' => 'úr', 'gothic' => 'uraz', 'certain' => 'likely',
          'strokes' => [[16, 90, 16, 10], [16, 10, 44, 32], [44, 32, 44, 90]]],
    3 => ['slug' => 'thurisaz', 'name' => 'Thurisaz', 'pgmc' => '*þurisaz', 'gloss' => 'giant (Old English: thorn)', 'sound' => 'th', 'char' => 0x16A6,
          'oe' => 'þorn', 'on' => 'þurs', 'gothic' => 'thyth', 'certain' => 'likely',
          'strokes' => [[20, 10, 20, 90], [20, 32, 40, 50], [40, 50, 20, 68]]],
    4 => ['slug' => 'ansuz', 'name' => 'Ansuz', 'pgmc' => '*ansuz', 'gloss' => 'a god, one of the Æsir', 'sound' => 'a', 'char' => 0x16A8,
          'oe' => 'ōs', 'on' => 'óss', 'gothic' => 'aza', 'certain' => 'firm',
          'strokes' => [[20, 10, 20, 90], [20, 12, 42, 32], [20, 32, 42, 52]]],
    5 => ['slug' => 'raidho', 'name' => 'Raidho', 'pgmc' => '*raidō', 'gloss' => 'riding, journey', 'sound' => 'r', 'char' => 0x16B1,
          'oe' => 'rād', 'on' => 'reið', 'gothic' => 'reda', 'certain' => 'firm',
          'strokes' => [[18, 10, 18, 90], [18, 10, 40, 30], [40, 30, 18, 50], [18, 50, 42, 90]]],
    6 => ['slug' => 'kenaz', 'name' => 'Kenaz', 'pgmc' => '*kenaz or *kaunan', 'gloss' => 'torch (Old English); sore (Norse)', 'sound' => 'k', 'char' => 0x16B2,
          'oe' => 'cēn', 'on' => 'kaun', 'gothic' => 'chozma', 'certain' => 'uncertain',
          'strokes' => [[40, 30, 20, 50], [20, 50, 40, 70]]],
    7 => ['slug' => 'gebo', 'name' => 'Gebo', 'pgmc' => '*gebō', 'gloss' => 'gift', 'sound' => 'g', 'char' => 0x16B7,
          'oe' => 'gyfu', 'on' => null, 'gothic' => 'geuua', 'certain' => 'firm',
          'strokes' => [[12, 20, 48, 80], [48, 20, 12, 80]]],
    8 => ['slug' => 'wunjo', 'name' => 'Wunjo', 'pgmc' => '*wunjō', 'gloss' => 'joy', 'sound' => 'w', 'char' => 0x16B9,
          'oe' => 'wynn', 'on' => null, 'gothic' => 'uuinne', 'certain' => 'likely',
          'strokes' => [[20, 10, 20, 90], [20, 10, 40, 28], [40, 28, 20, 46]]],
    9 => ['slug' => 'hagalaz', 'name' => 'Hagalaz', 'pgmc' => '*hagalaz', 'gloss' => 'hail', 'sound' => 'h', 'char' => 0x16BA,
          'oe' => 'hægl', 'on' => 'hagall', 'gothic' => 'haal', 'certain' => 'firm',
          'strokes' => [[16, 10, 16, 90], [44, 10, 44, 90], [16, 38, 44, 62]]],
    10 => ['slug' => 'naudiz', 'name' => 'Naudiz', 'pgmc' => '*naudiz', 'gloss' => 'need, constraint', 'sound' => 'n', 'char' => 0x16BE,
          'oe' => 'nȳd', 'on' => 'nauðr', 'gothic' => 'noicz', 'certain' => 'firm',
          'strokes' => [[30, 10, 30, 90], [18, 38, 42, 62]]],
    11 => ['slug' => 'isa', 'name' => 'Isa', 'pgmc' => '*īsaz', 'gloss' => 'ice', 'sound' => 'i', 'char' => 0x16C1,
          'oe' => 'īs', 'on' => 'íss', 'gothic' => 'iiz', 'certain' => 'firm',
          'strokes' => [[30, 10, 30, 90]]],
    12 => ['slug' => 'jera', 'name' => 'Jera', 'pgmc' => '*jēra', 'gloss' => 'year, a good harvest', 'sound' => 'j (as y in yes)', 'char' => 0x16C3,
          'oe' => 'gēr', 'on' => 'ár', 'gothic' => 'gaar', 'certain' => 'firm',
          'strokes' => [[28, 20, 12, 40], [12, 40, 28, 60], [32, 40, 48, 60], [48, 60, 32, 80]]],
    13 => ['slug' => 'eihwaz', 'name' => 'Eihwaz', 'pgmc' => '*īwaz or *eihwaz', 'gloss' => 'yew tree', 'sound' => 'ï (a vowel between e and i; uncertain)', 'char' => 0x16C7,
          'oe' => 'ēoh', 'on' => null, 'gothic' => null, 'certain' => 'likely',
          'strokes' => [[30, 10, 30, 90], [30, 10, 44, 24], [30, 90, 16, 76]]],
    14 => ['slug' => 'perthro', 'name' => 'Perthro', 'pgmc' => '*perþō (meaning unknown)', 'gloss' => 'unknown; often guessed as a lot-cup or a game piece', 'sound' => 'p', 'char' => 0x16C8,
          'oe' => 'peorð', 'on' => null, 'gothic' => 'pertra', 'certain' => 'uncertain',
          'strokes' => [[18, 10, 18, 90], [18, 10, 32, 28], [32, 28, 46, 10], [18, 90, 32, 72], [32, 72, 46, 90]]],
    15 => ['slug' => 'algiz', 'name' => 'Algiz', 'pgmc' => '*algiz (uncertain)', 'gloss' => 'elk, or protection (Old English: elk-sedge)', 'sound' => 'z (later r)', 'char' => 0x16C9,
          'oe' => 'eolh', 'on' => null, 'gothic' => 'ezec', 'certain' => 'uncertain',
          'strokes' => [[30, 10, 30, 90], [30, 40, 12, 14], [30, 40, 48, 14]]],
    16 => ['slug' => 'sowilo', 'name' => 'Sowilo', 'pgmc' => '*sōwilō', 'gloss' => 'sun', 'sound' => 's', 'char' => 0x16CA,
          'oe' => 'sigel', 'on' => 'sól', 'gothic' => 'sugil', 'certain' => 'firm',
          'strokes' => [[40, 10, 20, 40], [20, 40, 40, 60], [40, 60, 20, 90]]],
    17 => ['slug' => 'tiwaz', 'name' => 'Tiwaz', 'pgmc' => '*tīwaz', 'gloss' => 'the god Tyr', 'sound' => 't', 'char' => 0x16CF,
          'oe' => 'tīr', 'on' => 'týr', 'gothic' => 'tyz', 'certain' => 'firm',
          'strokes' => [[30, 10, 30, 90], [30, 10, 12, 30], [30, 10, 48, 30]]],
    18 => ['slug' => 'berkano', 'name' => 'Berkano', 'pgmc' => '*berkanan', 'gloss' => 'birch', 'sound' => 'b', 'char' => 0x16D2,
          'oe' => 'beorc', 'on' => 'bjarkan', 'gothic' => 'bercna', 'certain' => 'firm',
          'strokes' => [[18, 10, 18, 90], [18, 10, 40, 30], [40, 30, 18, 50], [18, 50, 40, 70], [40, 70, 18, 90]]],
    19 => ['slug' => 'ehwaz', 'name' => 'Ehwaz', 'pgmc' => '*ehwaz', 'gloss' => 'horse', 'sound' => 'e', 'char' => 0x16D6,
          'oe' => 'eh', 'on' => null, 'gothic' => 'eyz', 'certain' => 'firm',
          'strokes' => [[14, 10, 14, 90], [46, 10, 46, 90], [14, 10, 30, 34], [30, 34, 46, 10]]],
    20 => ['slug' => 'mannaz', 'name' => 'Mannaz', 'pgmc' => '*mannaz', 'gloss' => 'human being', 'sound' => 'm', 'char' => 0x16D7,
          'oe' => 'mann', 'on' => 'maðr', 'gothic' => 'manna', 'certain' => 'firm',
          'strokes' => [[14, 10, 14, 90], [46, 10, 46, 90], [14, 10, 46, 46], [46, 10, 14, 46]]],
    21 => ['slug' => 'laguz', 'name' => 'Laguz', 'pgmc' => '*laguz (or *laukaz, leek)', 'gloss' => 'water, lake', 'sound' => 'l', 'char' => 0x16DA,
          'oe' => 'lagu', 'on' => 'lǫgr', 'gothic' => 'laaz', 'certain' => 'likely',
          'strokes' => [[20, 10, 20, 90], [20, 10, 42, 30]]],
    22 => ['slug' => 'ingwaz', 'name' => 'Ingwaz', 'pgmc' => '*ingwaz', 'gloss' => 'the god Ing', 'sound' => 'ng', 'char' => 0x16DC,
          'oe' => 'ing', 'on' => null, 'gothic' => 'enguz', 'certain' => 'firm',
          'strokes' => [[30, 30, 46, 50], [46, 50, 30, 70], [30, 70, 14, 50], [14, 50, 30, 30]]],
    23 => ['slug' => 'dagaz', 'name' => 'Dagaz', 'pgmc' => '*dagaz', 'gloss' => 'day', 'sound' => 'd', 'char' => 0x16DE,
          'oe' => 'dæg', 'on' => null, 'gothic' => 'daaz', 'certain' => 'firm',
          'strokes' => [[12, 10, 12, 90], [48, 10, 48, 90], [12, 10, 48, 90], [48, 10, 12, 90]]],
    24 => ['slug' => 'othala', 'name' => 'Othala', 'pgmc' => '*ōþalan', 'gloss' => 'ancestral land, inheritance', 'sound' => 'o', 'char' => 0x16DF,
          'oe' => 'ēþel', 'on' => null, 'gothic' => 'utal', 'certain' => 'firm',
          'strokes' => [[30, 18, 14, 42], [30, 18, 46, 42], [14, 42, 46, 90], [46, 42, 14, 90]]],
];
