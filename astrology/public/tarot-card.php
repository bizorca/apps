<?php
/** One tarot card: image, description, Waite's words, correspondences, and both meanings. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/tarot.php';

$deck = as_tarot_deck();
$slug = (string) ($_GET['c'] ?? '');
if (!isset($deck[$slug])) {
    http_response_code(404);
    $pageTitle = 'Card not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Card not found</h1>'
       . '<a href="' . h(url('/tarot-cards.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 78 cards &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$card = $deck[$slug];
$groups = as_tarot_groups();
$groupKey = as_tarot_group_of($card);
$slugs = array_keys($deck);
$at = array_search($slug, $slugs, true);
$prev = $deck[$slugs[($at - 1 + count($slugs)) % count($slugs)]];
$next = $deck[$slugs[($at + 1) % count($slugs)]];

$drawn = null;
if ($uid = getCurrentUserId()) {
    $drawn = as_tarot_times_drawn($uid, $slug);
}

$pageTitle = $card['name'] . ' - Tarot';
require AS_ROOT . '/templates/header.php';
echo as_tarot_css();
?>

<div class="max-w-5xl mx-auto">
    <nav class="text-sm text-gray-500 mb-6" aria-label="Breadcrumb">
        <a href="<?= h(url('/tarot.php')) ?>" class="hover:text-brand-600">Tarot</a> /
        <a href="<?= h(url('/tarot-cards.php')) ?>" class="hover:text-brand-600">The deck</a> /
        <a href="<?= h(url('/tarot-cards.php') . '#' . $groupKey) ?>" class="hover:text-brand-600"><?= h($groups[$groupKey]['name']) ?></a>
    </nav>

    <div class="grid md:grid-cols-[minmax(0,320px)_1fr] gap-8 md:gap-10">
        <div class="max-w-[260px] sm:max-w-[320px] mx-auto md:mx-0 w-full">
            <?= as_tarot_face($slug, false, 'lg', false) ?>
        </div>

        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">
                <?= h($groups[$groupKey]['name']) ?> &middot; <?= h(as_tarot_rank($card)) ?>
            </p>
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mt-1"><?= h($card['name']) ?></h1>

            <dl class="flex flex-wrap gap-x-8 gap-y-2 mt-4 text-sm">
                <div><dt class="text-gray-500 inline">Element:</dt> <dd class="inline font-medium text-gray-900"><?= h($card['element']) ?></dd></div>
                <div><dt class="text-gray-500 inline">Astrology:</dt> <dd class="inline font-medium text-gray-900"><?= h($card['astrology']) ?></dd></div>
            </dl>

            <?php if ($drawn && $drawn['n'] > 0): ?>
            <p class="mt-4 text-sm bg-brand-50 border border-brand-100 text-brand-900 rounded-lg px-4 py-2.5">
                <a href="<?= h(url('/tarot-history.php') . '?card=' . rawurlencode($slug)) ?>" class="font-medium hover:underline">
                    You've drawn this card <?= $drawn['n'] === 1 ? 'once' : $drawn['n'] . ' times' ?><?= $drawn['reversed'] > 0 ? ' (' . $drawn['reversed'] . ' reversed)' : '' ?> &rarr;
                </a>
            </p>
            <?php endif; ?>

            <p class="text-gray-700 leading-relaxed mt-5"><?= h($card['description']) ?></p>

            <figure class="mt-5 border-l-4 border-brand-300 pl-4">
                <blockquote class="text-gray-800 italic font-serif text-lg">&ldquo;<?= h($card['waite']) ?>&rdquo;</blockquote>
                <figcaption class="text-xs text-gray-500 mt-1">A. E. Waite, <cite>The Pictorial Key to the Tarot</cite>, 1910</figcaption>
            </figure>

            <div class="grid sm:grid-cols-2 gap-4 mt-8">
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900">Upright</h2>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <?php foreach ($card['keywords_upright'] as $k): ?>
                        <span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h($card['upright']) ?></p>
                </section>
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900 flex items-center gap-2">
                        Reversed
                        <span class="w-6 inline-block" aria-hidden="true"><?= as_tarot_face($slug, true, 'xs') ?></span>
                    </h2>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <?php foreach ($card['keywords_reversed'] as $k): ?>
                        <span class="text-xs bg-gray-100 text-gray-700 border border-gray-200 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h($card['reversed']) ?></p>
                </section>
            </div>
        </div>
    </div>

    <div class="flex justify-between items-center gap-4 mt-12 pt-6 border-t border-gray-200 text-sm">
        <a href="<?= h(url('/tarot-card.php') . '?c=' . rawurlencode($prev['slug'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= h($prev['name']) ?></a>
        <a href="<?= h(url('/tarot.php')) ?>" class="hidden sm:inline text-gray-500 hover:text-brand-600">Draw a reading</a>
        <a href="<?= h(url('/tarot-card.php') . '?c=' . rawurlencode($next['slug'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right"><?= h($next['name']) ?> &rarr;</a>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
