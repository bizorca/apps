<?php
/**
 * A personal mandala drawn from a birth chart, using the same URL parameters
 * as chart.php (see includes/western-chart.php), so it needs no session.
 * SVG and PNG downloads happen in the browser (public/js/geometry-mandala.js).
 *
 * POST saves the birth details and a label to as_mandalas (never the image).
 * Signed out: held as as_pending_mandala and claimed by auth-return.php.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geometry-pages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parsed = as_w_parse_params($_POST);
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? '')) || !$parsed['params']) {
        setFlash('error', $parsed['params'] ? 'That form expired. Please try saving again.' : 'Those birth details could not be saved. Please make the chart again.');
        header('Location: ' . ($parsed['params'] ? as_geo_mandala_url($parsed['params']) : url('/birth-chart.php')), true, 303);
        exit;
    }
    $p = $parsed['params'];
    $label = as_w_clean_text($_POST['label'] ?? '', 60);
    $userId = getCurrentUserId();
    if (!$userId) {
        tl_session(true);
        $_SESSION['as_pending_mandala'] = ['params' => $p, 'label' => $label];
        $intent = ($_POST['intent'] ?? '') === 'login' ? 'login' : 'register';
        header('Location: ' . authUrl($intent, as_geo_mandala_url($p)), true, 303);
        exit;
    }
    $id = as_geo_save_mandala($userId, $p, $label);
    setFlash($id ? 'success' : 'error', $id
        ? 'Mandala saved. Find it any time under My mandalas on the <a class="underline" href="' . h(url('/geometry.php')) . '#mine">sacred geometry page</a>.'
        : 'You have reached the limit of ' . AS_GEO_MAX_MANDALAS . ' saved mandalas. Delete one to save another.');
    header('Location: ' . as_geo_mandala_url($p), true, 303);
    exit;
}

$parsed = as_w_parse_params($_GET);
if (!$parsed['params']) {
    $back = array_intersect_key($_GET, array_flip(['n', 'd', 't', 'tu', 'place', 'hs']));
    header('Location: ' . url('/birth-chart.php') . '?' . http_build_query($back + ['err' => 'input']));
    exit;
}
$p = $parsed['params'];
$c = as_w_compute($p);
$known = $c['time_known'];
$data = as_geo_mandala_data($c['chart'], $known);
$note = as_geo_mandala_note();
$userId = getCurrentUserId();
$saved = $userId ? as_geo_find_mandala($userId, $p) : null;

$name = $p['n'];
$title = $name !== '' ? $name . "'s Mandala" : 'Your Mandala';
$birthDate = (new DateTimeImmutable($p['d']))->format('F j, Y');
$chartUrl = url('/chart.php') . '?' . as_w_query($p);

$pageTitle = $title;
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Sacred geometry</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900"><?= h($title) ?></h1>
        <p class="mt-2 text-gray-600"><?= h($birthDate) ?> &middot; <?= $known ? h($p['t']) : 'birth time unknown' ?><?php if ($p['place'] !== ''): ?> &middot; <?= h($p['place']) ?><?php endif; ?></p>
        <p class="mt-1 text-sm"><a href="<?= h($chartUrl) ?>" class="text-brand-600 hover:text-brand-700 underline">Back to the birth chart</a></p>
    </div>

    <div id="mandala" class="mb-8"><p class="text-center text-gray-500 text-sm">Drawing your mandala&hellip;</p></div>
    <noscript><p class="text-center text-sm text-gray-600 mb-8">The mandala is drawn in your browser, so it needs JavaScript.</p></noscript>

    <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 mb-6">
        <?php if ($saved): ?>
            <p class="text-sm text-green-800 bg-green-50 border border-green-200 px-4 py-2.5 rounded-lg">Saved as &ldquo;<?= h($saved['label']) ?>&rdquo; &middot; <a href="<?= h(url('/geometry.php')) ?>#mine" class="underline">My mandalas</a></p>
        <?php else: ?>
        <form method="POST" action="<?= h(url('/mandala.php')) ?>">
            <?= csrfField() ?>
            <?php foreach (['n', 'd', 't', 'lat', 'lon', 'tz', 'place', 'hs'] as $k): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= h((string) ($p[$k] ?? '')) ?>">
            <?php endforeach; ?>
            <h2 class="text-lg font-bold text-gray-900">Save this mandala</h2>
            <p class="text-sm text-gray-600 mt-1">Saving keeps the birth details and a label, so you can open it again from any device. The same details always draw the same mandala.</p>
            <div class="flex flex-col sm:flex-row gap-2 mt-4">
                <label for="label" class="sr-only">Label</label>
                <input type="text" id="label" name="label" maxlength="60" placeholder="Label, e.g. Mine or Mom's" class="flex-1 rounded-lg border border-gray-300 px-3 py-2.5 text-sm">
                <?php if ($userId): ?>
                <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save this mandala</button>
                <?php else: ?>
                <button type="submit" name="intent" value="register" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save (free account)</button>
                <button type="submit" name="intent" value="login" class="bg-white border border-brand-300 text-brand-700 px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Sign in and save</button>
                <?php endif; ?>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <section class="bg-amber-50 border border-amber-200 rounded-2xl p-5 sm:p-6 text-amber-950" aria-labelledby="note-h">
        <h2 id="note-h" class="font-bold"><?= h($note['title']) ?></h2>
        <?php foreach ($note['paragraphs'] as $para): ?>
        <p class="text-sm leading-relaxed mt-2"><?= h($para) ?></p>
        <?php endforeach; ?>
    </section>

    <p class="text-center mt-8 text-sm">
        <a href="<?= h(url('/geometry.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">More sacred geometry</a>
        &middot; <a href="<?= h(url('/geometry-meditation.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Drawing meditation</a>
    </p>
</div>

<script src="<?= h(url('/js/geometry-mandala.js')) ?>"></script>
<script>
SacredMandala.mount(document.getElementById('mandala'), <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>, {theme: 'light', filename: <?= json_encode(as_geo_mandala_filename($p)) ?>});
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
