<?php
/**
 * Saved tarot readings and trends (signed in).
 *
 *   GET  ?range=all|90|30   trends window (the list always shows every reading)
 *        ?card=<slug>       list only readings that include this card
 *        ?page=N            20 readings per page
 *   POST action=note       edit a reading's note   (id, note, back=reading to return to it)
 *        action=delete     delete a reading        (id)
 *
 * Every query is scoped to the signed-in user, so nobody can see, edit, or
 * delete another person's reading.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/tarot.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$deck = as_tarot_deck();
$spreads = as_tarot_spreads();
$groups = as_tarot_groups();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/tarot-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_tarot_clean_text((string) ($_POST['note'] ?? ''), AS_TAROT_NOTE_MAX, true);
        $stmt = $db->prepare('UPDATE as_tarot_readings SET note = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$note !== '' ? $note : null, $id, $userId]);
        $own = $db->prepare('SELECT 1 FROM as_tarot_readings WHERE id = ? AND user_id = ?');
        $own->execute([$id, $userId]);
        if ($own->fetchColumn()) {
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/tarot-reading.php') . '?id=' . $id : $back . '#reading-' . $id;
        } else {
            setFlash('error', 'That reading was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_tarot_readings WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Reading deleted.' : 'That reading was not found.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ───────────────────────────────────────────────────────────── trends ───── */

$ranges = ['all' => 'All time', '90' => 'Last 90 days', '30' => 'Last 30 days'];
$range = (string) ($_GET['range'] ?? 'all');
if (!isset($ranges[$range])) $range = 'all';
$since = $range === 'all' ? '' : ' AND r.created_at >= NOW() - INTERVAL ' . (int) $range . ' DAY';

$stmt = $db->prepare(
    "SELECT r.id, DATE_FORMAT(r.created_at, '%Y-%m') AS ym, c.slug, c.reversed
       FROM as_tarot_readings r JOIN as_tarot_reading_cards c ON c.reading_id = r.id
      WHERE r.user_id = ?{$since}"
);
$stmt->execute([$userId]);
$rows = array_filter($stmt->fetchAll(), fn($row) => isset($deck[$row['slug']]));

$totalCards = count($rows);
$readingMonths = [];   // reading id => Y-m
$bySlug = [];
$byGroup = array_fill_keys(array_keys($groups), 0);
$reversedCount = 0;
foreach ($rows as $row) {
    $readingMonths[(int) $row['id']] = $row['ym'];
    $bySlug[$row['slug']] = ($bySlug[$row['slug']] ?? 0) + 1;
    $byGroup[as_tarot_group_of($deck[$row['slug']])]++;
    $reversedCount += (int) $row['reversed'];
}
$totalReadings = count($readingMonths);

// Most drawn: count, then deck order for ties.
$order = array_flip(array_keys($deck));
uksort($bySlug, fn($a, $b) => [$bySlug[$b], $order[$a]] <=> [$bySlug[$a], $order[$b]]);
$top = array_slice($bySlug, 0, 10, true);

// Cards that keep coming back: 3+ times in the last 90 days, whatever the range.
$stmt = $db->prepare(
    "SELECT c.slug, COUNT(*) AS n
       FROM as_tarot_readings r JOIN as_tarot_reading_cards c ON c.reading_id = r.id
      WHERE r.user_id = ? AND r.created_at >= NOW() - INTERVAL 90 DAY
      GROUP BY c.slug HAVING n >= 3 ORDER BY n DESC, c.slug"
);
$stmt->execute([$userId]);
$recurring = array_filter($stmt->fetchAll(), fn($row) => isset($deck[$row['slug']]));

// Month by month, from the first month with a reading (at most the last 24) to this month.
$months = [];
if ($readingMonths) {
    $perMonth = array_count_values($readingMonths);
    $thisMonth = (string) $db->query("SELECT DATE_FORMAT(NOW(), '%Y-%m')")->fetchColumn();
    $cursor = new DateTimeImmutable(min($readingMonths) . '-01');
    $end = new DateTimeImmutable($thisMonth . '-01');
    if ($cursor < $end->modify('-23 months')) $cursor = $end->modify('-23 months');
    while ($cursor <= $end) {
        $ym = $cursor->format('Y-m');
        $months[$ym] = $perMonth[$ym] ?? 0;
        $cursor = $cursor->modify('+1 month');
    }
}

