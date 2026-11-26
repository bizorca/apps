<?php
/** One Lenormand card: image, inset, meaning, the 1846 sheet, Hechtel's game, and its classic pairs. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/lenormand.php';

$deck = as_ln_deck();
$n = (int) ($_GET['c'] ?? 0);
if (!isset($deck[$n])) {
    http_response_code(404);
    $pageTitle = 'Card not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Card not found</h1>'
       . '<a href="' . h(url('/lenormand-cards.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 36 cards &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$card = $deck[$n];
$prev = $deck[$n === 1 ? 36 : $n - 1];
$next = $deck[$n === 36 ? 1 : $n + 1];
$tone = [1 => 'Lucky', 0 => 'Neutral', -1 => 'Unlucky'][$card['tone']];

// Classic pairs that start or end with this card.
$asFirst = $asSecond = [];
foreach (as_ln_classic_pairs() as $k => $text) {
    [$a, $b] = array_map('intval', explode('-', $k));
    if ($a === $n) $asFirst[$b] = $text;
    if ($b === $n) $asSecond[$a] = $text;
}

$drawn = null;
if ($uid = getCurrentUserId()) {
    $drawn = as_ln_times_drawn($uid, $n);
}

$pageTitle = $card['name'] . ' - Lenormand';
require AS_ROOT . '/templates/header.php';
echo as_ln_css();
?>

<div class="max-w-5xl mx-auto">
    <nav class="text-sm text-gray-500 mb-6" aria-label="Breadcrumb">
        <a href="<?= h(url('/lenormand.php')) ?>" class="hover:text-brand-600">Lenormand</a> /
        <a href="<?= h(url('/lenormand-cards.php')) ?>" class="hover:text-brand-600">The deck</a>
    </nav>

    <div class="grid md:grid-cols-[minmax(0,320px)_1fr] gap-8 md:gap-10">
        <div class="max-w-[260px] sm:max-w-[320px] mx-auto md:mx-0 w-full"><?= as_ln_face($n, 'full', false) ?></div>

        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Card <?= $n ?> of 36</p>
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mt-1"><?= h($card['name']) ?></h1>
            <?php if ($card['alt']): ?><p class="text-sm text-gray-500 mt-1">Also called <?= h(implode(', ', $card['alt'])) ?></p><?php endif; ?>

            <dl class="flex flex-wrap gap-x-8 gap-y-2 mt-4 text-sm">
                <div><dt class="text-gray-500 inline">Inset:</dt> <dd class="inline font-medium text-gray-900"><span class="<?= in_array($card['suit'], ['hearts', 'diamonds'], true) ? 'text-red-700' : 'text-gray-900' ?>"><?= as_ln_glyph($card['suit']) ?></span> <?= h(as_ln_inset_label($card)) ?></dd></div>
                <div><dt class="text-gray-500 inline">German suits:</dt> <dd class="inline font-medium text-gray-900"><?= h($card['german']) ?></dd></div>
                <div><dt class="text-gray-500 inline">Tone:</dt> <dd class="inline font-medium text-gray-900"><?= h($tone) ?></dd></div>
                <?php if ($card['timing']): ?><div><dt class="text-gray-500 inline">Timing:</dt> <dd class="inline font-medium text-gray-900"><?= h($card['timing']) ?></dd></div><?php endif; ?>
            </dl>

            <?php if ($drawn): ?>
            <p class="mt-4 text-sm bg-brand-50 border border-brand-100 text-brand-900 rounded-lg px-4 py-2.5">
                <a href="<?= h(url('/lenormand-history.php') . '?card=' . $n) ?>" class="font-medium hover:underline">You've drawn this card <?= $drawn === 1 ? 'once' : $drawn . ' times' ?> in your saved readings &rarr;</a>
            </p>
            <?php endif; ?>

            <div class="flex flex-wrap gap-1.5 mt-5">
                <?php foreach ($card['keywords'] as $k): ?><span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span><?php endforeach; ?>
            </div>
            <p class="text-gray-700 leading-relaxed mt-4"><?= h($card['meaning']) ?></p>

            <div class="grid sm:grid-cols-2 gap-4 mt-8">
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900">Near and far</h2>
                    <p class="text-xs text-gray-500 mt-0.5">The 1846 instruction sheet</p>
                    <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= h($card['sheet']) ?></p>
                </section>
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900">In the Game of Hope</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Hechtel, c. 1799</p>
                    <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= $card['game'] ? h($card['game']) : 'An indifferent square: a player who lands here simply waits for the next turn.' ?></p>
                </section>
            </div>

            <section class="bg-white border border-gray-200 rounded-xl p-5 mt-4">
                <h2 class="font-bold text-gray-900">In a pair</h2>
                <p class="text-sm text-gray-700 mt-2"><span class="font-semibold">As the first card</span> (the subject): <?= h($card['noun']) ?>.
                    <span class="font-semibold">As the second card</span> (describing another): <?= h($card['mod']) ?>.
                    <span class="font-semibold">As a house</span> in the Grand Tableau: <?= h($card['topic']) ?>.</p>
                <?php if ($asFirst || $asSecond): ?>
                <ul class="mt-4 space-y-2 text-sm">
                    <?php foreach ($asFirst as $b => $text): ?>
                    <li><a href="<?= h(as_ln_card_url($b)) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h($card['name']) ?> + <?= h($deck[$b]['name']) ?></a>: <span class="text-gray-700"><?= h($text) ?></span></li>
                    <?php endforeach; ?>
                    <?php foreach ($asSecond as $a => $text): ?>
                    <li><a href="<?= h(as_ln_card_url($a)) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h($deck[$a]['name']) ?> + <?= h($card['name']) ?></a>: <span class="text-gray-700"><?= h($text) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </section>

            <p class="text-sm text-gray-500 mt-5"><span class="font-semibold text-gray-700">On the card:</span> <?= h($card['description']) ?></p>
        </div>
    </div>

    <div class="flex justify-between items-center gap-4 mt-12 pt-6 border-t border-gray-200 text-sm">
        <a href="<?= h(as_ln_card_url($prev['n'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= $prev['n'] ?>. <?= h($prev['name']) ?></a>
        <a href="<?= h(url('/lenormand.php')) ?>" class="hidden sm:inline text-gray-500 hover:text-brand-600">Draw a reading</a>
        <a href="<?= h(as_ln_card_url($next['n'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right"><?= $next['n'] ?>. <?= h($next['name']) ?> &rarr;</a>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
