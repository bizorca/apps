<?php
/**
 * Moon calendar and planetary hours for the page layer: URL parameters, the
 * SVG phase disc, the place picker, the saved home place, the moon journal,
 * and the signed-out claim. The engine is includes/moon.php; see docs/MOON.md.
 *
 * Everything a page shows is computed from its URL, so no page needs an
 * account or a session:
 *
 *   moon.php?y=2026&m=11&tz=America/Chicago          a month
 *   moon-day.php?d=2026-11-24&tz=America/Chicago      a day
 *   planetary-hours.php?d=2026-11-24&lat=41.85&lon=-87.65&tz=America/Chicago&place=Chicago
 *
 * Optional on all three: lat, lon, place (the place only labels; lat/lon
 * drive sunrise and the disc's hemisphere), vc=m (count Uranus, Neptune, and
 * Pluto for void of course). A signed-in person's saved home place fills in
 * a missing zone and place. Saving needs an account; an anonymous save waits
 * in $_SESSION['as_pending_moon'] until auth-return.php calls claimPendingMoon().
 */

require_once AS_ROOT . '/includes/moon.php';
require_once AS_ROOT . '/includes/profiles.php';

const AS_MN_NOTE_MAX = 5000;
const AS_MN_MIN_DATE = '1900-01-01';
const AS_MN_MAX_DATE = '2100-12-31';
const AS_MN_SIGN_GLYPHS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
const AS_MN_PLANET_GLYPHS = ['sun' => '☉', 'moon' => '☽', 'mercury' => '☿', 'venus' => '♀', 'mars' => '♂',
    'jupiter' => '♃', 'saturn' => '♄', 'uranus' => '♅', 'neptune' => '♆', 'pluto' => '♇'];
const AS_MN_FALLBACK_TZ = 'America/Chicago';  // the widget's zone when nothing better is known

/* ─────────────────────────────────────────────────────────── text data ───── */

function as_mn_text(string $which): array
{
    static $cache = [];
    return $cache[$which] ??= require AS_ROOT . '/includes/meanings/mn-' . $which . '.php';
}

/** A glyph rendered as text, never as an emoji. */
function as_mn_glyph(string $g): string
{
    return '<span class="mn-glyph" aria-hidden="true">' . $g . "\u{FE0E}</span>";
}

/* ────────────────────────────────────────────────────────── parameters ───── */

/** A Y-m-d date in the engine's range, or null. */
function as_mn_valid_date(?string $d): ?string
{
    $d = trim((string) $d);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return null;
    return ($d >= AS_MN_MIN_DATE && $d <= AS_MN_MAX_DATE) ? $d : null;
}

function as_mn_valid_coord($v, float $limit): ?float
{
    if ($v === null || $v === '' || !is_numeric($v)) return null;
    $f = (float) $v;
    return (is_finite($f) && abs($f) <= $limit) ? round($f, 4) : null;
}

function as_mn_clean(?string $s, int $max, bool $multiline = false): string
{
    $s = str_replace("\r\n", "\n", (string) $s);
    $s = (string) preg_replace($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $s);
    return mb_substr(trim($s), 0, $max);
}

/**
 * Place and zone from a request, falling back to the signed-in person's home.
 * Returns ['tz' => zone ('' when the URL has none and there is no home),
 *          'lat', 'lon' (float|null), 'place', 'has_loc' (bool), 'vc' (bool, modern void of course),
 *          'from_home' (bool)].
 */
function as_mn_params(array $src, ?array $home = null): array
{
    $tzIn = trim((string) ($src['tz'] ?? ''));
    $tz = $tzIn !== '' ? as_pf_tz($tzIn) : '';
    $lat = as_mn_valid_coord($src['lat'] ?? null, 90.0);
    $lon = as_mn_valid_coord($src['lon'] ?? null, 180.0);
    $place = as_mn_clean((string) ($src['place'] ?? ''), 160);
    $fromHome = false;
    if (($lat === null || $lon === null) && $home) {
        $lat = (float) $home['lat'];
        $lon = (float) $home['lon'];
        $place = (string) $home['place_label'];
        if ($tz === '') $tz = as_pf_tz((string) $home['timezone']);
        $fromHome = true;
    }
    if ($lat === null || $lon === null) { $lat = $lon = null; $place = ''; }
    return ['tz' => $tz, 'lat' => $lat, 'lon' => $lon, 'place' => $place, 'has_loc' => $lat !== null,
        'vc' => ($src['vc'] ?? '') === 'm', 'from_home' => $fromHome];
}

