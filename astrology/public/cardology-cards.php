<?php
/** The cardology deck: the four suits with their meanings, then the Joker. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/cardology-pages.php';

$bySuit = [];
foreach (as_cd_cards() as $id => $c) {
    if ($c['suit']) {
        $bySuit[$c['suit']][] = $c;
    }
}

$pageTitle = 'The Cardology Deck';
require AS_ROOT . '/templates/header.php';
echo as_cd_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Cardology</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 52 cards and the Joker</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Each card is the birth card of the people born on certain days of the year. Hearts come first, then clubs, diamonds, and spades, aces to kings, the order Richmond used for the solar values. Tap any card for its meaning.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
        <a href="<?= h(url('/cardology.php')) ?>" class="inline-block mt-5 bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Find my birth card</a>
    </div>

    <nav class="flex flex-wrap justify-center gap-2 mb-10 text-sm" aria-label="Jump to a suit">
        <?php foreach (AS_CD_SUIT_ORDER as $suit): ?>
        <a href="#<?= h($suit) ?>" class="px-3 py-1.5 rounded-full border border-gray-200 bg-white text-gray-700 hover:border-brand-300 hover:text-brand-700"><?= as_cd_glyph($suit) ?> <?= h(ucfirst($suit)) ?></a>
        <?php endforeach; ?>
        <a href="#joker" class="px-3 py-1.5 rounded-full border border-gray-200 bg-white text-gray-700 hover:border-brand-300 hover:text-brand-700">Joker</a>
    </nav>

    <?php foreach (AS_CD_SUIT_ORDER as $suit): ?>
    <section id="<?= h($suit) ?>" class="mb-14 scroll-mt-6">
        <div class="mb-5 max-w-3xl">
            <h2 class="text-2xl font-bold text-gray-900"><?= as_cd_glyph($suit) ?> <?= h(ucfirst($suit)) ?></h2>
            <p class="text-gray-600 mt-2"><?= h((string) as_cd_m_suit($suit)) ?></p>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-3 sm:gap-4">
            <?php foreach ($bySuit[$suit] as $c): ?>
            <a href="<?= h(as_cd_card_url($c['id'])) ?>" class="group block">
                <div class="transition group-hover:-translate-y-1"><?= as_cd_img($c['id']) ?></div>
                <div class="text-xs sm:text-sm text-center text-gray-700 group-hover:text-brand-700 mt-2 leading-tight"><?= h($c['name']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <section id="joker" class="mb-14 scroll-mt-6 grid grid-cols-[minmax(0,120px)_1fr] gap-5 items-start max-w-3xl">
        <a href="<?= h(as_cd_card_url('JOKER')) ?>" class="block"><?= as_cd_img('JOKER') ?></a>
        <div>
            <h2 class="text-2xl font-bold text-gray-900">The Joker</h2>
            <p class="text-gray-600 mt-2">The birth card for December 31, the only day with a solar value of zero. It stands outside the four suits and the yearly spreads.</p>
            <a href="<?= h(as_cd_card_url('JOKER')) ?>" class="inline-block mt-2 text-brand-600 hover:text-brand-700 font-medium text-sm">Read about the Joker &rarr;</a>
        </div>
    </section>

    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto">Method from Olney H. Richmond, <em>The Mystic Test Book</em> (1893). Meanings are written fresh for this site from Richmond's traditional definitions and the symbolism of the suits and numbers.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
