<?php
/**
 * Trends from the daily journal (as_checkins): mood and energy over time, and
 * average mood by the Moon's sign, the Moon's phase, and the day's tone.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';
requireLogin();

$userId = (int) getCurrentUserId();
$range = (int) ($_GET['range'] ?? 30);
if (!in_array($range, [30, 90, 365], true)) {
    $range = 30;
}
$end = new DateTimeImmutable('today', new DateTimeZone('UTC'));
$endDay = $end->modify('+1 day'); // check-ins are made in local time, which can be a day ahead of UTC
$start = $endDay->modify('-' . $range . ' days');

$db = getDB();
$st = $db->prepare('SELECT day, mood, energy FROM as_checkins WHERE user_id = ? AND day > ? AND day <= ? ORDER BY day');
$st->execute([$userId, $start->format('Y-m-d'), $endDay->format('Y-m-d')]);
$rows = $st->fetchAll();

$st = $db->prepare('SELECT moon_sign, moon_phase, day_tone_score, mood FROM as_checkins WHERE user_id = ?');
$st->execute([$userId]);
$all = $st->fetchAll();

$bucket = function (array $rows, callable $keyFn, array $order): array {
    $out = [];
    foreach ($order as $k) {
        $out[$k] = ['n' => 0, 'sum' => 0];
    }
    foreach ($rows as $r) {
        $k = $keyFn($r);
        if (!isset($out[$k])) {
            continue;
        }
        $out[$k]['n']++;
        $out[$k]['sum'] += (int) $r['mood'];
    }
    return $out;
};
$phases = ['New Moon', 'Waxing Crescent', 'First Quarter', 'Waxing Gibbous', 'Full Moon', 'Waning Gibbous', 'Last Quarter', 'Waning Crescent'];
$bySign = $bucket($all, fn($r) => $r['moon_sign'], AS_SIGNS);
$byPhase = $bucket($all, fn($r) => $r['moon_phase'], $phases);
$byTone = $bucket($all, fn($r) => (int) $r['day_tone_score'] >= 1 ? 'Smooth or easy days' : ((int) $r['day_tone_score'] <= -1 ? 'Demanding days' : 'Mixed days'),
    ['Smooth or easy days', 'Mixed days', 'Demanding days']);

/** Inline SVG line chart of mood and energy, with gaps on days with no check-in. */
function as_w_trend_svg(array $rows, DateTimeImmutable $start, int $range): string
{
    $W = 640;
    $H = 230;
    $l = 40;
    $r = 12;
    $t = 12;
    $b = 34;
    $pw = $W - $l - $r;
    $ph = $H - $t - $b;
    $x = fn(int $i) => round($l + ($range <= 1 ? 0 : $pw * $i / ($range - 1)), 1);
    $y = fn(float $v) => round($t + $ph * (5 - $v) / 4, 1);
    $byDay = [];
    foreach ($rows as $row) {
        $byDay[$row['day']] = $row;
    }
    $o = ["<svg viewBox=\"0 0 $W $H\" class=\"w-full h-auto\" role=\"img\" aria-label=\"Mood and energy over the last $range days\" font-family=\"system-ui,sans-serif\">"];
    for ($v = 1; $v <= 5; $v++) {
        $yy = $y($v);
        $o[] = "<line x1=\"$l\" x2=\"" . ($W - $r) . "\" y1=\"$yy\" y2=\"$yy\" stroke=\"#e7e5e4\" stroke-width=\"1\"/>";
        $o[] = "<text x=\"" . ($l - 8) . "\" y=\"$yy\" font-size=\"16\" fill=\"#78716c\" text-anchor=\"end\" dominant-baseline=\"central\">$v</text>";
    }
    // Month or week ticks along the bottom
    $step = $range <= 30 ? 7 : ($range <= 90 ? 14 : 61);
    for ($i = 0; $i < $range; $i += $step) {
        $d = $start->modify("+$i days");
        $o[] = "<text x=\"" . $x($i) . "\" y=\"" . ($H - 8) . "\" font-size=\"16\" fill=\"#78716c\" text-anchor=\"middle\">" . $d->format('M j') . '</text>';
    }
    foreach (['mood' => '#a3541b', 'energy' => '#4338ca'] as $field => $col) {
        $seg = [];
        $paths = [];
        $dots = [];
        for ($i = 0; $i < $range; $i++) {
            $day = $start->modify("+$i days")->format('Y-m-d');
            $val = isset($byDay[$day]) && $byDay[$day][$field] !== null ? (float) $byDay[$day][$field] : null;
            if ($val === null) {
                if ($seg) {
                    $paths[] = $seg;
                }
                $seg = [];
                continue;
            }
            $seg[] = $x($i) . ' ' . $y($val);
            if ($range <= 90) {
                $dots[] = "<circle cx=\"" . $x($i) . "\" cy=\"" . $y($val) . "\" r=\"3\" fill=\"$col\"><title>$day $field $val</title></circle>";
            }
        }
        if ($seg) {
            $paths[] = $seg;
        }
        foreach ($paths as $pts) {
            if (count($pts) === 1) {
                [$px, $py] = explode(' ', $pts[0]);
                $o[] = "<circle cx=\"$px\" cy=\"$py\" r=\"3\" fill=\"$col\"/>";
                continue;
            }
            $o[] = "<path d=\"M" . implode(' L', $pts) . "\" fill=\"none\" stroke=\"$col\" stroke-width=\"2\" stroke-linejoin=\"round\" stroke-linecap=\"round\"" . ($field === 'energy' ? ' stroke-dasharray="5 3"' : '') . '/>';
        }
        $o[] = implode('', $dots);
    }
    $o[] = '</svg>';
    return implode("\n", $o);
}

