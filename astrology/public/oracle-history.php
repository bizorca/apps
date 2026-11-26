<?php
/**
 * Saved Financial Oracle readings, the cards that keep turning up, and the
 * journal (signed in).
 *
 *   GET  ?card=N            list only readings that include card N
 *        ?journal=1         list only readings with a note
 *        ?page=N            20 readings per page
 *   POST action=note       edit a reading's note   (id, note, back=reading to return to it)
 *        action=delete     delete a reading        (id)
 *
 * Every query is scoped to the signed-in user.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/oracle.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$deck = as_or_deck();
$spreads = as_or_spreads();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/oracle-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_or_clean_text((string) ($_POST['note'] ?? ''), AS_OR_NOTE_MAX, true);
        $own = $db->prepare('SELECT 1 FROM as_oracle_readings WHERE id = ? AND user_id = ?');
        $own->execute([$id, $userId]);
        if ($own->fetchColumn()) {
            $db->prepare('UPDATE as_oracle_readings SET note = ? WHERE id = ? AND user_id = ?')
               ->execute([$note !== '' ? $note : null, $id, $userId]);
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/oracle-reading.php') . '?id=' . $id : $back . '#reading-' . $id;
        } else {
            setFlash('error', 'That reading was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_oracle_readings WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Reading deleted.' : 'That reading was not found.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── patterns ───── */

$stmt = $db->prepare('SELECT COUNT(*), COALESCE(SUM(note IS NOT NULL AND note <> \'\'), 0), COALESCE(SUM(spread = \'day\'), 0) FROM as_oracle_readings WHERE user_id = ?');
$stmt->execute([$userId]);
[$readingCount, $noteCount, $dayCount] = array_map('intval', $stmt->fetch(PDO::FETCH_NUM) ?: [0, 0, 0]);

$stmt = $db->prepare(
    'SELECT c.card, COUNT(*) AS n
       FROM as_oracle_reading_cards c JOIN as_oracle_readings r ON r.id = c.reading_id
      WHERE r.user_id = ?
      GROUP BY c.card ORDER BY n DESC, c.card LIMIT 10'
);
$stmt->execute([$userId]);
$top = $stmt->fetchAll();

$stmt = $db->prepare('SELECT COUNT(*) FROM as_oracle_reading_cards c JOIN as_oracle_readings r ON r.id = c.reading_id WHERE r.user_id = ?');
$stmt->execute([$userId]);
$cardCount = (int) $stmt->fetchColumn();

// The card in the last position of the multi-card spreads ("what it is asking of you", "the next step").
$stmt = $db->prepare(
    "SELECT c.card, COUNT(*) AS n
       FROM as_oracle_reading_cards c JOIN as_oracle_readings r ON r.id = c.reading_id
      WHERE r.user_id = ? AND ((r.spread = 'three' AND c.position = 3) OR (r.spread = 'five' AND c.position = 5))
      GROUP BY c.card ORDER BY n DESC, c.card LIMIT 4"
);
$stmt->execute([$userId]);
$asking = $stmt->fetchAll();

/* ───────────────────────────────────────────────────────────── list ───── */

$cardFilter = (int) ($_GET['card'] ?? 0);
if (!isset($deck[$cardFilter])) $cardFilter = 0;
$journalOnly = isset($_GET['journal']);
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE r.user_id = ?';
$params = [$userId];
if ($cardFilter) {
    $where .= ' AND r.id IN (SELECT reading_id FROM as_oracle_reading_cards WHERE card = ?)';
    $params[] = $cardFilter;
}
if ($journalOnly) $where .= " AND r.note IS NOT NULL AND r.note <> ''";

