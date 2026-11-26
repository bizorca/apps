<?php
/**
 * The sixteen geomantic figures, paired by planet as Agrippa lists them, and
 * the twelve houses. No account needed.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geomancy-pages.php';

$figures = as_gm_figures();
$houses = as_gm_houses();
// Agrippa's order: the planets, two figures each, then the Dragon.
$order = ['Sun' => [3, 12], 'Moon' => [15, 0], 'Jupiter' => [5, 8], 'Venus' => [11, 10], 'Mercury' => [6, 2], 'Mars' => [13, 4], 'Saturn' => [9, 1], 'The Moon\'s nodes' => [7, 14]];

$pageTitle = 'The sixteen figures (Geomancy)';
require AS_ROOT . '/templates/header.php';
echo as_gm_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Geomancy</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The sixteen figures</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Four lines of one or two points make sixteen possible figures, and every chart is built from them. Agrippa pairs them under the seven planets and the Dragon, the Moon's nodes.</p>
        <p class="mt-4"><a href="<?= h(url('/geomancy.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a chart</a></p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ($order as $planet => $pair): ?>
        <section class="bg-white border border-gray-200 rounded-2xl p-4">
            <h2 class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-3"><?= h($planet) ?></h2>
            <div class="grid grid-cols-2 gap-3">
                <?php foreach ($pair as $id): $f = $figures[$id]; ?>
                <a href="<?= h(as_gm_figure_url($id)) ?>" class="block text-center rounded-xl p-3 hover:bg-brand-50 transition">
                    <span class="flex justify-center mb-2"><?= as_gm_svg($id, 34) ?></span>
                    <span class="block text-sm font-semibold text-gray-900 leading-tight"><?= h($f['name']) ?></span>
                    <span class="block text-xs text-gray-500"><?= h($f['english']) ?></span>
                    <span class="block mt-1.5"><?= as_gm_nature_badge($f['nature']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
    </div>

    <section class="mt-12" aria-labelledby="houses-h">
        <h2 id="houses-h" class="text-xl font-bold text-gray-900 mb-1">The twelve houses</h2>
        <p class="text-sm text-gray-600 mb-4">Every question belongs to one house. Agrippa's list, in modern words.</p>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($houses as $n => $hs): ?>
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <p class="font-bold text-gray-900"><?= $n ?>. <?= h($hs['label']) ?></p>
                <p class="text-sm text-gray-700 mt-1"><?= h($hs['topics']) ?></p>
                <p class="text-xs text-gray-500 mt-2"><?= h($hs['examples']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mt-12 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 text-sm text-gray-700" aria-labelledby="attr-h">
        <h2 id="attr-h" class="text-lg font-bold text-gray-900">About the correspondences</h2>
        <p class="mt-2">Planets, signs, and elements here follow Agrippa as Robert Turner translated him in 1655. Each figure takes a sign ruled by its planet, and the element Agrippa prefers, "according to the nature of the Planets." He also reports two other lists, both shown on each figure's page: an older set of signs, usually credited to Gerard of Cremona, and the element scheme he calls the one "vulgarly" used, which is still the most common today. The Golden Dawn's nineteenth-century system matches Agrippa's signs except that it swaps Acquisitio and Laetitia (Sagittarius and Pisces) and Puella and Amissio (Libra and Taurus).</p>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
