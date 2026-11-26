<?php
/**
 * Saved geomancy readings and the patterns across them (signed in).
 *
 *   GET  ?range=all|90|30   patterns window (the journal always lists every reading)
 *        ?judge=N           journal: only readings with figure N (0-15) as Judge
 *        ?asked=1           journal: only readings with a question
 *        ?page=N            20 readings per page
 *   POST action=note       edit a reading's note   (id, note, back=reading to return to it)
 *        action=delete     delete a reading        (id)
 *
 * Every query is scoped to the signed-in user.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geomancy-pages.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$figures = as_gm_figures();
$houses = as_gm_houses();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/geomancy-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_gm_clean_text((string) ($_POST['note'] ?? ''), AS_GM_NOTE_MAX, true);
        if (as_gm_load($userId, $id)) {
            $db->prepare('UPDATE as_geomancy_readings SET note = ? WHERE id = ? AND user_id = ?')->execute([$note !== '' ? $note : null, $id, $userId]);
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/geomancy-reading.php') . '?id=' . $id : $back . '#reading-' . $id;
        } else {
            setFlash('error', 'That reading was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_geomancy_readings WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Reading deleted.' : 'That reading was not found.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── patterns ───── */

$ranges = ['all' => 'All time', '90' => 'Last 90 days', '30' => 'Last 30 days'];
$range = (string) ($_GET['range'] ?? 'all');
if (!isset($ranges[$range])) $range = 'all';
$since = $range === 'all' ? '' : ' AND created_at >= NOW() - INTERVAL ' . (int) $range . ' DAY';

$stmt = $db->prepare("SELECT mothers, house, judge, right_witness, left_witness, first_house FROM as_geomancy_readings WHERE user_id = ?{$since}");
$stmt->execute([$userId]);
$rows = array_values(array_filter($stmt->fetchAll(), fn($r) => as_gm_decode((string) $r['mothers']) !== null));
$total = count($rows);

$evenFigures = array_values(array_filter(array_keys($figures), fn($id) => $figures[$id]['points'] % 2 === 0));
$byJudge = array_fill_keys($evenFigures, 0);
$byFirst = array_fill_keys(array_keys($figures), 0);
$byNature = ['good' => 0, 'mixed' => 0, 'bad' => 0];
$byHouse = array_fill(0, 13, 0);
$byOutcome = [];
foreach ($rows as $r) {
    $j = (int) $r['judge'];
    if (isset($byJudge[$j])) $byJudge[$j]++;
    $byFirst[(int) $r['first_house']]++;
    $byNature[$figures[$j]['nature']]++;
    $byHouse[(int) $r['house']]++;
    $jd = as_gm_judgment(as_gm_chart(as_gm_decode((string) $r['mothers'])), (int) $r['house']);
    $byOutcome[$jd['headline']] = ($byOutcome[$jd['headline']] ?? 0) + 1;
}
arsort($byOutcome);
uksort($byFirst, fn($a, $b) => [$byFirst[$b], $a] <=> [$byFirst[$a], $b]);
$topFirst = array_slice(array_filter($byFirst), 0, 6, true);

/* ─────────────────────────────────────────────────────────── journal ───── */