$stmt = $db->prepare("SELECT COUNT(*) FROM as_oracle_readings r {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $pages);
$stmt = $db->prepare("SELECT r.id, r.spread, r.cards, r.day, r.question, r.note, r.created_at FROM as_oracle_readings r {$where}
                       ORDER BY r.created_at DESC, r.id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$readings = $stmt->fetchAll();

function as_or_history_url(array $q): string {
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== 1 && $v !== false);
    return url('/oracle-history.php') . ($q ? '?' . http_build_query($q) : '');
}

$pageTitle = 'Oracle journal';
require AS_ROOT . '/templates/header.php';
echo as_or_css();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Financial Oracle</p>
            <h1 class="text-3xl font-bold text-gray-900">Your oracle journal</h1>
            <p class="text-gray-600 mt-1">Saved readings, what you wrote, and the cards that keep finding you.</p>
        </div>
        <a href="<?= h(url('/oracle.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a card</a>
    </div>

<?php if ($readingCount === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center gap-2 mb-5" aria-hidden="true">
            <div class="w-14"><?= as_or_back() ?></div><div class="w-14"><?= as_or_back() ?></div><div class="w-14"><?= as_or_back() ?></div>
        </div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved readings yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Draw a card (or open the card of the day), write your answer, and press "Save this reading". Once you have a few, this page shows which cards keep turning up.</p>
    </div>
<?php else: ?>

    <section class="mb-12" aria-labelledby="patterns-h">
        <h2 id="patterns-h" class="text-xl font-bold text-gray-900 mb-1">Patterns</h2>
        <p class="text-sm text-gray-600 mb-4"><?= $readingCount ?> saved reading<?= $readingCount === 1 ? '' : 's' ?> (<?= $dayCount ?> card<?= $dayCount === 1 ? '' : 's' ?> of the day), <?= $cardCount ?> card<?= $cardCount === 1 ? '' : 's' ?> in all, <?= $noteCount ?> with a journal note.</p>
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Most drawn cards</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Any one card lands in a single draw about 3% of the time and in a three-card spread about 8%, so a card that keeps coming back is worth a second look.</p>
                <ol class="space-y-2">
                    <?php $maxTop = max(1, (int) ($top[0]['n'] ?? 1)); foreach ($top as $row): $n = (int) $row['card']; ?>
                    <li class="flex items-center gap-3">
                        <span class="w-8 flex-shrink-0"><?= as_or_face($n) ?></span>
                        <span class="flex-1 min-w-0">
                            <a href="<?= h(as_or_history_url(['card' => $n])) ?>#readings-h" class="text-sm text-gray-800 hover:text-brand-700 font-medium"><?= h($deck[$n]['name']) ?></a>
                            <span class="block h-2 bg-gray-100 rounded-full mt-1" aria-hidden="true"><span class="block h-2 rounded-full bg-brand-400" style="width: <?= round((int) $row['n'] / $maxTop * 100, 1) ?>%"></span></span>
                        </span>
                        <span class="w-8 text-right text-sm font-medium text-gray-800"><?= (int) $row['n'] ?>&times;</span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">What your money keeps asking of you</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">The cards that land in the last position of your three-card readings ("what it is asking of you") and check-ins ("the next step").</p>
                <?php if (!$asking): ?>
                    <p class="text-sm text-gray-600">Save a three-card reading or a money check-in to see this.</p>
                <?php else: ?>
                <div class="grid grid-cols-4 gap-3">
                    <?php foreach ($asking as $row): $n = (int) $row['card']; ?>
                    <a href="<?= h(as_or_card_url($n)) ?>" class="block text-center group">
                        <?= as_or_face($n) ?>
                        <span class="block text-xs text-gray-700 group-hover:text-brand-700 mt-1 leading-tight"><?= h($deck[$n]['name']) ?></span>
                        <span class="block text-xs font-semibold text-brand-700"><?= (int) $row['n'] ?>&times;</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section aria-labelledby="readings-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
            <h2 id="readings-h" class="text-xl font-bold text-gray-900">Saved readings and journal</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Show">
                <a href="<?= h(as_or_history_url([])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= !$journalOnly && !$cardFilter ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All</a>
                <a href="<?= h(as_or_history_url(['journal' => '1'])) ?>#readings-h" class="px-3 py-1.5 rounded-md <?= $journalOnly ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">With a journal note</a>
            </div>
        </div>
        <?php if ($cardFilter): ?>
        <p class="text-sm text-gray-600 mb-4">Showing the <?= $listTotal ?> reading<?= $listTotal === 1 ? '' : 's' ?> with <strong><?= h($deck[$cardFilter]['name']) ?></strong>.
            <a href="<?= h(as_or_history_url([])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a></p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4"><?= $listTotal ?> shown, newest first.</p>
        <?php endif; ?>

        <div class="space-y-4">
            <?php foreach ($readings as $r):
                $rid = (int) $r['id'];
                $rcards = as_or_decode((string) $r['spread'], (string) $r['cards'], $r['day'] !== null ? (string) $r['day'] : null) ?? [];
                $spName = $spreads[$r['spread']]['name'] ?? $r['spread'];
                $dayLabel = $r['spread'] === 'day' && $r['day'] ? ' for ' . date('M j', strtotime((string) $r['day'])) : '';
            ?>
            <article id="reading-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                    <a href="<?= h(url('/oracle-reading.php') . '?id=' . $rid) ?>" class="flex flex-wrap gap-1 flex-shrink-0 max-w-full sm:max-w-[15rem]" aria-label="Open this reading">
                        <?php foreach ($rcards as $n): ?><span class="w-11 block"><?= as_or_face($n) ?></span><?php endforeach; ?>
                    </a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <?= h($spName . $dayLabel) ?></p>
                        <a href="<?= h(url('/oracle-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $r['question'] !== null && $r['question'] !== '' ? '&ldquo;' . h($r['question']) . '&rdquo;' : h(implode(', ', array_map(fn($n) => $deck[$n]['name'], $rcards))) ?>
                        </a>
                        <?php if ($r['question'] !== null && $r['question'] !== ''): ?><p class="text-sm text-gray-600 mt-0.5"><?= h(implode(', ', array_map(fn($n) => $deck[$n]['name'], $rcards))) ?></p><?php endif; ?>
                        <?php if ($r['note'] !== null && $r['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($r['note']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $r['note'] ? 'Edit note' : 'Add a journal note' ?></summary>
                                <form method="POST" action="<?= h(url('/oracle-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_OR_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $r['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/oracle-history.php')) ?>" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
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
            <?php if ($page > 1): ?><a href="<?= h(as_or_history_url(['card' => $cardFilter, 'journal' => $journalOnly ? '1' : '', 'page' => $page - 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a><?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= h(as_or_history_url(['card' => $cardFilter, 'journal' => $journalOnly ? '1' : '', 'page' => $page + 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a><?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
