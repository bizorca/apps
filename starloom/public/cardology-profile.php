<?php
/**
 * One cardology profile, rendered from the URL (no session, no account):
 *
 *   ?d=1988-07-04&tz=America/Chicago
 *
 * Birth card, ruling cards, karma cards, the Life Spread cards, this year's
 * spread with its seven 52-day periods, and today's cards. POST saves it.
 * Signed in: saved now. Signed out: held in the session as
 * as_pending_cardology and claimed by auth-return.php after sign-in.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/cardology-pages.php';

/* ─────────────────────────────────────────────────────────────── save ───── */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $p = as_cd_params($_POST)['params'];
    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try saving again.');
        header('Location: ' . ($p ? as_cd_url($p) : url('/cardology.php')), true, 303);
        exit;
    }
    if (!$p) {
        setFlash('error', 'That profile could not be saved because its birth date is not valid.');
        header('Location: ' . url('/cardology.php'), true, 303);
        exit;
    }
    $label = as_pf_clean($_POST['label'] ?? '', 60);
    $postTz = ($_POST['tz'] ?? '') !== '' ? as_pf_tz($_POST['tz']) : '';
    $back = as_cd_url($p) . ($postTz !== '' ? '&tz=' . rawurlencode($postTz) : '');
    $userId = getCurrentUserId();
    if (!$userId) {
        tl_session(true);
        $_SESSION['as_pending_cardology'] = ['d' => $p['b']['iso'], 'label' => $label];
        $page = ($_POST['then'] ?? '') === 'login' ? 'login' : 'register';
        header('Location: ' . authUrl($page, $back), true, 303);
        exit;
    }
    $id = as_cd_save($userId, $p, $label);
    if ($id === 0) {
        setFlash('error', 'You have reached the limit of ' . AS_PF_MAX . ' saved profiles. Delete one under My profiles to save another.');
    } else {
        setFlash('success', 'Profile saved. Rename it or make it your primary profile under <a class="underline" href="' . h(url('/cardology.php') . '#my-profiles') . '">My profiles</a>.');
    }
    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── compute ───── */

$p = as_cd_params($_GET)['params'];
if (!$p) {
    header('Location: ' . url('/cardology.php') . '?error=date', true, 303);
    exit;
}
$b = $p['b'];
$tzGiven = isset($_GET['tz']);
$tz = as_pf_tz($_GET['tz'] ?? '');
$today = as_pf_today($tz);
if ($today->format('Y-m-d') < $b['iso']) {
    $today = new DateTimeImmutable($b['iso']); // born "tomorrow" in this zone: start on the birthday
}

$prof = as_cd_profile($b['m'], $b['d']);
$birth = $prof['birth'];
$isJoker = $birth === 'JOKER';
$bm = as_cd_m_card($birth);
$card = as_cd_cards()[$birth];
$cur = as_cd_current($b['y'], $b['m'], $b['d'], $today);
$yr = $cur['spread'];
$daily = as_cd_daily($birth, $today, new DateTimeImmutable($b['iso']));
$signs = as_cd_signs_for_date($b['m'], $b['d']);
$saved = ($uid = getCurrentUserId()) ? as_cd_find_saved($uid, $p) : null;
$shareUrl = APP_URL . as_cd_url($p);
$birthLabel = (new DateTimeImmutable($b['iso']))->format('F j, Y');

/** "Jul 4 - Aug 24, 2026" or "Dec 1, 2026 - Jan 21, 2027". */
function cd_range(string $from, string $to): string
{
    $a = new DateTimeImmutable($from);
    $z = new DateTimeImmutable($to);
    return $a->format('Y') === $z->format('Y')
        ? $a->format('M j') . ' &ndash; ' . $z->format('M j, Y')
        : $a->format('M j, Y') . ' &ndash; ' . $z->format('M j, Y');
}

