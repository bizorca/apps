<?php
/**
 * Saved I Ching casts and the patterns across them (signed in).
 *
 *   GET  ?range=all|90|30   patterns window (the journal always lists every cast)
 *        ?hex=N             journal: only casts with hexagram N (primary or relating)
 *        ?asked=1           journal: only casts with a question
 *        ?page=N            20 casts per page
 *   POST action=note       edit a cast's note   (id, note, back=reading to return to it)
 *        action=delete     delete a cast        (id)
 *
 * Every query is scoped to the signed-in user.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/iching-pages.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$trig = as_ic_trigrams();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/iching-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_ic_clean_text((string) ($_POST['note'] ?? ''), AS_IC_NOTE_MAX, true);
        if (as_ic_load($userId, $id)) {
            $db->prepare('UPDATE as_iching_readings SET note = ? WHERE id = ? AND user_id = ?')->execute([$note !== '' ? $note : null, $id, $userId]);
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/iching-reading.php') . '?id=' . $id : $back . '#cast-' . $id;
        } else {
            setFlash('error', 'That cast was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_iching_readings WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Cast deleted.' : 'That cast was not found.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── patterns ───── */

$ranges = ['all' => 'All time', '90' => 'Last 90 days', '30' => 'Last 30 days'];
$range = (string) ($_GET['range'] ?? 'all');
if (!isset($ranges[$range])) $range = 'all';
$since = $range === 'all' ? '' : ' AND created_at >= NOW() - INTERVAL ' . (int) $range . ' DAY';

$stmt = $db->prepare("SELECT line_values, primary_hex, relating_hex, changing_count FROM as_iching_readings WHERE user_id = ?{$since}");
$stmt->execute([$userId]);
$rows = array_values(array_filter($stmt->fetchAll(), fn($r) => preg_match('/^[6-9]{6}$/', $r['line_values'])));
$total = count($rows);

$byPrimary = [];
$byRelating = [];
$byTrigram = array_fill_keys(array_keys($trig), 0);
$byCount = array_fill(0, 7, 0);
$byPos = array_fill(1, 6, 0);
foreach ($rows as $r) {
    $p = (int) $r['primary_hex'];
    $byPrimary[$p] = ($byPrimary[$p] ?? 0) + 1;
    if ($r['relating_hex'] !== null) $byRelating[(int) $r['relating_hex']] = ($byRelating[(int) $r['relating_hex']] ?? 0) + 1;
    $hx = as_ic_hexagram($p);
    $byTrigram[$hx['lower']]++;
    $byTrigram[$hx['upper']]++;
    $byCount[(int) $r['changing_count']]++;
    foreach (str_split($r['line_values']) as $i => $v) {
        if ($v === '6' || $v === '9') $byPos[$i + 1]++;
    }
}
uksort($byPrimary, fn($a, $b) => [$byPrimary[$b], $a] <=> [$byPrimary[$a], $b]);
$topHex = array_slice($byPrimary, 0, 8, true);

// Changing lines per cast: binomial(6, 1/4) for both methods (each line changes 1 time in 4).
$expectCount = [];
for ($k = 0; $k <= 6; $k++) {
    $c = [1, 6, 15, 20, 15, 6, 1][$k];
    $expectCount[$k] = $c * (0.25 ** $k) * (0.75 ** (6 - $k));
}

/* ─────────────────────────────────────────────────────────── journal ───── */

