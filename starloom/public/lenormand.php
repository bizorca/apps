<?php
/**
 * Lenormand: draw a reading. No account and no session needed.
 *
 * The form is a GET, so drawing never starts a session. With ?draw=1 the deck
 * is shuffled here and the visitor is sent to lenormand-reading.php with the
 * cards in the URL, which can be bookmarked or shared.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/lenormand.php';

$spreads = as_ln_spreads();
$spread = (string) ($_GET['s'] ?? 'line3');
if (!isset($spreads[$spread])) $spread = 'line3';
$question = as_ln_clean_text((string) ($_GET['q'] ?? ''), AS_LN_QUESTION_MAX);
$sig = as_ln_sig($_GET['g'] ?? AS_LN_WOMAN);

if (isset($_GET['draw'])) {
    $cards = as_ln_draw($spread);
    header('Location: ' . as_ln_reading_url($spread, $cards, $question, $sig), true, 303);
    exit;
}

$pageTitle = 'Lenormand';
require AS_ROOT . '/templates/header.php';
echo as_ln_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Lenormand</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Draw a Lenormand reading</h1>
        <p class="text-gray-600 max-w-xl mx-auto">The Petit Lenormand is a 36-card deck of plain, everyday pictures: a rider, a house, a key. The cards are read together, two at a time, like words in a sentence.</p>
        <p class="text-sm text-gray-500 mt-2 italic">Lenormand is for reflection, not prediction.</p>
    </div>

    <div class="flex justify-center gap-3 mb-8" aria-hidden="true">
        <div class="w-16 sm:w-20 -rotate-6 translate-y-1"><?= as_ln_back() ?></div>
        <div class="w-16 sm:w-20"><?= as_ln_back() ?></div>
        <div class="w-16 sm:w-20 rotate-6 translate-y-1"><?= as_ln_back() ?></div>
    </div>

    <form method="GET" action="<?= h(url('/lenormand.php')) ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="draw" value="1">

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">Which spread?</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($spreads as $key => $sp): ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="s" value="<?= h($key) ?>" class="sr-only" <?= $key === $spread ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($sp['name']) ?> <span class="font-normal text-gray-500 text-sm">&middot; <?= (int) $sp['count'] ?> cards</span></span>
                    <span class="text-sm text-gray-600 mt-1"><?= h($sp['blurb']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-1">Who is the reading for? <span class="font-normal text-gray-500">(Grand Tableau)</span></legend>
            <p class="text-xs text-gray-500 mb-3">The Grand Tableau is read around a significator: the Man (28) or the Woman (29). Pick the one that stands for you. You can switch it on the reading.</p>
            <div class="flex flex-wrap gap-3">
                <?php foreach ([AS_LN_WOMAN => 'The Woman (29)', AS_LN_MAN => 'The Man (28)'] as $g => $label): ?>
                <label class="inline-flex items-center gap-2 cursor-pointer rounded-lg border-2 px-4 py-2 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 border-gray-200">
                    <input type="radio" name="g" value="<?= $g ?>" class="h-4 w-4 text-brand-600 focus:ring-brand-500" <?= $g === $sig ? 'checked' : '' ?>>
                    <span class="text-sm font-medium text-gray-800"><?= h($label) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_LN_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. What should I know about the move?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Lenormand is concrete, so concrete questions work well. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Shuffle and draw</button>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Drawing is free and needs no account.</strong> Create a free account to save readings, keep a journal, and see which cards keep turning up.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/lenormand-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved readings &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/lenormand.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/lenormand.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
        <h2 class="text-xl font-bold text-gray-900 mb-3">How Lenormand reads</h2>
        <ul class="space-y-2 text-gray-700 text-sm leading-relaxed list-disc pl-5">
            <li><strong>Cards read in pairs.</strong> The first card is the subject and the second describes it. Ship then Rider is a journey that comes quickly; Rider then Ship is news from far away.</li>
            <li><strong>No reversals.</strong> Every card is read upright. The cards beside it change its meaning instead.</li>
            <li><strong>Distance matters in the Grand Tableau.</strong> Cards near your significator are close to you in time or concern; far cards are further off.</li>
            <li><strong>The pictures are plain on purpose.</strong> A key means a solution, a mountain an obstacle, a fox someone looking out for themselves.</li>
        </ul>
        <p class="text-xs text-gray-500 mt-4">The deck began as J. K. Hechtel's parlour game <em>Das Spiel der Hoffnung</em> (The Game of Hope), published in Nuremberg around 1799, which already described laying out all 36 cards and reading them around the Man or the Woman. It was later sold under the name of the Paris fortune-teller Marie Anne Lenormand.</p>
    </section>

    <p class="text-center mt-8">
        <a href="<?= h(url('/lenormand-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 36 cards and their meanings &rarr;</a>
    </p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