$judgeFilter = isset($_GET['judge']) && ctype_digit((string) $_GET['judge']) ? (int) $_GET['judge'] : -1;
if ($judgeFilter < 0 || $judgeFilter > 15) $judgeFilter = -1;
$asked = ($_GET['asked'] ?? '') === '1';
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE user_id = ?';
$params = [$userId];
if ($judgeFilter >= 0) { $where .= ' AND judge = ?'; $params[] = $judgeFilter; }
if ($asked) $where .= " AND question IS NOT NULL AND question <> ''";
$stmt = $db->prepare("SELECT COUNT(*) FROM as_geomancy_readings {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$gmPages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $gmPages);
$stmt = $db->prepare("SELECT * FROM as_geomancy_readings {$where} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$readings = $stmt->fetchAll();

$stmt = $db->prepare('SELECT COUNT(*) FROM as_geomancy_readings WHERE user_id = ?');
$stmt->execute([$userId]);
$everSaved = (int) $stmt->fetchColumn();

function as_gm_history_url(array $q): string {
    if (($q['page'] ?? 1) === 1) unset($q['page']);
    if (($q['judge'] ?? -1) === -1) unset($q['judge']);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== false);
    return url('/geomancy-history.php') . ($q ? '?' . http_build_query($q) : '');
}
function as_gm_pct(float $x): string { return number_format($x * 100, 0) . '%'; }

$pageTitle = 'Geomancy history';
require AS_ROOT . '/templates/header.php';
echo as_gm_css();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Geomancy</p>
            <h1 class="text-3xl font-bold text-gray-900">Your geomancy history</h1>
            <p class="text-gray-600 mt-1">Saved readings, the questions you asked, and the patterns across them.</p>
        </div>
        <a href="<?= h(url('/geomancy.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a chart</a>
    </div>

<?php if ($everSaved === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center mb-5" aria-hidden="true"><?= as_gm_svg(15, 36) ?></div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved readings yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Cast a chart and press "Save this reading" at the bottom. Once you have a few, this page shows which Judges keep turning up.</p>
    </div>
<?php else: ?>

    <section class="mb-12" aria-labelledby="patterns-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 id="patterns-h" class="text-xl font-bold text-gray-900">Patterns</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Time range">
                <?php foreach ($ranges as $key => $label): ?>
                <a href="<?= h(as_gm_history_url(['range' => $key, 'judge' => $judgeFilter, 'asked' => $asked ? '1' : ''])) ?>#patterns-h"
                   class="px-3 py-1.5 rounded-md <?= $key === $range ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($total === 0): ?>
            <p class="bg-white border border-gray-200 rounded-xl p-6 text-gray-600">No saved readings in this period. Try a longer range.</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">
            <?= $total ?> reading<?= $total === 1 ? '' : 's' ?>.
            <?php if ($total < 20): ?>With this few readings, expect the shares below to wander a long way from chance. Patterns start to mean something after a few dozen.<?php endif; ?>
        </p>

        <div class="grid lg:grid-cols-2 gap-4">
            <!-- Judge frequency -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">How often each Judge appears</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Only the eight even-pointed figures can be Judge, and with fair marks each comes up one time in eight (13%). The dark line marks chance.</p>
                <?php $maxShare = max(0.125, ...array_map(fn($c) => $c / $total, array_values($byJudge))); ?>
                <ul class="space-y-2.5">
                    <?php foreach ($byJudge as $id => $cnt): $f = $figures[$id]; $share = $cnt / $total; ?>
                    <li>
                        <div class="flex justify-between text-sm gap-2">
                            <a href="<?= h(as_gm_history_url(['judge' => $id, 'range' => $range])) ?>#readings-h" class="font-medium text-gray-800 hover:text-brand-700 flex items-center gap-2"><?= as_gm_svg($id, 10) ?> <?= h($f['name']) ?> <span class="text-gray-400 font-normal"><?= h($f['english']) ?></span></a>
                            <span class="text-gray-600"><?= $cnt ?> &middot; <?= as_gm_pct($share) ?></span>
                        </div>
                        <div class="relative h-2.5 bg-gray-100 rounded-full mt-1" aria-hidden="true">
                            <div class="h-2.5 rounded-full <?= $f['nature'] === 'good' ? 'bg-emerald-400' : ($f['nature'] === 'bad' ? 'bg-rose-400' : 'bg-amber-400') ?>" style="width: <?= round($share / $maxShare * 100, 1) ?>%"></div>
                            <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: <?= round(0.125 / $maxShare * 100, 1) ?>%"></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="space-y-4">
                <!-- Nature of the Judge, outcomes -->
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h3 class="font-bold text-gray-900">The answers you have had</h3>
                    <p class="text-xs text-gray-500 mt-1 mb-3">By chance, half of all Judges are favorable (Acquisitio, Conjunctio, and both Fortunes), a quarter mixed (Via and Populus), and a quarter unfavorable (Amissio and Carcer).</p>
                    <div class="flex h-3 rounded-full overflow-hidden" aria-hidden="true">
                        <?php foreach (['good' => 'bg-emerald-400', 'mixed' => 'bg-amber-400', 'bad' => 'bg-rose-400'] as $k => $cls): if ($byNature[$k]): ?>
                        <span class="<?= $cls ?>" style="width: <?= round($byNature[$k] / $total * 100, 1) ?>%"></span>
                        <?php endif; endforeach; ?>
                    </div>
                    <p class="text-sm text-gray-700 mt-2">Favorable Judge <?= $byNature['good'] ?>, mixed <?= $byNature['mixed'] ?>, unfavorable <?= $byNature['bad'] ?>.</p>
                    <ul class="text-sm text-gray-700 mt-3 space-y-1">
                        <?php foreach ($byOutcome as $label => $cnt): ?><li class="flex justify-between"><span><?= h($label) ?></span><span class="font-medium"><?= $cnt ?></span></li><?php endforeach; ?>
                    </ul>
                </div>
                <!-- First house -->
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h3 class="font-bold text-gray-900">Your figure in the first house</h3>
                    <p class="text-xs text-gray-500 mt-1 mb-3">The First Mother stands for you. Each of the sixteen comes up about one time in sixteen.</p>
                    <ul class="flex flex-wrap gap-3">
                        <?php foreach ($topFirst as $id => $cnt): ?>
                        <li><a href="<?= h(as_gm_figure_url($id)) ?>" class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2 text-sm hover:bg-brand-50"><?= as_gm_svg($id, 12) ?> <?= h($figures[$id]['name']) ?> <span class="font-semibold"><?= $cnt ?>&times;</span></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php $askedHouses = array_filter($byHouse); arsort($askedHouses); ?>
                    <p class="text-sm text-gray-700 mt-4">You ask most about:
                        <?= h(implode(', ', array_map(fn($hn) => $hn === 0 ? 'general questions' : strtolower($houses[$hn]['label']), array_slice(array_keys($askedHouses), 0, 3)))) ?>.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Question journal -->
    <section aria-labelledby="readings-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2">
            <h2 id="readings-h" class="text-xl font-bold text-gray-900">Question journal</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Which readings">
                <a href="<?= h(as_gm_history_url(['range' => $range, 'judge' => $judgeFilter])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= !$asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All readings</a>
                <a href="<?= h(as_gm_history_url(['range' => $range, 'judge' => $judgeFilter, 'asked' => '1'])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= $asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">With a question</a>
            </div>
        </div>
        <p class="text-sm text-gray-600 mb-4">
            <?php if ($judgeFilter >= 0): ?>
                <?= $listTotal ?> reading<?= $listTotal === 1 ? '' : 's' ?> judged by <strong><?= h($figures[$judgeFilter]['name']) ?></strong>.
                <a href="<?= h(as_gm_history_url(['range' => $range, 'asked' => $asked ? '1' : ''])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a>
            <?php else: ?>
                <?= $listTotal ?> saved, newest first. What you asked, what the sand said, and what you noted.
            <?php endif; ?>
        </p>

        <div class="space-y-4">
            <?php foreach ($readings as $r):
                $rid = (int) $r['id'];
                $mothers = as_gm_decode((string) $r['mothers']);
                if ($mothers === null) continue;
                $chart = as_gm_chart($mothers);
                $hn = as_gm_house_param((int) $r['house']);
                $jd = as_gm_judgment($chart, $hn);
                $jf = $figures[$chart['judge']];
            ?>
            <article id="reading-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex gap-4">
                    <a href="<?= h(url('/geomancy-reading.php') . '?id=' . $rid) ?>" class="flex-shrink-0 w-10 text-center" aria-label="Open this reading"><?= as_gm_svg($chart['judge'], 30) ?></a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <?= $hn ? 'House ' . $hn . ', ' . h(strtolower($houses[$hn]['label'])) : 'General' ?> &middot; <?= h(as_gm_method_name((string) $r['method'])) ?></p>
                        <a href="<?= h(url('/geomancy-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $r['question'] !== null && $r['question'] !== '' ? '&ldquo;' . h($r['question']) . '&rdquo;' : 'No question' ?>
                        </a>
                        <p class="text-sm text-gray-600 mt-0.5"><?= h($jd['headline']) ?> &middot; Judge <?= h($jf['name']) ?>, witnesses <?= h($figures[$chart['right_witness']]['name']) ?> and <?= h($figures[$chart['left_witness']]['name']) ?></p>
                        <?php if ($r['note'] !== null && $r['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($r['note']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $r['note'] ? 'Edit note' : 'Add a note' ?></summary>
                                <form method="POST" action="<?= h(url('/geomancy-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_GM_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $r['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/geomancy-history.php')) ?>" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $rid ?>">
                                <button type="submit" class="text-red-600 hover:text-red-700">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
            <?php if (!$readings): ?><p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">Nothing here yet.</p><?php endif; ?>
        </div>

        <?php if ($gmPages > 1): ?>
        <nav class="flex justify-between items-center mt-6 text-sm" aria-label="Pages">
            <?php if ($page > 1): ?>
                <a href="<?= h(as_gm_history_url(['range' => $range, 'judge' => $judgeFilter, 'asked' => $asked ? '1' : '', 'page' => $page - 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a>
            <?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $gmPages ?></span>
            <?php if ($page < $gmPages): ?>
                <a href="<?= h(as_gm_history_url(['range' => $range, 'judge' => $judgeFilter, 'asked' => $asked ? '1' : '', 'page' => $page + 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a>
            <?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
