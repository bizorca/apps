<?php
/**
 * One numerology profile, rendered from the URL (no session, no account):
 *
 *   ?d=1988-07-04&n=Lynn+Bryant+Kay&y=auto&tz=America/Chicago
 *
 * POST saves it. Signed in: saved now. Signed out: held in the session as
 * as_pending_numerology and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/numerology-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $p = as_nu_params($_POST)['params'];
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($p ? as_nu_url($p) : url('/numerology.php')), true, 303);
        exit;
    }
    if (!$p) {
        setFlash('error', 'That profile could not be saved because its birth date is not valid.');
        header('Location: ' . url('/numerology.php'), true, 303);
        exit;
    }
    $label = as_pf_clean($_POST['label'] ?? '', 60);
    $postTz = ($_POST['tz'] ?? '') !== '' ? as_pf_tz($_POST['tz']) : '';
    $back = as_nu_url($p) . ($postTz !== '' ? '&tz=' . rawurlencode($postTz) : '');
    $userId = getCurrentUserId();
    if (!$userId) {
        tl_session(true);
        $_SESSION['as_pending_numerology'] = ['d' => $p['b']['iso'], 'n' => $p['n'], 'y' => $p['y'], 'label' => $label];
        $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
        header('Location: ' . authUrl($page, $back), true, 303);
        exit;
    }
    $id = as_nu_save($userId, $p, $label);
    if ($id === 0) {
        setFlash('error', 'You have reached the limit of ' . AS_PF_MAX . ' saved profiles. Delete one under My profiles to save another.');
    } else {
        setFlash('success', 'Profile saved. Rename it or make it your primary profile under <a class="underline" href="' . h(url('/numerology.php') . '#my-profiles') . '">My profiles</a>.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── compute ───── */

$parsed = as_nu_params($_GET);
if (!$parsed['params']) {
    header('Location: ' . url('/numerology.php') . '?error=date', true, 303);
    exit;
}
$p = $parsed['params'];
$b = $p['b'];
$pr = as_nu_compute($p);
$hasName = $pr['expression'] !== null;
$tz = as_pf_tz($_GET['tz'] ?? '');
$tzGiven = isset($_GET['tz']);
$today = as_pf_today($tz);
$cyc = as_nu_cycles($b['m'], $b['d'], $today);
$age = as_pf_age($b, $today);
$debts = as_nu_debts($pr);
$saved = ($uid = getCurrentUserId()) ? as_nu_find_saved($uid, $p) : null;
$shareUrl = APP_URL . as_nu_url($p);
$birthLabel = (new DateTimeImmutable($b['iso']))->format('F j, Y');

$pageTitle = $p['n'] !== '' ? 'Numerology for ' . $p['n'] : 'Numerology profile';
require AS_ROOT . '/templates/header.php';
echo as_nu_css();
if (!$tzGiven) {
    echo as_pf_tz_script();
}

/** One core-number card. */
function nu_card(string $key, array $block): void
{
    [$title, $aka, $from] = AS_NU_CORE[$key];
    $isBirthday = $key === 'birthday';
    $shown = $isBirthday ? as_nu_fmt_birthday($block) : as_nu_fmt((int) $block['value']);
    $kwNum = $isBirthday ? (int) $block['reduced'] : (int) $block['value'];
    $text = as_nu_m($key, (int) $block['value']);
    ?>
    <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 flex flex-col">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-lg font-bold text-gray-900"><?= h($title) ?><?php if ($aka): ?> <span class="text-sm font-normal text-gray-500">(<?= h($aka) ?>)</span><?php endif; ?></h3>
                <p class="text-xs text-gray-500 mt-0.5"><?= h($from) ?></p>
            </div>
            <div class="text-right flex-shrink-0">
                <div class="nu-num text-4xl font-bold text-brand-700 leading-none"><?= h($shown) ?></div>
                <?php if (!empty($block['master'])): ?><div class="text-[11px] font-semibold uppercase tracking-wider text-violet-700 mt-1">Master number</div><?php endif; ?>
            </div>
        </div>
        <div class="flex flex-wrap gap-1.5 mt-3">
            <?php foreach (as_nu_keywords($kwNum) as $k): ?>
            <span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
            <?php endforeach; ?>
        </div>
        <p class="text-sm text-gray-700 leading-relaxed mt-3"><?= h($text) ?></p>
        <?php if (!empty($block['karmic_debt'])): ?>
        <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5 mt-3">Karmic Debt <?= (int) $block['karmic_debt'] ?> appears on the way to this number. <a href="#karmic" class="underline">What that means</a></p>
        <?php endif; ?>
        <div class="nu-math mt-3 text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 font-mono break-words leading-relaxed"><?= as_nu_steps_html((string) $block['steps']) ?></div>
    </section>
    <?php
}
?>

