<?php
/**
 * One I Ching reading.
 *
 *   ?v=789667&m=coins&q=...   a cast, rendered from the URL (no session, no account)
 *                             &new=1 plays the toss animation (iching.php adds it after casting)
 *   ?id=123                   a saved cast (signed in, owner only)
 *
 * POST saves a cast. Signed in: saved now. Signed out: held in the session as
 * as_pending_iching and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/iching-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = (string) ($_POST['v'] ?? '');
    $m = as_ic_method((string) ($_POST['m'] ?? ''));
    $cast = as_ic_decode($v, $m);
    $question = as_ic_clean_text((string) ($_POST['q'] ?? ''), AS_IC_QUESTION_MAX);
    $note = as_ic_clean_text((string) ($_POST['note'] ?? ''), AS_IC_NOTE_MAX, true);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($cast ? as_ic_reading_url($cast['values'], $m, $question) : url('/iching.php')), true, 303);
        exit;
    }
    if ($cast === null) {
        setFlash('error', 'That cast could not be saved because its lines are not valid.');
        header('Location: ' . url('/iching.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_ic_save($userId, $cast, $question, $note);
        setFlash('success', 'Cast saved. You can find it any time in your I Ching history.');
        header('Location: ' . url('/iching-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    // Not signed in: hold it until auth-return.php claims it.
    tl_session(true);
    $_SESSION['as_pending_iching'] = ['v' => implode('', $cast['values']), 'm' => $m, 'q' => $question, 'note' => $note];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_ic_reading_url($cast['values'], $m, $question)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_ic_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Cast not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Cast not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/iching-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your I Ching history &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $method = as_ic_method((string) $saved['method']);
    $cast = as_ic_decode((string) $saved['line_values'], $method);
    $question = (string) $saved['question'];
} else {
    $method = as_ic_method((string) ($_GET['m'] ?? 'coins'));
    $cast = as_ic_decode((string) ($_GET['v'] ?? ''), $method);
    $question = as_ic_clean_text((string) ($_GET['q'] ?? ''), AS_IC_QUESTION_MAX);
}

if ($cast === null) {
    http_response_code(400);
    $pageTitle = 'Cast not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A cast is six line values, each 6, 7, 8, or 9, bottom line first.</p>'
       . '<a href="' . h(url('/iching.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Cast a new hexagram</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$trig = as_ic_trigrams();
$pri = as_ic_hexagram($cast['primary']);
$rel = $cast['relating'] ? as_ic_hexagram($cast['relating']) : null;
$changing = $cast['changing'];
$focus = $cast['focus'];
$animate = !$saved && isset($_GET['new']);
$shareUrl = APP_URL . as_ic_reading_url($cast['values'], $method, $question);

$valueName = [6 => 'Old yin', 7 => 'Young yang', 8 => 'Young yin', 9 => 'Old yang'];

/** Three coin faces for a line value: heads count 3, tails 2, so heads = value - 6. Spread so they don't always read heads-first. */
function as_ic_coin_faces(int $value, int $pos): array {
    $heads = $value - 6;
    $faces = array_merge(array_fill(0, $heads, 'H'), array_fill(0, 3 - $heads, 'T'));
    $shift = $pos % 3;
    return array_merge(array_slice($faces, $shift), array_slice($faces, 0, $shift));
}

