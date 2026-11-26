<?php
require __DIR__ . '/_bootstrap.php';

$pageTitle = 'Features';
$fullWidth = true;
require AS_ROOT . '/templates/header.php';
?>

<!-- Hero -->
<div class="bg-gradient-to-br from-brand-600 to-brand-800 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl sm:text-5xl font-extrabold text-white tracking-tight">Features</h1>
        <p class="mt-4 text-xl text-brand-100 max-w-2xl mx-auto">Ancient wisdom meets modern technology. Explore everything included in your astrology experience.</p>
    </div>
</div>

<div class="bg-gray-50 py-16">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Free Features -->
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Free for Everyone</h2>
            <p class="text-gray-500 mb-8">No account required to get started. Create your profile in seconds.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3">&#x1F400;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Zodiac Animal Profile</h3>
                    <p class="text-sm text-gray-600">Discover your Chinese zodiac animal based on your birth year. Learn your animal's personality traits, strengths, challenges, and natural tendencies rooted in thousands of years of tradition.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3">&#x1F525;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Five Element Analysis</h3>
                    <p class="text-sm text-gray-600">Your birth year also reveals your dominant element &mdash; Wood, Fire, Earth, Metal, or Water. Each element shapes your personality, health tendencies, and life path in unique ways.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3">&#x2728;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Basic Reading</h3>
                    <p class="text-sm text-gray-600">Get a personalized reading that combines your zodiac animal, element, and yin/yang energy into an insightful overview of your astrological profile.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3">&#x2764;&#xFE0F;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Compatibility Checker</h3>
                    <p class="text-sm text-gray-600">Enter a partner's birth year to discover your zodiac compatibility. Based on the San He (triple harmony) and Liu He (six pairs) systems used for centuries in Chinese astrology.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Star Seed Lineage Quiz</h3>
                    <p class="text-sm text-gray-600">12 questions that identify which of 10 stellar lineages resonates most with your soul's nature &mdash; Pleiadian, Sirian, Arcturian, Andromedan, Lyran, and more. Includes a full resonance profile across all 10 types and an AI-generated reading of your specific lineage combination.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600" style="font-family:'Apple Symbols','Segoe UI Symbol','Noto Sans Symbols 2','DejaVu Sans',sans-serif">&#9737;&#xFE0E;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/birth-chart.php') ?>" class="hover:text-brand-700">Western Birth Chart</a></h3>
                    <p class="text-sm text-gray-600">A full natal chart from your birth date, time, and place: the wheel, your Sun, Moon, and Rising, each planet's sign and house, the aspects, and your element and modality balance. No birth time? You still get every planet's sign and a note on the Moon. No account needed.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600" style="font-family:'Apple Symbols','Segoe UI Symbol','Noto Sans Symbols 2','DejaVu Sans',sans-serif">&#9790;&#xFE0E;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/horoscopes.php') ?>" class="hover:text-brand-700">Horoscopes and Personal Forecasts</a></h3>
                    <p class="text-sm text-gray-600">Daily, weekly, and monthly horoscopes for every sun sign, plus a personal forecast read against your own chart. Both are free with no account. A free account saves your charts, keeps a daily mood journal, and shows your patterns over time.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/tarot.php') ?>" class="hover:text-brand-700">Tarot Readings</a></h3>
                    <p class="text-sm text-gray-600">Draw one, three, or five cards from the full 78-card Rider-Waite-Smith deck, with an optional question and reversed cards. Every card has its traditional meaning, upright and reversed, from A. E. Waite's 1910 guide. Drawing needs no account; a free account saves your readings and shows which cards, suits, and themes keep turning up.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600 font-bold" style="font-family:Georgia,'Times New Roman',serif">11/2</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/numerology.php') ?>" class="hover:text-brand-700">Numerology</a></h3>
                    <p class="text-sm text-gray-600">Pythagorean numerology from your birth date and full birth name: Life Path, Birthday, Expression, Soul Urge, Personality, and Maturity, with master numbers, karmic debts and lessons, your Hidden Passion, and the four Pinnacles and Challenges of your life. Every number shows its math. Today's Personal Year, Month, and Day too. No account needed; a free account saves profiles for you and the people you care about.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600" style="font-family:'Apple Symbols','Segoe UI Symbol','Noto Sans Symbols 2','DejaVu Sans',sans-serif">&#x2660;&#xFE0E;&#x2665;&#xFE0E;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/cardology.php') ?>" class="hover:text-brand-700">Cardology</a></h3>
                    <p class="text-sm text-gray-600">Olney Richmond's 1893 system of playing-card astrology: your birth card, ruling and karma cards, your Life Spread, and this year's cards, with the seven 52-day periods of your year dated and the current one marked. Plus today's card and a reference page for every card in the deck. No account needed; a free account saves profiles and puts your current card on your dashboard.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600" style="font-family:'Apple Symbols','Segoe UI Symbol','Noto Sans Symbols 2','DejaVu Sans',sans-serif">&#x4DC0;&#xFE0E;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/iching.php') ?>" class="hover:text-brand-700">I Ching</a></h3>
                    <p class="text-sm text-gray-600">Cast a hexagram with three coins or yarrow stalks and watch it build from the bottom line up. Every reading has its Judgment, Image, and changing lines, faithful to James Legge's 1882 translation, plus a clear note on which text to read first. Casting needs no account; a free account saves your casts and questions and shows which hexagrams keep returning.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600" style="font-family:'Apple Symbols','Segoe UI Symbol','Noto Sans Symbols 2','DejaVu Sans',sans-serif">&#x2721;&#xFE0E;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/geometry.php') ?>" class="hover:text-brand-700">Sacred Geometry</a></h3>
                    <p class="text-sm text-gray-600">The five Platonic solids sized by your chart's elements, a compass-and-straightedge drawing meditation with a breath pacer, and a personal mandala drawn from your birth chart that you can download as SVG or PNG. Real history, with the modern ideas labeled as modern.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/compatibility.php') ?>" class="hover:text-brand-700">Compatibility</a></h3>
                    <p class="text-sm text-gray-600">Two birth charts on one wheel: the aspects between you, read in both directions and sorted into harmony and friction, where each person&rsquo;s planets land in the other&rsquo;s houses, and the composite chart of the relationship itself. No score out of 100, just plain words drawn from the charts.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/vedic.php') ?>" class="hover:text-brand-700">Vedic Astrology</a></h3>
                    <p class="text-sm text-gray-600">Your Jyotish chart in the sidereal zodiac with the Lahiri ayanamsa: North and South Indian charts, the Navamsa, all nine grahas with their nakshatras, and your Vimshottari dasha timeline with the current period marked. Checked against the Swiss Ephemeris and published charts.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/moon.php') ?>" class="hover:text-brand-700">Moon Calendar and Planetary Hours</a></h3>
                    <p class="text-sm text-gray-600">A month of Moon phases timed to the minute, Moon signs, void-of-course periods, and eclipses, plus the twelve unequal planetary hours of the day and night for your own sunrise and sunset. A free account keeps a home place and a Moon journal that shows your mood by phase.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/lenormand.php') ?>" class="hover:text-brand-700">Lenormand</a></h3>
                    <p class="text-sm text-gray-600">The 36-card Petit Lenormand with new painted art, read in pairs the traditional way: three- and five-card lines, the nine-card box, and the full Grand Tableau with houses, near and far cards, and knighting.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/runes.php') ?>" class="hover:text-brand-700">Runes</a></h3>
                    <p class="text-sm text-gray-600">Cast the 24 runes of the Elder Futhark: one rune, the three Norns, or a five-rune cross. Meanings are built from the three medieval rune poems, with fresh translations, and the page says plainly what is ancient and what is modern.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-gray-200">
                    <div class="text-3xl mb-3 text-brand-600">&#x2726;</div>
                    <h3 class="font-bold text-gray-900 mb-2"><a href="<?= url('/geomancy.php') ?>" class="hover:text-brand-700">Geomancy</a></h3>
                    <p class="text-sm text-gray-600">The medieval European art of sixteen figures. Cast at random or mark the sand yourself, then read the shield chart, the twelve houses, and the Judge&rsquo;s answer to your question, following Agrippa.</p>
                </div>
            </div>
        </div>

        <!-- Premium Features -->
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Premium</h2>
            <p class="text-gray-500 mb-8">The complete astrology experience with ongoing personalized insights. <a href="<?= url('/pricing.php') ?>" class="text-brand-600 hover:text-brand-700 font-medium">$8/month</a>, cancel anytime.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl p-6 border-2 border-brand-200 shadow-sm">
                    <div class="text-3xl mb-3">&#x1F4DC;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Full Enhanced Reading</h3>
                    <p class="text-sm text-gray-600">A comprehensive, multi-section reading covering your personality, element analysis, TCM health insights, relationship patterns, career guidance, and life path. Generated using Chinese zodiac and Traditional Chinese Medicine principles.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border-2 border-brand-200 shadow-sm">
                    <div class="text-3xl mb-3">&#x1F319;</div>
                    <h3 class="font-bold text-gray-900 mb-2">Weekly Personalized Forecasts</h3>
                    <p class="text-sm text-gray-600">Every week, receive a new forecast tailored to your zodiac animal — Chinese and Western — with Star Seed resonance woven in if you've taken the quiz. Covers energy, relationships, health, and key days for the week ahead.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border-2 border-brand-200 shadow-sm">
                    <div class="text-3xl mb-3">&#x1F9D8;</div>
                    <h3 class="font-bold text-gray-900 mb-2">All 5 Guided Meditations</h3>
                    <p class="text-sm text-gray-600">Five element-specific guided meditations grounded in TCM organ health. Free users get their birth element meditation; Premium unlocks all five for a complete practice across Wood, Fire, Earth, Metal, and Water.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border-2 border-brand-200 shadow-sm">
                    <div class="text-3xl mb-3">&#x1F33F;</div>
                    <h3 class="font-bold text-gray-900 mb-2">TCM Health & Wellness</h3>
                    <p class="text-sm text-gray-600">Your reading includes Traditional Chinese Medicine insights: organ associations, dietary recommendations, seasonal wellness guidance, and body clock awareness based on your element.</p>
                </div>
            </div>
        </div>

        <!-- How It Works -->
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 text-center">How It Works</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 bg-brand-100 text-brand-700 rounded-full text-lg font-bold mb-4">1</div>
                    <h3 class="font-bold text-gray-900 mb-2">Enter Your Birth Year</h3>
                    <p class="text-sm text-gray-500">We calculate your zodiac animal, dominant element, and yin/yang energy using traditional Chinese astrology methods.</p>
                </div>
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 bg-brand-100 text-brand-700 rounded-full text-lg font-bold mb-4">2</div>
                    <h3 class="font-bold text-gray-900 mb-2">Get Your Reading</h3>
                    <p class="text-sm text-gray-500">We generate a personalized reading combining zodiac wisdom with TCM health principles, tailored to your unique profile.</p>
                </div>
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 bg-brand-100 text-brand-700 rounded-full text-lg font-bold mb-4">3</div>
                    <h3 class="font-bold text-gray-900 mb-2">Stay Connected</h3>
                    <p class="text-sm text-gray-500">Premium members receive weekly forecasts, guided meditations, and ongoing wellness insights aligned with the Chinese calendar.</p>
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="text-center bg-white rounded-2xl p-10 border border-gray-200 shadow-sm">
            <h2 class="text-2xl font-bold text-gray-900 mb-3">Ready to Discover Your Path?</h2>
            <p class="text-gray-500 mb-6">Enter your birth year and receive your zodiac profile instantly. No account required.</p>
            <a href="<?= url('/') ?>" class="inline-block bg-brand-600 text-white px-8 py-3 rounded-xl font-semibold hover:bg-brand-700 transition">Get Started Free</a>
        </div>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
