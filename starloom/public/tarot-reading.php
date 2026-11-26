<?php
/**
 * One tarot reading.
 *
 *   ?s=three&c=the-fool,r:death,the-star&q=...   a drawn reading, rendered from the URL (no session, no account)
 *   ?id=123                                      a saved reading (signed in, owner only)
 *
 * POST saves a drawn reading. Signed in: saved now. Signed out: held in the
 * session as as_pending_tarot and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/tarot.php';

$deck = as_tarot_deck();
$spreads = as_tarot_spreads();

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $spread   = (string) ($_POST['s'] ?? '');
    $cards    = as_tarot_decode($spread, (string) ($_POST['c'] ?? ''));
    $question = as_tarot_clean_text((string) ($_POST['q'] ?? ''), AS_TAROT_QUESTION_MAX);
    $note     = as_tarot_clean_text((string) ($_POST['note'] ?? ''), AS_TAROT_NOTE_MAX, true);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($cards ? as_tarot_reading_url($spread, $cards, $question) : url('/tarot.php')), true, 303);
        exit;
    }
    if ($cards === null) {
        setFlash('error', 'That reading could not be saved because its cards are not valid.');
        header('Location: ' . url('/tarot.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_tarot_save($userId, $spread, $cards, $question, $note);
        setFlash('success', 'Reading saved. You can find it any time in your tarot history.');
        header('Location: ' . url('/tarot-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    // Not signed in: hold it until auth-return.php claims it.
    tl_session(true);
    $_SESSION['as_pending_tarot'] = [
        'spread'   => $spread,
        'cards'    => as_tarot_encode($cards),
        'question' => $question,
        'note'     => $note,
    ];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_tarot_reading_url($spread, $cards, $question)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_tarot_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Reading not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Reading not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/tarot-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your tarot history &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $spread = $saved['spread'];
    $cards = $saved['cards'];
    $question = (string) $saved['question'];
    if (!isset($spreads[$spread]) || count($cards) !== count($spreads[$spread]['positions'])) {
        $cards = null; // a row edited by hand; treat it like a broken link
    }
} else {
    $spread = (string) ($_GET['s'] ?? '');
    $cards = as_tarot_decode($spread, (string) ($_GET['c'] ?? ''));
    $question = as_tarot_clean_text((string) ($_GET['q'] ?? ''), AS_TAROT_QUESTION_MAX);
}

if ($cards === null) {
    http_response_code(400);
    $pageTitle = 'Reading not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A reading link names a spread and exactly one card per position, with no card twice.</p>'
       . '<a href="' . h(url('/tarot.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a new reading</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$sp = $spreads[$spread];
$n = count($cards);
$shareUrl = APP_URL . as_tarot_reading_url($spread, $cards, $question);
$faceUp = $saved !== null;

$pageTitle = $saved ? 'Saved tarot reading' : 'Your tarot reading';
require AS_ROOT . '/templates/header.php';
echo as_tarot_css();
?>
<noscript><style>.tarot-flip .tarot-flip-inner{transform:rotateY(180deg)} .tarot-detail-body{display:block} .tarot-detail-wait,.js-only{display:none}</style></noscript>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            <?= h($sp['name']) ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">Tarot is for reflection, not prediction.</p>
    </div>

    <!-- The spread -->
    <div class="flex flex-wrap justify-center gap-3 sm:gap-5 mb-4">
        <?php foreach ($cards as $i => $c):
            $card = $deck[$c['slug']];
            $pos = $sp['positions'][$i];
            $w = $n === 1 ? 'w-44 sm:w-56' : ($n === 3 ? 'w-[28%] sm:w-44' : 'w-[28%] sm:w-36');
        ?>
        <div class="<?= $w ?> flex flex-col items-center">
            <div class="text-xs sm:text-sm font-semibold text-gray-700 mb-2 text-center"><?= $n > 1 ? ($i + 1) . '. ' : '' ?><?= h($pos['label']) ?></div>
            <button type="button" class="tarot-flip<?= $faceUp ? ' is-flipped' : '' ?>" data-i="<?= $i ?>"
                    aria-label="<?= $faceUp ? h($card['name'] . ($c['reversed'] ? ', reversed' : '')) : 'Turn over the ' . h($pos['label']) . ' card' ?>">
                <span class="tarot-flip-inner">
                    <span class="tarot-face tarot-face-back"><?= as_tarot_back() ?></span>
                    <span class="tarot-face tarot-face-front"><?= as_tarot_face($c['slug'], $c['reversed'], $n === 1 ? 'md' : 'sm', false) ?></span>
                </span>
            </button>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$faceUp): ?>
    <div class="text-center mb-8 js-only">
        <p class="text-sm text-gray-500 mb-3" id="tarot-hint">Tap a card to turn it over.</p>
        <button type="button" id="tarot-all" class="bg-white border border-brand-300 text-brand-700 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-50 transition">Turn over all</button>
    </div>
    <?php else: ?>
    <div class="mb-8"></div>
    <?php endif; ?>

    <!-- What each card says -->
    <div class="space-y-4 max-w-3xl mx-auto">
        <?php foreach ($cards as $i => $c):
            $card = $deck[$c['slug']];
            $pos = $sp['positions'][$i];
            $kw = $c['reversed'] ? $card['keywords_reversed'] : $card['keywords_upright'];
        ?>
        <section class="tarot-detail<?= $faceUp ? ' is-open' : '' ?> bg-white border border-gray-200 rounded-xl p-5 sm:p-6" data-i="<?= $i ?>" aria-live="polite">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600"><?= $n > 1 ? 'Card ' . ($i + 1) . ': ' : '' ?><?= h($pos['label']) ?></p>
            <p class="text-sm text-gray-500 mt-1"><?= h($pos['meaning']) ?></p>
            <p class="tarot-detail-wait text-sm text-gray-400 mt-3 italic">This card is still face down.</p>
            <div class="tarot-detail-body mt-4">
                <div class="flex gap-4">
                    <div class="w-16 sm:w-20 flex-shrink-0"><?= as_tarot_face($c['slug'], $c['reversed'], 'xs') ?></div>
                    <div class="min-w-0">
                        <h2 class="text-xl font-bold text-gray-900">
                            <?= h($card['name']) ?>
                            <?php if ($c['reversed']): ?><span class="ml-1 align-middle inline-block text-xs font-semibold bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">Reversed</span><?php endif; ?>
                        </h2>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <?php foreach ($kw as $k): ?>
                            <span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <p class="text-gray-700 leading-relaxed mt-4"><?= h($c['reversed'] ? $card['reversed'] : $card['upright']) ?></p>
                <a href="<?= h(url('/tarot-card.php') . '?c=' . rawurlencode($c['slug'])) ?>" class="inline-block mt-3 text-sm text-brand-600 hover:text-brand-700 font-medium">More about this card &rarr;</a>
            </div>
        </section>
        <?php endforeach; ?>
    </div>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <!-- Saved: the note and the delete -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/tarot-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your note</label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_TAROT_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What happened next?"><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/tarot-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">All saved readings and trends &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/tarot-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this reading</button>
            </form>
        </div>
    <?php else: ?>
        <!-- Drawn: save it -->
        <form method="POST" action="<?= h(url('/tarot-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="s" value="<?= h($spread) ?>">
            <input type="hidden" name="c" value="<?= h(as_tarot_encode($cards)) ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this reading</h2>
            <p class="text-sm text-gray-600 mt-1">Drawing is free and needs no account. Create a free account to save readings and see your patterns over time.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">A note for later <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="<?= AS_TAROT_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What's going on in your life right now?"></textarea>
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
            <p class="text-sm text-gray-600 mb-3">The cards are in the link itself, so you can bookmark it or send it to someone<?= $question !== '' ? ' (your question is in it too)' : '' ?>.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="tarot-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="tarot-copy" class="js-only bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/tarot.php') . '?s=' . rawurlencode($spread)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Draw another reading</a>
            <a href="<?= h(url('/tarot-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse the deck</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/tarot-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your tarot history</a><?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var flips = document.querySelectorAll('.tarot-flip');
    var details = document.querySelectorAll('.tarot-detail');
    var key = 'as_tarot_flipped:' + location.search;
    var store = null;
    try { store = window.sessionStorage; } catch (e) {}

    function open(i, remember) {
        var b = flips[i], d = details[i];
        if (!b || b.classList.contains('is-flipped')) return;
        b.classList.add('is-flipped');
        var img = b.querySelector('.tarot-face-front [aria-label], .tarot-face-front img');
        b.setAttribute('aria-label', img ? (img.getAttribute('alt') || img.getAttribute('aria-label')) : 'Card');
        if (d) d.classList.add('is-open');
        if (remember && store) {
            try {
                var done = JSON.parse(store.getItem(key) || '[]');
                if (done.indexOf(i) < 0) done.push(i);
                store.setItem(key, JSON.stringify(done));
            } catch (e) {}
        }
        var all = document.getElementById('tarot-all');
        if (all && document.querySelectorAll('.tarot-flip:not(.is-flipped)').length === 0) {
            all.style.display = 'none';
            var hint = document.getElementById('tarot-hint');
            if (hint) hint.textContent = 'All cards are face up. Read them in order below.';
        }
    }

    flips.forEach(function (b) {
        b.addEventListener('click', function () { open(+b.dataset.i, true); });
    });
    var all = document.getElementById('tarot-all');
    if (all) all.addEventListener('click', function () {
        flips.forEach(function (b, i) { setTimeout(function () { open(i, true); }, i * 150); });
    });

    // Coming back to the same reading (Back from a card page) keeps what was turned over.
    if (store) {
        try { JSON.parse(store.getItem(key) || '[]').forEach(function (i) { open(i, false); }); } catch (e) {}
    }

    var copy = document.getElementById('tarot-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('tarot-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