$hexFilter = (int) ($_GET['hex'] ?? 0);
if ($hexFilter < 1 || $hexFilter > 64) $hexFilter = 0;
$asked = ($_GET['asked'] ?? '') === '1';
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE user_id = ?';
$params = [$userId];
if ($hexFilter) { $where .= ' AND (primary_hex = ? OR relating_hex = ?)'; $params[] = $hexFilter; $params[] = $hexFilter; }
if ($asked) $where .= " AND question IS NOT NULL AND question <> ''";
$stmt = $db->prepare("SELECT COUNT(*) FROM as_iching_readings {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$icPages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $icPages);
$stmt = $db->prepare("SELECT * FROM as_iching_readings {$where} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$casts = $stmt->fetchAll();

$stmt = $db->prepare('SELECT COUNT(*) FROM as_iching_readings WHERE user_id = ?');
$stmt->execute([$userId]);
$everSaved = (int) $stmt->fetchColumn();

function as_ic_history_url(array $q): string {
    if (($q['page'] ?? 1) === 1) unset($q['page']);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 0 && $v !== false);
    return url('/iching-history.php') . ($q ? '?' . http_build_query($q) : '');
}
function as_ic_pct(float $x): string { return number_format($x * 100, 0) . '%'; }

$pageTitle = 'I Ching history';
require AS_ROOT . '/templates/header.php';
echo as_ic_css();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">I Ching</p>
            <h1 class="text-3xl font-bold text-gray-900">Your I Ching history</h1>
            <p class="text-gray-600 mt-1">Saved casts, the questions you asked, and the patterns across them.</p>
        </div>
        <a href="<?= h(url('/iching.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a hexagram</a>
    </div>

<?php if ($everSaved === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center mb-5" aria-hidden="true"><?= as_ic_svg('101010', [], 70) ?></div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved casts yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Cast a hexagram and press "Save this reading" at the bottom. Once you have a few, this page shows which hexagrams and trigrams keep turning up.</p>
    </div>
<?php else: ?>

    <section class="mb-12" aria-labelledby="patterns-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 id="patterns-h" class="text-xl font-bold text-gray-900">Patterns</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Time range">
                <?php foreach ($ranges as $key => $label): ?>
                <a href="<?= h(as_ic_history_url(['range' => $key, 'hex' => $hexFilter, 'asked' => $asked ? '1' : ''])) ?>#patterns-h"
                   class="px-3 py-1.5 rounded-md <?= $key === $range ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($total === 0): ?>
            <p class="bg-white border border-gray-200 rounded-xl p-6 text-gray-600">No saved casts in this period. Try a longer range.</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">
            <?= $total ?> cast<?= $total === 1 ? '' : 's' ?>.
            <?php if ($total < 20): ?>With this few casts, expect the shares below to wander a long way from chance. Patterns start to mean something after a few dozen.<?php endif; ?>
        </p>

        <div class="grid lg:grid-cols-2 gap-4">
            <!-- Most frequent hexagrams -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Most frequent hexagrams</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">As the primary hexagram. Any one hexagram comes up about once in 64 casts, so a repeat is worth a second look.</p>
                <?php $maxTop = max(1, ...array_values($topHex)); ?>
                <ol class="space-y-2.5">
                    <?php foreach ($topHex as $n => $cnt): $hx = as_ic_hexagram($n); ?>
                    <li class="flex items-center gap-3">
                        <span class="w-8 flex-shrink-0"><?= as_ic_svg($hx['lines'], [], 32) ?></span>
                        <span class="flex-1 min-w-0">
                            <a href="<?= h(as_ic_history_url(['hex' => $n, 'range' => $range])) ?>#casts-h" class="text-sm text-gray-800 hover:text-brand-700 font-medium"><?= $n ?>. <?= h($hx['name']) ?></a>
                            <span class="block h-2 bg-gray-100 rounded-full mt-1" aria-hidden="true"><span class="block h-2 rounded-full bg-brand-400" style="width: <?= round($cnt / $maxTop * 100, 1) ?>%"></span></span>
                        </span>
                        <span class="w-16 text-right text-sm text-gray-800"><span class="font-medium"><?= $cnt ?>&times;</span><?php if (!empty($byRelating[$n])): ?><span class="block text-xs text-gray-500">+<?= $byRelating[$n] ?> relating</span><?php endif; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <!-- Trigrams -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">How often each trigram appears</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Upper and lower trigrams of your primary hexagrams, two per cast. The dark line marks chance: Each trigram is one in eight (13%) with either method.</p>
                <?php
                $tTotal = max(1, $total * 2);
                $maxShare = max(0.125, ...array_map(fn($c) => $c / $tTotal, array_values($byTrigram)));
                ?>
                <ul class="space-y-2.5">
                    <?php foreach ($byTrigram as $k => $cnt): $t = $trig[$k]; $share = $cnt / $tTotal; ?>
                    <li>
                        <div class="flex justify-between text-sm gap-2">
                            <span class="font-medium text-gray-800"><span class="ic-glyph" aria-hidden="true"><?= $t['char'] ?></span> <?= h($t['image']) ?> <span class="text-gray-400 font-normal"><?= h($t['pinyin']) ?></span></span>
                            <span class="text-gray-600"><?= $cnt ?> &middot; <?= as_ic_pct($share) ?></span>
                        </div>
                        <div class="relative h-2.5 bg-gray-100 rounded-full mt-1" aria-hidden="true">
                            <div class="h-2.5 rounded-full bg-amber-400" style="width: <?= round($share / $maxShare * 100, 1) ?>%"></div>
                            <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: <?= round(0.125 / $maxShare * 100, 1) ?>%"></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Changing lines -->
            <div class="bg-white border border-gray-200 rounded-xl p-5 lg:col-span-2">
                <h3 class="font-bold text-gray-900">Changing lines</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">How many lines changed in each cast, beside what chance gives (each line changes one time in four with either method).</p>
                <div class="grid sm:grid-cols-2 gap-6">
                    <ul class="space-y-2">
                        <?php $maxC = max(1, ...array_values($byCount)); ?>
                        <?php foreach ($byCount as $k => $cnt): ?>
                        <li class="flex items-center gap-3 text-sm">
                            <span class="w-24 flex-shrink-0 text-gray-700"><?= $k ?> changing</span>
                            <span class="flex-1 h-2.5 bg-gray-100 rounded-full" aria-hidden="true"><span class="block h-2.5 rounded-full bg-brand-400" style="width: <?= round($cnt / $maxC * 100, 1) ?>%"></span></span>
                            <span class="w-24 text-right text-gray-800"><span class="font-medium"><?= $cnt ?></span> <span class="text-xs text-gray-400">(chance <?= $expectCount[$k] < 0.01 ? '&lt;1' : number_format($expectCount[$k] * 100, 0) ?>%)</span></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <div>
                        <p class="text-sm text-gray-700 mb-2">Which lines changed most</p>
                        <?php $maxP = max(1, ...array_values($byPos)); ?>
                        <ul class="space-y-2">
                            <?php for ($pos = 6; $pos >= 1; $pos--): ?>
                            <li class="flex items-center gap-3 text-sm">
                                <span class="w-14 flex-shrink-0 text-gray-700">Line <?= $pos ?></span>
                                <span class="flex-1 h-2.5 bg-gray-100 rounded-full" aria-hidden="true"><span class="block h-2.5 rounded-full bg-amber-400" style="width: <?= round($byPos[$pos] / $maxP * 100, 1) ?>%"></span></span>
                                <span class="w-8 text-right font-medium text-gray-800"><?= $byPos[$pos] ?></span>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Question journal -->
    <section aria-labelledby="casts-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2">
            <h2 id="casts-h" class="text-xl font-bold text-gray-900">Question journal</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Which casts">
                <a href="<?= h(as_ic_history_url(['range' => $range, 'hex' => $hexFilter])) ?>#casts-h" class="px-3 py-1.5 rounded-md <?= !$asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All casts</a>
                <a href="<?= h(as_ic_history_url(['range' => $range, 'hex' => $hexFilter, 'asked' => '1'])) ?>#casts-h" class="px-3 py-1.5 rounded-md <?= $asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">With a question</a>
            </div>
        </div>
        <p class="text-sm text-gray-600 mb-4">
            <?php if ($hexFilter): ?>
                <?= $listTotal ?> cast<?= $listTotal === 1 ? '' : 's' ?> with <strong><?= $hexFilter ?>. <?= h(as_ic_hexagram($hexFilter)['name']) ?></strong>.
                <a href="<?= h(as_ic_history_url(['range' => $range, 'asked' => $asked ? '1' : ''])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a>
            <?php else: ?>
                <?= $listTotal ?> saved, newest first. What you asked, what came, and what you noted.
            <?php endif; ?>
        </p>

        <div class="space-y-4">
            <?php foreach ($casts as $r):
                $rid = (int) $r['id'];
                $cast = as_ic_decode((string) $r['line_values'], (string) $r['method']);
                if (!$cast) continue;
                $p = as_ic_hexagram($cast['primary']);
                $rl = $cast['relating'] ? as_ic_hexagram($cast['relating']) : null;
            ?>
            <article id="cast-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex gap-4">
                    <a href="<?= h(url('/iching-reading.php') . '?id=' . $rid) ?>" class="flex-shrink-0 w-12 sm:w-14" aria-label="Open this cast"><?= as_ic_svg($p['lines'], $cast['changing'], 56) ?></a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <?= h(as_ic_method_name($cast['method'])) ?> &middot; <?= count($cast['changing']) ?> changing</p>
                        <a href="<?= h(url('/iching-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $r['question'] !== null && $r['question'] !== '' ? '&ldquo;' . h($r['question']) . '&rdquo;' : 'No question' ?>
                        </a>
                        <p class="text-sm text-gray-600 mt-0.5"><?= $p['number'] ?>. <?= h($p['name']) ?><?= $rl ? ' &rarr; ' . $rl['number'] . '. ' . h($rl['name']) : '' ?></p>
                        <?php if ($r['note'] !== null && $r['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($r['note']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $r['note'] ? 'Edit note' : 'Add a note' ?></summary>
                                <form method="POST" action="<?= h(url('/iching-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_IC_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $r['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/iching-history.php')) ?>" onsubmit="return confirm('Delete this cast? This cannot be undone.');">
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
            <?php if (!$casts): ?><p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">Nothing here yet.</p><?php endif; ?>
        </div>

        <?php if ($icPages > 1): ?>
        <nav class="flex justify-between items-center mt-6 text-sm" aria-label="Pages">
            <?php if ($page > 1): ?>
                <a href="<?= h(as_ic_history_url(['range' => $range, 'hex' => $hexFilter, 'asked' => $asked ? '1' : '', 'page' => $page - 1])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a>
            <?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $icPages ?></span>
            <?php if ($page < $icPages): ?>
                <a href="<?= h(as_ic_history_url(['range' => $range, 'hex' => $hexFilter, 'asked' => $asked ? '1' : '', 'page' => $page + 1])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a>
            <?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
