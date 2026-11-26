<?php
/** The tarot deck: Major Arcana, then each suit, with a summary of each group. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/tarot.php';

$deck = as_tarot_deck();
$groups = as_tarot_groups();
$byGroup = [];
foreach ($deck as $slug => $card) {
    $byGroup[as_tarot_group_of($card)][] = $card;
}

$pageTitle = 'The Tarot Deck';
require AS_ROOT . '/templates/header.php';
echo as_tarot_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Tarot</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 78 cards</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">The Rider-Waite-Smith deck: 22 Major Arcana for the big themes of a life, and four suits of 14 cards for its everyday matters. Tap any card for its meaning, upright and reversed.</p>
        <a href="<?= h(url('/tarot.php')) ?>" class="inline-block mt-5 bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a reading</a>
    </div>

    <nav class="flex flex-wrap justify-center gap-2 mb-10 text-sm" aria-label="Jump to a group">
        <?php foreach ($groups as $key => $g): ?>
        <a href="#<?= h($key) ?>" class="px-3 py-1.5 rounded-full border border-gray-200 bg-white text-gray-700 hover:border-brand-300 hover:text-brand-700"><?= as_tarot_glyph($key === 'major' ? null : $key) ?> <?= h($g['name']) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php foreach ($groups as $key => $g): ?>
    <section id="<?= h($key) ?>" class="mb-14 scroll-mt-6">
        <div class="mb-5 max-w-3xl">
            <h2 class="text-2xl font-bold text-gray-900">
                <?= h($g['name']) ?>
                <?php if (!empty($g['element'])): ?><span class="text-base font-normal text-gray-500">&middot; <?= h($g['element']) ?></span><?php endif; ?>
            </h2>
            <p class="text-gray-600 mt-2"><?= h($g['summary']) ?></p>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 lg:grid-cols-7 gap-3 sm:gap-4">
            <?php foreach ($byGroup[$key] ?? [] as $card): ?>
            <a href="<?= h(url('/tarot-card.php') . '?c=' . rawurlencode($card['slug'])) ?>" class="group block">
                <div class="transition group-hover:-translate-y-1"><?= as_tarot_face($card['slug'], false, 'sm') ?></div>
                <div class="text-xs sm:text-sm text-center text-gray-700 group-hover:text-brand-700 mt-2 leading-tight"><?= h($card['name']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto">Meanings are written in modern English from A. E. Waite, <em>The Pictorial Key to the Tarot</em> (1910), with astrological correspondences from the Golden Dawn's <em>Book T</em>.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
