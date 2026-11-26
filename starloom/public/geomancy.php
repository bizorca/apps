<?php
/**
 * Geomancy: ask a question and cast a chart. No account and no session needed.
 *
 * The form is a GET, so casting never starts a session. With ?cast=1:
 *   how=random            four Mothers drawn here with random_int (as_gm_cast)
 *   how=sand&c=7,13,...   sixteen counts of marks the visitor made in the
 *                         browser; only odd or even matters (as_gm_from_counts).
 *                         Without JavaScript there are no counts, so it casts at random.
 * Then 303 to geomancy-reading.php with the Mothers in the URL; &new=1 plays
 * the sand-tracing animation once.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geomancy-pages.php';

$method = as_gm_method((string) ($_GET['how'] ?? 'random'));
$house = as_gm_house_param((string) ($_GET['h'] ?? '0'));
$question = as_gm_clean_text((string) ($_GET['q'] ?? ''), AS_GM_QUESTION_MAX);

if (isset($_GET['cast'])) {
    $counts = (string) ($_GET['c'] ?? '');
    $chart = null;
    if ($method === 'sand' && preg_match('/^[1-9]\d{0,2}(,[1-9]\d{0,2}){15}$/', $counts)) {
        $chart = as_gm_from_counts(array_map('intval', explode(',', $counts)));
    }
    if ($chart === null) {
        $chart = as_gm_cast();
        $method = 'random';
    }
    header('Location: ' . as_gm_reading_url($chart['code'], $house, $method, $question, ['new' => 1]), true, 303);
    exit;
}

$houses = as_gm_houses();
$figures = as_gm_figures();

$pageTitle = 'Geomancy';
require AS_ROOT . '/templates/header.php';
echo as_gm_css();
?>
<style>
.gm-tray { position:relative; height:9rem; border-radius:1rem; cursor:crosshair; touch-action:manipulation; user-select:none; -webkit-user-select:none;
  background: radial-gradient(circle at 20% 30%, #f3e3c3 0, transparent 40%), radial-gradient(circle at 80% 70%, #ecd7ae 0, transparent 45%), #f1dfb9;
  box-shadow: inset 0 2px 10px rgba(110,53,20,.18); }
.gm-mark { position:absolute; width:12px; height:12px; margin:-6px 0 0 -6px; border-radius:50%; background:#6e3514; opacity:.8; box-shadow: 0 1px 0 rgba(255,255,255,.5); animation: gm-pop .18s ease-out; }
@keyframes gm-pop { from { transform:scale(.2); opacity:0; } to { transform:none; opacity:.8; } }
@media (prefers-reduced-motion: reduce) { .gm-mark { animation:none; } }
.gm-prog span { display:block; height:6px; border-radius:3px; background:#e5e7eb; }
.gm-prog span.is-done { background:#c26a25; }
.gm-prog span.is-now { background:#e8a56b; }
</style>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Geomancy</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Ask the sand</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Geomancy is the old European art of divining with marks in the earth. Sixteen lines of dots become four figures, the four become sixteen, and the last of them, the Judge, answers your question.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <form method="GET" action="<?= h(url('/geomancy.php')) ?>" id="gm-form" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm">
        <input type="hidden" name="cast" value="1">
        <input type="hidden" name="c" id="gm-counts" value="">

        <div class="mb-6">
            <label for="q" class="block text-sm font-semibold text-gray-900 mb-1">Your question <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="q" name="q" maxlength="<?= AS_GM_QUESTION_MAX ?>" value="<?= h($question) ?>"
                   placeholder="e.g. Will the new job be good for me?"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Geomancy likes clear questions, and yes-or-no questions suit it well. Your question goes into the reading's link, so leave out anything private if you plan to share it.</p>
        </div>

        <div class="mb-6">
            <label for="h" class="block text-sm font-semibold text-gray-900 mb-1">What is it about?</label>
            <select id="h" name="h" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 bg-white focus:ring-2 focus:ring-brand-300">
                <option value="0" <?= $house === 0 ? 'selected' : '' ?>>A general question (read the Judge and Witnesses)</option>
                <?php foreach ($houses as $n => $hs): ?>
                <option value="<?= $n ?>" <?= $house === $n ? 'selected' : '' ?>>House <?= $n ?>: <?= h($hs['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1" id="gm-house-help"><?= $house ? h($houses[$house]['topics'] . ' For example: ' . $houses[$house]['examples']) : 'Pick a house to have the chart judged the traditional way, by whether your first house and the house of the matter connect.' ?></p>
        </div>

        <fieldset class="mb-6">
            <legend class="block text-sm font-semibold text-gray-900 mb-3">How to make the marks</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach (['random' => ['Cast for me', 'Our server draws the four Mothers with a cryptographic random number generator. Quick, and fair.'],
                                'sand' => ['Mark the sand yourself', 'The traditional way: Make sixteen lines of marks by tapping, without counting. Only odd or even matters.']] as $key => [$name, $blurb]): ?>
                <label class="relative flex flex-col cursor-pointer rounded-xl border-2 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300 border-gray-200 hover:border-brand-300">
                    <input type="radio" name="how" value="<?= $key ?>" class="sr-only" <?= $key === $method ? 'checked' : '' ?>>
                    <span class="font-semibold text-gray-900"><?= h($name) ?><?= $key === 'random' ? ' <span class="text-xs font-normal text-gray-500">(default)</span>' : '' ?></span>
                    <span class="text-sm text-gray-600 mt-1"><?= h($blurb) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <noscript><p class="text-xs text-gray-500 mt-2">Marking the sand needs JavaScript, so this browser casts at random.</p></noscript>
        </fieldset>

        <!-- Mark the sand: shown in place of the button once the visitor chooses it and presses Begin -->
        <div id="gm-sand" class="hidden mb-6" aria-live="polite">
            <div class="flex items-baseline justify-between gap-3 mb-2">
                <p class="text-sm font-semibold text-gray-900" id="gm-sand-title">Line 1 of 16</p>
                <p class="text-xs text-gray-500" id="gm-sand-sub">First Mother, head</p>
            </div>
            <div class="gm-prog grid grid-cols-16 gap-1 mb-3" style="grid-template-columns:repeat(16,minmax(0,1fr))" aria-hidden="true">
                <?php for ($i = 0; $i < 16; $i++): ?><span class="<?= ($i % 4 === 3 && $i < 15) ? 'mr-1' : '' ?>"></span><?php endfor; ?>
            </div>
            <div class="gm-tray" id="gm-tray" role="button" tabindex="0" aria-label="Sand. Tap or press the space bar to make a mark."></div>
            <p class="text-sm text-gray-600 mt-2">Hold your question in mind and tap the sand quickly, without counting. When the line feels done, go on to the next.</p>
            <div class="flex flex-wrap gap-3 mt-3">
                <button type="button" id="gm-next" class="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition disabled:opacity-40" disabled>Next line</button>
                <button type="button" id="gm-restart" class="text-sm text-brand-700 hover:text-brand-800 underline">Start over</button>
            </div>
        </div>

        <button type="submit" id="gm-go" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Cast the chart</button>
    </form>

    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Casting is free and needs no account.</strong> Create a free account to save readings with a note and see which Judges keep turning up.</p>
        <p class="mt-2">
            <?php if (isLoggedIn()): ?>
                <a href="<?= h(url('/geomancy-history.php')) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">See your saved readings and patterns &rarr;</a>
            <?php else: ?>
                <a href="<?= h(authUrl('register', url('/geomancy.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
                or <a href="<?= h(authUrl('login', url('/geomancy.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
            <?php endif; ?>
        </p>
    </div>

    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="how-h">
        <h2 id="how-h" class="text-xl font-bold text-gray-900">How a chart is made</h2>
        <ol class="mt-4 space-y-3 text-gray-700 list-decimal pl-5">
            <li><strong>Sixteen lines of marks.</strong> Each line is counted off in pairs. An odd line leaves one point, an even line leaves two.</li>
            <li><strong>Four Mothers.</strong> Every four lines make a figure, read from head to feet: four lines of one or two points.</li>
            <li><strong>Four Daughters.</strong> The Mothers' heads, read across, make the First Daughter; their necks the second, their bodies the third, and their feet the fourth.</li>
            <li><strong>Four Nieces, two Witnesses, and the Judge.</strong> Neighboring figures are added line by line (odd plus odd is even, odd plus even is odd) until one figure is left: the Judge. Because of how the addition works, the Judge always has an even number of points, so only eight of the sixteen figures can ever be Judge.</li>
            <li><strong>Twelve houses.</strong> The Mothers, Daughters, and Nieces fill the twelve houses of the sky. A question belongs to one house, and the chart is judged by whether your first house reaches it.</li>
        </ol>
        <p class="text-sm text-gray-500 mt-4">Following Cornelius Agrippa's <em>Of Geomancy</em> in Robert Turner's 1655 translation. <a href="<?= h(url('/geomancy-figures.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Meet the sixteen figures &rarr;</a></p>
    </section>

    <div class="mt-8 grid grid-cols-4 sm:grid-cols-8 gap-3">
        <?php foreach ($figures as $id => $f): ?>
        <a href="<?= h(as_gm_figure_url($id)) ?>" class="block bg-white border border-gray-200 rounded-xl p-2 text-center hover:border-brand-400 transition">
            <?= as_gm_svg($id, 26) ?>
            <span class="block text-[11px] leading-tight text-gray-700 mt-1"><?= h($f['name']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('gm-form');
    var houses = <?= json_encode(array_map(fn($x) => $x['topics'] . ' For example: ' . $x['examples'], $houses), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var sel = document.getElementById('h'), help = document.getElementById('gm-house-help');
    var generic = 'Pick a house to have the chart judged the traditional way, by whether your first house and the house of the matter connect.';
    sel.addEventListener('change', function () { help.textContent = houses[sel.value] || generic; });

    var sand = document.getElementById('gm-sand'), tray = document.getElementById('gm-tray');
    var next = document.getElementById('gm-next'), go = document.getElementById('gm-go');
    var title = document.getElementById('gm-sand-title'), sub = document.getElementById('gm-sand-sub');
    var bars = Array.prototype.slice.call(document.querySelectorAll('.gm-prog span'));
    var mothers = ['First', 'Second', 'Third', 'Fourth'], parts = ['head', 'neck', 'body', 'feet'];
    var counts = [], marks = 0;

    function method() { var r = form.querySelector('input[name=how]:checked'); return r ? r.value : 'random'; }
    function syncButton() { go.textContent = method() === 'sand' ? 'Begin marking' : 'Cast the chart'; }
    Array.prototype.forEach.call(form.querySelectorAll('input[name=how]'), function (r) { r.addEventListener('change', syncButton); });
    syncButton();

    function showLine() {
        var i = counts.length;
        title.textContent = 'Line ' + (i + 1) + ' of 16';
        sub.textContent = mothers[Math.floor(i / 4)] + ' Mother, ' + parts[i % 4];
        bars.forEach(function (b, j) { b.className = (j < i ? 'is-done' : (j === i ? 'is-now' : '')) + (j % 4 === 3 && j < 15 ? ' mr-1' : ''); });
        tray.innerHTML = '';
        marks = 0;
        next.disabled = true;
        next.textContent = i === 15 ? 'Finish and read the chart' : 'Next line';
    }
    function mark(x, y) {
        var r = tray.getBoundingClientRect();
        if (x === undefined) { x = 12 + Math.random() * (r.width - 24); y = 12 + Math.random() * (r.height - 24); }
        var d = document.createElement('span');
        d.className = 'gm-mark';
        d.style.left = x + 'px'; d.style.top = y + 'px';
        tray.appendChild(d);
        marks++;
        next.disabled = false;
    }
    tray.addEventListener('pointerdown', function (e) {
        var r = tray.getBoundingClientRect();
        mark(e.clientX - r.left, e.clientY - r.top);
        e.preventDefault();
    });
    tray.addEventListener('keydown', function (e) {
        if (e.key === ' ' || e.key === 'Enter') { mark(); e.preventDefault(); }
    });
    next.addEventListener('click', function () {
        if (!marks) return;
        counts.push(marks);
        if (counts.length === 16) {
            document.getElementById('gm-counts').value = counts.join(',');
            next.disabled = true;
            next.textContent = 'Reading the sand...';
            form.submit();
            return;
        }
        showLine();
        tray.focus();
    });
    document.getElementById('gm-restart').addEventListener('click', function () { counts = []; showLine(); tray.focus(); });

    form.addEventListener('submit', function (e) {
        if (method() !== 'sand' || counts.length === 16) return;
        e.preventDefault();
        go.classList.add('hidden');
        sand.classList.remove('hidden');
        counts = [];
        showLine();
        tray.focus();
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
