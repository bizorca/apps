<?php
/**
 * The sound player and mixer. Everything plays in the browser; nothing here
 * needs an account or a session.
 *
 *   ?p=sleep[&len=30][&tune=432]        a preset program (sound.php lists them)
 *   ?p=planetary[&pl=venus]             the planet tone; without pl, one reload
 *                                       picks the ruler of the browser's weekday
 *   ?mix=bin_200_10_40~pink_25[&t=20][&br=6][&n=Name]
 *                                       a free-form mix, editable, shareable
 *   ?mix=                               a fresh mixer
 *
 * POST action=save_mix   save the mix (signed out: held as as_pending_sound,
 *                        claimed by auth-return.php)
 *      action=log        log the session just listened to (same)
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/sound-content.php';

$types = as_snd_types();
$presets = as_snd_presets();

/* ───────────────────────────────────────────────────────────── posts ───── */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    if (strpos($back, url('/sound-play.php')) !== 0) $back = url('/sound.php');

    if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'That form expired. Please try again.');
        header('Location: ' . $back, true, 303);
        exit;
    }
    $userId = getCurrentUserId();

    if ($action === 'save_mix') {
        $layers = as_snd_decode_mix((string) ($_POST['mix'] ?? ''));
        if ($layers === null) {
            setFlash('error', 'That mix could not be saved because it is not valid.');
            header('Location: ' . url('/sound-play.php') . '?mix=', true, 303);
            exit;
        }
        $mix = as_snd_encode_mix($layers);
        $name = as_snd_clean_text((string) ($_POST['name'] ?? ''), AS_SND_NAME_MAX);
        $minutes = as_snd_minutes($_POST['t'] ?? 0);
        $breath = as_snd_breath($_POST['br'] ?? 0);
        $dest = as_snd_mix_url($mix, $minutes, $breath, $name);
        if ($userId) {
            $id = as_snd_save_mix($userId, $mix, $name, $minutes, $breath);
            setFlash($id ? 'success' : 'error', $id ? 'Mix saved. Find it any time under Sound, My mixes.' : 'You have ' . AS_SND_SAVED_CAP . ' saved mixes, which is the limit. Delete one in your sound history first.');
            header('Location: ' . $dest, true, 303);
            exit;
        }
        tl_session(true);
        $_SESSION['as_pending_sound'] = ['kind' => 'mix', 'mix' => $mix, 'name' => $name, 'minutes' => $minutes, 'breath' => $breath];
        header('Location: ' . authUrl(($_POST['then'] ?? '') === 'login' ? 'login' : 'register', $dest), true, 303);
        exit;
    }

    if ($action === 'log') {
        $program = as_snd_log_program((string) ($_POST['program'] ?? ''));
        if ($program === null) {
            setFlash('error', 'That session could not be logged.');
            header('Location: ' . $back, true, 303);
            exit;
        }
        $mix = '';
        if ($program === 'mix') {
            $layers = as_snd_decode_mix((string) ($_POST['mix'] ?? ''));
            $mix = $layers ? as_snd_encode_mix($layers) : '';
        }
        $minutes = (float) ($_POST['minutes'] ?? 0);
        $before = as_snd_rating($_POST['before'] ?? null);
        $after = as_snd_rating($_POST['after'] ?? null);
        $note = as_snd_clean_text((string) ($_POST['note'] ?? ''), AS_SND_NOTE_MAX, true);
        if ($userId) {
            as_snd_log($userId, $program, $mix, $minutes, $before, $after, $note);
            setFlash('success', 'Session logged.');
            header('Location: ' . url('/sound-history.php'), true, 303);
            exit;
        }
        tl_session(true);
        $_SESSION['as_pending_sound'] = ['kind' => 'log', 'program' => $program, 'mix' => $mix, 'minutes' => $minutes,
                                         'before' => $before, 'after' => $after, 'note' => $note];
        header('Location: ' . authUrl(($_POST['then'] ?? '') === 'login' ? 'login' : 'register', url('/sound-history.php')), true, 303);
        exit;
    }

    header('Location: ' . $back, true, 303);
    exit;
}

/* ─────────────────────────────────────────────────────────── program ───── */

$mode = isset($_GET['mix']) ? 'mix' : 'preset';
$key = (string) ($_GET['p'] ?? '');
$minutes = as_snd_minutes($_GET['t'] ?? 0);
$breath = as_snd_breath($_GET['br'] ?? 0);
$mixName = as_snd_clean_text((string) ($_GET['n'] ?? ''), AS_SND_NAME_MAX);
$needsDayReload = false;

