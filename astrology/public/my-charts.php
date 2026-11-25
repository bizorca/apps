<?php
/**
 * Saved birth charts: open, rename, set primary, delete. Every action checks
 * that the chart belongs to the signed-in person.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';
requireLogin();

$userId = (int) getCurrentUserId();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
        header('Location: ' . url('/my-charts.php'));
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $row = as_w_get_chart($userId, $id);
    $action = (string) ($_POST['action'] ?? '');
    if (!$row) {
        setFlash('error', 'That chart was not found.');
    } elseif ($action === 'primary') {
        as_w_set_primary($userId, $id);
        setFlash('success', h($row['label']) . ' is now your primary chart. Your forecast and horoscope open on it.');
    } elseif ($action === 'rename') {
        $label = as_w_clean_text($_POST['label'] ?? '', 60);
        if ($label === '') {
            setFlash('error', 'Give the chart a label, such as Me or Partner.');
        } else {
            getDB()->prepare('UPDATE as_charts SET label = ? WHERE id = ? AND user_id = ?')->execute([$label, $id, $userId]);
            setFlash('success', 'Renamed to ' . h($label) . '.');
        }
    } elseif ($action === 'delete') {
        $db = getDB();
        $db->beginTransaction();
        $db->prepare('DELETE FROM as_charts WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        if ($row['is_primary']) {
            // Hand primary to the oldest remaining chart.
            $db->prepare('UPDATE as_charts SET is_primary = 1 WHERE user_id = ? ORDER BY id LIMIT 1')->execute([$userId]);
        }
        $db->commit();
        setFlash('success', 'Deleted ' . h($row['label']) . '. Journal check-ins you made with it are kept.');
    }
    header('Location: ' . url('/my-charts.php'));
    exit;
}

$charts = as_w_user_charts($userId);

$pageTitle = 'My Charts';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">My Charts</h1>
            <p class="text-gray-600 mt-1">Your primary chart is the one your forecast, horoscope, and journal open on.</p>
        </div>
        <a href="<?= url('/birth-chart.php') ?>" class="text-center bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">New chart</a>
    </div>

    <?php if (!$charts): ?>
    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center">
        <p class="text-gray-700">No saved charts yet. Make a chart, then press <strong>Save chart</strong> on it.</p>
        <a href="<?= url('/birth-chart.php') ?>" class="inline-block mt-4 text-brand-700 underline font-medium">Make a birth chart</a>
    </div>
    <?php endif; ?>

    <div class="space-y-4">
    <?php foreach ($charts as $r):
        $p = as_w_row_to_params($r);
        $q = as_w_query($p);
        $sun = as_w_sun_sign($p);
        ?>
        <div class="bg-white rounded-xl border <?= $r['is_primary'] ? 'border-brand-300 ring-1 ring-brand-200' : 'border-gray-200' ?> p-5">
            <div class="flex flex-col sm:flex-row sm:items-start gap-3">
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-gray-900 text-lg"><?= h($r['label']) ?>
                        <?php if ($r['is_primary']): ?><span class="ml-1 align-middle text-xs font-semibold bg-brand-100 text-brand-800 px-2 py-0.5 rounded-full">Primary</span><?php endif; ?>
                    </h2>
                    <p class="text-sm text-gray-600">
                        <?= $r['name'] !== '' ? h($r['name']) . ' &middot; ' : '' ?><?= h((new DateTimeImmutable($p['d']))->format('M j, Y')) ?>
                        <?= $p['t'] !== null ? ' at ' . h($p['t']) : ' (time unknown)' ?>
                        &middot; <?= as_w_gh(as_w_sign_glyph($sun)) ?> <?= h($sun) ?> Sun
                    </p>
                    <?php if ($p['place'] !== ''): ?><p class="text-xs text-gray-500 truncate"><?= h($p['place']) ?></p><?php endif; ?>
                </div>
                <div class="flex flex-wrap gap-2 text-sm">
                    <a href="<?= url('/chart.php') . '?' . h($q) ?>" class="px-3 py-1.5 rounded-lg bg-brand-600 text-white hover:bg-brand-700">Open</a>
                    <a href="<?= url('/forecast-personal.php') . '?chart=' . (int) $r['id'] ?>" class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Forecast</a>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3 text-sm">
                <form method="POST" class="flex gap-2 flex-1">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="rename">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <label class="sr-only" for="label-<?= (int) $r['id'] ?>">Label</label>
                    <input type="text" id="label-<?= (int) $r['id'] ?>" name="label" maxlength="60" value="<?= h($r['label']) ?>" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-3 py-1.5">
                    <button class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Rename</button>
                </form>
                <div class="flex gap-2">
                    <?php if (!$r['is_primary']): ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="primary">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Make primary</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm(<?= h(json_encode('Delete the chart "' . $r['label'] . '"? This cannot be undone.')) ?>);">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <?php if ($charts): ?>
    <p class="text-sm text-gray-500 mt-6">Keep a daily check-in from your <a class="underline" href="<?= url('/forecast-personal.php') ?>">daily forecast</a>, then see your patterns on <a class="underline" href="<?= url('/trends.php') ?>">Trends</a>.</p>
    <?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
