<?php
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/astrology.php';

if (isLoggedIn()) {
    header('Location: ' . url('/dashboard.php'));
    exit;
}

$yearInfo = getCurrentYearInfo();
$animals = getAllAnimals();
$elements = getAllElements();

$pageTitle = 'Astrology, Tarot, and More';
$fullWidth = true;
require AS_ROOT . '/templates/header.php';
?>

<!-- Chooser -->
<section class="bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 text-white pt-16 pb-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl sm:text-5xl font-bold mb-4 leading-tight">Choose your way in</h1>
        <p class="text-lg text-brand-100 max-w-2xl mx-auto">Western, Vedic, and Chinese astrology, compatibility, the Moon, tarot, Lenormand, a money oracle, runes, numerology, cardology, the I Ching, geomancy, sacred geometry, guided meditations, and sound healing. Everything here is free and needs no account. Create a free account only if you want to save readings and see your patterns over time.</p>
    </div>
</section>
<section class="bg-gray-50 py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="<?= url('/birth-chart.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Western astrology</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Birth Chart <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Your full chart from your birth date, time, and place: planets, houses, aspects, and what each one means.</p>
            </a>
            <a href="<?= url('/horoscopes.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Western astrology</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Horoscopes <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Daily, weekly, and monthly forecasts for your sun sign, or personal ones from your whole chart.</p>
            </a>
            <a href="<?= url('/compatibility.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Western astrology</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Compatibility <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Two birth charts side by side: where you click, where you clash, and the chart of the relationship itself.</p>
            </a>
            <a href="<?= url('/vedic.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Indian astrology</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Vedic Astrology <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Your Jyotish chart in the sidereal zodiac: North and South Indian charts, your birth nakshatra, and your dasha timeline.</p>
            </a>
            <a href="<?= url('/moon.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Sky calendar</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Moon &amp; Planetary Hours <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Today's phase and sign, exact New and Full Moon times, void-of-course periods, eclipses, and the planetary hours for your sunrise.</p>
            </a>
            <a href="<?= url('/tarot.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Cards</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Tarot <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Draw one, three, or five cards from a painted 78-card deck, with the traditional meanings.</p>
            </a>
            <a href="<?= url('/lenormand.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Cards</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Lenormand <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Draw from the 36-card Petit Lenormand, read in pairs, up to the full Grand Tableau.</p>
            </a>
            <a href="<?= url('/oracle.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Cards</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Financial Oracle <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Draw a watercolor card about money and feelings, from Jassen Bowman's Financial Reflections deck.</p>
            </a>
            <a href="#ba-zi" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Chinese astrology</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Ba Zi <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">The Four Pillars of your birth: your zodiac animal, your elements, and your Day Master.</p>
            </a>
            <a href="<?= url('/numerology.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Numbers</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Numerology <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Your Life Path, Expression, and Soul Urge numbers, and the cycle you're in this year.</p>
            </a>
            <a href="<?= url('/cardology.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Cards</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Cardology <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Your birth card in an ordinary deck of playing cards, and the 52-day periods of your year.</p>
            </a>
            <a href="<?= url('/iching.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Chinese oracle</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">I Ching <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Ask a question, cast six lines, and read the answer in the 3,000-year-old Book of Changes.</p>
            </a>
            <a href="<?= url('/runes.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Norse oracle</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Runes <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Cast the Elder Futhark: one rune, the three Norns, or a five-rune cross, read through the medieval rune poems.</p>
            </a>
            <a href="<?= url('/geomancy.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">European oracle</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Geomancy <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Ask a question, mark the sand, and let the Judge answer: the old European art of sixteen figures.</p>
            </a>
            <a href="<?= url('/geometry.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Shape and pattern</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Sacred Geometry <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Your chart as Platonic solids and a personal mandala, plus slow drawing meditations.</p>
            </a>
            <a href="<?= url('/meditations.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Listen</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Guided Meditations <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Short spoken meditations for settling, sleep, grounding, money worries, and the New and Full Moon.</p>
            </a>
            <a href="<?= url('/sound.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Listen</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Sound Healing <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Singing bowls, drones, gentle beats, rain, and ocean, made live in your browser, with programs for sleep, calm, focus, and more.</p>
            </a>
            <a href="<?= url('/starseed-quiz.php') ?>" class="group block bg-white rounded-xl border border-gray-200 p-5 hover:border-brand-400 hover:shadow-md transition">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Quiz</p>
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-brand-700 mb-1">Star Seed Quiz <span aria-hidden="true">&rarr;</span></h3>
                <p class="text-sm text-gray-600 leading-relaxed">Twelve questions about where your soul feels at home, with a reading for your lineage.</p>
            </a>
        </div>
        <p class="text-center text-sm text-gray-500 mt-6">For reflection, not prediction.</p>
    </div>
</section>

<!-- Ba Zi -->
<section id="ba-zi" class="bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 text-white py-16 scroll-mt-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <p class="text-brand-200 text-sm font-medium uppercase tracking-widest mb-4"><?= h($yearInfo['year']) ?> &middot; Year of the <?= h($yearInfo['animal']) ?> &middot; <?= h($yearInfo['element']) ?> <?= h($yearInfo['yin_yang']) ?></p>
        <h2 class="text-3xl sm:text-4xl font-bold mb-6 leading-tight">Ba Zi: Your Chinese Zodiac Path</h2>
        <p class="text-xl text-brand-100 mb-10 max-w-2xl mx-auto">Unlock ancient wisdom rooted in Traditional Chinese Medicine. Enter your birth details for a personalized Ba Zi (Four Pillars) astrology profile.</p>

        <!-- Birth Year Form -->
        <form action="<?= url('/profile.php') ?>" method="POST" class="max-w-lg mx-auto bg-white/10 backdrop-blur rounded-2xl p-6 sm:p-8 border border-white/20">
            <?= csrfField() ?>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div class="col-span-2">
                    <label for="birth_year" class="block text-sm font-medium text-brand-100 mb-1 text-left">Birth Year *</label>
                    <input type="number" name="birth_year" id="birth_year" required min="1920" max="<?= date('Y') ?>" placeholder="e.g. 1990"
                           class="w-full rounded-lg bg-white/20 border-white/30 text-white placeholder-brand-200 px-4 py-3 border focus:ring-2 focus:ring-white/50 focus:border-transparent">
                </div>
                <div>
                    <label for="birth_month" class="block text-sm font-medium text-brand-100 mb-1 text-left">Month</label>
                    <select name="birth_month" id="birth_month" class="w-full rounded-lg bg-white/20 border-white/30 text-white px-4 py-3 border focus:ring-2 focus:ring-white/50">
                        <option value="">Optional</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>"><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label for="birth_day" class="block text-sm font-medium text-brand-100 mb-1 text-left">Day</label>
                    <select name="birth_day" id="birth_day" class="w-full rounded-lg bg-white/20 border-white/30 text-white px-4 py-3 border focus:ring-2 focus:ring-white/50">
                        <option value="">Optional</option>
                        <?php for ($d = 1; $d <= 31; $d++): ?>
                        <option value="<?= $d ?>"><?= $d ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="mb-6">
                <label for="birth_hour" class="block text-sm font-medium text-brand-100 mb-1 text-left">Birth Hour</label>
                <select name="birth_hour" id="birth_hour" class="w-full rounded-lg bg-white/20 border-white/30 text-white px-4 py-3 border focus:ring-2 focus:ring-white/50">
                    <option value="">Optional</option>
                    <option value="0">11pm - 1am (Rat hour)</option>
                    <option value="2">1am - 3am (Ox hour)</option>
                    <option value="4">3am - 5am (Tiger hour)</option>
                    <option value="6">5am - 7am (Rabbit hour)</option>
                    <option value="8">7am - 9am (Dragon hour)</option>
                    <option value="10">9am - 11am (Snake hour)</option>
                    <option value="12">11am - 1pm (Horse hour)</option>
                    <option value="14">1pm - 3pm (Goat hour)</option>
                    <option value="16">3pm - 5pm (Monkey hour)</option>
                    <option value="18">5pm - 7pm (Rooster hour)</option>
                    <option value="20">7pm - 9pm (Dog hour)</option>
                    <option value="22">9pm - 11pm (Pig hour)</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-white text-brand-800 py-3 rounded-lg font-bold text-lg hover:bg-brand-50 transition shadow-lg">
                Reveal Your Zodiac Profile
            </button>
            <p class="text-brand-200 text-xs mt-3">Free &middot; No account required &middot; More details = deeper reading</p>
        </form>
    </div>
</section>

<!-- The 12 Zodiac Animals -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 text-center mb-3">The 12 Chinese Zodiac Animals</h2>
        <p class="text-gray-600 text-center mb-12 max-w-2xl mx-auto">Each animal sign carries unique energies that shape personality, health, and destiny through a 12-year cycle.</p>
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-4">
            <?php foreach ($animals as $animal):
                $info = getAnimalInfo($animal);
                $emoji = getAnimalEmoji($animal);
            ?>
            <div class="text-center p-4 rounded-xl hover:bg-brand-50 transition group cursor-default">
                <div class="text-4xl mb-2"><?= $emoji ?></div>
                <div class="font-semibold text-gray-900 group-hover:text-brand-700"><?= h($animal) ?></div>
                <div class="text-xs text-gray-500"><?= h($info['chinese']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- The Five Elements -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 text-center mb-3">The Five Elements of TCM</h2>
        <p class="text-gray-600 text-center mb-12 max-w-2xl mx-auto">Traditional Chinese Medicine maps five elements to organ systems, emotions, and seasons &mdash; revealing your body's unique blueprint.</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-6">
            <?php foreach ($elements as $element):
                $tcm = getElementTCM($element);
                $css = getElementCSS($element);
            ?>
            <div class="<?= $css['bg'] ?> <?= $css['border'] ?> border rounded-xl p-6 text-center">
                <div class="text-2xl font-bold <?= $css['text'] ?> mb-1"><?= h($element) ?></div>
                <div class="text-sm <?= $css['accent'] ?> mb-3"><?= h($tcm['season']) ?></div>
                <div class="text-sm text-gray-600 space-y-1">
                    <p><span class="font-medium">Organs:</span> <?= h(implode(' / ', $tcm['organs'])) ?></p>
                    <p><span class="font-medium">Emotion:</span> <?= h($tcm['emotion_positive']) ?></p>
                    <p><span class="font-medium">Taste:</span> <?= h($tcm['taste']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl font-bold text-gray-900 mb-12">How a Ba Zi reading works</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div>
                <div class="w-12 h-12 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">1</div>
                <h3 class="font-semibold text-gray-900 mb-2">Enter Your Birth Year</h3>
                <p class="text-gray-600 text-sm">Share your birth details to calculate your zodiac animal, element, and yin/yang energy.</p>
            </div>
            <div>
                <div class="w-12 h-12 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">2</div>
                <h3 class="font-semibold text-gray-900 mb-2">Get Your Profile</h3>
                <p class="text-gray-600 text-sm">Receive an enhanced reading connecting your zodiac to TCM health, personality, and life path.</p>
            </div>
            <div>
                <div class="w-12 h-12 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">3</div>
                <h3 class="font-semibold text-gray-900 mb-2">Get Your Full Reading</h3>
                <p class="text-gray-600 text-sm">Create a free account for weekly forecasts, all 5 guided meditations, TCM health profile, and more &mdash; everything included, no subscription needed.</p>
            </div>
        </div>
    </div>
</section>

<?php require AS_ROOT . '/templates/footer.php'; ?>
