<?php
/**
 * Sound healing, signed in: saved mixes, the session log, and a simple trend.
 *
 *   GET  ?page=N                 30 sessions a page
 *   POST action=rename_mix       (id, name)
 *        action=delete_mix       (id)
 *        action=delete_session   (id)
 *
 * Every query is scoped to the signed-in user. Sessions are logged from
 * sound-play.php (POST action=log).
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/sound.php';
requireLogin();

$userId = (int) getCurrentUserId();
$db = getDB();
$presets = as_snd_presets();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $back = url('/sound-history.php');
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif ($action === 'rename_mix') {
        $name = as_snd_clean_text((string) ($_POST['name'] ?? ''), AS_SND_NAME_MAX);
        $stmt = $db->prepare('UPDATE as_sound_mixes SET name = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$name !== '' ? $name : 'My mix', $id, $userId]);
        setFlash('success', 'Mix renamed.');
        $back .= '#mixes';
    } elseif ($action === 'delete_mix') {
        $stmt = $db->prepare('DELETE FROM as_sound_mixes WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Mix deleted.' : 'That mix was not found.');
        $back .= '#mixes';
    } elseif ($action === 'delete_session') {
        $stmt = $db->prepare('DELETE FROM as_sound_sessions WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        setFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Session deleted.' : 'That session was not found.');
        $back .= '#log';
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/** A program key as a name. */
function as_snd_program_name(string $key, array $presets): string {
    return $key === 'mix' ? 'Custom mix' : ($presets[$key]['name'] ?? $key);
}

/* ───────────────────────────────────────────────────────────── trend ───── */

$stmt = $db->prepare('SELECT COUNT(*), COALESCE(SUM(minutes), 0) FROM as_sound_sessions WHERE user_id = ?');
$stmt->execute([$userId]);
[$count, $totalMin] = $stmt->fetch(PDO::FETCH_NUM) ?: [0, 0];
$count = (int) $count;
$totalMin = (float) $totalMin;

$stmt = $db->prepare(
    'SELECT COUNT(*) n, AVG(calm_before) b, AVG(calm_after) a, AVG(calm_after - calm_before) d
       FROM as_sound_sessions WHERE user_id = ? AND calm_before IS NOT NULL AND calm_after IS NOT NULL'
);
$stmt->execute([$userId]);
$calm = $stmt->fetch() ?: ['n' => 0];

$stmt = $db->prepare(
    'SELECT program, COUNT(*) n, SUM(minutes) m,
            AVG(CASE WHEN calm_before IS NOT NULL AND calm_after IS NOT NULL THEN calm_after - calm_before END) d,
            SUM(calm_before IS NOT NULL AND calm_after IS NOT NULL) rated
       FROM as_sound_sessions WHERE user_id = ? GROUP BY program ORDER BY n DESC, program'
);
$stmt->execute([$userId]);
$byProgram = $stmt->fetchAll();

// The last 20 rated sessions, oldest first, for the before/after chart.
$stmt = $db->prepare(
    'SELECT * FROM (SELECT id, program, calm_before, calm_after, created_at FROM as_sound_sessions
                     WHERE user_id = ? AND calm_before IS NOT NULL AND calm_after IS NOT NULL
                     ORDER BY created_at DESC, id DESC LIMIT 20) t ORDER BY created_at, id'
);
$stmt->execute([$userId]);
$rated = $stmt->fetchAll();

// Minutes in each of the last eight weeks (weeks start Monday).
$weeks = [];
$monday = new DateTimeImmutable('monday this week');
for ($i = 7; $i >= 0; $i--) $weeks[$monday->modify("-$i week")->format('Y-m-d')] = 0.0;
$stmt = $db->prepare('SELECT DATE(created_at) d, SUM(minutes) m FROM as_sound_sessions WHERE user_id = ? AND created_at >= ? GROUP BY DATE(created_at)');
$stmt->execute([$userId, array_key_first($weeks)]);
foreach ($stmt->fetchAll() as $r) {
    $wk = (new DateTimeImmutable($r['d']))->modify('monday this week')->format('Y-m-d');
    if (isset($weeks[$wk])) $weeks[$wk] += (float) $r['m'];
}

/* ────────────────────────────────────────────────────────────── list ───── */

