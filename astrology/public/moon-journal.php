<?php
/**
 * Moon journal (signed in): every saved day with its mood and note, mood
 * trends by phase, by waxing and waning, and by the Moon's sign, and the
 * saved home place. Entries are written from moon-day.php.
 *
 * POST action=delete&id=  removes an entry; action=clear_home  forgets the home place.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/moon-pages.php';

requireLogin();
$userId = (int) getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $ok = as_mn_journal_delete($userId, (int) ($_POST['id'] ?? 0));
        setFlash($ok ? 'success' : 'error', $ok ? 'Entry deleted.' : 'That entry was not found.');
    } elseif (($_POST['action'] ?? '') === 'clear_home') {
        as_mn_home_clear($userId);
        setFlash('success', 'Home place cleared.');
    }
    header('Location: ' . url('/moon-journal.php'), true, 303);
    exit;
}

$home = as_mn_home($userId);
$entries = as_mn_journal_list($userId, 500);
$trends = as_mn_journal_trends($userId);
$total = count($entries);
$withMood = count(array_filter($entries, fn($e) => $e['mood'] !== null));

$moodBar = function (?float $avg, int $n): string {
    if ($avg === null || $n === 0) return '<span class="text-xs text-gray-400">no moods yet</span>';
    $w = max(4, (int) round(($avg - 1) / 4 * 100));
    return '<span class="flex items-center gap-2"><span class="flex-1 h-2.5 rounded-full bg-gray-100 overflow-hidden"><span class="block h-full bg-brand-500 rounded-full" style="width:' . $w . '%"></span></span>'
         . '<span class="w-10 text-right text-xs font-semibold text-gray-700">' . number_format($avg, 1) . '</span></span>';
};
$moodNames = [1 => 'Low', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'];

$pageTitle = 'Moon journal';
require AS_ROOT . '/templates/header.php';
echo as_mn_css();
?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Moon journal</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Your days by the Moon</h1>
        <p class="text-gray-600 mt-2"><?= $total ?> entr<?= $total === 1 ? 'y' : 'ies' ?><?= $withMood ? ', ' . $withMood . ' with a mood' : '' ?>. Add one from any <a class="text-brand-600 underline" href="<?= h(url('/moon-day.php')) ?>">day page</a>.</p>
    </div>

    <?php if ($withMood < 8): ?>
    <div class="mb-6 bg-brand-50 border border-brand-100 rounded-xl p-4 text-sm text-brand-900">
        Trends get meaningful after a full cycle or two. Log your mood most days for a month, and the phase chart below will start to say something.
    </div>
    <?php endif; ?>

    <div class="grid md:grid-cols-2 gap-6">
        <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="tp-h">
            <h2 id="tp-h" class="text-lg font-bold text-gray-900 mb-1">Mood by phase</h2>
            <p class="text-xs text-gray-500 mb-4">Average mood, 1 (low) to 5 (great), and how many entries.</p>
            <ul class="space-y-3">
                <?php foreach ($trends['phase'] as $k => $t): $ill = ['new' => 0.0, 'waxing_crescent' => 0.25, 'first_quarter' => 0.5, 'waxing_gibbous' => 0.8, 'full' => 1.0, 'waning_gibbous' => 0.8, 'last_quarter' => 0.5, 'waning_crescent' => 0.25][$k]; ?>
                <li class="flex items-center gap-3 text-sm">
                    <?= as_mn_disc_svg($ill, str_starts_with($k, 'waxing') || $k === 'first_quarter' || $k === 'new', 22) ?>
                    <span class="w-32 text-gray-700"><?= h(AS_MN_PHASE_NAMES[$k]) ?></span>
                    <span class="flex-1"><?= $moodBar($t['avg'], $t['n_mood']) ?></span>
                    <span class="w-8 text-right text-xs text-gray-400"><?= (int) $t['n'] ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="mt-5 pt-4 border-t border-gray-100 grid grid-cols-2 gap-4 text-sm">
                <?php foreach (['waxing' => 'Waxing', 'waning' => 'Waning'] as $hk => $hl): $t = $trends['half'][$hk]; ?>
                <div>
                    <p class="text-gray-700 font-medium"><?= $hl ?> <span class="text-xs text-gray-400">(<?= (int) $t['n'] ?>)</span></p>
                    <?= $moodBar($t['avg'], $t['n_mood']) ?>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="text-xs text-gray-500 mt-3">Waxing and waning leave out the New and Full Moon days themselves.</p>
        </section>

        <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="ts-h">
            <h2 id="ts-h" class="text-lg font-bold text-gray-900 mb-1">Mood by Moon sign</h2>
            <p class="text-xs text-gray-500 mb-4">The sign the Moon was in at noon on each day.</p>
            <ul class="space-y-2">
                <?php foreach ($trends['sign'] as $i => $t): ?>
                <li class="flex items-center gap-3 text-sm">
                    <span class="w-28 text-gray-700"><?= as_mn_sign_html($i) ?></span>
                    <span class="flex-1"><?= $moodBar($t['avg'], $t['n_mood']) ?></span>
                    <span class="w-8 text-right text-xs text-gray-400"><?= (int) $t['n'] ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <section id="home" class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Home place</h2>
        <?php if ($home): ?>
        <p class="text-sm text-gray-700"><?= h($home['place_label'] !== '' ? $home['place_label'] : sprintf('%.2f, %.2f', $home['lat'], $home['lon'])) ?> &middot; <?= h($home['timezone']) ?></p>
        <p class="text-xs text-gray-500 mt-1">Used for planetary hours, the moon pages, and the Moon card on your dashboard when a link has no place of its own.</p>
        <div class="flex flex-wrap gap-4 items-center mt-3">
            <a href="<?= h(url('/planetary-hours.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">Planetary hours now &rarr;</a>
            <form method="POST" action="<?= h(url('/moon-journal.php')) ?>" onsubmit="return confirm('Forget your home place?')">
                <?= csrfField() ?><input type="hidden" name="action" value="clear_home">
                <button type="submit" class="text-sm text-gray-500 hover:text-red-600 underline">Clear</button>
            </form>
        </div>
        <?php else: ?>
        <p class="text-sm text-gray-600">None saved. Open <a class="text-brand-600 underline" href="<?= h(url('/planetary-hours.php')) ?>">planetary hours</a>, pick your place, and choose "Save as my home place."</p>
        <?php endif; ?>
    </section>

    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="en-h">
        <h2 id="en-h" class="text-lg font-bold text-gray-900 mb-3">Entries</h2>
        <?php if (!$entries): ?>
        <p class="text-sm text-gray-600">No entries yet. <a class="text-brand-600 underline" href="<?= h(url('/moon-day.php')) ?>">Write about today</a>.</p>
        <?php else: ?>
        <ul class="divide-y divide-gray-100">
            <?php foreach ($entries as $e): $ill = (int) $e['illumination'] / 100; $wax = in_array($e['phase'], ['new', 'waxing_crescent', 'first_quarter', 'waxing_gibbous'], true); ?>
            <li class="py-3 flex gap-3">
                <?= as_mn_disc_svg($ill, $wax, 30) ?>
                <div class="flex-1 min-w-0">
                    <a class="font-medium text-gray-900 hover:text-brand-700" href="<?= h(url('/moon-day.php') . '?' . http_build_query(['d' => $e['entry_date'], 'tz' => $e['timezone']], '', '&', PHP_QUERY_RFC3986)) ?>#journal"><?= h((new DateTimeImmutable($e['entry_date']))->format('D, M j, Y')) ?></a>
                    <span class="text-xs text-gray-500"> &middot; <?= h(AS_MN_PHASE_NAMES[$e['phase']] ?? $e['phase']) ?> in <?= h(AS_SIGNS[(int) $e['moon_sign']]) ?></span>
                    <?php if ($e['mood'] !== null): ?><span class="ml-1 inline-block text-xs font-semibold bg-brand-50 text-brand-800 rounded-full px-2 py-0.5"><?= (int) $e['mood'] ?> <?= h($moodNames[(int) $e['mood']] ?? '') ?></span><?php endif; ?>
                    <?php if ($e['note'] !== null && $e['note'] !== ''): ?><p class="text-sm text-gray-700 mt-1 whitespace-pre-line"><?= h(mb_strimwidth((string) $e['note'], 0, 400, '...')) ?></p><?php endif; ?>
                </div>
                <form method="POST" action="<?= h(url('/moon-journal.php')) ?>" onsubmit="return confirm('Delete this entry?')">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                    <button type="submit" class="text-xs text-gray-400 hover:text-red-600">Delete</button>
                </form>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
