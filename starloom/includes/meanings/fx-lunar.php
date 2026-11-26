<?php
/**
 * Forecast texts: Moon signs, Moon phases, new and full moons by sign and by
 * house, and eclipse notes.
 *
 * Moon-sign and lunation lore follows the traditional almanac and
 * planting-calendar conventions (waxing to begin and build, waning to finish
 * and release), Alan Leo, The Progressed Horoscope (1906, on lunations), and
 * Llewellyn George's moon-sign guidance in The A to Z Horoscope Maker and
 * Delineator. Written fresh.
 */
return [
    'moon_sign' => [
        'aries' => [
            'mood' => "Quick, eager, and a little short on patience.",
            'summary' => "The Moon in Aries puts a spark under everyone. Feelings flare and fade fast, decisions come easily, and waiting around feels unbearable, so put the energy into something you can start and finish.",
            'good_for' => ["Starting a project", "A hard workout", "Making a quick decision", "Asking for what you want"],
            'go_easy_on' => ["Snapping at slow people", "Rushing through details", "Picking a fight to feel alive"],
        ],
        'taurus' => [
            'mood' => "Calm, steady, and in the mood for comfort.",
            'summary' => "The Moon in Taurus settles the nerves and slows the clock. People want good food, familiar routines, and proof before promises, so it's a fine day to build, tend, and enjoy what's already yours.",
            'good_for' => ["Cooking a real meal", "Gardening or handwork", "Budgeting", "Steady, unhurried tasks"],
            'go_easy_on' => ["Digging in your heels", "Comfort spending", "Forcing a change nobody's ready for"],
        ],
        'gemini' => [
            'mood' => "Chatty, curious, and easily distracted.",
            'summary' => "The Moon in Gemini fills the day with messages, errands, and a dozen small conversations. Your mind wants variety, so feed it with reading and talk, and keep the important stuff written down.",
            'good_for' => ["Catching up on messages", "Errands and short trips", "Brainstorming", "Learning something new"],
            'go_easy_on' => ["Starting five things at once", "Gossip", "Overthinking a feeling instead of having it"],
        ],
        'cancer' => [
            'mood' => "Tender, protective, and a bit homesick.",
            'summary' => "The Moon is at home in Cancer, and feelings run close to the surface. People want to feel safe and cared for, so nurture yourself and the people you love, and don't take moodiness too personally.",
            'good_for' => ["Time at home", "Calling family", "Cooking for someone", "Journaling"],
            'go_easy_on' => ["Taking things personally", "Retreating into your shell all day", "Emotional eating"],
        ],
        'leo' => [
            'mood' => "Warm, playful, and ready for applause.",
            'summary' => "The Moon in Leo wants to be seen and to have fun. Generosity and confidence come easily, so share your work, celebrate someone, and let a little drama be the good kind.",
            'good_for' => ["Creative projects", "Dates and parties", "Time with kids", "Sharing your work"],
            'go_easy_on' => ["Needing praise to feel okay", "Pride in an argument", "Overspending to impress"],
        ],
        'virgo' => [
            'mood' => "Practical, tidy, and quietly busy.",
            'summary' => "The Moon in Virgo turns feelings into to-do lists. It's an excellent day to sort, clean, fix, and organize, as long as you aim the critical eye at the tasks and not at yourself.",
            'good_for' => ["Cleaning and organizing", "Health routines", "Detail work", "Helping someone practically"],
            'go_easy_on' => ["Nitpicking", "Worry spirals", "Holding yourself to perfect"],
        ],
        'libra' => [
            'mood' => "Sociable, gracious, and slow to decide.",
            'summary' => "The Moon in Libra craves harmony and good company. People are more agreeable and more indecisive, so it's a lovely day for partnership, beauty, and smoothing things over.",
            'good_for' => ["Time with a partner", "Mending a rift", "Art and design", "Negotiating gently"],
            'go_easy_on' => ["Agreeing just to keep the peace", "Endless second-guessing", "Ignoring your own needs"],
        ],
        'scorpio' => [
            'mood' => "Intense, private, and hard to fool.",
            'summary' => "The Moon in Scorpio takes feelings deep. Small talk feels empty and honesty feels urgent, so use the day for real conversations, focused work, and letting go of something that's been gnawing at you.",
            'good_for' => ["Deep conversations", "Research and focused work", "Clearing out what's done", "Intimacy"],
            'go_easy_on' => ["Jealousy", "Testing people", "Holding grudges"],
        ],
        'sagittarius' => [
            'mood' => "Restless, hopeful, and up for adventure.",
            'summary' => "The Moon in Sagittarius lifts spirits and widens the view. People want freedom, laughter, and meaning, so get outside, learn something, and let a big idea carry you a while.",
            'good_for' => ["Getting outdoors", "Planning a trip", "Reading or a class", "Honest talks"],
            'go_easy_on' => ["Bluntness that stings", "Overpromising", "Skipping the boring stuff entirely"],
        ],
        'capricorn' => [
            'mood' => "Focused, serious, and all business.",
            'summary' => "The Moon in Capricorn steadies emotions with structure. It's a strong day for work and long-range plans, and a good one to remember that feelings still count when they're inconvenient.",
            'good_for' => ["Career tasks", "Planning and goal-setting", "Handling responsibilities", "Finishing what you started"],
            'go_easy_on' => ["Working through every meal", "Coldness toward people you love", "Pessimism"],
        ],
        'aquarius' => [
            'mood' => "Detached, inventive, and a little contrary.",
            'summary' => "The Moon in Aquarius cools the emotional temperature and warms up the ideas. Friends, groups, and future plans feel easier than intimacy, so connect through shared interests and leave room to be yourself.",
            'good_for' => ["Time with friends", "Group projects", "Trying something new", "Tech and tinkering"],
            'go_easy_on' => ["Arguing for the sake of it", "Emotional distance", "Rebelling against reasonable requests"],
        ],
        'pisces' => [
            'mood' => "Dreamy, gentle, and wide open.",
            'summary' => "The Moon in Pisces softens everything. Intuition, compassion, and imagination run high while focus runs low, so make art, rest, and help someone without needing a reason.",
            'good_for' => ["Creative work", "Meditation and rest", "Music", "Quiet kindness"],
            'go_easy_on' => ["Escapism", "Absorbing other people's moods", "Vague plans with real deadlines"],
        ],
    ],

    'moon_phase' => [
        'New Moon' => "The New Moon is the dark start of the lunar month, the traditional moment to plant seeds and set intentions. Energy may be low, so choose what you want to grow and save the big push for the days ahead.",
        'Waxing Crescent' => "The first sliver of light favors small, hopeful steps. Commit to the intention you set and take one concrete action while momentum is still fragile.",
        'First Quarter' => "The half-lit Moon brings the first test of your plans. Expect a little resistance, and treat it as a sign to decide and act rather than wait for perfect conditions.",
        'Waxing Gibbous' => "The Moon is nearly full, and the work is refining what you started. Adjust, polish, and keep going; the results are close.",
        'Full Moon' => "The Full Moon lights everything up, feelings included. It's a time of culmination and clarity, so notice what has come to fruition and what needs to be released.",
        'Waning Gibbous' => "As the light begins to recede, share what you've learned. Gratitude, teaching, and generosity fit this phase well.",
        'Last Quarter' => "The half-dark Moon asks you to let go of what didn't work. Clear clutter, finish loose ends, and forgive yourself for the rest.",
        'Waning Crescent' => "The last sliver before the New Moon is a time to rest and reflect. Slow down, sleep more, and let the cycle close before you start another.",
    ],

    'lunation' => [
        'new' => [
            'aries' => "The New Moon in Aries is the zodiac's fresh start, ideal for bold beginnings. Pick the goal that excites you and take the first step before you talk yourself out of it.",
            'taurus' => "The New Moon in Taurus plants seeds around money, comfort, and the body. Set intentions you can grow slowly, and favor habits over grand gestures.",
            'gemini' => "The New Moon in Gemini opens a cycle for learning, writing, and conversation. Start the course, launch the newsletter, or reach out to someone you've been meaning to call.",
            'cancer' => "The New Moon in Cancer begins a cycle around home, family, and emotional security. Make your space feel safe and set intentions for how you want to belong.",
            'leo' => "The New Moon in Leo starts a cycle of creativity, joy, and self-expression. Begin something that's purely yours, and let yourself be seen doing it.",
            'virgo' => "The New Moon in Virgo is perfect for fresh routines and practical improvements. Choose one habit to build and one system to fix.",
            'libra' => "The New Moon in Libra opens a cycle around relationships and balance. Set intentions for fairness, partnership, and the kind of company you want to keep.",
            'scorpio' => "The New Moon in Scorpio plants seeds in deep soil. Set intentions around trust, intimacy, and letting go of something you've held too long.",
            'sagittarius' => "The New Moon in Sagittarius starts a cycle of growth, travel, and learning. Aim at a horizon and commit to the first step toward it.",
            'capricorn' => "The New Moon in Capricorn is a builder's new moon. Set a long-term goal, break it into steps, and start the slow climb.",
            'aquarius' => "The New Moon in Aquarius opens a cycle of community, innovation, and future plans. Join something, invent something, or rethink a goal that no longer fits.",
            'pisces' => "The New Moon in Pisces begins a cycle of rest, imagination, and spiritual renewal. Set gentle intentions and leave room for inspiration to find you.",
        ],
        'full' => [
            'aries' => "The Full Moon in Aries spotlights the tension between your needs and everyone else's. Courage peaks, and so does impatience, so act on what's clear and let the rest cool down.",
            'taurus' => "The Full Moon in Taurus brings matters of money, comfort, and security to a head. Notice what you're holding onto out of habit rather than value.",
            'gemini' => "The Full Moon in Gemini illuminates conversations, plans, and ideas. Information comes out, so listen well and separate what's true from what's just loud.",
            'cancer' => "The Full Moon in Cancer brings feelings about home and family to the surface. Let yourself feel it, and balance caretaking with your own ambitions.",
            'leo' => "The Full Moon in Leo puts creativity, romance, and pride on stage. Celebrate what you've made and notice where you need more recognition, or less.",
            'virgo' => "The Full Moon in Virgo highlights work, routines, and well-being. Something reaches completion; release the perfectionism that's slowing you down.",
            'libra' => "The Full Moon in Libra brings relationships into full light. Agreements and imbalances become clear, and fairness is the way through.",
            'scorpio' => "The Full Moon in Scorpio is intense, emotional, and revealing. Hidden feelings surface, and honest release brings relief.",
            'sagittarius' => "The Full Moon in Sagittarius lights up beliefs, travel, and big-picture plans. Truth comes out, sometimes bluntly, and adventure calls.",
            'capricorn' => "The Full Moon in Capricorn brings career and responsibility to a peak. Results show, and so does the cost; rebalance work and home.",
            'aquarius' => "The Full Moon in Aquarius illuminates friendships, groups, and hopes for the future. Notice where you belong and where you've outgrown a circle.",
            'pisces' => "The Full Moon in Pisces is sensitive and dreamy. Release old hurts, trust your intuition, and let compassion soften the edges.",
        ],
    ],

    'eclipse' => [
        'new' => "Because this New Moon is a solar eclipse, the fresh start can arrive suddenly or from an unexpected direction; traditional astrologers watched eclipse themes play out over the following six months, so give new beginnings time to show their shape.",
        'full' => "Because this Full Moon is a lunar eclipse, endings and revelations can feel more abrupt than usual; let what's finished go, and give yourself a few weeks before making big decisions about it.",
    ],

    'lunation_house' => [
        'new' => [
            1 => "This New Moon lands in your first house, a personal new year of sorts. Set intentions about how you show up and what you want to start for yourself.",
            2 => "Seeds are planted in your second house of money and values. Start a savings habit, a new income idea, or a clearer budget.",
            3 => "This New Moon in your third house favors new conversations, studies, and local connections. Start writing, learning, or reaching out.",
            4 => "Your fourth house gets a fresh start. Set intentions for home, family, and the foundation you want under your life.",
            5 => "This New Moon in your fifth house sparks creativity, romance, and play. Start the project or hobby that brings you joy.",
            6 => "A new cycle begins in your sixth house of work and daily habits. Pick one routine to build and stick with it for a month.",
            7 => "Partnerships get a fresh start. Set intentions for the relationships you want, and consider what you bring to them.",
            8 => "This New Moon in your eighth house favors fresh starts around trust, intimacy, and shared resources. Let go of an old fear.",
            9 => "Your ninth house opens a cycle of learning, travel, and belief. Plan the trip, sign up for the class, or start reading the big book.",
            10 => "A New Moon in your tenth house plants career seeds. Set a professional goal and take one visible step toward it.",
            11 => "This New Moon in your eleventh house favors friendships, groups, and future dreams. Join a community or update your long-term goals.",
            12 => "A quiet new start in your twelfth house. Rest, reflect, and set private intentions for healing and inner peace.",
        ],
        'full' => [
            1 => "The Full Moon lights up your first house, putting you in the spotlight. Notice how others see you and balance your needs with theirs.",
            2 => "This Full Moon in your second house brings money and values to a head. Review your spending and release what you no longer value.",
            3 => "Your third house is illuminated, so conversations, news, and decisions come to a peak. Say what needs saying, kindly.",
            4 => "A Full Moon in your fourth house stirs home and family feelings. Something at home reaches a turning point; care for your roots.",
            5 => "Your fifth house is lit up by the Full Moon. Creative projects or romance reach a climax; enjoy it and share the spotlight.",
            6 => "The Full Moon in your sixth house highlights work and daily routines. Finish a project and notice which habits support you.",
            7 => "Partnerships are in full light. A relationship issue comes to a head; aim for honest balance rather than winning.",
            8 => "This Full Moon in your eighth house brings intimacy and shared resources into focus. Release what you've been clutching too tightly.",
            9 => "Beliefs, travel, and studies reach a peak. A truth becomes clear, or a long-planned trip or course comes to completion.",
            10 => "The Full Moon in your tenth house spotlights career and reputation. Results show; balance ambition with home life.",
            11 => "Your eleventh house is illuminated, highlighting friends, groups, and dreams. Celebrate your people and reassess where you belong.",
            12 => "A Full Moon in your twelfth house brings hidden feelings to light. Rest, reflect, and let something old dissolve.",
        ],
    ],
];
