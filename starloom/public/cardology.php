<?php
/**
 * Cardology: today's calendar card for everyone, the birth date form, and
 * (signed in) the person's saved profiles. The form is a GET to
 * cardology-profile.php, so working out a profile never starts a session.
 *
 * POST manages saved profiles (rename, make primary, delete), signed in only.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/cardology-pages.php';

$userId = getCurrentUserId();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireLogin();
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } else {
        [$type, $msg] = as_pf_action('as_cd_profiles', (int) $userId, (string) ($_POST['action'] ?? ''), (int) ($_POST['id'] ?? 0), (string) ($_POST['label'] ?? ''));
        setFlash($type, $msg);
    }
    header('Location: ' . url('/cardology.php') . '#my-profiles', true, 303);
    exit;
}

$tz = as_pf_tz($_GET['tz'] ?? '');
$today = as_pf_today($tz);
$todayId = as_cd_birth_card((int) $today->format('n'), (int) $today->format('j'));
$todayCard = as_cd_m_card($todayId);

$pre = as_pf_parse_date($_GET['d'] ?? '') ? (string) $_GET['d'] : '';
$error = isset($_GET['error']) ? 'Please enter a full birth date from ' . AS_PF_MIN_YEAR . ' to today.' : '';

$profiles = [];
$chart = null;
if ($userId) {
    $profiles = as_pf_list('as_cd_profiles', $userId);
    require_once AS_ROOT . '/includes/western-chart.php';
    $chart = as_w_primary_chart($userId);
}

// For the browser-side swap of today's card: id => [name, keywords, url, rendered face].
$deckJs = [];
foreach (as_cd_cards() as $id => $c) {
    $m = as_cd_m_card($id);
    $deckJs[$id] = ['name' => $c['name'], 'kw' => implode(', ', array_slice($m['keywords'] ?? [], 0, 4)), 'url' => as_cd_card_url($id), 'html' => as_cd_img($id, false)];
}

$pageTitle = 'Cardology';
require AS_ROOT . '/templates/header.php';
echo as_cd_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Cardology</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">The cards of your birthday</h1>
        <p class="text-gray-600 max-w-xl mx-auto">An old American system reads an ordinary deck of 52 playing cards as a calendar: 52 weeks, four seasons, thirteen lunar months. Your birthday gives you a birth card, ruling cards, and a new spread of cards every year.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <!-- Today's calendar card, for everyone -->
    <div class="bg-brand-50 border border-brand-100 rounded-2xl p-5 sm:p-6 mb-8 flex gap-5 items-center">
        <a href="<?= h(as_cd_card_url($todayId)) ?>" id="today-link" class="w-24 sm:w-28 flex-shrink-0" aria-label="<?= h($todayCard['name']) ?>">
            <span id="today-img"><?= as_cd_img($todayId, false) ?></span>
        </a>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Today's card &middot; <span id="today-date"><?= h($today->format('l, F j')) ?></span></p>
            <h2 class="text-xl font-bold text-gray-900 mt-1" id="today-name"><?= h($todayCard['name']) ?></h2>
            <p class="text-sm text-gray-600 mt-1" id="today-kw"><?= h(implode(', ', array_slice($todayCard['keywords'], 0, 4))) ?></p>
            <p class="text-xs text-gray-500 mt-2">Olney Richmond's card of the day: the birth card of anyone born on today's date, the same for everyone. Your own daily card is in your profile.</p>
        </div>
    </div>

    <?php if ($chart && $pre === ''): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-4 mb-4 text-sm text-gray-700 flex flex-col sm:flex-row sm:items-center gap-2 justify-between">
        <span>Use the birth date from your saved chart <strong><?= h($chart['label']) ?></strong> (<?= h(date('M j, Y', strtotime($chart['birth_date']))) ?>)?</span>
        <a href="<?= h(url('/cardology.php') . '?d=' . $chart['birth_date']) ?>#cd-form" class="text-brand-700 font-medium underline whitespace-nowrap">Fill in the form</a>
    </div>
    <?php endif; ?>

    <form method="GET" action="<?= h(url('/cardology-profile.php')) ?>" id="cd-form" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm scroll-mt-6">
        <input type="hidden" name="tz" value="">
        <?php if ($error): ?><p class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2"><?= h($error) ?></p><?php endif; ?>
        <label for="d" class="block text-sm font-semibold text-gray-900 mb-1">Birth date</label>
        <input type="date" id="d" name="d" required min="<?= AS_PF_MIN_YEAR ?>-01-01" max="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= h($pre) ?>"
               class="w-full sm:w-64 rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
        <p class="text-xs text-gray-500 mt-1">The month and day give your birth and ruling cards; the year places you in this year's spread and its seven 52-day periods.</p>
        <button type="submit" class="mt-5 w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Show my cards</button>
    </form>

    <?php if ($userId): ?>
    <section id="my-profiles" class="mt-10 scroll-mt-6">
        <h2 class="text-xl font-bold text-gray-900 mb-1">My profiles</h2>
        <p class="text-sm text-gray-600 mb-4">Save profiles for yourself and the people you care about. Your primary profile's current period card shows on your dashboard.</p>
        <?php if (!$profiles): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-6 text-sm text-gray-600">No saved profiles yet. Work one out above, then press <strong>Save this profile</strong> on it.</div>
        <?php endif; ?>
        <div class="space-y-3">
        <?php foreach ($profiles as $r):
            $rp = as_cd_row_params($r);
            if (!$rp) continue;
            $bid = as_cd_birth_card($rp['b']['m'], $rp['b']['d']);
        ?>
            <div class="bg-white rounded-xl border <?= $r['is_primary'] ? 'border-brand-300 ring-1 ring-brand-200' : 'border-gray-200' ?> p-4 sm:p-5">
                <div class="flex items-start gap-3">
                    <div class="w-10 flex-shrink-0"><?= as_cd_img($bid) ?></div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-gray-900"><?= h($r['label']) ?>
                            <?php if ($r['is_primary']): ?><span class="ml-1 align-middle text-xs font-semibold bg-brand-100 text-brand-800 px-2 py-0.5 rounded-full">Primary</span><?php endif; ?>
                        </h3>
                        <p class="text-sm text-gray-600"><?= h(date('M j, Y', strtotime($r['birth_date']))) ?> &middot; <?= h(as_cd_card_name($bid)) ?></p>
                    </div>
                    <a href="<?= h(as_cd_url($rp)) ?>" class="px-3 py-1.5 rounded-lg bg-brand-600 text-white text-sm hover:bg-brand-700">Open</a>
                </div>
                <div class="mt-3 pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-2 text-sm">
                    <form method="POST" class="flex gap-2 flex-1">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <label class="sr-only" for="cl-<?= (int) $r['id'] ?>">Label</label>
                        <input type="text" id="cl-<?= (int) $r['id'] ?>" name="label" maxlength="60" value="<?= h($r['label']) ?>" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-3 py-1.5">
                        <button class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50">Rename</button>
                    </form>
                    <div class="flex gap-2">
                        <?php if (!$r['is_primary']): ?>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="primary">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 whitespace-nowrap">Make primary</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm(<?= h(json_encode('Delete the profile "' . $r['label'] . '"? This cannot be undone.')) ?>);">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </section>
    <?php else: ?>
    <div class="mt-6 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Your cards are free and need no account.</strong> Create a free account to save profiles for yourself and others and see your current period card on your dashboard.</p>
        <p class="mt-2">
            <a href="<?= h(authUrl('register', url('/cardology.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
            or <a href="<?= h(authUrl('login', url('/cardology.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
        </p>
    </div>
    <?php endif; ?>

    <p class="text-center mt-8">
        <a href="<?= h(url('/cardology-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 52 cards and the Joker &rarr;</a>
    </p>
    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto mt-6">The method is Olney H. Richmond's, from <em>The Mystic Test Book</em> (1893), in the form Robert Lee Camp later made popular. Card meanings are written fresh for this site.</p>
</div>

<?= as_pf_tz_fill_script() ?>
<script>
// Show the card for the visitor's own date (the server used <?= h($tz) ?>).
(function () {
    var deck = <?= json_encode($deckJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;
    var order = [];
    ['H', 'C', 'D', 'S'].forEach(function (s) { ['A','2','3','4','5','6','7','8','9','10','J','Q','K'].forEach(function (r) { order.push(r + s); }); });
    var now = new Date();
    var v = 55 - (2 * (now.getMonth() + 1) + now.getDate());
    var id = v === 0 ? 'JOKER' : order[v - 1];
    document.getElementById('today-date').textContent = now.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });
    if (id && id !== <?= json_encode($todayId) ?> && deck[id]) {
        var c = deck[id];
        var link = document.getElementById('today-link');
        link.href = c.url; link.setAttribute('aria-label', c.name);
        document.getElementById('today-img').innerHTML = c.html;
        document.getElementById('today-name').textContent = c.name;
        document.getElementById('today-kw').textContent = c.kw;
    }
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
