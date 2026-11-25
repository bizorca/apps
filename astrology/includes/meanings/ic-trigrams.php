<?php
// I Ching: the eight trigrams (bagua). 'lines' runs bottom to top, 1 = yang.
// 'direction' is the Later Heaven (King Wen) arrangement from the Shuo Gua
// (Discussion of the Trigrams), the one used with the received text;
// 'direction_early' is the Earlier Heaven (Fu Xi) arrangement.
// 'char' is the Unicode trigram symbol (U+2630 to U+2637).
// See docs/ICHING.md.
return [
    'qian' => [
        'key' => 'qian', 'name' => 'The Creative', 'pinyin' => 'Qián', 'chinese' => '乾', 'char' => '☰',
        'lines' => '111', 'image' => 'Heaven', 'attribute' => 'Strong', 'family' => 'Father',
        'direction' => 'Northwest', 'direction_early' => 'South',
        'summary' => 'Pure yang: steady, tireless strength that initiates and leads.',
    ],
    'kun' => [
        'key' => 'kun', 'name' => 'The Receptive', 'pinyin' => 'Kūn', 'chinese' => '坤', 'char' => '☷',
        'lines' => '000', 'image' => 'Earth', 'attribute' => 'Yielding', 'family' => 'Mother',
        'direction' => 'Southwest', 'direction_early' => 'North',
        'summary' => 'Pure yin: open, devoted support that receives and brings things to completion.',
    ],
    'zhen' => [
        'key' => 'zhen', 'name' => 'The Arousing', 'pinyin' => 'Zhèn', 'chinese' => '震', 'char' => '☳',
        'lines' => '100', 'image' => 'Thunder', 'attribute' => 'Movement', 'family' => 'Eldest son',
        'direction' => 'East', 'direction_early' => 'Northeast',
        'summary' => 'A yang line pushing up beneath two yin lines: the first stirring, shock, and new action.',
    ],
    'kan' => [
        'key' => 'kan', 'name' => 'The Abysmal', 'pinyin' => 'Kǎn', 'chinese' => '坎', 'char' => '☵',
        'lines' => '010', 'image' => 'Water', 'attribute' => 'Dangerous', 'family' => 'Middle son',
        'direction' => 'North', 'direction_early' => 'West',
        'summary' => 'A yang line held between two yin lines: flowing water, risk, and the courage to keep going.',
    ],
    'gen' => [
        'key' => 'gen', 'name' => 'Keeping Still', 'pinyin' => 'Gèn', 'chinese' => '艮', 'char' => '☶',
        'lines' => '001', 'image' => 'Mountain', 'attribute' => 'Resting', 'family' => 'Youngest son',
        'direction' => 'Northeast', 'direction_early' => 'Northwest',
        'summary' => 'A yang line resting on two yin lines: stillness, boundaries, and knowing when to stop.',
    ],
    'xun' => [
        'key' => 'xun', 'name' => 'The Gentle', 'pinyin' => 'Xùn', 'chinese' => '巽', 'char' => '☴',
        'lines' => '011', 'image' => 'Wind', 'attribute' => 'Penetrating', 'family' => 'Eldest daughter',
        'direction' => 'Southeast', 'direction_early' => 'Southwest',
        'summary' => 'A yin line beneath two yang lines: wind and wood, gentle influence that works its way in.',
    ],
    'li' => [
        'key' => 'li', 'name' => 'The Clinging', 'pinyin' => 'Lí', 'chinese' => '離', 'char' => '☲',
        'lines' => '101', 'image' => 'Fire', 'attribute' => 'Light-giving', 'family' => 'Middle daughter',
        'direction' => 'South', 'direction_early' => 'East',
        'summary' => 'A yin line held between two yang lines: fire and light, clarity that depends on what it clings to.',
    ],
    'dui' => [
        'key' => 'dui', 'name' => 'The Joyous', 'pinyin' => 'Duì', 'chinese' => '兌', 'char' => '☱',
        'lines' => '110', 'image' => 'Lake', 'attribute' => 'Joyful', 'family' => 'Youngest daughter',
        'direction' => 'West', 'direction_early' => 'Southeast',
        'summary' => 'A yin line atop two yang lines: the open lake, pleasure, conversation, and shared delight.',
    ],
];
