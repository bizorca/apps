<?php
/**
 * Moon calendar: one month of phases, signs, exact phase times, sign
 * ingresses, void-of-course periods, and eclipses, in the viewer's zone.
 *
 *   ?y=2026&m=11&tz=America/Chicago[&lat=&lon=&place=][&vc=m]
 *
 * Computed from the URL alone (no session, no account). Without tz the page
 * reloads once with the browser's zone; without JavaScript it shows UTC.
 * lat/lon only orient the disc for the southern hemisphere and carry through
 * to the planetary hours links. vc=m adds Uranus, Neptune, and Pluto to the
 * void-of-course rule.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/moon-pages.php';

$home = as_mn_home(getCurrentUserId());
$p = as_mn_params($_GET, $home);
$tz = as_mn_zone($p);
$zone = new DateTimeZone($tz);
$now = new DateTimeImmutable('now', $zone);
$nowJd = as_mn_jd((float) time());

$y = (int) ($_GET['y'] ?? $now->format('Y'));
$m = (int) ($_GET['m'] ?? $now->format('n'));
if ($m < 1 || $m > 12 || $y < 1900 || $y > 2100 || ($y === 2100 && $m === 12)) {
    $y = (int) $now->format('Y');
    $m = (int) $now->format('n');
}
$first = new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m), $zone);
$nextFirst = $first->modify('+1 month');
$prev = $first->modify('-1 month');
$t0 = as_mn_local_midnight($first->format('Y-m-d'), $tz);
$t1 = as_mn_local_midnight($nextFirst->format('Y-m-d'), $tz);
$south = $p['has_loc'] && $p['lat'] < 0;

$phases = as_mn_phases($t0, $t1);
$ingresses = as_mn_ingresses($t0, $t1);
$vocs = as_mn_voc($t0, $t1, $p['vc']);
$eclipses = as_mn_eclipses($t0, $t1);
$upcoming = array_slice(as_mn_eclipses(max($t0, $nowJd), max($t0, $nowJd) + 400), 0, 4);

// Events keyed by local date.
$byDay = [];
$events = [];
foreach ($phases as $ph) {
    $label = AS_MN_EXACT_NAMES[$ph['type']];
    $extra = '';
    if ($ph['type'] === 'full') {
        $fn = as_mn_full_moon_name($ph['jd'], $tz);
        $extra = $fn['name'] . ($fn['blue'] ? ' (also a Blue Moon)' : '');
    }
    $sg = (int) floor(as_e_lon_ut('moon', $ph['jd']) / 30) % 12;
    $ev = ['jd' => $ph['jd'], 'kind' => 'phase', 'type' => $ph['type'], 'label' => $label, 'extra' => $extra, 'sign' => $sg];
    $events[] = $ev;
    $byDay[as_mn_local_date($ph['jd'], $tz)]['phase'] = $ev;
}
foreach ($ingresses as $in) {
    $ev = ['jd' => $in['jd'], 'kind' => 'ingress', 'sign' => $in['sign']];
    $events[] = $ev;
    $byDay[as_mn_local_date($in['jd'], $tz)]['ingress'] = $ev;
}
foreach ($vocs as $v) {
    $ev = ['jd' => max($v['start'], $t0), 'kind' => 'voc', 'v' => $v];
    $events[] = $ev;
    // Mark every local day the period touches.
    for ($d = as_mn_local_date(max($v['start'], $t0), $tz); $d <= as_mn_local_date(min($v['end'], $t1 - 1e-6), $tz); $d = (new DateTimeImmutable($d))->modify('+1 day')->format('Y-m-d')) {
        $byDay[$d]['voc'] = true;
    }
}
foreach ($eclipses as $e) {
    $ev = ['jd' => $e['jd'], 'kind' => 'eclipse', 'e' => $e];
    $events[] = $ev;
    $byDay[as_mn_local_date($e['jd'], $tz)]['eclipse'] = $e;
}
usort($events, fn($a, $b) => $a['jd'] <=> $b['jd']);

$days = [];
for ($d = $first; $d < $nextFirst; $d = $d->modify('+1 day')) {
    $days[] = as_mn_day($d->format('Y-m-d'), $tz);
}
$todayYmd = $now->format('Y-m-d');
$lead = (int) $first->format('w');
$fmtT = 'g:i a';

$pageTitle = 'Moon calendar, ' . $first->format('F Y');
require AS_ROOT . '/templates/header.php';
echo as_mn_css();
if ($p['tz'] === '') echo as_pf_tz_script();
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Moon calendar</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900"><?= h($first->format('F Y')) ?></h1>
        <p class="text-sm text-gray-500 mt-2"><?= h(as_mn_zone_note($tz, $t0)) ?><?= $p['has_loc'] ? ' &middot; ' . h($p['place'] !== '' ? $p['place'] : sprintf('%.2f, %.2f', $p['lat'], $p['lon'])) : '' ?></p>
    </div>

    <div class="flex items-center justify-between mb-4 gap-2">
        <a href="<?= h(as_mn_month_url($p, (int) $prev->format('Y'), (int) $prev->format('n'))) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-sm">&larr; <?= h($prev->format('F')) ?></a>
        <?php if ($first->format('Y-m') !== $now->format('Y-m')): ?>
        <a href="<?= h(as_mn_month_url($p, (int) $now->format('Y'), (int) $now->format('n'))) ?>" class="text-sm text-gray-600 hover:text-brand-600">This month</a>
        <?php endif; ?>
        <a href="<?= h(as_mn_month_url($p, (int) $nextFirst->format('Y'), (int) $nextFirst->format('n'))) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-sm"><?= h($nextFirst->format('F')) ?> &rarr;</a>
    </div>

    <!-- Grid (tablet and up) -->
    <div class="hidden sm:grid grid-cols-7 gap-px bg-gray-200 border border-gray-200 rounded-xl overflow-hidden">
        <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $wd): ?>
        <div class="bg-gray-50 text-center text-xs font-semibold text-gray-500 py-2"><?= $wd ?></div>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < $lead; $i++): ?><div class="bg-gray-50"></div><?php endfor; ?>
        <?php foreach ($days as $dy): $ev = $byDay[$dy['date']] ?? []; $isToday = $dy['date'] === $todayYmd; ?>
        <a href="<?= h(as_mn_day_url($p, $dy['date'])) ?>" class="bg-white hover:bg-brand-50 transition p-2 min-h-[118px] flex flex-col <?= $isToday ? 'ring-2 ring-inset ring-brand-400' : '' ?>">
            <div class="flex items-start justify-between">
                <span class="text-sm font-semibold <?= $isToday ? 'text-brand-700' : 'text-gray-800' ?>"><?= (int) substr($dy['date'], 8) ?></span>
                <?= as_mn_disc_svg($dy['illumination'], $dy['waxing'], 30, $south, $dy['phase_name'] . ', ' . round($dy['illumination'] * 100) . '% lit') ?>
            </div>
            <span class="text-xs text-gray-600 mt-1"><?= as_mn_sign_html($dy['sign']) ?></span>
            <?php if (!empty($ev['phase'])): ?>
            <span class="text-[11px] font-semibold text-brand-800 mt-1 leading-tight"><?= h($ev['phase']['label']) ?> <?= h(as_mn_fmt($ev['phase']['jd'], $tz, $fmtT)) ?></span>
            <?php endif; ?>
            <?php if (!empty($ev['ingress'])): ?>
            <span class="text-[11px] text-gray-600 leading-tight">&rarr; <?= h(AS_SIGNS[$ev['ingress']['sign']]) ?> <?= h(as_mn_fmt($ev['ingress']['jd'], $tz, $fmtT)) ?></span>
            <?php endif; ?>
            <?php if (!empty($ev['eclipse'])): ?>
            <span class="text-[11px] font-semibold text-violet-700 leading-tight"><?= h(as_mn_eclipse_label($ev['eclipse'])) ?></span>
            <?php endif; ?>
            <?php if (!empty($ev['voc'])): ?>
            <span class="mt-auto text-[10px] uppercase tracking-wide text-gray-400">void</span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- List (phones) -->
    <ul class="sm:hidden divide-y divide-gray-100 bg-white border border-gray-200 rounded-xl">
        <?php foreach ($days as $dy): $ev = $byDay[$dy['date']] ?? []; $isToday = $dy['date'] === $todayYmd; ?>
        <li>
            <a href="<?= h(as_mn_day_url($p, $dy['date'])) ?>" class="flex items-center gap-3 px-4 py-2.5 <?= $isToday ? 'mn-now' : '' ?>">
                <span class="w-14 text-sm <?= $isToday ? 'font-bold text-brand-700' : 'text-gray-700' ?>"><?= h((new DateTimeImmutable($dy['date']))->format('D j')) ?></span>
                <?= as_mn_disc_svg($dy['illumination'], $dy['waxing'], 26, $south) ?>
                <span class="flex-1 min-w-0 text-sm text-gray-700">
                    <?= as_mn_sign_html($dy['sign']) ?>
                    <?php if (!empty($ev['phase'])): ?><span class="block text-xs font-semibold text-brand-800"><?= h($ev['phase']['label']) ?> <?= h(as_mn_fmt($ev['phase']['jd'], $tz, $fmtT)) ?></span><?php endif; ?>
                    <?php if (!empty($ev['ingress'])): ?><span class="block text-xs text-gray-500">Enters <?= h(AS_SIGNS[$ev['ingress']['sign']]) ?> <?= h(as_mn_fmt($ev['ingress']['jd'], $tz, $fmtT)) ?></span><?php endif; ?>
                    <?php if (!empty($ev['eclipse'])): ?><span class="block text-xs font-semibold text-violet-700"><?= h(as_mn_eclipse_label($ev['eclipse'])) ?></span><?php endif; ?>
                </span>
                <span class="text-xs text-gray-400"><?= round($dy['illumination'] * 100) ?>%</span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <p class="text-xs text-gray-500 mt-2">Each day's disc and sign are the Moon at local noon. "Void" marks days touched by a void-of-course Moon. Tap a day for details.</p>

    <div class="grid md:grid-cols-3 gap-6 mt-8">
        <section class="md:col-span-2 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="ev-h">
            <h2 id="ev-h" class="text-lg font-bold text-gray-900 mb-3">This month, in order</h2>
            <ul class="space-y-2 text-sm">
                <?php foreach ($events as $ev): ?>
                <li class="flex gap-3">
                    <span class="w-32 flex-shrink-0 text-gray-500"><?= h(as_mn_fmt($ev['jd'], $tz, 'D M j, g:i a')) ?></span>
                    <span class="text-gray-800">
                    <?php if ($ev['kind'] === 'phase'): ?>
                        <strong><?= h($ev['label']) ?></strong> in <?= as_mn_sign_html($ev['sign']) ?><?= $ev['extra'] !== '' ? ' &middot; ' . h($ev['extra']) : '' ?>
                    <?php elseif ($ev['kind'] === 'ingress'): ?>
                        Moon enters <?= as_mn_sign_html($ev['sign']) ?>
                    <?php elseif ($ev['kind'] === 'eclipse'): $e = $ev['e']; ?>
                        <strong class="text-violet-700"><?= h(as_mn_eclipse_label($e)) ?></strong> in <?= as_mn_sign_html($e['sign']) ?> (greatest eclipse)
                    <?php else: $v = $ev['v']; ?>
                        <span class="text-gray-600">Void of course<?= $v['start'] < $t0 ? ' (since ' . h(as_mn_fmt($v['start'], $tz, 'M j, g:i a')) . ')' : '' ?>
                        <?php if ($v['last']): ?>after the Moon's <?= h(as_mn_aspect_phrase($v['last'])) ?><?php else: ?>for its whole time in <?= h(AS_SIGNS[$v['sign']]) ?><?php endif; ?>,
                        until <?= h(as_mn_fmt($v['end'], $tz, 'D g:i a')) ?> (enters <?= h(AS_SIGNS[$v['next_sign']]) ?>)</span>
                    <?php endif; ?>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
            <p class="text-xs text-gray-500 mt-4">
                Void of course counts the Moon's conjunction, sextile, square, trine, and opposition to
                <?= $p['vc'] ? 'the Sun through Pluto (modern rule).' : 'the Sun through Saturn, as William Lilly did.' ?>
                <a class="text-brand-600 hover:text-brand-700 underline" href="<?= h(url('/moon.php') . '?' . as_mn_query(array_merge($p, ['vc' => !$p['vc']]), ['y' => $y, 'm' => $m])) ?>"><?= $p['vc'] ? 'Use the traditional rule' : 'Include Uranus, Neptune, and Pluto' ?></a>.
            </p>
        </section>

        <aside class="space-y-6">
            <section class="bg-white border border-gray-200 rounded-2xl p-5" aria-labelledby="ecl-h">
                <h2 id="ecl-h" class="text-lg font-bold text-gray-900 mb-3">Coming eclipses</h2>
                <ul class="space-y-2 text-sm">
                    <?php foreach ($upcoming as $e): ?>
                    <li>
                        <a class="text-brand-700 hover:text-brand-800 font-medium" href="<?= h(as_mn_day_url($p, as_mn_local_date($e['jd'], $tz))) ?>"><?= h(as_mn_fmt($e['jd'], $tz, 'M j, Y')) ?></a>
                        <span class="block text-gray-700"><?= h(as_mn_eclipse_label($e)) ?> in <?= h(AS_SIGNS[$e['sign']]) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <p class="text-xs text-gray-500 mt-3">Where an eclipse can be seen depends on where you are; a solar eclipse is visible only along its path.</p>
            </section>
            <section class="bg-brand-50 border border-brand-100 rounded-2xl p-5 text-sm text-brand-900">
                <h2 class="font-bold mb-2">Planetary hours</h2>
                <p>The old hour-by-hour almanac: each hour of the day ruled by one of the seven classical planets, counted from your local sunrise.</p>
                <a href="<?= h(as_mn_hours_url($p)) ?>" class="inline-block mt-2 font-medium text-brand-700 hover:text-brand-800 underline">See today's planetary hours &rarr;</a>
            </section>
            <section class="bg-white border border-gray-200 rounded-2xl p-5 text-sm text-gray-700">
                <h2 class="font-bold text-gray-900 mb-2">Moon journal</h2>
                <?php if (isLoggedIn()): ?>
                <p>Note how each day felt, then see whether your mood follows the Moon.</p>
                <a href="<?= h(url('/moon-journal.php')) ?>" class="inline-block mt-2 font-medium text-brand-700 hover:text-brand-800 underline">Open my moon journal &rarr;</a>
                <?php else: ?>
                <p>The calendar is free with no account. Create a free account to keep a daily moon journal and see your mood by phase.</p>
                <a href="<?= h(authUrl('register', url('/moon-journal.php'))) ?>" class="inline-block mt-2 font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                <?php endif; ?>
            </section>
        </aside>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
