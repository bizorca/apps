<?php
/**
 * Cardology meanings. Original text, written fresh in plain modern English
 * from the traditional meanings in Olney H. Richmond's The Mystic Test Book
 * (1893) and the general symbolism of the suits and numbers. No text from
 * Robert Lee Camp's books or any modern site is used. Sources and conventions:
 * docs/CARDOLOGY.md.
 *
 * Card tables live in includes/meanings/cd-{hearts,clubs,diamonds,spades}.php
 * and load on first use. The Joker, planets, suits, and ranks are below.
 */

/** Every card's meaning, keyed by card id (cached). */
function as_cd_m_cards(): array
{
    static $cards = null;
    if ($cards === null) {
        $cards = [];
        foreach (['hearts', 'clubs', 'diamonds', 'spades'] as $suit) {
            $file = __DIR__ . '/meanings/cd-' . $suit . '.php';
            if (is_file($file)) {
                $cards += require $file;
            }
        }
        $cards['JOKER'] = [
            'name' => 'Joker',
            'keywords' => ['the jester', 'all four suits', 'play', 'versatility', 'freedom from labels', 'the wise fool'],
            'as_birth_card' => 'Born on the last day of the year, you hold the one card that sits outside the deck. Richmond called it the Jester and gave it a solar value of zero, a card that carries all four suits at once and answers to no single planet. You can play almost any role, and people often meet a different side of you depending on what the room needs. Humor is one of your tools for telling the truth, and you tend to see the gap between how things are presented and how they really are. The work of a lifetime is choosing which roles are yours to keep, so your range becomes a gift instead of a disguise.',
            'as_ruling_card' => 'The Joker has no place in the spreads, so it rules itself. Read it as permission to borrow from every suit and as a reminder to come back to who you are once the performance ends.',
            'in_period' => 'The Joker never appears in a yearly or 52-day spread, because it is left out of the quadration. If you draw it as a day card, take it as a nudge toward play and a lighter grip on the plan.',
            'shadow' => 'Watch for hiding behind a joke or shifting shape so often that no one, including you, knows what you want.',
        ];
    }
    return $cards;
}

/** ['name','keywords','as_birth_card','as_ruling_card','in_period','shadow'] or null. */
function as_cd_m_card(string $id): ?array
{
    return as_cd_m_cards()[$id] ?? null;
}

/** What each period or yearly position means. Keys as listed in as_cd_m_planets(). */
function as_cd_m_planets(): array
{
    return [
        'Mercury' => 'The first 52 days after your birthday move quickly and favor the mind: conversations, messages, short trips, and fresh ideas. Whatever card falls here tends to show up early and pass fast, so notice what it stirs while you have the chance.',
        'Venus' => 'The second period turns toward love, friendship, home, and the things you find beautiful or worth having. Its card shows where affection, pleasure, and your sense of value are asking for attention.',
        'Mars' => 'The third period brings energy, drive, and the urge to act, along with a shorter fuse. Its card points to where you will want to push, compete, or defend something, and where patience pays off.',
        'Jupiter' => 'The fourth period is traditionally the most generous of the year, a time when effort tends to expand and doors open more easily. Its card shows the area where a little faith and a little reach can go a long way.',
        'Saturn' => 'The fifth period asks for patience, honesty, and responsibility, and it shows where something needs care or a firmer structure. Its card names the lesson in front of you, and the reward for meeting it squarely tends to last.',
        'Uranus' => 'The sixth period favors the unexpected: change, independence, insight, and work done in a new way. Its card shows where letting go of the usual approach opens something up, often in work or in your spiritual life.',
        'Neptune' => 'The last period before your birthday is dreamy and inward, a time for hopes, intuition, travel, and the things you sense before you can name. Its card colors your wishes and the mood you carry into the new year, so it helps to stay clear-eyed about what is real.',
        'Long Range' => 'The Long Range card is the theme of the whole year, from one birthday to the next. It comes from your seven-year spread and sits underneath every period, so read the other cards in its light.',
        'Pluto' => 'The Pluto card is the year\'s big challenge, the thing you are being asked to change in yourself or your life. It pairs with the Result card, which shows where that work can lead.',
        'Result' => 'The Result card shows what the year\'s challenge can grow into when you meet it, the reward or outcome of the Pluto card\'s work. Read the two together as a single question and its answer.',
        'Environment' => 'The Environment card sits in the place your birth card holds in the Life Spread, so it describes what comes to you easily this year. Think of it as the year\'s ready support, a blessing you can lean on.',
        'Displacement' => 'The Displacement card is the card whose place your birth card takes this year, and it shows where you are asked to give, stretch, or carry a little more. Meeting it with good grace tends to turn effort into growth.',
        'Moon' => 'The Moon card sits just before your birth card in the Life Spread and reflects its light, the way the Moon reflects the Sun. It describes the receptive, feeling side of you and, for Cancer birthdays, it is the ruling card.',
        'Sun' => 'The Sun position belongs to the birth card itself. For Leo birthdays the Sun rules, so the birth card and the ruling card are the same card and its themes come through twice as strong.',
    ];
}

