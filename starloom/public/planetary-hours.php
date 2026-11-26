<?php
/**
 * Planetary hours for a place and date: sunrise to sunset in twelve unequal
 * day hours, sunset to the next sunrise in twelve night hours, each ruled in
 * Chaldean order from the weekday's planet. The current hour is highlighted
 * live in the browser.
 *
 *   ?lat=41.85&lon=-87.65&tz=America/Chicago&place=Chicago[&d=2026-11-24]
 *
 * Without d the page shows the planetary day in force now (before sunrise
 * that is yesterday's). Without a place it asks for one (city search or the
 * browser's position); a signed-in person's saved home fills it in.
 * POST saves the place as home: signed in, now; signed out, it waits in
 * $_SESSION['as_pending_moon'] until auth-return.php calls claimPendingMoon().
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/moon-pages.php';

/* ─────────────────────────────────────────────────────────── save home ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = as_mn_valid_coord($_POST['lat'] ?? null, 90.0);
    $lon = as_mn_valid_coord($_POST['lon'] ?? null, 180.0);
    $tzPost = as_pf_tz((string) ($_POST['tz'] ?? ''));
    $place = as_mn_clean((string) ($_POST['place'] ?? ''), 160);
    $back = url('/planetary-hours.php') . ($lat !== null && $lon !== null
        ? '?' . http_build_query(['lat' => $lat, 'lon' => $lon, 'tz' => $tzPost, 'place' => $place], '', '&', PHP_QUERY_RFC3986) : '');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
        header('Location: ' . $back, true, 303);
        exit;
    }
    if ($lat === null || $lon === null) {
        setFlash('error', 'That place could not be saved because its position is missing.');
        header('Location: ' . $back, true, 303);
        exit;
    }
    $userId = getCurrentUserId();
    if ($userId) {
        as_mn_home_save($userId, $place, $lat, $lon, $tzPost);
        setFlash('success', 'Saved as your home place. The moon pages and your dashboard will use it.');
        header('Location: ' . url('/planetary-hours.php'), true, 303);
        exit;
    }
    tl_session(true);
    $_SESSION['as_pending_moon'] = ['kind' => 'home', 'lat' => $lat, 'lon' => $lon, 'tz' => $tzPost, 'place' => $place];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, url('/planetary-hours.php')), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── view ───── */

$userId = getCurrentUserId();
$home = as_mn_home($userId);
$p = as_mn_params($_GET, $home);
$tz = as_mn_zone($p);
$planets = as_mn_text('planets');
$fmtT = 'g:i a';

$day = null;
$nowHour = null;
if ($p['has_loc']) {
    $d = as_mn_valid_date((string) ($_GET['d'] ?? ''));
    if ($d === null) {
        $at = as_mn_hour_at(time(), $p['lat'], $p['lon'], $tz);
        $day = $at['day'];
        $nowHour = $at['hour'];
    } else {
        $day = as_mn_planetary_hours($d, $p['lat'], $p['lon'], $tz);
        $nowJd = as_mn_jd((float) time());
        foreach ($day['hours'] as $h) {
            if ($nowJd >= $h['start'] && $nowJd < $h['end']) { $nowHour = $h; break; }
        }
    }
}

