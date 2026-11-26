<?php
/**
 * Vedic astrology (Jyotish): what it is, why the signs shift, the birth form
 * (a GET to vedic-chart.php, so the chart lives in its URL and no session
 * starts), and, signed in, "My Vedic charts".
 *
 *   POST action=rename   rename a saved Vedic chart (id, label)
 *        action=delete   delete one (id)
 * Both check that the chart belongs to the signed-in person.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/vedic-pages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = getCurrentUserId();
    if (!$userId || !verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        if (($_POST['action'] ?? '') === 'rename') {
            $ok = as_vd_rename_chart($userId, $id, (string) ($_POST['label'] ?? ''));
            setFlash($ok ? 'success' : 'error', $ok ? 'Chart renamed.' : 'Give the chart a label.');
        } elseif (($_POST['action'] ?? '') === 'delete') {
            $ok = as_vd_delete_chart($userId, $id);
            setFlash($ok ? 'success' : 'error', $ok ? 'Chart deleted.' : 'That chart was not found.');
        }
    }
    header('Location: ' . url('/vedic.php') . '#mine', true, 303);
    exit;
}

$v = [
    'n' => as_w_clean_text($_GET['n'] ?? '', 60),
    'd' => as_w_valid_date($_GET['d'] ?? '') ?? '',
    't' => preg_match('/^\d{2}:\d{2}$/', (string) ($_GET['t'] ?? '')) ? (string) $_GET['t'] : '',
    'place' => as_w_clean_text($_GET['place'] ?? '', 160),
    'lat' => as_w_valid_coord($_GET['lat'] ?? null, 90),
    'lon' => as_w_valid_coord($_GET['lon'] ?? null, 180),
    'tz' => as_w_tz_valid((string) ($_GET['tz'] ?? '')) ? (string) $_GET['tz'] : '',
    'node' => ($_GET['node'] ?? '') === 'true' ? 'true' : 'mean',
    'style' => ($_GET['style'] ?? '') === 'south' ? 'south' : 'north',
];
$unknown = !empty($_GET['tu']);
$errorMessages = [
    'place' => "We couldn't find that birth place. Try the nearest city, and pick it from the list.",
    'input' => 'Some of the birth details were missing or out of range. Check them and try again.',
    'busy' => 'Place search is busy right now. Wait a minute, then pick your place from the list.',
];
$err = $errorMessages[$_GET['err'] ?? ''] ?? '';

$userId = getCurrentUserId();
$mine = $userId ? as_vd_user_charts($userId) : [];
$primary = $userId ? as_w_primary_chart($userId) : null;

$nowJd = as_julian_day(new DateTimeImmutable('now', new DateTimeZone('UTC')));
$ayanNow = as_vd_ayanamsa($nowJd);

$pageTitle = 'Vedic Astrology';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Jyotish</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Your Vedic Birth Chart</h1>
        <p class="mt-3 text-gray-600">The astrology of India: your Rashi and Navamsa charts in North and South Indian style, the nakshatra your Moon was born in, your Vimshottari dasha timeline, dignities, and a few classical yogas, each explained in plain English. Free, with no account needed.</p>
    </div>

    <?php if ($err): ?>
    <div class="mb-6 rounded-lg p-4 bg-amber-50 text-amber-800 border border-amber-200"><?= h($err) ?></div>
    <?php endif; ?>

    <?php if ($primary && $v['d'] === ''): $pp = as_w_row_to_params($primary) + ['node' => 'mean', 'style' => 'north']; ?>
    <div class="mb-6 bg-brand-50 border border-brand-200 rounded-xl p-4 text-sm text-brand-900 flex flex-col sm:flex-row sm:items-center gap-3">
        <span class="flex-1">You have a saved birth chart, &ldquo;<?= h($primary['label']) ?>&rdquo;.</span>
        <a href="<?= h(as_vd_url($pp)) ?>" class="text-center bg-brand-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-brand-700 transition">See its Vedic chart</a>
    </div>
    <?php endif; ?>

    <form action="<?= url('/vedic-chart.php') ?>" method="GET" id="chart-form" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8 space-y-6" autocomplete="off">
        <div>
            <label for="n" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-gray-400 font-normal">(optional)</span></label>
            <input type="text" name="n" id="n" maxlength="60" value="<?= h($v['n']) ?>" placeholder="Whose chart is this?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        </div>

        <div>
            <label for="d" class="block text-sm font-medium text-gray-700 mb-1">Birth date</label>
            <input type="date" name="d" id="d" required min="<?= AS_W_MIN_DATE ?>" max="<?= AS_W_MAX_DATE ?>" value="<?= h($v['d']) ?>"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        </div>

        <div>
            <label for="t" class="block text-sm font-medium text-gray-700 mb-1">Birth time</label>
            <input type="time" name="t" id="t" value="<?= h($v['t']) ?>" <?= $unknown ? 'disabled' : '' ?>
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 disabled:bg-gray-100 disabled:text-gray-400">
            <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="tu" value="1" id="tu" <?= $unknown ? 'checked' : '' ?> class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                I don't know my birth time
            </label>
            <p class="mt-1 text-xs text-gray-500">The local clock time on the birth certificate. Jyotish leans on it more than Western astrology does: it sets your Lagna (rising sign) and every house, and the Moon moves through a whole nakshatra in about a day, so even your dasha dates shift with the hour.</p>
        </div>

        <div class="relative">
            <label for="place" class="block text-sm font-medium text-gray-700 mb-1">Birth place</label>
            <input type="text" name="place" id="place" required maxlength="160" value="<?= h($v['place']) ?>" placeholder="Start typing a city, e.g. Varanasi"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="place-list"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
            <input type="hidden" name="lat" id="lat" value="<?= $v['lat'] === null ? '' : h((string) $v['lat']) ?>">
            <input type="hidden" name="lon" id="lon" value="<?= $v['lon'] === null ? '' : h((string) $v['lon']) ?>">
            <input type="hidden" name="tz" id="tz" value="<?= h($v['tz']) ?>">
            <ul id="place-list" role="listbox" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto"></ul>
            <p id="place-info" class="mt-1 text-xs text-gray-500"><?= $v['tz'] ? 'Time zone: ' . h($v['tz']) : 'Pick your place from the list so we know its time zone and daylight saving rules.' ?></p>
        </div>

        <details class="text-sm" <?= $v['node'] === 'true' || $v['style'] === 'south' ? 'open' : '' ?>>
            <summary class="cursor-pointer text-gray-600 hover:text-brand-600">Chart options</summary>
            <div class="mt-3 grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="style" class="block text-sm font-medium text-gray-700 mb-1">Chart style</label>
                    <select name="style" id="style" class="w-full rounded-lg border border-gray-300 px-4 py-3">
                        <option value="north" <?= $v['style'] === 'north' ? 'selected' : '' ?>>North Indian (diamond)</option>
                        <option value="south" <?= $v['style'] === 'south' ? 'selected' : '' ?>>South Indian (square)</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">You can switch on the chart page too.</p>
                </div>
                <div>
                    <label for="node" class="block text-sm font-medium text-gray-700 mb-1">Rahu and Ketu</label>
                    <select name="node" id="node" class="w-full rounded-lg border border-gray-300 px-4 py-3">
                        <option value="mean" <?= $v['node'] === 'mean' ? 'selected' : '' ?>>Mean node (most common)</option>
                        <option value="true" <?= $v['node'] === 'true' ? 'selected' : '' ?>>True node</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">The two differ by up to about 1&frac12;&deg;, which rarely changes a sign.</p>
                </div>
            </div>
        </details>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-xl font-semibold hover:bg-brand-700 transition">See my Vedic chart</button>
        <p class="text-xs text-gray-500 text-center">Charts are free and need no account. The chart's address holds the whole chart, so you can bookmark or share it. Create a free account to save charts.</p>
    </form>

    <section class="mt-12 space-y-4 text-gray-700 leading-relaxed" aria-labelledby="why-h">
        <h2 id="why-h" class="text-2xl font-bold text-gray-900">Why your Sun sign probably moved back one</h2>
        <p>Western astrology uses the <strong>tropical zodiac</strong>: 0&deg; Aries is wherever the Sun stands at the March equinox, so the signs are tied to the seasons. Jyotish uses the <strong>sidereal zodiac</strong>, which is tied to the stars themselves. In the version used here, the star Spica (Chitra) sits at 0&deg; Libra.</p>
        <p>The two zodiacs lined up about 1,700 years ago. Since then the slow wobble of the Earth's axis (the precession of the equinoxes) has slid the equinox backward against the stars by roughly one degree every 72 years. The gap between the two zodiacs is called the <strong>ayanamsa</strong>, and today it is <strong><?= h(as_vd_dms($ayanNow, false)) ?></strong>.</p>
        <p>So every planet in your Vedic chart sits about 24&deg; earlier than in your Western chart. If your Western Sun is in the first 24 degrees or so of its sign, which is true for most people, your Vedic Sun lands in the sign before. Someone born on April 1 is a Western Aries and a Vedic Pisces (Meena). Only those born in roughly the last week of a Western sign keep the same Sun sign in both.</p>
        <p>Neither zodiac is a mistake. They answer different questions: one follows the seasons, the other follows the constellations. Jyotish also puts less weight on the Sun sign than Western astrology does. Your <strong>Moon sign</strong> (rashi), your <strong>Moon's nakshatra</strong>, and your <strong>Lagna</strong> carry most of the reading.</p>
        <h3 class="text-lg font-semibold text-gray-900 pt-2">How this chart is worked out</h3>
        <ul class="list-disc pl-6 space-y-1 text-sm">
            <li>Planet positions come from the same ephemeris as our Western charts (VSOP87 and Meeus, within a few arcseconds of NASA JPL for 1900-2100), then the <strong>Lahiri (Chitrapaksha) ayanamsa</strong> is subtracted. Lahiri is the standard adopted by the Government of India's Calendar Reform Committee in 1955 and the default in most Jyotish software.</li>
            <li>Houses are <strong>whole signs</strong> counted from the Lagna: the sign rising at birth is the 1st house, the next sign the 2nd, and so on.</li>
            <li>Rahu and Ketu, the Moon's nodes, use the <strong>mean node</strong> unless you choose the true node.</li>
            <li>Dashas use the <strong>Vimshottari</strong> system of 120 years, with a year of 365.25 days.</li>
        </ul>
    </section>

    <?php if ($userId): ?>
    <section id="mine" class="mt-12 scroll-mt-6" aria-labelledby="mine-h">
        <h2 id="mine-h" class="text-xl font-bold text-gray-900 mb-3">My Vedic charts</h2>
        <?php if (!$mine): ?>
            <p class="text-sm text-gray-600 bg-white border border-gray-200 rounded-xl p-5">None saved yet. Make a chart above and press &ldquo;Save chart&rdquo;.</p>
        <?php else: ?>
        <ul class="space-y-3">
            <?php foreach ($mine as $m): $mp = as_vd_row_to_params($m); $mid = (int) $m['id']; ?>
            <li class="bg-white border border-gray-200 rounded-xl p-4">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <a href="<?= h(as_vd_url($mp)) ?>" class="font-semibold text-gray-900 hover:text-brand-700 flex-1"><?= h($m['label']) ?></a>
                    <span class="text-xs text-gray-500"><?= h((new DateTimeImmutable($mp['d']))->format('M j, Y')) ?><?= $mp['t'] !== null ? ' ' . h($mp['t']) : '' ?><?= $mp['place'] !== '' ? ' &middot; ' . h($mp['place']) : '' ?></span>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                    <a href="<?= h(as_vd_url($mp)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Open</a>
                    <form method="POST" action="<?= h(url('/vedic.php')) ?>" class="flex gap-2">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= $mid ?>">
                        <label for="label-<?= $mid ?>" class="sr-only">New label</label>
                        <input type="text" id="label-<?= $mid ?>" name="label" maxlength="60" value="<?= h($m['label']) ?>" class="rounded-lg border border-gray-300 px-2 py-1 text-sm w-40">
                        <button type="submit" class="text-gray-600 hover:text-brand-700 underline">Rename</button>
                    </form>
                    <form method="POST" action="<?= h(url('/vedic.php')) ?>" onsubmit="return confirm('Delete this saved chart?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $mid ?>">
                        <button type="submit" class="text-red-600 hover:text-red-700 underline">Delete</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>

<script>
(function () {
    var place = document.getElementById('place'), list = document.getElementById('place-list'),
        lat = document.getElementById('lat'), lon = document.getElementById('lon'), tz = document.getElementById('tz'),
        info = document.getElementById('place-info'), tu = document.getElementById('tu'), t = document.getElementById('t');
    var timer = null, items = [], active = -1, lastQ = '', ctrl = null;
    var api = <?= json_encode(url('/api/geocode.php')) ?>;

    tu.addEventListener('change', function () { t.disabled = tu.checked; if (tu.checked) t.value = ''; });

    function close() { list.classList.add('hidden'); place.setAttribute('aria-expanded', 'false'); active = -1; }
    function choose(r) {
        place.value = r.label; lat.value = r.lat; lon.value = r.lon; tz.value = r.timezone;
        info.textContent = 'Time zone: ' + r.timezone + ' (' + r.lat.toFixed(2) + ', ' + r.lon.toFixed(2) + ')';
        close();
    }
    function render() {
        list.innerHTML = '';
        if (!items.length) { close(); return; }
        items.forEach(function (r, i) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.className = 'px-4 py-2 cursor-pointer text-sm ' + (i === active ? 'bg-brand-50 text-brand-800' : 'text-gray-800 hover:bg-gray-50');
            li.textContent = r.label;
            var s = document.createElement('span');
            s.className = 'block text-xs text-gray-500';
            s.textContent = r.timezone;
            li.appendChild(s);
            li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(r); });
            list.appendChild(li);
        });
        list.classList.remove('hidden');
        place.setAttribute('aria-expanded', 'true');
    }
    function search(q) {
        if (ctrl) ctrl.abort();
        ctrl = window.AbortController ? new AbortController() : null;
        fetch(api + '?q=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {})
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (q !== lastQ) return;
                items = d.results || [];
                active = -1;
                if (d.error) { info.textContent = d.error; }
                else if (!items.length) { info.textContent = 'No places found. Try the nearest larger city.'; }
                render();
            }).catch(function () {});
    }
    place.addEventListener('input', function () {
        lat.value = ''; lon.value = ''; tz.value = '';
        info.textContent = 'Pick your place from the list so we know its time zone and daylight saving rules.';
        var q = place.value.trim();
        clearTimeout(timer);
        if (q.length < 2) { items = []; close(); return; }
        timer = setTimeout(function () { lastQ = q; search(q); }, 280);
    });
    place.addEventListener('keydown', function (e) {
        if (list.classList.contains('hidden') || !items.length) return;
        if (e.key === 'ArrowDown') { active = (active + 1) % items.length; render(); e.preventDefault(); }
        else if (e.key === 'ArrowUp') { active = (active - 1 + items.length) % items.length; render(); e.preventDefault(); }
        else if (e.key === 'Enter') { if (active < 0) active = 0; choose(items[active]); e.preventDefault(); }
        else if (e.key === 'Escape') { close(); }
    });
    place.addEventListener('blur', function () { setTimeout(close, 150); });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