if ($mode === 'mix') {
    $raw = (string) $_GET['mix'];
    $layers = $raw === '' ? [as_snd_default_layer('pink'), as_snd_default_layer('bin')] : as_snd_decode_mix($raw);
    if ($layers === null) {
        http_response_code(400);
        $pageTitle = 'Mix not valid';
        require AS_ROOT . '/templates/header.php';
        echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">That mix link is not valid</h1>'
           . '<p class="text-gray-600 mb-6">It may have been cut short when it was copied.</p>'
           . '<a href="' . h(url('/sound-play.php') . '?mix=') . '" class="inline-block bg-brand-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-700 transition">Open a fresh mixer</a></div>';
        require AS_ROOT . '/templates/footer.php';
        exit;
    }
    $program = as_snd_mix_program($layers, $minutes, $breath, $mixName);
    $mixStr = as_snd_encode_mix($layers);
    $selfUrl = as_snd_mix_url($mixStr, $minutes, $breath, $mixName);
} else {
    if (!isset($presets[$key])) {
        header('Location: ' . url('/sound.php'), true, 302);
        exit;
    }
    $meta = $presets[$key];
    $len = isset($_GET['len']) ? (int) $_GET['len'] : null;
    $tune = as_snd_tuning($_GET['tune'] ?? 440);
    $planet = isset($_GET['pl']) ? (string) $_GET['pl'] : null;
    if ($key === 'planetary' && !in_array($planet, as_snd_day_rulers(), true)) {
        $planet = null;
        $needsDayReload = true;
    }
    $program = as_snd_program($key, $len, $tune, $planet);
    $mixStr = as_snd_program_to_mix($program);
    $selfUrl = as_snd_preset_url($key, ['len' => $program['len'], 'tune' => $meta['tuned'] && $tune !== 440 ? $tune : null, 'pl' => $program['planet']]);
}

