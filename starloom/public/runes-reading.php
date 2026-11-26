<?php
/**
 * One rune reading.
 *
 *   ?s=norns&c=4.12m.20&q=...   a cast, rendered from the URL (no session, no account)
 *                               &new=1 plays the casting animation (runes.php adds it after casting)
 *   ?id=123                     a saved cast (signed in, owner only)
 *
 * POST saves a cast. Signed in: saved now. Signed out: held in the session as
 * as_pending_runes and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/runes-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cast = as_rn_decode((string) ($_POST['s'] ?? ''), (string) ($_POST['c'] ?? ''));
    $question = as_rn_clean_text((string) ($_POST['q'] ?? ''), AS_RN_QUESTION_MAX);
    $note = as_rn_clean_text((string) ($_POST['note'] ?? ''), AS_RN_NOTE_MAX, true);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($cast ? as_rn_reading_url($cast, $question) : url('/runes.php')), true, 303);
        exit;
    }
    if ($cast === null) {
        setFlash('error', 'That cast could not be saved because its runes are not valid.');
        header('Location: ' . url('/runes.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_rn_save($userId, $cast, $question, $note);
        setFlash('success', 'Cast saved. You can find it any time in your rune history.');
        header('Location: ' . url('/runes-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    // Not signed in: hold it until auth-return.php claims it.
    tl_session(true);
    $_SESSION['as_pending_runes'] = ['s' => $cast['spread'], 'c' => as_rn_encode($cast['draws']), 'q' => $question, 'note' => $note];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_rn_reading_url($cast, $question)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_rn_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Cast not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Cast not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/runes-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your rune history &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $cast = as_rn_decode((string) $saved['spread'], (string) $saved['runes']);
    $question = (string) $saved['question'];
} else {
    $cast = as_rn_decode((string) ($_GET['s'] ?? ''), (string) ($_GET['c'] ?? ''));
    $question = as_rn_clean_text((string) ($_GET['q'] ?? ''), AS_RN_QUESTION_MAX);
}

if ($cast === null) {
    http_response_code(400);
    $pageTitle = 'Cast not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A cast is one, three, or five different runes, and only runes that look different upside down can be merkstave.</p>'
       . '<a href="' . h(url('/runes.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Cast the runes</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$spreads = as_rn_spreads();
$sp = $spreads[$cast['spread']];
$draws = $cast['draws'];
$summary = as_rn_summary($cast);
$animate = !$saved && isset($_GET['new']);
$shareUrl = APP_URL . as_rn_reading_url($cast, $question);
$tileW = $cast['spread'] === 'one' ? 132 : ($cast['spread'] === 'norns' ? 112 : 92);

$pageTitle = $saved ? 'Saved rune reading' : 'Your rune reading';
require AS_ROOT . '/templates/header.php';
echo as_rn_defs();
?>
<style>
.rn-slot { transition: opacity .55s ease, transform .55s cubic-bezier(.2,.9,.3,1.2); }
html.rn-anim .rn-slot { opacity:0; transform:translateY(-28px) rotate(-10deg) scale(.92); }
html.rn-anim .rn-slot:nth-child(even) { transform:translateY(-28px) rotate(9deg) scale(.92); }
html.rn-anim .rn-slot.is-in { opacity:1; transform:none; }
html.rn-anim .rn-slot .rn-name { opacity:0; transition:opacity .4s ease .5s; }
html.rn-anim .rn-slot.is-in .rn-name { opacity:1; }
html.rn-anim .rn-after { display:none; }
html:not(.rn-anim) .rn-anim-only { display:none; }
.rn-cross { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:.75rem 1rem; max-width:26rem; margin:0 auto; }
@media (prefers-reduced-motion: reduce) { .rn-slot, .rn-slot .rn-name { transition:none !important; } }
</style>
<?php if ($animate): ?>
<script>
// Play the cast once, unless the visitor prefers reduced motion. Runs before the stage renders so nothing flashes.
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce) document.documentElement.classList.add('rn-anim');
})();
</script>
<?php endif; ?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            Runes &middot; <?= h($sp['name']) ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <!-- The cast as it lies -->
    <section class="bg-gradient-to-b from-stone-100 to-stone-50 border border-stone-200 rounded-2xl p-5 sm:p-8 mb-8" aria-labelledby="cast-h">
        <div class="flex items-center justify-between gap-3 mb-5">
            <h2 id="cast-h" class="text-sm font-semibold text-gray-900">The runes as they fell</h2>
            <button type="button" id="rn-skip" class="rn-anim-only text-sm text-brand-700 hover:text-brand-800 font-medium underline">Show all at once</button>
        </div>
        <ol id="rn-stage" aria-live="polite" class="<?= $cast['spread'] === 'cross' ? 'rn-cross' : 'flex justify-center gap-4 sm:gap-10' ?>">
            <?php foreach ($draws as $i => $d): $r = as_rn_rune($d['rune']); $pos = $sp['positions'][$i];
                $style = isset($pos['cell']) ? ' style="grid-column:' . $pos['cell'][0] . ';grid-row:' . $pos['cell'][1] . '"' : ''; ?>
            <li class="rn-slot flex flex-col items-center text-center min-w-0"<?= $style ?>>
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2"><?= h($pos['short']) ?></span>
                <a href="#rune-<?= $i + 1 ?>" class="block" style="width:<?= $tileW ?>px;max-width:100%"><?= as_rn_tile($d['rune'], $d['merk'], $tileW) ?></a>
                <span class="rn-name mt-2 text-sm font-semibold text-gray-900"><?= h($r['name']) ?><?php if ($d['merk']): ?><span class="block text-xs font-normal text-stone-500">merkstave</span><?php endif; ?></span>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($cast['spread'] === 'cross'): ?>
        <p class="text-xs text-gray-500 mt-5 text-center">Read the center first, then behind and ahead, then the root below and the help above.</p>
        <?php endif; ?>
    </section>

    <div class="rn-after">

    <?php if ($summary): ?>
    <section class="max-w-3xl mx-auto mb-8 bg-brand-50 border border-brand-200 rounded-2xl p-5 sm:p-6" aria-labelledby="sum-h">
        <h2 id="sum-h" class="text-xs font-semibold uppercase tracking-widest text-brand-700">The cast as a whole</h2>
        <?php foreach ($summary as $line): ?><p class="text-gray-800 mt-2"><?= h($line) ?></p><?php endforeach; ?>
    </section>
    <?php endif; ?>

    <div class="max-w-3xl mx-auto space-y-6">
        <?php foreach ($draws as $i => $d): $r = as_rn_rune($d['rune']); $pos = $sp['positions'][$i]; $m = $d['merk']; ?>
        <article id="rune-<?= $i + 1 ?>" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-7 scroll-mt-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600"><?= count($draws) > 1 ? ($i + 1) . '. ' : '' ?><?= h($pos['label']) ?></p>
            <p class="text-sm text-gray-500 mt-0.5"><?= h($pos['text']) ?></p>
            <div class="flex gap-5 mt-4">
                <div class="flex-shrink-0 w-16 sm:w-20"><?= as_rn_tile($d['rune'], $m, 80) ?></div>
                <div class="min-w-0">
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900"><?= h($r['name']) ?><?= $m ? ' <span class="text-base font-semibold text-stone-500">merkstave</span>' : '' ?></h3>
                    <p class="text-sm text-gray-500"><?= h($r['gloss']) ?> &middot; <?= h(as_rn_aetts()[$r['aett']]['name']) ?></p>
                    <div class="flex flex-wrap gap-1.5 mt-2"><?= as_rn_chips($m ? $r['merk_keywords'] : $r['keywords'], $m) ?></div>
                </div>
            </div>
            <p class="text-gray-700 leading-relaxed mt-4"><?= h($m ? $r['merkstave'] : $r['upright']) ?></p>
            <?php if (!$r['reversible']): ?>
            <p class="text-xs text-gray-500 mt-2">This rune looks the same either way up, so it never lands merkstave.</p>
            <?php endif; ?>
            <p class="text-gray-600 italic mt-3"><?= h($r['ask']) ?></p>
            <a href="<?= h(as_rn_rune_url($d['rune'])) ?>" class="inline-block mt-3 text-sm text-brand-600 hover:text-brand-700 font-medium">The poems and the history of <?= h($r['name']) ?> &rarr;</a>
        </article>
        <?php endforeach; ?>
    </div>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/runes-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your note</label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_RN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What happened next?"><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/runes-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">All saved casts and patterns &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/runes-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this cast? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this cast</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= h(url('/runes-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="s" value="<?= h($cast['spread']) ?>">
            <input type="hidden" name="c" value="<?= h(as_rn_encode($draws)) ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this reading</h2>
            <p class="text-sm text-gray-600 mt-1">Casting is free and needs no account. Create a free account to save casts and see your patterns over time.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">A note for later <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="<?= AS_RN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What's going on in your life right now?"></textarea>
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
            <p class="text-sm text-gray-600 mb-3">The runes are in the link itself, so you can bookmark it or send it to someone<?= $question !== '' ? ' (your question is in it too)' : '' ?>.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="rn-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="rn-copy" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/runes.php') . '?s=' . rawurlencode($cast['spread'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Cast again</a>
            <a href="<?= h(url('/runes-list.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">All 24 runes</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/runes-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your rune history</a><?php endif; ?>
        </div>
    </div>
    </div><!-- .rn-after -->
</div>

<script>
(function () {
    var root = document.documentElement;
    var slots = Array.prototype.slice.call(document.querySelectorAll('#rn-stage .rn-slot'));
    var skip = document.getElementById('rn-skip');
    var timers = [];
    function finish() {
        timers.forEach(clearTimeout);
        slots.forEach(function (s) { s.classList.add('is-in'); });
        if (skip) skip.style.display = 'none';
        root.classList.remove('rn-anim');
        // Drop new=1 so a reload or a shared link shows the finished reading.
        if (window.history && history.replaceState && /[?&]new=1/.test(location.search)) {
            history.replaceState(null, '', location.pathname + location.search.replace(/([?&])new=1(&|$)/, function (m, a, b) { return b ? a : ''; }) + location.hash);
        }
    }
    if (root.classList.contains('rn-anim')) {
        slots.forEach(function (s, i) {
            timers.push(setTimeout(function () { s.classList.add('is-in'); }, 500 + i * 900));
        });
        timers.push(setTimeout(finish, 500 + slots.length * 900 + 700));
        if (skip) skip.addEventListener('click', finish);
    } else if (/[?&]new=1/.test(location.search)) {
        finish();
    }

    var copy = document.getElementById('rn-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('rn-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
