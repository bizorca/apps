<?php
/**
 * Personal forecast: today's (this week's, this month's) transits to a natal
 * chart. Works with no account from the chart's URL parameters; signed in, it
 * defaults to the primary saved chart (or ?chart=ID) and the daily page carries
 * the journal check-in.
 *
 *   ?<chart params>|chart=ID  &period=daily|weekly|monthly  &date=YYYY-MM-DD  &ctz=<IANA zone to show times in>
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-forecast.php';

$userId = getCurrentUserId();
$row = null;
$p = null;

if ($userId && isset($_GET['chart'])) {
    $row = as_w_get_chart($userId, (int) $_GET['chart']);
    if (!$row) {
        setFlash('error', 'That chart was not found.');
        header('Location: ' . url('/my-charts.php'));
        exit;
    }
    $p = as_w_row_to_params($row);
} elseif (isset($_GET['d'])) {
    $parsed = as_w_parse_params($_GET);
    if (!$parsed['params']) {
        header('Location: ' . url('/birth-chart.php') . '?err=input');
        exit;
    }
    $p = $parsed['params'];
    if ($userId) {
        $row = as_w_find_saved($userId, $p);
    }
} elseif ($userId) {
    $row = as_w_primary_chart($userId);
    if ($row) {
        $p = as_w_row_to_params($row);
    }
}

if (!$p) {
    if ($userId) {
        setFlash('warning', 'Make your birth chart first, then save it, and your forecast will be waiting here.');
    }
    header('Location: ' . url('/birth-chart.php'));
    exit;
}

$period = in_array($_GET['period'] ?? '', AS_W_PERIODS, true) ? (string) $_GET['period'] : 'daily';
$ctz = as_w_tz_valid((string) ($_GET['ctz'] ?? '')) ? (string) $_GET['ctz'] : $p['tz'];
$today = (new DateTimeImmutable('now', new DateTimeZone($ctz)))->format('Y-m-d');
$date = as_w_valid_date($_GET['date'] ?? '') ?? $today;

$c = as_w_compute($p);
$known = $c['time_known'];
$per = as_w_period($period, $date, $ctz);
$fx = as_w_personal_forecast($c['chart'], $known, $per, $ctz);

// Links keep the chart (by id when it is a saved chart viewed as such) and the time zone.
$base = $row && isset($_GET['chart']) ? ['chart' => (int) $row['id']] : null;
$link = function (array $extra) use ($p, $base, $ctz): string {
    $extra['ctz'] = $ctz;
    $q = $base !== null ? http_build_query($base + $extra) : as_w_query($p, $extra);
    return url('/forecast-personal.php') . '?' . $q;
};

$tzObj = new DateTimeZone($ctz);
$fmtTime = fn(?string $utc) => $utc === null ? '' : as_w_utc_to($utc, $ctz)->format('D, M j, g:i a');
$fmtDay = fn(?string $utc) => $utc === null ? '' : as_w_utc_to($utc, $ctz)->format('M j, Y');
$natalName = function (string $k): string {
    return match ($k) {
        'asc' => 'Ascendant',
        'mc' => 'Midheaven',
        default => as_w_body_name($k),
    };
};
$classStyle = [
    'flowing' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
    'tense' => 'bg-orange-50 text-orange-800 border-orange-200',
    'conjunction' => 'bg-amber-50 text-amber-800 border-amber-200',
];
$toneStyle = [2 => 'bg-indigo-600', 1 => 'bg-indigo-300', 0 => 'bg-stone-300', -1 => 'bg-orange-300', -2 => 'bg-orange-600'];
$who = $p['n'] !== '' ? $p['n'] : ($row ? $row['label'] : 'your chart');

$transits = $fx['transits'];
$moonTransits = array_values(array_filter($transits, fn($t) => $t['transit'] === 'moon'));
$mainTransits = array_values(array_filter($transits, fn($t) => $t['transit'] !== 'moon'));
$limit = ['daily' => 8, 'weekly' => 12, 'monthly' => 15][$period];

// Journal (signed in, daily, not in the future)
$checkin = null;
$canCheckin = $userId && $period === 'daily' && $per['date'] <= $today && $per['date'] >= AS_W_MIN_DATE;
if ($canCheckin) {
    $st = getDB()->prepare('SELECT * FROM as_checkins WHERE user_id = ? AND day = ?');
    $st->execute([$userId, $per['date']]);
    $checkin = $st->fetch() ?: null;
}

$pageTitle = 'Personal Forecast';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-sm uppercase tracking-widest text-brand-600 font-semibold"><?= h(ucfirst($period)) ?> forecast for <?= h($who) ?></p>
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mt-1"><?= h($per['label']) ?></h1>
        <p class="text-sm text-gray-500 mt-2">Astrology describes the weather, not your choices.</p>
    </div>

    <!-- Period nav -->
    <div class="no-print flex flex-col sm:flex-row items-center justify-between gap-3 mb-6">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white overflow-hidden text-sm">
            <?php foreach (AS_W_PERIODS as $pp): ?>
            <a href="<?= h($link(['period' => $pp, 'date' => $per['date']])) ?>" class="px-4 py-2 <?= $pp === $period ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"><?= h(ucfirst($pp)) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-2 text-sm">
            <?php if ($per['prev']): ?><a href="<?= h($link(['period' => $period, 'date' => $per['prev']])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50">&larr; Previous</a><?php endif; ?>
            <a href="<?= h($link(['period' => $period, 'date' => $today])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50"><?= $period === 'daily' ? 'Today' : ($period === 'weekly' ? 'This week' : 'This month') ?></a>
            <?php if ($per['next']): ?><a href="<?= h($link(['period' => $period, 'date' => $per['next']])) ?>" class="px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50">Next &rarr;</a><?php endif; ?>
        </div>
    </div>

    <!-- Tone -->
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <div class="flex items-start gap-4">
            <div class="shrink-0 w-14 h-14 rounded-full <?= $toneStyle[$fx['tone']['score']] ?> flex items-center justify-center text-white font-bold text-lg"><?= $fx['tone']['score'] > 0 ? '+' . $fx['tone']['score'] : $fx['tone']['score'] ?></div>
            <div>
                <p class="text-xs uppercase tracking-wider text-gray-500"><?= $period === 'daily' ? 'The day' : ($period === 'weekly' ? 'The week' : 'The month') ?> overall</p>
                <h2 class="text-xl font-bold text-gray-900"><?= h($fx['tone']['label']) ?></h2>
                <p class="text-sm text-gray-700 mt-1"><?= h($fx['tone']['summary']) ?></p>
                <p class="text-xs text-gray-500 mt-2"><?= (int) $fx['flowing'] ?> flowing and <?= (int) $fx['tense'] ?> tense contacts<?= $period === 'daily' ? ' at midday' : ', added up over each day at midday' ?>.</p>
            </div>
        </div>
        <?php if ($period !== 'daily'): ?>
        <div class="mt-5 flex flex-wrap gap-1.5" aria-label="Tone of each day">
            <?php foreach ($fx['tones'] as $day => $t): $dt = new DateTimeImmutable($day); ?>
            <a href="<?= h($link(['period' => 'daily', 'date' => $day])) ?>" title="<?= h($dt->format('D, M j') . ': ' . $t['tone']['label']) ?>"
               class="w-9 h-11 rounded-md <?= $toneStyle[$t['tone']['score']] ?> <?= $t['tone']['score'] === 0 ? 'text-gray-800' : 'text-white' ?> flex flex-col items-center justify-center text-[10px] leading-tight hover:ring-2 hover:ring-brand-400 <?= $day === $today ? 'ring-2 ring-gray-900' : '' ?>">
                <span><?= h($dt->format('D')[0]) ?></span><span class="text-xs font-semibold"><?= h($dt->format('j')) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <p class="mt-2 text-xs text-gray-500">Each square is a day: blue is easier, orange more demanding, gray mixed. Tap one for that day.</p>
        <?php endif; ?>
    </section>

    <?php if ($fx['moon']): $m = $fx['moon']; ?>
    <!-- Moon -->
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900">The Moon: <?= h($m['phase']) ?> in <?= h($m['sign']) ?><?= $m['house'] ? ', your ' . h(as_w_ordinal((int) $m['house'])) . ' house' : '' ?></h2>
        <p class="text-xs text-gray-500 mb-3"><?= round($m['illumination'] * 100) ?>% lit at midday</p>
        <?php if (!empty($m['sign_text'])): ?>
        <p class="text-sm font-medium text-gray-800"><?= h($m['sign_text']['mood']) ?></p>
        <p class="text-sm text-gray-700 mt-1"><?= h($m['sign_text']['summary']) ?></p>
        <?php endif; ?>
        <?php if ($m['house_text'] !== ''): ?><p class="text-sm text-gray-700 mt-3"><?= h($m['house_text']) ?></p><?php endif; ?>
        <?php if ($m['phase_text'] !== ''): ?><p class="text-sm text-gray-700 mt-3"><?= h($m['phase_text']) ?></p><?php endif; ?>
        <?php if (!empty($m['sign_text'])): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 text-sm">
            <div><p class="font-semibold text-gray-800 mb-1">Good for</p><ul class="list-disc pl-5 text-gray-700"><?php foreach ($m['sign_text']['good_for'] as $g): ?><li><?= h($g) ?></li><?php endforeach; ?></ul></div>
            <div><p class="font-semibold text-gray-800 mb-1">Go easy on</p><ul class="list-disc pl-5 text-gray-700"><?php foreach ($m['sign_text']['go_easy_on'] as $g): ?><li><?= h($g) ?></li><?php endforeach; ?></ul></div>
        </div>
        <?php endif; ?>
        <?php foreach ($fx['moon_path'] as $mp): ?>
        <p class="text-xs text-gray-500 mt-3">The Moon enters <?= h($mp['sign']) ?> at <?= h(as_w_utc_to($mp['utc'], $ctz)->format('g:i a')) ?><?= $mp['natal_house'] ? ', moving into your ' . h(as_w_ordinal((int) $mp['natal_house'])) . ' house' : '' ?>.</p>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($canCheckin): ?>
    <!-- Journal -->
    <section class="no-print bg-brand-50 rounded-2xl border border-brand-200 p-5 sm:p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900">Daily check-in</h2>
        <p class="text-sm text-gray-600 mb-4">How was <?= $per['date'] === $today ? 'today' : 'this day' ?>, really? A few seconds a day adds up to a picture of your own patterns on the <a href="<?= url('/trends.php') ?>" class="underline">Trends</a> page.</p>
        <form method="POST" action="<?= url('/checkin.php') ?>" class="space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="day" value="<?= h($per['date']) ?>">
            <input type="hidden" name="ctz" value="<?= h($ctz) ?>">
            <input type="hidden" name="return" value="<?= h($link(['period' => 'daily', 'date' => $per['date']])) ?>">
            <?php if ($row): ?><input type="hidden" name="chart_id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
            <?php foreach (['n', 'd', 't', 'lat', 'lon', 'tz', 'place', 'hs'] as $k): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= h((string) ($p[$k] ?? '')) ?>">
            <?php endforeach; ?>
            <?php foreach (['mood' => ['Mood', ['Low', 'Meh', 'Okay', 'Good', 'Great']], 'energy' => ['Energy', ['Drained', 'Low', 'Steady', 'Lively', 'Buzzing']]] as $field => [$lab, $words]): ?>
            <fieldset>
                <legend class="text-sm font-medium text-gray-800 mb-2"><?= $lab ?><?= $field === 'energy' ? ' <span class="text-gray-400 font-normal">(optional)</span>' : '' ?></legend>
                <div class="grid grid-cols-5 gap-1.5">
                <?php for ($i = 1; $i <= 5; $i++): $cur = $checkin ? (int) $checkin[$field] : 0; ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="<?= $field ?>" value="<?= $i ?>" class="peer sr-only" <?= $cur === $i ? 'checked' : '' ?> <?= $field === 'mood' ? 'required' : '' ?>>
                        <span class="block text-center rounded-lg border border-gray-300 bg-white py-2 text-sm peer-checked:bg-brand-600 peer-checked:text-white peer-checked:border-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">
                            <span class="block font-semibold"><?= $i ?></span><span class="block text-[11px]"><?= h($words[$i - 1]) ?></span>
                        </span>
                    </label>
                <?php endfor; ?>
                </div>
            </fieldset>
            <?php endforeach; ?>
            <div>
                <label for="note" class="block text-sm font-medium text-gray-800 mb-1">Note <span class="text-gray-400 font-normal">(optional, private)</span></label>
                <textarea name="note" id="note" rows="2" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="What stood out?"><?= h((string) ($checkin['note'] ?? '')) ?></textarea>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition"><?= $checkin ? 'Update check-in' : 'Save check-in' ?></button>
                <?php if ($checkin): ?><span class="text-xs text-gray-500">Checked in. You can change it any time.</span><?php endif; ?>
            </div>
        </form>
    </section>
    <?php elseif (!$userId && $period === 'daily'): ?>
    <section class="no-print bg-white rounded-2xl border border-dashed border-gray-300 p-5 mb-6 text-sm text-gray-600">
        Charts and forecasts are free and need no account. <a href="<?= h(authUrl('register', $_SERVER['REQUEST_URI'] ?? url('/forecast-personal.php'))) ?>" class="text-brand-700 underline font-medium">Create a free account</a> to save charts, keep a daily journal, and see your patterns over time.
    </section>
    <?php endif; ?>

    <?php if ($period === 'weekly' && $fx['moon_path']): ?>
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3">The Moon's week</h2>
        <ul class="space-y-2 text-sm">
        <?php foreach ($fx['moon_path'] as $mp): $theme = $mp['natal_house'] ? as_m_houses()[(int) $mp['natal_house']]['theme'] : ''; ?>
            <li class="flex gap-3"><span class="w-32 shrink-0 text-gray-500"><?= h(as_w_utc_to($mp['utc'], $ctz)->format('D g:i a')) ?></span><span class="text-gray-800">Moon enters <?= h($mp['sign']) ?><?= $mp['natal_house'] ? ': your ' . h(as_w_ordinal((int) $mp['natal_house'])) . ' house, ' . h(lcfirst($theme)) : '' ?></span></li>
        <?php endforeach; ?>
        </ul>
        <p class="text-xs text-gray-500 mt-3">The Moon changes signs every two to three days and colors the mood of those days.</p>
    </section>
    <?php endif; ?>

    <!-- Transits -->
    <section class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Transits to your chart</h2>
        <p class="text-sm text-gray-500 mb-4">Today's planets in angle to your birth planets, the strongest first: slow planets and tight orbs carry the most weight.</p>
        <?php if (!$mainTransits): ?>
        <p class="text-sm text-gray-600 bg-white rounded-xl border border-gray-200 p-5">No major planets are in close aspect to your chart right now. A quiet sky is room to set your own course.</p>
        <?php endif; ?>
        <div class="space-y-3">
        <?php foreach ($mainTransits as $i => $t):
            if ($i === $limit): ?>
        </div>
        <details class="mt-3"><summary class="cursor-pointer text-sm text-brand-700 font-medium py-2">Show <?= count($mainTransits) - $limit ?> more</summary><div class="space-y-3 mt-2">
            <?php endif;
            $inP = $t['exact_in_period'];
            ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-gray-900"><?= h(as_w_body_name($t['transit'])) ?> <?= h($t['aspect']) ?> your <?= h($natalName($t['natal'])) ?></h3>
                    <span class="text-xs px-2 py-0.5 rounded-full border <?= $classStyle[$t['class']] ?? '' ?>"><?= h($t['class']) ?></span>
                    <?php if ($t['retrograde']): ?><span class="text-xs text-orange-700">℞ retrograde</span><?php endif; ?>
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    <?php if ($inP): ?>Exact <?= h(implode(' and ', array_map($fmtTime, $inP))) ?>.
                    <?php elseif ($t['nearest_exact']): ?>Within orb; exact <?= h($fmtDay($t['nearest_exact'])) ?>.
                    <?php else: ?>Within orb.<?php endif; ?>
                    <?php if ($t['start'] && $t['end']): ?>In effect <?= h($fmtDay($t['start'])) ?> to <?= h($fmtDay($t['end'])) ?> (within 1°).<?php endif; ?>
                    <?php if ($period === 'daily'): ?>Orb today <?= number_format($t['orb'], 1) ?>°.<?php endif; ?>
                    Transits like this last <?= h($t['duration']) ?>.
                </p>
                <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= h($t['text']) ?></p>
                <?php if ($t['approx']): ?><p class="text-xs text-amber-700 mt-2">Without a birth time your Moon's degree is approximate, so this timing is too.</p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (count($mainTransits) > $limit): ?></div></details><?php else: ?></div><?php endif; ?>
    </section>

    <?php if ($moonTransits): ?>
    <section class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3">The Moon's contacts today</h2>
        <div class="space-y-2">
        <?php foreach ($moonTransits as $t): ?>
            <details class="bg-white rounded-lg border border-gray-200">
                <summary class="cursor-pointer px-4 py-3 text-sm flex flex-wrap gap-x-2"><span class="font-medium text-gray-900">Moon <?= h($t['aspect']) ?> your <?= h($natalName($t['natal'])) ?></span><span class="text-gray-500 text-xs self-center">exact <?= h(as_w_utc_to($t['exact'][0], $ctz)->format('g:i a')) ?>, for <?= h($t['duration']) ?></span></summary>
                <p class="px-4 pb-4 text-sm text-gray-700"><?= h($t['text']) ?></p>
            </details>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($fx['lunations'] || $fx['stations'] || $fx['houses'] || $fx['ingresses']): ?>
    <section class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-3">Other changes in the sky</h2>
        <div class="space-y-3">
        <?php foreach ($fx['lunations'] as $l): $ph = $l['phase'] === 'new' ? 'New Moon' : 'Full Moon'; ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><?= $ph ?> in <?= h($l['sign']) ?><?= $l['natal_house'] ? ', your ' . h(as_w_ordinal((int) $l['natal_house'])) . ' house' : '' ?><?= $l['eclipse'] ? ' <span class="text-xs font-normal text-orange-700">(' . ($l['eclipse_kind'] === 'solar' ? 'solar eclipse' : 'lunar eclipse') . ')</span>' : '' ?></h3>
                <p class="text-xs text-gray-500 mt-1"><?= h($fmtTime($l['utc'])) ?> at <?= (int) floor($l['degree']) ?>° <?= h($l['sign']) ?>. A lunation sets the tone for about two weeks.</p>
                <p class="text-sm text-gray-700 mt-2"><?= h(as_fx_lunation($l['phase'], $l['sign'], (bool) $l['eclipse'])) ?></p>
                <?php if ($l['natal_house']): ?><p class="text-sm text-gray-700 mt-2"><?= h(as_fx_lunation_house($l['phase'], (int) $l['natal_house'])) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php foreach ($fx['stations'] as $s): ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><?= h(as_w_body_name($s['body'])) ?> turns <?= h($s['direction']) ?> in <?= h($s['sign']) ?><?= $s['natal_house'] ? ', your ' . h(as_w_ordinal((int) $s['natal_house'])) . ' house' : '' ?></h3>
                <p class="text-xs text-gray-500 mt-1"><?= h($fmtTime($s['utc'])) ?>. A planet is strongest near a station; this one colors <?= h(as_fx_duration($s['body'])) ?> or more around it.</p>
                <p class="text-sm text-gray-700 mt-2"><?= h(as_fx_station($s['body'], $s['direction'])) ?></p>
            </article>
        <?php endforeach; ?>
        <?php foreach ($fx['houses'] as $hv): ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><?= h(as_w_body_name($hv['body'])) ?> <?= $hv['retrograde'] ? 'backs into' : 'moves into' ?> your <?= h(as_w_ordinal((int) $hv['house'])) ?> house</h3>
                <p class="text-xs text-gray-500 mt-1"><?= h($fmtTime($hv['utc'])) ?>. <?= h(as_m_houses()[(int) $hv['house']]['theme']) ?>.</p>
                <p class="text-sm text-gray-700 mt-2"><?= h(as_fx_house($hv['body'], (int) $hv['house'])) ?></p>
            </article>
        <?php endforeach; ?>
        <?php foreach ($fx['ingresses'] as $ig): $txt = as_fx_ingress($ig['body'], $ig['sign']); if ($txt === '') continue; ?>
            <article class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-bold text-gray-900"><?= h(as_w_body_name($ig['body'])) ?> <?= $ig['retrograde'] ? 'backs into' : 'enters' ?> <?= h($ig['sign']) ?></h3>
                <p class="text-xs text-gray-500 mt-1"><?= h($fmtTime($ig['utc'])) ?>. Everyone feels this one; it sets the background mood.</p>
                <p class="text-sm text-gray-700 mt-2"><?= h($txt) ?></p>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="text-xs text-gray-500 space-y-1 border-t border-gray-200 pt-4">
        <p>Times are shown in <?= h($ctz) ?><span id="tz-offer"></span>. The day's tone and the Moon are read at midday.</p>
        <?php if (!$known): ?><p>Without a birth time there are no houses or Ascendant, so this forecast leaves out house changes and the Moon's house.</p><?php endif; ?>
        <p>Chart: <?= h((new DateTimeImmutable($p['d']))->format('M j, Y')) ?><?= $known ? ' at ' . h($p['t']) : ', time unknown' ?><?= $p['place'] !== '' ? ', ' . h($p['place']) : '' ?>. <a class="underline hover:text-brand-600" href="<?= url('/chart.php') . '?' . h(as_w_query($p)) ?>">View the birth chart</a>.</p>
        <p>Astrology describes the weather, not your choices.</p>
    </div>
</div>

<script>
// Offer the visitor's own time zone if the page is showing another one.
(function () {
    try {
        var z = Intl.DateTimeFormat().resolvedOptions().timeZone, cur = <?= json_encode($ctz) ?>;
        if (!z || z === cur) return;
        var u = new URL(window.location.href);
        u.searchParams.set('ctz', z);
        var a = document.createElement('a');
        a.href = u.toString();
        a.className = 'underline hover:text-brand-600';
        a.textContent = 'use ' + z + ' instead';
        var s = document.getElementById('tz-offer');
        s.appendChild(document.createTextNode(' ('));
        s.appendChild(a);
        s.appendChild(document.createTextNode(')'));
    } catch (e) {}
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