$shareUrl = APP_URL . $selfUrl;
$cosmic = as_snd_cosmic();
$pageTitle = $mode === 'mix' ? ($mixName !== '' ? $mixName : 'Sound mixer') : $program['name'];
require AS_ROOT . '/templates/header.php';
?>
<?php if ($needsDayReload): ?>
<script>
(function () {
    var rulers = <?= json_encode(as_snd_day_rulers()) ?>;
    var q = new URLSearchParams(location.search);
    q.set('pl', rulers[new Date().getDay()]);
    location.replace(location.pathname + '?' + q.toString());
})();
</script>
<?php endif; ?>
<style>
    .snd-range { accent-color: #a3541b; }
    .snd-stage[aria-current="step"] { background: #fdf6f0; border-color: #e8a56b; }
    #snd-visual { background: radial-gradient(circle at 50% 55%, #3b2a1e 0%, #1f1610 70%); }
</style>

<div class="max-w-4xl mx-auto">
    <div class="text-center mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">
            <a href="<?= h(url('/sound.php')) ?>" class="hover:text-brand-700">Sound healing</a> &middot; <?= $mode === 'mix' ? 'Mixer' : 'Program' ?>
        </p>
        <h1 class="text-3xl font-bold text-gray-900 break-words"><?= h($mode === 'mix' ? ($mixName !== '' ? $mixName : 'Build your own mix') : $program['name']) ?></h1>
        <?php if ($mode === 'preset'): ?>
            <p class="text-gray-600 mt-2 max-w-xl mx-auto"><?= h($meta['blurb']) ?></p>
            <?php if ($key === 'money'): ?>
                <p class="text-gray-600 mt-2 max-w-xl mx-auto">The number in the account will be the same either way. You will be calmer when you read it, and calm is when you make good calls.</p>
            <?php endif; ?>
            <div class="flex flex-wrap justify-center gap-2 mt-4 text-sm">
                <?php if (count($meta['lengths']) > 1): foreach ($meta['lengths'] as $l): ?>
                    <a href="<?= h(as_snd_preset_url($key, ['len' => $l, 'tune' => $meta['tuned'] && $tune !== 440 ? $tune : null, 'pl' => $program['planet']])) ?>"
                       class="px-3 py-1.5 rounded-full border <?= $l === $program['len'] ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-200 hover:border-brand-300' ?>"><?= (int) $l ?> min</a>
                <?php endforeach; else: ?>
                    <span class="px-3 py-1.5 rounded-full border bg-white text-gray-700 border-gray-200"><?= (int) $program['len'] ?> min</span>
                <?php endif; ?>
                <?php if ($meta['tuned']): foreach ([440, 432] as $a): ?>
                    <a href="<?= h(as_snd_preset_url($key, ['len' => $program['len'], 'tune' => $a === 440 ? null : $a])) ?>"
                       class="px-3 py-1.5 rounded-full border <?= $a === $tune ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-200 hover:border-brand-300' ?>">A = <?= $a ?></a>
                <?php endforeach; endif; ?>
            </div>
            <?php if ($key === 'planetary'): ?>
                <div class="flex flex-wrap justify-center gap-1.5 mt-3 text-xs">
                    <?php foreach (as_snd_day_rulers() as $i => $pl): ?>
                        <a href="<?= h(as_snd_preset_url('planetary', ['len' => $program['len'], 'pl' => $pl])) ?>"
                           class="px-2.5 py-1 rounded-full border <?= $pl === $program['planet'] ? 'bg-brand-50 text-brand-800 border-brand-300' : 'bg-white text-gray-600 border-gray-200 hover:border-brand-300' ?>"><?= h(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][$i]) ?> &middot; <?= h($cosmic[$pl]['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-gray-600 mt-2 max-w-xl mx-auto">Layer beats, bowls, drones, and noise. Every change goes into the link, so you can bookmark or share the exact mix.</p>
        <?php endif; ?>
    </div>

    <?php if ($program['headphones']): ?>
    <p class="text-center text-sm text-gray-700 mb-4"><strong>Use headphones.</strong> A binaural beat only works with a different tone in each ear. Everything else plays fine on speakers.</p>
    <?php endif; ?>

    <noscript><p class="text-center bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-900 mb-6">The sounds are made in your browser, so the player needs JavaScript.</p></noscript>

    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="relative">
            <canvas id="snd-visual" class="block w-full h-56 sm:h-72" aria-hidden="true"></canvas>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center px-4">
                <p id="snd-breath" class="text-xl sm:text-2xl font-semibold text-amber-50/95 min-h-[2rem]" aria-live="polite"></p>
                <p id="snd-stage-name" class="text-sm text-amber-100/80 mt-1"></p>
            </div>
        </div>

        <div class="p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" id="snd-play" class="bg-brand-600 text-white px-7 py-3 rounded-lg font-semibold text-lg hover:bg-brand-700 transition disabled:opacity-50" disabled>Start</button>
                <button type="button" id="snd-stop" class="bg-white border border-gray-300 text-gray-700 px-5 py-3 rounded-lg font-medium hover:bg-gray-50 transition hidden">Stop</button>
                <div class="ml-auto text-right">
                    <p class="text-2xl font-mono tabular-nums text-gray-900" id="snd-clock">0:00</p>
                    <p class="text-xs text-gray-500" id="snd-total"><?= $program['sec'] > 0 ? 'of ' . (int) round($program['sec'] / 60) . ' min' : 'until you stop it' ?></p>
                </div>
            </div>
            <p id="snd-status" class="text-sm text-gray-600 mt-3 min-h-[1.25rem]" aria-live="polite"></p>

            <div class="grid sm:grid-cols-3 gap-4 mt-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-900">Volume <span id="snd-vol-out" class="text-gray-500 font-normal">70%</span></span>
                    <input type="range" id="snd-vol" min="0" max="100" value="70" class="snd-range w-full mt-1">
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-900">Breath pacer</span>
                    <select id="snd-br" class="mt-1 w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                        <?php foreach ([0 => 'Off', 4 => '4 breaths a minute', 5 => '5 a minute', 5.5 => '5.5 a minute', 6 => '6 a minute', 7 => '7 a minute', 8 => '8 a minute'] as $v => $label): ?>
                            <option value="<?= h(as_snd_num((float) $v)) ?>" <?= abs((float) $v - (float) $program['breath']) < 0.01 ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-900">Visual</span>
                    <select id="snd-viz" class="mt-1 w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                        <option value="on">Slow ripples</option>
                        <option value="off">Off (pacer words only)</option>
                    </select>
                </label>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm" id="snd-before-wrap">
                <label for="snd-before" class="font-medium text-gray-900">Before you start, how calm do you feel?</label>
                <select id="snd-before" class="rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                    <option value="">Skip</option>
                    <?php for ($i = 0; $i <= 10; $i++): ?><option value="<?= $i ?>"><?= $i ?><?= $i === 0 ? ' (very tense)' : ($i === 10 ? ' (completely calm)' : '') ?></option><?php endfor; ?>
                </select>
            </div>
        </div>
    </div>

    <?php if ($mode === 'preset'): ?>
    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">The stages</h2>
        <p class="text-sm text-gray-500 mb-3">Each stage glides into the next. Tap a stage to jump to it.</p>
        <ol class="space-y-2" id="snd-stages">
            <?php foreach ($program['stages'] as $i => $st):
                $beat = null;
                foreach ($program['layers'] as $l) {
                    if (in_array($l['type'], ['bin', 'mon', 'iso'], true)) {
                        $pn = $l['type'] === 'iso' ? 'rate' : 'beat';
                        $beat = $st['set'][$l['id']][$pn] ?? $beat ?? $l['p'][$pn];
                        break;
                    }
                }
            ?>
            <li>
                <button type="button" class="snd-stage w-full text-left border border-gray-200 rounded-xl px-4 py-3 hover:border-brand-300 transition" data-start="<?= h((string) $st['start']) ?>" data-i="<?= $i ?>">
                    <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                        <span class="font-semibold text-gray-900"><?= h($st['name']) ?></span>
                        <span class="text-xs text-gray-500"><?= h(gmdate($st['start'] >= 3600 ? 'G:i:s' : 'i:s', (int) $st['start'])) ?> &middot; <?= h(as_snd_num(round($st['sec'] / 60, 1))) ?> min<?= $beat !== null ? ' &middot; to ' . h(as_snd_num((float) $beat)) . ' Hz ' . h(as_snd_band((float) $beat)) : '' ?></span>
                    </span>
                    <?php if ($st['note'] !== ''): ?><span class="block text-sm text-gray-600 mt-0.5"><?= h($st['note']) ?></span><?php endif; ?>
                </button>
            </li>
            <?php endforeach; ?>
        </ol>
        <p class="text-sm text-gray-600 mt-4">Sounds: <?= h(as_snd_describe_layers($program['layers'])) ?>.
            <a href="<?= h(as_snd_mix_url($mixStr, (int) $program['len'], (float) $program['breath'], $program['name'])) ?>" class="text-brand-600 hover:text-brand-700 font-medium">Open these sounds in the mixer &rarr;</a></p>
    </section>
    <?php else: ?>
    <section class="mt-6 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
            <h2 class="text-lg font-bold text-gray-900">Your layers</h2>
            <label class="text-sm">
                <span class="font-medium text-gray-900">Timer</span>
                <select id="snd-timer" class="ml-2 rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                    <?php foreach ([0, 5, 10, 15, 20, 25, 30, 45, 60, 90, 120] as $m): ?>
                        <option value="<?= $m ?>" <?= $m === $minutes ? 'selected' : '' ?>><?= $m ? $m . ' min, then fade out' : 'Until I stop it' ?></option>
                    <?php endforeach; ?>
                    <?php if (!in_array($minutes, [0, 5, 10, 15, 20, 25, 30, 45, 60, 90, 120], true)): ?><option value="<?= $minutes ?>" selected><?= $minutes ?> min, then fade out</option><?php endif; ?>
                </select>
            </label>
        </div>
        <div id="snd-layers" class="space-y-3"></div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <label for="snd-add" class="text-sm font-medium text-gray-900">Add a sound</label>
            <select id="snd-add" class="rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                <option value="">Choose&hellip;</option>
                <?php $grp = null; foreach ($types as $t => $spec): if ($spec['group'] !== $grp): if ($grp !== null) echo '</optgroup>'; $grp = $spec['group']; ?><optgroup label="<?= h($grp) ?>"><?php endif; ?>
                    <option value="<?= h($t) ?>"><?= h($spec['label']) ?></option>
                <?php endforeach; ?></optgroup>
            </select>
            <span class="text-xs text-gray-500">Up to <?= AS_SND_MAX_LAYERS ?> layers.</span>
        </div>
        <p class="text-xs text-gray-500 mt-3">Pitch fields take any number, or pick a named tone from the list beside them (chakra notes, the solfeggio set, Cousto's planet tones). A timer change takes effect the next time you press Start.</p>

        <form method="POST" action="<?= h(url('/sound-play.php')) ?>" class="mt-5 pt-5 border-t border-gray-100" id="snd-save-form">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_mix">
            <input type="hidden" name="mix" value="<?= h($mixStr) ?>">
            <input type="hidden" name="t" value="<?= $minutes ?>">
            <input type="hidden" name="br" value="<?= h(as_snd_num($breath)) ?>">
            <input type="hidden" name="back" value="<?= h($selfUrl) ?>">
            <label for="snd-name" class="block text-sm font-semibold text-gray-900 mb-1">Name this mix</label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="snd-name" name="name" maxlength="<?= AS_SND_NAME_MAX ?>" value="<?= h($mixName) ?>" placeholder="e.g. Rainy desk" class="flex-1 min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <?php if (isLoggedIn()): ?>
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Save mix</button>
                <?php else: ?>
                    <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Create a free account and save</button>
                    <button type="submit" name="then" value="login" class="bg-white border border-brand-300 text-brand-700 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-50 transition">Sign in and save</button>
                <?php endif; ?>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section id="snd-log" class="mt-6 bg-white border border-brand-200 rounded-2xl p-5 sm:p-6 hidden">
        <form method="POST" action="<?= h(url('/sound-play.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="log">
            <input type="hidden" name="program" value="<?= h($program['key']) ?>">
            <input type="hidden" name="mix" value="<?= h($mode === 'mix' ? $mixStr : '') ?>">
            <input type="hidden" name="minutes" value="0">
            <input type="hidden" name="before" value="">
            <input type="hidden" name="back" value="<?= h($selfUrl) ?>">
            <h2 class="text-lg font-bold text-gray-900" id="snd-log-title">How was that?</h2>
            <p class="text-sm text-gray-600 mt-1" id="snd-log-summary"></p>
            <div class="flex flex-wrap items-center gap-3 mt-3 text-sm">
                <label for="snd-after" class="font-medium text-gray-900">How calm do you feel now?</label>
                <select id="snd-after" name="after" class="rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                    <option value="">Skip</option>
                    <?php for ($i = 0; $i <= 10; $i++): ?><option value="<?= $i ?>"><?= $i ?><?= $i === 0 ? ' (very tense)' : ($i === 10 ? ' (completely calm)' : '') ?></option><?php endfor; ?>
                </select>
            </div>
            <label for="snd-note" class="block text-sm font-medium text-gray-900 mt-3 mb-1">A note <span class="font-normal text-gray-500">(optional)</span></label>
            <textarea id="snd-note" name="note" rows="2" maxlength="<?= AS_SND_NOTE_MAX ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Slept by stage two? Mind racing? Anything worth remembering."></textarea>
            <div class="flex flex-col sm:flex-row gap-2 mt-3">
                <?php if (isLoggedIn()): ?>
                    <button type="submit" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Log this session</button>
                    <a href="<?= h(url('/sound-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium self-center sm:ml-3">Your sound history &rarr;</a>
                <?php else: ?>
                    <button type="submit" name="then" value="register" class="bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-700 transition">Create a free account and log it</button>
                    <button type="submit" name="then" value="login" class="bg-white border border-brand-300 text-brand-700 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-brand-50 transition">Sign in and log it</button>
                <?php endif; ?>
            </div>
            <p class="text-xs text-gray-500 mt-2">Listening is free and needs no account. An account keeps a log of your sessions and shows whether your calm ratings move.</p>
        </form>
    </section>

    <div class="mt-6 bg-gray-50 border border-gray-200 rounded-xl p-5">
        <h2 class="text-sm font-semibold text-gray-900 mb-2">Link to this <?= $mode === 'mix' ? 'mix' : 'program' ?></h2>
        <div class="flex gap-2">
            <input type="text" readonly value="<?= h($shareUrl) ?>" id="snd-link" class="flex-1 min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700" onfocus="this.select()" aria-label="Link">
            <button type="button" id="snd-copy" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-100">Copy</button>
        </div>
    </div>

    <div class="mt-6 bg-amber-50 border border-amber-200 rounded-xl p-5">
        <?= as_snd_safety_html() ?>
        <p class="text-xs text-amber-800 mt-3">On a phone, the sound may stop when the screen locks; that depends on the phone. <a href="<?= h(url('/sound.php')) ?>#about" class="underline">About these frequencies</a>.</p>
    </div>
</div>

<script src="<?= h(as_snd_js_url()) ?>"></script>
<script src="<?= h(url('/js/sound-player.js') . '?v=' . (is_file(__DIR__ . '/js/sound-player.js') ? filemtime(__DIR__ . '/js/sound-player.js') : 1)) ?>"></script>
<script>
SoundPlayer.mount({
    mode: <?= json_encode($mode) ?>,
    program: <?= json_encode($program, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?>,
    types: <?= json_encode($types, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?>,
    picks: <?= json_encode(as_snd_pick_list(), JSON_UNESCAPED_UNICODE) ?>,
    chakraColors: <?= json_encode(array_column(as_snd_chakras(), 'color')) ?>,
    baseUrl: <?= json_encode(url('/sound-play.php')) ?>,
    origin: <?= json_encode(APP_URL) ?>,
    maxLayers: <?= AS_SND_MAX_LAYERS ?>
});
</script>

<?php require AS_ROOT . '/templates/footer.php'; ?>