$pageTitle = 'Cardology: ' . $card['name'];
require AS_ROOT . '/templates/header.php';
echo as_cd_css();
if (!$tzGiven) {
    echo as_pf_tz_script();
}
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Cardology &middot; born <?= h($birthLabel) ?></p>
        <?php if ($saved): ?><p class="text-sm text-brand-700">Saved as <strong><?= h($saved['label']) ?></strong></p><?php endif; ?>
        <p class="text-sm text-gray-500 mt-1 italic">For reflection, not prediction.</p>
    </div>

    <!-- Birth card -->
    <section class="grid md:grid-cols-[minmax(0,280px)_1fr] gap-6 md:gap-10 mb-10">
        <div class="max-w-[220px] sm:max-w-[280px] mx-auto md:mx-0 w-full"><?= as_cd_img($birth, false) ?></div>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Your birth card</p>
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mt-1"><?= h($card['name']) ?></h1>
            <p class="text-sm text-gray-500 mt-1">Solar value <?= (int) $prof['solar_value'] ?><?php if (!$isJoker && $prof['life_spread_position']): ?> &middot; sits at <?= h($prof['life_spread_position']['label']) ?> in the Life Spread<?php endif; ?></p>
            <div class="flex flex-wrap gap-1.5 mt-3">
                <?php foreach ($bm['keywords'] as $k): ?>
                <span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
                <?php endforeach; ?>
            </div>
            <p class="text-gray-700 leading-relaxed mt-4"><?= h($bm['as_birth_card']) ?></p>
            <p class="text-sm text-gray-600 mt-3"><span class="font-semibold text-gray-800">The shadow side.</span> <?= h($bm['shadow']) ?></p>
            <?php if ($prof['family'] === 'fixed'): ?>
            <p class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-4 py-3 mt-4 text-gray-700">The <?= h($card['name']) ?> is one of three <strong>fixed cards</strong>, with the <?= h(implode(' and the ', array_map('as_cd_card_name', array_values(array_diff(AS_CD_FIXED, [$birth]))))) ?>. Fixed cards never move when the deck is laid out year after year, so they have no karma cards and no Environment or Displacement cards. People with fixed cards are often known for being steady and hard to budge.</p>
            <?php elseif ($prof['family'] === 'semi-fixed'): ?>
            <p class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-4 py-3 mt-4 text-gray-700">The <?= h($card['name']) ?> is <strong>semi-fixed</strong>: it trades places with the <a class="underline" href="<?= h(as_cd_card_url($prof['semi_fixed_partner'])) ?>"><?= h(as_cd_card_name($prof['semi_fixed_partner'])) ?></a> each year, and the two cards are each other's karma cards.</p>
            <?php endif; ?>
            <?php if ($isJoker): ?>
            <p class="text-sm bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 mt-4 text-amber-900"><strong>The Joker rule.</strong> December 31 is the only birthday with a solar value of zero, so it gets the Joker. Richmond left the Joker out when he laid out the deck, so it has no place in the Life Spread, no karma cards, and no yearly or 52-day cards. It rules itself, and today's calendar card below still applies to you as it does to everyone.</p>
            <?php endif; ?>
            <p class="mt-4"><a href="<?= h(as_cd_card_url($birth)) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">More about this card &rarr;</a></p>
        </div>
    </section>

    <!-- Ruling cards -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900">Ruling card<?= count($prof['ruling_detail']) > 1 ? 's' : '' ?></h2>
        <p class="text-sm text-gray-600 mb-4">The card of the planet that rules your sun sign, found by stepping forward from your birth card in the Life Spread. It describes the personality you lead with.</p>
        <?php if ($prof['cusp']): ?>
        <p class="text-sm bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 mb-4 text-amber-900"><strong>Born on a cusp.</strong> The Sun moves from <?= h($signs[0]) ?> into <?= h($signs[1]) ?> on <?= h($signs[1] === as_cd_sun_sign($b['m'], $b['d']) ? 'your birthday' : 'the day after your birthday') ?> or a day to either side, depending on the year. So this site gives you the ruling card of both signs, as Robert Lee Camp's method does for cusp birthdays.</p>
        <?php endif; ?>
        <div class="grid sm:grid-cols-2 gap-4">
            <?php foreach ($prof['ruling_detail'] as $r):
                $rm = as_cd_m_card($r['card']);
            ?>
            <div class="bg-white border border-gray-200 rounded-xl p-5 flex gap-4">
                <a href="<?= h(as_cd_card_url($r['card'])) ?>" class="w-20 sm:w-24 flex-shrink-0"><?= as_cd_img($r['card']) ?></a>
                <div class="min-w-0">
                    <h3 class="font-bold text-gray-900"><?= h(as_cd_card_name($r['card'])) ?></h3>
                    <p class="text-xs text-gray-500"><?= h($r['sign']) ?><?= $r['planet'] ? ', ruled by ' . h($r['planet']) : '' ?></p>
                    <p class="text-sm text-gray-700 mt-2"><?= h($rm['as_ruling_card']) ?></p>
                    <?php if (in_array($r['planet'], ['Sun', 'Moon'], true)): ?>
                    <p class="text-xs text-gray-500 mt-2"><?= h((string) as_cd_m_planet($r['planet'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!$isJoker): ?>
    <!-- Karma cards -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900">Karma cards</h2>
        <?php if (!$prof['karma']['displaces']): ?>
        <p class="text-sm text-gray-600">Fixed cards stay in their own place, so they displace no card and no card displaces them. There are no karma cards for the <?= h($card['name']) ?>.</p>
        <?php else: ?>
        <p class="text-sm text-gray-600 mb-4">Two cards tied to yours by the way the deck moves from its natural order into the Life Spread. People with these birth cards often turn up in your life.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <?php foreach ([['displaces', 'First karma card: a challenge', 'Your birth card takes this card\'s place in the Life Spread. Its themes are the ones you are asked to work through, in yourself and with people who carry it.'],
                            ['displaced_by', 'Second karma card: a gift', 'This card sits in your birth card\'s natural place. Its themes tend to come to you as help, often through people who carry it.']] as [$k, $title, $why]):
                $kid = $prof['karma'][$k][0];
                $km = as_cd_m_card($kid);
            ?>
            <div class="bg-white border border-gray-200 rounded-xl p-5 flex gap-4">
                <a href="<?= h(as_cd_card_url($kid)) ?>" class="w-20 sm:w-24 flex-shrink-0"><?= as_cd_img($kid) ?></a>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-600"><?= h($title) ?></p>
                    <h3 class="font-bold text-gray-900 mt-0.5"><?= h(as_cd_card_name($kid)) ?></h3>
                    <p class="text-xs text-gray-500 mt-1"><?= h(implode(', ', array_slice($km['keywords'], 0, 4))) ?></p>
                    <p class="text-sm text-gray-700 mt-2"><?= h($why) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Life Spread cards -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900">Your Life Spread cards</h2>
        <p class="text-sm text-gray-600 mb-4">The cards that follow yours in the Life Spread, one for each planet. They are the backdrop for your whole life, the way the yearly cards below color a single year. The Moon card sits just before yours.</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-10 gap-3">
            <?php foreach ($prof['life_cards'] as $planet => $cid): ?>
            <?= as_cd_tile($cid, ucfirst($planet)) ?>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- This year -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900">This year: age <?= (int) $cur['age'] ?></h2>
        <p class="text-sm text-gray-600 mb-4">Your cardology year runs from birthday to birthday, <?= cd_range($cur['year_start'], $cur['year_end']) ?>. Each year the deck is laid out again and your birth card lands among new neighbors.<?php if ($b['m'] === 2 && $b['d'] === 29): ?> Born on February 29, you take February 28 as your birthday in years without a leap day, so your year and its periods start then.<?php endif; ?></p>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php
            $yearCards = [
                ['Long Range', $yr['long_range'], 'From your seven-year spread for ages ' . $yr['seven_year']['ages'][0] . '-' . $yr['seven_year']['ages'][1] . '.'],
                ['Pluto', $yr['pluto'], ''],
                ['Result', $yr['result'], ''],
                ['Environment', $yr['environment'], ''],
                ['Displacement', $yr['displacement'], ''],
            ];
            foreach ($yearCards as [$pos, $cid, $extra]):
                if (!$cid) continue;
                $cm = as_cd_m_card($cid);
            ?>
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <div class="flex gap-4">
                    <a href="<?= h(as_cd_card_url($cid)) ?>" class="w-16 sm:w-20 flex-shrink-0"><?= as_cd_img($cid) ?></a>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-600"><?= h($pos) ?></p>
                        <h3 class="font-bold text-gray-900 mt-0.5"><?= h(as_cd_card_name($cid)) ?></h3>
                        <p class="text-xs text-gray-500 mt-1"><?= h((string) as_cd_m_planet($pos)) ?></p>
                    </div>
                </div>
                <p class="text-sm text-gray-700 mt-3"><?= h($cm['in_period']) ?></p>
                <?php if ($extra): ?><p class="text-xs text-gray-500 mt-2"><?= h($extra) ?></p><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($prof['family'] === 'fixed'): ?>
        <p class="text-xs text-gray-500 mt-3">As a fixed card, yours has no Environment or Displacement card.</p>
        <?php endif; ?>
    </section>

    <!-- 52-day periods -->
    <section class="mb-10">
        <h2 class="text-xl font-bold text-gray-900">The seven 52-day periods</h2>
        <p class="text-sm text-gray-600 mb-4">Your year splits into seven periods of 52 days, one per planet, starting on your birthday. The last runs to the day before your next birthday.</p>
        <ol class="space-y-3">
            <?php foreach ($yr['periods'] as $per):
                $isNow = $cur['period'] && $cur['period']['planet'] === $per['planet'];
                $pm = as_cd_m_card($per['card']);
            ?>
            <li class="rounded-xl border p-4 <?= $isNow ? 'border-brand-400 bg-brand-50 ring-1 ring-brand-300' : 'border-gray-200 bg-white' ?>">
                <details <?= $isNow ? 'open' : '' ?>>
                    <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer flex items-center gap-4">
                        <span class="w-12 sm:w-14 flex-shrink-0"><?= as_cd_img($per['card']) ?></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-x-2">
                                <span class="font-bold text-gray-900"><?= h($per['planet']) ?></span>
                                <?php if ($isNow): ?><span class="text-xs font-semibold bg-brand-600 text-white rounded-full px-2 py-0.5">Now</span><?php endif; ?>
                            </span>
                            <span class="block text-sm text-gray-800"><?= h(as_cd_card_name($per['card'])) ?></span>
                            <span class="block text-xs text-gray-500"><?= cd_range($per['start_date'], $per['end_date']) ?> &middot; <?= (int) $per['days'] ?> days</span>
                        </span>
                        <span class="text-xs text-brand-700 flex-shrink-0">Read</span>
                    </summary>
                    <div class="mt-3 sm:pl-[4.5rem] text-sm text-gray-700 space-y-2">
                        <p><?= h($pm['in_period']) ?></p>
                        <p class="text-xs text-gray-500"><?= h((string) as_cd_m_planet($per['planet'])) ?></p>
                    </div>
                </details>
            </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php endif; ?>

    <!-- Today -->
    <section class="mb-10 bg-brand-50 border border-brand-100 rounded-2xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900">Today, <?= h($today->format('l, F j, Y')) ?></h2>
        <p class="text-xs text-gray-500 mb-4">Time zone: <?= h($tz) ?>.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <?php if ($daily['personal']): $dc = $daily['personal']['card']; ?>
            <div class="bg-white rounded-xl border border-brand-100 p-4 flex gap-4">
                <a href="<?= h(as_cd_card_url($dc)) ?>" class="w-16 flex-shrink-0"><?= as_cd_img($dc) ?></a>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Your daily card</p>
                    <h3 class="font-bold text-gray-900"><?= h(as_cd_card_name($dc)) ?></h3>
                    <p class="text-xs text-gray-500"><?= h($daily['personal']['weekday']) ?>, the <?= h($daily['personal']['planet']) ?> day of this week's spread</p>
                    <p class="text-xs text-gray-500 mt-2"><strong>A modern convention.</strong> Daily cards are not part of Richmond's or Camp's published method. This one follows the method free calculators use: each week of your life moves to the next spread, and the seven cards after your birth card fall on Monday through Sunday.</p>
                </div>
            </div>
            <?php endif; ?>
            <div class="bg-white rounded-xl border border-brand-100 p-4 flex gap-4">
                <a href="<?= h(as_cd_card_url($daily['calendar_card'])) ?>" class="w-16 flex-shrink-0"><?= as_cd_img($daily['calendar_card']) ?></a>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">The calendar card</p>
                    <h3 class="font-bold text-gray-900"><?= h(as_cd_card_name($daily['calendar_card'])) ?></h3>
                    <p class="text-xs text-gray-500 mt-2">Richmond's card of the day: the birth card of anyone born on today's date, the same for everyone.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Save and share -->
    <div class="max-w-3xl mx-auto space-y-6">
        <?php if (!$saved): ?>
        <form method="POST" action="<?= h(url('/cardology-profile.php')) ?>" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6">
            <?= csrfField() ?>
            <input type="hidden" name="tz" value="<?= $tzGiven ? h($tz) : '' ?>">
            <input type="hidden" name="d" value="<?= h($b['iso']) ?>">
            <h2 class="text-lg font-bold text-gray-900">Save this profile</h2>
            <p class="text-sm text-gray-600 mt-1">Your cards are free and need no account. Create a free account to save profiles for yourself and others, labeled any way you like, and see your current period card on your dashboard.</p>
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
            <p class="text-sm text-gray-600 mb-3">The birth date is in the link itself, so you can bookmark it or send it to someone.</p>
            <div class="flex gap-2">
                <input type="text" readonly value="<?= h($shareUrl) ?>" id="cd-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link to this profile">
                <button type="button" id="cd-copy" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
            <a href="<?= h(url('/cardology.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Another birth date</a>
            <a href="<?= h(url('/cardology-cards.php')) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Browse the deck</a>
            <a href="<?= h(url('/numerology-profile.php') . '?d=' . $b['iso']) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Numerology for this birth date</a>
            <?php if (isLoggedIn()): ?><a href="<?= h(url('/cardology.php')) ?>#my-profiles" class="text-brand-600 hover:text-brand-700 font-medium">My profiles</a><?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var copy = document.getElementById('cd-copy');
    if (copy) copy.addEventListener('click', function () {
        var input = document.getElementById('cd-link');
        var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
        else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });
})();
</script>

<?= as_pf_tz_fill_script() ?>
<?php require AS_ROOT . '/templates/footer.php'; ?>
