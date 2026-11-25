<?php
/**
 * Dashboard card for numerology and cardology: today's Personal Day on the
 * primary saved numerology profile and the current 52-day period card on the
 * primary saved cardology profile, in the person's own time zone
 * (as_members.timezone, set on settings.php). Expects $user (getCurrentUser()).
 */
require_once AS_ROOT . '/includes/numerology-pages.php';
require_once AS_ROOT . '/includes/cardology-pages.php';
$ncTz = as_pf_tz($user['timezone'] ?? '');
$ncToday = as_pf_today($ncTz);
$ncNu = as_pf_primary('as_nu_profiles', (int) $user['id']);
$ncCd = as_pf_primary('as_cd_profiles', (int) $user['id']);
$ncNuP = $ncNu ? as_nu_row_params($ncNu) : null;
$ncCdP = $ncCd ? as_cd_row_params($ncCd) : null;
$ncDay = $ncNuP ? as_nu_cycles($ncNuP['b']['m'], $ncNuP['b']['d'], $ncToday) : null;
$ncPeriod = null;
if ($ncCdP && $ncToday->format('Y-m-d') >= $ncCdP['b']['iso']) {
    $ncCur = as_cd_current($ncCdP['b']['y'], $ncCdP['b']['m'], $ncCdP['b']['d'], $ncToday);
    $ncPeriod = $ncCur['period'] && $ncCur['period']['card'] ? $ncCur['period'] : null;
}
echo as_cd_css();
?>
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="font-bold text-gray-900 mb-1">Your numbers and cards today</h3>
            <p class="text-xs text-gray-500 mb-3"><?= h($ncToday->format('l, F j')) ?> &middot; For reflection, not prediction.</p>
            <?php if ($ncDay): ?>
            <div class="flex items-start gap-3 mb-3">
                <div class="w-10 text-center text-3xl font-bold text-brand-700 leading-none" style="font-family:Georgia,serif"><?= (int) $ncDay['personal_day'] ?></div>
                <div class="min-w-0 text-sm">
                    <p class="font-semibold text-gray-900">Personal Day <?= (int) $ncDay['personal_day'] ?> <span class="font-normal text-gray-500">&middot; <?= h($ncNu['label']) ?></span></p>
                    <p class="text-gray-700"><?= h(as_nu_m('personal_day', (int) $ncDay['personal_day'])) ?></p>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($ncPeriod): ?>
            <div class="flex items-start gap-3 mb-3">
                <a href="<?= h(as_cd_card_url($ncPeriod['card'])) ?>" class="w-10 flex-shrink-0"><?= as_cd_img($ncPeriod['card']) ?></a>
                <div class="min-w-0 text-sm">
                    <p class="font-semibold text-gray-900"><?= h(as_cd_card_name($ncPeriod['card'])) ?> <span class="font-normal text-gray-500">&middot; <?= h($ncCd['label']) ?></span></p>
                    <p class="text-gray-600">Your <?= h($ncPeriod['planet']) ?> period, through <?= h(date('F j', strtotime($ncPeriod['end_date']))) ?>.</p>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!$ncDay || !$ncPeriod): ?>
            <p class="text-sm text-gray-500 mb-3"><?= !$ncDay && !$ncPeriod ? 'Save a numerology or cardology profile to see your Personal Day and your current period card here.' : (!$ncDay ? 'Save a numerology profile to see your Personal Day here.' : 'Save a cardology profile to see your current period card here.') ?></p>
            <?php endif; ?>
            <div class="flex flex-wrap gap-x-4 gap-y-1">
                <a href="<?= h($ncNuP ? as_nu_url($ncNuP) : url('/numerology.php')) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Numerology &rarr;</a>
                <a href="<?= h($ncCdP ? as_cd_url($ncCdP) : url('/cardology.php')) ?>" class="text-brand-600 hover:text-brand-700 text-sm font-medium">Cardology &rarr;</a>
            </div>
        </div>
