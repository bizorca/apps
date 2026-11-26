<?php
/**
 * "The Moon today" card for the dashboard and the home page: phase, %
 * illuminated, sign, next exact phase, and (when a home place is saved) the
 * current planetary hour. Works signed out.
 *
 * Optional: $user (getCurrentUser()). Zone: the saved home place's, else
 * as_members.timezone, else ?tz= on the current URL, else America/Chicago.
 * Every variable is $mn-prefixed because this runs inside other pages.
 */
require_once AS_ROOT . '/includes/moon-pages.php';

$mnUserId = isset($user['id']) ? (int) $user['id'] : null;
$mnHome = as_mn_home($mnUserId);
$mnTz = $mnHome ? as_pf_tz((string) $mnHome['timezone'])
    : (!empty($user['timezone']) ? as_pf_tz((string) $user['timezone'])
    : (isset($_GET['tz']) ? as_pf_tz((string) $_GET['tz']) : AS_MN_FALLBACK_TZ));
$mnNowJd = as_mn_jd((float) time());
$mnMoon = as_mn_moon_at($mnNowJd);
$mnNext = as_mn_phases($mnNowJd, $mnNowJd + 8.0)[0] ?? null;
$mnVoid = null;
foreach (as_mn_voc($mnNowJd - 3.0, $mnNowJd + 0.001) as $mnV) {
    if ($mnV['start'] <= $mnNowJd && $mnV['end'] > $mnNowJd) $mnVoid = $mnV;
}
$mnHour = $mnHome ? as_mn_hour_at(time(), (float) $mnHome['lat'], (float) $mnHome['lon'], $mnTz)['hour'] : null;
$mnSouth = $mnHome && (float) $mnHome['lat'] < 0;
$mnToday = (new DateTimeImmutable('now', new DateTimeZone($mnTz)))->format('Y-m-d');
$mnQ = ['tz' => $mnTz];
?>
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="font-bold text-gray-900 mb-3">The Moon today</h3>
            <div class="flex items-center gap-4">
                <?= as_mn_disc_svg($mnMoon['illumination'], $mnMoon['waxing'], 56, $mnSouth, $mnMoon['phase_name']) ?>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900"><?= h($mnMoon['phase_name']) ?> in <?= as_mn_sign_html($mnMoon['sign']) ?></p>
                    <p class="text-xs text-gray-600"><?= round($mnMoon['illumination'] * 100) ?>% illuminated<?= $mnVoid ? ' &middot; void of course until ' . h(as_mn_fmt($mnVoid['end'], $mnTz, 'g:i a')) : '' ?></p>
                    <?php if ($mnNext): ?>
                    <p class="text-xs text-gray-500"><?= h(AS_MN_EXACT_NAMES[$mnNext['type']]) ?> <?= h(as_mn_fmt($mnNext['jd'], $mnTz, 'D M j, g:i a')) ?> (<?= h(as_mn_until($mnNext['jd'], $mnNowJd)) ?>)</p>
                    <?php endif; ?>
                    <?php if ($mnHour): ?>
                    <p class="text-xs text-gray-700 mt-1">Now: hour of <?= as_mn_planet_html($mnHour['ruler']) ?> until <?= h(as_mn_fmt($mnHour['end'], $mnTz, 'g:i a')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 mt-3">
                <a href="<?= h(url('/moon-day.php') . '?' . http_build_query($mnQ + ['d' => $mnToday], '', '&', PHP_QUERY_RFC3986)) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Today &rarr;</a>
                <a href="<?= h(url('/moon.php') . '?' . http_build_query($mnQ, '', '&', PHP_QUERY_RFC3986)) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Calendar</a>
                <a href="<?= h(url('/planetary-hours.php') . ($mnHome ? '' : '?' . http_build_query($mnQ, '', '&', PHP_QUERY_RFC3986))) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Planetary hours</a>
                <?php if ($mnUserId): ?><a href="<?= h(url('/moon-journal.php')) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Journal</a><?php endif; ?>
            </div>
        </div>