$pageTitle = 'Planetary hours';
require AS_ROOT . '/templates/header.php';
echo as_mn_css();
?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Planetary hours</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">
            <?php if ($day): ?><?= h((new DateTimeImmutable($day['date']))->format('l, F j')) ?><?php else: ?>The hours of the planets<?php endif; ?>
        </h1>
        <p class="text-gray-600 mt-2 max-w-2xl mx-auto">An old almanac clock. Daylight is split into twelve hours and the night into twelve more, so the hours stretch and shrink with the seasons, and each is ruled by one of the seven classical planets.</p>
    </div>

    <?php if (!$day): ?>
    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 max-w-xl mx-auto">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Where are you?</h2>
        <p class="text-sm text-gray-600 mb-4">The hours start at your local sunrise, so they need a place.</p>
        <?= as_mn_place_form(url('/planetary-hours.php'), [], $p) ?>
    </section>
    <?php else:
        $ruler = $day['day_ruler'];
        $date = new DateTimeImmutable($day['date']);
        $q = ['lat' => $p['lat'], 'lon' => $p['lon'], 'tz' => $p['tz'] !== '' ? $p['tz'] : $tz, 'place' => $p['place']];
        $mk = fn(string $ymd) => url('/planetary-hours.php') . '?' . http_build_query($q + ['d' => $ymd], '', '&', PHP_QUERY_RFC3986);
        $js = array_map(fn($h) => ['s' => as_mn_ts($h['start']) * 1000, 'e' => as_mn_ts($h['end']) * 1000, 'r' => AS_MN_PLANET_NAMES[$h['ruler']], 'n' => $h['n']], $day['hours']);
    ?>
    <p class="text-center text-sm text-gray-500 -mt-2 mb-5">
        <?= h($p['place'] !== '' ? $p['place'] : sprintf('%.2f, %.2f', $p['lat'], $p['lon'])) ?> &middot; <?= h(as_mn_zone_note($tz, $day['hours'][0]['start'])) ?>
    </p>

    <div class="flex items-center justify-between mb-4 text-sm">
        <a href="<?= h($mk($date->modify('-1 day')->format('Y-m-d'))) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= h($date->modify('-1 day')->format('D M j')) ?></a>
        <a href="<?= h(url('/planetary-hours.php') . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986)) ?>" class="text-gray-600 hover:text-brand-600">Now</a>
        <a href="<?= h($mk($date->modify('+1 day')->format('Y-m-d'))) ?>" class="text-brand-600 hover:text-brand-700 font-medium"><?= h($date->modify('+1 day')->format('D M j')) ?> &rarr;</a>
    </div>

    <section id="mn-current" class="bg-brand-50 border border-brand-100 rounded-2xl p-5 sm:p-6 mb-6 <?= $nowHour ? '' : 'hidden' ?>" aria-live="polite">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Now</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">The hour of <span id="mn-cur-ruler"><?= $nowHour ? h(AS_MN_PLANET_NAMES[$nowHour['ruler']]) : '' ?></span></p>
        <p class="text-sm text-gray-700 mt-1" id="mn-cur-left"><?= $nowHour ? 'Until ' . h(as_mn_fmt($nowHour['end'], $tz, $fmtT)) : '' ?></p>
        <?php foreach (AS_MN_CHALDEAN as $pl): ?>
        <p class="mn-cur-text text-gray-800 mt-3 leading-relaxed <?= $nowHour && $nowHour['ruler'] === $pl ? '' : 'hidden' ?>" data-ruler="<?= h(AS_MN_PLANET_NAMES[$pl]) ?>"><strong>Good for:</strong> <?= h($planets[$pl]['good']) ?></p>
        <?php endforeach; ?>
    </section>

    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
        <p class="text-gray-800"><?= h($day['weekday']) ?> is the day of <?= as_mn_planet_html($ruler) ?>, which rules its first hour.</p>
        <?php if ($day['method'] === 'unequal'): ?>
        <p class="text-sm text-gray-600 mt-1">Sunrise <?= h(as_mn_fmt($day['sunrise'], $tz, $fmtT)) ?> &middot; sunset <?= h(as_mn_fmt($day['sunset'], $tz, $fmtT)) ?> &middot; next sunrise <?= h(as_mn_fmt($day['next_sunrise'], $tz, 'D g:i a')) ?>.
            Day hours run <?= (int) round($day['day_hour_min']) ?> minutes, night hours <?= (int) round($day['night_hour_min']) ?>.</p>
        <?php else: ?>
        <div class="mt-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm p-3">
            <?php if ($day['state'] === 'polar_day'): ?>The Sun does not set here today (midnight sun).<?php elseif ($day['state'] === 'polar_night'): ?>The Sun does not rise here today (polar night).<?php else: ?>The Sun does not both rise and set here within this planetary day.<?php endif; ?>
            Unequal hours need a sunrise and a sunset, so these are equal hours of sixty minutes from 6:00 local mean solar time, a fallback some modern almanacs use. The day's ruler and the order of the hours are unchanged.
        </div>
        <?php endif; ?>

        <div class="grid md:grid-cols-2 gap-6 mt-5">
            <?php foreach (['Day' => true, 'Night' => false] as $label => $isDay): ?>
            <div>
                <h2 class="font-bold text-gray-900 mb-2"><?= $label ?> hours</h2>
                <ol class="divide-y divide-gray-100 border border-gray-100 rounded-xl overflow-hidden">
                    <?php foreach ($day['hours'] as $hr): if ($hr['day'] !== $isDay) continue; ?>
                    <li class="mn-hour flex items-center gap-3 px-3 py-2 text-sm" data-n="<?= (int) $hr['n'] ?>">
                        <span class="w-6 text-xs text-gray-400 text-right"><?= $isDay ? (int) $hr['n'] : (int) $hr['n'] - 12 ?></span>
                        <span class="w-36 text-gray-600"><?= h(as_mn_fmt($hr['start'], $tz, $fmtT)) ?> &ndash; <?= h(as_mn_fmt($hr['end'], $tz, $fmtT)) ?></span>
                        <span class="font-medium" style="color: <?= h($planets[$hr['ruler']]['color']) ?>"><?= as_mn_planet_html($hr['ruler']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <script>
    (function () {
        var hours = <?= json_encode($js) ?>;
        var card = document.getElementById('mn-current'), rul = document.getElementById('mn-cur-ruler'), left = document.getElementById('mn-cur-left');
        var fmt;
        try { fmt = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit', timeZone: <?= json_encode($tz) ?> }); } catch (e) { fmt = null; }
        function tick() {
            var now = Date.now(), cur = null;
            hours.forEach(function (h) { if (now >= h.s && now < h.e) cur = h; });
            document.querySelectorAll('.mn-hour').forEach(function (li) { li.classList.toggle('mn-now', !!cur && +li.dataset.n === cur.n); });
            if (!cur) { card.classList.add('hidden'); return; }
            card.classList.remove('hidden');
            rul.textContent = cur.r;
            var mins = Math.max(1, Math.round((cur.e - now) / 60000));
            left.textContent = 'Until ' + (fmt ? fmt.format(new Date(cur.e)) : new Date(cur.e).toLocaleTimeString()) + ' (' + mins + ' min left)';
            document.querySelectorAll('.mn-cur-text').forEach(function (p) { p.classList.toggle('hidden', p.dataset.ruler !== cur.r); });
        }
        tick(); setInterval(tick, 20000);
    })();
    </script>

    <div class="grid md:grid-cols-2 gap-6 mt-6">
        <section class="bg-white border border-gray-200 rounded-2xl p-5">
            <h2 class="font-bold text-gray-900 mb-2">Your place</h2>
            <?php if ($p['from_home']): ?>
            <p class="text-sm text-gray-600 mb-3">Using your saved home place. <a class="text-brand-600 underline" href="<?= h(url('/moon-journal.php')) ?>#home">Change or clear it</a>, or pick another place below.</p>
            <?php elseif ($home === null || abs((float) $home['lat'] - $p['lat']) > 1e-4 || abs((float) $home['lon'] - $p['lon']) > 1e-4): ?>
            <form method="POST" action="<?= h(url('/planetary-hours.php')) ?>" class="mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="lat" value="<?= h((string) $p['lat']) ?>">
                <input type="hidden" name="lon" value="<?= h((string) $p['lon']) ?>">
                <input type="hidden" name="tz" value="<?= h($tz) ?>">
                <input type="hidden" name="place" value="<?= h($p['place']) ?>">
                <?php if ($userId): ?>
                <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save as my home place</button>
                <?php else: ?>
                <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save as my home place</button>
                <p class="text-xs text-gray-500 mt-2">Needs a free account. Your place is kept until you finish signing up. <button type="submit" name="then" value="login" class="underline text-brand-700">Sign in instead</button></p>
                <?php endif; ?>
            </form>
            <?php endif; ?>
            <details>
                <summary class="cursor-pointer text-sm text-brand-700 hover:text-brand-800 font-medium">Pick another place</summary>
                <div class="mt-3"><?= as_mn_place_form(url('/planetary-hours.php'), ['d' => $_GET['d'] ?? null], $p) ?></div>
            </details>
        </section>
        <section class="bg-white border border-gray-200 rounded-2xl p-5 text-sm text-gray-700">
            <h2 class="font-bold text-gray-900 mb-2">How the hours are counted</h2>
            <p>The first hour after sunrise belongs to the planet of the day: the Sun on Sunday, the Moon on Monday, then Mars, Mercury, Jupiter, Venus, and Saturn. The hours that follow step through the planets in the Chaldean order, from slowest to fastest: Saturn, Jupiter, Mars, the Sun, Venus, Mercury, the Moon, and around again. Twenty-four steps later the next morning's first hour lands on the next day's planet, which is how the weekdays got their order.</p>
            <p class="mt-2">Sunrise and sunset are the moments the Sun's centre is 0.83° below the horizon (the NOAA convention, allowing for refraction and the Sun's radius), at sea level.</p>
            <p class="mt-2"><a class="text-brand-600 underline" href="<?= h(as_mn_day_url($p, $day['date'])) ?>">The Moon on this day &rarr;</a></p>
        </section>
    </div>
    <?php endif; ?>

    <section class="mt-8" aria-labelledby="uses-h">
        <h2 id="uses-h" class="text-xl font-bold text-gray-900 mb-1">What each hour is for</h2>
        <p class="text-sm text-gray-600 mb-4">From Agrippa's <em>Three Books of Occult Philosophy</em>, the <em>Heptameron</em>, and William Lilly's <em>Christian Astrology</em>, retold in plain English.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <?php foreach (AS_MN_CHALDEAN as $pl): $t = $planets[$pl]; ?>
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <h3 class="font-bold" style="color: <?= h($t['color']) ?>"><?= as_mn_planet_html($pl) ?> <span class="text-xs font-normal text-gray-500">&middot; <?= h($t['day']) ?></span></h3>
                <p class="text-sm text-gray-500 mt-1"><?= h($t['nature']) ?></p>
                <p class="text-sm text-gray-800 mt-2"><strong>Good for:</strong> <?= h($t['good']) ?></p>
                <p class="text-sm text-gray-700 mt-1"><strong>Less suited to:</strong> <?= h($t['less']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
