<?php
// The Moon in each sign: what the almanac and electional traditions say it
// favors. Written fresh from public-domain sources: Llewellyn George's Moon
// Sign Book and planting guides (editions before 1929), the Old Farmer's
// Almanac-style planting lore, the "Man of Signs" body correspondences printed
// in American almanacs, and William Lilly's Christian Astrology (1647) for the
// sign natures. See docs/SOURCES-moon.md.
//
// 'fertility' follows the almanac grading: fruitful (Cancer, Scorpio, Pisces),
// productive (Taurus, Capricorn), semi-fruitful (Libra), barren (the rest).
return [
    0 => [
        'nature' => 'Cardinal fire, ruled by Mars. Quick, hot, and impatient.',
        'favors' => 'Starting things that need a push: launching a project, making a bold ask, physical effort, and anything you want done fast rather than done gently. Old electional writers liked a fire Moon for acts of courage and for beginnings that need momentum more than staying power.',
        'less' => 'Slow, delicate, or patient work. Tempers run short, so it is a poor day to settle a quarrel.',
        'garden' => 'A barren sign. The almanacs set it aside for clearing ground, pulling weeds, and cutting back, not for sowing.',
        'fertility' => 'barren',
        'body' => 'head and face',
    ],
    1 => [
        'nature' => 'Fixed earth, ruled by Venus, and the sign where the Moon is exalted. Steady, sensual, and slow to change.',
        'favors' => 'Things meant to last: buying goods of quality, signing on for something long-term, banking, building, and comfort of every kind, from a good meal to a long bath. The tradition counts it among the strongest places for the Moon.',
        'less' => 'Sudden changes of plan. What starts now tends to resist being undone later, so be sure first.',
        'garden' => 'A productive earth sign. The almanacs recommend it for root crops and for plants you want sturdy and drought-hardy, such as potatoes and other tubers, and for transplanting.',
        'fertility' => 'productive',
        'body' => 'neck and throat',
    ],
    2 => [
        'nature' => 'Mutable air, ruled by Mercury. Restless, curious, and talkative.',
        'favors' => 'Letters, calls, errands, short trips, learning, and conversation. Good for gathering information, comparing options, and getting the word out.',
        'less' => 'Commitments that need focus. Attention scatters, and plans made now like to change.',
        'garden' => 'A barren sign. Almanacs use it for weeding, cultivating, and gathering herbs and roots for storage.',
        'fertility' => 'barren',
        'body' => 'arms, shoulders, and lungs',
    ],
    3 => [
        'nature' => 'Cardinal water, ruled by the Moon herself, so she is at home here. Tender, protective, and close to the feelings.',
        'favors' => 'Home and family: cooking, nesting, caring for someone, mending a bond, and anything that nourishes. Lilly counts the Moon strong in her own sign, and the almanacs call it the most fruitful sign of all.',
        'less' => 'Hard bargaining. Feelings run close to the surface and slights are remembered.',
        'garden' => 'The most fruitful sign in the almanac tradition. The first choice for sowing, planting, transplanting, and grafting, especially leafy crops and anything that likes water.',
        'fertility' => 'fruitful',
        'body' => 'breast and stomach',
    ],
    4 => [
        'nature' => 'Fixed fire, ruled by the Sun. Warm, proud, and generous.',
        'favors' => 'Being seen: performing, presenting, celebrating, playing with children, and asking a favor of someone in authority. Good for creative work done for an audience.',
        'less' => 'Humble chores and quiet compromise. Pride gets in the way.',
        'garden' => 'The most barren sign in the almanacs. Used for clearing land, cutting weeds and brush, and killing off unwanted growth.',
        'fertility' => 'barren',
        'body' => 'heart and back',
    ],
    5 => [
        'nature' => 'Mutable earth, ruled by Mercury. Careful, practical, and exact.',
        'favors' => 'Detail work: editing, accounts, cleaning, sorting, health routines, and fixing what is broken. A good Moon for craft and for service.',
        'less' => 'Grand gestures and big leaps. It notices every flaw, so judge your work kindly.',
        'garden' => 'A barren sign, though good for cultivating and weeding. Some almanacs allow it for flowers and vines.',
        'fertility' => 'barren',
        'body' => 'bowels and digestion',
    ],
    6 => [
        'nature' => 'Cardinal air, ruled by Venus. Gracious, fair-minded, and social.',
        'favors' => 'Partnerships, agreements, beauty, art, hosting, and making peace. A traditional choice for weddings, contracts, and anything that needs two people to see eye to eye.',
        'less' => 'Decisions made alone. It weighs every side and can stall.',
        'garden' => 'Semi-fruitful. The almanacs favor it for flowers, vines, and plants grown for their scent or beauty, and for root crops with a good pulp.',
        'fertility' => 'semi-fruitful',
        'body' => 'kidneys and lower back',
    ],
    7 => [
        'nature' => 'Fixed water, ruled by Mars. Deep, private, and intense. The Moon is in her fall here, so feelings run strong and hidden.',
        'favors' => 'Research, investigation, getting to the bottom of things, clearing out what is finished, and honest talks about money that is shared. Strong for any work that needs persistence.',
        'less' => 'Light, casual dealings. Trust comes slowly, and grudges keep.',
        'garden' => 'Fruitful, second only to Cancer in the almanacs. Good for sowing and planting, especially vines and hardy crops, and for transplanting.',
        'fertility' => 'fruitful',
        'body' => 'reproductive organs',
    ],
    8 => [
        'nature' => 'Mutable fire, ruled by Jupiter. Hopeful, frank, and eager for room.',
        'favors' => 'Travel, study, teaching, publishing, legal matters, and anything that widens the view. Good for planning the big picture and for frank, cheerful talks.',
        'less' => 'Fine print. Promises come easily now; check what you can keep.',
        'garden' => 'A barren sign. Almanacs use it for clearing, harvesting, and gathering, and a few allow onions and hay.',
        'fertility' => 'barren',
        'body' => 'hips and thighs',
    ],
    9 => [
        'nature' => 'Cardinal earth, ruled by Saturn. The Moon is in her detriment here: reserved, dutiful, and ambitious.',
        'favors' => 'Structure and responsibility: planning, budgets, career moves, meeting with people in charge, and work that builds a reputation over time.',
        'less' => 'Comfort and play. Feelings are kept on a short leash, and others may find you cool.',
        'garden' => 'A productive earth sign. The almanacs recommend it for root crops, potatoes, and bulbs, and for anything you want to keep well in storage.',
        'fertility' => 'productive',
        'body' => 'knees, bones, and skin',
    ],
    10 => [
        'nature' => 'Fixed air, ruled by Saturn in the old scheme. Detached, inventive, and friendly to groups.',
        'favors' => 'Friends, groups, causes, new ideas, and technology. Good for brainstorming, organizing a community, and trying a new way of doing an old thing.',
        'less' => 'Intimacy and emotional repair. It prefers ideas to feelings.',
        'garden' => 'A barren sign. Almanacs use it for cultivating, weeding, and killing pests.',
        'fertility' => 'barren',
        'body' => 'calves and ankles',
    ],
    11 => [
        'nature' => 'Mutable water, ruled by Jupiter. Dreamy, compassionate, and open to everything.',
        'favors' => 'Rest, prayer, music, art, charity, and quiet time near water. Good for forgiveness and for the kind of insight that comes when you stop pushing.',
        'less' => 'Sharp business and anything that needs clear edges. It is easy to be vague or to be fooled.',
        'garden' => 'Fruitful. The almanacs rank it with Cancer and Scorpio for planting, and favor it especially for root growth and for anything that needs moisture.',
        'fertility' => 'fruitful',
        'body' => 'feet',
    ],
];