$perPage = 30;
$pages = max(1, (int) ceil($count / $perPage));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$stmt = $db->prepare("SELECT id, program, mix, minutes, calm_before, calm_after, note, created_at FROM as_sound_sessions
                       WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
$stmt->execute([$userId]);
$sessions = $stmt->fetchAll();
$mixes = as_snd_mixes($userId);

function as_snd_signed(float $d): string {
    return ($d > 0 ? '+' : ($d < 0 ? '−' : '')) . as_snd_num(abs(round($d, 1)));
}

$pageTitle = 'Sound history';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2"><a href="<?= h(url('/sound.php')) ?>" class="hover:text-brand-700">Sound healing</a></p>
        <h1 class="text-3xl font-bold text-gray-900">Your sound history</h1>
        <p class="text-gray-600 mt-2"><?= $count ? $count . ' session' . ($count === 1 ? '' : 's') . ', ' . h(as_snd_num(round($totalMin))) . ' minutes in all.' : 'Nothing logged yet. Finish a program and log it to start your history.' ?></p>
    </div>

    <?php if ($count): ?>
    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3">Calm, before and after</h2>
        <?php if ((int) $calm['n'] === 0): ?>
            <p class="text-sm text-gray-600">Rate how calm you feel before you start and again at the end, and this fills in.</p>
        <?php else: ?>
            <p class="text-sm text-gray-700">Across <?= (int) $calm['n'] ?> rated session<?= (int) $calm['n'] === 1 ? '' : 's' ?>: <strong><?= h(as_snd_num(round((float) $calm['b'], 1))) ?></strong> before, <strong><?= h(as_snd_num(round((float) $calm['a'], 1))) ?></strong> after, an average change of <strong><?= h(as_snd_signed((float) $calm['d'])) ?></strong> on the 0 to 10 scale.</p>
            <?php if (count($rated) >= 2):
                $w = 640; $hgt = 180; $pad = 24; $n = count($rated);
                $x = function ($i) use ($w, $pad, $n) { return $pad + ($n === 1 ? 0 : $i * ($w - 2 * $pad) / ($n - 1)); };
                $y = function ($v) use ($hgt, $pad) { return $hgt - $pad - $v * ($hgt - 2 * $pad) / 10; }; ?>
            <svg viewBox="0 0 <?= $w ?> <?= $hgt ?>" class="w-full h-auto mt-4" role="img" aria-label="Calm before and after your last <?= $n ?> rated sessions">
                <?php foreach ([0, 5, 10] as $gv): ?>
                    <line x1="<?= $pad ?>" x2="<?= $w - $pad ?>" y1="<?= $y($gv) ?>" y2="<?= $y($gv) ?>" stroke="#e5e7eb" />
                    <text x="4" y="<?= $y($gv) + 4 ?>" font-size="11" fill="#6b7280"><?= $gv ?></text>
                <?php endforeach; ?>
                <?php foreach ($rated as $i => $r): $b = (int) $r['calm_before']; $a = (int) $r['calm_after']; ?>
                    <line x1="<?= $x($i) ?>" x2="<?= $x($i) ?>" y1="<?= $y($b) ?>" y2="<?= $y($a) ?>" stroke="<?= $a >= $b ? '#d4803e' : '#9ca3af' ?>" stroke-width="3" stroke-linecap="round" />
                    <circle cx="<?= $x($i) ?>" cy="<?= $y($b) ?>" r="4" fill="#fff" stroke="#6b7280" stroke-width="1.5"><title><?= h(as_snd_program_name((string) $r['program'], $presets)) ?>: <?= $b ?> to <?= $a ?></title></circle>
                    <circle cx="<?= $x($i) ?>" cy="<?= $y($a) ?>" r="4.5" fill="#a3541b"><title><?= h(as_snd_program_name((string) $r['program'], $presets)) ?>: <?= $b ?> to <?= $a ?></title></circle>
                <?php endforeach; ?>
            </svg>
            <p class="text-xs text-gray-500 mt-1">Your last <?= $n ?> rated sessions, oldest on the left. Hollow dot: before. Filled dot: after.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($byProgram): ?>
        <h3 class="text-sm font-semibold text-gray-900 mt-6 mb-2">By program</h3>
        <ul class="divide-y divide-gray-100 text-sm">
            <?php foreach ($byProgram as $r): ?>
            <li class="py-2 flex flex-wrap justify-between gap-2">
                <span class="font-medium text-gray-900"><?= h(as_snd_program_name((string) $r['program'], $presets)) ?></span>
                <span class="text-gray-600"><?= (int) $r['n'] ?> session<?= (int) $r['n'] === 1 ? '' : 's' ?> &middot; <?= h(as_snd_num(round((float) $r['m']))) ?> min<?= (int) $r['rated'] ? ' &middot; average change ' . h(as_snd_signed((float) $r['d'])) : '' ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <h3 class="text-sm font-semibold text-gray-900 mt-6 mb-2">Minutes a week</h3>
        <?php $max = max(1.0, max($weeks)); ?>
        <div class="flex items-end gap-2 h-28" role="img" aria-label="Minutes listened in each of the last eight weeks">
            <?php foreach ($weeks as $wk => $m): ?>
            <div class="flex-1 flex flex-col items-center justify-end h-full">
                <span class="text-[10px] text-gray-500 mb-0.5"><?= $m ? h(as_snd_num(round($m))) : '' ?></span>
                <div class="w-full rounded-t bg-brand-300" style="height: <?= round(($m / $max) * 80) ?>%"></div>
                <span class="text-[10px] text-gray-500 mt-1"><?= h(date('M j', strtotime($wk))) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" id="mixes">
        <h2 class="text-lg font-bold text-gray-900 mb-3">Saved mixes</h2>
        <?php if (!$mixes): ?>
            <p class="text-sm text-gray-600">None yet. <a class="text-brand-600 hover:text-brand-700 font-medium" href="<?= h(url('/sound-play.php') . '?mix=') ?>">Open the mixer &rarr;</a></p>
        <?php else: ?>
        <ul class="space-y-3">
            <?php foreach ($mixes as $m): $layers = as_snd_decode_mix((string) $m['mix']); ?>
            <li class="border border-gray-100 rounded-xl p-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <a href="<?= h(as_snd_mix_url((string) $m['mix'], (int) $m['minutes'], (float) $m['breath'], (string) $m['name'])) ?>" class="font-semibold text-brand-700 hover:text-brand-800"><?= h((string) $m['name']) ?></a>
                    <span class="text-xs text-gray-500"><?= h($layers ? as_snd_describe_layers($layers) : '') ?><?= (int) $m['minutes'] ? ' &middot; ' . (int) $m['minutes'] . ' min' : '' ?></span>
                </div>
                <details class="mt-2 text-sm">
                    <summary class="cursor-pointer text-gray-500 hover:text-gray-700">Rename or delete</summary>
                    <div class="flex flex-wrap gap-2 mt-2">
                        <form method="POST" action="<?= h(url('/sound-history.php')) ?>" class="flex gap-2 flex-1 min-w-0">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="rename_mix">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <input type="text" name="name" maxlength="<?= AS_SND_NAME_MAX ?>" value="<?= h((string) $m['name']) ?>" aria-label="New name" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-2 py-1 text-sm">
                            <button type="submit" class="bg-white border border-gray-300 text-gray-700 px-3 py-1 rounded-lg text-sm hover:bg-gray-50">Rename</button>
                        </form>
                        <form method="POST" action="<?= h(url('/sound-history.php')) ?>" onsubmit="return confirm('Delete this mix?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_mix">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="text-sm text-red-600 hover:text-red-700 px-2 py-1">Delete</button>
                        </form>
                    </div>
                </details>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" id="log">
        <h2 class="text-lg font-bold text-gray-900 mb-3">Session log</h2>
        <?php if (!$sessions): ?>
            <p class="text-sm text-gray-600">No sessions yet. <a class="text-brand-600 hover:text-brand-700 font-medium" href="<?= h(url('/sound.php')) ?>">Pick a program &rarr;</a></p>
        <?php else: ?>
        <ul class="divide-y divide-gray-100">
            <?php foreach ($sessions as $s):
                $open = $s['program'] === 'mix' ? ($s['mix'] ? as_snd_mix_url((string) $s['mix']) : null) : as_snd_preset_url((string) $s['program']); ?>
            <li class="py-3 text-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <span>
                        <?php if ($open): ?><a href="<?= h($open) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h(as_snd_program_name((string) $s['program'], $presets)) ?></a><?php else: ?><span class="font-semibold text-gray-900"><?= h(as_snd_program_name((string) $s['program'], $presets)) ?></span><?php endif; ?>
                        <span class="text-gray-500">&middot; <?= h(as_snd_num((float) $s['minutes'])) ?> min</span>
                        <?php if ($s['calm_before'] !== null || $s['calm_after'] !== null): ?>
                            <span class="text-gray-600">&middot; calm <?= $s['calm_before'] !== null ? (int) $s['calm_before'] : '?' ?> &rarr; <?= $s['calm_after'] !== null ? (int) $s['calm_after'] : '?' ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="flex items-center gap-3">
                        <span class="text-xs text-gray-500"><?= h(date('M j, Y g:i a', strtotime((string) $s['created_at']))) ?></span>
                        <form method="POST" action="<?= h(url('/sound-history.php')) ?>" onsubmit="return confirm('Delete this session from your log?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_session">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <button type="submit" class="text-xs text-red-600 hover:text-red-700" aria-label="Delete this session">Delete</button>
                        </form>
                    </span>
                </div>
                <?php if ($s['note']): ?><p class="text-gray-600 mt-1 whitespace-pre-line break-words"><?= h((string) $s['note']) ?></p><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($pages > 1): ?>
        <nav class="flex justify-center gap-4 mt-4 text-sm">
            <?php if ($page > 1): ?><a href="<?= h(url('/sound-history.php') . '?page=' . ($page - 1)) ?>#log" class="text-brand-600 hover:text-brand-700">&larr; Newer</a><?php endif; ?>
            <span class="text-gray-500">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= h(url('/sound-history.php') . '?page=' . ($page + 1)) ?>#log" class="text-brand-600 hover:text-brand-700">Older &rarr;</a><?php endif; ?>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
