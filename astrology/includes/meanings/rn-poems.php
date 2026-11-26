<?php
/**
 * The three rune poems, stanza by stanza, keyed by Elder Futhark number.
 *
 *   oe  The Old English Rune Poem (29 stanzas; known only from George Hickes's
 *       1705 printing of Cotton Otho B.x, which burned in 1731). Covers all 24
 *       Elder runes plus five English additions not used here.
 *   no  The Old Norwegian Rune Rhyme (16 couplets, Younger Futhark; 13th
 *       century, known from Ole Worm's 1636 copy of a lost manuscript).
 *   is  The Old Icelandic Rune Poem (16 stanzas, Younger Futhark; AM 687d 4to,
 *       c. 1500). Each stanza ends with a Latin gloss and a word for "chieftain"
 *       that alliterates with the rune name; both are kept in 'gloss'.
 *
 * 'lines' is the original text, normalized from Bruce Dickins, Runic and
 * Heroic Poems of the Old Teutonic Peoples (Cambridge, 1915). The medieval
 * texts are in the public domain. 'trans' is our own fresh translation, line
 * for line; Dickins's translation was used only as a check.
 *
 * The Younger Futhark has 16 runes, so the Norse poems skip Gebo, Wunjo,
 * Perthro, Algiz, Ehwaz, Ingwaz, Dagaz, and Othala. Their stanza on ýr (yew)
 * is filed under Eihwaz, whose name means yew, even though the Younger rune ᛦ
 * descends from the shape of Algiz; see docs/RUNES.md.
 */
