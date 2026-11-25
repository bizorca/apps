<?php
/**
 * Natal-chart interpretation library (Western, tropical).
 *
 * Text is original, written fresh in modern English and faithful to the
 * traditional meanings in Alan Leo, Llewellyn George, and Max Heindel.
 * Sources: docs/SOURCES-astrology.md.
 *
 * Large tables live in includes/meanings/*.php (each returns an array) and
 * load lazily on first use.
 *
 * Body keys:   sun moon mercury venus mars jupiter saturn uranus neptune pluto
 *              north_node asc mc
 * Sign keys:   aries ... pisces (lowercase)
 * Aspects:     conjunction sextile square trine opposition
 */

/** Planet order used to normalize aspect pairs (sun..pluto). */
function as_m_planet_order(): array
{
    return ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto'];
}

/** Load (and cache) a data file from includes/meanings/. */
function as_m_load(string $name): array
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $file = __DIR__ . '/meanings/' . $name . '.php';
        $data = is_file($file) ? require $file : [];
        $cache[$name] = is_array($data) ? $data : [];
    }
    return $cache[$name];
}

function as_m_signs(): array
{
    return [
        'aries' => [
            'name' => 'Aries', 'glyph' => '♈', 'element' => 'Fire', 'modality' => 'Cardinal',
            'ruler' => 'Mars', 'traditional_ruler' => 'Mars',
            'keywords' => ['initiative', 'courage', 'independence', 'directness', 'impulse'],
            'summary' => 'Aries opens the zodiac with a spark of pure beginning. It brings courage, honesty, and a hunger to act first and think it over on the way. Its lesson is patience, because not every door needs to be kicked open.',
            'dates' => 'Mar 21 - Apr 19',
        ],
        'taurus' => [
            'name' => 'Taurus', 'glyph' => '♉', 'element' => 'Earth', 'modality' => 'Fixed',
            'ruler' => 'Venus', 'traditional_ruler' => 'Venus',
            'keywords' => ['steadiness', 'comfort', 'patience', 'loyalty', 'the senses'],
            'summary' => 'Taurus builds slowly and builds to last. It values comfort, beauty, and things you can touch, and it brings a calm, dependable presence to any room. Its challenge is letting go when holding on no longer serves you.',
            'dates' => 'Apr 20 - May 20',
        ],
        'gemini' => [
            'name' => 'Gemini', 'glyph' => '♊', 'element' => 'Air', 'modality' => 'Mutable',
            'ruler' => 'Mercury', 'traditional_ruler' => 'Mercury',
            'keywords' => ['curiosity', 'conversation', 'versatility', 'wit', 'restlessness'],
            'summary' => 'Gemini wants to know a little about everything and talk about all of it. It is quick, playful, and endlessly adaptable, a natural connector of people and ideas. Its growth comes from following one thread long enough to see where it leads.',
            'dates' => 'May 21 - Jun 20',
        ],
        'cancer' => [
            'name' => 'Cancer', 'glyph' => '♋', 'element' => 'Water', 'modality' => 'Cardinal',
            'ruler' => 'Moon', 'traditional_ruler' => 'Moon',
            'keywords' => ['nurture', 'home', 'memory', 'protection', 'sensitivity'],
            'summary' => 'Cancer is the sign of home, family, and the people you would do anything for. It feels deeply, remembers everything, and protects what it loves with surprising strength. Its challenge is opening the shell wide enough to let new people in.',
            'dates' => 'Jun 21 - Jul 22',
        ],
        'leo' => [
            'name' => 'Leo', 'glyph' => '♌', 'element' => 'Fire', 'modality' => 'Fixed',
            'ruler' => 'Sun', 'traditional_ruler' => 'Sun',
            'keywords' => ['warmth', 'creativity', 'generosity', 'pride', 'self-expression'],
            'summary' => 'Leo shines, and it wants the people around it to shine too. It brings warmth, loyalty, and a flair for making ordinary moments feel like an occasion. Its lesson is that worth does not depend on applause.',
            'dates' => 'Jul 23 - Aug 22',
        ],
        'virgo' => [
            'name' => 'Virgo', 'glyph' => '♍', 'element' => 'Earth', 'modality' => 'Mutable',
            'ruler' => 'Mercury', 'traditional_ruler' => 'Mercury',
            'keywords' => ['service', 'precision', 'analysis', 'craft', 'improvement'],
            'summary' => 'Virgo notices what everyone else missed and quietly fixes it. It is practical, modest, and devoted to doing things well for their own sake. Its challenge is turning that sharp eye into kindness toward itself.',
            'dates' => 'Aug 23 - Sep 22',
        ],
        'libra' => [
            'name' => 'Libra', 'glyph' => '♎', 'element' => 'Air', 'modality' => 'Cardinal',
            'ruler' => 'Venus', 'traditional_ruler' => 'Venus',
            'keywords' => ['harmony', 'fairness', 'partnership', 'grace', 'diplomacy'],
            'summary' => 'Libra seeks balance, beauty, and fair dealing between people. It is charming, thoughtful, and gifted at seeing every side of a question. Its growth comes from choosing a side when a choice is needed.',
            'dates' => 'Sep 23 - Oct 22',
        ],
        'scorpio' => [
            'name' => 'Scorpio', 'glyph' => '♏', 'element' => 'Water', 'modality' => 'Fixed',
            'ruler' => 'Pluto', 'traditional_ruler' => 'Mars',
            'keywords' => ['intensity', 'depth', 'loyalty', 'transformation', 'privacy'],
            'summary' => 'Scorpio goes deep or not at all. It brings focus, emotional courage, and the power to rebuild after loss. Its lesson is trust, because control is a poor substitute for closeness.',
            'dates' => 'Oct 23 - Nov 21',
        ],
        'sagittarius' => [
            'name' => 'Sagittarius', 'glyph' => '♐', 'element' => 'Fire', 'modality' => 'Mutable',
            'ruler' => 'Jupiter', 'traditional_ruler' => 'Jupiter',
            'keywords' => ['adventure', 'optimism', 'philosophy', 'candor', 'freedom'],
            'summary' => 'Sagittarius is the seeker, always aiming at a farther horizon. It brings optimism, humor, and a love of big ideas and open roads. Its challenge is following through on the details once the thrill of the chase fades.',
            'dates' => 'Nov 22 - Dec 21',
        ],
        'capricorn' => [
            'name' => 'Capricorn', 'glyph' => '♑', 'element' => 'Earth', 'modality' => 'Cardinal',
            'ruler' => 'Saturn', 'traditional_ruler' => 'Saturn',
            'keywords' => ['ambition', 'discipline', 'responsibility', 'endurance', 'structure'],
            'summary' => 'Capricorn climbs, one sure step at a time. It brings patience, dry humor, and a willingness to carry responsibility others would drop. Its lesson is that rest and tenderness are part of the work, not a reward for finishing it.',
            'dates' => 'Dec 22 - Jan 19',
        ],
        'aquarius' => [
            'name' => 'Aquarius', 'glyph' => '♒', 'element' => 'Air', 'modality' => 'Fixed',
            'ruler' => 'Uranus', 'traditional_ruler' => 'Saturn',
            'keywords' => ['originality', 'friendship', 'ideals', 'independence', 'reform'],
            'summary' => 'Aquarius thinks ahead of its time and cares about the whole community. It brings originality, loyalty to friends, and a cool head in a crisis. Its growth comes from letting feelings in as readily as ideas.',
            'dates' => 'Jan 20 - Feb 18',
        ],
        'pisces' => [
            'name' => 'Pisces', 'glyph' => '♓', 'element' => 'Water', 'modality' => 'Mutable',
            'ruler' => 'Neptune', 'traditional_ruler' => 'Jupiter',
            'keywords' => ['compassion', 'imagination', 'intuition', 'devotion', 'surrender'],
            'summary' => 'Pisces closes the zodiac with a wide, tender heart. It brings imagination, empathy, and a feel for the unseen that others lack. Its challenge is keeping clear boundaries so that caring for others never means losing yourself.',
            'dates' => 'Feb 19 - Mar 20',
        ],
    ];
}

