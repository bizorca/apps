<?php
/**
 * A birth chart, rendered entirely from URL parameters (see
 * includes/western-chart.php), so it needs no session and can be bookmarked,
 * shared, and printed. Signed-in visitors can save it; signed-out visitors are
 * sent through sign-in and auth-return.php saves it for them.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';

// No JavaScript on the form: look the typed place up here, then redirect to the full URL.
if ((($_GET['lat'] ?? '') === '' || ($_GET['tz'] ?? '') === '') && trim((string) ($_GET['place'] ?? '')) !== '') {
    $back = $_GET;
    unset($back['lat'], $back['lon'], $back['tz']);
    $found = as_w_geocode_cached((string) $_GET['place']);
    if ($found === null || !$found) {
        header('Location: ' . url('/birth-chart.php') . '?' . http_build_query($back + ['err' => $found === null ? 'busy' : 'place']));
        exit;
    }
    $q = $_GET;
    $q['lat'] = $found[0]['lat'];
    $q['lon'] = $found[0]['lon'];
    $q['tz'] = $found[0]['timezone'];
    $q['place'] = $found[0]['label'];
    header('Location: ' . url('/chart.php') . '?' . http_build_query($q));
    exit;
}

$parsed = as_w_parse_params($_GET);
if (!$parsed['params']) {
    $back = array_intersect_key($_GET, array_flip(['n', 'd', 't', 'tu', 'place', 'hs']));
    header('Location: ' . url('/birth-chart.php') . '?' . http_build_query($back + ['err' => 'input']));
    exit;
}
$p = $parsed['params'];
$c = as_w_compute($p);
$chart = $c['chart'];
$known = $c['time_known'];
$bodies = $chart['bodies'];
$signs = as_m_signs();
$bodyInfo = as_m_bodies();
$houseInfo = as_m_houses();
$aspectInfo = as_m_aspects();

$userId = getCurrentUserId();
$saved = $userId ? as_w_find_saved($userId, $p) : null;

$name = $p['n'];
$title = $name !== '' ? $name . "'s Birth Chart" : 'Birth Chart';
$birthDate = (new DateTimeImmutable($p['d']))->format('F j, Y');
$query = as_w_query($p);
$forecastUrl = url('/forecast-personal.php') . '?' . as_w_query($p, ['period' => 'daily']);
$selfUrl = url('/chart.php') . '?' . $query;

$sun = $bodies['sun'];
$moon = $bodies['moon'];
$ascSign = $known && $chart['angles'] ? as_sign($chart['angles']['asc']) : null;
$mcSign = $known && $chart['angles'] ? as_sign($chart['angles']['mc']) : null;

$aspectGlyph = fn(string $t) => as_w_glyph($aspectInfo[$t]['glyph']);
$aspectColor = fn(string $t) => in_array($t, ['trine', 'sextile'], true) ? 'text-indigo-700' : ($t === 'conjunction' ? 'text-amber-700' : 'text-orange-700');
$elementBg = ['Fire' => 'bg-orange-400', 'Earth' => 'bg-amber-700', 'Air' => 'bg-sky-400', 'Water' => 'bg-blue-600'];
$modBg = ['Cardinal' => 'bg-brand-500', 'Fixed' => 'bg-brand-700', 'Mutable' => 'bg-brand-300'];

$planetKeys = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'north_node'];
$aspects = $chart['aspects'];

$pageTitle = $title;
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-5xl mx-auto">

    <!-- Title -->
    <div class="text-center mb-6">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900"><?= h($title) ?></h1>
        <p class="mt-2 text-gray-600">
            <?= h($birthDate) ?> &middot; <?= $known ? h($p['t']) : 'birth time unknown' ?>
            <?php if ($p['place'] !== ''): ?>&middot; <?= h($p['place']) ?><?php endif; ?>
        </p>
        <p class="mt-1 text-sm text-gray-500 no-print">
            <a href="<?= url('/birth-chart.php') . '?' . h($query) . ($known ? '' : '&amp;tu=1') ?>" class="hover:text-brand-600 underline">Edit birth details</a>
            <?php if ($known): ?>
            &middot; Houses:
            <?php foreach (AS_W_HOUSE_SYSTEMS as $k => $label): ?>
                <?php if ($k === $p['hs']): ?><span class="font-semibold text-gray-700"><?= h($label) ?></span><?php else: ?><a class="underline hover:text-brand-600" href="<?= url('/chart.php') . '?' . h(as_w_query(array_merge($p, ['hs' => $k]))) ?>"><?= h($label) ?></a><?php endif; ?>
            <?php endforeach; ?>
            <?php endif; ?>
        </p>
    </div>

    <!-- Actions -->
    <div class="no-print bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <a href="<?= h($forecastUrl) ?>" id="forecast-link" class="text-center bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">See my forecast</a>
            <?php if ($saved): ?>
                <span class="text-center text-sm text-green-800 bg-green-50 border border-green-200 px-4 py-2.5 rounded-lg">Saved as &ldquo;<?= h($saved['label']) ?>&rdquo; &middot; <a href="<?= url('/my-charts.php') ?>" class="underline">My charts</a></span>
            <?php else: ?>
            <form method="POST" action="<?= url('/chart-save.php') ?>" class="flex flex-col sm:flex-row gap-2">
                <?= csrfField() ?>
                <?php foreach (['n', 'd', 't', 'lat', 'lon', 'tz', 'place', 'hs'] as $k): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= h((string) ($p[$k] ?? '')) ?>">
                <?php endforeach; ?>
                <?php if ($userId): ?>
                <input type="text" name="label" maxlength="60" placeholder="Label, e.g. Me or Partner" class="rounded-lg border border-gray-300 px-3 py-2.5 text-sm">
                <button type="submit" class="border border-brand-600 text-brand-700 px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Save chart</button>
                <?php else: ?>
                <button type="submit" name="intent" value="register" class="border border-brand-600 text-brand-700 px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Save chart (free account)</button>
                <button type="submit" name="intent" value="login" class="text-sm text-gray-600 hover:text-brand-600 underline px-2">or sign in to save</button>
                <?php endif; ?>
            </form>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="sm:ml-auto text-sm text-gray-600 hover:text-brand-600 underline">Print</button>
        </div>
        <p class="mt-3 text-xs text-gray-500">Charts and forecasts are free and need no account. Create a free account to save charts, keep a daily journal, and see your patterns over time. This page's address holds the whole chart, so you can bookmark it or share the link.</p>
    </div>

    <!-- Big Three -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Your Big Three</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php
            $big = [
                ['Sun', $sun['sign'], as_m_in_sign('sun', $sun['sign']), 'Who you are becoming: your core drive.', null],
                ['Moon', $moon['sign'], as_m_in_sign('moon', $moon['sign']), 'What you need to feel safe and at home.', $known ? null : 'Approximate without a birth time.'],
                ['Rising', $ascSign['sign'] ?? null, $ascSign ? as_m_in_sign('asc', $ascSign['sign']) : '', 'How you meet the world and begin things.', null],
            ];
            foreach ($big as [$label, $sg, $text, $sub, $note]): ?>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs uppercase tracking-wider text-gray-500"><?= h($label) ?></p>
                <?php if ($sg): ?>
                <p class="text-2xl font-bold text-gray-900 mt-1"><span class="text-brand-600"><?= as_w_gh(as_w_sign_glyph($sg)) ?></span> <?= h($sg) ?></p>
                <p class="text-xs text-gray-500 mb-3"><?= h($sub) ?><?= $note ? ' ' . h($note) : '' ?></p>
                <p class="text-sm text-gray-700 leading-relaxed"><?= h($text) ?></p>
                <?php else: ?>
                <p class="text-2xl font-bold text-gray-400 mt-1">Unknown</p>
                <p class="text-sm text-gray-600 mt-3">Your Rising sign changes about every two hours, so it needs a birth time. If you can find yours (a birth certificate or hospital record often has it), <a class="underline text-brand-700" href="<?= url('/birth-chart.php') . '?' . h($query) ?>">add it here</a>.</p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$known): ?>
        <div class="mt-4 rounded-lg p-4 bg-amber-50 text-amber-900 border border-amber-200 text-sm">
            <p><strong>No birth time:</strong> This is a noon chart, so it has no houses and no Ascendant. The Moon moves about 13° a day, so its degree here could be off by up to 6 or 7 degrees.</p>
            <?php if ($c['moon_edge']): ?>
            <p class="mt-2">The Moon changed signs on this day. It was in <?= h($c['moon_edge']['early']) ?> at midnight and in <?= h($c['moon_edge']['late']) ?> by 11:59 p.m., so your Moon could be in <?= h($moon['sign'] === $c['moon_edge']['early'] ? $c['moon_edge']['late'] : $c['moon_edge']['early']) ?> instead of <?= h($moon['sign']) ?>. Read both and see which one sounds like you.</p>
            <?php else: ?>
            <p class="mt-2">The Moon stayed in <?= h($moon['sign']) ?> all day, so your Moon sign is certain even without the time.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Wheel -->
    <section class="mb-10">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
            <div class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 p-1 sm:p-4">
                <div class="max-w-xl mx-auto"><?= as_w_wheel_svg($chart, $known) ?></div>
                <div class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-gray-600 mt-2 px-2">
                    <span><span class="inline-block w-5 border-t-2 border-indigo-700 align-middle"></span> flowing (trine, sextile)</span>
                    <span><span class="inline-block w-5 border-t-2 border-orange-700 align-middle"></span> tense (square, opposition)</span>
                    <span><svg width="9" height="9" class="inline align-middle" aria-hidden="true"><circle cx="4.5" cy="4.5" r="4" fill="#a16207"/></svg> conjunction</span>
                    <span><span class="text-orange-700">℞</span> retrograde</span>
                </div>
                <?php if (!$known): ?>
                <p class="text-xs text-gray-500 text-center mt-2 px-2">Without a birth time the wheel starts at 0° Aries on the left and has no houses.</p>
                <?php endif; ?>
            </div>
            <div class="lg:col-span-2 space-y-4 text-sm">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="font-semibold text-gray-900 mb-1">Time used</h3>
                    <p class="text-gray-700"><?= h(as_w_time_note($p, $c)) ?></p>
                    <p class="text-gray-500 mt-2 text-xs">Place: <?= h($p['place'] !== '' ? $p['place'] : 'not named') ?> (<?= h(sprintf('%.4f', $p['lat'])) ?>, <?= h(sprintf('%.4f', $p['lon'])) ?>). Daylight saving and historical time zone changes come from the standard tz database. If the time looks wrong, check it against the birth record.</p>
                </div>
                <?php if ($known): ?>
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="font-semibold text-gray-900 mb-1">Houses</h3>
                    <p class="text-gray-700"><?= h(AS_W_HOUSE_SYSTEMS[$chart['house_system']] ?? ucfirst(str_replace('_', ' ', (string) $chart['house_system']))) ?> houses. Ascendant <?= h(as_w_pos($chart['angles']['asc'])) ?>, Midheaven <?= h(as_w_pos($chart['angles']['mc'])) ?>.</p>
                    <?php if ($chart['house_note'] !== ''): ?>
                    <p class="text-amber-800 mt-2"><?= h($chart['house_note']) ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Tables -->
    <section class="mb-10 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <h2 class="font-bold text-gray-900 px-4 pt-4 pb-2">Positions</h2>
            <div class="overflow-x-auto relative">
            <table class="w-full text-[13px] sm:text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr><th class="text-left pl-3 pr-1 py-2">Body</th><th class="text-left px-1 sm:px-2 py-2">Sign</th><th class="text-right px-1 sm:px-2 py-2">Deg</th><?php if ($known): ?><th class="text-right px-1 sm:px-2 py-2">House</th><?php endif; ?><th class="px-3 py-2 text-left" title="Retrograde">Rx</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php foreach ($planetKeys as $b): $x = $bodies[$b]; ?>
                    <tr>
                        <td class="pl-3 pr-1 py-1.5 whitespace-nowrap"><span class="inline-block w-5 text-center"><?= as_w_gh(as_w_body_glyph($b)) ?></span> <?= h($bodyInfo[$b]['name']) ?></td>
                        <td class="px-1 sm:px-2 py-1.5 whitespace-nowrap"><span class="hidden sm:inline"><?= as_w_gh(as_w_sign_glyph($x['sign'])) ?> </span><?= h($x['sign']) ?></td>
                        <td class="px-2 py-1.5 text-right tabular-nums"><?= h($x['dms']) ?><?= (!$known && $b === 'moon') ? '*' : '' ?></td>
                        <?php if ($known): ?><td class="px-2 py-1.5 text-right"><?= (int) $x['house'] ?></td><?php endif; ?>
                        <td class="px-3 py-1.5 text-orange-700"><?= ($x['retrograde'] && $b !== 'north_node') ? '<span title="retrograde">℞</span>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($known): foreach (['asc' => 'Ascendant', 'mc' => 'Midheaven'] as $k => $lab): $s = as_sign($chart['angles'][$k]); ?>
                    <tr>
                        <td class="px-4 py-1.5 whitespace-nowrap"><span class="inline-block w-5 text-center text-xs font-bold"><?= $k === 'asc' ? 'AC' : 'MC' ?></span> <?= $lab ?></td>
                        <td class="px-1 sm:px-2 py-1.5"><span class="hidden sm:inline"><?= as_w_gh(as_w_sign_glyph($s['sign'])) ?> </span><?= h($s['sign']) ?></td>
                        <td class="px-2 py-1.5 text-right tabular-nums"><?= h($s['dms']) ?></td>
                        <td class="px-2 py-1.5 text-right"><?= $k === 'asc' ? 1 : 10 ?></td><td></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
            <p class="px-4 py-2 text-xs text-gray-500">The node is the mean North Node; the South Node sits exactly opposite.<?= $known ? '' : ' *Approximate without a birth time.' ?></p>
        </div>

        <div class="space-y-6">
            <?php if ($known): ?>
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <h2 class="font-bold text-gray-900 px-4 pt-4 pb-2">House cusps</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 text-sm px-4 pb-4 gap-y-1">
                <?php for ($hn = 1; $hn <= 12; $hn++): $s = as_sign($chart['houses'][$hn]); ?>
                    <div><span class="inline-block w-6 text-gray-500"><?= $hn ?></span><?= h($s['dms']) ?> <?= as_w_gh(as_w_sign_glyph($s['sign'])) ?></div>
                <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <h2 class="font-bold text-gray-900 px-4 pt-4 pb-2">Aspect grid</h2>
                <?php
                $gridKeys = $planetKeys;
                if ($known) {
                    $gridKeys[] = 'asc';
                    $gridKeys[] = 'mc';
                }
                $amap = [];
                foreach ($aspects as $a) {
                    $amap[$a['a'] . '|' . $a['b']] = $a;
                    $amap[$a['b'] . '|' . $a['a']] = $a;
                }
                ?>
                <div class="overflow-x-auto px-2 pb-3">
                <table class="text-xs mx-auto border-collapse">
                    <?php foreach ($gridKeys as $i => $row): if ($i === 0) continue; ?>
                    <tr>
                        <th class="pr-1 text-right font-normal text-gray-600 w-7"><?= as_w_gh(as_w_body_glyph($row)) ?></th>
                        <?php for ($j = 0; $j < $i; $j++): $a = $amap[$row . '|' . $gridKeys[$j]] ?? null; ?>
                        <td class="w-6 h-6 sm:w-7 sm:h-7 border border-gray-200 text-center text-sm <?= $a ? $aspectColor($a['type']) : '' ?>"<?= $a ? ' title="' . h(as_w_body_name($a['a']) . ' ' . $a['type'] . ' ' . as_w_body_name($a['b']) . ', orb ' . number_format($a['orb'], 1) . '°') . '"' : '' ?>><?= $a ? as_w_gh($aspectGlyph($a['type'])) : '' ?></td>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>
                    <tr><th></th><?php foreach (array_slice($gridKeys, 0, -1) as $col): ?><th class="font-normal text-gray-600 pt-1"><?= as_w_gh(as_w_body_glyph($col)) ?></th><?php endforeach; ?></tr>
                </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Planets -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-1">Your planets</h2>
        <p class="text-sm text-gray-500 mb-4">Each planet is a part of you. The sign shows its style; <?= $known ? 'the house shows the area of life where it plays out.' : 'with a birth time, the house would show where in life it plays out.' ?></p>
        <div class="space-y-4">
        <?php foreach ($planetKeys as $b): $x = $bodies[$b]; $inSign = as_m_in_sign($b, $x['sign']); $inHouse = $known ? as_m_in_house($b, (int) $x['house']) : ''; ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900">
                    <span class="text-brand-600"><?= as_w_gh(as_w_body_glyph($b)) ?></span>
                    <?= h($bodyInfo[$b]['name']) ?> in <?= h($x['sign']) ?><?= $known ? ', ' . h(as_w_ordinal((int) $x['house'])) . ' house' : '' ?>
                    <?php if ($x['retrograde'] && $b !== 'north_node'): ?><span class="text-xs font-normal text-orange-700 ml-1">℞ retrograde</span><?php endif; ?>
                </h3>
                <p class="text-xs text-gray-500 mb-2"><?= h($x['dms']) ?> <?= h($x['sign']) ?> &middot; <?= h(implode(', ', array_slice($bodyInfo[$b]['keywords'], 0, 3))) ?></p>
                <?php if ($inSign !== ''): ?><p class="text-sm text-gray-700 leading-relaxed"><?= h($inSign) ?></p><?php endif; ?>
                <?php if ($inHouse !== ''): ?><p class="text-sm text-gray-700 leading-relaxed mt-2"><span class="font-semibold"><?= h($houseInfo[(int) $x['house']]['theme']) ?>.</span> <?= h($inHouse) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if ($known): ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><span class="text-brand-600 text-sm">MC</span> Midheaven in <?= h($mcSign['sign']) ?></h3>
                <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= h(as_m_in_sign('mc', $mcSign['sign'])) ?></p>
            </article>
        <?php endif; ?>
        </div>
    </section>

    <!-- Aspects -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-1">Aspects</h2>
        <p class="text-sm text-gray-500 mb-4">Aspects are the angles between planets, the conversations going on inside your chart. The tightest ones (smallest orb) speak loudest, so they come first. Tap one to read it.</p>
        <?php if (!$aspects): ?>
            <p class="text-sm text-gray-600">No major aspects in this chart.</p>
        <?php endif; ?>
        <div class="space-y-2">
        <?php foreach ($aspects as $i => $a):
            $text = as_m_aspect($a['a'], $a['b'], $a['type']);
            if ($i === 10): ?>
            </div>
            <details class="mt-2 group">
                <summary class="cursor-pointer text-sm text-brand-700 font-medium hover:text-brand-800 py-2">Show <?= count($aspects) - 10 ?> more aspects</summary>
                <div class="space-y-2 mt-2">
            <?php endif; ?>
            <details class="bg-white rounded-lg border border-gray-200">
                <summary class="cursor-pointer px-4 py-3 text-sm flex items-center gap-2">
                    <span class="w-5 text-center <?= $aspectColor($a['type']) ?>"><?= as_w_gh($aspectGlyph($a['type'])) ?></span>
                    <span class="font-medium text-gray-900"><?= h(as_w_body_name($a['a'])) ?> <?= h($a['type']) ?> <?= h(as_w_body_name($a['b'])) ?></span>
                    <span class="ml-auto text-xs text-gray-500 whitespace-nowrap">orb <?= number_format($a['orb'], 1) ?>°</span>
                </summary>
                <p class="px-4 pb-4 text-sm text-gray-700 leading-relaxed"><?= h($text) ?></p>
            </details>
        <?php endforeach; ?>
        <?php if (count($aspects) > 10): ?>
                </div>
            </details>
        <?php else: ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Balance -->
    <section class="mb-10 grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ([['Elements', $chart['elements'], $elementBg, as_m_element_balance($chart['elements'])], ['Modalities', $chart['modalities'], $modBg, as_m_modality_balance($chart['modalities'])]] as [$label, $counts, $colors, $text]):
            $total = max(1, array_sum($counts)); ?>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h2 class="font-bold text-gray-900 mb-3"><?= h($label) ?></h2>
            <div class="space-y-2 mb-4">
            <?php foreach ($counts as $k => $n): ?>
                <div class="flex items-center gap-3 text-sm">
                    <span class="w-20 text-gray-700"><?= h($k) ?></span>
                    <span class="flex-1 bg-gray-100 rounded-full h-3 overflow-hidden"><span class="block h-3 <?= $colors[$k] ?? 'bg-gray-400' ?>" style="width: <?= round(100 * $n / $total) ?>%"></span></span>
                    <span class="w-6 text-right tabular-nums text-gray-600"><?= (int) $n ?></span>
                </div>
            <?php endforeach; ?>
            </div>
            <p class="text-sm text-gray-700 leading-relaxed"><?= h($text) ?></p>
            <p class="text-xs text-gray-500 mt-2">Counts the Sun through Pluto<?= $known ? ' and the Ascendant' : '' ?>.</p>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- Sacred geometry (public/js/geometry-solids.js, mounted below) -->
    <section class="mb-10 no-print" aria-labelledby="geo-h">
        <h2 id="geo-h" class="text-xl font-bold text-gray-900 mb-1">Your chart in sacred geometry</h2>
        <p class="text-sm text-gray-500 mb-4">Plato matched four of the five regular solids to the elements. Here each one is sized by how many of your placements fall in its element. Tap a solid to read about it.</p>
        <div class="bg-white rounded-2xl border border-gray-200 p-4 sm:p-6">
            <div id="chart-solids"></div>
            <div class="mt-6 pt-5 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1">
                    <h3 class="font-semibold text-gray-900">Your personal mandala</h3>
                    <p class="text-sm text-gray-600">A modern design drawn from this chart: petals for the signs, jewels for the planets, lines for the closest aspects. Download it or color it in.</p>
                </div>
                <a href="<?= h(url('/mandala.php') . '?' . $query) ?>" class="text-center bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">See my mandala</a>
            </div>
        </div>
    </section>

    <div class="no-print text-center bg-white rounded-2xl border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900">What is the sky doing to this chart now?</h2>
        <p class="text-sm text-gray-600 mt-1 mb-4">Your personal forecast reads today's planets against this chart: the day's tone, the Moon's house, and the transits that matter most.</p>
        <a href="<?= h($forecastUrl) ?>" class="forecast-link inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">See my forecast</a>
    </div>

    <p class="no-print text-center text-sm text-gray-600 mt-6">The same birth in the sidereal zodiac: <a class="underline hover:text-brand-600" href="<?= h(url('/vedic-chart.php') . '?' . $query) ?>">see my Vedic chart</a>. For two people, try <a class="underline hover:text-brand-600" href="<?= h(url('/compatibility.php')) ?>">compatibility</a>.</p>
</div>

<script>
// Carry the visitor's own time zone to the forecast, so "today" is their today.
(function () {
    try {
        var z = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (!z) return;
        document.querySelectorAll('#forecast-link, .forecast-link').forEach(function (a) {
            a.href = a.href + '&ctz=' + encodeURIComponent(z);
        });
    } catch (e) {}
})();
</script>

<?php require_once AS_ROOT . '/includes/geometry-content.php'; ?>
<script src="<?= h(url('/js/geometry-solids.js')) ?>"></script>
<script>
SacredSolids.mount(document.getElementById('chart-solids'), {elements: <?= json_encode($chart['elements']) ?>, solids: <?= json_encode(as_geo_solids(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>, theme: 'light'});
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
