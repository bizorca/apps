<?php
/**
 * Birth chart form. No account and no session: the form GETs chart.php, and
 * the chart lives entirely in its URL. Place type-ahead uses api/geocode.php;
 * without JavaScript, chart.php looks the typed place up itself.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';

$v = [
    'n' => as_w_clean_text($_GET['n'] ?? '', 60),
    'd' => as_w_valid_date($_GET['d'] ?? '') ?? '',
    't' => preg_match('/^\d{2}:\d{2}$/', (string) ($_GET['t'] ?? '')) ? (string) $_GET['t'] : '',
    'place' => as_w_clean_text($_GET['place'] ?? '', 160),
    'lat' => as_w_valid_coord($_GET['lat'] ?? null, 90),
    'lon' => as_w_valid_coord($_GET['lon'] ?? null, 180),
    'tz' => as_w_tz_valid((string) ($_GET['tz'] ?? '')) ? (string) $_GET['tz'] : '',
    'hs' => isset(AS_W_HOUSE_SYSTEMS[$_GET['hs'] ?? '']) ? (string) $_GET['hs'] : 'placidus',
];
$unknown = !empty($_GET['tu']);
$errorMessages = [
    'place' => "We couldn't find that birth place. Try the nearest city, and pick it from the list.",
    'input' => 'Some of the birth details were missing or out of range. Check them and try again.',
    'busy' => 'Place search is busy right now. Wait a minute, then pick your place from the list.',
];
$err = $errorMessages[$_GET['err'] ?? ''] ?? '';

$pageTitle = 'Free Birth Chart';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="text-center mb-8">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Your Birth Chart</h1>
        <p class="mt-3 text-gray-600">A full Western natal chart: the wheel, every planet's sign and house, the aspects between them, and what each one means. Free, with no account needed.</p>
    </div>

    <?php if ($err): ?>
    <div class="mb-6 rounded-lg p-4 bg-amber-50 text-amber-800 border border-amber-200"><?= h($err) ?></div>
    <?php endif; ?>

    <form action="<?= url('/chart.php') ?>" method="GET" id="chart-form" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8 space-y-6" autocomplete="off">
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
            <p class="mt-1 text-xs text-gray-500">The local clock time on the birth certificate. It sets your Rising sign and houses, which shift about one sign every two hours. Without it you still get every planet's sign and the aspects.</p>
        </div>

        <div class="relative">
            <label for="place" class="block text-sm font-medium text-gray-700 mb-1">Birth place</label>
            <input type="text" name="place" id="place" required maxlength="160" value="<?= h($v['place']) ?>" placeholder="Start typing a city, e.g. Tromsø"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="place-list"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
            <input type="hidden" name="lat" id="lat" value="<?= $v['lat'] === null ? '' : h((string) $v['lat']) ?>">
            <input type="hidden" name="lon" id="lon" value="<?= $v['lon'] === null ? '' : h((string) $v['lon']) ?>">
            <input type="hidden" name="tz" id="tz" value="<?= h($v['tz']) ?>">
            <ul id="place-list" role="listbox" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto"></ul>
            <p id="place-info" class="mt-1 text-xs text-gray-500"><?= $v['tz'] ? 'Time zone: ' . h($v['tz']) : 'Pick your place from the list so we know its time zone and daylight saving rules.' ?></p>
        </div>

        <details class="text-sm" <?= $v['hs'] !== 'placidus' ? 'open' : '' ?>>
            <summary class="cursor-pointer text-gray-600 hover:text-brand-600">House system</summary>
            <div class="mt-3">
                <select name="hs" id="hs" class="w-full rounded-lg border border-gray-300 px-4 py-3">
                    <?php foreach (AS_W_HOUSE_SYSTEMS as $k => $label): ?>
                    <option value="<?= h($k) ?>" <?= $v['hs'] === $k ? 'selected' : '' ?>><?= h($label) ?><?= $k === 'placidus' ? ' (most common)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-500">Placidus is the usual modern default. Whole Sign gives each house one whole sign, the oldest method. Equal makes every house 30° from the Ascendant. Above the polar circles Placidus cannot be drawn, so the chart falls back to Porphyry and says so.</p>
            </div>
        </details>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-xl font-semibold hover:bg-brand-700 transition">See my chart</button>
        <p class="text-xs text-gray-500 text-center">Charts and forecasts are free and need no account. Create a free account to save charts, keep a daily journal, and see your patterns over time.</p>
    </form>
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
