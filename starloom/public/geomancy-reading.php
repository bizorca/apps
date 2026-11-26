<?php
/**
 * One geomancy reading.
 *
 *   ?m=DA3F&h=7&how=random&q=...   a chart, rendered from the URL (no session, no account)
 *                                  &new=1 plays the sand-tracing animation (geomancy.php adds it)
 *   ?id=123                        a saved reading (signed in, owner only)
 *
 * POST saves a reading. Signed in: saved now. Signed out: held in the session
 * as as_pending_geomancy and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/geomancy-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mothers = as_gm_decode((string) ($_POST['m'] ?? ''));
    $house = as_gm_house_param((string) ($_POST['h'] ?? '0'));
    $method = as_gm_method((string) ($_POST['how'] ?? ''));
    $question = as_gm_clean_text((string) ($_POST['q'] ?? ''), AS_GM_QUESTION_MAX);
    $note = as_gm_clean_text((string) ($_POST['note'] ?? ''), AS_GM_NOTE_MAX, true);
    $chart = $mothers !== null ? as_gm_chart($mothers) : null;

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($chart ? as_gm_reading_url($chart['code'], $house, $method, $question) : url('/geomancy.php')), true, 303);
        exit;
    }
    if ($chart === null) {
        setFlash('error', 'That reading could not be saved because its figures are not valid.');
        header('Location: ' . url('/geomancy.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_gm_save($userId, $chart, $house, $method, $question, $note);
        setFlash('success', 'Reading saved. You can find it any time in your geomancy history.');
        header('Location: ' . url('/geomancy-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    // Not signed in: hold it until auth-return.php claims it.
    tl_session(true);
    $_SESSION['as_pending_geomancy'] = ['m' => $chart['code'], 'h' => (string) $house, 'how' => $method, 'q' => $question, 'note' => $note];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_gm_reading_url($chart['code'], $house, $method, $question)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_gm_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Reading not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Reading not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/geomancy-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your geomancy history &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $mothers = as_gm_decode((string) $saved['mothers']);
    $house = as_gm_house_param((int) $saved['house']);
    $method = as_gm_method((string) $saved['method']);
    $question = (string) $saved['question'];
} else {
    $mothers = as_gm_decode((string) ($_GET['m'] ?? ''));
    $house = as_gm_house_param((string) ($_GET['h'] ?? '0'));
    $method = as_gm_method((string) ($_GET['how'] ?? 'random'));
    $question = as_gm_clean_text((string) ($_GET['q'] ?? ''), AS_GM_QUESTION_MAX);
}

if ($mothers === null) {
    http_response_code(400);
    $pageTitle = 'Reading not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A reading is four Mothers, written as four characters from 0-9 and A-F.</p>'
       . '<a href="' . h(url('/geomancy.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a new chart</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$chart = as_gm_chart($mothers);
$jd = as_gm_judgment($chart, $house);
$houses = as_gm_houses();
$J = as_gm_figure($chart['judge']);
$RW = as_gm_figure($chart['right_witness']);
$LW = as_gm_figure($chart['left_witness']);
$REC = as_gm_figure($chart['reconciler']);
$animate = !$saved && isset($_GET['new']);
$shareUrl = APP_URL . as_gm_reading_url($chart['code'], $house, $method, $question);
$sand = as_gm_sand_counts($chart['code']);
$posName = fn(string $p) => AS_GM_POSITIONS[$p];
$fname = fn(int $id) => as_gm_figure($id)['name'];
$outcomeTone = [
    'yes' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'favorable' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
    'yes_but' => 'bg-amber-50 border-amber-200 text-amber-900', 'no_but' => 'bg-amber-50 border-amber-200 text-amber-900', 'mixed' => 'bg-amber-50 border-amber-200 text-amber-900',
    'no' => 'bg-rose-50 border-rose-200 text-rose-900', 'unfavorable' => 'bg-rose-50 border-rose-200 text-rose-900',
][$jd['outcome']];

$pageTitle = $saved ? 'Saved geomancy reading' : 'Your geomancy reading';
require AS_ROOT . '/templates/header.php';
echo as_gm_css();
?>
<style>
.gm-line { display:flex; align-items:center; gap:.6rem; min-height:18px; }
.gm-line i { display:inline-block; width:9px; height:9px; border-radius:50%; background:#8a6b2d; margin-right:5px; transition: opacity .35s ease, transform .35s ease; }
.gm-line i.gm-keep { background:#6e3514; }
html.gm-struck .gm-line i.gm-drop, .gm-sand-done .gm-line i.gm-drop { opacity:.18; transform:scale(.7); }
.gm-sand-box { background:#f6ead0; border-radius:1rem; box-shadow: inset 0 2px 8px rgba(110,53,20,.15); }
html.gm-anim .gm-line { opacity:0; transform:translateX(-6px); transition: opacity .25s ease, transform .25s ease; }
html.gm-anim .gm-line.is-in { opacity:1; transform:none; }
html.gm-anim .gm-group-fig { opacity:0; transition: opacity .4s ease; }
html.gm-anim.gm-struck .gm-group-fig { opacity:1; }
html.gm-anim .gm-shield .gm-cell { opacity:0; transition: opacity .5s ease; }
html.gm-anim .gm-shield .gm-cell.is-in { opacity:1; }
html.gm-anim .gm-after { display:none; }
html:not(.gm-anim) .gm-anim-only { display:none; }
@media (prefers-reduced-motion: reduce) { .gm-line, .gm-line i, .gm-group-fig, .gm-shield .gm-cell { transition:none !important; } }
</style>
<?php if ($animate): ?>
<script>
// Trace the sand once, unless the visitor prefers reduced motion. Runs before the page renders so nothing flashes.
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce) document.documentElement.classList.add('gm-anim');
})();
</script>
<?php endif; ?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            Geomancy &middot; <?= $house ? 'House ' . $house . ', ' . h(strtolower($houses[$house]['label'])) : 'General question' ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2"><?= h(as_gm_method_name($method)) ?> &middot; <span class="italic">For reflection, not prediction.</span></p>
    </div>

    <!-- The sixteen lines (the animation plays them; afterwards they fold away) -->
    <details id="gm-sand" class="max-w-3xl mx-auto mb-6 bg-white border border-gray-200 rounded-2xl p-4 sm:p-5" <?= $animate ? 'open' : '' ?>>
        <summary class="cursor-pointer text-sm font-semibold text-gray-900 flex items-center justify-between gap-3">
            <span>The sixteen lines in the sand</span>
            <button type="button" id="gm-skip" class="gm-anim-only text-sm text-brand-700 hover:text-brand-800 font-medium underline">Show all at once</button>
        </summary>
        <div class="gm-sand-box p-3 sm:p-4 mt-3 grid sm:grid-cols-2 gap-4">
            <?php for ($m = 0; $m < 4; $m++): $mid = $chart['mothers'][$m + 1]; ?>
            <div class="flex items-center gap-3">
                <div class="flex-1 min-w-0 space-y-1.5">
                    <?php for ($l = 0; $l < 4; $l++): $cnt = $sand[$m * 4 + $l]; $keep = $cnt % 2 ? 1 : 2; ?>
                    <div class="gm-line" data-i="<?= $m * 4 + $l ?>">
                        <span class="flex flex-wrap items-center"><?php for ($d = 0; $d < $cnt; $d++): ?><i class="<?= $d >= $cnt - $keep ? 'gm-keep' : 'gm-drop' ?>"></i><?php endfor; ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
                <div class="gm-group-fig text-center flex-shrink-0 w-16">
                    <?= as_gm_svg($mid, 24) ?>
                    <span class="block text-[11px] text-gray-600 leading-tight mt-1"><?= h($posName('M' . ($m + 1))) ?></span>
                </div>
            </div>
            <?php endfor; ?>
        </div>
        <p class="text-xs text-gray-500 mt-3"><?= $method === 'sand'
            ? 'You made these lines yourself; only whether each was odd or even was kept, so the marks drawn here are a stand-in with the same odd and even pattern.'
            : 'Each line is struck off in pairs: an odd line leaves one point, an even line two. Every four lines make one Mother, head to feet.' ?></p>
    </details>

    <!-- Shield chart -->
    <section class="mb-8" aria-labelledby="shield-h">
        <h2 id="shield-h" class="sr-only">Shield chart</h2>
        <div class="max-w-3xl mx-auto overflow-x-auto">
            <div class="min-w-[560px]"><?= as_gm_shield_svg($chart) ?></div>
        </div>
        <p class="text-xs text-gray-500 text-center mt-2">Written from right to left, as the figures were drawn: Mothers, then Daughters, Nieces, Witnesses, and the Judge in the point. Tap a figure to read about it.</p>
    </section>

    <div class="gm-after">

    <!-- Verdict -->
    <section class="max-w-3xl mx-auto mb-8 border rounded-2xl p-5 sm:p-7 <?= $outcomeTone ?>" aria-labelledby="verdict-h">
        <p class="text-xs font-semibold uppercase tracking-widest opacity-80">The answer</p>
        <h2 id="verdict-h" class="text-2xl sm:text-3xl font-bold mt-1"><?= h($jd['headline']) ?></h2>
        <p class="mt-2 leading-relaxed"><?= h($jd['summary']) ?></p>
        <?php foreach ($jd['warnings'] as $w): ?>
            <p class="mt-3 text-sm bg-white/70 rounded-lg px-3 py-2"><?= h($w) ?></p>
        <?php endforeach; ?>
    </section>

    <!-- Judge, Witnesses, Reconciler -->
    <section class="max-w-3xl mx-auto mb-8 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="judge-h">
        <div class="flex flex-col sm:flex-row gap-6 items-center sm:items-start">
            <a href="<?= h(as_gm_figure_url($chart['judge'])) ?>" class="flex-shrink-0"><?= as_gm_svg($chart['judge'], 64, '', '#a3541b') ?></a>
            <div class="min-w-0 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">The Judge</p>
                <h2 id="judge-h" class="text-2xl font-bold text-gray-900 mt-1"><?= h($J['name']) ?> <span class="text-gray-500 font-normal text-lg"><?= h($J['english']) ?></span></h2>
                <p class="mt-1"><?= as_gm_nature_badge($J['nature']) ?> <span class="text-xs text-gray-500 ml-1"><?= h($J['planet']) ?> &middot; <?= h($J['sign']) ?> &middot; <?= h($J['element']) ?> &middot; <?= (int) $J['points'] ?> points</span></p>
                <p class="text-gray-800 leading-relaxed mt-3"><?= h($J['judge']) ?></p>
                <p class="text-gray-600 leading-relaxed mt-2 text-sm"><?= h($J['summary']) ?></p>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3 mt-6">
            <?php foreach ([['Right Witness', $RW, $chart['right_witness'], 'Your side, and the past'], ['Left Witness', $LW, $chart['left_witness'], 'The other side, and the future']] as [$lab, $f, $fid, $role]): ?>
            <a href="<?= h(as_gm_figure_url($fid)) ?>" class="flex items-center gap-3 bg-gray-50 rounded-xl p-3 hover:bg-brand-50 transition">
                <?= as_gm_svg($fid, 28) ?>
                <span class="min-w-0">
                    <span class="block text-xs text-gray-500"><?= $lab ?> &middot; <?= $role ?></span>
                    <span class="block font-semibold text-gray-900"><?= h($f['name']) ?> <span class="font-normal text-gray-500 text-sm"><?= h($f['english']) ?></span></span>
                    <?= as_gm_nature_badge($f['nature']) ?>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
        <p class="text-gray-700 leading-relaxed mt-4"><?= h($jd['witnesses']) ?></p>
        <div class="mt-5 pt-5 border-t border-gray-100 flex items-start gap-3">
            <a href="<?= h(as_gm_figure_url($chart['reconciler'])) ?>" class="flex-shrink-0"><?= as_gm_svg($chart['reconciler'], 28) ?></a>
            <div>
                <p class="text-sm font-semibold text-gray-900">The Reconciler <?= $jd['reconciler']['used'] ? '<span class="text-xs font-medium text-brand-700 bg-brand-50 border border-brand-100 rounded-full px-2 py-0.5 ml-1">tips the balance here</span>' : '' ?></p>
                <p class="text-sm text-gray-700 leading-relaxed mt-1"><?= h($jd['reconciler']['text']) ?></p>
            </div>
        </div>
    </section>

    <?php if ($house >= 2): $perf = $jd['perfection']; $QF = as_gm_figure($chart['houses'][$house]); $AF = as_gm_figure($chart['houses'][1]); ?>
    <!-- Perfection -->
    <section class="max-w-3xl mx-auto mb-8 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="perf-h">
        <h2 id="perf-h" class="text-xl font-bold text-gray-900">Does it come about?</h2>
        <p class="text-sm text-gray-600 mt-1">Your first house holds <strong><?= h($AF['name']) ?></strong>, the figure for you. House <?= $house ?> (<?= h(strtolower($houses[$house]['label'])) ?>) holds <strong><?= h($QF['name']) ?></strong>, the figure for the matter. The old rule: The matter comes about only if the two figures connect.</p>
        <div class="mt-4 space-y-3">
            <?php foreach ($jd['perfection_text'] as $t): ?>
            <div class="rounded-xl border-l-4 <?= $perf['perfects'] ? 'border-emerald-500 bg-emerald-50' : 'border-gray-300 bg-gray-50' ?> px-4 py-3 text-gray-800"><?= h($t) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 mt-5 text-sm">
            <div class="bg-brand-50 rounded-xl p-4">
                <p class="font-semibold text-gray-900">You: <?= h($AF['name']) ?> in house 1</p>
                <p class="text-gray-700 mt-1"><?= h($AF['houses'][1]) ?></p>
                <p class="text-xs text-gray-500 mt-2"><?= $jd['passing']['querent'] ? 'Also appears in house ' . implode(', ', $jd['passing']['querent']) . '. Where your figure travels, your interests reach.' : 'Appears nowhere else in the chart.' ?></p>
            </div>
            <div class="bg-amber-50 rounded-xl p-4">
                <p class="font-semibold text-gray-900">The matter: <?= h($QF['name']) ?> in house <?= $house ?></p>
                <p class="text-gray-700 mt-1"><?= h($QF['houses'][$house]) ?></p>
                <p class="text-xs text-gray-500 mt-2"><?= $jd['passing']['quesited'] ? 'Also appears in house ' . implode(', ', $jd['passing']['quesited']) . '. Agrippa: When the figure of the matter repeats elsewhere, that house joins the judgment.' : 'Appears nowhere else in the chart.' ?></p>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- House chart -->
    <section class="mb-8" aria-labelledby="houses-h">
        <div class="max-w-5xl mx-auto bg-white border border-gray-200 rounded-2xl p-5 sm:p-8">
            <h2 id="houses-h" class="text-xl font-bold text-gray-900">The house chart</h2>
            <p class="text-sm text-gray-600 mt-1">The Mothers fill houses 1 to 4, the Daughters 5 to 8, and the Nieces 9 to 12. House 1 is on the left and the count runs counterclockwise.<?= $house >= 2 ? ' Your first house and house ' . $house . ' are tinted.' : '' ?></p>
            <div class="grid lg:grid-cols-[minmax(0,360px)_1fr] gap-6 mt-5 items-start">
                <div class="max-w-[360px] mx-auto w-full"><?= as_gm_house_svg($chart, $house) ?></div>
                <ol class="space-y-2 text-sm">
                    <?php foreach ($chart['houses'] as $hn => $fid): $f = as_gm_figure($fid); $hot = $hn === 1 || $hn === $house; ?>
                    <li class="flex gap-3 rounded-lg px-2 py-1.5 <?= $hn === 1 ? 'bg-brand-50' : ($hn === $house ? 'bg-amber-50' : '') ?>">
                        <span class="w-6 text-right text-gray-500 flex-shrink-0 pt-0.5"><?= $hn ?></span>
                        <span class="flex-shrink-0 pt-0.5"><?= as_gm_svg($fid, 12) ?></span>
                        <span class="min-w-0">
                            <a href="<?= h(as_gm_figure_url($fid)) ?>" class="font-semibold text-gray-900 hover:text-brand-700"><?= h($f['name']) ?></a>
                            <span class="text-gray-500">&middot; <?= h($houses[$hn]['label']) ?></span>
                            <?php if ($hot || $house === 0): ?><span class="block text-gray-700"><?= h($f['houses'][$hn]) ?></span><?php endif; ?>
                        </span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php if ($house !== 0): ?>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium">What every figure says in its house</summary>
                <ul class="mt-3 space-y-1.5 text-gray-700">
                    <?php foreach ($chart['houses'] as $hn => $fid): ?>
                    <li><strong><?= $hn ?>. <?= h($fname($fid)) ?>:</strong> <?= h(as_gm_figure($fid)['houses'][$hn]) ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
        </div>
    </section>

    <!-- Company and the Way of the Point -->
    <section class="max-w-3xl mx-auto mb-8 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" aria-labelledby="company-h">
        <h2 id="company-h" class="text-xl font-bold text-gray-900">Company and the Way of the Point</h2>
        <p class="text-sm text-gray-600 mt-1">Houses are read in pairs (1 with 2, 3 with 4, and so on), and the figures that share a pair keep each other company.</p>
        <ul class="mt-3 space-y-3">
            <?php foreach ($jd['company'] as $co): [$p1, $p2] = $co['pair']; ?>
            <li class="flex gap-3 items-start">
                <span class="flex-shrink-0 flex gap-1 pt-0.5"><?= as_gm_svg($chart['houses'][$p1], 16) ?><?= as_gm_svg($chart['houses'][$p2], 16) ?></span>
                <span class="text-gray-800"><span class="text-xs text-gray-500 block">Houses <?= $p1 ?> and <?= $p2 ?></span><?= h($co['text']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <div class="mt-5 pt-5 border-t border-gray-100">
            <p class="text-sm font-semibold text-gray-900">The Way of the Point</p>
            <p class="text-sm text-gray-700 leading-relaxed mt-1"><?= h($jd['way_text']) ?></p>
            <?php if ($jd['way']): ?>
            <ul class="text-xs text-gray-500 mt-2 space-y-1">
                <?php foreach ($jd['way'] as $path): ?>
                <li><?= h(implode(' → ', array_map(fn($p) => $posName($p) . ' (' . $fname($chart['pos'][$p]) . ')', $path))) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </section>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/geomancy-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your note</label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_GM_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What happened next?"><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/geomancy-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">All saved readings and patterns &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/geomancy-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this reading</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= h(url('/geomancy-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="m" value="<?= h($chart['code']) ?>">
            <input type="hidden" name="h" value="<?= (int) $house ?>">
            <input type="hidden" name="how" value="<?= h($method) ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this reading</h2>
            <p class="text-sm text-gray-600 mt-1">Casting is free and needs no account. Create a free account to save readings and see your patterns over time.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">A note for later <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="<?= AS_GM_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What's going on in your life right now?"></textarea>
            <div class="flex flex-col sm:flex-row gap-3 mt-4">
                <?php if (isLoggedIn()): ?>
                    <button type="submit" class="bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save this reading</button>
                <?php else: ?>
                    <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Create a free account and save</button>
                    <button type="submit" name="then" value="login" class="bg-white border border-brand-300 text-brand-700 px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Sign in and save</button>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>

        <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-gray-900 mb-2">Link to this reading</h2>
            <p class="text-sm text-gray-600 mb-3">The four Mothers are in the link itself, and they decide every other figure, so you can bookmark it or send it to someone<?= $question !== '' ? ' (your question is in it too)' : '' ?>.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="gm-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="gm-copy" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/geomancy.php') . '?' . http_build_query(['how' => $method, 'h' => $house])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Cast again</a>
            <a href="<?= h(url('/geomancy-figures.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">The sixteen figures</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/geomancy-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your geomancy history</a><?php endif; ?>
        </div>
    </div>
    </div><!-- .gm-after -->
</div>

<script>
(function () {
    var root = document.documentElement;
    var lines = Array.prototype.slice.call(document.querySelectorAll('#gm-sand .gm-line'));
    var tiers = [1, 2, 3, 4].map(function (t) { return Array.prototype.slice.call(document.querySelectorAll('.gm-shield .gm-cell[data-tier="' + t + '"]')); });
    var skip = document.getElementById('gm-skip');
    var details = document.getElementById('gm-sand');
    var timers = [];
    function at(ms, fn) { timers.push(setTimeout(fn, ms)); }
    function finish() {
        timers.forEach(clearTimeout);
        lines.forEach(function (l) { l.classList.add('is-in'); });
        tiers.forEach(function (t) { t.forEach(function (c) { c.classList.add('is-in'); }); });
        if (skip) skip.style.display = 'none';
        details.classList.add('gm-sand-done');
        root.classList.remove('gm-anim', 'gm-struck');
        details.open = false;
        // Drop new=1 so a reload or a shared link shows the finished reading.
        if (window.history && history.replaceState && /[?&]new=1/.test(location.search)) {
            history.replaceState(null, '', location.pathname + location.search.replace(/([?&])new=1(&|$)/, function (m, a, b) { return b ? a : ''; }) + location.hash);
        }
    }
    if (root.classList.contains('gm-anim')) {
        var t = 300;
        lines.forEach(function (l, i) { at(t + i * 140, function () { l.classList.add('is-in'); }); });
        t += lines.length * 140 + 400;
        at(t, function () { root.classList.add('gm-struck'); });
        t += 1200;
        tiers.forEach(function (cells, ti) {
            cells.forEach(function (c, ci) { at(t + ci * 110, function () { c.classList.add('is-in'); }); });
            t += cells.length * 110 + 350;
        });
        at(t + 400, finish);
        if (skip) skip.addEventListener('click', function (e) { e.preventDefault(); finish(); });
    } else if (/[?&]new=1/.test(location.search)) {
        finish();
    }

    var copy = document.getElementById('gm-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('gm-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