$pageTitle = $saved ? 'Saved I Ching reading' : 'Your I Ching reading';
require AS_ROOT . '/templates/header.php';
echo as_ic_css();
?>
<style>
.ic-coin { width:30px; height:30px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; position:relative; font:700 11px/1 Georgia, serif; }
.ic-coin::after { content:""; position:absolute; width:8px; height:8px; border:1.5px solid currentColor; background:#fff; opacity:.7; }
.ic-coin-H { background:#d9a441; color:#6e3514; box-shadow:inset 0 0 0 2px #b08a35; }
.ic-coin-T { background:#efe1bb; color:#8a6b2d; box-shadow:inset 0 0 0 2px #d9c08a; }
@media (max-width: 639px) { .ic-coin { width:24px; height:24px; font-size:10px; } .ic-coin::after { width:6px; height:6px; } }
.ic-coin span { position:absolute; bottom:-15px; font-size:10px; color:#6b7280; font-family:inherit; font-weight:500; }
.ic-row { transition: opacity .5s ease, transform .5s ease; }
html.ic-anim .ic-row { opacity:0; transform:translateY(8px); }
html.ic-anim .ic-row.is-in { opacity:1; transform:none; }
html.ic-anim .ic-row .ic-coin { transform:rotateX(90deg); transition:transform .35s ease; }
html.ic-anim .ic-row.is-in .ic-coin { transform:none; }
html.ic-anim .ic-row.is-in .ic-coin:nth-child(2) { transition-delay:.12s; }
html.ic-anim .ic-row.is-in .ic-coin:nth-child(3) { transition-delay:.24s; }
html.ic-anim .ic-row .ic-row-line { opacity:0; transition:opacity .4s ease .45s; }
html.ic-anim .ic-row.is-in .ic-row-line { opacity:1; }
html.ic-anim .ic-after { display:none; }
html:not(.ic-anim) .ic-anim-only { display:none; }
@media (prefers-reduced-motion: reduce) { .ic-row, .ic-row .ic-coin, .ic-row .ic-row-line { transition:none !important; } }
</style>
<?php if ($animate): ?>
<script>
// Play the toss once, unless the visitor prefers reduced motion. Runs before the stage renders so nothing flashes.
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce) document.documentElement.classList.add('ic-anim');
})();
</script>
<?php endif; ?>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            I Ching &middot; <?= h(as_ic_method_name($method)) ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <!-- The six tosses, top line first as it is read; built bottom up when animating -->
    <section class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6 mb-8 max-w-xl mx-auto" aria-labelledby="cast-h">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 id="cast-h" class="text-sm font-semibold text-gray-900">Your six <?= $method === 'coins' ? 'tosses' : 'counts' ?>, read from the bottom up</h2>
            <button type="button" id="ic-skip" class="ic-anim-only text-sm text-brand-700 hover:text-brand-800 font-medium underline">Show all at once</button>
        </div>
        <ol class="space-y-3" id="ic-stage" aria-live="polite">
            <?php for ($pos = 6; $pos >= 1; $pos--):
                $val = $cast['values'][$pos - 1];
                $hot = in_array($pos, $changing, true);
                $faces = as_ic_coin_faces($val, $pos);
                $said = $method === 'coins'
                    ? implode(', ', array_map(fn($f) => $f === 'H' ? 'heads' : 'tails', $faces)) . ' make ' . $val
                    : 'The stalks give ' . $val;
            ?>
            <li class="ic-row flex items-center gap-3 sm:gap-4" data-pos="<?= $pos ?>">
                <span class="w-5 sm:w-12 text-xs text-gray-500 text-right flex-shrink-0"><span class="hidden sm:inline">Line </span><?= $pos ?></span>
                <?php if ($method === 'coins'): ?>
                <span class="flex gap-1.5 flex-shrink-0 pb-3" aria-label="<?= h($said) ?>" role="img">
                    <?php foreach ($faces as $f): ?><span class="ic-coin ic-coin-<?= $f ?>"><span><?= $f === 'H' ? 'H 3' : 'T 2' ?></span></span><?php endforeach; ?>
                </span>
                <?php else: ?>
                <span class="w-[84px] sm:w-[102px] flex-shrink-0 text-xs text-gray-500 text-center" aria-label="<?= h($said) ?>">count <?= $val ?></span>
                <?php endif; ?>
                <span class="ic-row-line flex-1 min-w-0 flex items-center gap-3">
                    <svg viewBox="0 0 120 14" class="w-16 sm:w-32 flex-shrink-0" aria-hidden="true">
                        <?php $fill = $hot ? '#c26a25' : '#4a2410'; if ($val === 7 || $val === 9): ?>
                        <rect x="0" y="0" width="120" height="14" rx="2" fill="<?= $fill ?>"/>
                        <?php else: ?>
                        <rect x="0" y="0" width="52" height="14" rx="2" fill="<?= $fill ?>"/><rect x="68" y="0" width="52" height="14" rx="2" fill="<?= $fill ?>"/>
                        <?php endif; ?>
                    </svg>
                    <span class="text-xs sm:text-sm <?= $hot ? 'text-brand-700 font-semibold' : 'text-gray-600' ?>"><?= $val ?> &middot; <?= h($valueName[$val]) ?><?= $hot ? '<span class="hidden sm:inline">, changing</span>' : '' ?></span>
                </span>
            </li>
            <?php endfor; ?>
        </ol>
        <p class="text-xs text-gray-500 mt-4"><?= $method === 'coins'
            ? 'Heads count 3 and tails 2. A total of 6 or 9 is a changing line: It turns into its opposite in the relating hexagram.'
            : 'The yarrow-stalk method gives each line a value from 6 to 9. A 6 or 9 is a changing line: It turns into its opposite in the relating hexagram.' ?></p>
    </section>

    <div class="ic-after">

    <!-- What to read first -->
    <section class="max-w-3xl mx-auto mb-10 bg-brand-50 border border-brand-200 rounded-2xl p-5 sm:p-7" aria-labelledby="focus-h">
        <h2 id="focus-h" class="text-xs font-semibold uppercase tracking-widest text-brand-700">What to read first</h2>
        <p class="text-gray-800 mt-2"><?= h($focus['summary']) ?></p>
        <div class="mt-4 space-y-3">
            <?php foreach ($focus['items'] as $it): ?>
            <div class="<?= $it['primary'] ? 'bg-white border-2 border-brand-300' : 'bg-white/70 border border-brand-100' ?> rounded-xl p-4">
                <p class="text-sm font-semibold <?= $it['primary'] ? 'text-brand-800' : 'text-gray-700' ?>"><?= h($it['label']) ?><?= $it['part'] === 'line' ? ' (' . h(as_ic_line_label($cast['values'][$it['line'] - 1], (int) $it['line'])) . ')' : '' ?></p>
                <p class="text-gray-800 leading-relaxed mt-1"><?= h($it['text']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="text-xs text-gray-600 mt-4">This follows the rules Zhu Xi set out in 1186 for which text answers when lines change. The whole hexagram below is still worth reading.</p>
    </section>

    <!-- Primary hexagram -->
    <?php
    /** One hexagram's full block: drawing, names, trigrams, texts. */
    $hexBlock = function (array $hx, array $marks, string $kicker) use ($trig) {
        ?>
        <div class="flex flex-col sm:flex-row gap-6 sm:gap-8 items-center sm:items-start">
            <div class="flex-shrink-0 flex flex-col items-center">
                <?= as_ic_svg($hx['lines'], $marks, 190, $hx['number'] . ', ' . $hx['name']) ?>
            </div>
            <div class="min-w-0 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600"><?= h($kicker) ?></p>
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mt-1">
                    <span class="ic-glyph text-4xl align-middle text-brand-700" aria-hidden="true"><?= $hx['char'] ?></span>
                    <?= (int) $hx['number'] ?>. <?= h($hx['name']) ?>
                </h2>
                <p class="text-gray-600 mt-1"><?= h($hx['pinyin']) ?> &middot; <span lang="zh-Hant" class="text-lg"><?= h($hx['chinese']) ?></span><?php if ($hx['alt']): ?> &middot; <span class="text-sm">also <?= h(implode(', ', (array) $hx['alt'])) ?></span><?php endif; ?></p>
                <div class="flex flex-wrap gap-1.5 mt-3 justify-center sm:justify-start">
                    <?php foreach ($hx['keywords'] as $k): ?><span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span><?php endforeach; ?>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-4 text-left">
                    <?php foreach (['upper' => 'Upper trigram', 'lower' => 'Lower trigram'] as $k => $lab): $t = $trig[$hx[$k]]; ?>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs text-gray-500"><?= $lab ?></p>
                        <p class="font-semibold text-gray-900"><span class="ic-glyph text-xl align-middle" aria-hidden="true"><?= $t['char'] ?></span> <?= h($t['image']) ?></p>
                        <p class="text-xs text-gray-600"><?= h($t['pinyin']) ?> <span lang="zh-Hant"><?= h($t['chinese']) ?></span> &middot; <?= h($t['attribute']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    };
    ?>
    <article class="max-w-3xl mx-auto bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 mb-8">
        <?php $hexBlock($pri, $changing, $rel ? 'Primary hexagram: where things stand' : 'Your hexagram'); ?>
        <div class="mt-6 space-y-5">
            <div>
                <h3 class="font-bold text-gray-900">The Judgment</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($pri['judgment']) ?></p>
            </div>
            <div>
                <h3 class="font-bold text-gray-900">The Image</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($pri['image']) ?></p>
            </div>
            <div>
                <h3 class="font-bold text-gray-900">For your question</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($pri['reading']) ?></p>
            </div>
            <?php if ($pri['legge'] !== ''): ?>
            <figure class="border-l-4 border-brand-200 pl-4">
                <blockquote class="text-gray-700 italic">&ldquo;<?= h($pri['legge']) ?>&rdquo;</blockquote>
                <figcaption class="text-xs text-gray-500 mt-1">James Legge, The Yî King, 1882</figcaption>
            </figure>
            <?php endif; ?>
        </div>

        <!-- Changing lines -->
        <div class="mt-8 pt-6 border-t border-gray-100">
            <h3 class="font-bold text-gray-900">Changing lines</h3>
            <?php if (!$changing): ?>
                <p class="text-sm text-gray-600 mt-1">None. Every line is steady, so there is no relating hexagram: The situation is what it is, and the Judgment speaks for it.</p>
            <?php else: ?>
                <p class="text-sm text-gray-500 mt-1">Read from the bottom up. These are the parts of the situation in motion.</p>
                <div class="mt-3 space-y-3">
                    <?php foreach ($changing as $pos): $val = $cast['values'][$pos - 1]; ?>
                    <div class="rounded-xl border-l-4 border-brand-500 bg-brand-50 px-4 py-3">
                        <p class="text-sm font-semibold text-brand-800">Line <?= $pos ?>: <?= h(as_ic_line_label($val, $pos)) ?></p>
                        <p class="text-gray-800 leading-relaxed mt-1"><?= h($pri['line_texts'][$pos]) ?></p>
                    </div>
                    <?php endforeach; ?>
                    <?php if (count($changing) === 6 && $pri['all_lines']): ?>
                    <div class="rounded-xl border-l-4 border-brand-700 bg-brand-100 px-4 py-3">
                        <p class="text-sm font-semibold text-brand-900">All six lines changing</p>
                        <p class="text-gray-800 leading-relaxed mt-1"><?= h($pri['all_lines']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <a href="<?= h(url('/iching-hexagram.php') . '?n=' . (int) $pri['number']) ?>" class="inline-block mt-5 text-sm text-brand-600 hover:text-brand-700 font-medium">All six lines of <?= h($pri['name']) ?> &rarr;</a>
    </article>

    <?php if ($rel): ?>
    <!-- Relating hexagram -->
    <article class="max-w-3xl mx-auto bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 mb-8">
        <?php $hexBlock($rel, [], 'Relating hexagram: where things are heading'); ?>
        <p class="text-sm text-gray-500 mt-5">The changing lines have turned over to make this hexagram. It shows the direction the situation is moving in.</p>
        <div class="mt-4 space-y-5">
            <div>
                <h3 class="font-bold text-gray-900">The Judgment</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($rel['judgment']) ?></p>
            </div>
            <div>
                <h3 class="font-bold text-gray-900">The Image</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($rel['image']) ?></p>
            </div>
            <div>
                <h3 class="font-bold text-gray-900">For your question</h3>
                <p class="text-gray-700 leading-relaxed mt-1"><?= h($rel['reading']) ?></p>
            </div>
        </div>
        <a href="<?= h(url('/iching-hexagram.php') . '?n=' . (int) $rel['number']) ?>" class="inline-block mt-5 text-sm text-brand-600 hover:text-brand-700 font-medium">Read <?= h($rel['name']) ?> in full &rarr;</a>
    </article>
    <?php endif; ?>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/iching-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your note</label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_IC_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What happened next?"><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/iching-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">All saved casts and patterns &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/iching-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this cast? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this cast</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= h(url('/iching-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="v" value="<?= h(implode('', $cast['values'])) ?>">
            <input type="hidden" name="m" value="<?= h($method) ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this reading</h2>
            <p class="text-sm text-gray-600 mt-1">Casting is free and needs no account. Create a free account to save casts and see your patterns over time.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">A note for later <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="<?= AS_IC_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What's going on in your life right now?"></textarea>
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
            <p class="text-sm text-gray-600 mb-3">The six lines are in the link itself, so you can bookmark it or send it to someone<?= $question !== '' ? ' (your question is in it too)' : '' ?>.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="ic-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="ic-copy" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/iching.php') . '?m=' . rawurlencode($method)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Cast again</a>
            <a href="<?= h(url('/iching-hexagrams.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">All 64 hexagrams</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/iching-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your I Ching history</a><?php endif; ?>
        </div>
    </div>
    </div><!-- .ic-after -->
</div>

<script>
(function () {
    var root = document.documentElement;
    var rows = Array.prototype.slice.call(document.querySelectorAll('#ic-stage .ic-row')).reverse(); // bottom line first
    var skip = document.getElementById('ic-skip');
    var timers = [];
    function finish() {
        timers.forEach(clearTimeout);
        rows.forEach(function (r) { r.classList.add('is-in'); });
        if (skip) skip.style.display = 'none';
        root.classList.remove('ic-anim');
        // Drop new=1 so a reload or a shared link shows the finished reading.
        if (window.history && history.replaceState && /[?&]new=1/.test(location.search)) {
            history.replaceState(null, '', location.pathname + location.search.replace(/([?&])new=1(&|$)/, function (m, a, b) { return b ? a : ''; }) + location.hash);
        }
    }
    if (root.classList.contains('ic-anim')) {
        rows.forEach(function (r, i) {
            timers.push(setTimeout(function () { r.classList.add('is-in'); }, 400 + i * 1000));
        });
        timers.push(setTimeout(finish, 400 + rows.length * 1000 + 500));
        if (skip) skip.addEventListener('click', finish);
    } else if (/[?&]new=1/.test(location.search)) {
        finish();
    }

    var copy = document.getElementById('ic-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('ic-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
