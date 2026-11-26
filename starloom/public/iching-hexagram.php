<?php
/**
 * One hexagram: names, trigrams, the Judgment, the Image, the reading, all six
 * line texts (and the all-lines text for 1 and 2), and the Legge quotation.
 *   ?n=1..64
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/iching-pages.php';

$n = (int) ($_GET['n'] ?? 0);
if ($n < 1 || $n > 64) {
    http_response_code(404);
    $pageTitle = 'Hexagram not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">There is no hexagram by that number</h1>'
       . '<p class="text-gray-600 mb-6">The hexagrams run from 1 to 64.</p>'
       . '<a href="' . h(url('/iching-hexagrams.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">See all 64 &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}
$hx = as_ic_hexagram($n);
$trig = as_ic_trigrams();
$userId = getCurrentUserId();
$times = $userId ? as_ic_times_cast($userId, $n) : null;

$pageTitle = $n . '. ' . $hx['name'] . ' (I Ching)';
require AS_ROOT . '/templates/header.php';
echo as_ic_css();
?>

<div class="max-w-3xl mx-auto">
    <p class="text-sm mb-4"><a href="<?= h(url('/iching-hexagrams.php')) ?>" class="text-brand-600 hover:text-brand-700">&larr; All 64 hexagrams</a></p>

    <article class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
        <div class="flex flex-col sm:flex-row gap-6 sm:gap-8 items-center sm:items-start">
            <div class="flex-shrink-0"><?= as_ic_svg($hx['lines'], [], 190, $n . ', ' . $hx['name']) ?></div>
            <div class="min-w-0 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Hexagram <?= $n ?></p>
                <h1 class="text-3xl font-bold text-gray-900 mt-1"><span class="ic-glyph text-4xl align-middle text-brand-700" aria-hidden="true"><?= $hx['char'] ?></span> <?= h($hx['name']) ?></h1>
                <p class="text-gray-600 mt-1"><?= h($hx['pinyin']) ?> &middot; <span lang="zh-Hant" class="text-lg"><?= h($hx['chinese']) ?></span><?php if ($hx['alt']): ?> &middot; <span class="text-sm">also <?= h(implode(', ', (array) $hx['alt'])) ?></span><?php endif; ?></p>
                <div class="flex flex-wrap gap-1.5 mt-3 justify-center sm:justify-start">
                    <?php foreach ($hx['keywords'] as $k): ?><span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span><?php endforeach; ?>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-4 text-left">
                    <?php foreach (['upper' => 'Upper trigram', 'lower' => 'Lower trigram'] as $k => $lab): $t = $trig[$hx[$k]]; ?>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500"><?= $lab ?></p>
                        <p class="font-semibold text-gray-900"><span class="ic-glyph text-xl align-middle" aria-hidden="true"><?= $t['char'] ?></span> <?= h($t['image']) ?></p>
                        <p class="text-xs text-gray-600"><?= h($t['pinyin']) ?> <span lang="zh-Hant"><?= h($t['chinese']) ?></span> &middot; <?= h($t['attribute']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if ($times && ($times['primary'] || $times['relating'])): ?>
        <p class="mt-5 text-sm text-brand-800 bg-brand-50 border border-brand-100 rounded-lg px-4 py-2">
            In your saved casts: <?= $times['primary'] ?> time<?= $times['primary'] === 1 ? '' : 's' ?> as the primary hexagram<?= $times['relating'] ? ', ' . $times['relating'] . ' as the relating one' : '' ?>.
            <a href="<?= h(url('/iching-history.php') . '?hex=' . $n) ?>#casts-h" class="underline font-medium">See them</a>
        </p>
        <?php endif; ?>

        <div class="mt-6 space-y-5">
            <div><h2 class="font-bold text-gray-900">The Judgment</h2><p class="text-gray-700 leading-relaxed mt-1"><?= h($hx['judgment']) ?></p></div>
            <div><h2 class="font-bold text-gray-900">The Image</h2><p class="text-gray-700 leading-relaxed mt-1"><?= h($hx['image']) ?></p></div>
            <div><h2 class="font-bold text-gray-900">What it means</h2><p class="text-gray-700 leading-relaxed mt-1"><?= h($hx['reading']) ?></p></div>
            <?php if ($hx['legge'] !== ''): ?>
            <figure class="border-l-4 border-brand-200 pl-4">
                <blockquote class="text-gray-700 italic">&ldquo;<?= h($hx['legge']) ?>&rdquo;</blockquote>
                <figcaption class="text-xs text-gray-500 mt-1">James Legge, The Yî King, 1882</figcaption>
            </figure>
            <?php endif; ?>
        </div>

        <div class="mt-8 pt-6 border-t border-gray-100">
            <h2 class="font-bold text-gray-900">The six lines</h2>
            <p class="text-sm text-gray-500 mt-1">Read from the bottom up. A line's text matters most when that line is changing in your cast.</p>
            <ol class="mt-3 space-y-3">
                <?php for ($pos = 1; $pos <= 6; $pos++): $val = $hx['lines'][$pos - 1] === '1' ? 9 : 6; ?>
                <li class="rounded-xl bg-gray-50 px-4 py-3">
                    <p class="text-sm font-semibold text-gray-900">Line <?= $pos ?>: <?= h(as_ic_line_label($val, $pos)) ?></p>
                    <p class="text-gray-700 leading-relaxed mt-1"><?= h($hx['line_texts'][$pos]) ?></p>
                </li>
                <?php endfor; ?>
                <?php if ($hx['all_lines']): ?>
                <li class="rounded-xl bg-brand-50 border border-brand-100 px-4 py-3">
                    <p class="text-sm font-semibold text-brand-900">When all six lines change</p>
                    <p class="text-gray-700 leading-relaxed mt-1"><?= h($hx['all_lines']) ?></p>
                </li>
                <?php endif; ?>
            </ol>
        </div>
    </article>

    <nav class="flex justify-between mt-6 text-sm" aria-label="Neighboring hexagrams">
        <?php if ($n > 1): $p = as_ic_hexagram($n - 1); ?><a href="<?= h(url('/iching-hexagram.php') . '?n=' . ($n - 1)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= $n - 1 ?>. <?= h($p['name']) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($n < 64): $x = as_ic_hexagram($n + 1); ?><a href="<?= h(url('/iching-hexagram.php') . '?n=' . ($n + 1)) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right"><?= $n + 1 ?>. <?= h($x['name']) ?> &rarr;</a><?php endif; ?>
    </nav>
    <p class="text-center mt-8"><a href="<?= h(url('/iching.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a hexagram</a></p>
    <p class="text-center text-sm text-gray-500 mt-3 italic">For reflection, not prediction.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
