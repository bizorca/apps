<?php
/**
 * Divinatory text for the 24 runes, written fresh for Meridian.
 *
 *   keywords        upright keywords
 *   merk_keywords   merkstave keywords (null for the nine runes that look the
 *                   same turned around; see includes/runes.php)
 *   upright         the upright meaning
 *   merkstave       the merkstave (inverted) meaning, or null
 *   lore            what is actually known: the name, the poems, the history
 *   ask             a question to sit with
 *
 * The meanings grow out of the attested names and the three rune poems
 * (includes/meanings/rn-poems.php). Anything beyond what the poems say is
 * modern divinatory practice, and the lore field keeps the two apart.
 * Sources in docs/SOURCES-runes.md.
 */
return [
    1 => [
        'keywords' => ['wealth', 'earned resources', 'generosity', 'what you have to work with'],
        'merk_keywords' => ['loss', 'hoarding', 'quarrels over money', 'spent energy'],
        'upright' => 'Fehu is cattle, the oldest kind of wealth: something alive that has to be fed, watched, and moved around, not locked in a box. It points to what you already have to work with, whether that is money, skill, time, or goodwill, and to the good it does when it circulates. The Old English poet is blunt about it: Wealth is a comfort, but only if you share it. Expect gain that comes from effort, and spend some of it on other people.',
        'merkstave' => 'Turned around, Fehu warns of resources slipping away or being guarded so tightly they go sour. Both Norse poems tie wealth to strife between relatives. Look for a place where money, credit, or effort is causing friction, or where you are holding on out of fear. Something may need to be let go before it can come back.',
        'lore' => 'The name is one of the safest reconstructions: Old English feoh, Old Norse fé, and Gothic faihu all mean livestock and, by extension, property (English "fee" comes from the same word). All three poems open with it. The Old English poem stresses giving; the Norwegian and Icelandic poems call it a source of quarrels between kin.',
        'ask' => 'What do you have right now that would do more good moving than sitting still?',
    ],
    2 => [
        'keywords' => ['raw strength', 'endurance', 'health', 'untamed energy'],
        'merk_keywords' => ['weakness', 'brute force misused', 'illness', 'missed chances'],
        'upright' => 'Uruz is the aurochs, the huge wild ox of the old European forests, which no one ever domesticated. It stands for strength you did not have to borrow: stamina, health, stubbornness, and the courage to stand your ground. It often turns up when you are stronger than you feel, or when a situation calls for sheer persistence more than cleverness. Take care of the body that carries you.',
        'merkstave' => 'Reversed, Uruz can point to energy running low, a health matter that wants attention, or strength turned into bullying (yours or someone else\'s). It can also mean force applied in the wrong place. Rest before you push again.',
        'lore' => 'The Old English poem describes the aurochs in detail as a fierce, horned moor-stalker. The Norse poems use a different word, úr, meaning slag or drizzle, so the "aurochs" meaning rests on the English poem and on Gothic uraz. The last aurochs died in a Polish forest in 1627.',
        'ask' => 'Where are you stronger than you have been giving yourself credit for?',
    ],
    3 => [
        'keywords' => ['a thorn', 'defense', 'a hard edge', 'reacting versus responding'],
        'merk_keywords' => ['danger', 'spite', 'being caught off guard', 'a defenseless spot'],
        'upright' => 'Thurisaz is the giant in the Norse poems and the thorn in the English one, and both read the same way: something sharp and powerful that does not care about your plans. It can be a boundary, a defense, or a jolt that wakes you up. When it appears, pause before you grab at the situation. Ask whether the thorn is protecting something, and whether the force in front of you can be worked with rather than fought.',
        'merkstave' => 'Reversed, Thurisaz suggests a sharp edge turned the wrong way: lashing out, a bad decision made in haste, or a hostile person or situation you have been ignoring. Watch your own temper, and do not walk barefoot through the brambles.',
        'lore' => 'This is one of the runes where the traditions part ways. The Norse name þurs means a giant (one of the old enemies of the gods), and both Norse poems call it a torment to women. The English name þorn means thorn, which is why the letter survives in Old and Middle English as þ, the "thorn" letter. The Proto-Germanic name is reconstructed as *þurisaz from the Norse side.',
        'ask' => 'Is the sharp thing in your path protecting something?',
    ],
    4 => [
        'keywords' => ['words', 'messages', 'inspiration', 'good counsel'],
        'merk_keywords' => ['miscommunication', 'bad advice', 'deceit', 'saying too much'],
        'upright' => 'Ansuz means a god, one of the Æsir, and the Icelandic poem names him outright as Odin, lord of Asgard and of Valhalla. The Old English poem calls it the source of all speech, a prop of wisdom. Read it as the rune of words that matter: a message, a conversation, a piece of advice, or an idea that arrives as if from outside you. Listen closely, and say what you mean.',
        'merkstave' => 'Reversed, Ansuz warns of crossed wires. A message is garbled, a source is unreliable, or someone is talking a good game. It can also point to your own words doing harm. Check the facts before you act on what you hear.',
        'lore' => 'The reconstruction *ansuz rests on Gothic ansis (the Goths\' demigods, as the historian Jordanes recorded) and Old Norse áss. The English poem\'s os may be the Latin os, mouth, adopted by a Christian poet; Bruce Dickins thought so in 1915. The Norwegian poem reads óss as a river mouth. All three senses fit "speech" and "the opening things pass through."',
        'ask' => 'What have you been told lately that you did not really hear?',
    ],
    5 => [
        'keywords' => ['a journey', 'rhythm', 'right action', 'moving forward'],
        'merk_keywords' => ['delays', 'a hard road', 'being taken for a ride', 'the wrong direction'],
        'upright' => 'Raidho is riding. The Old English poem makes a good joke of it: Riding is easy for a warrior sitting in the hall, and something else entirely for the one in the saddle, mile after mile. It points to a journey, literal or not, and to the steady rhythm that gets you there. Plan the route, then do the riding. It also hints at doing things in the right order.',
        'merkstave' => 'Reversed, Raidho suggests a trip that goes sideways, plans that stall, or a sense of being carried somewhere you did not choose. The Norwegian poem says riding is hardest on the horse; ask who is doing the work in this situation, and whether you are pushing someone too hard, yourself included.',
        'lore' => 'All three poems use the same word, riding (Old English rad, Old Norse reið), so the name is firm. The Norwegian poem\'s second line, about Reginn forging the best sword, is a rhyming tag pointing to the Sigurd story rather than an explanation.',
        'ask' => 'Are you planning the journey, or making it?',
    ],
    6 => [
        'keywords' => ['a torch', 'clarity', 'skill', 'creative fire'],
        'merk_keywords' => ['a wound', 'loss of clarity', 'a fading light', 'an infection to tend'],
        'upright' => 'Kenaz is the torch in the Old English poem: a pale, bright flame that burns where people gather indoors. Read it as light brought into a dark room. A problem becomes clear, a skill comes together, a creative project catches. It favors learning, making, and craft, and the warmth of good company.',
        'merkstave' => 'Reversed, Kenaz leans toward the Norse meaning of the name, a sore or ulcer. Something festers when it is left in the dark: a grudge, a worry, a small injury to body or pride. Bring it into the light and tend it before it spreads. It can also mean a creative block.',
        'lore' => 'The name is genuinely uncertain. Old English cen means torch; the Norse poems call the rune kaun, a sore or ulcer, and both describe it as deadly to children. Scholars reconstruct either *kenaz or *kaunan. The upright reading here follows the English poem and the merkstave reading follows the Norse ones, which is a modern choice.',
        'ask' => 'What would you see differently if you brought more light to it?',
    ],
    7 => [
        'keywords' => ['a gift', 'exchange', 'partnership', 'generosity given and received'],
        'merk_keywords' => null,
        'upright' => 'Gebo is a gift. The Old English poem praises giving as an honor to the giver and a lifeline to the exile who has nothing else. In the old world a gift was never one-way: It built a bond and called for something in return. This rune points to partnership, balanced exchange, and generosity, along with the strings that come attached. Give freely, and receive gracefully.',
        'merkstave' => null,
        'lore' => 'Old English gyfu and Gothic giba both mean gift. The rune dropped out of the Younger Futhark, so the Norse poems do not have it. Because the X shape looks the same either way up, Gebo cannot land merkstave. Modern writers often add that a gift can still carry obligations you did not want, which is a reading of its upright sense.',
        'ask' => 'What exchange in your life is out of balance, and in which direction?',
    ],
    8 => [
        'keywords' => ['joy', 'contentment', 'belonging', 'enough'],
        'merk_keywords' => ['sorrow', 'alienation', 'joy postponed', 'never enough'],
        'upright' => 'Wunjo is joy, and the Old English poet\'s idea of joy is refreshingly modest: little sorrow, some prosperity, and a good enough house. It is the joy of belonging and of things going well, without fireworks. It can mark a time of harmony, a goal reached, or simply a reminder to notice that, right now, things are all right.',
        'merkstave' => 'Reversed, Wunjo suggests joy that is missing or put off until some later day that never comes. It can point to feeling left out, or to the sense that nothing is ever enough. Ask what "good enough" would look like and whether you already have it.',
        'lore' => 'Old English wynn means joy, and the rune was borrowed into English writing as the letter ƿ for the w sound. It is attested only in the Old English poem; the Younger Futhark dropped it.',
        'ask' => 'What would "a good enough house" mean to you?',
    ],
    9 => [
        'keywords' => ['disruption', 'forces outside your control', 'a storm that passes', 'transformation'],
        'merk_keywords' => null,
        'upright' => 'Hagalaz is hail: the whitest of grains, the Old English poem says, whirled down from the sky, tossed by the wind, and then turned to water. It is sudden disruption that you did not cause and cannot stop. It hurts, it can flatten a crop, and it does not last. The comfort in this rune is the last line of the stanza: Hail melts. What feels like damage now may turn out to water something later.',
        'merkstave' => null,
        'lore' => 'All three poems agree on the name, hail (Old English hægl, Old Norse hagall), and two of them call it a grain, "the coldest of grains." The Elder form, an H with a slanted crossbar, looks the same turned upside down, so it has no merkstave. Hagalaz begins the second ætt.',
        'ask' => 'What could this storm be watering?',
    ],
    10 => [
        'keywords' => ['need', 'constraint', 'necessity', 'the lesson in hardship'],
        'merk_keywords' => null,
        'upright' => 'Naudiz is need, the tight feeling in the chest. The Old English poem does not pretend it is pleasant, but it adds that need often turns into help and healing for those who heed it in time. This rune points to a lack or a limit that you cannot wish away. Work with it: Need is what drives people to make fire, ask for help, and change what is not working.',
        'merkstave' => null,
        'lore' => 'Old English nyd, Old Norse nauðr, and Gothic nauþs all mean need or distress. The Norwegian poem puts it starkly: Need leaves little choice; the naked freeze in the frost. Its single stave with a crossbar through the middle looks the same either way up, so it cannot be reversed. Many modern lists of non-reversible runes leave Naudiz out, but the geometry is plain, and Meridian treats it as symmetrical.',
        'ask' => 'If you heeded this need now, what would you do first?',
    ],
    11 => [
        'keywords' => ['stillness', 'a pause', 'clarity', 'holding'],
        'merk_keywords' => null,
        'upright' => 'Isa is ice: bitterly cold and slippery, as the Old English poem says, but also clear as glass and beautiful to look at. It is a time when things freeze in place. Plans stall, feelings go still, a situation waits. That is not always bad. Ice is also a bridge, the Norwegian poem says, which you can cross if someone leads you. Be patient, step carefully, and let what is frozen show you its clarity.',
        'merkstave' => null,
        'lore' => 'The name is firm in all three poems. Isa is a single straight stave, so it reads the same either way up and has no merkstave. Every poem treats ice with both wonder and wariness: a roof over the waves, a danger to the doomed.',
        'ask' => 'What in your life is frozen, and is it safe to cross yet?',
    ],
    12 => [
        'keywords' => ['harvest', 'a good year', 'reward for patient work', 'cycles'],
        'merk_keywords' => null,
        'upright' => 'Jera is the year, and specifically the good part of it: the harvest. The Old English poem calls it people\'s hope, when the earth gives its fruit to rich and poor alike. This rune is about results that come in their season, after the work and the waiting. You cannot rush a harvest, and you cannot skip the planting. Something you tended earlier is coming due.',
        'merkstave' => null,
        'lore' => 'Old English ger (year) and Old Norse ár (year, plenty, a good harvest) agree, and "year" in English comes from the same word. Its two interlocking hooks look the same turned around, so Jera has no merkstave. The Norwegian poem\'s tag about Fróði recalls a legendary Danish king whose reign was so peaceful a gold ring could lie on the heath for years.',
        'ask' => 'What did you plant that is ready now?',
    ],
    13 => [
        'keywords' => ['endurance', 'the yew', 'resilience', 'facing hard truths'],
        'merk_keywords' => null,
        'upright' => 'Eihwaz is the yew, a tree rough on the outside, rooted hard in the earth, and green through the winter. It is one of the longest-lived trees in Europe and one of the most poisonous, and its wood made the best bows. This rune stands for staying power, for the strength that comes from deep roots, and for being able to look at endings and hard things without flinching.',
        'merkstave' => null,
        'lore' => 'Old English eoh means yew. The Younger Futhark rune ýr, also meaning yew, gets the Norse stanzas, filed here, though its shape descends from Algiz rather than from this rune. The sound value of Eihwaz in the earliest inscriptions is debated. Its shape is symmetrical when turned, so it has no merkstave. Modern writers often tie the yew to Yggdrasil, the world tree; the sources call Yggdrasil an ash, so that link is a modern idea.',
        'ask' => 'What keeps you green through the winter?',
    ],
    14 => [
        'keywords' => ['mystery', 'chance', 'play', 'what is not yet known'],
        'merk_keywords' => ['secrets kept', 'a bad gamble', 'stagnation', 'luck turning'],
        'upright' => 'Perthro is the mystery rune, because nobody knows what its name meant. The Old English poem says only that it is play and laughter among warriors in the beer-hall, which suggests a game, perhaps dice or a board game. Modern readers take it as the rune of chance and of the hidden: what has not been revealed yet, the roll of the dice, and the pleasure of not knowing everything in advance.',
        'merkstave' => 'Reversed, Perthro can mean a gamble going wrong, a secret that is better left unopened, or a situation that has stopped being playful. If you have been leaning on luck, it may be time to lean on something else.',
        'lore' => 'Peorð appears only as the name of this rune, and its meaning is lost; suggestions include a game piece, a dice cup, a pear tree, and a dance. The Younger Futhark dropped it. Its popular reading as a "lot cup" for casting runes is modern and has no early source behind it.',
        'ask' => 'Where could you let yourself not know yet?',
    ],
    15 => [
        'keywords' => ['protection', 'vigilance', 'a sharp defense', 'guarding what matters'],
        'merk_keywords' => ['exposure', 'a warning', 'defenses down', 'being taken advantage of'],
        'upright' => 'Algiz is the hardest name to pin down, but the Old English poem gives a vivid picture: the elk-sedge, a marsh grass that cuts anyone who grabs it. It protects itself. The modern reading, protection and the instinct to guard what matters, grows from that. When Algiz appears, trust your sense of danger, and keep your own edges sharp enough that no one grabs carelessly.',
        'merkstave' => 'Reversed, the branches point down, and modern practice reads this as defenses lowered: a vulnerability, a person who is not looking out for you, or a warning to slow down and check your surroundings. It can also mean being so guarded that nothing gets in.',
        'lore' => 'The Old English name eolh(x) secg means "elk sedge," and the reconstruction *algiz ("elk") is uncertain. The rune stood for a z sound that only ever ended words. In the Younger Futhark its shape, turned upside down, became the rune ýr, which is why the yew stanzas of the Norse poems are filed under Eihwaz here.',
        'ask' => 'What are you protecting, and is the guard still needed?',
    ],
    16 => [
        'keywords' => ['the sun', 'success', 'guidance', 'wholeness'],
        'merk_keywords' => null,
        'upright' => 'Sowilo is the sun. The Old English poem puts it at sea: It is always a hope to sailors crossing the fishes\' bath, until the boat brings them home. The Icelandic poem calls it the shield of the clouds and the destroyer of ice. This is one of the most heartening runes to draw: clarity, energy, success, and a light to steer by. Go toward what is warm and bright.',
        'merkstave' => null,
        'lore' => 'Old English sigel, Old Norse sól, and Gothic sauil all mean sun. The Elder Futhark form is a zigzag, and a zigzag looks the same turned around, so Sowilo has no merkstave. (The 20th-century "sig" rune of Nazi insignia was taken from a related shape; its use there has nothing to do with the old sources.)',
        'ask' => 'What is your sun to steer by right now?',
    ],
    17 => [
        'keywords' => ['justice', 'honor', 'keeping faith', 'sacrifice for what is right'],
        'merk_keywords' => ['injustice', 'broken trust', 'a costly fight', 'losing your nerve'],
        'upright' => 'Tiwaz is the god Tyr, who, the old story says, put his hand in the wolf Fenrir\'s mouth as a pledge of good faith so the gods could bind the beast; he lost the hand. The Norse poems call him the one-handed god. The Old English poem calls the rune a star that keeps faith and never fails. Read it as honor, justice, and steadiness: doing the right thing even when it costs you.',
        'merkstave' => 'Reversed, Tiwaz warns of broken faith: a promise not kept, a fight that is not worth what it will cost, or a loss of nerve when it counts. It can also mean being treated unfairly. Decide what you will stand on, and what you will let go.',
        'lore' => 'The god\'s name is firm: Old Norse Týr, Old English Tiw (as in Tuesday). The Old English poem\'s tir may be a different word, glory, or a scribe\'s slip for Tiw, which may explain its "star" reading. Tiwaz begins the third ætt.',
        'ask' => 'What promise are you keeping, and what is it costing?',
    ],
    18 => [
        'keywords' => ['birch', 'new growth', 'nurture', 'family and beginnings'],
        'merk_keywords' => ['stalled growth', 'family strain', 'neglect', 'carelessness'],
        'upright' => 'Berkano is the birch, one of the first trees to grow back after a fire or a hard winter. The Old English poem marvels that it grows new shoots without seed, its crown heavy with leaves and reaching for the sky. This rune is about beginnings that need tending: a new project, a new relationship, a birth, a home. Growth comes quietly; give it shelter.',
        'merkstave' => 'Reversed, Berkano suggests growth that has stalled, something tender left untended, or strain in the family or household. Look for what needs care and has not been getting it.',
        'lore' => 'Old English beorc and Old Norse bjarkan both name the birch (the English poet seems to describe the poplar, which the same word could mean). The Norwegian poem\'s tag about Loki is a rhyme pointing to the death of Baldr.',
        'ask' => 'What small new thing needs shelter from you?',
    ],
    19 => [
        'keywords' => ['the horse', 'partnership', 'trust', 'progress together'],
        'merk_keywords' => ['restlessness', 'a mismatch', 'mistrust', 'going nowhere'],
        'upright' => 'Ehwaz is the horse, the joy of nobles, proud in its hooves. The Old English poem adds a lovely line: To the restless, the horse is always a comfort. This rune points to partnership built on trust, the kind between a rider and a good horse, where each carries something for the other. It favors steady progress, good teamwork, and moving forward together.',
        'merkstave' => 'Reversed, Ehwaz can mean a partnership out of step, a restless urge to bolt, or trust that has worn thin. Check whether you and the people you work with are actually going in the same direction.',
        'lore' => 'Old English eh means horse, related to Latin equus. The Younger Futhark dropped the rune, so only the English poem has it.',
        'ask' => 'Who are you carrying, and who is carrying you?',
    ],
    20 => [
        'keywords' => ['humanity', 'the self among others', 'community', 'mortality'],
        'merk_keywords' => ['isolation', 'self-deception', 'feeling small', 'forgetting others'],
        'upright' => 'Mannaz is the human being. The Icelandic poem says man is the delight of man, while the Old English poem reminds us that everyone is dear to their kin and still has to leave them one day. Hold both truths. This rune points to you as one person among many, to friendship and community, and to making good use of a short life.',
        'merkstave' => 'Reversed, Mannaz suggests feeling cut off from others, or seeing yourself too harshly or too kindly to be accurate. It can also mean forgetting that other people are as real as you are. Reach out.',
        'lore' => 'Old English mann and Old Norse maðr agree. "Man is an increase of the dust" in both Norse poems means people are made of earth and return to it, and the Icelandic line "man is the delight of man" is borrowed from the Hávamál.',
        'ask' => 'Who would you call if you needed a person, not a plan?',
    ],
    21 => [
        'keywords' => ['water', 'flow', 'intuition', 'the deep'],
        'merk_keywords' => ['overwhelm', 'fear', 'poor judgment', 'being out of your depth'],
        'upright' => 'Laguz is water. The Old English poem sees the sea as endless and frightening, a rocking boat with a horse that ignores its bridle; the Icelandic poem sees welling springs and the land of the fish. This rune points to what moves beneath the surface: feelings, intuition, dreams, and the current of a situation. Go with the flow where you can, and respect the deep water.',
        'merkstave' => 'Reversed, Laguz warns of being swept along: overwhelmed by feeling, acting on fear, or out of your depth. Get your feet on solid ground before you make a big decision.',
        'lore' => 'Old English lagu and Old Norse lǫgr both mean water or sea. Some scholars reconstruct the Elder name as *laukaz, leek, from inscriptions where the rune seems to stand for that word as a charm. The intuition reading is modern.',
        'ask' => 'What current are you in, and do you want to be in it?',
    ],
    22 => [
        'keywords' => ['seed', 'gestation', 'completion', 'potential held'],
        'merk_keywords' => null,
        'upright' => 'Ingwaz is Ing, a god or hero who, the Old English poem says, was first seen among the East Danes and then went east over the waves with his wagon behind him. Ing is the old fertility god better known as Yngvi-Freyr. Read the rune as a seed: potential gathering in the dark, a project in its quiet phase, a time to rest before something is born. Finish what is in progress.',
        'merkstave' => null,
        'lore' => 'Old English Ing, the Inguaeones of Tacitus, and Yngvi, a name of Freyr in Norse sources, are all related. The rune\'s closed diamond looks the same either way up, so it cannot be reversed. It is found in some inscriptions as a bind-rune for "ng."',
        'ask' => 'What needs more time in the dark before it is ready?',
    ],
    23 => [
        'keywords' => ['day', 'breakthrough', 'dawn', 'hope'],
        'merk_keywords' => null,
        'upright' => 'Dagaz is day, the Lord\'s messenger in the Old English poem, a gladness and a hope to the fortunate and the poor alike, and useful to everyone. It is the turn from night to morning, a breakthrough after a long dark stretch, or the moment something becomes obvious. Expect clarity and a fresh start.',
        'merkstave' => null,
        'lore' => 'Old English dæg means day. The rune\'s shape reads the same turned around, so it has no merkstave. In the Kylver stone order Dagaz comes before Othala; some inscriptions swap them, and many modern books end with Dagaz.',
        'ask' => 'What will you do with the light now that it is here?',
    ],
    24 => [
        'keywords' => ['home', 'inheritance', 'heritage', 'what lasts'],
        'merk_keywords' => ['rootlessness', 'family baggage', 'prejudice', 'clinging to the past'],
        'upright' => 'Othala is ancestral land, the home that passes down. The Old English poem says it is beloved above all, if you can enjoy in your own house what is right and fitting. This rune points to home, family, inheritance in every sense (property, habits, values), and the long view: what you have been given and what you will hand on.',
        'merkstave' => 'Reversed, Othala suggests a home that does not feel like one, family patterns that weigh you down, or clinging to the old ways for their own sake. Take what is worth keeping, and leave the rest.',
        'lore' => 'Old English eþel means homeland or ancestral property. Like several other runes, it has been misused by 20th-century extremist groups; the old sources describe a plain, peaceable sense of home and land held by a family.',
        'ask' => 'What did you inherit that you want to keep, and what can stop with you?',
    ],
];
