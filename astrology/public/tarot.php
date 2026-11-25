<?php
/**
 * Tarot: draw a reading. No account and no session needed.
 *
 * The form is a GET, so drawing never starts a session (the app's lazy-session
 * rule). With ?draw=1 the deck is shuffled here and the visitor is redirected
 * to tarot-reading.php with the cards in the URL, which can be bookmarked or
 * shared.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/tarot.php';

$spreads = as_tarot_spreads();

$spread = (string) ($_GET['s'] ?? 'three');
if (!isset($spreads[$spread])) $spread = 'three';
$question = as_tarot_clean_text((string) ($_GET['q'] ?? ''), AS_TAROT_QUESTION_MAX);
$reversedOn = ($_GET['reversed'] ?? '1') !== '0';

if (isset($_GET['draw'])) {
    $cards = as_tarot_draw($spread, $reversedOn);
    header('Location: ' . as_tarot_reading_url($spread, $cards, $question), true, 303);
    exit;
}

$pageTitle = 'Tarot';
require AS_ROOT . '/templates/header.php';
echo as_tarot_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Tarot</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Draw a reading</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Hold a question in mind, or just your day, and draw from the full 78-card Rider-Waite-Smith deck.</p>
        <p class="text-sm text-gray-500 mt-2 italic">Tarot is for reflection, not prediction.</p>
    </div>

    <div class="flex justify-center gap-3 mb-8" aria-hidden="true">
        <div class="w-16 sm:w-20 -rotate-6 translate-y-1"><?= as_tarot_back() ?></div>
        <div class="w-16 sm:w-20"><?= as_tarot_back() ?></div>
        <div class="w-16 sm:w-20 rotate-6 translate-y-1"><?= as_tarot_back() ?></div>
    </div>

    <form method="GET" action="<?= h(url('/tarot.php')) ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="draw" value="1">

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">How many cards?</legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php foreach ($spreads as $key => $sp): ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="s" value="<?= h($key) ?>" class="sr-only peer" <?= $key === $spread ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($sp['name']) ?></span>
                    <span class="text-xs text-gray-500 mt-1"><?= h(implode(', ', array_column($sp['positions'], 'label'))) ?></span>
                    <span class="text-sm text-gray-600 mt-2"><?= h($sp['blurb']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_TAROT_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. What do I need to understand about this new job?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Open questions ("what," "how") tend to work better than yes-or-no ones. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <div class="mb-6">
            <input type="hidden" name="reversed" value="0">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="reversed" value="1" <?= $reversedOn ? 'checked' : '' ?> class="mt-1 h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                <span>
                    <span class="text-sm font-semibold text-gray-900">Include reversed cards</span>
                    <span class="block text-sm text-gray-500">Each card has an even chance of landing upside down, which shifts its meaning. Turn this off to read every card upright.</span>
                </span>
            </label>
        </div>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Shuffle and draw</button>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Drawing is free and needs no account.</strong> Create a free account to save readings and see your patterns over time.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/tarot-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved readings and trends &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/tarot.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/tarot.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <p class="text-center mt-8">
        <a href="<?= h(url('/tarot-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 78 cards and their meanings &rarr;</a>
    </p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