function as_m_bodies(): array
{
    return [
        'sun' => ['name' => 'Sun', 'glyph' => '☉',
            'keywords' => ['identity', 'purpose', 'vitality', 'will', 'self-expression'],
            'summary' => 'The Sun is your core self, the purpose you grow into and the light you give off when you are most yourself. Its sign shows your central drive and its house shows where you most want to shine.'],
        'moon' => ['name' => 'Moon', 'glyph' => '☽',
            'keywords' => ['emotions', 'instinct', 'comfort', 'memory', 'needs'],
            'summary' => 'The Moon is your emotional life, the needs and habits that make you feel safe. It describes how you react before you think, and what home feels like to you.'],
        'mercury' => ['name' => 'Mercury', 'glyph' => '☿',
            'keywords' => ['mind', 'communication', 'learning', 'perception', 'reasoning'],
            'summary' => 'Mercury is the way you think, speak, and take in information. It shows your learning style, your humor, and how you put ideas into words.'],
        'venus' => ['name' => 'Venus', 'glyph' => '♀',
            'keywords' => ['love', 'beauty', 'values', 'pleasure', 'attraction'],
            'summary' => 'Venus describes what you love and how you love. It governs attraction, taste, friendship, and the things you value enough to keep close.'],
        'mars' => ['name' => 'Mars', 'glyph' => '♂',
            'keywords' => ['drive', 'action', 'courage', 'desire', 'anger'],
            'summary' => 'Mars is your engine, the way you go after what you want and stand up for yourself. It shows how you handle conflict, competition, and physical energy.'],
        'jupiter' => ['name' => 'Jupiter', 'glyph' => '♃',
            'keywords' => ['growth', 'faith', 'generosity', 'wisdom', 'opportunity'],
            'summary' => 'Jupiter is the planet of growth, faith, and good fortune. It shows where you expand easily, what you believe in, and where you are tempted to overdo it.'],
        'saturn' => ['name' => 'Saturn', 'glyph' => '♄',
            'keywords' => ['discipline', 'responsibility', 'limits', 'time', 'mastery'],
            'summary' => 'Saturn is the teacher, the place where life asks for patience, effort, and structure. What feels hard here in youth often becomes your most solid strength with time.'],
        'uranus' => ['name' => 'Uranus', 'glyph' => '♅',
            'keywords' => ['freedom', 'originality', 'change', 'awakening', 'rebellion'],
            'summary' => 'Uranus is the urge to break free, invent, and wake up. It shows where you refuse to follow the script and where sudden change tends to arrive.'],
        'neptune' => ['name' => 'Neptune', 'glyph' => '♆',
            'keywords' => ['imagination', 'spirituality', 'compassion', 'ideals', 'illusion'],
            'summary' => 'Neptune is the dreamer, the pull toward the spiritual, the artistic, and the boundless. It shows where you are most inspired and where you most need to check your facts.'],
        'pluto' => ['name' => 'Pluto', 'glyph' => '♇',
            'keywords' => ['transformation', 'power', 'depth', 'rebirth', 'intensity'],
            'summary' => 'Pluto is the force of deep, lasting change. It shows where you meet your own power, let go of what is finished, and come back stronger.'],
        'north_node' => ['name' => 'North Node', 'glyph' => '☊',
            'keywords' => ['growth', 'direction', 'purpose', 'stretch', 'destiny'],
            'summary' => 'The North Node points to the direction of growth in this life, the qualities that feel unfamiliar but fulfilling. Its opposite, the South Node, marks the comfort zone you already know by heart.'],
        'asc' => ['name' => 'Ascendant', 'glyph' => 'AC',
            'keywords' => ['first impressions', 'approach', 'appearance', 'outlook', 'persona'],
            'summary' => 'The Ascendant, or rising sign, is the sign on the eastern horizon at your birth. It describes how you meet the world, the first impression you make, and the way you start new things.'],
        'mc' => ['name' => 'Midheaven', 'glyph' => 'MC',
            'keywords' => ['vocation', 'reputation', 'ambition', 'public life', 'direction'],
            'summary' => 'The Midheaven is the highest point of your chart, the part of you the wider world sees. It speaks to vocation, reputation, and what you hope to be known for.'],
    ];
}

