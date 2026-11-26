<?php
/**
 * A Vedic (Jyotish) chart, rendered entirely from URL parameters (the same
 * ones as chart.php, plus node and style; see includes/vedic-pages.php), so
 * it needs no session and can be bookmarked and shared.
 *
 * POST saves the birth details and a label to as_vedic_charts. Signed out:
 * held as as_pending_vedic and claimed by auth-return.php (claimPendingVedic()).
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/vedic-pages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parsed = as_vd_parse_params($_POST);
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? '')) || !$parsed['params']) {
        setFlash('error', $parsed['params'] ? 'That form expired. Please try saving again.' : 'Those birth details could not be saved. Please make the chart again.');
        header('Location: ' . ($parsed['params'] ? as_vd_url($parsed['params']) : url('/vedic.php')), true, 303);
        exit;
    }
    $p = $parsed['params'];
    $label = as_w_clean_text($_POST['label'] ?? '', 60);
    $userId = getCurrentUserId();
    if (!$userId) {
        tl_session(true);
        $_SESSION['as_pending_vedic'] = ['params' => $p, 'label' => $label];
        $intent = ($_POST['intent'] ?? '') === 'login' ? 'login' : 'register';
        header('Location: ' . authUrl($intent, as_vd_url($p)), true, 303);
        exit;
    }
    $id = as_vd_save_chart($userId, $p, $label);
    setFlash($id ? 'success' : 'error', $id
        ? 'Chart saved. Find it any time under <a class="underline" href="' . h(url('/vedic.php')) . '#mine">My Vedic charts</a>.'
        : 'You have reached the limit of ' . AS_VD_MAX_CHARTS . ' saved Vedic charts. Delete one to save another.');
    header('Location: ' . as_vd_url($p), true, 303);
    exit;
}

// No JavaScript on the form: look the typed place up here, then redirect to the full URL.
if ((($_GET['lat'] ?? '') === '' || ($_GET['tz'] ?? '') === '') && trim((string) ($_GET['place'] ?? '')) !== '') {
    $back = $_GET;
    unset($back['lat'], $back['lon'], $back['tz']);
    $found = as_w_geocode_cached((string) $_GET['place']);
    if ($found === null || !$found) {
        header('Location: ' . url('/vedic.php') . '?' . http_build_query($back + ['err' => $found === null ? 'busy' : 'place']));
        exit;
    }
    $q = $_GET;
    $q['lat'] = $found[0]['lat'];
    $q['lon'] = $found[0]['lon'];
    $q['tz'] = $found[0]['timezone'];
    $q['place'] = $found[0]['label'];
    header('Location: ' . url('/vedic-chart.php') . '?' . http_build_query($q));
    exit;
}

$parsed = as_vd_parse_params($_GET);
if (!$parsed['params']) {
    $back = array_intersect_key($_GET, array_flip(['n', 'd', 't', 'tu', 'place', 'node', 'style']));
    header('Location: ' . url('/vedic.php') . '?' . http_build_query($back + ['err' => 'input']));
    exit;
}
$p = $parsed['params'];
$c = as_vd_compute($p);
$chart = $c['chart'];
$known = $c['time_known'];
$G = $chart['grahas'];
$L = $chart['lagna'];
$tz = $p['tz'];

$rashiText = as_vd_text('rashi');
$bhavaText = as_vd_text('bhava');
$nakText = as_vd_text('nakshatra');
$dashaText = as_vd_text('dasha');

$userId = getCurrentUserId();
$saved = $userId ? as_vd_find_saved($userId, $p) : null;

$name = $p['n'];
$title = $name !== '' ? $name . "'s Vedic Chart" : 'Vedic Birth Chart';
$birthDate = (new DateTimeImmutable($p['d']))->format('F j, Y');
$westernUrl = url('/chart.php') . '?' . as_w_query($p);
$editUrl = url('/vedic.php') . '?' . as_vd_query($p) . ($known ? '' : '&tu=1');
$style = $p['style'];

// Western (tropical) Sun sign beside the sidereal one.
$tropSun = as_sign($G['sun']['tropical'])['sign'];
$sidSun = AS_VD_RASHIS[$G['sun']['rashi']]['en'];

// Charts: Lagna-based with a birth time; Chandra Lagna (the Moon's sign as the 1st) without one.
$firstD1 = $L ? $L['rashi'] : $G['moon']['rashi'];
$firstD9 = $L ? $L['navamsa'] : $G['moon']['navamsa'];
$firstLabel = $L ? 'As' : '';
$d1 = as_vd_by_rashi($chart, false);
$d9 = as_vd_by_rashi($chart, true);
$svg = [
    'north' => [
        'd1' => as_vd_north_svg($d1, $firstD1, $firstLabel, 'Rashi chart (D1), North Indian style'),
        'd9' => as_vd_north_svg($d9, $firstD9, $firstLabel, 'Navamsa chart (D9), North Indian style'),
    ],
    'south' => [
        'd1' => as_vd_south_svg($d1, $L ? $L['rashi'] : null, 'Rashi chart (D1), South Indian style', "Rashi\nD1"),
        'd9' => as_vd_south_svg($d9, $L ? $L['navamsa'] : null, 'Navamsa chart (D9), South Indian style', "Navamsa\nD9"),
    ],
];

$janma = $G['moon']['nakshatra'];
$janmaInfo = AS_VD_NAKSHATRAS[$janma];
$dashas = $c['dashas'];
$cur = $c['current'];
$balance = as_vd_dasha_balance($G['moon']['lon']);
$nowJd = as_julian_day(new DateTimeImmutable('now', new DateTimeZone('UTC')));

$digClass = [
    'exalted' => 'bg-green-100 text-green-800', 'moolatrikona' => 'bg-green-50 text-green-800', 'own' => 'bg-emerald-50 text-emerald-800',
    'friend' => 'bg-sky-50 text-sky-800', 'neutral' => 'bg-gray-100 text-gray-700', 'enemy' => 'bg-amber-50 text-amber-800',
    'debilitated' => 'bg-orange-100 text-orange-800', 'node' => 'bg-gray-100 text-gray-600',
];
$gname = fn(string $g) => AS_VD_GRAHA_INFO[$g]['name'] . (AS_VD_GRAHA_INFO[$g]['skt'] !== AS_VD_GRAHA_INFO[$g]['name'] ? ' (' . AS_VD_GRAHA_INFO[$g]['skt'] . ')' : '');

$pageTitle = $title;
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-5xl mx-auto">

    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Jyotish &middot; sidereal, Lahiri</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900"><?= h($title) ?></h1>
        <p class="mt-2 text-gray-600">
            <?= h($birthDate) ?> &middot; <?= $known ? h($p['t']) . ($c['tz_abbr'] ? ' ' . h($c['tz_abbr']) : '') : 'birth time unknown' ?>
            <?php if ($p['place'] !== ''): ?>&middot; <?= h($p['place']) ?><?php endif; ?>
        </p>
        <p class="mt-1 text-sm text-gray-500 no-print">
            <a href="<?= h($editUrl) ?>" class="hover:text-brand-600 underline">Edit birth details</a>
            &middot; <a href="<?= h($westernUrl) ?>" class="hover:text-brand-600 underline">See the Western chart</a>
            &middot; Nodes:
            <?php foreach (['mean' => 'Mean', 'true' => 'True'] as $k => $lbl): ?>
                <?php if ($k === $p['node']): ?><span class="font-semibold text-gray-700"><?= $lbl ?></span><?php else: ?><a class="underline hover:text-brand-600" href="<?= h(as_vd_url(array_merge($p, ['node' => $k]))) ?>"><?= $lbl ?></a><?php endif; ?>
            <?php endforeach; ?>
        </p>
    </div>

    <?php if (!$known): ?>
    <div class="mb-6 rounded-xl p-4 bg-amber-50 text-amber-900 border border-amber-200 text-sm leading-relaxed">
        <strong>No birth time, so this is a noon chart.</strong> Without the time there is no Lagna and no houses, so the charts below put the Moon's sign in the 1st place instead (a Chandra Lagna chart, a traditional fallback). The Moon moves about 13&deg; a day, so its nakshatra and every dasha date are approximate.
        <?php if ($c['moon_day'] && $c['moon_day']['early'] !== $c['moon_day']['late']): ?>
        On this date the Moon moved from <?= h(AS_VD_NAKSHATRAS[$c['moon_day']['early']]['name']) ?> into <?= h(AS_VD_NAKSHATRAS[$c['moon_day']['late']]['name']) ?>, so your janma nakshatra could be either one.
        <?php endif; ?>
        <a class="underline" href="<?= h($editUrl) ?>">Add a birth time</a> if you can find one.
    </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="no-print bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <?php if ($saved): ?>
                <span class="text-center text-sm text-green-800 bg-green-50 border border-green-200 px-4 py-2.5 rounded-lg">Saved as &ldquo;<?= h($saved['label']) ?>&rdquo; &middot; <a href="<?= h(url('/vedic.php')) ?>#mine" class="underline">My Vedic charts</a></span>
            <?php else: ?>
            <form method="POST" action="<?= h(url('/vedic-chart.php')) ?>" class="flex flex-col sm:flex-row gap-2">
                <?= csrfField() ?>
                <?php foreach (['n', 'd', 't', 'lat', 'lon', 'tz', 'place', 'hs', 'node', 'style'] as $k): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= h((string) ($p[$k] ?? '')) ?>">
                <?php endforeach; ?>
                <label for="label" class="sr-only">Label</label>
                <input type="text" id="label" name="label" maxlength="60" placeholder="Label, e.g. Me or Partner" class="rounded-lg border border-gray-300 px-3 py-2.5 text-sm">
                <?php if ($userId): ?>
                <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save chart</button>
                <?php else: ?>
                <button type="submit" name="intent" value="register" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save chart (free account)</button>
                <button type="submit" name="intent" value="login" class="text-sm text-gray-600 hover:text-brand-600 underline px-2">or sign in to save</button>
                <?php endif; ?>
            </form>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="sm:ml-auto text-sm text-gray-600 hover:text-brand-600 underline">Print</button>
        </div>
        <p class="mt-3 text-xs text-gray-500">Free, with no account needed. This page's address holds the whole chart, so you can bookmark it or share the link. Saving keeps only the birth details and a label.</p>
    </div>

    <!-- Key facts -->
    <section class="mb-10 grid grid-cols-1 md:grid-cols-3 gap-4" aria-label="Key placements">
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Lagna (rising sign)</p>
            <?php if ($L): ?>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= h(AS_VD_RASHIS[$L['rashi']]['skt']) ?> <span class="text-base font-normal text-gray-500"><?= h(AS_VD_RASHIS[$L['rashi']]['en']) ?> <?= h(as_vd_dms($L['degree'], false)) ?></span></p>
            <p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h((string) ($rashiText['lagna'][$L['rashi']] ?? '')) ?></p>
            <?php else: ?>
            <p class="text-2xl font-bold text-gray-400 mt-1">Unknown</p>
            <p class="text-sm text-gray-600 mt-3">The Lagna changes about every two hours, so it needs a birth time.</p>
            <?php endif; ?>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Moon sign (Chandra rashi)</p>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= h(AS_VD_RASHIS[$G['moon']['rashi']]['skt']) ?> <span class="text-base font-normal text-gray-500"><?= h(AS_VD_RASHIS[$G['moon']['rashi']]['en']) ?> <?= h(as_vd_dms($G['moon']['degree'], false)) ?></span></p>
            <p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h((string) ($rashiText['moon'][$G['moon']['rashi']] ?? '')) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs uppercase tracking-wider text-gray-500">Sun sign, two ways</p>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= h(AS_VD_RASHIS[$G['sun']['rashi']]['skt']) ?> <span class="text-base font-normal text-gray-500"><?= h($sidSun) ?> <?= h(as_vd_dms($G['sun']['degree'], false)) ?></span></p>
            <p class="text-sm text-gray-700 leading-relaxed mt-3">
                <?php if ($tropSun !== $sidSun): ?>
                Your Western (tropical) Sun is in <?= h($tropSun) ?>. The sidereal zodiac sits <?= h(as_vd_dms($chart['ayanamsa'], false)) ?> behind it, which moves your Sun back into <?= h($sidSun) ?>.
                <?php else: ?>
                Your Western (tropical) Sun is also in <?= h($tropSun) ?>: You were born late enough in the sign that the <?= h(as_vd_dms($chart['ayanamsa'], false)) ?> shift keeps it there.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <!-- Janma nakshatra -->
    <section class="mb-10 bg-gradient-to-br from-brand-50 to-white border border-brand-200 rounded-2xl p-5 sm:p-7" aria-labelledby="janma-h">
        <p class="text-xs uppercase tracking-wider text-brand-700">Janma nakshatra, your birth star</p>
        <h2 id="janma-h" class="text-3xl font-bold text-gray-900 mt-1"><?= h($janmaInfo['name']) ?> <span class="text-lg font-normal text-gray-600">pada <?= (int) $G['moon']['pada'] ?></span></h2>
        <p class="text-sm text-gray-600 mt-1">Nakshatra <?= $janma ?> of 27 &middot; ruled by <?= h(as_vd_graha_name($janmaInfo['lord'])) ?> &middot; deity <?= h($janmaInfo['deity']) ?> &middot; symbol <?= h($janmaInfo['symbol']) ?></p>
        <?php if (!empty($nakText[$janma]['keywords'])): ?><p class="text-sm font-medium text-brand-800 mt-3"><?= h($nakText[$janma]['keywords']) ?></p><?php endif; ?>
        <p class="text-gray-700 leading-relaxed mt-2"><?= h((string) ($nakText[$janma]['text'] ?? '')) ?></p>
        <p class="text-xs text-gray-500 mt-3">The Moon was <?= (int) round($G['moon']['nak_fraction'] * 100) ?>% of the way through <?= h($janmaInfo['name']) ?> at birth. That fraction sets where your dasha timeline starts (see below).</p>
    </section>

    <!-- Charts -->
    <section class="mb-10" aria-labelledby="charts-h">
        <div class="flex flex-col sm:flex-row sm:items-end gap-3 mb-4">
            <div class="flex-1">
                <h2 id="charts-h" class="text-xl font-bold text-gray-900">Rashi and Navamsa charts</h2>
                <p class="text-sm text-gray-600">The Rashi chart (D1) shows the signs at birth. The Navamsa (D9) divides each sign into nine parts and is read for marriage, inner strength, and how well a planet delivers what it promises.</p>
            </div>
            <div class="no-print inline-flex rounded-lg border border-gray-300 overflow-hidden text-sm self-start sm:self-auto" role="group" aria-label="Chart style">
                <?php foreach (AS_VD_STYLES as $k => $lbl): ?>
                <a href="<?= h(as_vd_url(array_merge($p, ['style' => $k]))) ?>#charts-h" data-style="<?= $k ?>" class="vd-style px-4 py-2 <?= $style === $k ? 'bg-brand-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' ?>" aria-pressed="<?= $style === $k ? 'true' : 'false' ?>"><?= h($lbl) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php foreach (['north', 'south'] as $st): ?>
        <div class="vd-charts grid grid-cols-1 md:grid-cols-2 gap-6 <?= $st === $style ? '' : 'hidden' ?>" data-style="<?= $st ?>">
            <figure class="bg-white border border-gray-200 rounded-2xl p-4">
                <?= $svg[$st]['d1'] ?>
                <figcaption class="text-center text-sm text-gray-600 mt-2">Rashi (D1)</figcaption>
            </figure>
            <figure class="bg-white border border-gray-200 rounded-2xl p-4">
                <?= $svg[$st]['d9'] ?>
                <figcaption class="text-center text-sm text-gray-600 mt-2">Navamsa (D9)</figcaption>
            </figure>
        </div>
        <?php endforeach; ?>
        <p class="text-xs text-gray-500 mt-3 leading-relaxed">
            <span class="vd-legend <?= $style === 'north' ? '' : 'hidden' ?>" data-style="north">North Indian style: the houses stay put and the signs move. The top diamond is the 1st house<?= $L ? ' (the Lagna, marked As)' : ' (here the Moon\'s sign, because there is no birth time)' ?>, and the houses run counterclockwise. The small numbers are the signs, 1 for Mesha (Aries) through 12 for Meena (Pisces).</span>
            <span class="vd-legend <?= $style === 'south' ? '' : 'hidden' ?>" data-style="south">South Indian style: the signs stay put, with Meena (Pisces) at top left and the rest running clockwise. <?= $L ? 'The Lagna is the cell with the slanted line and As.' : 'With no birth time there is no Lagna to mark.' ?></span>
            Su Sun, Mo Moon, Ma Mars, Me Mercury, Ju Jupiter, Ve Venus, Sa Saturn, Ra Rahu, Ke Ketu; a small R means retrograde. Hover or tap a planet for its exact position.
        </p>
    </section>

    <!-- Positions table -->
    <section class="mb-10" aria-labelledby="pos-h">
        <h2 id="pos-h" class="text-xl font-bold text-gray-900 mb-1">The nine grahas</h2>
        <p class="text-sm text-gray-600 mb-4">Sidereal positions with the Lahiri ayanamsa of <?= h(as_vd_dms($chart['ayanamsa'])) ?>. Houses are whole signs counted from the Lagna.</p>
        <div class="overflow-x-auto bg-white border border-gray-200 rounded-2xl">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3 font-medium">Graha</th>
                        <th class="px-4 py-3 font-medium">Rashi</th>
                        <th class="px-4 py-3 font-medium">Degree</th>
                        <th class="px-4 py-3 font-medium">Nakshatra</th>
                        <th class="px-4 py-3 font-medium">House</th>
                        <th class="px-4 py-3 font-medium">Dignity</th>
                        <th class="px-4 py-3 font-medium">Navamsa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php
                    $rows = $L ? ['lagna' => $L] + $G : $G;
                    foreach ($rows as $k => $e):
                        $ni = AS_VD_NAKSHATRAS[$e['nakshatra']];
                    ?>
                    <tr>
                        <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap"><?= $k === 'lagna' ? 'Lagna' : h($gname($k)) ?><?= $e['retrograde'] && !in_array($k, ['rahu', 'ketu'], true) ? ' <span class="text-xs text-gray-500" title="Retrograde">R</span>' : '' ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><?= h(AS_VD_RASHIS[$e['rashi']]['skt']) ?> <span class="text-gray-500"><?= h(AS_VD_RASHIS[$e['rashi']]['en']) ?></span></td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums"><?= h(as_vd_dms($e['degree'])) ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><span title="Lord <?= h(as_vd_graha_name($ni['lord'])) ?>; deity <?= h($ni['deity']) ?>; symbol <?= h($ni['symbol']) ?>"><?= h($ni['name']) ?> <?= (int) $e['pada'] ?></span> <span class="text-gray-500">(<?= h(AS_VD_GRAHA_INFO[$ni['lord']]['abbr']) ?>)</span></td>
                        <td class="px-4 py-3"><?= $e['house'] ?? '&ndash;' ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><?php if ($k !== 'lagna'): $dg = $e['dignity']; ?><span class="text-xs px-2 py-0.5 rounded-full <?= $digClass[$dg['key']] ?>"><?= h($dg['label']) ?><?= $dg['exact'] ? ', near deepest' : '' ?></span><?php endif; ?></td>
                        <td class="px-4 py-3 whitespace-nowrap"><?= h(AS_VD_RASHIS[$e['navamsa']]['skt']) ?><?= $e['navamsa'] === $e['rashi'] ? ' <span class="text-xs text-brand-700" title="Same sign in D1 and D9">vargottama</span>' : '' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <details class="mt-3 text-sm text-gray-600">
            <summary class="cursor-pointer hover:text-brand-600">What the dignities mean</summary>
            <div class="mt-2 space-y-2 leading-relaxed">
                <p>Each graha has a sign where it is <strong>exalted</strong> (at its most capable), the opposite sign where it is <strong>debilitated</strong> (it has to work harder), its <strong>own signs</strong> (it is at home), and a <strong>moolatrikona</strong> stretch of one own sign where it does its official work best. Elsewhere it is a guest, and whether the host is a natural friend, neutral, or an enemy colors how comfortable it is.</p>
                <p>These follow Brihat Jataka and Brihat Parashara Hora: Sun exalted in Mesha, Moon in Vrishabha, Mars in Makara, Mercury in Kanya, Jupiter in Karka, Venus in Meena, Saturn in Tula. Debilitation is never the whole story: Classical texts list many ways it is cancelled (neecha bhanga), and a debilitated planet often marks the area where a person grows the most.</p>
                <p>Rahu and Ketu are shadow points, not bodies, and the old authorities disagree about their exaltation signs, so no dignity is shown for them. Vargottama means a graha sits in the same sign in the Rashi and Navamsa charts, which is read as extra steadiness.</p>
            </div>
        </details>
    </section>

    <!-- Dashas -->
    <section class="mb-10" aria-labelledby="dasha-h">
        <h2 id="dasha-h" class="text-xl font-bold text-gray-900 mb-1">Vimshottari dasha timeline</h2>
        <p class="text-sm text-gray-600 mb-4">Vimshottari divides a 120-year life into nine planetary periods (mahadashas), always in the same order: Ketu 7 years, Venus 20, Sun 6, Moon 10, Mars 7, Rahu 18, Jupiter 16, Saturn 19, Mercury 17. Your first period is the lord of your janma nakshatra, <?= h(as_vd_graha_name($balance['lord'])) ?>, and because the Moon had already used <?= (int) round($balance['fraction'] * 100) ?>% of <?= h($janmaInfo['name']) ?>, <?= h(as_vd_ymd_text($balance['balance'])) ?> of its <?= $balance['years'] ?> years were left at birth. Each mahadasha splits into nine antardashas in proportion to the same years.</p>

        <?php if ($cur): $cm = $dashas[$cur['maha']]; $ca = $cm['antar'][$cur['antar']]; ?>
        <div class="bg-brand-600 text-white rounded-2xl p-5 sm:p-6 mb-5">
            <p class="text-xs uppercase tracking-wider text-brand-100">Running now</p>
            <p class="text-2xl font-bold mt-1"><?= h(as_vd_graha_name($cm['lord'])) ?> mahadasha, <?= h(as_vd_graha_name($ca['lord'])) ?> antardasha</p>
            <p class="text-sm text-brand-100 mt-1"><?= h(as_vd_graha_name($cm['lord'])) ?> period <?= h(as_vd_date($cm['start'], $tz)) ?> to <?= h(as_vd_date($cm['end'], $tz)) ?> &middot; <?= h(as_vd_graha_name($ca['lord'])) ?> sub-period <?= h(as_vd_date($ca['start'], $tz)) ?> to <?= h(as_vd_date($ca['end'], $tz)) ?></p>
            <?php if (!empty($dashaText[$cm['lord']]['maha'])): ?><p class="text-sm leading-relaxed mt-3 text-white/95"><?= h($dashaText[$cm['lord']]['maha']) ?></p><?php endif; ?>
            <?php if (!empty($dashaText[$ca['lord']]['antar'])): ?><p class="text-sm leading-relaxed mt-2 text-white/90"><strong><?= h(as_vd_graha_name($ca['lord'])) ?> sub-period:</strong> <?= h($dashaText[$ca['lord']]['antar']) ?></p><?php endif; ?>
            <p class="text-xs text-brand-100 mt-3">In <?= h(as_vd_graha_name($cm['lord'])) ?>'s case, it sits in <?= h(as_vd_rashi_name($G[$cm['lord']]['rashi'])) ?><?= $G[$cm['lord']]['house'] ? ', your ' . h(as_vd_ordinal($G[$cm['lord']]['house'])) . ' house' : '' ?><?= $G[$cm['lord']]['dignity']['key'] !== 'node' ? ', ' . h(strtolower($G[$cm['lord']]['dignity']['label'])) : '' ?>. A period lord delivers what its placement promises, so read its rashi and house notes below alongside this.</p>
        </div>
        <?php endif; ?>

        <div class="space-y-2">
            <?php foreach ($dashas as $i => $m):
                $isCur = $cur && $cur['maha'] === $i;
                $past = $m['end'] < $nowJd;
                $birthIn = $i === 0;
            ?>
            <details class="bg-white border <?= $isCur ? 'border-brand-400 ring-1 ring-brand-300' : 'border-gray-200' ?> rounded-xl" <?= $isCur ? 'open' : '' ?>>
                <summary class="cursor-pointer px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-semibold <?= $past ? 'text-gray-500' : 'text-gray-900' ?> w-28"><?= h(as_vd_graha_name($m['lord'])) ?></span>
                    <span class="text-sm text-gray-600 tabular-nums"><?= h(as_vd_date($birthIn ? $chart['jd'] : $m['start'], $tz)) ?> &ndash; <?= h(as_vd_date($m['end'], $tz)) ?></span>
                    <span class="text-xs text-gray-500"><?= $birthIn ? h(as_vd_ymd_text($balance['balance'])) . ' from birth (began ' . h(as_vd_date($m['start'], $tz)) . ')' : AS_VD_DASHA_YEARS[$m['lord']] . ' years' ?></span>
                    <?php if ($isCur): ?><span class="text-xs font-semibold bg-brand-600 text-white px-2 py-0.5 rounded-full">now</span><?php endif; ?>
                </summary>
                <div class="px-4 pb-4">
                    <?php if (!empty($dashaText[$m['lord']]['maha'])): ?><p class="text-sm text-gray-700 leading-relaxed mb-3"><?= h($dashaText[$m['lord']]['maha']) ?></p><?php endif; ?>
                    <ul class="grid sm:grid-cols-3 gap-x-4 gap-y-1 text-sm">
                        <?php foreach ($m['antar'] as $j => $a): $aCur = $isCur && $cur['antar'] === $j; $beforeBirth = $a['end'] <= $chart['jd']; ?>
                        <li class="<?= $aCur ? 'font-semibold text-brand-800 bg-brand-50 rounded px-1' : ($beforeBirth ? 'text-gray-400' : 'text-gray-700') ?> tabular-nums"><?= h(AS_VD_GRAHA_INFO[$m['lord']]['abbr'] . '/' . AS_VD_GRAHA_INFO[$a['lord']]['abbr']) ?> <?= h(as_vd_graha_name($a['lord'])) ?>: <?= h(as_vd_date($a['start'], $tz, 'M Y')) ?><?= $beforeBirth ? ' (before birth)' : '' ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </details>
            <?php endforeach; ?>
        </div>
        <p class="text-xs text-gray-500 mt-3">Dates use a year of 365.25 days, the most common convention; some software uses 360 or 365.2422 days, which moves late-life dates by days to months. Each antardasha is listed by its start date.<?= $known ? '' : ' Without a birth time these dates can be off by several months.' ?></p>
    </section>

    <!-- Yogas and Mangal dosha -->
    <section class="mb-10" aria-labelledby="yoga-h">
        <h2 id="yoga-h" class="text-xl font-bold text-gray-900 mb-1">Yogas</h2>
        <p class="text-sm text-gray-600 mb-4">A yoga is a named combination of placements. Classical texts list hundreds; we check only a few whose definitions are clear and agreed on. Many charts have one or more of these, so treat them as threads to notice, not verdicts.</p>
        <?php
        $yogaInfo = [
            'gajakesari' => 'The elephant and the lion. Jupiter, the planet of wisdom and good counsel, stands at an angle to the Moon, your mind. Varahamihira and later writers promise respect, a generous temperament, and lasting reputation. In practice it reads as a mind that steadies itself with perspective and tends to be trusted. It is common (roughly one chart in three has it), and its strength depends on how well Jupiter and the Moon are placed.',
            'budhaditya' => 'The Sun and Mercury together: intelligence joined to purpose, traditionally a sign of skill with words, learning, and practical cleverness. Mercury never strays far from the Sun, so this pairing turns up in about half of all charts. It shines most when Mercury is not too close to the Sun (closer than about 14&deg; it is called combust and is said to be overshadowed).',
            'ruchaka' => 'One of the five Pancha Mahapurusha ("great person") yogas. Strong Mars in an angle gives courage, physical drive, and the will to lead or protect. The classical texts picture a commander; today it can be an athlete, a surgeon, an entrepreneur, or anyone who acts decisively.',
            'bhadra' => 'One of the five great-person yogas. Strong Mercury in an angle gives a sharp, articulate, and versatile mind, a gift for trade, analysis, teaching, or writing, and a youthful manner.',
            'hamsa' => 'One of the five great-person yogas, named for the swan. Strong Jupiter in an angle gives good judgment, an ethical compass, and a taste for learning and teaching, and others often look to you for counsel.',
            'malavya' => 'One of the five great-person yogas. Strong Venus in an angle gives charm, artistic taste, an eye for comfort and beauty, and an easy way with people and pleasures.',
            'shasha' => 'One of the five great-person yogas. Strong Saturn in an angle gives patience, endurance, and the capacity to build slowly and hold authority. It favors long projects, organizations, and responsibility that grows over time.',
        ];
        ?>
        <?php if ($c['yogas']): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($c['yogas'] as $y): ?>
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900"><?= h($y['name']) ?></h3>
                <p class="text-xs text-brand-700 mt-1"><?= h($y['detail']) ?></p>
                <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= $yogaInfo[$y['key']] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">None of the yogas we check appear in this chart. That says nothing bad about it: these few are a tiny sample of the combinations the tradition describes.</p>
        <?php endif; ?>
        <p class="text-xs text-gray-500 mt-3">Checked: Gajakesari (Jupiter in the 1st, 4th, 7th, or 10th sign from the Moon), Budhaditya (Sun and Mercury in one sign), and the five Pancha Mahapurusha yogas (Mars, Mercury, Jupiter, Venus, or Saturn in its own or exaltation sign and in the 1st, 4th, 7th, or 10th house from the Lagna<?= $known ? '' : ', which needs a birth time, so they were not checked here' ?>).</p>

        <?php $mg = $c['mangal']; $mgFound = array_filter($mg['present']); ?>
        <div class="mt-6 bg-white border border-gray-200 rounded-xl p-5" id="mangal">
            <h3 class="font-bold text-gray-900">Mangal dosha, a factual note</h3>
            <p class="text-sm text-gray-700 leading-relaxed mt-2">
                Mangal (or Kuja) dosha is a marriage-matching rule: Mars in the 1st, 2nd, 4th, 7th, 8th, or 12th house is said to bring heat into partnership. In this chart Mars is in the
                <?= $mg['from']['lagna'] !== null ? h(as_vd_ordinal($mg['from']['lagna'])) . ' house from the Lagna, the ' : '' ?><?= h(as_vd_ordinal($mg['from']['moon'])) ?> from the Moon, and the <?= h(as_vd_ordinal($mg['from']['venus'])) ?> from Venus,
                so by the rule it is <strong><?= $mgFound ? 'present counted from ' . h(implode(' and ', array_map(fn($k) => $k === 'lagna' ? 'the Lagna' : ($k === 'moon' ? 'the Moon' : 'Venus'), array_keys($mgFound)))) : 'not present' ?></strong><?= $mg['from']['lagna'] === null ? ' (the Lagna check needs a birth time)' : '' ?>.
            </p>
            <p class="text-sm text-gray-700 leading-relaxed mt-2">Some perspective: Six houses out of twelve, counted from up to three points, means that by the strict rule well over half of all people have it, so it cannot sort people into lucky and unlucky. Traditions also list many cancellations, for example Mars in its own or exaltation sign<?= $mg['mars_own_or_exalted'] ? ' (which applies here)' : '' ?>, or both partners having it. Some lineages leave out the 2nd house, and many astrologers today use it only as one small part of a compatibility reading. If it shows up here, read it as "Mars wants a partnership with room for honesty, energy, and independence," not as a warning.</p>
        </div>
    </section>

    <!-- Readings per graha -->
    <section class="mb-10" aria-labelledby="read-h">
        <h2 id="read-h" class="text-xl font-bold text-gray-900 mb-1">Graha by graha</h2>
        <p class="text-sm text-gray-600 mb-4">Each graha's sign, house, and nakshatra, read from the classical significations in plain language.<?= $known ? '' : ' Houses need a birth time, so only signs and nakshatras are shown.' ?></p>
        <div class="space-y-4">
            <?php foreach (AS_VD_GRAHAS as $g): $e = $G[$g]; $ni = AS_VD_NAKSHATRAS[$e['nakshatra']]; ?>
            <article class="bg-white border border-gray-200 rounded-xl p-5">
                <h3 class="font-bold text-gray-900"><?= h($gname($g)) ?> in <?= h(as_vd_rashi_name($e['rashi'])) ?><?= $e['house'] ? ', ' . h(as_vd_ordinal($e['house'])) . ' house' : '' ?></h3>
                <p class="text-xs text-gray-500 mt-0.5"><?= h(as_vd_dms($e['degree'], false)) ?> &middot; <?= h($ni['name']) ?> pada <?= (int) $e['pada'] ?><?= $e['dignity']['key'] !== 'node' ? ' &middot; ' . h($e['dignity']['label']) : '' ?></p>
                <?php if (!empty($rashiText[$g][$e['rashi']])): ?><p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h($rashiText[$g][$e['rashi']]) ?></p><?php endif; ?>
                <?php if ($e['house'] && !empty($bhavaText[$g][$e['house']])): $hi = $bhavaText['houses'][$e['house']] ?? []; ?>
                <p class="text-sm text-gray-700 leading-relaxed mt-2"><strong class="text-gray-900"><?= h(as_vd_ordinal($e['house'])) ?> house<?= !empty($hi['name']) ? ' (' . h($hi['name']) . ' bhava' . (!empty($hi['title']) ? ', ' . h(strtolower($hi['title'])) : '') . ')' : '' ?>:</strong> <?= h($bhavaText[$g][$e['house']]) ?></p>
                <?php endif; ?>
                <?php if (!empty($nakText[$e['nakshatra']]['keywords'])): ?>
                <p class="text-sm text-gray-600 mt-2"><strong class="text-gray-900"><?= h($ni['name']) ?>:</strong> <?= h($nakText[$e['nakshatra']]['keywords']) ?>. Ruled by <?= h(as_vd_graha_name($ni['lord'])) ?>, deity <?= h($ni['deity']) ?>, symbol <?= h($ni['symbol']) ?>.</p>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Nakshatras of the chart -->
    <section class="mb-10" aria-labelledby="nak-h">
        <h2 id="nak-h" class="text-xl font-bold text-gray-900 mb-1">Nakshatras in this chart</h2>
        <p class="text-sm text-gray-600 mb-4">The 27 nakshatras are the lunar mansions, each 13&deg;20' of the sidereal zodiac and split into four padas of 3&deg;20'. Each has a ruling graha (which also sets the dasha order), a deity, and a symbol.</p>
        <div class="overflow-x-auto bg-white border border-gray-200 rounded-2xl">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr><th class="px-4 py-3 font-medium">Point</th><th class="px-4 py-3 font-medium">Nakshatra</th><th class="px-4 py-3 font-medium">Pada</th><th class="px-4 py-3 font-medium">Lord</th><th class="px-4 py-3 font-medium">Deity</th><th class="px-4 py-3 font-medium">Symbol</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($rows as $k => $e): $ni = AS_VD_NAKSHATRAS[$e['nakshatra']]; ?>
                    <tr class="<?= $k === 'moon' ? 'bg-brand-50' : '' ?>">
                        <td class="px-4 py-2.5 font-medium text-gray-900 whitespace-nowrap"><?= $k === 'lagna' ? 'Lagna' : h(as_vd_graha_name($k)) ?><?= $k === 'moon' ? ' <span class="text-xs text-brand-700">janma</span>' : '' ?></td>
                        <td class="px-4 py-2.5 whitespace-nowrap"><?= $e['nakshatra'] ?>. <?= h($ni['name']) ?></td>
                        <td class="px-4 py-2.5"><?= (int) $e['pada'] ?></td>
                        <td class="px-4 py-2.5"><?= h(as_vd_graha_name($ni['lord'])) ?></td>
                        <td class="px-4 py-2.5"><?= h($ni['deity']) ?></td>
                        <td class="px-4 py-2.5"><?= h($ni['symbol']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($L && !empty($nakText[$L['nakshatra']]['text'])): ?>
        <p class="text-sm text-gray-700 leading-relaxed mt-4"><strong class="text-gray-900">Your Lagna in <?= h(AS_VD_NAKSHATRAS[$L['nakshatra']]['name']) ?>:</strong> <?= h($nakText[$L['nakshatra']]['text']) ?></p>
        <?php endif; ?>
    </section>

    <section class="mb-10 text-xs text-gray-500 leading-relaxed bg-gray-50 border border-gray-200 rounded-xl p-5" aria-label="Method">
        <p><strong class="text-gray-700">Method.</strong> Tropical positions from VSOP87 and Meeus (within a few arcseconds of NASA JPL for 1900-2100), minus the Lahiri (Chitrapaksha) ayanamsa, here <?= h(as_vd_dms($chart['ayanamsa'])) ?> including nutation. Checked against the Swiss Ephemeris, which most Jyotish software uses, to within half an arcminute. Lagna from the local sidereal time and the birth place; whole-sign houses; <?= $p['node'] === 'true' ? 'true' : 'mean' ?> lunar node; Vimshottari dashas with 365.25-day years. Interpretations are written fresh from public-domain translations of Varahamihira's Brihat Jataka (sources listed in the project docs).</p>
        <p class="mt-2"><?= h(as_w_time_note($p, ['local' => $c['local'], 'time_known' => $known, 'tz_abbr' => $c['tz_abbr']])) ?></p>
    </section>

    <p class="text-center text-sm no-print">
        <a href="<?= h(url('/vedic.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Make another Vedic chart</a>
        &middot; <a href="<?= h($westernUrl) ?>" class="text-brand-600 hover:text-brand-700 font-medium">The same birth as a Western chart</a>
    </p>
</div>

<script>
(function () {
    var btns = document.querySelectorAll('a.vd-style');
    function show(st) {
        document.querySelectorAll('.vd-charts, .vd-legend').forEach(function (el) { el.classList.toggle('hidden', el.getAttribute('data-style') !== st); });
        btns.forEach(function (b) {
            var on = b.getAttribute('data-style') === st;
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.className = 'vd-style px-4 py-2 ' + (on ? 'bg-brand-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50');
        });
        if (window.history && history.replaceState) {
            var u = new URL(window.location.href);
            if (st === 'south') u.searchParams.set('style', 'south'); else u.searchParams.delete('style');
            history.replaceState(null, '', u.toString());
            document.querySelectorAll('form input[name=style]').forEach(function (i) { i.value = st; });
        }
    }
    btns.forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); show(b.getAttribute('data-style')); }); });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
