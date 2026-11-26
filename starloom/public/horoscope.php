<?php
/**
 * A sun-sign horoscope built from real transits, read through whole-sign solar
 * houses (the sun sign is the 1st house). Same page for every reader of a sign,
 * so it is cached (as_w_horoscope()).
 *
 *   ?sign=aries&period=daily|weekly|monthly&date=YYYY-MM-DD
 * Signed in with no sign: the primary chart's Sun sign.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-forecast.php';

$sign = strtolower(trim((string) ($_GET['sign'] ?? '')));
if (!in_array($sign, as_fx_signs(), true)) {
    $uid = getCurrentUserId();
    $row = $uid ? as_w_primary_chart($uid) : null;
    if (!$row) {
        header('Location: ' . url('/horoscopes.php'));
        exit;
    }
    $sign = strtolower(as_w_sun_sign(as_w_row_to_params($row)));
}
$period = in_array($_GET['period'] ?? '', AS_W_PERIODS, true) ? (string) $_GET['period'] : 'daily';
$today = gmdate('Y-m-d');
$date = as_w_valid_date($_GET['date'] ?? '') ?? $today;

$hx = as_w_horoscope($sign, $period, $date);
$info = as_m_signs()[$sign];
$link = fn(array $q) => url('/horoscope.php') . '?' . http_build_query($q + ['sign' => $sign]);
$fmt = fn(string $utc) => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format($period === 'daily' ? 'g:i a' : 'D, M j');
$classStyle = ['flowing' => 'text-indigo-700', 'tense' => 'text-orange-700', 'conjunction' => 'text-amber-700'];

$pageTitle = $info['name'] . ' ' . ucfirst($period) . ' Horoscope';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <span class="block text-5xl text-brand-600"><?= as_w_gh(as_w_glyph($info['glyph'])) ?></span>
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mt-2"><?= h($info['name']) ?> <?= h(ucfirst($period)) ?> Horoscope</h1>
        <p class="text-gray-600 mt-1"><?= h($hx['label']) ?></p>
    </div>

    <div class="no-print flex flex-col sm:flex-row items-center justify-between gap-3 mb-6">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white overflow-hidden text-sm">
            <?php foreach (AS_W_PERIODS as $pp): ?>
            <a href="<?= h($link(['period' => $pp, 'date' => $hx['date']])) ?>" class="px-4 py-2 <?= $pp === $period ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"><?= h(ucfirst($pp)) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-2 text-sm">
            <?php if ($hx['prev']): ?><a href="<?= h($link(['period' => $period, 'date' => $hx['prev']])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50">&larr; Previous</a><?php endif; ?>
            <a href="<?= h($link(['period' => $period])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50"><?= $period === 'daily' ? 'Today' : ($period === 'weekly' ? 'This week' : 'This month') ?></a>
            <?php if ($hx['next']): ?><a href="<?= h($link(['period' => $period, 'date' => $hx['next']])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50">Next &rarr;</a><?php endif; ?>
        </div>
    </div>

    <p class="text-lg text-gray-800 leading-relaxed mb-6"><?= h($hx['intro']) ?></p>

    <?php if ($hx['moon']): $m = $hx['moon']; ?>
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900">Moon in <?= h($m['sign']) ?>, your <?= h(as_w_ordinal((int) $m['house'])) ?> house</h2>
        <p class="text-xs text-gray-500 mb-3"><?= h($m['theme']) ?> &middot; <?= h($m['phase']) ?>, <?= round($m['illumination'] * 100) ?>% lit</p>
        <p class="text-sm text-gray-700"><?= h($m['house_text']) ?></p>
        <?php if (!empty($m['sign_text'])): ?>
        <p class="text-sm text-gray-700 mt-3"><?= h($m['sign_text']['summary']) ?></p>
        <p class="text-sm text-gray-700 mt-3"><span class="font-semibold">Good for:</span> <?= h(as_m_join(array_map('lcfirst', $m['sign_text']['good_for']))) ?>.</p>
        <?php endif; ?>
        <?php if ($m['phase_text'] !== ''): ?><p class="text-sm text-gray-700 mt-3"><?= h($m['phase_text']) ?></p><?php endif; ?>
        <?php foreach ($hx['moon_path'] as $mp): ?>
        <p class="text-xs text-gray-500 mt-3">The Moon moves into <?= h($mp['sign']) ?>, your <?= h(as_w_ordinal((int) $mp['house'])) ?> house, at <?= h($fmt($mp['utc'])) ?> UTC.</p>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($hx['highlights']): ?>
    <section class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3"><?= $period === 'daily' ? "Today's sky" : ($period === 'weekly' ? 'Key moments this week' : 'Key moments this month') ?></h2>
        <div class="space-y-3">
        <?php foreach ($hx['highlights'] as $hl): ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs text-gray-500"><?= h($fmt($hl['utc'])) ?><?= $period === 'daily' ? ' UTC' : '' ?></p>
                <h3 class="font-bold <?= $classStyle[$hl['class'] ?? ''] ?? 'text-gray-900' ?>"><?= h($hl['title']) ?></h3>
                <p class="text-sm text-gray-700 mt-1 leading-relaxed"><?= h($hl['text']) ?></p>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <?php elseif ($period !== 'daily'): ?>
    <p class="text-sm text-gray-600 mb-6">No new moons, sign changes, or stations land in this <?= $period === 'weekly' ? 'week' : 'month' ?>, so the planets below set the tone.</p>
    <?php endif; ?>

    <?php if ($period === 'weekly' && $hx['moon_path']): ?>
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3">The Moon's week</h2>
        <ul class="space-y-2 text-sm">
        <?php foreach ($hx['moon_path'] as $mp): ?>
            <li class="flex gap-3"><span class="w-24 shrink-0 text-gray-500"><?= h($fmt($mp['utc'])) ?></span><span class="text-gray-800">Moon in <?= h($mp['sign']) ?>: your <?= h(as_w_ordinal((int) $mp['house'])) ?> house, <?= h(lcfirst($mp['theme'])) ?></span></li>
        <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <section class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3"><?= $period === 'daily' ? 'The season you are in' : 'Where the personal planets are' ?></h2>
        <div class="space-y-3">
        <?php foreach ($period === 'daily' ? array_slice($hx['planets'], 0, 1) : $hx['planets'] as $pl): ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><?= as_w_gh(as_w_body_glyph($pl['body'])) ?> <?= h(as_w_body_name($pl['body'])) ?> in <?= h($pl['sign']) ?>, your <?= h(as_w_ordinal((int) $pl['house'])) ?> house<?= $pl['retrograde'] ? ' <span class="text-xs font-normal text-orange-700">℞ retrograde</span>' : '' ?></h3>
                <p class="text-xs text-gray-500"><?= h($pl['theme']) ?></p>
                <p class="text-sm text-gray-700 mt-1 leading-relaxed"><?= h($pl['text']) ?></p>
            </article>
        <?php endforeach; ?>
        </div>
    </section>

    <div class="no-print bg-brand-50 border border-brand-200 rounded-2xl p-5 text-sm text-gray-700 mb-6">
        <p>A sun-sign horoscope treats your whole sign as one chart. Your <a class="underline text-brand-700 font-medium" href="<?= url('/birth-chart.php') ?>">birth chart</a> knows your Moon, Rising sign, and houses, and your personal forecast reads the sky against all of them.</p>
        <p class="mt-2 text-xs text-gray-500">Charts and forecasts are free and need no account. Create a free account to save charts, keep a daily journal, and see your patterns over time.</p>
    </div>

    <div class="text-xs text-gray-500 border-t border-gray-200 pt-4 space-y-1">
        <p>Houses here are solar houses: <?= h($info['name']) ?> is your 1st house, the next sign your 2nd, and so on. Days run midnight to midnight UTC.</p>
        <p>Astrology describes the weather, not your choices.</p>
        <p><a class="underline" href="<?= url('/horoscopes.php') ?>">All signs</a></p>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
