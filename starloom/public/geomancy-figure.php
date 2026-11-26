<?php
/**
 * One geomantic figure: its points, correspondences, meaning, what it says
 * as Judge, and what it says in each of the twelve houses.
 *   ?f=fortuna-major (a slug)
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geomancy-pages.php';

$id = as_gm_by_slug((string) ($_GET['f'] ?? ''));
if ($id === null) {
    http_response_code(404);
    $pageTitle = 'Figure not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">There is no figure by that name</h1>'
       . '<p class="text-gray-600 mb-6">Geomancy has sixteen figures.</p>'
       . '<a href="' . h(url('/geomancy-figures.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">See all sixteen &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}
$f = as_gm_figure($id);
$houses = as_gm_houses();
$opp = as_gm_figure(as_gm_opposite($id));
$inv = as_gm_invert($id);
$partner = null;
foreach (as_gm_figures() as $oid => $o) {
    if ($oid !== $id && $o['planet'] === $f['planet']) $partner = $o;
}
$canJudge = $f['points'] % 2 === 0;
$userId = getCurrentUserId();
$seen = $userId ? as_gm_times_seen($userId, $id) : null;

$pageTitle = $f['name'] . ' (Geomancy)';
require AS_ROOT . '/templates/header.php';
echo as_gm_css();
?>

<div class="max-w-3xl mx-auto">
    <p class="text-sm mb-4"><a href="<?= h(url('/geomancy-figures.php')) ?>" class="text-brand-600 hover:text-brand-700">&larr; All sixteen figures</a></p>

    <article class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
        <div class="flex flex-col sm:flex-row gap-6 sm:gap-8 items-center sm:items-start">
            <div class="flex-shrink-0"><?= as_gm_svg($id, 90) ?></div>
            <div class="min-w-0 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Geomantic figure</p>
                <h1 class="text-3xl font-bold text-gray-900 mt-1"><?= h($f['name']) ?></h1>
                <p class="text-gray-600 mt-1"><?= h($f['english']) ?> &middot; <?= (int) $f['points'] ?> points &middot; <?= as_gm_nature_badge($f['nature']) ?></p>
                <div class="flex flex-wrap gap-1.5 mt-3 justify-center sm:justify-start">
                    <?php foreach ($f['keywords'] as $k): ?><span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span><?php endforeach; ?>
                </div>
                <dl class="grid grid-cols-3 gap-3 mt-4 text-left">
                    <div class="bg-gray-50 rounded-lg p-3"><dt class="text-xs text-gray-500">Planet</dt><dd class="font-semibold text-gray-900"><?= h($f['planet']) ?></dd></div>
                    <div class="bg-gray-50 rounded-lg p-3"><dt class="text-xs text-gray-500">Sign</dt><dd class="font-semibold text-gray-900"><?= h($f['sign']) ?></dd></div>
                    <div class="bg-gray-50 rounded-lg p-3"><dt class="text-xs text-gray-500">Element</dt><dd class="font-semibold text-gray-900"><?= h($f['element']) ?></dd></div>
                </dl>
                <p class="text-xs text-gray-500 mt-2">Agrippa: <?= h($f['planet_note']) ?>. Older sign list: <?= h($f['sign_alt']) ?>. Common element scheme: <?= h($f['element_alt']) ?>.</p>
            </div>
        </div>

        <div class="mt-6 space-y-5">
            <div>
                <h2 class="font-bold text-gray-900">Meaning</h2>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($f['summary']) ?></p>
            </div>
            <div>
                <h2 class="font-bold text-gray-900">As Judge</h2>
                <?php if ($canJudge): ?>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($f['judge']) ?></p>
                <?php else: ?>
                <p class="text-gray-700 leading-relaxed mt-1">With <?= (int) $f['points'] ?> points, <?= h($f['name']) ?> can never be Judge: The way the figures are added always leaves the Judge with an even number of points. It speaks as a Mother, Daughter, Niece, or Witness, and through the houses. When it does appear, it says: <?= h($f['judge']) ?></p>
                <?php endif; ?>
            </div>
            <figure class="border-l-4 border-brand-200 pl-4">
                <blockquote class="text-gray-700 italic">&ldquo;<?= h($f['agrippa']) ?>&rdquo;</blockquote>
                <figcaption class="text-xs text-gray-500 mt-1">Agrippa, Of Geomancy, translated by Robert Turner, 1655</figcaption>
            </figure>
            <div>
                <h2 class="font-bold text-gray-900">The figure's lines</h2>
                <ul class="text-sm text-gray-700 mt-1 grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <?php foreach ($f['rows'] as $line => $n): ?>
                    <li class="bg-gray-50 rounded-lg px-3 py-2"><span class="text-xs text-gray-500 block capitalize"><?= AS_GM_LINE_NAMES[$line] ?></span><?= $n === 1 ? 'One point (odd)' : 'Two points (even)' ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="grid sm:grid-cols-2 gap-3 text-sm">
                <a href="<?= h(as_gm_figure_url($opp['id'])) ?>" class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 hover:bg-brand-50">
                    <?= as_gm_svg($opp['id'], 22) ?><span><span class="text-xs text-gray-500 block">Opposite figure<?= $inv === $id ? ' (every line flipped)' : ' (turned upside down)' ?></span><span class="font-semibold text-gray-900"><?= h($opp['name']) ?></span></span>
                </a>
                <?php if ($partner && $partner['id'] !== $opp['id']): ?>
                <a href="<?= h(as_gm_figure_url($partner['id'])) ?>" class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 hover:bg-brand-50">
                    <?= as_gm_svg($partner['id'], 22) ?><span><span class="text-xs text-gray-500 block">Shares <?= h($f['planet']) ?></span><span class="font-semibold text-gray-900"><?= h($partner['name']) ?></span></span>
                </a>
                <?php elseif ($partner): ?>
                <p class="bg-gray-50 rounded-xl p-3 text-gray-600"><?= h($partner['name']) ?> is both its opposite and its partner under <?= h($f['planet']) ?>.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-gray-100">
            <h2 class="font-bold text-gray-900">In each house</h2>
            <p class="text-sm text-gray-500 mt-1">After Agrippa's house-by-house judgments, in modern words.</p>
            <ol class="mt-3 space-y-2">
                <?php foreach ($f['houses'] as $hn => $text): ?>
                <li class="flex gap-3 text-sm"><span class="w-24 sm:w-44 flex-shrink-0 text-gray-500"><?= $hn ?>. <?= h($houses[$hn]['label']) ?></span><span class="text-gray-800"><?= h($text) ?></span></li>
                <?php endforeach; ?>
            </ol>
        </div>

        <?php if ($seen && $seen['total'] > 0): ?>
        <p class="mt-6 text-sm text-gray-600 bg-brand-50 rounded-lg px-4 py-3">In your <?= $seen['total'] ?> saved reading<?= $seen['total'] === 1 ? '' : 's' ?>, <?= h($f['name']) ?> has been Judge <?= $seen['judge'] ?> time<?= $seen['judge'] === 1 ? '' : 's' ?> and stood in your first house <?= $seen['first'] ?> time<?= $seen['first'] === 1 ? '' : 's' ?>. <a href="<?= h(url('/geomancy-history.php')) ?>" class="text-brand-700 font-medium underline">Your history</a></p>
        <?php endif; ?>
    </article>

    <p class="text-center mt-8"><a href="<?= h(url('/geomancy.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a chart</a></p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
