<?php
/**
 * The Readings menu, included by header.php: a dropdown in the desktop nav
 * ($readMobile false) and a labeled group in the mobile menu ($readMobile
 * true). Tarot, Lenormand, Financial Oracle, Numerology, Cardology, I Ching, Runes, Geomancy, and Sacred Geometry, for
 * everyone. A link is active when the current page is one of its pages or
 * starts with one of its prefixes (the I Ching and geometry pages are named
 * iching*.php, geometry*.php, and mandala*.php).
 */
$readMobile = $readMobile ?? false;
$readLinks = [
    ['/tarot.php', 'Tarot', ['tarot']],
    ['/lenormand.php', 'Lenormand', ['lenormand']],
    ['/oracle.php', 'Financial Oracle', ['oracle']],
    ['/numerology.php', 'Numerology', ['numerology']],
    ['/cardology.php', 'Cardology', ['cardology']],
    ['/iching.php', 'I Ching', ['iching']],
    ['/runes.php', 'Runes', ['rune']],
    ['/geomancy.php', 'Geomancy', ['geomancy']],
    ['/geometry.php', 'Sacred Geometry', ['geometry', 'mandala']],
];
$readIsActive = function (array $rdPrefixes) use ($currentPage): bool {
    foreach ($rdPrefixes as $rdPrefix) {
        if (str_starts_with($currentPage, $rdPrefix)) {
            return true;
        }
    }
    return false;
};
$readActive = false;
foreach ($readLinks as $rdLink) {
    if ($readIsActive($rdLink[2])) {
        $readActive = true;
    }
}
?>
<?php if ($readMobile): ?>
                    <p class="text-xs uppercase tracking-wider text-gray-400 pt-2">Readings</p>
                    <?php foreach ($readLinks as [$rdHref, $rdLabel, $rdPrefixes]): ?>
                    <a href="<?= url($rdHref) ?>" class="block py-1 pl-3 <?= $readIsActive($rdPrefixes) ? 'text-brand-600 font-medium' : 'text-gray-700 hover:text-brand-600' ?>"><?= h($rdLabel) ?></a>
                    <?php endforeach; ?>
                    <div class="border-t border-gray-100 pt-1"></div>
<?php else: ?>
                        <details class="relative astro-menu">
                            <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer <?= $readActive ? 'text-brand-600 bg-brand-50' : 'text-gray-700 hover:text-brand-600 hover:bg-gray-50' ?> px-2.5 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition select-none">Readings <span class="text-xs" aria-hidden="true">&#9662;</span></summary>
                            <div class="absolute left-0 mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-30">
                                <?php foreach ($readLinks as [$rdHref, $rdLabel, $rdPrefixes]): ?>
                                <a href="<?= url($rdHref) ?>" class="block px-4 py-2 text-sm <?= $readIsActive($rdPrefixes) ? 'text-brand-600 bg-brand-50' : 'text-gray-700 hover:bg-gray-50 hover:text-brand-600' ?>"><?= h($rdLabel) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </details>
<?php endif; ?>