$pageTitle = 'Trends';
require AS_ROOT . '/templates/header.php';

$barTable = function (string $title, array $b, string $hint): void { ?>
    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1"><?= h($title) ?></h2>
        <p class="text-xs text-gray-500 mb-4"><?= h($hint) ?> A bucket needs at least 3 check-ins before it shows an average.</p>
        <div class="space-y-2">
        <?php foreach ($b as $k => $v): $avg = $v['n'] >= 3 ? $v['sum'] / $v['n'] : null; ?>
            <div class="flex items-center gap-3 text-sm">
                <span class="w-28 sm:w-48 shrink-0 text-gray-700 truncate"><?= h((string) $k) ?></span>
                <?php if ($avg !== null): ?>
                <span class="flex-1 bg-gray-100 rounded-full h-3 overflow-hidden"><span class="block h-3 bg-brand-500" style="width: <?= round(($avg - 1) / 4 * 100) ?>%"></span></span>
                <span class="w-20 sm:w-24 text-right tabular-nums text-gray-800"><?= number_format($avg, 1) ?> <span class="text-xs text-gray-500">(<?= (int) $v['n'] ?>)</span></span>
                <?php else: ?>
                <span class="flex-1 text-xs text-gray-400"><?= $v['n'] ? 'Only ' . (int) $v['n'] . ' so far, not enough yet' : 'No check-ins yet' ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </section>
<?php };
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Trends</h1>
        <p class="text-gray-600 mt-1">Your daily check-ins, set beside the sky on each day.</p>
    </div>

    <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm p-4 mb-6">
        This is a personal pattern log, not proof. A handful of days can look like a pattern by chance, and what you expect can color how you rate a day. Treat anything here as a question worth watching, and give it a few months before you trust it.
    </div>

    <?php if (!$all): ?>
    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center">
        <p class="text-gray-700">No check-ins yet. Open your <a class="underline text-brand-700" href="<?= url('/forecast-personal.php') ?>">daily forecast</a> and rate your mood and energy at the bottom of the day. It takes about five seconds.</p>
    </div>
    <?php else: ?>

    <section class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
            <h2 class="text-lg font-bold text-gray-900">Mood and energy</h2>
            <div class="inline-flex rounded-lg border border-gray-200 overflow-hidden text-sm self-start">
                <?php foreach ([30, 90, 365] as $rg): ?>
                <a href="<?= url('/trends.php') ?>?range=<?= $rg ?>" class="px-3 py-1.5 <?= $rg === $range ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>"><?= $rg ?> days</a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($rows): ?>
        <?= as_w_trend_svg($rows, $start->modify('+1 day'), $range) ?>
        <div class="flex gap-5 text-xs text-gray-600 mt-2">
            <span><span class="inline-block w-5 border-t-2 border-[#a3541b] align-middle"></span> Mood</span>
            <span><span class="inline-block w-5 border-t-2 border-dashed border-indigo-700 align-middle"></span> Energy</span>
            <span><?= count($rows) ?> check-in<?= count($rows) === 1 ? '' : 's' ?> in this range. 1 is low, 5 is high.</span>
        </div>
        <?php else: ?>
        <p class="text-sm text-gray-600">No check-ins in the last <?= $range ?> days.</p>
        <?php endif; ?>
    </section>

    <div class="space-y-6">
        <?php $barTable('Mood on Smooth versus Demanding days', $byTone, 'Average mood by the day tone in your personal forecast, across all your check-ins.'); ?>
        <?php $barTable('Average mood by Moon sign', $bySign, 'The sign the Moon was in at midday on each day you checked in.'); ?>
        <?php $barTable('Average mood by Moon phase', $byPhase, 'The Moon\'s phase at midday on each day you checked in.'); ?>
    </div>
    <?php endif; ?>

    <p class="text-xs text-gray-500 mt-6">Astrology describes the weather, not your choices.</p>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
