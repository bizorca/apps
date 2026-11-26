<?php
/**
 * Compatibility: the form for two people, what synastry and the composite
 * are, and (signed in) My pairings with rename and delete.
 *
 * The form GETs compatibility-reading.php, so working out a pairing needs no
 * account and no session. Place type-ahead uses api/geocode.php; signed-in
 * people can fill either person from their saved charts.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/synastry.php';

$userId = getCurrentUserId();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $back = url('/compatibility.php') . '#mine';
    if (!$userId) {
        header('Location: ' . authUrl('login', url('/compatibility.php')), true, 303);
        exit;
    }
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
        header('Location: ' . $back, true, 303);
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $row = as_syn_get_pair($userId, $id);
    $action = (string) ($_POST['action'] ?? '');
    if (!$row) {
        setFlash('error', 'That pairing was not found.');
    } elseif ($action === 'rename') {
        $label = as_w_clean_text($_POST['label'] ?? '', 80);
        if ($label === '') {
            setFlash('error', 'Give the pairing a label, such as Me & Sam.');
        } else {
            getDB()->prepare('UPDATE as_synastry_pairs SET label = ? WHERE id = ? AND user_id = ?')->execute([$label, $id, $userId]);
            setFlash('success', 'Renamed to ' . h($label) . '.');
        }
    } elseif ($action === 'delete') {
        getDB()->prepare('DELETE FROM as_synastry_pairs WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        setFlash('success', 'Deleted ' . h($row['label']) . '.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

// Prefill (the reading's "Edit" link, or a failed lookup sending people back).
$pre = function (string $px) {
    $g = fn(string $k) => $_GET[$px . $k] ?? '';
    return [
        'n' => as_w_clean_text($g('n'), 60),
        'd' => as_w_valid_date($g('d')) ?? '',
        't' => preg_match('/^\d{2}:\d{2}$/', (string) $g('t')) ? (string) $g('t') : '',
        'tu' => !empty($g('tu')),
        'place' => as_w_clean_text($g('place'), 160),
        'lat' => as_w_valid_coord($g('lat') === '' ? null : $g('lat'), 90),
        'lon' => as_w_valid_coord($g('lon') === '' ? null : $g('lon'), 180),
        'tz' => as_w_tz_valid((string) $g('tz')) ? (string) $g('tz') : '',
    ];
};
$v = ['' => $pre(''), 'b' => $pre('b')];
$hs = isset(AS_W_HOUSE_SYSTEMS[$_GET['hs'] ?? '']) ? (string) $_GET['hs'] : 'placidus';
$errorMessages = [
    'place' => "We couldn't find one of the birth places. Try the nearest city, and pick it from the list.",
    'input' => 'Some of the birth details were missing or out of range. Check both people and try again.',
    'busy' => 'Place search is busy right now. Wait a minute, then pick each place from the list.',
];
$err = $errorMessages[$_GET['err'] ?? ''] ?? '';

$charts = $userId ? as_w_user_charts($userId) : [];
$pairs = $userId ? as_syn_user_pairs($userId) : [];
// Saved charts for the "fill from" menus: just the birth details.
$chartData = [];
foreach ($charts as $c) {
    $cp = as_w_row_to_params($c);
    $chartData[(int) $c['id']] = ['n' => $cp['n'] !== '' ? $cp['n'] : (string) $c['label'], 'd' => $cp['d'], 't' => $cp['t'] ?? '',
        'place' => $cp['place'], 'lat' => $cp['lat'], 'lon' => $cp['lon'], 'tz' => $cp['tz']];
}

$pageTitle = 'Compatibility';
require AS_ROOT . '/templates/header.php';

$person = function (string $px, string $title, string $hint) use ($v, $charts) {
    $x = $v[$px];
    $id = fn(string $k) => $px . $k;
    ?>
    <div role="group" aria-labelledby="<?= $id('title') ?>" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <h2 id="<?= $id('title') ?>" class="text-lg font-bold text-gray-900"><?= h($title) ?></h2>
            <span class="text-xs text-gray-500"><?= h($hint) ?></span>
        </div>
        <?php if ($charts): ?>
        <div>
            <label for="<?= $id('pick') ?>" class="block text-sm font-medium text-gray-700 mb-1">Fill from a saved chart</label>
            <select id="<?= $id('pick') ?>" class="syn-pick w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm" data-px="<?= h($px) ?>">
                <option value="">Choose a saved chart&hellip;</option>
                <?php foreach ($charts as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= h($c['label']) ?><?= $c['name'] !== '' && $c['name'] !== $c['label'] ? ' (' . h($c['name']) . ')' : '' ?> &middot; <?= h((new DateTimeImmutable($c['birth_date']))->format('M j, Y')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div>
            <label for="<?= $id('n') ?>" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-gray-400 font-normal">(optional)</span></label>
            <input type="text" name="<?= $id('n') ?>" id="<?= $id('n') ?>" maxlength="60" value="<?= h($x['n']) ?>" placeholder="First name is plenty"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        </div>
        <div>
            <label for="<?= $id('d') ?>" class="block text-sm font-medium text-gray-700 mb-1">Birth date</label>
            <input type="date" name="<?= $id('d') ?>" id="<?= $id('d') ?>" required min="<?= AS_W_MIN_DATE ?>" max="<?= AS_W_MAX_DATE ?>" value="<?= h($x['d']) ?>"
                   class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        </div>
        <div>
            <label for="<?= $id('t') ?>" class="block text-sm font-medium text-gray-700 mb-1">Birth time</label>
            <input type="time" name="<?= $id('t') ?>" id="<?= $id('t') ?>" value="<?= h($x['t']) ?>" <?= $x['tu'] ? 'disabled' : '' ?>
                   class="syn-t w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 disabled:bg-gray-100 disabled:text-gray-400">
            <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="<?= $id('tu') ?>" value="1" id="<?= $id('tu') ?>" <?= $x['tu'] ? 'checked' : '' ?> class="syn-tu rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                Birth time unknown
            </label>
        </div>
        <div class="relative">
            <label for="<?= $id('place') ?>" class="block text-sm font-medium text-gray-700 mb-1">Birth place</label>
            <input type="text" name="<?= $id('place') ?>" id="<?= $id('place') ?>" required maxlength="160" value="<?= h($x['place']) ?>" placeholder="Start typing a city"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?= $id('place-list') ?>"
                   class="syn-place w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
            <input type="hidden" name="<?= $id('lat') ?>" id="<?= $id('lat') ?>" value="<?= $x['lat'] === null ? '' : h((string) $x['lat']) ?>">
            <input type="hidden" name="<?= $id('lon') ?>" id="<?= $id('lon') ?>" value="<?= $x['lon'] === null ? '' : h((string) $x['lon']) ?>">
            <input type="hidden" name="<?= $id('tz') ?>" id="<?= $id('tz') ?>" value="<?= h($x['tz']) ?>">
            <ul id="<?= $id('place-list') ?>" role="listbox" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto"></ul>
            <p id="<?= $id('place-info') ?>" class="mt-1 text-xs text-gray-500"><?= $x['tz'] ? 'Time zone: ' . h($x['tz']) : 'Pick the place from the list so we know its time zone.' ?></p>
        </div>
    </div>
    <?php
};
?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Western astrology</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Compatibility</h1>
        <p class="mt-3 text-gray-600 max-w-2xl mx-auto">Lay two birth charts side by side and see where they meet: the easy contacts, the friction, where each person's planets land in the other's life, and the composite chart of the relationship itself. For partners, friends, family, or business. Free, with no account needed.</p>
    </div>

    <?php if ($err): ?>
    <div class="mb-6 rounded-lg p-4 bg-amber-50 text-amber-800 border border-amber-200"><?= h($err) ?></div>
    <?php endif; ?>

    <form action="<?= url('/compatibility-reading.php') ?>" method="GET" id="syn-form" autocomplete="off">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <?php $person('', 'Person A', 'Inner wheel'); ?>
            <?php $person('b', 'Person B', 'Outer wheel'); ?>
        </div>
        <details class="text-sm mt-5" <?= $hs !== 'placidus' ? 'open' : '' ?>>
            <summary class="cursor-pointer text-gray-600 hover:text-brand-600">House system</summary>
            <div class="mt-3 max-w-md">
                <select name="hs" class="w-full rounded-lg border border-gray-300 px-4 py-3">
                    <?php foreach (AS_W_HOUSE_SYSTEMS as $k => $label): ?>
                    <option value="<?= h($k) ?>" <?= $hs === $k ? 'selected' : '' ?>><?= h($label) ?><?= $k === 'placidus' ? ' (most common)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-500">Used for both charts' houses and the composite's.</p>
            </div>
        </details>
        <button type="submit" class="mt-6 w-full bg-brand-600 text-white py-3 rounded-xl font-semibold hover:bg-brand-700 transition">Compare these charts</button>
        <p class="text-xs text-gray-500 text-center mt-2">No account needed. A free account lets you save pairings and come back to them.</p>
    </form>

    <?php if ($userId): ?>
    <section id="mine" class="mt-12">
        <h2 class="text-xl font-bold text-gray-900 mb-1">My pairings</h2>
        <?php if (!$pairs): ?>
        <p class="text-sm text-gray-600">No saved pairings yet. Compare two charts, then use "Save this pairing" on the reading.</p>
        <?php else: ?>
        <p class="text-sm text-gray-500 mb-4">Each one keeps the two people's birth details and a label; the reading is worked out fresh every time you open it.</p>
        <div class="space-y-3">
            <?php foreach ($pairs as $r):
                $ra = as_syn_row_params($r, 'a');
                $rb = as_syn_row_params($r, 'b');
                $rn = as_syn_names($ra, $rb); ?>
            <div class="bg-white border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <a href="<?= h(as_syn_reading_url($ra, $rb)) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h($r['label']) ?></a>
                    <p class="text-xs text-gray-500"><?= h($rn['a']) ?> (<?= h(as_w_sun_sign($ra)) ?> Sun) and <?= h($rn['b']) ?> (<?= h(as_w_sun_sign($rb)) ?> Sun) &middot; saved <?= h((new DateTimeImmutable($r['created_at']))->format('M j, Y')) ?></p>
                </div>
                <details class="text-sm">
                    <summary class="cursor-pointer text-gray-600 hover:text-brand-600">Rename or delete</summary>
                    <div class="mt-2 flex flex-col gap-2">
                        <form method="POST" action="<?= url('/compatibility.php') ?>" class="flex gap-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="action" value="rename">
                            <label class="sr-only" for="rn<?= (int) $r['id'] ?>">New label</label>
                            <input type="text" id="rn<?= (int) $r['id'] ?>" name="label" maxlength="80" value="<?= h($r['label']) ?>" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm">
                            <button type="submit" class="border border-brand-600 text-brand-700 px-3 py-1.5 rounded-lg hover:bg-brand-50">Rename</button>
                        </form>
                        <form method="POST" action="<?= url('/compatibility.php') ?>" onsubmit="return confirm('Delete this pairing? The saved birth charts are not touched.');">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="text-red-700 hover:text-red-800 underline">Delete pairing</button>
                        </form>
                    </div>
                </details>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-5 text-sm text-gray-700 leading-relaxed">
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-bold text-gray-900 mb-2">Synastry</h2>
            <p>The old art of comparing two charts. Alan Leo and Llewellyn George both taught it the same way: Look at where one person's planets fall against the other's. A Sun touching a Moon, or a Venus touching a Mars, has been read as a sign of a strong bond for well over a century.</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-bold text-gray-900 mb-2">House overlays</h2>
            <p>With birth times, each person's planets can be placed in the other's houses. That shows which part of your life the other person stirs up: home, money, friendships, work, or the partnership itself.</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-bold text-gray-900 mb-2">The composite</h2>
            <p>A third chart made from the halfway points between your two charts, read as the relationship itself. It is a twentieth-century technique, so it is offered as a modern lens beside the traditional comparison.</p>
        </div>
    </section>
    <p class="text-xs text-gray-500 mt-4 text-center">No compatibility score here. Two charts can't be boiled down to a number, so the reading tells you what the contacts say in plain words.</p>
</div>

<script>
(function () {
    var api = <?= json_encode(url('/api/geocode.php')) ?>;
    var saved = <?= json_encode((object) $chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    function $(id) { return document.getElementById(id); }

    function setup(px) {
        var place = $(px + 'place'), list = $(px + 'place-list'), lat = $(px + 'lat'), lon = $(px + 'lon'), tz = $(px + 'tz'),
            info = $(px + 'place-info'), tu = $(px + 'tu'), t = $(px + 't'), pick = $(px + 'pick');
        var timer = null, items = [], active = -1, lastQ = '', ctrl = null;
        var hint = 'Pick the place from the list so we know its time zone.';

        tu.addEventListener('change', function () { t.disabled = tu.checked; if (tu.checked) t.value = ''; });

        if (pick) pick.addEventListener('change', function () {
            var c = saved[pick.value];
            if (!c) return;
            $(px + 'n').value = c.n; $(px + 'd').value = c.d;
            t.value = c.t; tu.checked = !c.t; t.disabled = !c.t;
            place.value = c.place; lat.value = c.lat; lon.value = c.lon; tz.value = c.tz;
            info.textContent = 'Time zone: ' + c.tz;
        });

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
            info.textContent = hint;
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
    }
    setup('');
    setup('b');
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
