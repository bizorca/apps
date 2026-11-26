<?php
/**
 * Sound healing: choose a program or open the mixer. No account, no session.
 * Signed in, it also lists saved mixes. "About these frequencies" is at #about.
 */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/sound-content.php';

$presets = as_snd_presets();
$cosmic = as_snd_cosmic();
$userId = getCurrentUserId();
$mixes = $userId ? as_snd_mixes($userId) : [];
// Today's planet in America/Chicago; the player re-picks it from the browser's own weekday.
$todayPlanet = as_snd_day_rulers()[(int) (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('w')];

$pageTitle = 'Sound healing';
require AS_ROOT . '/templates/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="text-center mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-600 mb-2">Sound healing</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">Sound to settle into</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Singing bowls, drones, gentle beats, rain, and ocean, all made live in your browser. Pick a program and press Start, or build your own mix. Nothing to download and no account needed.</p>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-8">
        <h2 class="text-sm font-semibold text-amber-900 mb-2">Before you press play</h2>
        <?= as_snd_safety_html(true) ?>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($presets as $key => $p):
            $href = $key === 'planetary' ? as_snd_preset_url('planetary') : as_snd_preset_url($key); ?>
        <a href="<?= h($href) ?>" class="group flex flex-col bg-white border border-gray-200 rounded-2xl p-5 hover:border-brand-300 hover:shadow-sm transition">
            <span class="text-lg font-bold text-gray-900 group-hover:text-brand-700"><?= h($p['name']) ?></span>
            <span class="text-sm text-gray-600 mt-1 flex-1"><?= h($p['blurb']) ?></span>
            <?php if ($key === 'planetary'): ?>
                <span class="text-xs text-gray-500 mt-2">Today: <?= h($cosmic[$todayPlanet]['name']) ?>, <?= h(as_snd_num($cosmic[$todayPlanet]['hz'])) ?> Hz</span>
            <?php endif; ?>
            <span class="text-xs text-gray-500 mt-3">
                <?= h(implode(' or ', array_map(function ($l) { return $l . ' min'; }, $p['lengths']))) ?>
                <?= $p['headphones'] ? ' &middot; headphones' : ' &middot; speakers fine' ?>
            </span>
        </a>
        <?php endforeach; ?>
        <a href="<?= h(url('/sound-play.php') . '?mix=') ?>" class="group flex flex-col bg-brand-50 border border-brand-200 rounded-2xl p-5 hover:border-brand-400 transition">
            <span class="text-lg font-bold text-brand-800">Mixer</span>
            <span class="text-sm text-brand-900/80 mt-1 flex-1">Layer up to eight sounds: beats, bowls, gong, drone, chimes, noise, ocean, and rain. The mix lives in the link, so you can share it.</span>
            <span class="text-xs text-brand-700 mt-3">Any length</span>
        </a>
    </div>

    <?php if ($userId): ?>
    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6" id="mine">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 class="text-xl font-bold text-gray-900">My mixes</h2>
            <a href="<?= h(url('/sound-history.php')) ?>" class="text-sm text-brand-600 hover:text-brand-700 font-medium">Session log and trends &rarr;</a>
        </div>
        <?php if (!$mixes): ?>
            <p class="text-sm text-gray-600">No saved mixes yet. Build one in the mixer and press Save.</p>
        <?php else: ?>
            <ul class="divide-y divide-gray-100">
                <?php foreach ($mixes as $m): $layers = as_snd_decode_mix((string) $m['mix']); ?>
                <li class="py-2.5 flex flex-wrap items-baseline justify-between gap-2">
                    <a href="<?= h(as_snd_mix_url((string) $m['mix'], (int) $m['minutes'], (float) $m['breath'], (string) $m['name'])) ?>" class="font-medium text-brand-700 hover:text-brand-800"><?= h((string) $m['name']) ?></a>
                    <span class="text-xs text-gray-500"><?= h($layers ? as_snd_describe_layers($layers) : '') ?><?= (int) $m['minutes'] ? ' &middot; ' . (int) $m['minutes'] . ' min' : '' ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <div class="mt-8 bg-brand-50 border border-brand-100 rounded-xl p-5 text-sm text-brand-900">
        <p><strong>Listening is free and needs no account.</strong> Create a free account to save your own mixes, keep a log of sessions, and see whether your calm ratings move over time.</p>
        <p class="mt-2">
            <a href="<?= h(authUrl('register', url('/sound.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">Create a free account</a>
            or <a href="<?= h(authUrl('login', url('/sound.php'))) ?>" class="font-medium text-brand-700 hover:text-brand-800 underline">sign in</a>.
        </p>
    </div>
    <?php endif; ?>

    <section class="mt-10 bg-white border border-gray-200 rounded-2xl p-5 sm:p-8" id="about">
        <h2 class="text-xl font-bold text-gray-900 mb-4">About these frequencies</h2>
        <?= as_snd_about_html() ?>
    </section>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
