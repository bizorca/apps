<?php
/**
 * Saved Lenormand readings, patterns, and the journal (signed in).
 *
 *   GET  ?card=N            list only readings that include card N (small spreads)
 *        ?journal=1         list only readings with a note
 *        ?page=N            20 readings per page
 *   POST action=note       edit a reading's note   (id, note, back=reading to return to it)
 *        action=delete     delete a reading        (id)
 *
 * Every query is scoped to the signed-in user.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/lenormand.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$deck = as_ln_deck();
$spreads = as_ln_spreads();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/lenormand-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_ln_clean_text((string) ($_POST['note'] ?? ''), AS_LN_NOTE_MAX, true);
        $db->prepare('UPDATE as_lenormand_readings SET note = ? WHERE id = ? AND user_id = ?')
           ->execute([$note !== '' ? $note : null, $id, $userId]);
        $own = $db->prepare('SELECT 1 FROM as_lenormand_readings WHERE id = ? AND user_id = ?');
        $own->execute([$id, $userId]);
        if ($own->fetchColumn()) {
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/lenormand-reading.php') . '?id=' . $id : $back . '#reading-' . $id;
        } else {
            setFlash('error', 'That reading was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_lenormand_readings WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Reading deleted.' : 'That reading was not found.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── patterns ───── */

$stmt = $db->prepare('SELECT COUNT(*) FROM as_lenormand_readings WHERE user_id = ?');
$stmt->execute([$userId]);
$everSaved = (int) $stmt->fetchColumn();

// Most drawn, from the small spreads only: a Grand Tableau holds every card.
$stmt = $db->prepare(
    "SELECT c.card, COUNT(*) AS n
       FROM as_lenormand_reading_cards c JOIN as_lenormand_readings r ON r.id = c.reading_id
      WHERE r.user_id = ? AND r.spread <> 'gt'
      GROUP BY c.card ORDER BY n DESC, c.card LIMIT 10"
);
$stmt->execute([$userId]);
$top = $stmt->fetchAll();

$stmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(spread = 'gt'), 0) FROM as_lenormand_readings WHERE user_id = ?");
$stmt->execute([$userId]);
[$readingCount, $gtCount] = array_map('intval', $stmt->fetch(PDO::FETCH_NUM) ?: [0, 0]);

$stmt = $db->prepare(
    "SELECT COUNT(*) FROM as_lenormand_reading_cards c JOIN as_lenormand_readings r ON r.id = c.reading_id
      WHERE r.user_id = ? AND r.spread <> 'gt'"
);
$stmt->execute([$userId]);
$smallCards = (int) $stmt->fetchColumn();

// Grand Tableaux: the cards that touch the significator most often, and the houses it lands in.
$touchCount = [];
$sigHouses = [];
$stmt = $db->prepare("SELECT cards, significator FROM as_lenormand_readings WHERE user_id = ? AND spread = 'gt' ORDER BY created_at DESC LIMIT 200");
$stmt->execute([$userId]);
foreach ($stmt->fetchAll() as $row) {
    $cards = as_ln_decode('gt', (string) $row['cards']);
    if ($cards === null) continue;
    $an = as_ln_gt_analysis($cards, as_ln_sig($row['significator']));
    $sigHouses[$an['house']] = ($sigHouses[$an['house']] ?? 0) + 1;
    foreach (array_keys($an['touching']) as $p) {
        $touchCount[$cards[$p]] = ($touchCount[$cards[$p]] ?? 0) + 1;
    }
}
arsort($touchCount);
arsort($sigHouses);
$touchTop = array_slice($touchCount, 0, 8, true);

/* ───────────────────────────────────────────────────────────── list ───── */

$cardFilter = (int) ($_GET['card'] ?? 0);
if (!isset($deck[$cardFilter])) $cardFilter = 0;
$journalOnly = isset($_GET['journal']);
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE r.user_id = ?';
$params = [$userId];
if ($cardFilter) {
    $where .= " AND r.spread <> 'gt' AND r.id IN (SELECT reading_id FROM as_lenormand_reading_cards WHERE card = ?)";
    $params[] = $cardFilter;
}
if ($journalOnly) $where .= " AND r.note IS NOT NULL AND r.note <> ''";