/** Query string carrying the shared params (zone, place, void-of-course choice) plus $extra. */
function as_mn_query(array $p, array $extra = []): string
{
    $q = $extra;
    if ($p['tz'] !== '') $q['tz'] = $p['tz'];
    if ($p['has_loc'] && !$p['from_home']) {
        $q['lat'] = $p['lat'];
        $q['lon'] = $p['lon'];
        if ($p['place'] !== '') $q['place'] = $p['place'];
    }
    if ($p['vc']) $q['vc'] = 'm';
    return http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}

function as_mn_month_url(array $p, int $y, int $m): string
{
    return url('/moon.php') . '?' . as_mn_query($p, ['y' => $y, 'm' => $m]);
}

function as_mn_day_url(array $p, string $ymd): string
{
    return url('/moon-day.php') . '?' . as_mn_query($p, ['d' => $ymd]);
}

function as_mn_hours_url(array $p, ?string $ymd = null): string
{
    return url('/planetary-hours.php') . '?' . as_mn_query($p, $ymd ? ['d' => $ymd] : []);
}

/** The time zone to show, '' means "not known yet" and the page falls back to UTC. */
function as_mn_zone(array $p): string
{
    return $p['tz'] !== '' ? $p['tz'] : 'UTC';
}

/* ───────────────────────────────────────────────────────────── drawing ───── */

/**
 * The Moon's disc as an SVG: dark disc, lit part bounded by the limb and the
 * terminator (an ellipse with semi-axis r * |2k - 1|). Waxing is lit on the
 * right as seen from the northern hemisphere; $south mirrors it.
 */
function as_mn_disc_svg(float $illum, bool $waxing, int $size = 40, bool $south = false, string $label = ''): string
{
    $k = max(0.0, min(1.0, $illum));
    $r = 50.0;
    $c = 50.0;
    $rx = round(abs(2 * $k - 1) * $r, 3);
    $right = $waxing !== $south;  // lit limb on the right?
    $aria = $label !== '' ? $label : (round($k * 100) . '% illuminated');
    $out = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="' . $size . '" height="' . $size . '" role="img" aria-label="' . h($aria) . '" class="mn-disc">'
         . '<circle cx="50" cy="50" r="49" fill="#1f2937" stroke="#9ca3af" stroke-width="1"/>';
    if ($k >= 0.995) {
        $out .= '<circle cx="50" cy="50" r="49" fill="#f8f1dc"/>';
    } elseif ($k > 0.005) {
        // Limb: half circle on the lit side, top to bottom. Terminator: bottom back to top,
        // bulging toward the lit side for a crescent and away from it for a gibbous Moon.
        $limbSweep = $right ? 1 : 0;
        $termSweep = ($k < 0.5) === $right ? 0 : 1;
        $out .= '<path d="M' . $c . ' ' . ($c - $r) . ' A' . $r . ' ' . $r . ' 0 0 ' . $limbSweep . ' ' . $c . ' ' . ($c + $r)
              . ' A' . $rx . ' ' . $r . ' 0 0 ' . $termSweep . ' ' . $c . ' ' . ($c - $r) . ' Z" fill="#f8f1dc"/>';
    }
    return $out . '</svg>';
}