function as_m_houses(): array
{
    return [
        1 => ['name' => 'First House', 'theme' => 'Self and appearance',
            'keywords' => ['identity', 'body', 'first impressions', 'new beginnings'],
            'summary' => 'The First House is you as you step into the world, your appearance, manner, and approach to life. Planets here are hard to hide and color everything you do.'],
        2 => ['name' => 'Second House', 'theme' => 'Money, possessions, and values',
            'keywords' => ['resources', 'self-worth', 'earning', 'security'],
            'summary' => 'The Second House covers what you own, what you earn, and what you value. It also speaks to self-worth, the inner sense of having enough.'],
        3 => ['name' => 'Third House', 'theme' => 'Communication and the near world',
            'keywords' => ['speech', 'siblings', 'neighbors', 'short trips', 'early learning'],
            'summary' => 'The Third House rules everyday thinking, talking, and getting around. It covers siblings, neighbors, early schooling, and the local world you move through.'],
        4 => ['name' => 'Fourth House', 'theme' => 'Home, family, and roots',
            'keywords' => ['home', 'family', 'ancestry', 'private life', 'foundations'],
            'summary' => 'The Fourth House is home in every sense, from the house you live in to the family and history you come from. It describes your private self and the foundation you build on.'],
        5 => ['name' => 'Fifth House', 'theme' => 'Creativity, romance, and play',
            'keywords' => ['creativity', 'romance', 'children', 'fun', 'self-expression'],
            'summary' => 'The Fifth House is joy, play, and the things you create for the love of it. It covers romance, children, hobbies, and the courage to be seen enjoying yourself.'],
        6 => ['name' => 'Sixth House', 'theme' => 'Work, routines, and well-being',
            'keywords' => ['daily work', 'habits', 'service', 'well-being', 'skills'],
            'summary' => 'The Sixth House governs daily work, routines, and the habits that keep you running. It speaks to service, coworkers, pets, and the craft of doing a job well.'],
        7 => ['name' => 'Seventh House', 'theme' => 'Partnership and marriage',
            'keywords' => ['partners', 'marriage', 'contracts', 'open rivals', 'cooperation'],
            'summary' => 'The Seventh House is one-to-one relationships, from marriage and business partners to open rivals. It shows what you seek in another person and what they mirror back to you.'],
        8 => ['name' => 'Eighth House', 'theme' => 'Intimacy, shared resources, and transformation',
            'keywords' => ['intimacy', 'shared resources', 'trust', 'endings', 'rebirth'],
            'summary' => 'The Eighth House covers what you share with others, from money and property to deep emotional and physical intimacy. It is also the house of endings, renewal, and the mysteries people rarely discuss.'],
        9 => ['name' => 'Ninth House', 'theme' => 'Philosophy, learning, and travel',
            'keywords' => ['beliefs', 'higher education', 'travel', 'publishing', 'meaning'],
            'summary' => 'The Ninth House is the search for meaning through study, faith, and travel. It covers higher education, long journeys, foreign cultures, and the beliefs that guide you.'],
        10 => ['name' => 'Tenth House', 'theme' => 'Career and reputation',
            'keywords' => ['career', 'reputation', 'ambition', 'authority', 'public role'],
            'summary' => 'The Tenth House is your public life, the work and reputation you build over time. It shows your ambitions, your relationship to authority, and what you hope to achieve.'],
        11 => ['name' => 'Eleventh House', 'theme' => 'Friends, groups, and hopes',
            'keywords' => ['friendship', 'community', 'networks', 'hopes', 'causes'],
            'summary' => 'The Eleventh House rules friends, groups, and the communities you belong to. It also holds your hopes for the future and the causes you would join.'],
        12 => ['name' => 'Twelfth House', 'theme' => 'Solitude and the hidden',
            'keywords' => ['solitude', 'the unconscious', 'retreat', 'compassion', 'endings'],
            'summary' => 'The Twelfth House is the quiet, hidden part of life, where you rest, reflect, and recharge alone. It covers the unconscious, compassion, private struggles, and spiritual retreat.'],
    ];
}