return [
    1 => [
        'oe' => ['lines' => ['Feoh byþ frofur fira gehwylcum;', 'sceal ðeah manna gehwylc miclun hyt dælan', 'gif he wile for drihtne domes hleotan.'],
                 'trans' => ['Wealth is a comfort to everyone;', 'yet each person must give it out freely', 'if they hope to win honor before the Lord.']],
        'no' => ['lines' => ['Fé vældr frænda róge;', 'føðesk ulfr í skóge.'],
                 'trans' => ['Wealth stirs up strife among kin;', 'the wolf is raised in the woods.']],
        'is' => ['lines' => ['Fé er frænda róg', 'ok flæðar viti', 'ok grafseiðs gata'], 'gloss' => 'aurum fylkir',
                 'trans' => ['Wealth is the quarrel of kinsmen', 'and fire of the flood-tide', 'and the path of the serpent.']],
    ],
    2 => [
        'oe' => ['lines' => ['Ur byþ anmod ond oferhyrned,', 'felafrecne deor, feohteþ mid hornum,', 'mære morstapa; þæt is modig wuht.'],
                 'trans' => ['The aurochs is fearless, with towering horns,', 'a fierce beast that fights with those horns,', 'a famed stalker of the moors: a creature of courage.']],
        'no' => ['lines' => ['Úr er af illu jarne;', 'opt løypr ræinn á hjarne.'],
                 'trans' => ['Slag comes from bad iron;', 'the reindeer often runs over frozen snow.']],
        'is' => ['lines' => ['Úr er skýja grátr', 'ok skára þverrir', 'ok hirðis hatr'], 'gloss' => 'imber vísi',
                 'trans' => ['Drizzle is the weeping of clouds', 'and the spoiler of the hay-swath', 'and the herdsman\'s hate.']],
    ],
    3 => [
        'oe' => ['lines' => ['Ðorn byþ ðearle scearp; ðegna gehwylcum', 'anfeng ys yfyl, ungemetum reþe', 'manna gehwylcum, ðe him mid resteð.'],
                 'trans' => ['The thorn is cruelly sharp; for any warrior', 'to grab it is bad, and it is beyond harsh', 'to anyone who lies down among it.']],
        'no' => ['lines' => ['Þurs vældr kvinna kvillu;', 'kátr værðr fár af illu.'],
                 'trans' => ['The giant brings sickness to women;', 'few are cheered by misfortune.']],
        'is' => ['lines' => ['Þurs er kvenna kvöl', 'ok kletta búi', 'ok varðrúnar verr'], 'gloss' => 'Saturnus þengill',
                 'trans' => ['The giant is the torment of women', 'and the dweller in the cliffs', 'and husband of the giantess Varðrún.']],
    ],
    4 => [
        'oe' => ['lines' => ['Os byþ ordfruma ælcre spræce,', 'wisdomes wraþu ond witena frofur', 'and eorla gehwam eadnys ond tohiht.'],
                 'trans' => ['The mouth (or the god) is the source of all speech,', 'a prop of wisdom and a comfort to the wise,', 'and to every noble a blessing and a hope.']],
        'no' => ['lines' => ['Óss er flæstra færða', 'fǫr; en skalpr er sværða.'],
                 'trans' => ['The river mouth is the way', 'of most journeys; as the scabbard is of swords.']],
        'is' => ['lines' => ['Óss er aldingautr', 'ok ásgarðs jöfurr', 'ok valhallar vísi'], 'gloss' => 'Jupiter oddviti',
                 'trans' => ['The god is the ancient Gautr (Odin)', 'and prince of Asgard', 'and lord of Valhalla.']],
    ],
    5 => [
        'oe' => ['lines' => ['Rad byþ on recyde rinca gehwylcum', 'sefte ond swiþhwæt, ðamðe sitteþ on ufan', 'meare mægenheardum ofer milpaþas.'],
                 'trans' => ['Riding is easy for every warrior in the hall,', 'and hard going for the one who sits up on', 'a powerful horse, mile after mile of road.']],
        'no' => ['lines' => ['Ræið kveða rossom væsta;', 'Reginn sló sværðet bæzta.'],
                 'trans' => ['Riding, they say, is worst for horses;', 'Reginn forged the finest sword.']],
        'is' => ['lines' => ['Reið er sitjandi sæla', 'ok snúðig ferð', 'ok jórs erfiði'], 'gloss' => 'iter ræsir',
                 'trans' => ['Riding is the rider\'s delight', 'and a swift journey', 'and the horse\'s labor.']],
    ],
    6 => [
        'oe' => ['lines' => ['Cen byþ cwicera gehwam cuþ on fyre,', 'blac ond beorhtlic, byrneþ oftust', 'ðær hi æþelingas inne restaþ.'],
                 'trans' => ['The torch is known to every living thing by its fire,', 'pale and bright; it burns most often', 'where nobles rest indoors.']],
        'no' => ['lines' => ['Kaun er barna bǫlvan;', 'bǫl gørver nán fǫlvan.'],
                 'trans' => ['A sore is a curse to children;', 'grief turns a man pale as a corpse.']],
        'is' => ['lines' => ['Kaun er barna böl', 'ok bardaga [för]', 'ok holdfúa hús'], 'gloss' => 'flagella konungr',
                 'trans' => ['A sore is the bane of children', 'and a place of pain', 'and the house of rotting flesh.']],
    ],
    7 => [
        'oe' => ['lines' => ['Gyfu gumena byþ gleng and herenys,', 'wraþu and wyrþscype, and wræcna gehwam', 'ar and ætwist, ðe byþ oþra leas.'],
                 'trans' => ['Giving is a grace and a glory to people,', 'a support and an honor; and to every exile', 'who has nothing else, it is help and a living.']],
    ],
    8 => [
        'oe' => ['lines' => ['Wenne bruceþ, ðe can weana lyt,', 'sares and sorge, and him sylfa hæfþ', 'blæd and blysse and eac byrga geniht.'],
                 'trans' => ['Joy belongs to the one who knows little of woe,', 'of pain and sorrow, and who has for himself', 'plenty and bliss and a good enough home.']],
    ],
    9 => [
        'oe' => ['lines' => ['Hægl byþ hwitust corna; hwyrft hit of heofones lyfte,', 'wealcaþ hit windes scura; weorþeþ hit to wætere syððan.'],
                 'trans' => ['Hail is the whitest of grains; it whirls from the high sky,', 'gusts of wind toss it about, and then it turns to water.']],
        'no' => ['lines' => ['Hagall er kaldastr korna;', 'Kristr skóp hæimenn forna.'],
                 'trans' => ['Hail is the coldest of grains;', 'Christ shaped the world of old.']],
        'is' => ['lines' => ['Hagall er kaldakorn', 'ok krapadrífa', 'ok snáka sótt'], 'gloss' => 'grando hildingr',
                 'trans' => ['Hail is cold grain', 'and a driving sleet', 'and the sickness of snakes (winter).']],
    ],
    10 => [
        'oe' => ['lines' => ['Nyd byþ nearu on breostan; weorþeþ hi þeah oft niþa bearnum', 'to helpe and to hæle gehwæþre, gif hi his hlystaþ æror.'],
                 'trans' => ['Need is tight in the chest; yet it often becomes, for people,', 'a help and a healing both, if they heed it in time.']],
        'no' => ['lines' => ['Nauðr gerer næppa koste;', 'nøktan kælr í froste.'],
                 'trans' => ['Need leaves little choice;', 'the naked freeze in the frost.']],
        'is' => ['lines' => ['Nauð er þýjar þrá', 'ok þungr kostr', 'ok vássamlig verk'], 'gloss' => 'opera niflungr',
                 'trans' => ['Need is the bondwoman\'s longing', 'and a heavy lot', 'and wearying work.']],
    ],
    11 => [
        'oe' => ['lines' => ['Is byþ oferceald, ungemetum slidor,', 'glisnaþ glæshluttur gimmum gelicust,', 'flor forste geworuht, fæger ansyne.'],
                 'trans' => ['Ice is bitter cold and endlessly slippery;', 'it glitters glass-clear, most like jewels,', 'a floor made by frost, fair to look at.']],
        'no' => ['lines' => ['Ís kǫllum brú bræiða;', 'blindan þarf at læiða.'],
                 'trans' => ['Ice we call the broad bridge;', 'the blind must be led across.']],
        'is' => ['lines' => ['Íss er árbörkr', 'ok unnar þak', 'ok feigra manna fár'], 'gloss' => 'glacies jöfurr',
                 'trans' => ['Ice is the bark of rivers', 'and the roof of the wave', 'and a danger to the doomed.']],
    ],
    12 => [
        'oe' => ['lines' => ['Ger byþ gumena hiht, ðonne God læteþ,', 'halig heofones cyning, hrusan syllan', 'beorhte bleda beornum ond ðearfum.'],
                 'trans' => ['Harvest is people\'s hope, when God,', 'the holy king of heaven, lets the earth give', 'bright fruit to the rich and the poor alike.']],
        'no' => ['lines' => ['Ár er gumna góðe;', 'get ek at ǫrr var Fróðe.'],
                 'trans' => ['Plenty is a blessing to people;', 'I say that Fróði was open-handed.']],
        'is' => ['lines' => ['Ár er gumna góði', 'ok gott sumar', 'ok algróinn akr'], 'gloss' => 'annus allvaldr',
                 'trans' => ['Plenty is a blessing to people', 'and a good summer', 'and a field grown full.']],
    ],
    13 => [
        'oe' => ['lines' => ['Eoh byþ utan unsmeþe treow,', 'heard hrusan fæst, hyrde fyres,', 'wyrtrumun underwreþyd, wyn on eþle.'],
                 'trans' => ['The yew is a tree rough on the outside,', 'hard and fast in the earth, a keeper of fire,', 'held up by its roots, a joy on the homestead.']],
        'no' => ['lines' => ['Ýr er vetrgrønstr viða;', 'vænt er, er brennr, at sviða.'],
                 'trans' => ['Yew is the greenest of trees in winter;', 'when it burns, it is sure to crackle.']],
        'is' => ['lines' => ['Ýr er bendr bogi', 'ok brotgjarnt járn', 'ok fífu fárbauti'], 'gloss' => 'arcus ynglingr',
                 'trans' => ['Yew is the bent bow', 'and brittle iron', 'and the arrow\'s giant (the archer).']],
    ],
    14 => [
        'oe' => ['lines' => ['Peorð byþ symble plega and hlehter', 'wlancum [on middum], ðar wigan sittaþ', 'on beorsele bliþe ætsomne.'],
                 'trans' => ['Peorð is always play and laughter', 'among the bold, where warriors sit', 'in the beer-hall, glad together.']],
    ],
    15 => [
        'oe' => ['lines' => ['Eolhx secg eard hæfþ oftust on fenne,', 'wexeð on wature, wundaþ grimme,', 'blode breneð beorna gehwylcne', 'ðe him ænigne onfeng gedeþ.'],
                 'trans' => ['The elk-sedge mostly makes its home in the fen;', 'it grows in the water and wounds cruelly,', 'staining with blood any warrior', 'who tries to take hold of it.']],
    ],
    16 => [
        'oe' => ['lines' => ['Sigel semannum symble biþ on hihte,', 'ðonne hi hine feriaþ ofer fisces beþ,', 'oþ hi brimhengest bringeþ to lande.'],
                 'trans' => ['The sun is always a hope to sailors', 'when they cross the fishes\' bath,', 'until the sea-stallion brings them to land.']],
        'no' => ['lines' => ['Sól er landa ljóme;', 'lúti ek helgum dóme.'],
                 'trans' => ['The sun is the light of the lands;', 'I bow to the holy judgment.']],
        'is' => ['lines' => ['Sól er skýja skjöldr', 'ok skínandi röðull', 'ok ísa aldrtregi'], 'gloss' => 'rota siklingr',
                 'trans' => ['The sun is the shield of the clouds', 'and a shining glow', 'and the lifelong grief of ice.']],
    ],
    17 => [
        'oe' => ['lines' => ['Tir biþ tacna sum, healdeð trywa wel', 'wiþ æþelingas; a biþ on færylde', 'ofer nihta genipu, næfre swiceþ.'],
                 'trans' => ['Tir is a sign (a star) that keeps faith well', 'with princes; it is always on its course', 'above the mists of night, and never fails.']],
        'no' => ['lines' => ['Týr er æinendr ása;', 'opt værðr smiðr blása.'],
                 'trans' => ['Tyr is the one-handed among the gods;', 'often the smith must blow the bellows.']],
        'is' => ['lines' => ['Týr er einhendr áss', 'ok ulfs leifar', 'ok hofa hilmir'], 'gloss' => 'Mars tiggi',
                 'trans' => ['Tyr is the one-handed god', 'and the wolf\'s leftovers', 'and the ruler of temples.']],
    ],
    18 => [
        'oe' => ['lines' => ['Beorc byþ bleda leas, bereþ efne swa ðeah', 'tanas butan tudder, biþ on telgum wlitig,', 'heah on helme hrysted fægere,', 'geloden leafum, lyfte getenge.'],
                 'trans' => ['The birch (poplar) bears no fruit, and yet it puts out', 'shoots without seed; it is lovely in its branches,', 'its high crown handsomely dressed,', 'heavy with leaves, reaching the sky.']],
        'no' => ['lines' => ['Bjarkan er laufgrønstr líma;', 'Loki bar flærða tíma.'],
                 'trans' => ['Birch has the greenest leaves of any bough;', 'Loki had luck in his deceit.']],
        'is' => ['lines' => ['Bjarkan er laufgat lim', 'ok lítit tré', 'ok ungsamligr viðr'], 'gloss' => 'abies buðlungr',
                 'trans' => ['Birch is a leafy branch', 'and a little tree', 'and a young, fresh wood.']],
    ],
    19 => [
        'oe' => ['lines' => ['Eh byþ for eorlum æþelinga wyn,', 'hors hofum wlanc, ðær him hæleþ ymbe', 'welege on wicgum wrixlaþ spræce,', 'and biþ unstyllum æfre frofur.'],
                 'trans' => ['The horse is the joy of princes among the nobles,', 'a steed proud in its hooves, when heroes around it,', 'wealthy men on horseback, trade talk about it,', 'and to the restless it is always a comfort.']],
    ],
    20 => [
        'oe' => ['lines' => ['Man byþ on myrgþe his magan leof:', 'sceal þeah anra gehwylc oðrum swican,', 'forðum drihten wyle dome sine', 'þæt earme flæsc eorþan betæcan.'],
                 'trans' => ['A person in good cheer is dear to their kin;', 'yet each one must one day leave the others,', 'because the Lord, by his decree, will', 'give that poor flesh back to the earth.']],
        'no' => ['lines' => ['Maðr er moldar auki;', 'mikil er græip á hauki.'],
                 'trans' => ['Man is an increase of the dust;', 'mighty is the hawk\'s grip.']],
        'is' => ['lines' => ['Maðr er manns gaman', 'ok moldar auki', 'ok skipa skreytir'], 'gloss' => 'homo mildingr',
                 'trans' => ['Man is the delight of man', 'and an increase of the earth', 'and the adorner of ships.']],
    ],
    21 => [
        'oe' => ['lines' => ['Lagu byþ leodum langsum geþuht,', 'gif hi sculun neþan on nacan tealtum,', 'and hi sæyþa swyþe bregaþ,', 'and se brimhengest bridles ne gymeð.'],
                 'trans' => ['The sea seems endless to people', 'who must venture out on a rocking boat,', 'when the sea-waves terrify them', 'and the sea-stallion pays no mind to its bridle.']],
        'no' => ['lines' => ['Lǫgr er, fællr ór fjalle', 'foss; en gull ero nosser.'],
                 'trans' => ['Water is the waterfall', 'that falls from the mountain; but treasures are of gold.']],
        'is' => ['lines' => ['Lögr er vellanda vatn', 'ok víðr ketill', 'ok glömmungr grund'], 'gloss' => 'lacus lofðungr',
                 'trans' => ['Water is a welling stream', 'and a wide kettle', 'and the land of the fish.']],
    ],
    22 => [
        'oe' => ['lines' => ['Ing wæs ærest mid East-Denum', 'gesewen secgun, oþ he siððan est', 'ofer wæg gewat; wæn æfter ran;', 'ðus Heardingas ðone hæle nemdun.'],
                 'trans' => ['Ing was first seen among the East Danes', 'by men, until he later went east', 'over the waves, his wagon running after;', 'so the Heardings named that hero.']],
    ],
    23 => [
        'oe' => ['lines' => ['Dæg byþ drihtnes sond, deore mannum,', 'mære metodes leoht, myrgþ and tohiht', 'eadgum and earmum, eallum brice.'],
                 'trans' => ['Day is the Lord\'s messenger, dear to people,', 'the Maker\'s glorious light, a gladness and a hope', 'to the fortunate and the poor, of use to all.']],
    ],
    24 => [
        'oe' => ['lines' => ['Eþel byþ oferleof æghwylcum men,', 'gif he mot ðær rihtes and gerysena on', 'brucan on bolde bleadum oftast.'],
                 'trans' => ['Home is beloved above all to everyone', 'who may enjoy there, in their own house,', 'what is right and fitting, in steady prosperity.']],
    ],
];