/** Styles shared by the moon pages. Print once per page. */
function as_mn_css(): string
{
    return <<<'CSS'
<style>
.mn-glyph { font-family: "Noto Sans Symbols 2", "Segoe UI Symbol", "Apple Symbols", "DejaVu Sans", serif; line-height: 1; }
.mn-disc { display:inline-block; flex-shrink:0; }
.mn-now { background:#fdf6f0; box-shadow: inset 4px 0 0 #c26a25; }
</style>
CSS;
}

/** "Moon in Taurus" text for a sign index, with glyph. */
function as_mn_sign_html(int $i): string
{
    return as_mn_glyph(AS_MN_SIGN_GLYPHS[$i]) . ' ' . h(AS_SIGNS[$i]);
}

function as_mn_planet_html(string $p): string
{
    return as_mn_glyph(AS_MN_PLANET_GLYPHS[$p]) . ' ' . h(AS_MN_PLANET_NAMES[$p]);
}

/**
 * The place picker: a GET form with city type-ahead (api/geocode.php) and an
 * optional "Use my location" button (browser geolocation, rounded to two
 * decimals, zone from the browser). $hidden carries other params (d, y, m).
 */
function as_mn_place_form(string $action, array $hidden, array $p, string $button = 'Show'): string
{
    $id = 'mnp' . substr(md5($action . json_encode($hidden)), 0, 6);
    ob_start(); ?>
<form method="GET" action="<?= h($action) ?>" id="<?= $id ?>" class="space-y-3" autocomplete="off">
    <?php foreach ($hidden as $k => $v): if ($v === null || $v === '') continue; ?>
    <input type="hidden" name="<?= h((string) $k) ?>" value="<?= h((string) $v) ?>">
    <?php endforeach; ?>
    <?php if ($p['vc']): ?><input type="hidden" name="vc" value="m"><?php endif; ?>
    <div class="relative">
        <label for="<?= $id ?>-place" class="block text-sm font-medium text-gray-700 mb-1">City or town</label>
        <input type="text" name="place" id="<?= $id ?>-place" maxlength="160" value="<?= h($p['from_home'] ? '' : $p['place']) ?>" placeholder="Start typing, e.g. Portland"
               role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?= $id ?>-list"
               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
        <input type="hidden" name="lat" value="">
        <input type="hidden" name="lon" value="">
        <input type="hidden" name="tz" value="<?= h($p['tz']) ?>">
        <ul id="<?= $id ?>-list" role="listbox" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto"></ul>
        <p class="mn-info mt-1 text-xs text-gray-500">Pick a place from the list.</p>
    </div>
    <div class="flex flex-wrap gap-3 items-center">
        <button type="submit" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition"><?= h($button) ?></button>
        <button type="button" class="mn-geo text-sm text-brand-700 hover:text-brand-800 font-medium underline">Use my location</button>
    </div>
    <p class="text-xs text-gray-500">"Use my location" asks your browser once and puts the position, rounded to about a kilometer, in the page's link. Nothing is stored unless you save it as your home place.</p>
</form>
<script>
(function () {
    var f = document.getElementById(<?= json_encode($id) ?>);
    var place = f.querySelector('[name=place]'), lat = f.querySelector('[name=lat]'), lon = f.querySelector('[name=lon]'),
        tz = f.querySelector('[name=tz]'), list = f.querySelector('ul'), info = f.querySelector('.mn-info'), geo = f.querySelector('.mn-geo');
    var api = <?= json_encode(url('/api/geocode.php')) ?>, timer = null, items = [], active = -1, lastQ = '';
    try { if (!tz.value) tz.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
    function close() { list.classList.add('hidden'); place.setAttribute('aria-expanded', 'false'); active = -1; }
    function choose(r) { place.value = r.label; lat.value = r.lat; lon.value = r.lon; tz.value = r.timezone; info.textContent = r.timezone + ' (' + r.lat.toFixed(2) + ', ' + r.lon.toFixed(2) + ')'; close(); }
    function render() {
        list.innerHTML = '';
        if (!items.length) { close(); return; }
        items.forEach(function (r, i) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.className = 'px-4 py-2 cursor-pointer text-sm ' + (i === active ? 'bg-brand-50 text-brand-800' : 'text-gray-800 hover:bg-gray-50');
            li.textContent = r.label;
            li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(r); });
            list.appendChild(li);
        });
        list.classList.remove('hidden'); place.setAttribute('aria-expanded', 'true');
    }
    place.addEventListener('input', function () {
        lat.value = ''; lon.value = '';
        var q = place.value.trim(); clearTimeout(timer);
        if (q.length < 2) { items = []; close(); return; }
        timer = setTimeout(function () {
            lastQ = q;
            fetch(api + '?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) {
                if (q !== lastQ) return;
                items = d.results || []; active = -1;
                info.textContent = d.error ? d.error : (items.length ? 'Pick a place from the list.' : 'No places found. Try the nearest larger town.');
                render();
            }).catch(function () {});
        }, 280);
    });
    place.addEventListener('keydown', function (e) {
        if (list.classList.contains('hidden') || !items.length) return;
        if (e.key === 'ArrowDown') { active = (active + 1) % items.length; render(); e.preventDefault(); }
        else if (e.key === 'ArrowUp') { active = (active - 1 + items.length) % items.length; render(); e.preventDefault(); }
        else if (e.key === 'Enter') { if (active < 0) active = 0; choose(items[active]); e.preventDefault(); }
        else if (e.key === 'Escape') { close(); }
    });
    place.addEventListener('blur', function () { setTimeout(close, 150); });
    f.addEventListener('submit', function (e) { if (!lat.value || !lon.value) { e.preventDefault(); info.textContent = 'Pick a place from the list, or use your location.'; } });
    if (!navigator.geolocation) { geo.style.display = 'none'; }
    geo.addEventListener('click', function () {
        info.textContent = 'Asking your browser for your position...';
        navigator.geolocation.getCurrentPosition(function (pos) {
            lat.value = pos.coords.latitude.toFixed(2); lon.value = pos.coords.longitude.toFixed(2);
            try { tz.value = Intl.DateTimeFormat().resolvedOptions().timeZone || tz.value; } catch (e) {}
            place.value = 'My location (' + lat.value + ', ' + lon.value + ')';
            f.submit();
        }, function () { info.textContent = 'Your browser did not share a position. Type a city instead.'; }, { timeout: 10000, maximumAge: 600000 });
    });
})();
</script>
<?php
    return (string) ob_get_clean();
}

