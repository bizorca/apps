<?php
/**
 * One Lenormand reading.
 *
 *   ?s=line3&c=1,27,31&q=...        a drawn reading, rendered from the URL (no session, no account)
 *   ?s=gt&c=<36 numbers>&g=29&q=... a Grand Tableau read around the Woman (29) or the Man (28)
 *   ?id=123                         a saved reading (signed in, owner only)
 *
 * POST saves a drawn reading. Signed in: saved now. Signed out: held in the
 * session as as_pending_lenormand and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/lenormand.php';

$deck = as_ln_deck();
$spreads = as_ln_spreads();

/* ─────────────────────────────────────────────────────────────── save ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $spread   = (string) ($_POST['s'] ?? '');
    $cards    = as_ln_decode($spread, (string) ($_POST['c'] ?? ''));
    $sig      = as_ln_sig($_POST['g'] ?? AS_LN_WOMAN);
    $question = as_ln_clean_text((string) ($_POST['q'] ?? ''), AS_LN_QUESTION_MAX);
    $note     = as_ln_clean_text((string) ($_POST['note'] ?? ''), AS_LN_NOTE_MAX, true);

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($cards ? as_ln_reading_url($spread, $cards, $question, $sig) : url('/lenormand.php')), true, 303);
        exit;
    }
    if ($cards === null) {
        setFlash('error', 'That reading could not be saved because its cards are not valid.');
        header('Location: ' . url('/lenormand.php'), true, 303);
        exit;
    }

    $userId = getCurrentUserId();
    if ($userId) {
        $id = as_ln_save($userId, $spread, $cards, $sig, $question, $note);
        setFlash('success', 'Reading saved. You can find it any time in your Lenormand history.');
        header('Location: ' . url('/lenormand-reading.php') . '?id=' . $id, true, 303);
        exit;
    }

    tl_session(true);
    $_SESSION['as_pending_lenormand'] = [
        'spread' => $spread, 'cards' => as_ln_encode($cards), 'sig' => $sig,
        'question' => $question, 'note' => $note,
    ];
    $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($page, as_ln_reading_url($spread, $cards, $question, $sig)), true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────────── load ───── */

