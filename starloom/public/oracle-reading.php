<?php
/**
 * One Financial Oracle reading.
 *
 *   ?s=three&c=4,27,12&q=...        a drawn reading, rendered from the URL (no session, no account)
 *   ?s=day&c=17&d=2026-11-25        a card of the day (the card must be that date's)
 *   &new=1                          turns the cards over once (oracle.php adds it after drawing;
 *                                   the page then drops it from the address bar)
 *   ?id=123                         a saved reading (signed in, owner only)
 *
 * POST saves a reading. Signed in: saved now. Signed out: held in the session
 * as as_pending_oracle and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/oracle.php';

$deck = as_or_deck();
$spreads = as_or_spreads();

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $spread   = (string) ($_POST['s'] ?? '');
    $day      = isset($_POST['d']) && $_POST['d'] !== '' ? (string) $_POST['d'] : null;
    $cards    = as_or_decode($spread, (string) ($_POST['c'] ?? ''), $day);
    $question = as_or_clean_text((string) ($_POST['q'] ?? ''), AS_OR_QUESTION_MAX);
    $note     = as_or_clean_text((string) ($_POST['note'] ?? ''), AS_OR_NOTE_MAX, true);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($cards ? as_or_reading_url($spread, $cards, $question, $day) : url('/oracle.php')), true, 303);
        exit;
    }
    if ($cards === null) {
        setFlash('error', 'That reading could not be saved because its cards are not valid.');
        header('Location: ' . url('/oracle.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_or_save($userId, $spread, $cards, $day, $question, $note);
        setFlash('success', 'Reading saved. You can find it any time in your oracle journal.');
        header('Location: ' . url('/oracle-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    tl_session(true);
    $_SESSION['as_pending_oracle'] = [
        'spread' => $spread, 'cards' => as_or_encode($cards), 'day' => $day,
        'question' => $question, 'note' => $note,
    ];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_or_reading_url($spread, $cards, $question, $day)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_or_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Reading not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Reading not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/oracle-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your oracle journal &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $spread = (string) $saved['spread'];
    $cards = $saved['card_list'];
    $day = $saved['day'] !== null ? (string) $saved['day'] : null;
    $question = (string) $saved['question'];
} else {
    $spread = (string) ($_GET['s'] ?? '');
    $day = isset($_GET['d']) ? (string) $_GET['d'] : null;
    $cards = as_or_decode($spread, (string) ($_GET['c'] ?? ''), $day);
    $question = as_or_clean_text((string) ($_GET['q'] ?? ''), AS_OR_QUESTION_MAX);
}

if ($cards === null) {
    http_response_code(400);
    $pageTitle = 'Reading not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A reading link names a spread and one card number (1 to 36) per position, with no card twice.</p>'
       . '<a href="' . h(url('/oracle.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a new reading</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$sp = $spreads[$spread];
$single = $sp['count'] === 1;
$animate = !$saved && isset($_GET['new']);
$shareUrl = APP_URL . as_or_reading_url($spread, $cards, $question, $day);
$dayDate = $spread === 'day' ? as_or_parse_day((string) $day) : null;

$pageTitle = $saved ? 'Saved oracle reading' : ($spread === 'day' ? 'Card of the day' : 'Your oracle reading');
require AS_ROOT . '/templates/header.php';
echo as_or_css();
?>
<noscript><style>.or-flip .or-flip-inner{transform:rotateY(180deg)} .or-reveal{display:block} .or-wait,.js-only{display:none}</style></noscript>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            Financial Oracle &middot; <?= h($sp['name']) ?><?php if ($dayDate): ?> &middot; <?= h($dayDate->format('F j, Y')) ?><?php endif; ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php elseif ($spread === 'day'): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">The card of the day</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction. Look at each picture before you read a word.</p>
    </div>

    <!-- The layout -->
    <?php
    $grid = $single ? 'max-w-[15rem] mx-auto'
        : ($sp['count'] === 3 ? 'grid grid-cols-3 gap-3 sm:gap-6 max-w-2xl mx-auto' : 'flex flex-wrap justify-center gap-3 sm:gap-4 max-w-4xl mx-auto');
    $cell = $sp['count'] === 5 ? ' w-[30%] sm:w-[18%]' : '';
    ?>
    <div class="<?= $grid ?> mb-4">
        <?php foreach ($cards as $i => $n): $card = $deck[$n]; ?>
        <div class="flex flex-col items-center min-w-0<?= $cell ?>">
            <?php if (!$single): ?><div class="text-[11px] sm:text-xs font-semibold text-gray-600 mb-1.5 text-center leading-tight min-h-[2.4em]"><?= h($sp['positions'][$i][0]) ?></div><?php endif; ?>
            <button type="button" class="or-flip<?= $animate ? '' : ' is-flipped' ?>" data-i="<?= $i ?>"
                    aria-label="<?= $animate ? 'Turn over the ' . h($sp['positions'][$i][0]) . ' card' : h('No. ' . $n . ', ' . $card['name']) ?>">
                <span class="or-flip-inner">
                    <span class="or-face or-face-back"><?= as_or_back() ?></span>
                    <span class="or-face or-face-front"><?= as_or_face($n, false) ?></span>
                </span>
            </button>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($animate): ?>
    <div class="text-center mb-8 js-only">
        <p class="text-sm text-gray-500 mb-3" id="or-hint">The cards are turning over. Tap one to turn it sooner.</p>
        <button type="button" id="or-all" class="bg-white border border-brand-300 text-brand-700 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-50 transition">Turn over all</button>
    </div>
    <?php else: ?><div class="mb-8"></div><?php endif; ?>

    <div id="or-body" class="max-w-3xl mx-auto space-y-6<?= $animate ? '' : ' is-open' ?>">
        <p class="or-wait text-center text-sm text-gray-400 italic">The reading appears once every card is face up.</p>
        <div class="or-reveal space-y-6">

        <?php foreach ($cards as $i => $n): $card = $deck[$n]; [$label, $lens] = $sp['positions'][$i]; ?>
        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <div class="flex gap-4">
                <a href="<?= h(as_or_card_url($n)) ?>" class="w-16 sm:w-20 flex-shrink-0" aria-label="<?= h($card['name']) ?>, the full card"><?= as_or_face($n) ?></a>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-600"><?= h($label) ?></p>
                    <p class="text-xs text-gray-500 mt-0.5"><?= h($lens) ?></p>
                    <h2 class="text-xl font-bold text-gray-900 mt-2"><?= h($card['name']) ?> <span class="font-normal text-sm text-gray-500">No. <?= $n ?></span></h2>
                </div>
            </div>
            <p class="text-gray-800 leading-relaxed mt-4"><?= h($card['message']) ?></p>
            <div class="mt-4 bg-gray-50 border border-gray-100 rounded-lg px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sit with this</p>
                <p class="text-gray-800 mt-1"><?= h($card['sit']) ?></p>
            </div>
            <hr class="or-gold-rule mx-auto mt-5">
            <p class="or-serif italic or-navy text-center text-lg mt-3">&ldquo;<?= h($card['keep']) ?>&rdquo;</p>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 font-medium">The card's full reading</summary>
                <p class="text-gray-700 leading-relaxed mt-2"><?= h($card['meaning']) ?></p>
            </details>
        </section>
        <?php endforeach; ?>

        <?php if (!$single): ?>
        <section class="bg-gray-50 border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-base font-bold text-gray-900">Your lines to keep, in order</h2>
            <p class="text-sm text-gray-500 mt-1">Read them top to bottom as one short paragraph. If one line hits harder than the rest, that is the card to write about first.</p>
            <ol class="mt-3 space-y-2 or-serif italic or-navy">
                <?php foreach ($cards as $i => $n): ?>
                <li><span class="not-italic font-sans text-xs font-semibold uppercase tracking-wide text-gray-500 block"><?= h($sp['positions'][$i][0]) ?></span>&ldquo;<?= h($deck[$n]['keep']) ?>&rdquo;</li>
                <?php endforeach; ?>
            </ol>
        </section>
        <?php endif; ?>
        </div>
    </div>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/oracle-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your journal note</label>
                <textarea id="note" name="note" rows="5" maxlength="<?= AS_OR_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="Your answer to the question, and where you landed."><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/oracle-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">Your oracle journal &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/oracle-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this reading</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= h(url('/oracle-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="s" value="<?= h($spread) ?>">
            <input type="hidden" name="c" value="<?= h(as_or_encode($cards)) ?>">
            <input type="hidden" name="d" value="<?= h((string) $day) ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Write it down and save it</h2>
            <p class="text-sm text-gray-600 mt-1">Drawing is free and needs no account. Create a free account to save readings, keep a journal, and see which cards keep finding you.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">Your answer <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="4" maxlength="<?= AS_OR_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="Answer the card's question in a sentence or two. Where did you land?"></textarea>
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
            <p class="text-sm text-gray-600 mb-3">The cards are in the link itself, so you can bookmark it or send it to someone<?= $question !== '' ? ' (your question is in it too)' : '' ?>. Your written answer is not.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="or-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="or-copy" class="js-only bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/oracle.php') . ($sp['drawable'] ? '?s=' . rawurlencode($spread) : '')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Draw another reading</a>
            <a href="<?= h(url('/oracle-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse the deck</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/oracle-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your oracle journal</a><?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var flips = Array.prototype.slice.call(document.querySelectorAll('.or-flip'));
    var body = document.getElementById('or-body');
    var timers = [];

    function done() {
        timers.forEach(clearTimeout);
        if (body) body.classList.add('is-open');
        var all = document.getElementById('or-all');
        if (all) all.style.display = 'none';
        var hint = document.getElementById('or-hint');
        if (hint) hint.textContent = 'All cards are face up. The reading is below.';
        // Drop new=1 so a reload or a shared link shows the finished reading.
        if (window.history && history.replaceState && /[?&]new=1/.test(location.search)) {
            history.replaceState(null, '', location.pathname + location.search.replace(/([?&])new=1(&|$)/, function (m, a, b) { return b ? a : ''; }).replace(/[?&]$/, '') + location.hash);
        }
    }
    function open(b) {
        if (!b || b.classList.contains('is-flipped')) return;
        b.classList.add('is-flipped');
        var img = b.querySelector('.or-face-front img, .or-face-front [aria-label]');
        b.setAttribute('aria-label', img ? (img.getAttribute('alt') || img.getAttribute('aria-label')) : 'Card');
        if (flips.every(function (f) { return f.classList.contains('is-flipped'); })) {
            timers.push(setTimeout(done, 500));
        }
    }
    flips.forEach(function (b) { b.addEventListener('click', function () { open(b); }); });
    var all = document.getElementById('or-all');
    if (all) all.addEventListener('click', function () {
        flips.forEach(function (b, i) { setTimeout(function () { open(b); }, i * 120); });
    });

    var pending = flips.filter(function (f) { return !f.classList.contains('is-flipped'); });
    if (pending.length) {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        pending.forEach(function (b, i) {
            timers.push(setTimeout(function () { open(b); }, (reduce ? 100 : 900) + i * (reduce ? 50 : 750)));
        });
    } else if (/[?&]new=1/.test(location.search)) {
        done();
    }

    var copy = document.getElementById('or-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('or-link');
        var ok = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(ok, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); ok(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
