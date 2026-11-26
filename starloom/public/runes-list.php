<?php
/**
 * All 24 runes of the Elder Futhark, by ætt.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/runes-pages.php';

$runes = as_rn_runes();
$pageTitle = 'The 24 runes';
require AS_ROOT . '/templates/header.php';
echo as_rn_defs();
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-10">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Runes &middot; Elder Futhark</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The 24 runes</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">In the order carved on the Kylver stone around 400 CE, in three ættir (families) of eight. Each rune links to its poems, its history, and its meanings upright and merkstave.</p>
    </div>

    <?php foreach (as_rn_aetts() as $a => $aett): ?>
    <section class="mb-12" aria-labelledby="aett-<?= $a ?>">
        <div class="mb-4">
            <h2 id="aett-<?= $a ?>" class="text-2xl font-bold text-gray-900"><?= h($aett['name']) ?> <span class="text-base font-normal text-gray-500" lang="non"><?= h($aett['norse']) ?></span></h2>
            <p class="text-gray-600 mt-1"><?= h($aett['summary']) ?></p>
        </div>
        <ul class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <?php for ($n = $aett['first']; $n < $aett['first'] + 8; $n++): $r = $runes[$n]; ?>
            <li>
                <a href="<?= h(as_rn_rune_url($n)) ?>" class="flex items-center gap-3 bg-white border border-gray-200 rounded-xl p-3 hover:border-brand-300 hover:shadow-sm transition h-full">
                    <span class="w-12 flex-shrink-0"><?= as_rn_tile($n, false, 48) ?></span>
                    <span class="min-w-0">
                        <span class="block text-xs text-gray-400"><?= $n ?></span>
                        <span class="block font-semibold text-gray-900"><?= h($r['name']) ?></span>
                        <span class="block text-xs text-gray-600"><?= h($r['gloss']) ?></span>
                        <span class="block text-xs text-gray-400 mt-0.5"><?= h($r['sound']) ?><?= $r['reversible'] ? '' : ' &middot; no merkstave' ?></span>
                    </span>
                </a>
            </li>
            <?php endfor; ?>
        </ul>
    </section>
    <?php endforeach; ?>

    <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 text-sm text-gray-600 leading-relaxed">
        <p><strong class="text-gray-900">About the names.</strong> The names above are reconstructions in Proto-Germanic, the ancestor of English and the Scandinavian languages. Nobody wrote them down in the Elder period; they are rebuilt from the names the Old English and Old Norse poems give, and from a 9th-century list of Gothic letter names. Some are firm (Fehu, Hagalaz, Sowilo), some are likely, and a few are guesses (Perthro and Algiz most of all). Each rune page says which.</p>
    </div>

    <p class="text-center mt-8"><a href="<?= h(url('/runes.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast the runes</a></p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
