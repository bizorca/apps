<?php
/**
 * Financial Oracle: the card of the day and the draw form. No account and no
 * session needed.
 *
 * The form is a GET, so drawing never starts a session. With ?draw=1 the deck
 * is shuffled here and the visitor is sent to oracle-reading.php with the cards
 * in the URL and &new=1, which turns the cards over once.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/oracle.php';

$spreads = as_or_spreads();
$spread = (string) ($_GET['s'] ?? 'three');
if (!isset($spreads[$spread]) || !$spreads[$spread]['drawable']) $spread = 'three';
$question = as_or_clean_text((string) ($_GET['q'] ?? ''), AS_OR_QUESTION_MAX);

if (isset($_GET['draw'])) {
    header('Location: ' . as_or_reading_url($spread, as_or_draw($spread), $question, null, ['new' => 1]), true, 303);
    exit;
}

$deck = as_or_deck();
$today = as_or_today();
$dailyN = as_or_daily($today);
$daily = $deck[$dailyN];

$pageTitle = 'Financial Oracle';
require AS_ROOT . '/templates/header.php';
echo as_or_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Financial Oracle</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Draw a card about money</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Thirty-six watercolor cards (a lantern, a ledger, low tide, an ember), each with a short message about money and the feelings that come with it, and a question to write against.</p>
        <p class="text-sm text-gray-500 mt-2 italic">The cards are for reflection, not prediction.</p>
    </div>

    <!-- Card of the day -->
    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm mb-8" aria-labelledby="daily-h">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Card of the day &middot; <?= h($today->format('l, F j')) ?></p>
        <div class="flex flex-col sm:flex-row gap-6 mt-4">
            <a href="<?= h(as_or_day_url($today)) ?>" class="w-40 sm:w-44 flex-shrink-0 mx-auto sm:mx-0"><?= as_or_face($dailyN, false) ?></a>
            <div class="min-w-0">
                <h2 id="daily-h" class="text-2xl font-bold text-gray-900"><?= h($daily['name']) ?> <span class="text-base font-normal text-gray-500">&middot; No. <?= $dailyN ?></span></h2>
                <p class="or-serif italic or-navy mt-2">&ldquo;<?= h($daily['keep']) ?>&rdquo;</p>
                <p class="text-gray-700 leading-relaxed mt-3"><?= h($daily['message']) ?></p>
                <p class="text-gray-600 mt-3"><span class="font-semibold text-gray-800">Sit with this:</span> <?= h($daily['sit']) ?></p>
                <a href="<?= h(as_or_day_url($today)) ?>" class="inline-block mt-4 text-sm text-brand-600 hover:text-brand-700 font-medium">Open today's card, write, and save it &rarr;</a>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-4">Everyone gets the same card today. It changes at midnight Central time.</p>
    </section>

    <div class="flex justify-center gap-3 mb-8" aria-hidden="true">
        <div class="w-16 sm:w-20 -rotate-6 translate-y-1"><?= as_or_back() ?></div>
        <div class="w-16 sm:w-20"><?= as_or_back() ?></div>
        <div class="w-16 sm:w-20 rotate-6 translate-y-1"><?= as_or_back() ?></div>
    </div>

    <form method="GET" action="<?= h(url('/oracle.php')) ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="draw" value="1">

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">How many cards?</legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php foreach ($spreads as $key => $sp): if (!$sp['drawable']) continue; ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="s" value="<?= h($key) ?>" class="sr-only" <?= $key === $spread ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($sp['name']) ?> <span class="font-normal text-gray-500 text-sm">&middot; <?= (int) $sp['count'] ?></span></span>
                    <span class="text-sm text-gray-600 mt-1"><?= h($sp['blurb']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_OR_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. What am I avoiding with money right now?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Questions about you work better than questions about the market. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Shuffle and draw</button>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Drawing is free and needs no account.</strong> Create a free account to save readings, keep a journal, and see which cards keep finding you.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/oracle-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved readings &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/oracle.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/oracle.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
        <h2 class="text-xl font-bold text-gray-900 mb-3">How to use the cards</h2>
        <ol class="space-y-2 text-gray-700 text-sm leading-relaxed list-decimal pl-5">
            <li><strong>Look before you read.</strong> Each card turns over face up. Spend a moment with the picture and notice what comes to mind about your money before you read a word.</li>
            <li><strong>Read the message.</strong> It is short on purpose. If it lands wrong, that reaction is information too.</li>
            <li><strong>Answer the question in writing.</strong> Every card ends with one. A sentence is plenty.</li>
            <li><strong>Keep one line.</strong> The line in quotation marks on the card is the one to carry out the door.</li>
        </ol>
        <p class="text-sm text-gray-600 mt-4">There is nothing mystical here. A random card puts a thought about money in front of you that you would not have picked yourself, and that is the whole trick. Every card is read upright.</p>
    </section>

    <section class="mt-6 bg-[#1B3A5C] text-[#F1ECDD] rounded-2xl p-5 sm:p-8 flex flex-col sm:flex-row gap-5 items-center">
        <div class="w-24 flex-shrink-0" aria-hidden="true"><?= as_or_back(true) ?></div>
        <div class="text-sm leading-relaxed">
            <h2 class="text-lg font-bold text-white mb-1">Also a printed deck and a book</h2>
            <p>These cards are <em>Financial Reflections</em> by Jassen Bowman, a financial coach and hypnotherapist. They are also a paperback journal with a page to write on for every card, and a printed deck is on the way.</p>
            <a href="<?= h(AS_OR_BOOK_URL) ?>" class="inline-block mt-3 font-semibold text-[#E9C46A] hover:text-white underline">financialhypnosis.com/reflections</a>
        </div>
    </section>

    <p class="text-center mt-8">
        <a href="<?= h(url('/oracle-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 36 cards &rarr;</a>
    </p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
