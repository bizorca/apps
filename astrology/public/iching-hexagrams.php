<?php
/**
 * All 64 hexagrams in King Wen order, and the eight trigrams. No account needed.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/iching-pages.php';

$hexes = as_ic_hexagrams();
$trig = as_ic_trigrams();

$pageTitle = 'The 64 hexagrams';
require AS_ROOT . '/templates/header.php';
echo as_ic_css();
?>

<div class="max-w-6xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">I Ching</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 64 hexagrams</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">In the traditional King Wen order. Each hexagram is two trigrams, one stacked on the other, and each is read from the bottom line up.</p>
        <p class="mt-4"><a href="<?= h(url('/iching.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a hexagram</a></p>
    </div>

    <ol class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        <?php foreach ($hexes as $n => $hx): ?>
        <li>
            <a href="<?= h(url('/iching-hexagram.php') . '?n=' . $n) ?>" class="block h-full bg-white border border-gray-200 rounded-xl p-3 text-center hover:border-brand-400 hover:shadow-sm transition">
                <span class="flex justify-center mb-2"><?= as_ic_svg($hx['lines'], [], 64, $n . ', ' . $hx['name']) ?></span>
                <span class="block text-xs text-gray-500"><?= $n ?> &middot; <span lang="zh-Hant"><?= h($hx['chinese']) ?></span></span>
                <span class="block text-sm font-semibold text-gray-900 leading-tight mt-0.5"><?= h($hx['name']) ?></span>
                <span class="block text-xs text-gray-500 mt-0.5"><?= h($trig[$hx['upper']]['image']) ?> over <?= h($trig[$hx['lower']]['image']) ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ol>

    <section class="mt-12" aria-labelledby="trig-h">
        <h2 id="trig-h" class="text-xl font-bold text-gray-900 mb-1">The eight trigrams</h2>
        <p class="text-sm text-gray-600 mb-4">Three lines each, read from the bottom up. Every hexagram pairs a lower trigram (the inner situation) with an upper one (the outer).</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach ($trig as $t): ?>
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <p class="font-bold text-gray-900"><span class="ic-glyph text-2xl align-middle text-brand-700" aria-hidden="true"><?= $t['char'] ?></span> <?= h($t['image']) ?></p>
                <p class="text-xs text-gray-500 mt-1"><?= h($t['name']) ?> &middot; <?= h($t['pinyin']) ?> <span lang="zh-Hant"><?= h($t['chinese']) ?></span></p>
                <p class="text-xs text-gray-500"><?= h($t['attribute']) ?> &middot; <?= h($t['family']) ?> &middot; <?= h($t['direction']) ?></p>
                <p class="text-sm text-gray-700 mt-2"><?= h($t['summary']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