function as_m_aspects(): array
{
    return [
        'conjunction' => ['name' => 'Conjunction', 'glyph' => '☌', 'angle' => 0, 'nature' => 'blending',
            'summary' => 'Two planets in the same place fuse their energies into one strong theme. The result can be a gift or a struggle, depending on the planets involved and how consciously you use them.'],
        'sextile' => ['name' => 'Sextile', 'glyph' => '⚹', 'angle' => 60, 'nature' => 'flowing',
            'summary' => 'A sextile is an open door, an easy cooperation that pays off when you take the first step. Its gifts reward effort rather than arriving on their own.'],
        'square' => ['name' => 'Square', 'glyph' => '□', 'angle' => 90, 'nature' => 'tense',
            'summary' => 'A square is friction between two parts of you that want different things. That pressure is uncomfortable, but it is also the push behind much of what you accomplish.'],
        'trine' => ['name' => 'Trine', 'glyph' => '△', 'angle' => 120, 'nature' => 'flowing',
            'summary' => 'A trine is natural harmony, a talent that comes so easily you may not notice it. Its only risk is coasting on a gift you could develop further.'],
        'opposition' => ['name' => 'Opposition', 'glyph' => '☍', 'angle' => 180, 'nature' => 'tense',
            'summary' => 'An opposition sets two planets face to face across the chart, a tug-of-war that often plays out through other people. The work is to find a balance that honors both sides.'],
    ];
}

