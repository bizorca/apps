<?php
/** One Financial Oracle card: the face, its message, the prompt, the keepline, and the card's full reading. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/oracle.php';

$deck = as_or_deck();
$n = (int) ($_GET['c'] ?? 0);
if (!isset($deck[$n])) {
    http_response_code(404);
    $pageTitle = 'Card not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Card not found</h1>'
       . '<a href="' . h(url('/oracle-cards.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 36 cards &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$card = $deck[$n];
$prev = $deck[$n === 1 ? 36 : $n - 1];
$next = $deck[$n === 36 ? 1 : $n + 1];

$drawn = null;
if ($uid = getCurrentUserId()) {
    $drawn = as_or_times_drawn($uid, $n);
}

$pageTitle = $card['name'] . ' - Financial Oracle';
require AS_ROOT . '/templates/header.php';
echo as_or_css();
?>

<div class="max-w-5xl mx-auto">
    <nav class="text-sm text-gray-500 mb-6" aria-label="Breadcrumb">
        <a href="<?= h(url('/oracle.php')) ?>" class="hover:text-brand-600">Financial Oracle</a> /
        <a href="<?= h(url('/oracle-cards.php')) ?>" class="hover:text-brand-600">The deck</a>
    </nav>

    <div class="grid md:grid-cols-[minmax(0,300px)_1fr] gap-8 md:gap-10">
        <div class="max-w-[240px] sm:max-w-[300px] mx-auto md:mx-0 w-full"><?= as_or_face($n, false) ?></div>

        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">No. <?= $n ?> of 36</p>
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mt-1"><?= h($card['name']) ?></h1>
            <p class="or-serif italic or-navy text-lg mt-3">&ldquo;<?= h($card['keep']) ?>&rdquo;</p>

            <?php if ($drawn): ?>
            <p class="mt-4 text-sm bg-brand-50 border border-brand-100 text-brand-900 rounded-lg px-4 py-2.5">
                <a href="<?= h(url('/oracle-history.php') . '?card=' . $n) ?>" class="font-medium hover:underline">This card has turned up <?= $drawn === 1 ? 'once' : $drawn . ' times' ?> in your saved readings &rarr;</a>
            </p>
            <?php endif; ?>

            <section class="mt-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-500">The message</h2>
                <p class="text-gray-800 leading-relaxed mt-2"><?= h($card['message']) ?></p>
            </section>

            <section class="mt-6 bg-gray-50 border border-gray-100 rounded-xl p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sit with this</h2>
                <p class="text-gray-800 mt-1"><?= h($card['sit']) ?></p>
            </section>

            <section class="mt-6 bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-bold text-gray-900">The card</h2>
                <p class="text-xs text-gray-500 mt-0.5">From <em>Financial Reflections</em> by Jassen Bowman</p>
                <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= h($card['meaning']) ?></p>
            </section>

            <p class="mt-6"><a href="<?= h(url('/oracle.php')) ?>" class="inline-block bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a card</a></p>
        </div>
    </div>

    <div class="flex justify-between items-center gap-4 mt-12 pt-6 border-t border-gray-200 text-sm">
        <a href="<?= h(as_or_card_url($prev['n'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; No. <?= $prev['n'] ?> <?= h($prev['name']) ?></a>
        <a href="<?= h(url('/oracle-cards.php')) ?>" class="hidden sm:inline text-gray-500 hover:text-brand-600">All 36 cards</a>
        <a href="<?= h(as_or_card_url($next['n'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right">No. <?= $next['n'] ?> <?= h($next['name']) ?> &rarr;</a>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
