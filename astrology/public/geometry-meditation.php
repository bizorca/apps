<?php
/**
 * Sacred geometry drawing meditation: the five figures with a chooser, a
 * breath pacer, and full screen (public/js/geometry-meditation.js). No account.
 *   ?f=vesica-piscis | seed-of-life | flower-of-life | metatrons-cube | golden-spiral
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geometry-content.php';

$figures = as_geo_figures();
$f = (string) ($_GET['f'] ?? 'flower-of-life');
if (!isset($figures[$f])) $f = 'flower-of-life';

$pageTitle = 'Drawing Meditation';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Sacred geometry</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Drawing meditation</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Each figure draws itself the way it was first made, with a compass and a straightedge. Turn on the breath pacer to draw on the inhale and rest on the exhale, or go full screen and simply watch.</p>
    </div>

    <div id="meditation" class="mb-8"></div>
    <noscript><p class="text-center text-sm text-gray-600 mb-8">The drawing runs in your browser, so it needs JavaScript.</p></noscript>

    <p class="text-center text-sm">
        <a href="<?= h(url('/geometry.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Sacred geometry</a>
        &middot; <a href="<?= h(url('/meditations.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Five element meditations</a>
    </p>
</div>

<script src="<?= h(url('/js/geometry-meditation.js')) ?>"></script>
<script>
SacredMeditation.mount(document.getElementById('meditation'), {figure: <?= json_encode($f) ?>, breath: true, chooser: true, theme: 'light', figures: <?= json_encode($figures, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>});
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
