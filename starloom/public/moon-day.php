<?php
/**
 * One day of the Moon: phase, illumination, sign and what it traditionally
 * favors, the day's exact events, the almanac planting note, the planetary
 * hours (when a place is known), and the journal entry.
 *
 *   ?d=2026-11-24&tz=America/Chicago[&lat=&lon=&place=][&vc=m]
 *
 * GET never starts a session. POST saves the journal entry: signed in, now;
 * signed out, it waits in $_SESSION['as_pending_moon'] until auth-return.php
 * calls claimPendingMoon().
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/moon-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = as_mn_valid_date((string) ($_POST['d'] ?? ''));
    $tzPost = as_pf_tz((string) ($_POST['tz'] ?? ''));
    $moodIn = (string) ($_POST['mood'] ?? '');
    $mood = ctype_digit($moodIn) && (int) $moodIn >= 1 && (int) $moodIn <= 5 ? (int) $moodIn : null;
    $note = as_mn_clean((string) ($_POST['note'] ?? ''), AS_MN_NOTE_MAX, true);
    $back = url('/moon-day.php') . '?' . http_build_query(['d' => $d ?? '', 'tz' => $tzPost], '', '&', PHP_QUERY_RFC3986);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . $back, true, 303);
        exit;
    }
    if ($d === null) {
        setFlash('error', 'That date is not valid.');
        header('Location: ' . url('/moon.php'), true, 303);
        exit;
    }
    if ($mood === null && $note === '') {
        setFlash('error', 'Pick a mood or write a note to save an entry.');
        header('Location: ' . $back . '#journal', true, 303);
        exit;
    }
    $userId = getCurrentUserId();
    if ($userId) {
        as_mn_journal_save($userId, $d, $tzPost, $mood, $note);
        setFlash('success', 'Saved to your moon journal.');
        header('Location: ' . $back . '#journal', true, 303);
        exit;
    }
    tl_session(true);
    $_SESSION['as_pending_moon'] = ['kind' => 'journal', 'd' => $d, 'tz' => $tzPost, 'mood' => $mood, 'note' => $note];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, $back . '#journal'), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── view ───── */

