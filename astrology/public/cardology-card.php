<?php
/** One cardology card: art, birthdays, meanings, and its place in the Life Spread. */
require __DIR__ . '/_bootstrap.php';
require AS_ROOT . '/includes/cardology-pages.php';

$cards = as_cd_cards();
$id = strtoupper((string) ($_GET['id'] ?? ''));
if (!isset($cards[$id])) {
    http_response_code(404);
    $pageTitle = 'Card not found';
    require AS_ROOT . '/templates/header.php';
    echo '<div class="max-w-xl mx-auto text-center py-16"><h1 class="text-2xl font-bold text-gray-900 mb-3">Card not found</h1>'
       . '<a href="' . h(url('/cardology-cards.php')) . '" class="text-brand-600 hover:text-brand-700 font-medium">Browse all 52 cards and the Joker &rarr;</a></div>';
    require AS_ROOT . '/templates/footer.php';
    exit;
}

$card = $cards[$id];
$m = as_cd_m_card($id);
$isJoker = $id === 'JOKER';
$ids = array_keys($cards);
$at = array_search($id, $ids, true);
$prev = $ids[($at - 1 + count($ids)) % count($ids)];
$next = $ids[($at + 1) % count($ids)];
$birthdays = as_cd_birthdays_for($id);
$family = $isJoker ? null : as_cd_family($id);
$life = as_cd_life_spread();
$position = $isJoker ? null : as_cd_position(array_search($id, $life, true));
$lifeCards = null;
if (!$isJoker) {
    $after = as_cd_cards_after($life, $id, 9);
    $lifeCards = ['Moon' => as_cd_card_before($life, $id)];
    foreach (AS_CD_PLANETS as $k => $planet) {
        $lifeCards[$planet] = $after[$k];
    }
    $lifeCards['Pluto'] = $after[7];
    $lifeCards['Result'] = $after[8];
}
$karma = as_cd_karma($id);

$pageTitle = $card['name'] . ' - Cardology';
require AS_ROOT . '/templates/header.php';
echo as_cd_css();
?>

<div class="max-w-5xl mx-auto">
    <nav class="text-sm text-gray-500 mb-6" aria-label="Breadcrumb">
        <a href="<?= h(url('/cardology.php')) ?>" class="hover:text-brand-600">Cardology</a> /
        <a href="<?= h(url('/cardology-cards.php')) ?>" class="hover:text-brand-600">The deck</a> /
        <a href="<?= h(url('/cardology-cards.php') . '#' . ($card['suit'] ?? 'joker')) ?>" class="hover:text-brand-600"><?= h($card['suit'] ? ucfirst($card['suit']) : 'Joker') ?></a>
    </nav>

    <div class="grid md:grid-cols-[minmax(0,300px)_1fr] gap-8 md:gap-10">
        <div class="max-w-[240px] sm:max-w-[300px] mx-auto md:mx-0 w-full"><?= as_cd_img($id, false) ?></div>

        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Solar value <?= (int) $card['solar_value'] ?><?php if ($family): ?> &middot; <?= h($family) ?> card<?php endif; ?></p>
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mt-1"><?= h($card['name']) ?></h1>
            <p class="text-sm text-gray-600 mt-2">Birth card for <?= h($birthdays ? implode(', ', $birthdays) : 'no birthday') ?>.</p>
            <p class="text-xs text-gray-500 mt-1 italic">For reflection, not prediction.</p>

            <div class="flex flex-wrap gap-1.5 mt-4">
                <?php foreach ($m['keywords'] as $k): ?>
                <span class="text-xs bg-brand-50 text-brand-800 border border-brand-100 rounded-full px-2.5 py-0.5"><?= h($k) ?></span>
                <?php endforeach; ?>
            </div>

            <h2 class="font-bold text-gray-900 mt-6">As a birth card</h2>
            <p class="text-gray-700 leading-relaxed mt-1"><?= h($m['as_birth_card']) ?></p>
            <h2 class="font-bold text-gray-900 mt-5">As a ruling card</h2>
            <p class="text-gray-700 leading-relaxed mt-1"><?= h($m['as_ruling_card']) ?></p>
            <h2 class="font-bold text-gray-900 mt-5">In a period or a yearly spread</h2>
            <p class="text-gray-700 leading-relaxed mt-1"><?= h($m['in_period']) ?></p>
            <h2 class="font-bold text-gray-900 mt-5">The shadow side</h2>
            <p class="text-gray-700 leading-relaxed mt-1"><?= h($m['shadow']) ?></p>

            <?php if (!$isJoker): ?>
            <div class="grid sm:grid-cols-2 gap-4 mt-8">
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900"><?= h(ucfirst($card['suit'])) ?></h2>
                    <p class="text-sm text-gray-700 mt-2"><?= h((string) as_cd_m_suit($card['suit'])) ?></p>
                </section>
                <section class="bg-white border border-gray-200 rounded-xl p-5">
                    <h2 class="font-bold text-gray-900">The number</h2>
                    <p class="text-sm text-gray-700 mt-2"><?= h((string) as_cd_m_rank($card['rank'])) ?></p>
                </section>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$isJoker): ?>
    <section class="mt-12">
        <h2 class="text-xl font-bold text-gray-900">In the Life Spread</h2>
        <p class="text-sm text-gray-600 mb-4">This card sits at <?= h($position['label']) ?>. These are the cards that follow it, the Life Spread cards of everyone born with it<?php if ($family === 'fixed'): ?>. As a fixed card it never moves, so it has no karma cards<?php endif; ?>.</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-10 gap-3">
            <?php foreach ($lifeCards as $planet => $cid): ?>
            <?= as_cd_tile($cid, $planet) ?>
            <?php endforeach; ?>
        </div>
        <?php if ($karma['displaces']): ?>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-6 max-w-md">
            <?= as_cd_tile($karma['displaces'][0], 'First karma card', 'a challenge') ?>
            <?= as_cd_tile($karma['displaced_by'][0], 'Second karma card', 'a gift') ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <div class="flex justify-between items-center gap-4 mt-12 pt-6 border-t border-gray-200 text-sm">
        <a href="<?= h(as_cd_card_url($prev)) ?>" class="text-brand-600 hover:text-brand-700 font-medium">&larr; <?= h(as_cd_card_name($prev)) ?></a>
        <a href="<?= h(url('/cardology.php')) ?>" class="hidden sm:inline text-gray-500 hover:text-brand-600">Find my birth card</a>
        <a href="<?= h(as_cd_card_url($next)) ?>" class="text-brand-600 hover:text-brand-700 font-medium text-right"><?= h(as_cd_card_name($next)) ?> &rarr;</a>
    </div>
</div>

<?php require AS_ROOT . '/templates/footer.php'; ?>