$stmt = $db->prepare("SELECT COUNT(*) FROM as_lenormand_readings r {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $pages);
$stmt = $db->prepare("SELECT r.id, r.spread, r.cards, r.significator, r.question, r.note, r.created_at FROM as_lenormand_readings r {$where}
                       ORDER BY r.created_at DESC, r.id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$readings = $stmt->fetchAll();

function as_ln_history_url(array $q): string {
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== 1 && $v !== false);
    return url('/lenormand-history.php') . ($q ? '?' . http_build_query($q) : '');
}

$pageTitle = 'Lenormand history';
require AS_ROOT . '/templates/header.php';
echo as_ln_css();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Lenormand</p>
            <h1 class="text-3xl font-bold text-gray-900">Your Lenormand history</h1>
            <p class="text-gray-600 mt-1">Saved readings, your journal, and the cards that keep turning up.</p>
        </div>
        <a href="<?= h(url('/lenormand.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a reading</a>
    </div>

<?php if ($everSaved === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center gap-2 mb-5" aria-hidden="true">
            <div class="w-14"><?= as_ln_back() ?></div><div class="w-14"><?= as_ln_back() ?></div><div class="w-14"><?= as_ln_back() ?></div>
        </div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved readings yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Draw a reading and press "Save this reading" at the bottom. Once you have a few, this page shows which cards keep turning up.</p>
    </div>
<?php else: ?>

    <section class="mb-12" aria-labelledby="patterns-h">
        <h2 id="patterns-h" class="text-xl font-bold text-gray-900 mb-1">Patterns</h2>
        <p class="text-sm text-gray-600 mb-4"><?= $readingCount ?> saved reading<?= $readingCount === 1 ? '' : 's' ?>, <?= $gtCount ?> of them Grand Tableau<?= $gtCount === 1 ? '' : 'x' ?>.</p>
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Most drawn cards</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">From your line and box readings (<?= $smallCards ?> cards). A Grand Tableau holds every card, so it is left out. Any one card turns up in a three-card line about 8% of the time.</p>
                <?php if (!$top): ?>
                    <p class="text-sm text-gray-600">Save a line or box reading to start counting.</p>
                <?php else: $maxTop = max(1, (int) $top[0]['n']); ?>
                <ol class="space-y-2">
                    <?php foreach ($top as $row): $n = (int) $row['card']; ?>
                    <li class="flex items-center gap-3">
                        <span class="w-7 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></span>
                        <span class="flex-1 min-w-0">
                            <a href="<?= h(as_ln_history_url(['card' => $n])) ?>#readings-h" class="text-sm text-gray-800 hover:text-brand-700 font-medium"><?= $n ?>. <?= h($deck[$n]['name']) ?></a>
                            <span class="block h-2 bg-gray-100 rounded-full mt-1" aria-hidden="true"><span class="block h-2 rounded-full bg-brand-400" style="width: <?= round((int) $row['n'] / $maxTop * 100, 1) ?>%"></span></span>
                        </span>
                        <span class="w-8 text-right text-sm font-medium text-gray-800"><?= (int) $row['n'] ?>&times;</span>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Closest to you in your Grand Tableaux</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">The cards that most often touch your significator, and the houses it lands in.</p>
                <?php if (!$touchTop): ?>
                    <p class="text-sm text-gray-600">Save a Grand Tableau to see this.</p>
                <?php else: ?>
                <div class="grid grid-cols-4 gap-3">
                    <?php foreach ($touchTop as $n => $cnt): ?>
                    <a href="<?= h(as_ln_card_url($n)) ?>" class="block text-center group">
                        <?= as_ln_face($n, 'mini') ?>
                        <span class="block text-xs text-gray-700 group-hover:text-brand-700 mt-1 leading-tight"><?= h($deck[$n]['name']) ?></span>
                        <span class="block text-xs font-semibold text-brand-700"><?= $cnt ?>&times;</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <p class="text-sm text-gray-700 mt-4"><span class="font-semibold">Your significator's houses:</span>
                    <?= h(implode(', ', array_map(fn($hn, $c) => 'the ' . $deck[$hn]['name'] . ' (' . $c . ')', array_keys(array_slice($sigHouses, 0, 5, true)), array_slice($sigHouses, 0, 5, true)))) ?>.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section aria-labelledby="readings-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
            <h2 id="readings-h" class="text-xl font-bold text-gray-900">Saved readings and journal</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Show">
                <a href="<?= h(as_ln_history_url([])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= !$journalOnly && !$cardFilter ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All</a>
                <a href="<?= h(as_ln_history_url(['journal' => '1'])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= $journalOnly ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">With a journal note</a>
            </div>
        </div>
        <?php if ($cardFilter): ?>
        <p class="text-sm text-gray-600 mb-4">Showing the <?= $listTotal ?> line or box reading<?= $listTotal === 1 ? '' : 's' ?> with <strong><?= h($deck[$cardFilter]['name']) ?></strong>.
            <a href="<?= h(as_ln_history_url([])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a></p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4"><?= $listTotal ?> shown, newest first.</p>
        <?php endif; ?>

        <div class="space-y-4">
            <?php foreach ($readings as $r):
                $rid = (int) $r['id'];
                $rcards = as_ln_decode((string) $r['spread'], (string) $r['cards']) ?? [];
                $isGt = $r['spread'] === 'gt';
                $show = $isGt ? [as_ln_sig($r['significator'])] : $rcards;
                $spName = $spreads[$r['spread']]['name'] ?? $r['spread'];
            ?>
            <article id="reading-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                    <a href="<?= h(url('/lenormand-reading.php') . '?id=' . $rid) ?>" class="flex flex-wrap gap-1 flex-shrink-0 max-w-full sm:max-w-[16rem]" aria-label="Open this reading">
                        <?php foreach ($show as $n): ?><span class="w-10 block"><?= as_ln_face($n, 'mini') ?></span><?php endforeach; ?>
                    </a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <?= h($spName) ?><?= $isGt ? ' for the ' . h($deck[as_ln_sig($r['significator'])]['name']) : '' ?></p>
                        <a href="<?= h(url('/lenormand-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $r['question'] !== null && $r['question'] !== '' ? '&ldquo;' . h($r['question']) . '&rdquo;' : 'No question' ?>
                        </a>
                        <?php if (!$isGt): ?><p class="text-sm text-gray-600 mt-0.5"><?= h(implode(', ', array_map(fn($n) => $deck[$n]['name'], $rcards))) ?></p><?php endif; ?>
                        <?php if ($r['note'] !== null && $r['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($r['note']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $r['note'] ? 'Edit note' : 'Add a journal note' ?></summary>
                                <form method="POST" action="<?= h(url('/lenormand-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_LN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $r['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/lenormand-history.php')) ?>" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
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
        </div>

        <?php if ($pages > 1): ?>
        <nav class="flex justify-between items-center mt-6 text-sm" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= h(as_ln_history_url(['card' => $cardFilter, 'journal' => $journalOnly ? '1' : '', 'page' => $page - 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a><?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= h(as_ln_history_url(['card' => $cardFilter, 'journal' => $journalOnly ? '1' : '', 'page' => $page + 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a><?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
