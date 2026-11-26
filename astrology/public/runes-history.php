<?php
/**
 * Saved rune casts and the patterns across them (signed in).
 *
 *   GET  ?range=all|90|30   patterns window (the journal always lists every cast)
 *        ?r=slug            journal: only casts that drew this rune
 *        ?asked=1           journal: only casts with a question
 *        ?page=N            20 casts per page
 *   POST action=note       edit a cast's note   (id, note, back=reading to return to it)
 *        action=delete     delete a cast        (id)
 *
 * Every query is scoped to the signed-in user.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/runes-pages.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$spreads = as_rn_spreads();
$aetts = as_rn_aetts();

/* ────────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/runes-history.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'note') {
        $note = as_rn_clean_text((string) ($_POST['note'] ?? ''), AS_RN_NOTE_MAX, true);
        if (as_rn_load($userId, $id)) {
            $db->prepare('UPDATE as_rune_casts SET note = ? WHERE id = ? AND user_id = ?')->execute([$note !== '' ? $note : null, $id, $userId]);
            setFlash('success', $note !== '' ? 'Note saved.' : 'Note cleared.');
            $back = ($_POST['back'] ?? '') === 'reading' ? url('/runes-reading.php') . '?id=' . $id : $back . '#cast-' . $id;
        } else {
            setFlash('error', 'That cast was not found.');
        }
    } elseif ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM as_rune_casts WHERE id = ? AND user_id = ?');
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

$casts = as_rn_user_casts($userId, $since);
$total = count($casts);
$drawn = 0;
$byRune = array_fill(1, 24, 0);
$merkByRune = array_fill(1, 24, 0);
$byAett = [1 => 0, 2 => 0, 3 => 0];
$bySpread = array_fill_keys(array_keys($spreads), 0);
$revDrawn = 0;
$merkDrawn = 0;
foreach ($casts as [, $cast]) {
    $bySpread[$cast['spread']]++;
    foreach ($cast['draws'] as $d) {
        $r = as_rn_rune($d['rune']);
        $drawn++;
        $byRune[$d['rune']]++;
        $byAett[$r['aett']]++;
        if ($r['reversible']) $revDrawn++;
        if ($d['merk']) { $merkDrawn++; $merkByRune[$d['rune']]++; }
    }
}
$top = array_filter($byRune);
uksort($top, fn($a, $b) => [$top[$b], $a] <=> [$top[$a], $b]);
$top = array_slice($top, 0, 10, true);
$expectEach = $drawn / 24;

/* ─────────────────────────────────────────────────────────── journal ───── */

$runeFilter = (int) as_rn_by_slug((string) ($_GET['r'] ?? ''));
$asked = ($_GET['asked'] ?? '') === '1';
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = 'WHERE user_id = ?';
$params = [$userId];
if ($runeFilter) { $where .= ' AND runes REGEXP ?'; $params[] = '(^|[.])' . $runeFilter . 'm?([.]|$)'; }
if ($asked) $where .= " AND question IS NOT NULL AND question <> ''";
$stmt = $db->prepare("SELECT COUNT(*) FROM as_rune_casts {$where}");
$stmt->execute($params);
$listTotal = (int) $stmt->fetchColumn();
$rnPages = max(1, (int) ceil($listTotal / $perPage));
$page = min($page, $rnPages);
$stmt = $db->prepare("SELECT * FROM as_rune_casts {$where} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$rows = $stmt->fetchAll();

$stmt = $db->prepare('SELECT COUNT(*) FROM as_rune_casts WHERE user_id = ?');
$stmt->execute([$userId]);
$everSaved = (int) $stmt->fetchColumn();

function as_rn_history_url(array $q): string {
    if (($q['page'] ?? 1) === 1) unset($q['page']);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 0 && $v !== false);
    return url('/runes-history.php') . ($q ? '?' . http_build_query($q) : '');
}
function as_rn_pct(float $x): string { return number_format($x * 100, 0) . '%'; }
$slugFilter = $runeFilter ? as_rn_rune($runeFilter)['slug'] : '';

$pageTitle = 'Rune history';
require AS_ROOT . '/templates/header.php';
echo as_rn_defs();
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1">Runes</p>
            <h1 class="text-3xl font-bold text-gray-900">Your rune history</h1>
            <p class="text-gray-600 mt-1">Saved casts, the questions you asked, and the patterns across them.</p>
        </div>
        <a href="<?= h(url('/runes.php')) ?>" class="self-start sm:self-auto bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Cast the runes</a>
    </div>

<?php if ($everSaved === 0): ?>
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <div class="flex justify-center mb-5 w-14 mx-auto" aria-hidden="true"><?= as_rn_tile(0, false, 56) ?></div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">No saved casts yet</h2>
        <p class="text-gray-600 max-w-md mx-auto">Cast the runes and press "Save this reading" at the bottom. Once you have a few, this page shows which runes keep turning up and how often they land merkstave.</p>
    </div>
