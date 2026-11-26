<?php
/**
 * One rune: the stave upright and merkstave, its names and sound, the rune
 * poem stanzas in the original with our translation, the meanings, and what
 * is known of its history.
 *   ?r=fehu   (a number 1-24 works too)
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/runes-pages.php';

$key = (string) ($_GET['r'] ?? '');
$n = ctype_digit($key) ? (int) $key : (int) as_rn_by_slug($key);
if ($n < 1 || $n > 24) {
    http_response_code(404);
    $pageTitle = 'Rune not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">There is no rune by that name</h1>'
       . '<p class="text-gray-600 mb-6">The Elder Futhark has 24 runes, from Fehu to Othala.</p>'
       . '<a href="' . h(url('/runes-list.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">See all 24 &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}
$r = as_rn_rune($n);
$aett = as_rn_aetts()[$r['aett']];
$userId = getCurrentUserId();
$times = $userId ? as_rn_times_drawn($userId, $n) : null;
$certain = ['firm' => 'Firm: the Old English, Norse, and Gothic names agree.', 'likely' => 'Likely, though the traditions differ in places.', 'uncertain' => 'Uncertain: scholars disagree about the name or its meaning.'];

$pageTitle = $r['name'] . ' (rune)';
require AS_ROOT . '/templates/header.php';
echo as_rn_defs();
?>

<div class="max-w-3xl mx-auto">
    <p class="text-sm mb-4"><a href="<?= h(url('/runes-list.php')) ?>" class="text-brand-600 hover:text-brand-700">&larr; All 24 runes</a></p>

    <article class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
        <div class="flex flex-col sm:flex-row gap-6 sm:gap-8 items-center sm:items-start">
            <div class="flex-shrink-0 flex gap-4 items-end">
                <figure class="w-28 text-center"><?= as_rn_tile($n, false, 112) ?><figcaption class="text-xs text-gray-500 mt-1">Upright</figcaption></figure>
                <?php if ($r['reversible']): ?>
                <figure class="w-20 text-center"><?= as_rn_tile($n, true, 80) ?><figcaption class="text-xs text-gray-500 mt-1">Merkstave</figcaption></figure>
                <?php endif; ?>
            </div>
            <div class="min-w-0 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Rune <?= $n ?> &middot; <?= h($aett['name']) ?>, <?= (int) $r['aett_pos'] ?> of 8</p>
                <h1 class="text-3xl font-bold text-gray-900 mt-1"><?= h($r['name']) ?> <span class="rn-char text-2xl text-gray-400 align-middle" aria-hidden="true"><?= $r['char'] ?></span></h1>
                <p class="text-gray-600 mt-1"><?= h($r['gloss']) ?></p>
                <div class="flex flex-wrap gap-1.5 mt-3 justify-center sm:justify-start"><?= as_rn_chips($r['keywords']) ?></div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 mt-4 text-sm text-left">
                    <div><dt class="text-xs text-gray-500">Sound</dt><dd class="text-gray-900"><?= h($r['sound']) ?></dd></div>
                    <div><dt class="text-xs text-gray-500">Reconstructed name</dt><dd class="text-gray-900 italic"><?= h($r['pgmc']) ?></dd></div>
                    <div><dt class="text-xs text-gray-500">Old English</dt><dd class="text-gray-900 italic" lang="ang"><?= h($r['oe']) ?></dd></div>
                    <div><dt class="text-xs text-gray-500">Old Norse</dt><dd class="text-gray-900"><?= $r['on'] !== null ? '<i lang="non">' . h($r['on']) . '</i>' : '<span class="text-gray-500">not in the Younger Futhark</span>' ?></dd></div>
                    <div><dt class="text-xs text-gray-500">Gothic letter name</dt><dd class="text-gray-900"><?= $r['gothic'] !== null ? '<i>' . h($r['gothic']) . '</i>' : '<span class="text-gray-500">no clear match</span>' ?></dd></div>
                    <div><dt class="text-xs text-gray-500">How sure the name is</dt><dd class="text-gray-900"><?= h(ucfirst($r['certain'])) ?></dd></div>
                </dl>
            </div>
        </div>

        <?php if ($times && ($times['upright'] || $times['merk'])): ?>
        <p class="mt-5 text-sm text-brand-800 bg-brand-50 border border-brand-100 rounded-lg px-4 py-2">
            In your saved casts: <?= $times['upright'] + $times['merk'] ?> time<?= $times['upright'] + $times['merk'] === 1 ? '' : 's' ?><?= $times['merk'] ? ' (' . $times['merk'] . ' merkstave)' : '' ?>.
            <a href="<?= h(url('/runes-history.php') . '?r=' . rawurlencode($r['slug'])) ?>#casts-h" class="underline font-medium">See them</a>
        </p>
        <?php endif; ?>

        <div class="mt-8 space-y-6">
            <section>
                <h2 class="font-bold text-gray-900">Upright</h2>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($r['upright']) ?></p>
            </section>
            <section>
                <h2 class="font-bold text-gray-900">Merkstave</h2>
                <?php if ($r['reversible']): ?>
                    <div class="flex flex-wrap gap-1.5 mt-2"><?= as_rn_chips($r['merk_keywords'], true) ?></div>
                    <p class="text-gray-700 leading-relaxed mt-2"><?= h($r['merkstave']) ?></p>
                <?php else: ?>
                    <p class="text-gray-700 leading-relaxed mt-1"><?= h($r['name']) ?> looks exactly the same turned upside down, so there is no way to tell which way up it landed. It is always read upright.</p>
                <?php endif; ?>
            </section>
            <p class="text-gray-600 italic border-l-4 border-brand-200 pl-4"><?= h($r['ask']) ?></p>
        </div>

        <!-- The poems -->
        <section class="mt-10 pt-6 border-t border-gray-100" aria-labelledby="poems-h">
            <h2 id="poems-h" class="font-bold text-gray-900">In the rune poems</h2>
            <p class="text-sm text-gray-500 mt-1">The original text, with our own line-by-line translation.<?= count($r['poems']) === 1 ? ' The Norse poems cover only the 16 runes of the later Younger Futhark, so this rune appears in the Old English poem alone.' : '' ?></p>
            <div class="mt-4 space-y-5">
                <?php foreach ($r['poems'] as $key => $st): [$pname, $pdate] = AS_RN_POEM_NAMES[$key]; ?>
                <figure class="rounded-xl bg-stone-50 border border-stone-200 p-4 sm:p-5">
                    <figcaption class="text-xs font-semibold uppercase tracking-wide text-stone-600"><?= h($pname) ?> <span class="font-normal normal-case tracking-normal text-stone-500">&middot; <?= h($pdate) ?></span></figcaption>
                    <div class="grid sm:grid-cols-2 gap-3 sm:gap-6 mt-3">
                        <blockquote class="rn-orig text-gray-800 italic leading-relaxed" lang="<?= $key === 'oe' ? 'ang' : 'non' ?>">
                            <?php foreach ($st['lines'] as $line): ?><span class="block"><?= h($line) ?></span><?php endforeach; ?>
                            <?php if (!empty($st['gloss'])): ?><span class="block text-sm text-stone-500 mt-1 not-italic"><?= h($st['gloss']) ?></span><?php endif; ?>
                        </blockquote>
                        <p class="text-gray-700 leading-relaxed">
                            <?php foreach ($st['trans'] as $line): ?><span class="block"><?= h($line) ?></span><?php endforeach; ?>
                        </p>
                    </div>
                </figure>
                <?php endforeach; ?>
                <?php if (isset($r['poems']['is'])): ?>
                <p class="text-xs text-gray-500">The Icelandic stanzas end with a Latin word for the rune and a poetic word for "chieftain" that alliterates with it, shown under the original.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="mt-8 pt-6 border-t border-gray-100" aria-labelledby="lore-h">
            <h2 id="lore-h" class="font-bold text-gray-900">What is known</h2>
            <p class="text-gray-700 leading-relaxed mt-1"><?= h($r['lore']) ?></p>
            <p class="text-sm text-gray-500 mt-3">Name reconstruction: <?= h($certain[$r['certain']]) ?> The upright and merkstave meanings above are modern readings built on the name and the poems.</p>
        </section>
    </article>

    <nav class="flex justify-between mt-6 text-sm" aria-label="Neighboring runes">
        <?php if ($n > 1): $p = as_rn_rune($n - 1); ?><a href="<?= h(as_rn_rune_url($n - 1)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= h($p['name']) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($n < 24): $x = as_rn_rune($n + 1); ?><a href="<?= h(as_rn_rune_url($n + 1)) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right"><?= h($x['name']) ?> &rarr;</a><?php endif; ?>
    </nav>
    <p class="text-center mt-8"><a href="<?= h(url('/runes.php')) ?>" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast the runes</a></p>
    <p class="text-center text-sm text-gray-500 mt-3 italic">For reflection, not prediction.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