<div class="max-w-5xl mx-auto" id="nu-root">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Numerology &middot; born <?= h($birthLabel) ?></p>
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 break-words"><?= $p['n'] !== '' ? h($p['n']) : 'Your numbers' ?></h1>
        <?php if ($saved): ?><p class="text-sm text-brand-700 mt-1">Saved as <strong><?= h($saved['label']) ?></strong></p><?php endif; ?>
        <p class="text-sm text-gray-500 mt-2 italic">For reflection, not prediction.</p>
        <div class="mt-4 flex flex-wrap justify-center gap-3 text-sm">
            <button type="button" id="math-toggle" aria-pressed="false" class="js-only bg-white border border-brand-300 text-brand-700 px-4 py-1.5 rounded-lg font-medium hover:bg-brand-50">Show the math</button>
            <a href="<?= h(url('/numerology.php') . '?' . as_nu_query($p)) ?>#nu-form" class="px-4 py-1.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Change details</a>
        </div>
    </div>

    <!-- Today -->
    <section class="bg-brand-50 border border-brand-100 rounded-2xl p-5 sm:p-6 mb-8">
        <h2 class="text-lg font-bold text-gray-900">Today, <?= h($today->format('l, F j, Y')) ?></h2>
        <p class="text-xs text-gray-500 mb-4">Time zone: <?= h($tz) ?>. Your Personal Year runs from January 1 to December 31.</p>
        <div class="grid sm:grid-cols-3 gap-4">
            <?php foreach (['personal_year' => 'Personal Year', 'personal_month' => 'Personal Month', 'personal_day' => 'Personal Day'] as $k => $lab): ?>
            <div class="bg-white rounded-xl border border-brand-100 p-4">
                <div class="flex items-baseline justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-700"><?= h($lab) ?></span>
                    <span class="nu-num text-3xl font-bold text-brand-700"><?= h(as_nu_fmt((int) $cyc[$k])) ?></span>
                </div>
                <p class="text-sm text-gray-700 mt-2"><?= h(as_nu_m($k, (int) $cyc[$k])) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="nu-math mt-4 text-xs text-gray-600 font-mono leading-relaxed">
            Personal Year = birth month <?= as_nu_reduce($b['m'], false) ?> + birth day <?= as_nu_reduce($b['d'], false) ?> + this year <?= as_nu_reduce((int) $today->format('Y'), false) ?>, reduced = <?= (int) $cyc['personal_year'] ?><br>
            Personal Month = <?= as_nu_reduce((int) $cyc['personal_year'], false) ?> + month <?= (int) $today->format('n') ?>, reduced = <?= (int) $cyc['personal_month'] ?><br>
            Personal Day = <?= (int) $cyc['personal_month'] ?> + day <?= (int) $today->format('j') ?>, reduced = <?= (int) $cyc['personal_day'] ?>
        </div>
        <p class="text-xs text-gray-500 mt-3">Universal Day <?= (int) $cyc['universal_day'] ?>, the same for everyone: <?= h(as_nu_m('universal_day', (int) $cyc['universal_day'])) ?></p>
    </section>

    <!-- Core numbers -->
    <h2 class="text-xl font-bold text-gray-900 mb-3">Core numbers</h2>
    <div class="grid md:grid-cols-2 gap-4 mb-4">
        <?php nu_card('life_path', $pr['life_path']); ?>
        <?php nu_card('birthday', $pr['birthday']); ?>
        <?php if ($hasName): ?>
            <?php nu_card('expression', $pr['expression']); ?>
            <?php if ($pr['soul_urge']) nu_card('soul_urge', $pr['soul_urge']); ?>
            <?php if ($pr['personality']) nu_card('personality', $pr['personality']); ?>
            <?php nu_card('maturity', $pr['maturity']); ?>
        <?php endif; ?>
    </div>

    <?php if ($hasName): ?>
    <p class="text-xs text-gray-500 mb-8">Name used: <span class="font-mono"><?= h($pr['name_used']) ?></span><?php if (as_nu_has_y($pr)): ?>, with <?= h(as_nu_y_label($p['y'])) ?>.
        Try it with
        <?php $alts = array_values(array_diff(AS_NU_Y_MODES, [$p['y']])); foreach ($alts as $i => $alt): ?><?= $i ? ' or ' : '' ?><a class="underline text-brand-700" href="<?= h(url('/numerology-profile.php') . '?' . as_nu_query(['b' => $b, 'n' => $p['n'], 'y' => $alt], $tzGiven ? $tz : '')) ?>"><?= h(as_nu_y_label($alt)) ?></a><?php endforeach; ?>.
        <?php else: ?>.<?php endif; ?>
        Each name is added and reduced on its own, keeping 11, 22, and 33, and then the names are added together.</p>
    <?php else: ?>
    <div class="bg-white border-2 border-dashed border-brand-200 rounded-xl p-5 sm:p-6 mb-8">
        <h3 class="font-bold text-gray-900">Add your birth name to see the rest</h3>
        <p class="text-sm text-gray-700 mt-1">Your full birth name unlocks four more core numbers: <strong>Expression</strong> (your talents), <strong>Soul Urge</strong> (what you want most), <strong>Personality</strong> (how others see you), and <strong>Maturity</strong> (who you grow into). It also shows your <strong>Karmic Lessons</strong>, your <strong>Hidden Passion</strong>, and any karmic debt in your name.</p>
        <form method="GET" action="<?= h(url('/numerology-profile.php')) ?>" class="mt-4 flex flex-col sm:flex-row gap-2">
            <input type="hidden" name="d" value="<?= h($b['iso']) ?>">
            <?php if ($tzGiven): ?><input type="hidden" name="tz" value="<?= h($tz) ?>"><?php endif; ?>
            <label for="add-n" class="sr-only">Full birth name</label>
            <input type="text" id="add-n" name="n" maxlength="<?= AS_NU_NAME_MAX ?>" required placeholder="Full name as on your birth certificate" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-3 py-2">
            <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg font-semibold hover:bg-brand-700">Add my name</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Karmic debts, lessons, hidden passion -->
    <div class="grid md:grid-cols-2 gap-4 mb-8">
        <section id="karmic" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 scroll-mt-6">
            <h2 class="text-lg font-bold text-gray-900">Karmic debt</h2>
            <p class="text-xs text-gray-500 mb-3">13, 14, 16, or 19 showing up on the way to a core number, or as your birthday.</p>
            <?php if (!$debts): ?>
            <p class="text-sm text-gray-700">No karmic debt numbers appear in <?= $hasName ? 'your chart' : 'your birth date' ?>.</p>
            <?php endif; ?>
            <?php foreach ($debts as $debt): ?>
            <div class="mt-3 first:mt-0">
                <p class="font-semibold text-gray-900"><span class="nu-num text-xl text-amber-700"><?= (int) $debt['number'] ?></span> <span class="text-sm font-normal text-gray-500">in your <?= h(implode(', ', $debt['where'])) ?></span></p>
                <p class="text-sm text-gray-700 mt-1"><?= h(as_nu_m('karmic_debt', $debt['number'])) ?></p>
            </div>
            <?php endforeach; ?>
        </section>

        <?php if ($hasName): ?>
        <section class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Karmic lessons</h2>
            <p class="text-xs text-gray-500 mb-3">Numbers that no letter in your name carries: skills you are here to build.</p>
            <?php if (!$pr['karmic_lessons']): ?>
            <p class="text-sm text-gray-700">Every number from 1 to 9 appears in your name, so there are no karmic lessons to name.</p>
            <?php endif; ?>
            <?php foreach ($pr['karmic_lessons'] as $n): ?>
            <p class="text-sm text-gray-700 mt-2"><span class="nu-num font-bold text-brand-700 text-base mr-1"><?= (int) $n ?></span> <?= h(as_nu_m('karmic_lesson', $n)) ?></p>
            <?php endforeach; ?>

            <h2 class="text-lg font-bold text-gray-900 mt-6">Hidden passion</h2>
            <p class="text-xs text-gray-500 mb-1">The number your name's letters carry most often.</p>
            <?php foreach ($pr['hidden_passion'] as $n): ?>
            <p class="text-sm text-gray-700 mt-2"><span class="nu-num font-bold text-brand-700 text-base mr-1"><?= (int) $n ?></span> <?= h(as_nu_m('hidden_passion', $n)) ?></p>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </div>

    <!-- Pinnacles and Challenges -->
    <section class="mb-8">
        <h2 class="text-xl font-bold text-gray-900">Pinnacles and challenges</h2>
        <p class="text-sm text-gray-600 mb-4">Four long chapters of life. Each has a Pinnacle, the opportunity of that stretch, and a Challenge, the lesson that keeps asking for attention. You are <?= (int) $age ?> now.</p>
        <ol class="grid md:grid-cols-4 gap-3">
            <?php foreach ($pr['pinnacles'] as $i => $pin):
                $ch = $pr['challenges'][$i];
                $now = $age >= $pin['from_age'] && ($pin['to_age'] === null || $age <= $pin['to_age']);
                $from = $b['y'] + $pin['from_age'];
            ?>
            <li class="rounded-xl border p-4 <?= $now ? 'border-brand-400 bg-brand-50 ring-1 ring-brand-300' : 'border-gray-200 bg-white' ?>">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500"><?= ['First', 'Second', 'Third', 'Fourth'][$i] ?></span>
                    <?php if ($now): ?><span class="text-xs font-semibold bg-brand-600 text-white rounded-full px-2 py-0.5">Now</span><?php endif; ?>
                </div>
                <p class="text-sm font-semibold text-gray-900 mt-1">Ages <?= (int) $pin['from_age'] ?><?= $pin['to_age'] === null ? ' on' : '&ndash;' . (int) $pin['to_age'] ?></p>
                <p class="text-xs text-gray-500"><?= $from ?><?= $pin['to_age'] === null ? ' onward' : '&ndash;' . ($b['y'] + $pin['to_age'] + 1) ?></p>
                <p class="mt-3 text-sm"><span class="text-gray-500">Pinnacle</span> <span class="nu-num text-2xl font-bold text-brand-700 ml-1"><?= h(as_nu_fmt((int) $pin['value'])) ?></span></p>
                <p class="text-sm text-gray-700 mt-1"><?= h(as_nu_m('pinnacle', (int) $pin['value'])) ?></p>
                <p class="mt-3 text-sm"><span class="text-gray-500">Challenge</span> <span class="nu-num text-2xl font-bold text-gray-700 ml-1"><?= (int) $ch['value'] ?></span></p>
                <p class="text-sm text-gray-700 mt-1"><?= h(as_nu_m('challenge', (int) $ch['value'])) ?></p>
                <p class="nu-math text-xs text-gray-500 font-mono mt-2">Pinnacle <?= h($pin['steps']) ?>; Challenge <?= h($ch['steps']) ?></p>
            </li>
            <?php endforeach; ?>
        </ol>
        <p class="nu-math text-xs text-gray-500 mt-2">Month, day, and year are each reduced to a single digit first (<?= as_nu_reduce($b['m'], false) ?>, <?= as_nu_reduce($b['d'], false) ?>, <?= as_nu_reduce($b['y'], false) ?>). The first chapter ends at 36 minus your single-digit Life Path (<?= as_nu_reduce((int) $pr['life_path']['value'], false) ?>); the next two last nine years each.</p>
    </section>

    <!-- Save and share -->
    <div class="max-w-3xl mx-auto space-y-6">
        <?php if (!$saved): ?>
        <form method="POST" action="<?= h(url('/numerology-profile.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="tz" value="<?= $tzGiven ? h($tz) : '' ?>">
            <input type="hidden" name="d" value="<?= h($b['iso']) ?>">
            <input type="hidden" name="n" value="<?= h($p['n']) ?>">
            <input type="hidden" name="y" value="<?= h($p['y']) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this profile</h2>
            <p class="text-sm text-gray-600 mt-1">Your numbers are free and need no account. Create a free account to save profiles for yourself and others, labeled any way you like, and see your Personal Day on your dashboard.</p>
            <label for="label" class="block text-sm font-semibold text-gray-900 mt-4 mb-1">Label <span class="font-normal text-gray-500">(optional)</span></label>
            <input type="text" id="label" name="label" maxlength="60" placeholder="Me, Partner, Mom..." class="w-full sm:w-72 rounded-lg border border-gray-300 px-3 py-2">
            <div class="flex flex-col sm:flex-row gap-3 mt-4">
                <?php if (isLoggedIn()): ?>
                    <button type="submit" class="bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Save this profile</button>
                <?php else: ?>
                    <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-700 transition">Create a free account and save</button>
                    <button type="submit" name="then" value="login" class="bg-white border border-brand-300 text-brand-700 px-6 py-2.5 rounded-lg font-semibold hover:bg-brand-50 transition">Sign in and save</button>
                <?php endif; ?>
            </div>
        </form>
        <?php endif; ?>

        <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-gray-900 mb-2">Link to this profile</h2>
            <p class="text-sm text-gray-600 mb-3">The birth date<?= $p['n'] !== '' ? ' and name are' : ' is' ?> in the link itself, so you can bookmark it or send it to someone.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="nu-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this profile">
                <button type="button" id="nu-copy" class="js-only bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/numerology.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Work out another profile</a>
            <a href="<?= h(url('/cardology-profile.php') . '?d=' . $b['iso']) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Cardology for this birth date</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/numerology.php')) ?>#my-profiles" class="text-brand-600 hover:text-brand-700 font-medium">My profiles</a><?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('nu-root');
    var t = document.getElementById('math-toggle');
    if (t) t.addEventListener('click', function () {
        var on = root.classList.toggle('show-math');
        t.setAttribute('aria-pressed', on ? 'true' : 'false');
        t.textContent = on ? 'Hide the math' : 'Show the math';
    });
    var copy = document.getElementById('nu-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('nu-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?= as_pf_tz_fill_script() ?>
<?php require AS_ROOT . '/templates/footer.php'; ?>