$saved = null;
if (isset($_GET['id'])) {
    requireLogin();
    $saved = as_ln_load((int) getCurrentUserId(), (int) $_GET['id']);
    if (!$saved) {
        http_response_code(404);
        $pageTitle = 'Reading not found';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Reading not found</h1>'
           . '<p class="text-gray-600 mb-6">It may have been deleted, or it belongs to another account.</p>'
           . '<a href="' . h(url('/lenormand-history.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Back to your Lenormand history &rarr;</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $spread = (string) $saved['spread'];
    $cards = $saved['card_list'];
    $sig = as_ln_sig($saved['significator']);
    $question = (string) $saved['question'];
} else {
    $spread = (string) ($_GET['s'] ?? '');
    $cards = as_ln_decode($spread, (string) ($_GET['c'] ?? ''));
    $sig = as_ln_sig($_GET['g'] ?? AS_LN_WOMAN);
    $question = as_ln_clean_text((string) ($_GET['q'] ?? ''), AS_LN_QUESTION_MAX);
}

if ($cards === null) {
    http_response_code(400);
    $pageTitle = 'Reading not valid';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That reading link is not valid</h1>'
       . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied. A reading link names a spread and one card number (1 to 36) per position, with no card twice.</p>'
       . '<a href="' . h(url('/lenormand.php')) . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Draw a new reading</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$sp = $spreads[$spread];
$isGt = $spread === 'gt';
$shareUrl = APP_URL . as_ln_reading_url($spread, $cards, $question, $sig);
$faceUp = $saved !== null || $isGt;

/** A pair as a row: two small cards and what they say together. */
function as_ln_pair_row(int $a, int $b, string $label = ''): string {
    $deck = as_ln_deck();
    $p = as_ln_pair($a, $b);
    return '<li class="flex gap-3 items-start">'
        . '<span class="flex gap-1 flex-shrink-0"><a href="' . h(as_ln_card_url($a)) . '" class="w-9 block">' . as_ln_face($a, 'mini') . '</a>'
        . '<a href="' . h(as_ln_card_url($b)) . '" class="w-9 block">' . as_ln_face($b, 'mini') . '</a></span>'
        . '<span class="min-w-0 text-sm">'
        . ($label !== '' ? '<span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">' . h($label) . '</span>' : '')
        . '<span class="font-semibold text-gray-900">' . h($deck[$a]['name']) . ' + ' . h($deck[$b]['name']) . '</span>'
        . ($p['classic'] ? ' <span class="text-[11px] bg-amber-50 text-amber-800 border border-amber-200 rounded-full px-1.5 py-px align-middle">classic pair</span>' : '')
        . '<span class="block text-gray-700">' . h($p['text']) . '</span></span></li>';
}

/** A chain of cards read left to right as overlapping pairs. */
function as_ln_chain(array $nums, string $label): string {
    $out = '';
    for ($i = 0; $i + 1 < count($nums); $i++) {
        $out .= as_ln_pair_row($nums[$i], $nums[$i + 1], $i === 0 ? $label : '');
    }
    return $out;
}

$pageTitle = $saved ? 'Saved Lenormand reading' : 'Your Lenormand reading';
require AS_ROOT . '/templates/header.php';
echo as_ln_css();
?>
<noscript><style>.ln-flip .ln-flip-inner{transform:rotateY(180deg)} .ln-reveal{display:block} .ln-wait,.js-only{display:none}</style></noscript>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            Lenormand &middot; <?= h($sp['name']) ?><?php if ($saved): ?> &middot; Saved <?= h(date('F j, Y', strtotime($saved['created_at']))) ?><?php endif; ?>
        </p>
        <?php if ($question !== ''): ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words">&ldquo;<?= h($question) ?>&rdquo;</h1>
        <?php else: ?>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?= $saved ? 'Your saved reading' : 'Your reading' ?></h1>
        <?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">Lenormand is for reflection, not prediction.</p>
    </div>

<?php if (!$isGt): ?>
    <!-- ───────── Small spreads: the layout ───────── -->
    <?php $grid = $spread === 'box9' ? 'grid grid-cols-3 gap-3 sm:gap-4 max-w-md mx-auto' : 'grid gap-2 sm:gap-4 mx-auto ' . ($spread === 'line3' ? 'grid-cols-3 max-w-lg' : 'grid-cols-5 max-w-3xl'); ?>
    <div class="<?= $grid ?> mb-4">
        <?php foreach ($cards as $i => $n): $card = $deck[$n]; ?>
        <div class="flex flex-col items-center min-w-0">
            <div class="text-[11px] sm:text-xs font-semibold text-gray-600 mb-1.5 text-center leading-tight min-h-[2.2em]"><?= h($sp['positions'][$i]) ?></div>
            <button type="button" class="ln-flip<?= $faceUp ? ' is-flipped' : '' ?><?= $spread === 'box9' && $i === 4 ? ' ring-2 ring-brand-400 ring-offset-2 rounded-lg' : '' ?>" data-i="<?= $i ?>"
                    aria-label="<?= $faceUp ? h($n . '. ' . $card['name']) : 'Turn over the ' . h($sp['positions'][$i]) . ' card' ?>">
                <span class="ln-flip-inner">
                    <span class="ln-face ln-face-back"><?= as_ln_back() ?></span>
                    <span class="ln-face ln-face-front"><?= as_ln_face($n, 'full', false) ?></span>
                </span>
            </button>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$faceUp): ?>
    <div class="text-center mb-8 js-only">
        <p class="text-sm text-gray-500 mb-3" id="ln-hint">Tap a card to turn it over.</p>
        <button type="button" id="ln-all" class="bg-white border border-brand-300 text-brand-700 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-50 transition">Turn over all</button>
    </div>
    <?php else: ?><div class="mb-8"></div><?php endif; ?>

    <div id="ln-body" class="max-w-3xl mx-auto space-y-6<?= $faceUp ? ' is-open' : '' ?>">
        <p class="ln-wait text-center text-sm text-gray-400 italic">Turn over every card to see the reading.</p>
        <div class="ln-reveal space-y-6">

        <!-- The cards one by one -->
        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">The cards</h2>
            <div class="space-y-5">
            <?php foreach ($cards as $i => $n): $card = $deck[$n]; $center = ($spread === 'line5' && $i === 2) || ($spread === 'box9' && $i === 4); ?>
                <div class="flex gap-4<?= $center ? ' bg-brand-50 -mx-3 px-3 py-3 rounded-lg' : '' ?>">
                    <a href="<?= h(as_ln_card_url($n)) ?>" class="w-14 sm:w-16 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></a>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-600"><?= h($sp['positions'][$i]) ?></p>
                        <h3 class="font-bold text-gray-900"><?= $n ?>. <?= h($card['name']) ?> <span class="font-normal text-sm text-gray-500"><?= as_ln_glyph($card['suit']) ?> <?= h(as_ln_inset_label($card)) ?></span></h3>
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            <?php foreach ($card['keywords'] as $k): ?><span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2 py-0.5"><?= h($k) ?></span><?php endforeach; ?>
                        </div>
                        <p class="text-sm text-gray-700 leading-relaxed mt-2"><?= h($card['meaning']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </section>

        <!-- Pairs -->
        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Read together</h2>
            <p class="text-sm text-gray-500 mt-1 mb-4">Each pair reads left to right: the first card is the subject, the second describes it.</p>
            <?php if ($spread === 'box9'): ?>
                <ul class="space-y-4">
                    <?= as_ln_chain([$cards[0], $cards[1], $cards[2]], 'Top row: on your mind') ?>
                    <?= as_ln_chain([$cards[3], $cards[4], $cards[5]], 'Middle row: what is happening') ?>
                    <?= as_ln_chain([$cards[6], $cards[7], $cards[8]], 'Bottom row: underneath, within your reach') ?>
                    <?= as_ln_chain([$cards[0], $cards[4], $cards[8]], 'Diagonal, top left to bottom right') ?>
                    <?= as_ln_chain([$cards[6], $cards[4], $cards[2]], 'Diagonal, bottom left to top right') ?>
                </ul>
                <div class="mt-5 pt-4 border-t border-gray-100 text-sm text-gray-700">
                    <p class="font-semibold text-gray-900">The four corners</p>
                    <p class="mt-1">The corners frame the whole matter. Read them together:
                        <?= h(implode(', ', array_map(fn($i) => $deck[$cards[$i]]['name'] . ' (' . $deck[$cards[$i]]['noun'] . ')', [0, 2, 6, 8]))) ?>.</p>
                    <p class="font-semibold text-gray-900 mt-3">Left column, middle, right column</p>
                    <p class="mt-1">The left column is what is passing, the middle column the present, and the right column what is coming.</p>
                </div>
            <?php else: ?>
                <ul class="space-y-4"><?= as_ln_chain($cards, '') ?></ul>
                <?php if ($spread === 'line5'): ?>
                <p class="text-sm text-gray-700 mt-5 pt-4 border-t border-gray-100">The theme card in the middle, <strong><?= h($deck[$cards[2]]['name']) ?></strong>, colors the whole line. The outer cards also mirror each other: read <?= h($deck[$cards[0]]['name']) ?> with <?= h($deck[$cards[4]]['name']) ?>, and <?= h($deck[$cards[1]]['name']) ?> with <?= h($deck[$cards[3]]['name']) ?>.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- Lean and timing -->
        <?php
        $lean = as_ln_lean($cards);
        $timed = array_values(array_filter($cards, fn($n) => $deck[$n]['timing'] !== null));
        ?>
        <section class="bg-gray-50 border border-gray-200 rounded-xl p-5 sm:p-6 text-sm text-gray-700">
            <h2 class="text-base font-bold text-gray-900">If you asked a yes-or-no question</h2>
            <p class="mt-1">These cards lean <strong><?= $lean === 'unclear' ? 'neither way' : h($lean) ?></strong>.
                <?= $lean === 'unclear' ? 'The lucky and unlucky cards roughly balance, so the pairs say more than a tally can.' : 'That is a tally of the lucky and unlucky cards, so read the pairs for the how and why.' ?></p>
            <?php if ($timed): ?>
            <p class="mt-3"><span class="font-semibold text-gray-900">Timing hints:</span>
                <?= h(implode('; ', array_map(fn($n) => $deck[$n]['name'] . ', ' . lcfirst($deck[$n]['timing']), $timed))) ?>.</p>
            <?php endif; ?>
            <p class="text-xs text-gray-500 mt-3">Yes-or-no and timing are later readers' conventions, built on the old sorting of cards into lucky and unlucky.</p>
        </section>
        </div>
    </div>

<?php else:
    /* ───────── Grand Tableau ───────── */
    $an = as_ln_gt_analysis($cards, $sig);
    $sigCard = $deck[$sig];
    $houseOfSig = $deck[$an['house']];
    $knightSet = array_flip($an['knight']);
    $fateSet = array_flip($an['fate']);
    $otherSig = $sig === AS_LN_MAN ? AS_LN_WOMAN : AS_LN_MAN;
    $notes = [];
    foreach ($cards as $i => $n) $notes[$i] = as_ln_gt_sheet_note($cards, $an, $i);
    $others = array_values(array_filter(array_keys($cards), fn($i) => $i !== $an['pos']));
    usort($others, fn($a, $b) => [$an['dist'][$a], $a] <=> [$an['dist'][$b], $b]);
    $bandOrder = ['very near', 'near', 'far', 'very far'];
    $names = fn(array $ps) => implode(', ', array_map(fn($p) => $deck[$cards[$p]]['name'], $ps));
    $zoneCards = fn(string $z) => array_values(array_filter($others, fn($p) => $an['zone'][$p] === $z));
    $sideCards = fn(string $s) => array_values(array_filter($others, fn($p) => $an['side'][$p] === $s));
    $laterNote = '<span class="inline-block text-[11px] font-semibold uppercase tracking-wide bg-gray-100 text-gray-600 rounded px-1.5 py-0.5 align-middle">Later convention, not from the 1903 sheet</span>';
?>
    <div class="max-w-3xl mx-auto text-center text-sm text-gray-600 mb-4">
        Read for <strong><?= h($sigCard['name']) ?> (<?= $sig ?>)</strong>, after the instruction sheet printed in The Evening World, 19 October 1903.
        <a href="<?= h(as_ln_reading_url($spread, $cards, $question, $otherSig)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Read it for the <?= h($deck[$otherSig]['name']) ?> instead</a>
    </div>

    <div class="flex flex-wrap justify-center gap-2 mb-3 text-sm js-only" role="group" aria-label="Highlight on the board">
        <?php foreach (['all' => 'Everything', 'near' => 'Near and far', 'touch' => 'Touching', 'knight' => 'Knight\'s moves (later)', 'fate' => 'Cards of fate (later)'] as $k => $label): ?>
        <button type="button" data-show="<?= $k ?>" class="gt-show px-3 py-1.5 rounded-full border <?= $k === 'all' ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-200 hover:border-brand-300' ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>"><?= h($label) ?></button>
        <?php endforeach; ?>
    </div>

    <div class="gt-scroll bg-white border border-gray-200 rounded-xl" tabindex="0" aria-label="The Grand Tableau, 36 cards. Scroll sideways on a small screen.">
        <div class="gt-board" id="gt-board" data-show="all">
            <?php foreach ($cards as $i => $n):
                [$r, $c] = as_ln_gt_rc($i);
                $cls = ['gt-cell'];
                if ($i === $an['pos']) $cls[] = 'is-sig';
                if (as_ln_gt_is_near($an['band'][$i])) $cls[] = 'is-near';
                if ($an['band'][$i] === 'very far') $cls[] = 'is-vfar';
                if (isset($an['touching'][$i])) $cls[] = 'is-touch';
                if (isset($knightSet[$i])) $cls[] = 'is-knight';
                if (isset($fateSet[$i])) $cls[] = 'is-fate';
            ?>
            <a href="#house-<?= $i + 1 ?>" class="<?= implode(' ', $cls) ?>" style="grid-row:<?= $r + 1 ?>;grid-column:<?= $c + 1 ?>"
               title="<?= h($n . '. ' . $deck[$n]['name'] . ': ' . as_ln_gt_where($an, $i) . '. House ' . ($i + 1) . ', the ' . $deck[$i + 1]['name'] . ' (later convention).') ?>">
                <?= as_ln_face($n, 'mini') ?>
                <span class="gt-mark" aria-hidden="true">&#x265E;&#xFE0E;</span>
                <span class="gt-name"><?= h($deck[$n]['name']) ?></span>
                <span class="gt-house"><?= $i === $an['pos'] ? 'you' : h($an['band'][$i]) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="text-xs text-gray-500 text-center mt-2 mb-8 max-w-2xl mx-auto">
        Dark orange: your significator. Shaded: near you. Outlined: the cards touching it. Under each card, its distance from you.
        Your right and left are the significator's own: it faces you, so the cards to <em>your</em> left of it are on <em>its</em> right.
        <span aria-hidden="true">&#x265E;&#xFE0E;</span> a knight's move from it (later convention). Tap a card for its house.
    </p>

    <div class="max-w-3xl mx-auto space-y-6">
        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Where you stand</h2>
            <div class="flex gap-4 mt-3">
                <div class="w-14 flex-shrink-0"><?= as_ln_face($sig, 'mini') ?></div>
                <div class="text-sm text-gray-700 leading-relaxed space-y-2">
                    <p>The <?= h($sigCard['name']) ?> lies in row <?= $an['row'] + 1 ?>, column <?= $an['col'] + 1 ?>.
                    <?= count($zoneCards('above')) ?> cards lie in the rows above you, overshadowing you, and <?= count($zoneCards('below')) ?> in the rows below.
                    <?= count($sideCards('right')) ?> lie on your right and <?= count($sideCards('left')) ?> on your left.</p>
                    <p>Of the other 35 cards, <?php
                        $counts = [];
                        foreach ($bandOrder as $b) { $k = count(array_filter($others, fn($p) => $an['band'][$p] === $b)); if ($k) $counts[] = $k . ' ' . ($k === 1 ? 'is' : 'are') . ' ' . $b; }
                        echo h(implode(', ', $counts));
                    ?>. The sheet reads most cards by how near or far they lie from you.</p>
                    <p class="text-gray-500"><?= $laterNote ?> Later readers also give each position a house: you fell in <strong>house <?= $an['house'] ?>, the house of the <?= h($houseOfSig['name']) ?></strong> (<?= h($houseOfSig['topic']) ?>).</p>
                </div>
            </div>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">The cards touching you</h2>
            <p class="text-sm text-gray-500 mt-1 mb-4">The closest cards, very near you. The sheet's sample reading calls the card straight above "above your head" and the card straight below "at your feet".</p>
            <ul class="space-y-4">
            <?php foreach ($an['touching'] as $p => $dir): $n = $cards[$p]; $card = $deck[$n]; $note = $notes[$p]; ?>
                <li class="flex gap-3">
                    <a href="<?= h(as_ln_card_url($n)) ?>" class="w-10 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></a>
                    <div class="min-w-0 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500"><?= h(ucfirst($dir)) ?></p>
                        <p class="font-semibold text-gray-900"><?= $n ?>. <?= h($card['name']) ?>: <span class="font-normal text-gray-700"><?= h($card['noun']) ?></span></p>
                        <?php if ($note): ?><p class="text-gray-700">The 1903 sheet: <?= h($note['text']) ?></p><?php endif; ?>
                        <?php $pair = as_ln_pair($sig, $n); ?>
                        <p class="text-gray-500 text-xs mt-0.5">As a pair with you (later convention): <?= h($pair['text']) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Above and below, right and left</h2>
            <p class="text-sm text-gray-500 mt-1">As the sheet uses them. Above means every row above you; below, every row below. Right and left are your own, the significator's.</p>
            <dl class="mt-3 space-y-3 text-sm text-gray-700">
                <div><dt class="font-semibold text-gray-900">Above your head</dt><dd><?= $an['head'] !== null ? h($deck[$cards[$an['head']]]['name']) : 'Nothing: you are in the top row.' ?></dd></div>
                <div><dt class="font-semibold text-gray-900">Overshadowing you (the rows above)</dt><dd><?= ($z = $zoneCards('above')) ? h($names($z)) : 'Nothing.' ?></dd></div>
                <div><dt class="font-semibold text-gray-900">At your feet</dt><dd><?= $an['feet'] !== null ? h($deck[$cards[$an['feet']]]['name']) : 'Nothing lies straight below you.' ?></dd></div>
                <div><dt class="font-semibold text-gray-900">Below you (the rows below)</dt><dd><?= ($z = $zoneCards('below')) ? h($names($z)) : 'Nothing: you are in the bottom row.' ?></dd></div>
                <div><dt class="font-semibold text-gray-900">On your right (to the reader's left)</dt><dd><?= ($z = $sideCards('right')) ? h($names($z)) : 'Nothing.' ?></dd></div>
                <div><dt class="font-semibold text-gray-900">On your left (to the reader's right)</dt><dd><?= ($z = $sideCards('left')) ? h($names($z)) : 'Nothing.' ?></dd></div>
            </dl>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">What the 1903 sheet says, card by card</h2>
            <p class="text-sm text-gray-500 mt-1 mb-4">Each card's condition on the sheet, worked out from where it lies, nearest first.
                "Surrounded by" a card means that card touches it. Near: up to three columns away on your own or the next row, or two rows away within two columns. Far distant: three rows away.</p>
            <?php foreach ($bandOrder as $b):
                $inBand = array_values(array_filter($others, fn($p) => $an['band'][$p] === $b && $notes[$p] !== null));
                if (!$inBand) continue; ?>
            <h3 class="text-sm font-bold text-gray-900 mt-4 mb-2"><?= h(ucfirst($b)) ?></h3>
            <ul class="space-y-3">
                <?php foreach ($inBand as $p): $n = $cards[$p]; $note = $notes[$p]; ?>
                <li class="flex gap-3 items-start text-sm">
                    <a href="<?= h(as_ln_card_url($n)) ?>" class="w-9 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></a>
                    <span class="min-w-0"><span class="font-semibold text-gray-900"><?= $n ?>. <?= h($deck[$n]['name']) ?></span> <span class="text-xs text-gray-500"><?= h(as_ln_gt_where($an, $p)) ?></span>
                        <span class="block text-gray-700"><?= h($note['text']) ?><?= $note['computed'] ? '' : ' <span class="text-xs text-gray-500">(not worked out from the layout)</span>' ?></span></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endforeach; ?>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Knight's moves</h2>
            <p class="mt-1"><?= $laterNote ?></p>
            <p class="text-sm text-gray-500 mt-2 mb-3">Cards a chess knight's jump away (two steps one way, one step the other). Later readers call this knighting: these cards reach you indirectly, by a side route.</p>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <?php foreach ($an['knight'] as $p): $n = $cards[$p]; ?>
                <li class="flex gap-3 items-start text-sm">
                    <a href="<?= h(as_ln_card_url($n)) ?>" class="w-9 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></a>
                    <span><span class="font-semibold text-gray-900"><?= h($deck[$n]['name']) ?></span><span class="block text-gray-700"><?= h(ucfirst($deck[$n]['noun'])) ?>, reaching you by a side route.</span></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">The cards of fate</h2>
            <p class="mt-1"><?= $laterNote ?></p>
            <p class="text-sm text-gray-500 mt-2 mb-3">The last four cards, under the board. The sheet only says where to lay them; later readers take them as where the whole matter is heading.</p>
            <ul class="space-y-4"><?= as_ln_chain(array_map(fn($p) => $cards[$p], $an['fate']), '') ?></ul>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">The 36 houses</h2>
            <p class="mt-1"><?= $laterNote ?></p>
            <p class="text-sm text-gray-500 mt-2 mb-4">Later readers make each position the house of the card with that number: position 1 is the house of the Rider, position 36 the house of the Cross. The distance beside each card is the sheet's, counted from your significator.</p>
            <div class="divide-y divide-gray-100">
            <?php foreach ($cards as $i => $n): $card = $deck[$n]; $house = $deck[$i + 1]; ?>
                <details id="house-<?= $i + 1 ?>" class="py-2 scroll-mt-20"<?= $i === $an['pos'] || isset($an['touching'][$i]) ? ' open' : '' ?>>
                    <summary class="cursor-pointer flex items-center gap-3 text-sm">
                        <span class="w-8 flex-shrink-0"><?= as_ln_face($n, 'mini') ?></span>
                        <span class="min-w-0"><span class="text-gray-500">House <?= $i + 1 ?>, the <?= h($house['name']) ?>:</span> <span class="font-semibold text-gray-900"><?= h($card['name']) ?></span>
                            <?php if ($i === $an['pos']): ?><span class="text-xs bg-brand-600 text-white rounded-full px-2 py-0.5 ml-1">you</span><?php else: ?><span class="text-xs text-gray-400 ml-1"><?= h($an['band'][$i]) ?></span><?php endif; ?></span>
                    </summary>
                    <div class="pl-11 pt-2 pb-1 text-sm text-gray-700 space-y-1">
                        <p><?= h(ucfirst($card['noun'])) ?> in matters of <?= h($house['topic']) ?>.</p>
                        <?php if ($notes[$i] !== null): ?>
                        <p class="text-gray-500">The 1903 sheet, for where it lies (<?= h(as_ln_gt_where($an, $i)) ?>): <?= h($notes[$i]['text']) ?></p>
                        <?php endif; ?>
                        <a href="<?= h(as_ln_card_url($n)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">More about the <?= h($card['name']) ?> &rarr;</a>
                    </div>
                </details>
            <?php endforeach; ?>
            </div>
        </section>
    </div>
<?php endif; ?>

    <div class="max-w-3xl mx-auto mt-8 space-y-6">
    <?php if ($saved): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <form method="POST" action="<?= h(url('/lenormand-history.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="note">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <input type="hidden" name="back" value="reading">
                <label for="note" class="block text-sm font-semibold text-gray-900 mb-1">Your journal note</label>
                <textarea id="note" name="note" rows="4" maxlength="<?= AS_LN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What happened next?"><?= h((string) $saved['note']) ?></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save note</button>
                    <a href="<?= h(url('/lenormand-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">All saved readings &rarr;</a>
                </div>
            </form>
            <form method="POST" action="<?= h(url('/lenormand-history.php')) ?>" class="mt-4 pt-4 border-t border-gray-100" onsubmit="return confirm('Delete this reading? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                <button type="submit" class="text-sm text-red-600 hover:text-red-700">Delete this reading</button>
            </form>
        </div>
    <?php else: ?>
        <form method="POST" action="<?= h(url('/lenormand-reading.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="s" value="<?= h($spread) ?>">
            <input type="hidden" name="c" value="<?= h(as_ln_encode($cards)) ?>">
            <input type="hidden" name="g" value="<?= $sig ?>">
            <input type="hidden" name="q" value="<?= h($question) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this reading</h2>
            <p class="text-sm text-gray-600 mt-1">Drawing is free and needs no account. Create a free account to save readings, keep a journal, and see which cards keep turning up.</p>
            <label for="note" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">A journal note <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="<?= AS_LN_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-brand-300" placeholder="What stood out? What is going on in your life right now?"></textarea>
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
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="ln-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this reading">
                <button type="button" id="ln-copy" class="js-only bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/lenormand.php') . '?s=' . rawurlencode($spread) . '&g=' . $sig) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Draw another reading</a>
            <a href="<?= h(url('/lenormand-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse the deck</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/lenormand-history.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Your Lenormand history</a><?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var flips = document.querySelectorAll('.ln-flip');
    var body = document.getElementById('ln-body');
    var key = 'as_ln_flipped:' + location.search;
    var store = null;
    try { store = window.sessionStorage; } catch (e) {}

    function check() {
        if (document.querySelectorAll('.ln-flip:not(.is-flipped)').length === 0) {
            if (body) body.classList.add('is-open');
            var all = document.getElementById('ln-all');
            if (all) all.style.display = 'none';
            var hint = document.getElementById('ln-hint');
            if (hint) hint.textContent = 'All cards are face up. The reading is below.';
        }
    }
    function open(i, remember) {
        var b = flips[i];
        if (!b || b.classList.contains('is-flipped')) return;
        b.classList.add('is-flipped');
        var img = b.querySelector('.ln-face-front img, .ln-face-front [aria-label]');
        b.setAttribute('aria-label', img ? (img.getAttribute('alt') || img.getAttribute('aria-label')) : 'Card');
        if (remember && store) {
            try {
                var done = JSON.parse(store.getItem(key) || '[]');
                if (done.indexOf(i) < 0) done.push(i);
                store.setItem(key, JSON.stringify(done));
            } catch (e) {}
        }
        check();
    }
    flips.forEach(function (b) { b.addEventListener('click', function () { open(+b.dataset.i, true); }); });
    var all = document.getElementById('ln-all');
    if (all) all.addEventListener('click', function () {
        flips.forEach(function (b, i) { setTimeout(function () { open(i, true); }, i * 120); });
    });
    if (store) { try { JSON.parse(store.getItem(key) || '[]').forEach(function (i) { open(i, false); }); } catch (e) {} }

    // Grand Tableau highlight buttons.
    var board = document.getElementById('gt-board');
    document.querySelectorAll('.gt-show').forEach(function (btn) {
        btn.addEventListener('click', function () {
            board.setAttribute('data-show', btn.dataset.show);
            document.querySelectorAll('.gt-show').forEach(function (o) {
                var on = o === btn;
                o.setAttribute('aria-pressed', on ? 'true' : 'false');
                o.className = 'gt-show px-3 py-1.5 rounded-full border ' + (on ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-200 hover:border-brand-300');
            });
        });
    });
    // Opening a house from the board opens its details too.
    document.querySelectorAll('.gt-cell').forEach(function (a) {
        a.addEventListener('click', function () {
            var d = document.getElementById(a.getAttribute('href').slice(1));
            if (d) d.open = true;
        });
    });

    var copy = document.getElementById('ln-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('ln-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
