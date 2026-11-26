<?php
/** The Lenormand deck: all 36 cards in order, with their insets and keywords. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/lenormand.php';

$deck = as_ln_deck();

$pageTitle = 'The Lenormand Deck';
require AS_ROOT . '/templates/header.php';
echo as_ln_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Lenormand</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 36 cards</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">The Petit Lenormand in its traditional order, 1 Rider to 36 Cross. Each card carries a small playing card in its corner, as Hechtel's first deck did, so the 36 cards double as a piquet pack from six to ace. Tap any card for its meaning.</p>
        <a href="<?= h(url('/lenormand.php')) ?>" class="inline-block mt-5 bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a reading</a>
    </div>

    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3 sm:gap-4">
        <?php foreach ($deck as $n => $card): ?>
        <a href="<?= h(as_ln_card_url($n)) ?>" class="group block">
            <div class="transition group-hover:-translate-y-1"><?= as_ln_face($n) ?></div>
            <div class="text-[11px] sm:text-xs text-center text-gray-500 mt-1.5 leading-tight"><?= h(implode(', ', array_slice($card['keywords'], 0, 2))) ?></div>
        </a>
        <?php endforeach; ?>
    </div>

    <section class="max-w-3xl mx-auto mt-12 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 text-sm text-gray-700 leading-relaxed">
        <h2 class="text-lg font-bold text-gray-900 mb-2">Lucky, unlucky, and in between</h2>
        <p>Hechtel's 1799 game sorted the cards into favorable squares (the Star, the Ring, and the Key pay the player; the Anchor wins the game), unfavorable ones (among them the Clouds, the Snake, the Coffin, the Fox, the Mountain, and the Cross), and indifferent ones where nothing happens. The 1846 instruction sheet also reads cards as lucky or unlucky, and adds distance: many cards mean one thing near the person and another far away. Each card's page shows both.</p>
    </section>

    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto mt-8">Meanings are written in modern English from J. K. Hechtel's <em>Das Spiel der Hoffnung</em> (c. 1799) and the c. 1846 "Philippe Lenormand" instruction sheet. Sources are listed in the project's docs.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
