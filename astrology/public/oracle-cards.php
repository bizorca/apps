<?php
/** The Financial Oracle deck: all 36 cards in deck order. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/oracle.php';

$deck = as_or_deck();

$pageTitle = 'The Financial Oracle Deck';
require AS_ROOT . '/templates/header.php';
echo as_or_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Financial Oracle</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 36 cards</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Jassen Bowman's <em>Financial Reflections</em> deck in its printed order, No. 1 Ballast to No. 36 Nightwatch. Weather, water, craft, and tending: things you can picture without believing anything in particular. Tap any card for its message.</p>
        <a href="<?= h(url('/oracle.php')) ?>" class="inline-block mt-5 bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a card</a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3 sm:gap-4">
        <?php foreach ($deck as $n => $card): ?>
        <a href="<?= h(as_or_card_url($n)) ?>" class="group block">
            <div class="transition group-hover:-translate-y-1"><?= as_or_face($n) ?></div>
            <div class="text-xs text-center text-gray-700 mt-1.5 leading-tight font-medium"><?= h($card['name']) ?></div>
        </a>
        <?php endforeach; ?>
    </div>

    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto mt-10">Card names, readings, prompts, keeplines, and art &copy; Jassen Bowman, from <em>Financial Reflections</em>, used with permission.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
