<?php
/**
 * Dashboard card for Western astrology: today's tone on the primary saved
 * chart, with links to the forecast, horoscope, charts, and trends.
 * Expects $user (getCurrentUser()).
 */
require_once AS_ROOT . '/includes/western-forecast.php';
$wRow = as_w_primary_chart((int) $user['id']);
$wToday = null;
if ($wRow) {
    $wP = as_w_row_to_params($wRow);
    $wTz = $wP['tz']; // the same zone the forecast page uses by default
    $wDay = (new DateTimeImmutable('now', new DateTimeZone($wTz)))->format('Y-m-d');
    $wC = as_w_compute($wP);
    $wToday = as_w_tone_at($wC['chart'], as_w_noon_utc($wDay, $wTz));
    $wSun = as_w_sun_sign($wP);
    $wCheck = getDB()->prepare('SELECT COUNT(*) FROM as_checkins WHERE user_id = ?');
    $wCheck->execute([(int) $user['id']]);
    $wCheckins = (int) $wCheck->fetchColumn();
}
?>
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="font-bold text-gray-900 mb-2">Birth Chart &amp; Forecast</h3>
            <?php if ($wRow && $wToday): $wm = $wToday['snapshot']['bodies']['moon']; ?>
            <p class="text-sm text-gray-600 mb-1"><?= h($wRow['label']) ?> &middot; <?= as_w_gh(as_w_sign_glyph($wSun)) ?> <?= h($wSun) ?> Sun</p>
            <p class="text-sm text-gray-800 mb-1"><span class="font-semibold">Today: <?= h($wToday['tone']['label']) ?>.</span> <?= h($wToday['tone']['summary']) ?></p>
            <p class="text-xs text-gray-500 mb-3"><?= h($wToday['snapshot']['moon_phase']['name']) ?> in <?= h($wm['sign']) ?><?= $wm['house'] ? ', your ' . h(as_w_ordinal((int) $wm['house'])) . ' house' : '' ?>. <?= $wCheckins ? (int) $wCheckins . ' journal check-in' . ($wCheckins === 1 ? '' : 's') . ' so far.' : 'Check in from your daily forecast to start your journal.' ?></p>
            <div class="flex flex-wrap gap-x-4 gap-y-1">
                <a href="<?= url('/forecast-personal.php') ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Today's forecast &rarr;</a>
                <a href="<?= url('/horoscope.php') ?>?sign=<?= h(strtolower($wSun)) ?>&amp;period=daily" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Horoscope</a>
                <a href="<?= url('/my-charts.php') ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">My charts</a>
                <a href="<?= url('/trends.php') ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Trends</a>
            </div>
            <?php else: ?>
            <p class="text-sm text-gray-500 mb-3">Make your Western birth chart with your birth time and place, then save it. Your daily forecast, journal, and trends open on it.</p>
            <div class="flex flex-wrap gap-x-4 gap-y-1">
                <a href="<?= url('/birth-chart.php') ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Make my birth chart &rarr;</a>
                <a href="<?= url('/horoscopes.php') ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Horoscopes</a>
            </div>
            <?php endif; ?>
        </div>