function as_m_in_sign(string $body, string $sign): string
{
    $body = strtolower($body);
    $sign = strtolower($sign);
    $all = as_m_load('in-sign-personal') + as_m_load('in-sign-outer');
    return (string) ($all[$body][$sign] ?? '');
}

function as_m_in_house(string $body, int $house): string
{
    $body = strtolower($body);
    $all = as_m_load('in-house');
    return (string) ($all[$body][$house] ?? '');
}

function as_m_aspect(string $a, string $b, string $type): string
{
    $a = strtolower($a);
    $b = strtolower($b);
    $type = strtolower($type);
    $bodies = as_m_bodies();
    $aspects = as_m_aspects();
    if (!isset($bodies[$a], $bodies[$b], $aspects[$type]) || $a === $b) {
        return '';
    }

    $order = as_m_planet_order();
    $ia = array_search($a, $order, true);
    $ib = array_search($b, $order, true);

    if ($ia !== false && $ib !== false) {
        $key = $ia < $ib ? "$a|$b" : "$b|$a";
        $all = as_m_load('aspects-1') + as_m_load('aspects-2');
        $text = (string) ($all[$key][$type] ?? '');
        if ($text !== '') {
            return $text;
        }
    }

    return as_m_aspect_generic($a, $b, $type);
}

/** Composed fallback for pairs with no stored entry (angles, node). */
function as_m_aspect_generic(string $a, string $b, string $type): string
{
    $bodies = as_m_bodies();
    $aspects = as_m_aspects();
    // Put a planet before a point so the sentence reads naturally.
    $order = array_merge(as_m_planet_order(), ['north_node', 'asc', 'mc']);
    if (array_search($a, $order, true) > array_search($b, $order, true)) {
        [$a, $b] = [$b, $a];
    }
    $na = $bodies[$a]['name'];
    $nb = $bodies[$b]['name'];
    $ka = $bodies[$a]['keywords'];
    $kb = $bodies[$b]['keywords'];
    $x = $ka[0] . ' and ' . $ka[1];
    $y = $kb[0] . ' and ' . $kb[1];
    $aname = strtolower($aspects[$type]['name']);
    $the = fn(string $k, string $n) => in_array($k, ['sun', 'moon', 'north_node', 'asc', 'mc'], true) ? "the $n" : $n;
    $pa = $the($a, $na);
    $pb = $the($b, $nb);
    $article = $type === 'opposition' ? 'An' : 'A';

    switch ($aspects[$type]['nature']) {
        case 'blending':
            return "Your $na sits right on your $nb, so {$pa}'s themes of $x merge with {$pb}'s themes of $y. "
                . "This is a concentrated point in your chart, one you feel strongly and others notice quickly.";
        case 'flowing':
            return "$article $aname links your $na with your $nb, so {$pa}'s themes of $x work smoothly with {$pb}'s themes of $y. "
                . "Lean on it deliberately, because an easy gift grows when you put it to work.";
        default:
            return "$article $aname between your $na and your $nb sets {$pa}'s themes of $x against {$pb}'s themes of $y. "
                . "The tension asks for conscious balance, and working it through is where much of your growth happens.";
    }
}