$userId = getCurrentUserId();
$home = as_mn_home($userId);
$p = as_mn_params($_GET, $home);
$tz = as_mn_zone($p);
$nowJd = as_mn_jd((float) time());
$todayYmd = (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
$ymd = as_mn_valid_date((string) ($_GET['d'] ?? '')) ?? $todayYmd;
$date = new DateTimeImmutable($ymd);
$prevYmd = $date->modify('-1 day')->format('Y-m-d');
$nextYmd = $date->modify('+1 day')->format('Y-m-d');
$t0 = as_mn_local_midnight($ymd, $tz);
$t1 = as_mn_local_midnight($nextYmd, $tz);
$south = $p['has_loc'] && $p['lat'] < 0;

$moon = as_mn_day($ymd, $tz);
$signs = as_mn_text('signs');
$phaseTx = as_mn_text('phases');
$planets = as_mn_text('planets');
$sg = $signs[$moon['sign']];
$pt = $phaseTx[$moon['phase']];

$exact = as_mn_phases($t0, $t1);
$ingress = as_mn_ingresses($t0, $t1);
$vocs = as_mn_voc($t0, $t1, $p['vc']);
$eclipses = as_mn_eclipses($t0 - 0.5, $t1 + 0.5);
$eclipses = array_values(array_filter($eclipses, fn($e) => as_mn_local_date($e['jd'], $tz) === $ymd));
$next = as_mn_phases($t1, $t1 + 8.0)[0] ?? null;
$signStart = as_mn_moon_at($t0)['sign'];

// Almanac quarter: 1st 0-90, 2nd 90-180, 3rd 180-270, 4th 270-360.
$quarter = (int) floor($moon['angle'] / 90.0) + 1;
$fertile = $sg['fertility'] !== 'barren';
if ($fertile && $quarter <= 2) {
    $gardenAdvice = 'An increasing Moon in a ' . $sg['fertility'] . ' sign: a good almanac day to sow and plant crops that bear above ground.';
} elseif ($fertile) {
    $gardenAdvice = 'A decreasing Moon in a ' . $sg['fertility'] . ' sign: the almanacs favor root crops, bulbs, perennials, and transplanting.';
} elseif ($quarter === 4) {
    $gardenAdvice = 'A barren sign in the fourth quarter: by the almanacs, the best kind of day for weeding, clearing, and cutting back.';
} else {
    $gardenAdvice = 'A barren sign: not a planting day by the almanacs. Cultivate, weed, harvest, and gather instead.';
}

$hours = null;
if ($p['has_loc']) {
    $hours = as_mn_planetary_hours($ymd, $p['lat'], $p['lon'], $tz);
}
$entry = $userId ? as_mn_journal_get($userId, $ymd) : null;
$fmtT = 'g:i a';

$pageTitle = 'The Moon on ' . $date->format('F j, Y');
require AS_ROOT . '/templates/header.php';
echo as_mn_css();
if ($p['tz'] === '') echo as_pf_tz_script();
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between mb-4 text-sm">
        <a href="<?= h(as_mn_day_url($p, $prevYmd)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= h((new DateTimeImmutable($prevYmd))->format('M j')) ?></a>
        <a href="<?= h(as_mn_month_url($p, (int) $date->format('Y'), (int) $date->format('n'))) ?>" class="text-gray-600 hover:text-brand-600"><?= h($date->format('F Y')) ?> calendar</a>
        <a href="<?= h(as_mn_day_url($p, $nextYmd)) ?>" class="text-brand-600 hover:text-brand-700 font-medium"><?= h((new DateTimeImmutable($nextYmd))->format('M j')) ?> &rarr;</a>
    </div>

    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 flex flex-col sm:flex-row gap-6 items-center sm:items-start">
        <?= as_mn_disc_svg($moon['illumination'], $moon['waxing'], 140, $south, $moon['phase_name']) ?>
        <div class="min-w-0 text-center sm:text-left">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-1"><?= h($date->format('l, F j, Y')) ?><?= $ymd === $todayYmd ? ' &middot; today' : '' ?></p>
            <h1 class="text-3xl font-bold text-gray-900"><?= h($moon['phase_name']) ?> in <?= as_mn_sign_html($moon['sign']) ?></h1>
            <p class="text-gray-600 mt-2"><?= round($moon['illumination'] * 100) ?>% illuminated &middot; <?= $moon['waxing'] ? 'waxing' : 'waning' ?> &middot; day <?= (int) floor($moon['age']) + 1 ?> of the lunar cycle &middot; <?= h($moon['dms']) ?> <?= h($moon['sign_name']) ?> at noon</p>
            <p class="text-xs text-gray-500 mt-1"><?= h(as_mn_zone_note($tz, $t0)) ?></p>
            <ul class="mt-4 space-y-1 text-sm text-gray-800">
                <?php foreach ($exact as $ex): ?>
                <li><strong><?= h(AS_MN_EXACT_NAMES[$ex['type']]) ?></strong> at <?= h(as_mn_fmt($ex['jd'], $tz, $fmtT)) ?><?php if ($ex['type'] === 'full'): $fn = as_mn_full_moon_name($ex['jd'], $tz); ?> &middot; the <?= h($fn['name']) ?><?= $fn['blue'] ? ', and a Blue Moon' : '' ?><?php endif; ?></li>
                <?php endforeach; ?>
                <?php foreach ($eclipses as $e): ?>
                <li class="text-violet-700"><strong><?= h(as_mn_eclipse_label($e)) ?></strong>, greatest at <?= h(as_mn_fmt($e['jd'], $tz, $fmtT)) ?><?= $e['magnitude'] !== null ? ' (magnitude ' . number_format($e['magnitude'], 2) . ')' : '' ?></li>
                <?php endforeach; ?>
                <?php if ($ingress): foreach ($ingress as $in): ?>
                <li>Moon in <?= h(AS_SIGNS[$signStart]) ?> until <?= h(as_mn_fmt($in['jd'], $tz, $fmtT)) ?>, then <?= as_mn_sign_html($in['sign']) ?></li>
                <?php endforeach; else: ?>
                <li>Moon in <?= h(AS_SIGNS[$moon['sign']]) ?> all day</li>
                <?php endif; ?>
                <?php foreach ($vocs as $v): ?>
                <li class="text-gray-600">Void of course from <?= h(as_mn_fmt($v['start'], $tz, $v['start'] < $t0 ? 'M j, g:i a' : $fmtT)) ?> to <?= h(as_mn_fmt($v['end'], $tz, $v['end'] >= $t1 ? 'M j, g:i a' : $fmtT)) ?><?= $v['last'] ? ' (after the Moon\'s ' . h(as_mn_aspect_phrase($v['last'])) . ')' : '' ?></li>
                <?php endforeach; ?>
                <?php if ($next): ?>
                <li class="text-gray-500">Next: <?= h(AS_MN_EXACT_NAMES[$next['type']]) ?> on <?= h(as_mn_fmt($next['jd'], $tz, 'D M j, g:i a')) ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </section>

    <div class="grid md:grid-cols-2 gap-6 mt-6">
        <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-1">The Moon in <?= h($moon['sign_name']) ?></h2>
            <p class="text-sm text-gray-500 mb-3"><?= h($sg['nature']) ?></p>
            <p class="text-gray-700 leading-relaxed"><strong>Favors:</strong> <?= h($sg['favors']) ?></p>
            <p class="text-gray-700 leading-relaxed mt-2"><strong>Less suited to:</strong> <?= h($sg['less']) ?></p>
            <p class="text-xs text-gray-500 mt-3">In the almanacs' "Man of Signs," the Moon in <?= h($moon['sign_name']) ?> rules the <?= h($sg['body']) ?>.</p>
        </section>
        <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-1"><?= h($moon['phase_name']) ?>: <?= h(strtolower($pt['short'])) ?></h2>
            <p class="text-gray-700 leading-relaxed"><?= h($pt['text']) ?></p>
            <h3 class="font-semibold text-gray-900 mt-4 mb-1">In the garden</h3>
            <p class="text-gray-700 leading-relaxed text-sm"><?= h($gardenAdvice) ?></p>
            <p class="text-gray-600 text-sm mt-1"><?= h($sg['garden']) ?></p>
        </section>
    </div>

    <?php if ($vocs): ?>
    <section class="mt-6 bg-gray-50 border border-gray-200 rounded-2xl p-5 text-sm text-gray-700">
        <h2 class="font-bold text-gray-900 mb-1">About the void-of-course Moon</h2>
        <p>William Lilly wrote in 1647 that a Moon "void of course," making no more aspects before she leaves her sign, means matters come to little. Electional astrologers since have avoided starting important things in these hours and used them for routine work, rest, and finishing what is underway.</p>
    </section>
    <?php endif; ?>

    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="ph-h">
        <h2 id="ph-h" class="text-lg font-bold text-gray-900 mb-1">Planetary hours</h2>
        <?php if ($hours): $r = $planets[$hours['day_ruler']]; ?>
        <p class="text-sm text-gray-600 mb-3"><?= h($hours['weekday']) ?> is the day of <?= as_mn_planet_html($hours['day_ruler']) ?><?= $p['place'] !== '' ? ' &middot; ' . h($p['place']) : '' ?>.
            <?php if ($hours['method'] === 'unequal'): ?>Sunrise <?= h(as_mn_fmt($hours['sunrise'], $tz, $fmtT)) ?>, sunset <?= h(as_mn_fmt($hours['sunset'], $tz, $fmtT)) ?>.<?php else: ?>The Sun does not both rise and set here today, so these are equal hours from 6:00 local solar time.<?php endif; ?></p>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
            <?php foreach ($hours['hours'] as $hr): ?>
            <div class="rounded-lg border px-3 py-2 <?= $hr['day'] ? 'border-amber-100 bg-amber-50/40' : 'border-slate-200 bg-slate-50' ?>" data-start="<?= as_mn_ts($hr['start']) * 1000 ?>" data-end="<?= as_mn_ts($hr['end']) * 1000 ?>">
                <span class="text-gray-500 text-xs"><?= h(as_mn_fmt($hr['start'], $tz, $fmtT)) ?></span>
                <span class="block font-medium text-gray-900"><?= as_mn_planet_html($hr['ruler']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <a href="<?= h(as_mn_hours_url($p, $ymd)) ?>" class="inline-block mt-3 text-sm text-brand-600 hover:text-brand-700 font-medium">What each hour is good for &rarr;</a>
        <script>
        (function () {
            function tick() {
                var now = Date.now();
                document.querySelectorAll('[data-start]').forEach(function (el) {
                    var on = now >= +el.dataset.start && now < +el.dataset.end;
                    el.classList.toggle('ring-2', on); el.classList.toggle('ring-brand-400', on);
                });
            }
            tick(); setInterval(tick, 30000);
        })();
        </script>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">Planetary hours run from your local sunrise and sunset, so they need a place.</p>
        <?= as_mn_place_form(url('/moon-day.php'), ['d' => $ymd], $p, 'Show the hours') ?>
        <?php endif; ?>
    </section>

    <section id="journal" class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" aria-labelledby="jr-h">
        <h2 id="jr-h" class="text-lg font-bold text-gray-900 mb-1">Moon journal</h2>
        <p class="text-sm text-gray-600 mb-4">How did <?= $ymd === $todayYmd ? 'today' : 'this day' ?> feel? Over a few cycles, your journal shows whether your mood follows the Moon.</p>
        <form method="POST" action="<?= h(url('/moon-day.php')) ?>" class="space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="d" value="<?= h($ymd) ?>">
            <input type="hidden" name="tz" value="<?= h($tz) ?>">
            <fieldset>
                <legend class="text-sm font-medium text-gray-700 mb-2">Mood</legend>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ([1 => 'Low', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'] as $mv => $ml): ?>
                    <label class="cursor-pointer rounded-lg border-2 px-3 py-2 text-sm border-gray-200 hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300">
                        <input type="radio" name="mood" value="<?= $mv ?>" class="sr-only" <?= $entry && (int) $entry['mood'] === $mv ? 'checked' : '' ?>>
                        <span class="font-semibold"><?= $mv ?></span> <span class="text-gray-600"><?= $ml ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div>
                <label for="note" class="block text-sm font-medium text-gray-700 mb-1">Note <span class="font-normal text-gray-400">(optional)</span></label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_MN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400" placeholder="Sleep, energy, dreams, what happened..."><?= h((string) ($entry['note'] ?? '')) ?></textarea>
            </div>
            <?php if ($userId): ?>
            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition"><?= $entry ? 'Update entry' : 'Save entry' ?></button>
                <a href="<?= h(url('/moon-journal.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">My journal and trends &rarr;</a>
            </div>
            <?php else: ?>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Create a free account and save</button>
                <button type="submit" name="then" value="login" class="text-sm text-brand-700 hover:text-brand-800 font-medium underline">I have an account: sign in and save</button>
            </div>
            <p class="text-xs text-gray-500">Your entry is kept until you finish signing in, then saved to your journal.</p>
            <?php endif; ?>
        </form>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
