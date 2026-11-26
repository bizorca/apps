<?php
/**
 * I Ching: cast a hexagram. No account and no session needed.
 *
 * The form is a GET, so casting never starts a session. With ?cast=1 the six
 * lines are drawn here with random_int (as_ic_cast) and the visitor is
 * redirected to iching-reading.php with the values in the URL; &new=1 tells
 * that page to play the toss animation once.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/iching-pages.php';

$method = as_ic_method((string) ($_GET['m'] ?? 'coins'));
$question = as_ic_clean_text((string) ($_GET['q'] ?? ''), AS_IC_QUESTION_MAX);

if (isset($_GET['cast'])) {
    $cast = as_ic_cast($method);
    header('Location: ' . as_ic_reading_url($cast['values'], $method, $question, ['new' => 1]), true, 303);
    exit;
}

$today = new DateTimeImmutable('now', new DateTimeZone(AS_IC_DAILY_TZ));
$daily = as_ic_hexagram(as_ic_daily($today));
$trig = as_ic_trigrams();

$pageTitle = 'I Ching';
require AS_ROOT . '/templates/header.php';
echo as_ic_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">I Ching</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Cast a hexagram</h1>
        <p class="text-gray-600 max-w-xl mx-auto">The Book of Changes answers in six lines, built from the bottom up. Hold a question in mind, or simply the day ahead, and cast.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <form method="GET" action="<?= h(url('/iching.php')) ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="cast" value="1">

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_IC_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. How should I approach this conversation with my sister?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">The I Ching speaks to situations, so "how" and "what" questions work better than yes-or-no ones. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">How to cast</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach (['coins' => ['Three coins', 'The common modern method. Three coins per line, six times; heads count 3 and tails 2.'],
                                'yarrow' => ['Yarrow stalks', 'The oldest method, with its own odds: Changing yang lines come up three times as often as changing yin lines.']] as $key => [$name, $blurb]): ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="m" value="<?= $key ?>" class="sr-only" <?= $key === $method ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($name) ?><?= $key === 'coins' ? ' <span class="text-xs font-normal text-gray-500">(default)</span>' : '' ?></span>
                    <span class="text-sm text-gray-600 mt-1"><?= h($blurb) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Cast</button>
        <p class="text-xs text-gray-500 mt-3 text-center">Each toss is drawn on our server with a cryptographic random number generator.</p>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Casting is free and needs no account.</strong> Create a free account to save casts with a note and see which hexagrams keep turning up.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/iching-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved casts and patterns &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/iching.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/iching.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <!-- Today's hexagram -->
    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="daily-h">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Today's hexagram &middot; <?= h($today->format('F j, Y')) ?></p>
        <div class="flex flex-col sm:flex-row gap-6 items-center sm:items-start mt-3">
            <div class="flex-shrink-0 text-center">
                <?= as_ic_svg($daily['lines'], [], 110, $daily['number'] . ', ' . $daily['name']) ?>
            </div>
            <div class="min-w-0">
                <h2 id="daily-h" class="text-2xl font-bold text-gray-900">
                    <span class="ic-glyph text-brand-700" aria-hidden="true"><?= $daily['char'] ?></span>
                    <?= (int) $daily['number'] ?>. <?= h($daily['name']) ?>
                </h2>
                <p class="text-sm text-gray-500 mt-1"><?= h($daily['pinyin']) ?> &middot; <span lang="zh-Hant"><?= h($daily['chinese']) ?></span> &middot; <?= h($trig[$daily['upper']]['image']) ?> over <?= h($trig[$daily['lower']]['image']) ?></p>
                <p class="text-gray-700 leading-relaxed mt-3"><?= h($daily['judgment']) ?></p>
                <a href="<?= h(url('/iching-hexagram.php') . '?n=' . (int) $daily['number']) ?>" class="inline-block mt-3 text-sm text-brand-600 hover:text-brand-700 font-medium">Read the full hexagram &rarr;</a>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-5">A modern convenience, not a traditional practice: Everyone sees the same hexagram all day (Central time), picked by the date alone, so there is something to reflect on without casting.</p>
    </section>

    <p class="text-center mt-8">
        <a href="<?= h(url('/iching-hexagrams.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 64 hexagrams &rarr;</a>
    </p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