<?php else: ?>

    <section class="mb-12" aria-labelledby="patterns-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 id="patterns-h" class="text-xl font-bold text-gray-900">Patterns</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Time range">
                <?php foreach ($ranges as $key => $label): ?>
                <a href="<?= h(as_rn_history_url(['range' => $key, 'r' => $slugFilter, 'asked' => $asked ? '1' : ''])) ?>#patterns-h"
                   class="px-3 py-1.5 rounded-md <?= $key === $range ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"
                   <?= $key === $range ? 'aria-current="true"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($total === 0): ?>
            <p class="bg-white border border-gray-200 rounded-xl p-6 text-gray-600">No saved casts in this period. Try a longer range.</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">
            <?= $total ?> cast<?= $total === 1 ? '' : 's' ?>, <?= $drawn ?> rune<?= $drawn === 1 ? '' : 's' ?> drawn
            (<?= implode(', ', array_map(fn($k) => $bySpread[$k] . ' ' . strtolower($spreads[$k]['name']), array_keys(array_filter($bySpread)))) ?>).
            <?php if ($drawn < 48): ?>With this few runes, expect the counts below to wander a long way from chance. Patterns start to mean something after a few dozen casts.<?php endif; ?>
        </p>

        <div class="grid lg:grid-cols-2 gap-4">
            <!-- Most drawn -->
            <div class="bg-white border border-gray-200 rounded-xl p-5 lg:row-span-2">
                <h3 class="font-bold text-gray-900">Most-drawn runes</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">The dark line marks chance: With <?= $drawn ?> runes drawn, each rune should come up about <?= number_format($expectEach, 1) ?> times.</p>
                <?php $maxTop = max(1, $expectEach, ...array_values($top)); ?>
                <ol class="space-y-2.5">
                    <?php foreach ($top as $n => $cnt): $r = as_rn_rune($n); ?>
                    <li class="flex items-center gap-3">
                        <span class="w-7 flex-shrink-0"><?= as_rn_tile($n, false, 28) ?></span>
                        <span class="flex-1 min-w-0">
                            <a href="<?= h(as_rn_history_url(['r' => $r['slug'], 'range' => $range])) ?>#casts-h" class="text-sm text-gray-800 hover:text-brand-700 font-medium"><?= h($r['name']) ?></a>
                            <span class="relative block h-2 bg-gray-100 rounded-full mt-1" aria-hidden="true">
                                <span class="block h-2 rounded-full bg-brand-400" style="width: <?= round($cnt / $maxTop * 100, 1) ?>%"></span>
                                <span class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: <?= round($expectEach / $maxTop * 100, 1) ?>%"></span>
                            </span>
                        </span>
                        <span class="w-20 text-right text-sm text-gray-800"><span class="font-medium"><?= $cnt ?>&times;</span><?php if ($merkByRune[$n]): ?><span class="block text-xs text-gray-500"><?= $merkByRune[$n] ?> merkstave</span><?php endif; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <!-- Merkstave ratio -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">Merkstave</h3>
                <?php if ($revDrawn === 0): ?>
                    <p class="text-sm text-gray-600 mt-2">None of the runes you drew can be reversed, so there is nothing to count yet.</p>
                <?php else: $ratio = $merkDrawn / $revDrawn; ?>
                    <p class="text-3xl font-bold text-gray-900 mt-2"><?= as_rn_pct($ratio) ?> <span class="text-base font-normal text-gray-500">of reversible runes</span></p>
                    <div class="relative h-2.5 bg-gray-100 rounded-full mt-3" aria-hidden="true">
                        <div class="h-2.5 rounded-full bg-stone-500" style="width: <?= round($ratio * 100, 1) ?>%"></div>
                        <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: 50%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-3"><?= $merkDrawn ?> of <?= $revDrawn ?> runes that can land either way landed merkstave. Chance is 50% (the dark line). Of all <?= $drawn ?> runes drawn, <?= as_rn_pct($merkDrawn / max(1, $drawn)) ?> were merkstave; chance there is about 31%, because 9 of the 24 can never be.</p>
                <?php endif; ?>
            </div>

            <!-- Ættir -->
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900">By ætt</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Each ætt holds 8 of the 24 runes, so chance is one in three (the dark line).</p>
                <?php $maxShare = max(1 / 3, ...array_map(fn($c) => $c / max(1, $drawn), array_values($byAett))); ?>
                <ul class="space-y-2.5">
                    <?php foreach ($byAett as $a => $cnt): $share = $cnt / max(1, $drawn); ?>
                    <li>
                        <div class="flex justify-between text-sm gap-2">
                            <span class="font-medium text-gray-800"><?= h($aetts[$a]['name']) ?></span>
                            <span class="text-gray-600"><?= $cnt ?> &middot; <?= as_rn_pct($share) ?></span>
                        </div>
                        <div class="relative h-2.5 bg-gray-100 rounded-full mt-1" aria-hidden="true">
                            <div class="h-2.5 rounded-full bg-amber-400" style="width: <?= round($share / $maxShare * 100, 1) ?>%"></div>
                            <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-gray-800" style="left: <?= round((1 / 3) / $maxShare * 100, 1) ?>%"></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Question journal -->
    <section aria-labelledby="casts-h">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2">
            <h2 id="casts-h" class="text-xl font-bold text-gray-900">Question journal</h2>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm self-start" role="group" aria-label="Which casts">
                <a href="<?= h(as_rn_history_url(['range' => $range, 'r' => $slugFilter])) ?>#casts-h" class="px-3 py-1.5 rounded-md <?= !$asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All casts</a>
                <a href="<?= h(as_rn_history_url(['range' => $range, 'r' => $slugFilter, 'asked' => '1'])) ?>#casts-h" class="px-3 py-1.5 rounded-md <?= $asked ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">With a question</a>
            </div>
        </div>
        <p class="text-sm text-gray-600 mb-4">
            <?php if ($runeFilter): ?>
                <?= $listTotal ?> cast<?= $listTotal === 1 ? '' : 's' ?> that drew <strong><?= h(as_rn_rune($runeFilter)['name']) ?></strong>.
                <a href="<?= h(as_rn_history_url(['range' => $range, 'asked' => $asked ? '1' : ''])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">Show all</a>
            <?php else: ?>
                <?= $listTotal ?> saved, newest first. What you asked, what came, and what you noted.
            <?php endif; ?>
        </p>

        <div class="space-y-4">
            <?php foreach ($rows as $row):
                $rid = (int) $row['id'];
                $cast = as_rn_decode((string) $row['spread'], (string) $row['runes']);
                if (!$cast) continue;
            ?>
            <article id="cast-<?= $rid ?>" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 scroll-mt-6">
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="<?= h(url('/runes-reading.php') . '?id=' . $rid) ?>" class="flex gap-1.5 flex-shrink-0" aria-label="Open this cast">
                        <?php foreach ($cast['draws'] as $d): ?><span class="w-8"><?= as_rn_tile($d['rune'], $d['merk'], 32) ?></span><?php endforeach; ?>
                    </a>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-500"><?= h(date('M j, Y', strtotime($row['created_at']))) ?> &middot; <?= h($spreads[$cast['spread']]['name']) ?><?= (int) $row['merkstave_count'] ? ' &middot; ' . (int) $row['merkstave_count'] . ' merkstave' : '' ?></p>
                        <a href="<?= h(url('/runes-reading.php') . '?id=' . $rid) ?>" class="block font-semibold text-gray-900 hover:text-brand-700 break-words mt-0.5">
                            <?= $row['question'] !== null && $row['question'] !== '' ? '&ldquo;' . h($row['question']) . '&rdquo;' : 'No question' ?>
                        </a>
                        <p class="text-sm text-gray-600 mt-0.5"><?= h(implode(' · ', array_map(fn($d) => as_rn_label($d['rune'], $d['merk']), $cast['draws']))) ?></p>
                        <?php if ($row['note'] !== null && $row['note'] !== ''): ?>
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line bg-gray-50 rounded-lg px-3 py-2 break-words"><?= h($row['note']) ?></p>
                        <?php endif; ?>
                        <div class="flex flex-wrap items-start gap-x-5 gap-y-2 mt-3 text-sm">
                            <details class="w-full sm:w-auto sm:flex-1">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium"><?= $row['note'] ? 'Edit note' : 'Add a note' ?></summary>
                                <form method="POST" action="<?= h(url('/runes-history.php')) ?>" class="mt-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="note">
                                    <input type="hidden" name="id" value="<?= $rid ?>">
                                    <label for="note-<?= $rid ?>" class="sr-only">Note</label>
                                    <textarea id="note-<?= $rid ?>" name="note" rows="3" maxlength="<?= AS_RN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300"><?= h((string) $row['note']) ?></textarea>
                                    <button type="submit" class="mt-2 bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-brand-700">Save note</button>
                                </form>
                            </details>
                            <form method="POST" action="<?= h(url('/runes-history.php')) ?>" onsubmit="return confirm('Delete this cast? This cannot be undone.');">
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
            <?php if (!$rows): ?><p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">Nothing here yet.</p><?php endif; ?>
        </div>

        <?php if ($rnPages > 1): ?>
        <nav class="flex justify-between items-center mt-6 text-sm" aria-label="Pages">
            <?php if ($page > 1): ?>
                <a href="<?= h(as_rn_history_url(['range' => $range, 'r' => $slugFilter, 'asked' => $asked ? '1' : '', 'page' => $page - 1])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">&larr; Newer</a>
            <?php else: ?><span></span><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $rnPages ?></span>
            <?php if ($page < $rnPages): ?>
                <a href="<?= h(as_rn_history_url(['range' => $range, 'r' => $slugFilter, 'asked' => $asked ? '1' : '', 'page' => $page + 1])) ?>#casts-h" class="text-brand-600 hover:text-brand-700 font-medium">Older &rarr;</a>
            <?php else: ?><span></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
