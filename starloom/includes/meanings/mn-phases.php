<?php
// The eight phases of the Moon: what each traditionally suits. Written fresh
// from public-domain almanac lore (Llewellyn George's Moon Sign Book and
// planting guides before 1929, Old Farmer's Almanac-style traditions) and the
// electional rules in William Lilly's Christian Astrology (1647): an increasing
// Moon for growth and beginnings, a decreasing Moon for ending and clearing.
// See docs/SOURCES-moon.md.
return [
    'new' => [
        'short' => 'A clean start',
        'text' => 'The Moon is hidden near the Sun. In almanac lore this is the seed point of the month: a time to set intentions, start quietly, and plan rather than push. The light is about to grow, so whatever you begin now has the whole waxing half ahead of it.',
        'garden' => 'The almanacs begin planting crops that bear above ground from the New Moon on.',
    ],
    'waxing_crescent' => [
        'short' => 'Building',
        'text' => 'The first thin crescent appears after sunset. The tradition treats the growing light as growing strength: a good time to gather resources, take first steps, and show up for the plan you just made.',
        'garden' => 'First quarter: Plant leafy crops and annuals that bear their yield above ground.',
    ],
    'first_quarter' => [
        'short' => 'Push through',
        'text' => 'Half lit, the Moon stands square to the Sun. Things that started at the New Moon meet their first resistance. It is a time for decisions and effort, and old writers liked it for action that needs energy behind it.',
        'garden' => 'Second quarter begins: Plant crops that bear above ground and carry their seed inside the fruit, such as beans, tomatoes, and squash.',
    ],
    'waxing_gibbous' => [
        'short' => 'Refine',
        'text' => 'The Moon is nearly full and gaining. This is the stretch for refining, adjusting, and patiently finishing what you started. Results are close, so polish rather than restart.',
        'garden' => 'Second quarter: The almanacs still favor above-ground crops with seeds inside.',
    ],
    'full' => [
        'short' => 'Culmination',
        'text' => 'The Moon stands opposite the Sun, fully lit. Things come to a head, are seen clearly, and are celebrated or let go. Feelings run high, and the tradition calls it a time of harvest and of seeing what the month has grown.',
        'garden' => 'From the Full Moon on, the almanacs switch to root crops, bulbs, biennials, and perennials.',
    ],
    'waning_gibbous' => [
        'short' => 'Share',
        'text' => 'The light begins to shrink. The traditional mood is gratitude and sharing: teaching what you learned, giving back, and digesting what the Full Moon showed you.',
        'garden' => 'Third quarter: Plant root crops, bulbs, and perennials; also a good time to transplant.',
    ],
    'last_quarter' => [
        'short' => 'Release',
        'text' => 'Half lit again, now waning, the Moon is square to the Sun from the other side. It is a time for clearing out, cutting back, settling accounts, and deciding what not to carry into the next month.',
        'garden' => 'Fourth quarter begins: The almanacs set it aside for weeding, cultivating, pruning to slow growth, and harvesting for storage.',
    ],
    'waning_crescent' => [
        'short' => 'Rest',
        'text' => 'The last thin crescent rises before dawn. The old name for this stretch is the balsamic Moon. It suits rest, reflection, and closing loops before the next New Moon begins the cycle again.',
        'garden' => 'Fourth quarter: Weed, cultivate, and clear; not a time for sowing.',
    ],
];
