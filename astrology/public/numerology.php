<?php
/**
 * Numerology: today's Universal Day for everyone, the profile form, and (signed
 * in) the person's saved profiles. The form is a GET to numerology-profile.php,
 * so working out a profile never starts a session.
 *
 * POST manages saved profiles (rename, make primary, delete), signed in only.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/numerology-pages.php';

$userId = getCurrentUserId();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireLogin();
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
    } else {
        [$type, $msg] = as_pf_action('as_nu_profiles', (int) $userId, (string) ($_POST['action'] ?? ''), (int) ($_POST['id'] ?? 0), (string) ($_POST['label'] ?? ''));
        setFlash($type, $msg);
    }
    header('Location: ' . url('/numerology.php') . '#my-profiles', true, 303);
    exit;
}

$tz = as_pf_tz($_GET['tz'] ?? '');
$today = as_pf_today($tz);
$cyc = as_nu_cycles(1, 1, $today);   // the universal numbers ignore the birth date
$ud = $cyc['universal_day'];

// Prefill: from the query (a "fix this" link) or from the primary saved birth chart.
$pre = ['d' => (string) ($_GET['d'] ?? ''), 'n' => as_pf_clean($_GET['n'] ?? '', AS_NU_NAME_MAX), 'y' => (string) ($_GET['y'] ?? 'auto')];
if (!as_pf_parse_date($pre['d'])) {
    $pre['d'] = '';
}
if (!in_array($pre['y'], AS_NU_Y_MODES, true)) {
    $pre['y'] = 'auto';
}
$error = isset($_GET['error']) ? 'Please enter a full birth date from ' . AS_PF_MIN_YEAR . ' to today.' : '';

$profiles = [];
$chart = null;
if ($userId) {
    $profiles = as_pf_list('as_nu_profiles', $userId);
    require_once AS_ROOT . '/includes/western-chart.php';
    $chart = as_w_primary_chart($userId);
}

$udTexts = [];
for ($i = 1; $i <= 9; $i++) {
    $udTexts[$i] = as_nu_m('universal_day', $i);
}

$pageTitle = 'Numerology';
require AS_ROOT . '/templates/header.php';
echo as_nu_css();
?>

<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Numerology</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Your numbers</h1>
        <p class="text-gray-600 max-w-xl mx-auto">Pythagorean numerology turns your birth date and birth name into a handful of numbers: your Life Path, Expression, Soul Urge, and more, plus the cycles you are moving through this year.</p>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
    </div>

    <!-- Today's Universal Day, for everyone -->
    <div class="bg-brand-50 border border-brand-100 rounded-2xl p-5 sm:p-6 mb-8 flex gap-5 items-center" id="ud-box">
        <div class="nu-num text-5xl sm:text-6xl font-bold text-brand-700 w-16 text-center flex-shrink-0" id="ud-num"><?= (int) $ud ?></div>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Universal Day &middot; <span id="ud-date"><?= h($today->format('l, F j, Y')) ?></span></p>
            <p class="text-gray-800 mt-1" id="ud-text"><?= h($udTexts[$ud]) ?></p>
            <p class="text-xs text-gray-500 mt-1">The same for everyone today: the digits of today's date, added and reduced. Your own Personal Day is in your profile.</p>
        </div>
    </div>

    <?php if ($chart && $pre['d'] === ''): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-4 mb-4 text-sm text-gray-700 flex flex-col sm:flex-row sm:items-center gap-2 justify-between">
        <span>Use the birth date from your saved chart <strong><?= h($chart['label']) ?></strong> (<?= h(date('M j, Y', strtotime($chart['birth_date']))) ?>)?</span>
        <a href="<?= h(url('/numerology.php') . '?' . http_build_query(['d' => $chart['birth_date'], 'n' => (string) $chart['name']])) ?>#nu-form" class="text-brand-700 font-medium underline whitespace-nowrap">Fill in the form</a>
    </div>
    <?php endif; ?>

    <form method="GET" action="<?= h(url('/numerology-profile.php')) ?>" id="nu-form" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-8 shadow-sm scroll-mt-6">
        <input type="hidden" name="tz" value="">
        <?php if ($error): ?><p class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2"><?= h($error) ?></p><?php endif; ?>
        <div class="mb-5">
            <label for="d" class="block text-sm font-semibold text-gray-900 mb-1">Birth date</label>
            <input type="date" id="d" name="d" required min="<?= AS_PF_MIN_YEAR ?>-01-01" max="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= h($pre['d']) ?>"
                   class="w-full sm:w-64 rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
        </div>
        <div class="mb-5">
            <label for="n" class="block text-sm font-semibold text-gray-900 mb-1">Full birth name <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="n" name="n" maxlength="<?= AS_NU_NAME_MAX ?>" value="<?= h($pre['n']) ?>" autocomplete="name"
                   placeholder="First, middle, and last, as on your birth certificate"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
            <p class="text-xs text-gray-500 mt-1">Use the name you were given at birth, every part of it, even if you go by something else now. Suffixes such as "Jr." count if you type them. Without a name you still get your Life Path, Birthday, life cycles, and today's numbers. The name goes into the profile's link, so leave it out if you plan to share the link.</p>
        </div>

        <details class="mb-6 group" <?= $pre['y'] !== 'auto' ? 'open' : '' ?>>
            <summary class="cursor-pointer text-sm font-medium text-brand-700 hover:text-brand-800">Advanced: how to count the letter Y</summary>
            <fieldset class="mt-3 pl-1">
                <legend class="text-sm text-gray-600 mb-2">Y counts as a vowel when it sounds like one (Lynn, Mary) and as a consonant when another vowel carries the sound (Kay, Joyce) or it starts a name before a vowel (Yolanda). If you know how your name is said and the reading looks off, choose for yourself.</legend>
                <?php foreach (['auto' => 'Read each Y by how it sounds (recommended)', 'vowel' => 'Count every Y as a vowel', 'consonant' => 'Count every Y as a consonant'] as $val => $lab): ?>
                <label class="flex items-center gap-2 text-sm text-gray-800 py-1">
                    <input type="radio" name="y" value="<?= $val ?>" <?= $pre['y'] === $val ? 'checked' : '' ?> class="h-4 w-4 text-brand-600 border-gray-300 focus:ring-brand-500"> <?= h($lab) ?>
                </label>
                <?php endforeach; ?>
            </fieldset>
        </details>

        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition">Show my numbers</button>
    </form>

    <?php if ($userId): ?>
    <section id="my-profiles" class="mt-10 scroll-mt-6">
        <h2 class="text-xl font-bold text-gray-900 mb-1">My profiles</h2>
        <p class="text-sm text-gray-600 mb-4">Save profiles for yourself and the people you care about. Your primary profile's Personal Day shows on your dashboard.</p>
        <?php if (!$profiles): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-6 text-sm text-gray-600">No saved profiles yet. Work one out above, then press <strong>Save this profile</strong> on it.</div>
        <?php endif; ?>
        <div class="space-y-3">
        <?php foreach ($profiles as $r):
            $rp = as_nu_row_params($r);
            if (!$rp) continue;
            $lp = as_nu_compute($rp)['life_path']['value'];
        ?>
            <div class="bg-white rounded-xl border <?= $r['is_primary'] ? 'border-brand-300 ring-1 ring-brand-200' : 'border-gray-200' ?> p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-gray-900"><?= h($r['label']) ?>
                            <?php if ($r['is_primary']): ?><span class="ml-1 align-middle text-xs font-semibold bg-brand-100 text-brand-800 px-2 py-0.5 rounded-full">Primary</span><?php endif; ?>
                        </h3>
                        <p class="text-sm text-gray-600 break-words"><?= $r['full_name'] !== '' ? h($r['full_name']) . ' &middot; ' : '' ?><?= h(date('M j, Y', strtotime($r['birth_date']))) ?> &middot; Life Path <span class="nu-num font-semibold"><?= h(as_nu_fmt($lp)) ?></span></p>
                    </div>
                    <a href="<?= h(as_nu_url($rp)) ?>" class="self-start px-3 py-1.5 rounded-lg bg-brand-600 text-white text-sm hover:bg-brand-700">Open</a>
                </div>
                <div class="mt-3 pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-2 text-sm">
                    <form method="POST" class="flex gap-2 flex-1">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <label class="sr-only" for="nl-<?= (int) $r['id'] ?>">Label</label>
                        <input type="text" id="nl-<?= (int) $r['id'] ?>" name="label" maxlength="60" value="<?= h($r['label']) ?>" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-3 py-1.5">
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
        <p><strong>Your numbers are free and need no account.</strong> Create a free account to save profiles for yourself and others and see your Personal Day on your dashboard.</p>
        <p class="mt-2">
            <a href="<?= h(authUrl('register', url('/numerology.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
            or <a href="<?= h(authUrl('login', url('/numerology.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
        </p>
    </div>
    <?php endif; ?>

    <p class="text-xs text-gray-500 text-center max-w-2xl mx-auto mt-10">Pythagorean numerology, calculated the way most modern numerologists do (the method of Juno Jordan and Florence Campbell), with the letter values first printed by L. Dow Balliett in 1905. Every meaning is written fresh for this site.</p>
</div>

<?= as_pf_tz_fill_script() ?>
<script>
// Recompute the Universal Day for the visitor's own date (the server used <?= h($tz) ?>).
(function () {
    var texts = <?= json_encode($udTexts, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    function sum(n) { var s = 0; while (n > 0) { s += n % 10; n = Math.floor(n / 10); } return s; }
    function red(n, keep) { while (n > 9 && !(keep && (n === 11 || n === 22 || n === 33))) n = sum(n); return n; }
    var now = new Date();
    var uy = red(sum(now.getFullYear()), true);
    var um = red(red(uy, false) + now.getMonth() + 1, false);
    var ud = red(um + now.getDate(), false);
    var shown = <?= (int) $ud ?>;
    var label = now.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    document.getElementById('ud-date').textContent = label;
    if (ud !== shown && texts[ud]) {
        document.getElementById('ud-num').textContent = ud;
        document.getElementById('ud-text').textContent = texts[ud];
    }
})();
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