/* ──────────────────────────────────────────────────────── home place ───── */

/** The signed-in person's saved home place, or null (also null if the table is missing). */
function as_mn_home(?int $userId): ?array
{
    if (!$userId) return null;
    try {
        $st = getDB()->prepare('SELECT * FROM as_moon_home WHERE user_id = ?');
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

function as_mn_home_save(int $userId, string $place, float $lat, float $lon, string $tz): void
{
    getDB()->prepare('INSERT INTO as_moon_home (user_id, place_label, lat, lon, timezone) VALUES (?, ?, ?, ?, ?) AS new
        ON DUPLICATE KEY UPDATE place_label = new.place_label, lat = new.lat, lon = new.lon, timezone = new.timezone')
        ->execute([$userId, mb_substr($place, 0, 160), $lat, $lon, as_pf_tz($tz)]);
    getDB()->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
}

function as_mn_home_clear(int $userId): void
{
    getDB()->prepare('DELETE FROM as_moon_home WHERE user_id = ?')->execute([$userId]);
}

/* ─────────────────────────────────────────────────────────── journal ───── */

function as_mn_journal_get(int $userId, string $ymd): ?array
{
    $st = getDB()->prepare('SELECT * FROM as_moon_journal WHERE user_id = ? AND entry_date = ?');
    $st->execute([$userId, $ymd]);
    return $st->fetch() ?: null;
}

/**
 * Save (or replace) the entry for a local date. The Moon at local noon in
 * $tz is stored with it. $mood is 1-5 or null. Returns the row id.
 */
function as_mn_journal_save(int $userId, string $ymd, string $tz, ?int $mood, string $note): int
{
    $tz = as_pf_tz($tz);
    $moon = as_mn_day($ymd, $tz);
    $mood = ($mood !== null && $mood >= 1 && $mood <= 5) ? $mood : null;
    $db = getDB();
    $db->prepare('INSERT INTO as_moon_journal (user_id, entry_date, timezone, mood, note, phase, moon_sign, illumination)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?) AS new
        ON DUPLICATE KEY UPDATE timezone = new.timezone, mood = new.mood, note = new.note, phase = new.phase,
            moon_sign = new.moon_sign, illumination = new.illumination')
        ->execute([$userId, $ymd, $tz, $mood, $note !== '' ? $note : null, $moon['phase'], $moon['sign'],
            (int) round($moon['illumination'] * 100)]);
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    $row = as_mn_journal_get($userId, $ymd);
    return (int) $row['id'];
}

function as_mn_journal_delete(int $userId, int $id): bool
{
    $st = getDB()->prepare('DELETE FROM as_moon_journal WHERE id = ? AND user_id = ?');
    $st->execute([$id, $userId]);
    return $st->rowCount() > 0;
}

function as_mn_journal_list(int $userId, int $limit = 200): array
{
    $st = getDB()->prepare('SELECT * FROM as_moon_journal WHERE user_id = ? ORDER BY entry_date DESC LIMIT ' . max(1, min(1000, $limit)));
    $st->execute([$userId]);
    return $st->fetchAll();
}

/**
 * Entry counts and average mood grouped by phase (all eight, in cycle order),
 * by sign, and waxing against waning.
 */
function as_mn_journal_trends(int $userId): array
{
    $db = getDB();
    $st = $db->prepare('SELECT phase, COUNT(*) n, AVG(mood) avg_mood, COUNT(mood) n_mood FROM as_moon_journal WHERE user_id = ? GROUP BY phase');
    $st->execute([$userId]);
    $phase = array_fill_keys(AS_MN_PHASE_KEYS, ['n' => 0, 'avg' => null, 'n_mood' => 0]);
    foreach ($st->fetchAll() as $r) {
        if (isset($phase[$r['phase']])) $phase[$r['phase']] = ['n' => (int) $r['n'], 'avg' => $r['avg_mood'] === null ? null : (float) $r['avg_mood'], 'n_mood' => (int) $r['n_mood']];
    }
    $st = $db->prepare('SELECT moon_sign, COUNT(*) n, AVG(mood) avg_mood, COUNT(mood) n_mood FROM as_moon_journal WHERE user_id = ? GROUP BY moon_sign');
    $st->execute([$userId]);
    $sign = array_fill(0, 12, ['n' => 0, 'avg' => null, 'n_mood' => 0]);
    foreach ($st->fetchAll() as $r) {
        $sign[(int) $r['moon_sign']] = ['n' => (int) $r['n'], 'avg' => $r['avg_mood'] === null ? null : (float) $r['avg_mood'], 'n_mood' => (int) $r['n_mood']];
    }
    $half = ['waxing' => ['n' => 0, 'sum' => 0.0, 'n_mood' => 0], 'waning' => ['n' => 0, 'sum' => 0.0, 'n_mood' => 0]];
    foreach ($phase as $k => $v) {
        if ($k === 'new' || $k === 'full') continue;
        $hk = str_starts_with($k, 'waxing') || $k === 'first_quarter' ? 'waxing' : 'waning';
        $half[$hk]['n'] += $v['n'];
        $half[$hk]['n_mood'] += $v['n_mood'];
        if ($v['avg'] !== null) $half[$hk]['sum'] += $v['avg'] * $v['n_mood'];
    }
    foreach ($half as $k => $v) $half[$k]['avg'] = $v['n_mood'] ? $v['sum'] / $v['n_mood'] : null;
    return ['phase' => $phase, 'sign' => $sign, 'half' => $half];
}

/**
 * Save what an anonymous visitor asked to keep before signing in: a journal
 * entry or a home place. Returns 'journal', 'home', or null if nothing was pending.
 */
function claimPendingMoon(int $userId): ?string
{
    $p = $_SESSION['as_pending_moon'] ?? null;
    unset($_SESSION['as_pending_moon']);
    if (!is_array($p)) return null;
    if (($p['kind'] ?? '') === 'journal') {
        $d = as_mn_valid_date((string) ($p['d'] ?? ''));
        if ($d === null) return null;
        $mood = isset($p['mood']) && $p['mood'] !== null ? (int) $p['mood'] : null;
        as_mn_journal_save($userId, $d, (string) ($p['tz'] ?? 'UTC'), $mood, as_mn_clean((string) ($p['note'] ?? ''), AS_MN_NOTE_MAX, true));
        return 'journal';
    }
    if (($p['kind'] ?? '') === 'home') {
        $lat = as_mn_valid_coord($p['lat'] ?? null, 90.0);
        $lon = as_mn_valid_coord($p['lon'] ?? null, 180.0);
        if ($lat === null || $lon === null) return null;
        as_mn_home_save($userId, as_mn_clean((string) ($p['place'] ?? ''), 160), $lat, $lon, (string) ($p['tz'] ?? 'UTC'));
        return 'home';
    }
    return null;
}

/* ───────────────────────────────────────────────────── page snippets ───── */

/** "conjunction with the Sun", "square to Saturn". */
function as_mn_aspect_phrase(array $last): string
{
    $pl = AS_MN_PLANET_NAMES[$last['planet']];
    if ($last['planet'] === 'sun') $pl = 'the Sun';
    return $last['aspect'] . ($last['aspect'] === 'conjunction' ? ' with ' : ' to ') . $pl;
}

/** "in 3 days" style phrase for the gap from $nowJd to $jd. */
function as_mn_until(float $jd, float $nowJd): string
{
    $min = (int) round(($jd - $nowJd) * 1440);
    if ($min < 60) return 'in ' . max(1, $min) . ' min';
    if ($min < 48 * 60) { $hr = (int) round($min / 60); return 'in ' . $hr . ' hour' . ($hr === 1 ? '' : 's'); }
    $dd = (int) round($min / 1440);
    return 'in ' . $dd . ' days';
}

/** Short zone note, e.g. "Times in America/Chicago (CST)". */
function as_mn_zone_note(string $tz, ?float $jd = null): string
{
    $ts = $jd === null ? time() : as_mn_ts($jd);
    $abbr = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone($tz))->format('T');
    return 'Times in ' . $tz . (preg_match('/^[A-Z]{2,5}$/', $abbr) ? ' (' . $abbr . ')' : ' (UTC' . $abbr . ')');
}