function as_cd_m_planet(string $planet): ?string
{
    return as_cd_m_planets()[$planet] ?? null;
}

function as_cd_m_suits(): array
{
    return [
        'hearts' => 'Hearts are the suit of love, feelings, and relationships: family, friendship, romance, and the child in you. Hearts people lead with emotion and connection, and their lessons tend to come through the people they care about.',
        'clubs' => 'Clubs are the suit of knowledge and communication: ideas, learning, conversation, and the restless, curious mind. Clubs people think, talk, and teach, and their lessons tend to come through what they believe and how they say it.',
        'diamonds' => 'Diamonds are the suit of values: what you prize, what you trade, and what you believe you are worth. Diamonds people weigh and choose, and their lessons tend to come through priorities, generosity, and self-worth.',
        'spades' => 'Spades are the suit of work, will, health, and wisdom, the deepest and most demanding of the four. Spades people learn by doing, and their lessons tend to come through effort, discipline, and the slow growth of inner strength.',
    ];
}

function as_cd_m_suit(string $suit): ?string
{
    return as_cd_m_suits()[strtolower($suit)] ?? null;
}

function as_cd_m_ranks(): array
{
    return [
        'A' => 'Aces are desire and beginnings: the spark, the self, and the wish that gets things moving. Their gift is initiative; their challenge is impatience and going it alone.',
        '2' => 'Twos are union and cooperation, the number of partnership and good company. Their gift is working well with others; their challenge is a fear of being alone.',
        '3' => 'Threes are creativity and expression, with more ideas than hours in the day. Their gift is variety and invention; their challenge is worry and indecision.',
        '4' => 'Fours are stability and foundation, the square that holds things steady. Their gift is satisfaction and solid work; their challenge is stubbornness and a dislike of change.',
        '5' => 'Fives are change and freedom, the traveler of the deck. Their gift is adaptability and appetite for experience; their challenge is restlessness and trouble settling.',
        '6' => 'Sixes are responsibility and balance, where cause meets effect. Their gift is fairness and peacemaking; their challenge is getting stuck or waiting for life to move first.',
        '7' => 'Sevens are spiritual numbers, where the challenge and its spiritual answer arrive together. Their gift is faith and inner freedom; their challenge is worry and holding on too tightly.',
        '8' => 'Eights are power and mastery, strength that can move a great deal. Their gift is capability and focus; their challenge is control and using force where finesse would do.',
        '9' => 'Nines are completion and endings, the number that finishes and gives back. Their gift is generosity and a wide view; their challenge is disappointment and letting go.',
        '10' => 'Tens are success and accomplishment, often with an audience. Their gift is drive and the ability to reach the public; their challenge is overwork and ambition that forgets its purpose.',
        'J' => 'Jacks are youth, wit, and creativity, the initiates of the deck. Their gift is charm and fresh vision; their challenge is immaturity and talking their way around responsibility.',
        'Q' => 'Queens are care and service, mastery that shows up as nurturing. Their gift is warmth and capable support; their challenge is overgiving or managing others.',
        'K' => 'Kings are mastery and leadership, the authority of their suit. Their gift is wisdom and steadiness; their challenge is rigidity and needing to be in charge.',
    ];
}

function as_cd_m_rank(string $rank): ?string
{
    return as_cd_m_ranks()[strtoupper($rank)] ?? null;
}

/** Generic lookup: $kind is 'card', 'planet', 'suit', or 'rank'. */
function as_cd_meaning(string $kind, string $key)
{
    switch ($kind) {
        case 'card': return as_cd_m_card($key);
        case 'planet': return as_cd_m_planet($key);
        case 'suit': return as_cd_m_suit($key);
        case 'rank': return as_cd_m_rank($key);
    }
    return null;
}
