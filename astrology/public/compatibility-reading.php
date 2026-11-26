<?php
/**
 * A compatibility reading for two people, rendered entirely from URL
 * parameters (person A as on chart.php, person B with a "b" prefix; see
 * includes/synastry.php), so it needs no session and can be shared.
 *
 * POST saves the pairing (both people's birth details and a label) to
 * as_synastry_pairs. Signed out: held as as_pending_synastry and claimed by
 * auth-return.php (claimPendingSynastry()).
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/synastry.php';

$formBack = function (array $src, string $err): string {
    $keep = [];
    foreach (['n', 'd', 't', 'tu', 'place'] as $k) {
        foreach (['', 'b'] as $px) {
            if (isset($src[$px . $k]) && is_string($src[$px . $k])) {
                $keep[$px . $k] = $src[$px . $k];
            }
        }
    }
    if (isset($src['hs']) && is_string($src['hs'])) {
        $keep['hs'] = $src['hs'];
    }
    return url('/compatibility.php') . '?' . http_build_query($keep + ['err' => $err]);
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $parsed = as_syn_parse($_POST);
    $ok = $parsed['a'] && $parsed['b'];
    if (!$ok || !verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', $ok ? 'That form expired. Please try saving again.' : 'Those birth details could not be saved. Please compare the charts again.');
        header('Location: ' . ($ok ? as_syn_reading_url($parsed['a'], $parsed['b']) : url('/compatibility.php')), true, 303);
        exit;
    }
    $a = $parsed['a'];
    $b = $parsed['b'];
    $label = as_w_clean_text($_POST['label'] ?? '', 80);
    $readingUrl = as_syn_reading_url($a, $b);
    $userId = getCurrentUserId();
    if (!$userId) {
        tl_session(true);
        $_SESSION['as_pending_synastry'] = ['a' => $a, 'b' => $b, 'label' => $label];
        $intent = ($_POST['intent'] ?? '') === 'login' ? 'login' : 'register';
        header('Location: ' . authUrl($intent, $readingUrl), true, 303);
        exit;
    }
    $id = as_syn_save_pair($userId, $a, $b, $label);
    setFlash($id ? 'success' : 'error', $id
        ? 'Pairing saved. Find it any time under <a class="underline" href="' . h(url('/compatibility.php')) . '#mine">My pairings</a>.'
        : 'You have reached the limit of ' . AS_SYN_MAX_PAIRS . ' saved pairings. Delete one to save another.');
    header('Location: ' . $readingUrl, true, 303);
    exit;
}

// No JavaScript on the form: look typed places up here, then redirect to the full URL.
$q = $_GET;
$looked = false;
foreach (['', 'b'] as $px) {
    if ((($q[$px . 'lat'] ?? '') === '' || ($q[$px . 'tz'] ?? '') === '') && trim((string) ($q[$px . 'place'] ?? '')) !== '') {
        $found = as_w_geocode_cached((string) $q[$px . 'place']);
        if ($found === null || !$found) {
            header('Location: ' . $formBack($_GET, $found === null ? 'busy' : 'place'));
            exit;
        }
        $q[$px . 'lat'] = $found[0]['lat'];
        $q[$px . 'lon'] = $found[0]['lon'];
        $q[$px . 'tz'] = $found[0]['timezone'];
        $q[$px . 'place'] = $found[0]['label'];
        $looked = true;
    }
}
if ($looked) {
    header('Location: ' . url('/compatibility-reading.php') . '?' . http_build_query($q));
    exit;
}

$parsed = as_syn_parse($_GET);
if (!$parsed['a'] || !$parsed['b']) {
    header('Location: ' . $formBack($_GET, 'input'));
    exit;
}
$a = $parsed['a'];
$b = $parsed['b'];
$r = as_syn_compute($a, $b);
$names = $r['names'];
$na = $names['a'];
$nb = $names['b'];
$ka = $r['known']['a'];
$kb = $r['known']['b'];
$comp = $r['composite'];
$userId = getCurrentUserId();
$saved = $userId ? as_syn_find_pair($userId, $a, $b) : null;
$aspectInfo = as_m_aspects();
$signs = as_m_signs();
$houseInfo = as_m_houses();

$editQuery = as_syn_query($a, $b) . ($ka ? '' : '&tu=1') . ($kb ? '' : '&btu=1');
$swapUrl = as_syn_reading_url($b, $a);
$birthLine = function (array $p, bool $known): string {
    return (new DateTimeImmutable($p['d']))->format('F j, Y') . ' · ' . ($known ? $p['t'] : 'time unknown') . ($p['place'] !== '' ? ' · ' . $p['place'] : '');
};
$glyph = fn(string $k) => $k === 'asc' ? '<span class="text-xs font-bold">AC</span>' : as_w_gh(as_w_body_glyph($k));
$aspectColor = fn(array $x) => $x['group'] === 'harmony' ? 'text-indigo-700' : 'text-orange-700';

$pageTitle = $na . ' & ' . $nb . ': Compatibility';
require AS_ROOT . '/templates/header.php';

$aspectList = function (array $list, string $empty) use ($na, $nb, $glyph, $aspectInfo, $aspectColor) {
    if (!$list) {
        echo '<p class="text-sm text-gray-600">' . h($empty) . '</p>';
        return;
    }
    echo '<div class="space-y-2">';
    foreach ($list as $i => $x) {
        if ($i === 8) {
            echo '</div><details class="mt-2"><summary class="cursor-pointer text-sm text-brand-700 font-medium hover:text-brand-800 py-2">Show ' . (count($list) - 8) . ' more</summary><div class="space-y-2 mt-2">';
        }
        ?>
        <details class="bg-white rounded-lg border border-gray-200"<?= $i < 3 ? ' open' : '' ?>>
            <summary class="cursor-pointer px-4 py-3 text-sm flex items-center gap-2">
                <span class="w-5 text-center <?= $aspectColor($x) ?>"><?= as_w_gh(as_w_glyph($aspectInfo[$x['type']]['glyph'])) ?></span>
                <span class="font-medium text-gray-900"><?= h($na) ?>'s <?= h(as_syn_body_name($x['a'])) ?> <span class="font-normal text-gray-600"><?= h($x['type']) ?></span> <?= h($nb) ?>'s <?= h(as_syn_body_name($x['b'])) ?></span>
                <span class="ml-auto text-xs text-gray-500 whitespace-nowrap"><?= $x['moon_approx'] ? 'Moon approx.' : 'orb ' . number_format($x['orb'], 1) . '°' ?></span>
            </summary>
            <div class="px-4 pb-4 text-sm text-gray-700 leading-relaxed space-y-2">
                <p><?= h($x['text']) ?></p>
                <p class="text-xs text-gray-500"><?= h(as_syn_type_note($x['type'], $x['a'], $x['b'])) ?></p>
                <?php if ($x['moon_approx']): ?>
                <p class="text-xs text-amber-800">Without a birth time the Moon's degree is a noon estimate and could be off by about 6°, so this contact may be wider, tighter, or not there at all.</p>
                <?php endif; ?>
            </div>
        </details>
        <?php
    }
    if (count($list) > 8) {
        echo '</div></details>';
    } else {
        echo '</div>';
    }
};
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Compatibility</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900"><?= h($na) ?> &amp; <?= h($nb) ?></h1>
        <p class="mt-2 text-sm text-gray-600"><span class="font-semibold text-stone-900"><?= h($na) ?></span>: <?= h($birthLine($a, $ka)) ?></p>
        <p class="text-sm text-gray-600"><span class="font-semibold text-teal-700"><?= h($nb) ?></span>: <?= h($birthLine($b, $kb)) ?></p>
        <p class="mt-2 text-sm text-gray-500 no-print">
            <a href="<?= url('/compatibility.php') . '?' . h($editQuery) ?>" class="underline hover:text-brand-600">Edit birth details</a>
            &middot; <a href="<?= h($swapUrl) ?>" class="underline hover:text-brand-600">Swap inner and outer</a>
            &middot; <a href="<?= h(url('/chart.php') . '?' . as_w_query($a)) ?>" class="underline hover:text-brand-600"><?= h($na) ?>'s chart</a>
            &middot; <a href="<?= h(url('/chart.php') . '?' . as_w_query($b)) ?>" class="underline hover:text-brand-600"><?= h($nb) ?>'s chart</a>
        </p>
    </div>

    <!-- Save -->
    <div class="no-print bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 mb-8">
        <?php if ($saved): ?>
            <p class="text-sm text-green-800 bg-green-50 border border-green-200 px-4 py-2.5 rounded-lg">Saved as &ldquo;<?= h($saved['label']) ?>&rdquo; &middot; <a href="<?= url('/compatibility.php') ?>#mine" class="underline">My pairings</a></p>
        <?php else: ?>
        <form method="POST" action="<?= url('/compatibility-reading.php') ?>" class="flex flex-col sm:flex-row gap-2">
            <?= csrfField() ?>
            <?php foreach (['' => $a, 'b' => $b] as $px => $p): foreach (['n', 'd', 't', 'lat', 'lon', 'tz', 'place'] as $k): ?>
            <input type="hidden" name="<?= $px . $k ?>" value="<?= h((string) ($p[$k] ?? '')) ?>">
            <?php endforeach; endforeach; ?>
            <input type="hidden" name="hs" value="<?= h($a['hs']) ?>">
            <label for="label" class="sr-only">Label</label>
            <input type="text" id="label" name="label" maxlength="80" placeholder="Label, e.g. <?= h($na . ' & ' . $nb) ?>" class="flex-1 rounded-lg border border-gray-300 px-3 py-2.5 text-sm">
            <?php if ($userId): ?>
            <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save this pairing</button>
            <?php else: ?>
            <button type="submit" name="intent" value="register" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save (free account)</button>
            <button type="submit" name="intent" value="login" class="bg-white border border-brand-300 text-brand-700 px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Sign in and save</button>
            <?php endif; ?>
        </form>
        <p class="mt-2 text-xs text-gray-500">This page's address holds both charts, so you can bookmark it or share the link. Saving keeps the two people's birth details and a label.</p>
        <?php endif; ?>
    </div>

    <?php if (!$ka || !$kb): ?>
    <div class="mb-8 rounded-lg p-4 bg-amber-50 text-amber-900 border border-amber-200 text-sm">
        <p><strong>Birth time unknown for <?= h(as_m_join(array_values(array_filter([$ka ? null : $na, $kb ? null : $nb])))) ?>:</strong> <?= (!$ka && !$kb) ? 'Both charts are noon charts, so they have' : 'That chart is a noon chart, so it has' ?> no Ascendant and no houses, and the Moon could be off by about 6° either way. Contacts with an uncertain Moon are marked "Moon approx.", house overlays need the host's birth time, and the composite has no Ascendant or houses.</p>
    </div>
    <?php endif; ?>

    <!-- Summary and wheel -->
    <section class="mb-10 grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
        <div class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 p-1 sm:p-4">
            <div class="max-w-xl mx-auto"><?= as_syn_biwheel_svg($r['a']['chart'], $r['b']['chart'], $ka, $kb, $r['aspects'], $names) ?></div>
            <div class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-gray-600 mt-2 px-2">
                <span><span class="font-semibold text-stone-900"><?= h($na) ?></span> inner ring</span>
                <span><span class="font-semibold text-teal-700"><?= h($nb) ?></span> outer ring</span>
                <span><span class="inline-block w-5 border-t-2 border-indigo-700 align-middle"></span> harmony</span>
                <span><span class="inline-block w-5 border-t-2 border-orange-700 align-middle"></span> friction</span>
                <span><svg width="9" height="9" class="inline align-middle" aria-hidden="true"><circle cx="4.5" cy="4.5" r="4" fill="#4338ca"/></svg> conjunction</span>
            </div>
            <p class="text-xs text-gray-500 text-center mt-1 px-2">Lines show the 14 strongest contacts between the charts.<?= $ka ? ' Houses are ' . h($na) . "'s." : ' Without ' . h($na) . "'s birth time the wheel starts at 0° Aries on the left." ?></p>
        </div>
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 p-5 text-sm text-gray-700 leading-relaxed">
            <h2 class="text-lg font-bold text-gray-900 mb-2">In plain words</h2>
            <p><?= h($r['summary']['lean']) ?></p>
            <?php if ($r['summary']['signatures']): ?>
            <h3 class="font-semibold text-gray-900 mt-4 mb-1">Traditional signatures present</h3>
            <ul class="list-disc pl-5 space-y-1">
                <?php foreach ($r['summary']['signatures'] as $s): ?><li><?= h($s) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php if ($r['summary']['top']): ?>
            <h3 class="font-semibold text-gray-900 mt-4 mb-1">Strongest threads</h3>
            <ul class="space-y-1">
                <?php foreach ($r['summary']['top'] as $x): ?>
                <li><span class="<?= $aspectColor($x) ?>"><?= $x['group'] === 'harmony' ? 'Harmony' : 'Friction' ?>:</span> <?= h(as_syn_aspect_label($x, $names)) ?><?= $x['moon_approx'] ? ' (Moon approximate)' : ' (' . number_format($x['orb'], 1) . '°)' ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <p class="text-xs text-gray-500 mt-4">Orbs: 6° when the Sun or Moon is involved, 4° otherwise. Slow planets against each other are left out, since people born a few years apart share them.</p>
        </div>
    </section>

    <!-- Aspects -->
    <section class="mb-10 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div>
            <h2 class="text-xl font-bold text-indigo-800 mb-1">Harmony <span class="text-sm font-normal text-gray-500">(<?= count($r['harmony']) ?>)</span></h2>
            <p class="text-sm text-gray-500 mb-4">Trines, sextiles, and the gentler conjunctions: where the two of you fit without trying.</p>
            <?php $aspectList($r['harmony'], 'No easy contacts within orb. What works here will be built rather than given.'); ?>
        </div>
        <div>
            <h2 class="text-xl font-bold text-orange-800 mb-1">Friction <span class="text-sm font-normal text-gray-500">(<?= count($r['friction']) ?>)</span></h2>
            <p class="text-sm text-gray-500 mb-4">Squares, oppositions, and conjunctions with Mars, Saturn, Uranus, or Pluto: where you rub, spark, and grow.</p>
            <?php $aspectList($r['friction'], 'No hard contacts within orb. Easy company, though a little friction is part of what keeps people interested.'); ?>
        </div>
    </section>
    <p class="-mt-6 mb-10 text-xs text-gray-500">Each contact reads one way. <?= h($na) ?>'s Venus to <?= h($nb) ?>'s Mars is a different story from <?= h($nb) ?>'s Venus to <?= h($na) ?>'s Mars, so a pair of planets can appear twice.</p>

    <!-- Elements and modalities -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-1">Elements and modalities</h2>
        <p class="text-sm text-gray-500 mb-4">The personal points side by side. Element is temperament (fire, earth, air, water); modality is pace (cardinal starts, fixed sustains, mutable adapts).</p>
        <div class="space-y-3">
            <?php foreach ($r['compare'] as $row): ?>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <h3 class="font-semibold text-gray-900"><?= $glyph($row['body']) ?> <?= h(as_syn_body_name($row['body'])) ?></h3>
                    <span class="text-xs text-gray-500"><?= h($row['what']) ?></span>
                    <span class="sm:ml-auto text-xs text-gray-500"><?= h($row['relation']) ?></span>
                </div>
                <p class="text-sm mt-1">
                    <span class="font-medium text-stone-900"><?= h($na) ?>:</span> <?= as_w_gh(as_w_sign_glyph($row['sign_a'])) ?> <?= h($row['sign_a']) ?> <span class="text-gray-500">(<?= h($row['element_a']) ?>, <?= h($row['modality_a']) ?>)</span>
                    &nbsp; <span class="font-medium text-teal-700"><?= h($nb) ?>:</span> <?= as_w_gh(as_w_sign_glyph($row['sign_b'])) ?> <?= h($row['sign_b']) ?> <span class="text-gray-500">(<?= h($row['element_b']) ?>, <?= h($row['modality_b']) ?>)</span>
                </p>
                <p class="text-sm text-gray-700 mt-2 leading-relaxed"><?= h($row['element_text']) ?> <?= h($row['modality_text']) ?></p>
                <?php if ($row['approx']): ?><p class="text-xs text-amber-800 mt-1">A Moon without a birth time can be near a sign edge; check each person's chart page for whether the Moon changed signs that day.</p><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- House overlays -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-1">House overlays</h2>
        <p class="text-sm text-gray-500 mb-4">Where each person's planets land in the other's houses, the parts of life the other person lights up. This needs the birth time of the person whose houses are used.</p>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ([['b_in_a', $nb, $na, $ka], ['a_in_b', $na, $nb, $kb]] as [$key, $guest, $host, $hostKnown]): ?>
            <div>
                <h3 class="font-semibold text-gray-900 mb-2"><?= h($guest) ?>'s planets in <?= h($host) ?>'s houses</h3>
                <?php if (!$hostKnown): ?>
                <p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-lg p-4">No birth time for <?= h($host) ?>, so there are no houses to place them in. With the time, this shows which areas of <?= h($host) ?>'s life <?= h($guest) ?> stirs up.</p>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($r['overlays'][$key] as $i => $o): ?>
                    <details class="bg-white rounded-lg border border-gray-200"<?= in_array($o['body'], ['sun', 'moon', 'venus', 'mars'], true) ? ' open' : '' ?>>
                        <summary class="cursor-pointer px-4 py-2.5 text-sm flex items-center gap-2">
                            <span class="w-5 text-center"><?= $glyph($o['body']) ?></span>
                            <span class="font-medium text-gray-900"><?= h(as_syn_body_name($o['body'])) ?> in the <?= h(as_w_ordinal($o['house'])) ?> house</span>
                            <span class="ml-auto text-xs text-gray-500 text-right"><?= h($houseInfo[$o['house']]['theme']) ?></span>
                        </summary>
                        <p class="px-4 pb-3 text-sm text-gray-700 leading-relaxed"><?= h($o['text']) ?><?= $o['body'] === 'moon' && ($key === 'b_in_a' ? !$kb : !$ka) ? ' (The Moon here is a noon estimate, so near a cusp it could fall in the next house.)' : '' ?></p>
                    </details>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Composite -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900 mb-1">The composite chart</h2>
        <p class="text-sm text-gray-500 mb-4">A third chart made from the halfway point between each pair of planets, read as the relationship itself: what it is for, what makes it feel safe, and how affection moves through it.<?= $comp['angles'] ? ' Its Ascendant comes from the midpoint of the two Midheavens.' : '' ?></p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach (['sun' => 'What the relationship is for', 'moon' => 'What makes it feel safe', 'venus' => 'How affection flows'] as $k => $sub):
                $cbod = $comp['bodies'][$k];
                $text = (string) (as_m_load('syn-composite')[$k][strtolower($cbod['sign'])] ?? ''); ?>
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs uppercase tracking-wider text-gray-500">Composite <?= h(as_syn_body_name($k)) ?></p>
                <p class="text-xl font-bold text-gray-900 mt-1"><span class="text-brand-600"><?= as_w_gh(as_w_sign_glyph($cbod['sign'])) ?></span> <?= h($cbod['sign']) ?></p>
                <p class="text-xs text-gray-500 mb-3"><?= h($cbod['dms']) ?> <?= h($cbod['sign']) ?><?= $cbod['house'] ? ', ' . h(as_w_ordinal((int) $cbod['house'])) . ' house (' . h(lcfirst($houseInfo[(int) $cbod['house']]['theme'])) . ')' : '' ?> &middot; <?= h($sub) ?></p>
                <p class="text-sm text-gray-700 leading-relaxed"><?= h($text) ?></p>
                <?php if ($k === 'moon' && count($comp['moon_signs']) > 1): ?>
                <p class="text-xs text-amber-800 mt-2">Without both birth times the composite Moon could also be in <?= h(as_m_join(array_values(array_diff($comp['moon_signs'], [$cbod['sign']])))) ?>.</p>
                <?php elseif ($k === 'moon' && (!$ka || !$kb)): ?>
                <p class="text-xs text-gray-500 mt-2">Its sign holds for any birth time that day; its degree is approximate.</p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($comp['angles']): ?>
        <p class="text-sm text-gray-700 mt-4 bg-white border border-gray-200 rounded-xl p-4">Composite Ascendant <?= h(as_w_pos($comp['angles']['asc'])) ?>, Midheaven <?= h(as_w_pos($comp['angles']['mc'])) ?> (<?= h(AS_W_HOUSE_SYSTEMS[$comp['house_system']] ?? ucfirst((string) $comp['house_system'])) ?> houses at latitude <?= h(sprintf('%.2f', $comp['latitude'])) ?>°, halfway between the two birthplaces).<?php if ($comp['house_note'] !== ''): ?> <span class="text-amber-800"><?= h($comp['house_note']) ?></span><?php endif; ?></p>
        <?php endif; ?>
        <h3 class="font-semibold text-gray-900 mt-6 mb-2">The composite's tightest aspects</h3>
        <?php $topComp = array_slice($comp['aspects'], 0, 5); if (!$topComp): ?>
        <p class="text-sm text-gray-600">No close aspects inside the composite.</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($topComp as $x): ?>
            <div class="bg-white rounded-lg border border-gray-200 px-4 py-3 text-sm">
                <p class="flex items-center gap-2"><span class="w-5 text-center <?= $aspectColor($x) ?>"><?= as_w_gh(as_w_glyph($aspectInfo[$x['type']]['glyph'])) ?></span>
                    <span class="font-medium text-gray-900">Composite <?= h(as_syn_body_name($x['a'])) ?> <?= h($x['type']) ?> <?= h(as_syn_body_name($x['b'])) ?></span>
                    <span class="ml-auto text-xs text-gray-500">orb <?= number_format($x['orb'], 1) ?>°</span></p>
                <p class="text-gray-700 mt-1 leading-relaxed"><?= h(as_syn_composite_aspect_text($x)) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <p class="text-xs text-gray-500 text-center">Method and sources: shorter-arc midpoints for the composite; inter-chart orbs of 6° and 4°; meanings written fresh from Alan Leo and Llewellyn George. Any two people can make a relationship work or not; the charts describe the weather, not the outcome.</p>
    <p class="text-center mt-4 text-sm no-print"><a href="<?= url('/compatibility.php') ?>" class="text-brand-600 hover:text-brand-700 font-medium">Compare another pair</a></p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
