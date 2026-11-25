<?php
/**
 * Sun-sign horoscopes: pick a sign. No account needed.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';

$mySign = null;
if ($uid = getCurrentUserId()) {
    if ($row = as_w_primary_chart($uid)) {
        $pp = as_w_row_to_params($row);
        $mySign = strtolower(as_w_sun_sign($pp));
    }
}

$pageTitle = 'Horoscopes';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-8">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Horoscopes</h1>
        <p class="mt-3 text-gray-600 max-w-2xl mx-auto">Daily, weekly, and monthly horoscopes for every sun sign, worked out from where the planets actually are. For a forecast read against your whole chart, <a class="underline text-brand-700" href="<?= url('/birth-chart.php') ?>">make your birth chart</a> and press "See my forecast."</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
    <?php foreach (as_m_signs() as $key => $s): ?>
        <a href="<?= url('/horoscope.php') ?>?sign=<?= h($key) ?>&amp;period=daily"
           class="group bg-white rounded-xl border <?= $mySign === $key ? 'border-brand-400 ring-2 ring-brand-200' : 'border-gray-200' ?> p-4 sm:p-5 text-center hover:border-brand-400 hover:shadow-sm transition">
            <span class="block text-4xl text-brand-600"><?= as_w_gh(as_w_glyph($s['glyph'])) ?></span>
            <span class="block font-bold text-gray-900 mt-2"><?= h($s['name']) ?></span>
            <span class="block text-xs text-gray-500"><?= h($s['dates']) ?></span>
            <?php if ($mySign === $key): ?><span class="block text-xs text-brand-700 font-semibold mt-1">Your Sun sign</span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    </div>

    <p class="text-center text-sm text-gray-500 mt-8">Not sure of your sign near a cusp? Your <a class="underline" href="<?= url('/birth-chart.php') ?>">birth chart</a> settles it to the minute.</p>
    <p class="text-center text-xs text-gray-500 mt-2">Astrology describes the weather, not your choices.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
