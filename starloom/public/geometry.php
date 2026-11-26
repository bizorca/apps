<?php
/**
 * Sacred geometry: an overview of the three pieces (the Platonic solids, the
 * drawing meditation, and the personal mandala), and, signed in, "My mandalas".
 *
 *   POST action=rename   rename a saved mandala (id, label)
 *        action=delete   delete a saved mandala (id)
 * Both check that the mandala belongs to the signed-in person.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geometry-pages.php';

$userId = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $userId = (int) getCurrentUserId();
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $db = getDB();
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'rename') {
        $label = as_w_clean_text($_POST['label'] ?? '', 60);
        $st = $db->prepare('SELECT 1 FROM as_mandalas WHERE id = ? AND user_id = ?');
        $st->execute([$id, $userId]);
        if (!$st->fetchColumn()) {
            setFlash('error', 'That mandala was not found.');
        } elseif ($label === '') {
            setFlash('error', 'Give the mandala a label.');
        } else {
            $db->prepare('UPDATE as_mandalas SET label = ? WHERE id = ? AND user_id = ?')->execute([$label, $id, $userId]);
            setFlash('success', 'Renamed to ' . h($label) . '.');
        }
    } elseif ($action === 'delete') {
        $st = $db->prepare('DELETE FROM as_mandalas WHERE id = ? AND user_id = ?');
        $st->execute([$id, $userId]);
        setFlash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Mandala deleted.' : 'That mandala was not found.');
    }
    header('Location: ' . url('/geometry.php') . '#mine', true, 303);
    exit;
}

$mine = $userId ? as_geo_user_mandalas($userId) : [];
$primary = $userId ? as_w_primary_chart($userId) : null;
$figures = as_geo_figures();

$pageTitle = 'Sacred Geometry';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-10">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Sacred geometry</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Shapes to think with</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Three ways in: the five Platonic solids that Plato matched to the elements, a slow compass drawing to breathe with, and a mandala drawn from your own birth chart. The history is real and we say where the modern ideas begin.</p>
    </div>

    <div class="grid md:grid-cols-3 gap-4 mb-12">
        <a href="#solids" class="block bg-white border border-gray-200 rounded-xl p-6 hover:border-brand-400 hover:shadow-sm transition">
            <h2 class="font-bold text-gray-900 mb-1">The Platonic solids</h2>
            <p class="text-sm text-gray-600">Five shapes with identical faces, and Plato's case for building fire, earth, air, and water from them. On your birth chart they are weighted by your elements.</p>
        </a>
        <a href="<?= h(url('/geometry-meditation.php')) ?>" class="block bg-white border border-gray-200 rounded-xl p-6 hover:border-brand-400 hover:shadow-sm transition">
            <h2 class="font-bold text-gray-900 mb-1">Drawing meditation</h2>
            <p class="text-sm text-gray-600">Watch the Vesica Piscis, the Flower of Life, Metatron's Cube, and more draw themselves line by line, with a breath pacer and full screen. No account needed.</p>
        </a>
        <a href="<?= h($primary ? as_geo_mandala_url(as_w_row_to_params($primary)) : url('/birth-chart.php')) ?>" class="block bg-white border border-gray-200 rounded-xl p-6 hover:border-brand-400 hover:shadow-sm transition">
            <h2 class="font-bold text-gray-900 mb-1">Your personal mandala</h2>
            <p class="text-sm text-gray-600"><?= $primary ? 'Drawn from your chart, &ldquo;' . h($primary['label']) . '&rdquo;. ' : 'Make a birth chart, then open its mandala. ' ?>Petals for the signs, jewels for the planets, lines for the closest aspects. Download it as SVG or PNG.</p>
        </a>
    </div>

    <?php if ($userId): ?>
    <section id="mine" class="mb-12 scroll-mt-6" aria-labelledby="mine-h">
        <h2 id="mine-h" class="text-xl font-bold text-gray-900 mb-1">My mandalas</h2>
        <?php if (!$mine): ?>
            <p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">None saved yet. Open a mandala from any birth chart and press "Save this mandala".</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">Saved birth details, redrawn each time you open one.</p>
        <ul class="grid sm:grid-cols-2 gap-3">
            <?php foreach ($mine as $m): $mp = as_w_row_to_params($m); $mid = (int) $m['id']; ?>
            <li class="bg-white border border-gray-200 rounded-xl p-4">
                <a href="<?= h(as_geo_mandala_url($mp)) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h($m['label']) ?></a>
                <p class="text-xs text-gray-500 mt-0.5"><?= h((new DateTimeImmutable($mp['d']))->format('M j, Y')) ?><?= $mp['t'] ? ' &middot; ' . h($mp['t']) : '' ?><?= $mp['place'] !== '' ? ' &middot; ' . h($mp['place']) : '' ?></p>
                <div class="flex flex-wrap items-start gap-x-4 gap-y-2 mt-2 text-sm">
                    <a href="<?= h(as_geo_mandala_url($mp)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Open</a>
                    <details>
                        <summary class="cursor-pointer text-brand-600 hover:text-brand-700">Rename</summary>
                        <form method="POST" action="<?= h(url('/geometry.php')) ?>" class="mt-2 flex gap-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= $mid ?>">
                            <label for="label-<?= $mid ?>" class="sr-only">Label</label>
                            <input type="text" id="label-<?= $mid ?>" name="label" maxlength="60" value="<?= h($m['label']) ?>" class="min-w-0 rounded-lg border border-gray-300 px-2 py-1 text-sm">
                            <button type="submit" class="bg-brand-600 text-white px-3 py-1 rounded-lg text-sm font-semibold hover:bg-brand-700">Save</button>
                        </form>
                    </details>
                    <form method="POST" action="<?= h(url('/geometry.php')) ?>" onsubmit="return confirm('Delete this saved mandala?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $mid ?>">
                        <button type="submit" class="text-red-600 hover:text-red-700">Delete</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section id="solids" class="mb-12 scroll-mt-6" aria-labelledby="solids-h">
        <h2 id="solids-h" class="text-xl font-bold text-gray-900 mb-1">The five Platonic solids</h2>
        <p class="text-sm text-gray-600 mb-4">Tap a solid to read about it. Here all five are shown at the same size; <a class="underline text-brand-700" href="<?= h(url('/birth-chart.php')) ?>">on your birth chart</a> they grow and shrink with your element balance.</p>
        <div class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6"><div id="solids-view"></div></div>
    </section>

    <section class="mb-12" aria-labelledby="figs-h">
        <h2 id="figs-h" class="text-xl font-bold text-gray-900 mb-3">The meditation figures</h2>
        <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($figures as $slug => $f): ?>
            <li><a href="<?= h(url('/geometry-meditation.php') . '?f=' . rawurlencode($slug)) ?>" class="block h-full bg-white border border-gray-200 rounded-xl p-4 hover:border-brand-400 hover:shadow-sm transition">
                <span class="block font-semibold text-gray-900"><?= h($f['name']) ?></span>
                <span class="block text-sm text-gray-600 mt-1"><?= h($f['summary']) ?></span>
            </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<script src="<?= h(url('/js/geometry-solids.js')) ?>"></script>
<script>
SacredSolids.mount(document.getElementById('solids-view'), {elements: {}, solids: <?= json_encode(as_geo_solids(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>, theme: 'light'});
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