/** Element balance: counts like ['Fire'=>3,'Earth'=>1,'Air'=>4,'Water'=>2]. */
function as_m_element_balance(array $counts): string
{
    $info = [
        'Fire' => ['enthusiasm, courage, and the will to start', 'Spontaneity and the confidence to act before every doubt is settled may not come naturally.'],
        'Earth' => ['practicality, patience, and a feel for what is real', 'Turning plans into routines and finished results may take conscious effort.'],
        'Air' => ['ideas, conversation, and an objective, social mind', 'Stepping back from your feelings to see the big picture may not come naturally.'],
        'Water' => ['feeling, intuition, and emotional depth', 'Naming what you feel, or sensing what others feel, may take practice.'],
    ];
    return as_m_balance_text($counts, $info, 'element');
}

/** Modality balance: counts like ['Cardinal'=>4,'Fixed'=>3,'Mutable'=>3]. */
function as_m_modality_balance(array $counts): string
{
    $info = [
        'Cardinal' => ['initiative, drive, and a knack for setting direction', 'The first step on a new project may be the hardest one for you.'],
        'Fixed' => ['persistence, loyalty, and staying power', 'You may start well and then drift before the finish.'],
        'Mutable' => ['adaptability, flexibility, and a talent for adjusting', 'Unexpected change may feel harder for you than it does for most people.'],
    ];
    return as_m_balance_text($counts, $info, 'modality');
}

function as_m_balance_text(array $counts, array $info, string $kind): string
{
    $norm = [];
    foreach ($info as $name => $_) {
        $norm[$name] = 0;
    }
    foreach ($counts as $k => $v) {
        $k = ucfirst(strtolower((string) $k));
        if (isset($norm[$k])) {
            $norm[$k] = max(0, (int) $v);
        }
    }
    $total = array_sum($norm);
    if ($total === 0) {
        return '';
    }

    arsort($norm);
    $max = reset($norm);
    $top = array_keys(array_filter($norm, fn($v) => $v === $max));
    $missing = array_keys(array_filter($norm, fn($v) => $v === 0));
    $min = min($norm);
    $low = $min > 0 ? array_keys(array_filter($norm, fn($v) => $v === $min)) : [];

    $out = [];
    $even = ($max - $min) <= 1;
    if ($even && !$missing) {
        $out[] = "Your chart spreads fairly evenly across the {$kind}s, so no single style runs the show.";
        $out[] = 'That balance makes you adaptable, and the trick is knowing which mode a situation calls for.';
        return implode(' ', $out);
    }

    if (count($top) === 1) {
        $t = $top[0];
        $out[] = "$t leads your chart with $max of $total placements, which gives you plenty of {$info[$t][0]}.";
        $out[] = 'Lean into it as a strength, and watch for the moments when you use it out of habit rather than choice.';
    } else {
        $out[] = as_m_join($top) . " share the lead in your chart, a blend of " . as_m_join(array_map(fn($t) => explode(',', $info[$t][0])[0], $top)) . '.';
    }

    if ($missing) {
        foreach ($missing as $m) {
            $out[] = "You have no $m placements. {$info[$m][1]} People, practices, and habits with that quality can help fill the gap.";
        }
    } elseif ($low && !in_array($low[0], $top, true)) {
        $l = $low[0];
        $out[] = "$l is your lightest $kind at $min, so its {$info[$l][0]} may need deliberate cultivation.";
    }

    return implode(' ', $out);
}

/** Join names with the Oxford comma: A, B, and C. */
function as_m_join(array $items): string
{
    $items = array_values($items);
    $n = count($items);
    if ($n <= 1) {
        return $items[0] ?? '';
    }
    if ($n === 2) {
        return $items[0] . ' and ' . $items[1];
    }
    $last = array_pop($items);
    return implode(', ', $items) . ', and ' . $last;
}