/** Two standard deviations of a share over $n draws: outside this is more than chance usually gives. */
function as_tarot_beyond_chance(int $count, int $n, float $p): string {
    if ($n < 20) return '';
    $sd = sqrt($p * (1 - $p) / $n);
    $share = $count / $n;
    if ($share > $p + 2 * $sd) return 'more than chance';
    if ($share < $p - 2 * $sd) return 'less than chance';
    return '';
}

/* ───────────────────────────────────────────────────────────── list ───── */

$cardFilter = (string) ($_GET['card'] ?? '');
if (!isset($deck[$cardFilter])) $cardFilter = '';
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE r.user_id = ?';
$params = [$userId];
if ($cardFilter !== '') {
    $where .= ' AND r.id IN (SELECT reading_id FROM as_tarot_reading_cards WHERE slug = ?)';
    $params[] = $cardFilter;
}
$stmt = $db->prepare("SELECT COUNT(*) FROM as_tarot_readings r {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $pages);

$stmt = $db->prepare("SELECT r.id, r.spread, r.question, r.note, r.created_at FROM as_tarot_readings r {$where}
                       ORDER BY r.created_at DESC, r.id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$readings = $stmt->fetchAll();
$cardsFor = as_tarot_cards_for(array_map(fn($r) => (int) $r['id'], $readings));

$stmt = $db->prepare('SELECT COUNT(*) FROM as_tarot_readings WHERE user_id = ?');
$stmt->execute([$userId]);
$everSaved = (int) $stmt->fetchColumn();

function as_tarot_history_url(array $q): string {
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 1);
    return url('/tarot-history.php') . ($q ? '?' . http_build_query($q) : '');
}

function as_tarot_pct(float $x): string {
    return number_format($x * 100, 0) . '%';
}

$pageTitle = 'Tarot history';
require AS_ROOT . '/templates/header.php';
echo as_tarot_css();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Tarot</p>
            <h1 class="text-3xl font-bold text-gray-900">Your tarot history</h1>
            <p class="text-gray-600 mt-1">Saved readings, and the patterns across them.</p>
        </div>
        <a href="<?= h(url('/tarot.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a reading</a>
    </div>

<?php if ($everSaved === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center gap-2 mb-5" aria-hidden="true">
            <div class="w-14"><?= as_tarot_back() ?></div><div class="w-14"><?= as_tarot_back() ?></div><div class="w-14"><?= as_tarot_back() ?></div>
        </div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved readings yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Draw a reading and press "Save this reading" at the bottom. Once you have a few, this page shows which cards and suits keep turning up.</p>
    </div>
<?php else: ?>

    <!-- ───────── Trends ───────── -->
    <section class="mb-12" aria-labelledby="trends-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 id="trends-h" class="text-xl font-bold text-gray-900">Trends</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Time range">
                <?php foreach ($ranges as $key => $label): ?>
                <a href="<?= h(as_tarot_history_url(['range' => $key, 'card' => $cardFilter])) ?>#trends-h"
                   class="px-3 py-1.5 rounded-md <?= $key === $range ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($totalCards === 0): ?>
            <p class="bg-white border border-gray-200 rounded-xl p-6 text-gray-600">No saved readings in this period. Try a longer range.</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">
            <?= $totalReadings ?> reading<?= $totalReadings === 1 ? '' : 's' ?> and <?= $totalCards ?> card<?= $totalCards === 1 ? '' : 's' ?>.
            <?php if ($totalCards < 30): ?>With this few cards, expect the shares below to wander a long way from chance. Patterns start to mean something after a few dozen cards.<?php endif; ?>
        </p>

        <div class="grid lg:grid-cols-2 gap-4">
            <!-- Suit balance -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Suit balance</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Your share of each group. The dark line marks what a shuffled 78-card deck gives by chance: 22 of 78 cards (28%) are Major Arcana, and 14 of 78 (18%) belong to each suit.</p>
                <?php
                $maxShare = 0.0;
                foreach ($byGroup as $k => $cnt) $maxShare = max($maxShare, $cnt / $totalCards, $k === 'major' ? 22 / 78 : 14 / 78);
                $scale = $maxShare > 0 ? 1 / $maxShare : 1;
                $barColors = ['major' => 'bg-violet-400', 'wands' => 'bg-red-400', 'cups' => 'bg-sky-400', 'swords' => 'bg-slate-400', 'pentacles' => 'bg-amber-400'];
                ?>
                <ul class="space-y-3">
                    <?php foreach ($byGroup as $k => $cnt):
                        $p = $k === 'major' ? 22 / 78 : 14 / 78;
                        $share = $cnt / $totalCards;
                        $flag = as_tarot_beyond_chance($cnt, $totalCards, $p);
                    ?>
                    <li>
                        <div class="flex justify-between text-sm gap-2">
                            <span class="font-medium text-gray-800"><?= as_tarot_glyph($k === 'major' ? null : $k) ?> <?= h($groups[$k]['name']) ?></span>
                            <span class="text-gray-600 text-right"><?= $cnt ?> &middot; <?= as_tarot_pct($share) ?> <span class="text-gray-400">(chance <?= as_tarot_pct($p) ?>)</span></span>
                        </div>
                        <div class="relative h-3 bg-gray-100 rounded-full mt-1" aria-hidden="true">
                            <div class="h-3 rounded-full <?= $barColors[$k] ?>" style="width: <?= round($share * $scale * 100, 1) ?>%"></div>
                            <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: <?= round($p * $scale * 100, 1) ?>%"></div>
                        </div>
                        <?php if ($flag): ?><p class="text-xs text-brand-700 mt-0.5"><?= h(ucfirst($flag)) ?> would usually give.</p><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Reversed share + month by month -->
            <div class="space-y-4">
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h3 class="font-bold text-gray-900">Reversed cards</h3>
                    <?php $revShare = $reversedCount / $totalCards; $revFlag = as_tarot_beyond_chance($reversedCount, $totalCards, 0.5); ?>
                    <p class="text-sm text-gray-600 mt-1"><?= $reversedCount ?> of <?= $totalCards ?> cards (<?= as_tarot_pct($revShare) ?>) came up reversed. With reversed cards turned on, chance gives about half.</p>
                    <div class="relative h-3 bg-gray-100 rounded-full mt-3" aria-hidden="true">
                        <div class="h-3 rounded-full bg-brand-400" style="width: <?= round($revShare * 100, 1) ?>%"></div>
                        <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: 50%"></div>
                    </div>
                    <?php if ($revFlag): ?><p class="text-xs text-brand-700 mt-1"><?= h(ucfirst($revFlag)) ?> would usually give (or some readings were drawn with reversed cards off).</p><?php endif; ?>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <h3 class="font-bold text-gray-900">Readings by month</h3>
                    <?php $maxMonth = max(1, ...array_values($months)); ?>
                    <ul class="mt-3 space-y-1.5">
                        <?php foreach (array_reverse($months, true) as $ym => $cnt): ?>
                        <li class="flex items-center gap-3 text-sm">
                            <span class="w-20 flex-shrink-0 text-gray-600"><?= h(date('M Y', strtotime($ym . '-01'))) ?></span>
                            <span class="flex-1 h-2.5 bg-gray-100 rounded-full" aria-hidden="true"><span class="block h-2.5 rounded-full bg-brand-400" style="width: <?= round($cnt / $maxMonth * 100, 1) ?>%"></span></span>
                            <span class="w-6 text-right text-gray-800 font-medium"><?= $cnt ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Most drawn -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Most drawn cards</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Your top <?= count($top) ?> in this period.</p>
                <?php $maxTop = max(1, ...array_values($top)); ?>
                <ol class="space-y-2">
                    <?php foreach ($top as $slug => $cnt): ?>
                    <li class="flex items-center gap-3">
                        <span class="w-7 flex-shrink-0"><?= as_tarot_face($slug, false, 'xs') ?></span>
                        <span class="flex-1 min-w-0">
                            <a href="<?= h(url('/tarot-card.php') . '?c=' . rawurlencode($slug)) ?>" class="text-sm text-gray-800 hover:text-brand-700 font-medium"><?= h($deck[$slug]['name']) ?></a>
                            <span class="block h-2 bg-gray-100 rounded-full mt-1" aria-hidden="true"><span class="block h-2 rounded-full bg-brand-400" style="width: <?= round($cnt / $maxTop * 100, 1) ?>%"></span></span>
                        </span>
                        <span class="w-8 text-right text-sm font-medium text-gray-800"><?= $cnt ?>&times;</span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <!-- Recurring -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Cards that keep coming back</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Drawn three or more times in the last 90 days. Any single card turns up in a 3-card reading about 4% of the time, so a repeat is worth a second look.</p>
                <?php if (!$recurring): ?>
                    <p class="text-sm text-gray-600">None yet. No card has turned up three times in the last 90 days.</p>
                <?php else: ?>
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                    <?php foreach ($recurring as $row): ?>
                    <a href="<?= h(as_tarot_history_url(['card' => $row['slug']])) ?>#readings-h" class="block text-center group">
                        <?= as_tarot_face($row['slug'], false, 'xs') ?>
                        <span class="block text-xs text-gray-700 group-hover:text-brand-700 mt-1 leading-tight"><?= h($deck[$row['slug']]['name']) ?></span>
                        <span class="block text-xs font-semibold text-brand-700"><?= (int) $row['n'] ?> times</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- ───────── Saved readings ───────── -->
    <section aria-labelledby="readings-h">
        <h2 id="readings-h" class="text-xl font-bold text-gray-900 mb-1">Saved readings</h2>
        <?php if ($cardFilter !== ''): ?>
        <p class="text-sm text-gray-600 mb-4">
            Showing the <?= $listTotal ?> reading<?= $listTotal === 1 ? '' : 's' ?> with <strong><?= h($deck[$cardFilter]['name']) ?></strong>.
            <a href="<?= h(as_tarot_history_url(['range' => $range])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a>
        </p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4"><?= $listTotal ?> saved, newest first.</p>
        <?php endif; ?>

        <div class="space-y-4">
            <?php foreach ($readings as $r):
                $rid = (int) $r['id'];
                $rcards = $cardsFor[$rid] ?? [];
                $spName = $spreads[$r['spread']]['name'] ?? ucfirst($r['spread']);
                $positions = $spreads[$r['spread']]['positions'] ?? [];
            ?>
            <article id="reading-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                    <a href="<?= h(url('/tarot-reading.php') . '?id=' . $rid) ?>" class="flex gap-1.5 flex-shrink-0" aria-label="Open this reading">
                        <?php foreach ($rcards as $i => $c): ?>
                        <span class="w-11 sm:w-12 block" title="<?= h(($positions[$i]['label'] ?? '') . ': ' . $deck[$c['slug']]['name'] . ($c['reversed'] ? ' (reversed)' : '')) ?>"><?= as_tarot_face($c['slug'], $c['reversed'], 'xs') ?></span>
                        <?php endforeach; ?>
                    </a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <?= h($spName) ?></p>
                        <a href="<?= h(url('/tarot-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $r['question'] !== null && $r['question'] !== '' ? '&ldquo;' . h($r['question']) . '&rdquo;' : 'No question' ?>
                        </a>
                        <p class="text-sm text-gray-600 mt-0.5"><?= h(implode(', ', array_map(fn($c) => $deck[$c['slug']]['name'] . ($c['reversed'] ? ' (reversed)' : ''), $rcards))) ?></p>
                        <?php if ($r['note'] !== null && $r['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($r['note']) ?></p>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $r['note'] ? 'Edit note' : 'Add a note' ?></summary>
                                <form method="POST" action="<?= h(url('/tarot-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_TAROT_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $r['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/tarot-history.php')) ?>" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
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
            <?php if ($page > 1): ?>
                <a href="<?= h(as_tarot_history_url(['range' => $range, 'card' => $cardFilter, 'page' => $page - 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a>
            <?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?>
                <a href="<?= h(as_tarot_history_url(['range' => $range, 'card' => $cardFilter, 'page' => $page + 1])) ?>#readings-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a>
            <?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
