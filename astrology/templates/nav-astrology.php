<?php
/**
 * The Western astrology menu, included by header.php: a dropdown in the
 * desktop nav ($astroMobile false) and a labeled group in the mobile menu
 * ($astroMobile true). Birth Chart and Horoscopes for everyone; My Charts,
 * Forecast, and Trends when signed in.
 */
$astroMobile = $astroMobile ?? false;
$astroLinks = [
    ['/birth-chart.php', 'Birth Chart', ['birth-chart.php', 'chart.php']],
    ['/horoscopes.php', 'Horoscopes', ['horoscopes.php', 'horoscope.php']],
    ['/vedic.php', 'Vedic Chart', ['vedic.php', 'vedic-chart.php']],
    ['/compatibility.php', 'Compatibility', ['compatibility.php', 'compatibility-reading.php']],
    ['/moon.php', 'Moon Calendar', ['moon.php', 'moon-day.php']],
    ['/planetary-hours.php', 'Planetary Hours', ['planetary-hours.php']],
];
if (isLoggedIn()) {
    $astroLinks[] = ['/my-charts.php', 'My Charts', ['my-charts.php']];
    $astroLinks[] = ['/forecast-personal.php', 'My Forecast', ['forecast-personal.php']];
    $astroLinks[] = ['/trends.php', 'Trends', ['trends.php']];
    $astroLinks[] = ['/moon-journal.php', 'Moon Journal', ['moon-journal.php']];
}
$astroActive = false;
foreach ($astroLinks as $al) {
    if (in_array($currentPage, $al[2], true)) {
        $astroActive = true;
    }
}
?>
<?php if ($astroMobile): ?>
                    <p class="text-xs uppercase tracking-wider text-gray-400 pt-2">Western astrology</p>
                    <?php foreach ($astroLinks as [$navHref, $navLabel, $navPages]): ?>
                    <a href="<?= url($navHref) ?>" class="block py-1 pl-3 <?= in_array($currentPage, $navPages, true) ? 'text-brand-600 font-medium' : 'text-gray-700 hover:text-brand-600' ?>"><?= h($navLabel) ?></a>
                    <?php endforeach; ?>
                    <div class="border-t border-gray-100 pt-1"></div>
<?php else: ?>
                        <details class="relative astro-menu">
                            <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer <?= $astroActive ? 'text-brand-600 bg-brand-50' : 'text-gray-700 hover:text-brand-600 hover:bg-gray-50' ?> px-2.5 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition select-none">Astrology <span class="text-xs" aria-hidden="true">&#9662;</span></summary>
                            <div class="absolute left-0 mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-30">
                                <?php foreach ($astroLinks as [$navHref, $navLabel, $navPages]): ?>
                                <a href="<?= url($navHref) ?>" class="block px-4 py-2 text-sm <?= in_array($currentPage, $navPages, true) ? 'text-brand-600 bg-brand-50' : 'text-gray-700 hover:bg-gray-50 hover:text-brand-600' ?>"><?= h($navLabel) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                        <script>
                        document.addEventListener('click', function (e) {
                            document.querySelectorAll('details.astro-menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
                        });
                        </script>
<?php endif; ?>
