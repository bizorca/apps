<?php
/**
 * Runes: an introduction, the rune of the day, and the cast form. No account
 * and no session needed.
 *
 * The form is a GET, so casting never starts a session. With ?cast=1 the
 * runes are drawn here with random_int (as_rn_cast) and the visitor is
 * redirected to runes-reading.php with the cast in the URL; &new=1 tells that
 * page to play the casting animation once.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/runes-pages.php';

$spreads = as_rn_spreads();
$spread = as_rn_spread_key((string) ($_GET['s'] ?? 'norns'));
$question = as_rn_clean_text((string) ($_GET['q'] ?? ''), AS_RN_QUESTION_MAX);

if (isset($_GET['cast'])) {
    $cast = as_rn_cast($spread);
    header('Location: ' . as_rn_reading_url($cast, $question, ['new' => 1]), true, 303);
    exit;
}

$today = new DateTimeImmutable('now', new DateTimeZone(AS_RN_DAILY_TZ));
$daily = as_rn_rune(as_rn_daily($today));

$pageTitle = 'Runes';
require AS_ROOT . '/templates/header.php';
echo as_rn_defs();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Runes &middot; Elder Futhark</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Cast the runes</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Twenty-four staves, the oldest alphabet of the Germanic peoples, read through the medieval poems that kept their names alive. Hold a question in mind, or just the day ahead, and draw.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <form method="GET" action="<?= h(url('/runes.php')) ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="cast" value="1">

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_RN_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. What do I need to understand about this new job?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Open questions ("what," "how") get more out of the runes than yes-or-no ones. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">How many runes</legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php foreach ($spreads as $key => $sp): ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="s" value="<?= h($key) ?>" class="sr-only" <?= $key === $spread ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($sp['name']) ?></span>
                    <span class="text-xs text-gray-500"><?= (int) $sp['count'] ?> rune<?= $sp['count'] === 1 ? '' : 's' ?><?= $key === 'norns' ? ' &middot; default' : '' ?></span>
                    <span class="text-sm text-gray-600 mt-2"><?= h($sp['blurb']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Cast</button>
        <p class="text-xs text-gray-500 mt-3 text-center">The runes are drawn from a bag of 24 on our server with a cryptographic random number generator, and each one that can land upside down has an even chance of doing so.</p>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Casting is free and needs no account.</strong> Create a free account to save casts with a note and see which runes keep turning up.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/runes-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved casts and patterns &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/runes.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/runes.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <!-- Rune of the day -->
    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="daily-h">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Rune of the day &middot; <?= h($today->format('F j, Y')) ?></p>
        <div class="flex flex-col sm:flex-row gap-6 items-center sm:items-start mt-3">
            <div class="flex-shrink-0 w-24"><?= as_rn_tile($daily['number'], false, 96) ?></div>
            <div class="min-w-0">
                <h2 id="daily-h" class="text-2xl font-bold text-gray-900"><?= h($daily['name']) ?> <span class="text-base font-normal text-gray-500">&middot; <?= h($daily['gloss']) ?></span></h2>
                <div class="flex flex-wrap gap-1.5 mt-2"><?= as_rn_chips($daily['keywords']) ?></div>
                <p class="text-gray-700 leading-relaxed mt-3"><?= h($daily['upright']) ?></p>
                <p class="text-gray-600 italic mt-3"><?= h($daily['ask']) ?></p>
                <a href="<?= h(as_rn_rune_url($daily['number'])) ?>" class="inline-block mt-3 text-sm text-brand-600 hover:text-brand-700 font-medium">The poems and the full meaning &rarr;</a>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-5">A modern convenience, not a traditional practice: Everyone sees the same rune all day (Central time), upright, picked by the date alone.</p>
    </section>

    <!-- About -->
    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 text-gray-700 leading-relaxed space-y-4" aria-labelledby="about-h">
        <h2 id="about-h" class="text-xl font-bold text-gray-900">What is old here, and what is new</h2>
        <p>The <strong>Elder Futhark</strong> is the alphabet carved in Scandinavia and across Germanic Europe from about 150 to 800 CE, named for its first six letters (f, u, th, a, r, k). The full row of 24 is carved in order on the Kylver stone from Gotland, around 400 CE, and some gold pendants of the 500s split it into three groups of eight, which later Icelandic writers called <em>ættir</em> and named for Freyr, Hagal, and Tyr.</p>
        <p>The rune <strong>names</strong> were never written down in the Elder period. Scholars rebuild them from three medieval poems that give each rune a short verse: the <strong>Old English Rune Poem</strong>, the <strong>Old Norwegian Rune Rhyme</strong>, and the <strong>Old Icelandic Rune Poem</strong>. Those poems are memory aids for an alphabet, not fortune-telling manuals, and every rune page here quotes them in the original with our own translation.</p>
        <p>Using runes to <strong>divine</strong> is mostly modern. The Roman historian Tacitus (98 CE) describes Germanic people cutting a fruit-tree branch into slips, marking them with signs, scattering them on a white cloth, and reading three, but he never says the signs were runes, and the earliest certain runic inscriptions come about half a century after him. Today's meanings grew from 20th-century writers working from the names and the poems. Meridian's meanings do the same, and each rune page keeps what is attested apart from what is interpretation.</p>
        <p><strong>Merkstave</strong> is the modern word for a rune that lands upside down, read as its meaning blocked or turned. Nine runes (Gebo, Hagalaz, Naudiz, Isa, Jera, Eihwaz, Sowilo, Ingwaz, and Dagaz) look exactly the same turned around, so they can never be merkstave here.</p>
        <p><strong>There is no blank rune.</strong> Many boxed rune sets include a 25th, blank stone, often called "Odin's rune." It comes from a 1982 bestseller, not from any old source, and Meridian leaves it out.</p>
    </section>

    <p class="text-center mt-8 space-x-6">
        <a href="<?= h(url('/runes-list.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">All 24 runes &rarr;</a>
        <?php if (isLoggedIn()): ?><a href="<?= h(url('/runes-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your rune history &rarr;</a><?php endif; ?>
    </p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
