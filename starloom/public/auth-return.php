<?php
/**
 * Where the shared /account sign-in and sign-up pages send people back to.
 *
 * Claims what the visitor did before having an account, as the original's
 * login and register pages did: a star seed quiz taken anonymously (then shows
 * its results), a tarot reading they asked to save (then shows it), and an
 * anonymous Ba Zi profile (which becomes their primary).
 * Then lands on ?redirect=, which must be a path inside this tool.
 */
require __DIR__ . '/_bootstrap.php';
requireLogin();

$userId = (int) getCurrentUserId();
claimPendingProfile($userId);

// A tarot reading they asked to save before signing in (tarot-reading.php).
require_once AS_ROOT . '/includes/tarot.php';
$tarotId = claimPendingTarot($userId);

// A birth chart they asked to save before signing in (chart-save.php). The
// redirect is that chart's own URL, so they land on it below.
require_once AS_ROOT . '/includes/western-chart.php';
if (claimPendingChart($userId) > 0) {
    setFlash('success', 'Welcome! Your chart is saved. Find it any time under <a class="underline" href="' . h(url('/my-charts.php')) . '">My Charts</a>.');
}

// A pairing they asked to save before signing in (compatibility-reading.php).
// The redirect is the reading's own URL.
require_once AS_ROOT . '/includes/synastry.php';
if (claimPendingSynastry($userId) > 0) {
    setFlash('success', 'Welcome! Your pairing is saved. Find it any time under <a class="underline" href="' . h(url('/compatibility.php')) . '#mine">My pairings</a>.');
}

// A Vedic chart they asked to save before signing in (vedic-chart.php).
require_once AS_ROOT . '/includes/vedic-pages.php';
if (claimPendingVedic($userId) > 0) {
    setFlash('success', 'Welcome! Your Vedic chart is saved. Find it any time under <a class="underline" href="' . h(url('/vedic.php')) . '#mine">My Vedic charts</a>.');
}

// A moon journal entry or home place saved before signing in (moon-day.php,
// planetary-hours.php). The redirect is the page they came from.
require_once AS_ROOT . '/includes/moon-pages.php';
$moonKind = claimPendingMoon($userId);
if ($moonKind) {
    setFlash('success', $moonKind === 'journal' ? 'Welcome! Your moon journal entry is saved.' : 'Welcome! Your home place is saved.');
}

// A sound mix or session log saved before signing in (sound-play.php). The
// redirect is the mix's own URL, or sound-history.php for a log.
require_once AS_ROOT . '/includes/sound.php';
$soundKind = claimPendingSound($userId);
if ($soundKind) {
    setFlash('success', $soundKind === 'mix' ? 'Welcome! Your mix is saved under Sound, My mixes.' : 'Welcome! Your session is logged.');
}

// A numerology or cardology profile they asked to save before signing in
// (numerology-profile.php, cardology-profile.php). The redirect is that
// profile's own URL, so they land on it below.
require_once AS_ROOT . '/includes/numerology-pages.php';
require_once AS_ROOT . '/includes/cardology-pages.php';
$profileSaved = [];
if (claimPendingNumerology($userId) > 0) {
    $profileSaved[] = 'Your numerology profile is saved under <a class="underline" href="' . h(url('/numerology.php') . '#my-profiles') . '">Numerology, My profiles</a>.';
}
if (claimPendingCardology($userId) > 0) {
    $profileSaved[] = 'Your cardology profile is saved under <a class="underline" href="' . h(url('/cardology.php') . '#my-profiles') . '">Cardology, My profiles</a>.';
}
if ($profileSaved) {
    setFlash('success', 'Welcome! ' . implode(' ', $profileSaved));
}

if (claimPendingStarseed($userId)) {
    setFlash('success', 'Welcome! Your star seed lineage is revealed below.'
        . ($tarotId ? ' Your tarot reading is saved too, under Tarot history.' : ''));
    header('Location: ' . url('/starseed-quiz.php'));
    exit;
}

if ($tarotId) {
    setFlash('success', 'Welcome! Your reading is saved. You can find it any time in your tarot history.');
    header('Location: ' . url('/tarot-reading.php') . '?id=' . $tarotId);
    exit;
}

// An I Ching cast (iching-reading.php) or a mandala (mandala.php) they asked to
// save before signing in. The cast lands on its saved page; the mandala's
// redirect is its own URL.
require_once AS_ROOT . '/includes/iching-pages.php';
require_once AS_ROOT . '/includes/geometry-pages.php';
if (claimPendingMandala($userId) > 0) {
    setFlash('success', 'Welcome! Your mandala is saved. Find it any time under <a class="underline" href="' . h(url('/geometry.php')) . '#mine">My mandalas</a>.');
}
// A Financial Oracle reading they asked to save before signing in (oracle-reading.php).
require_once AS_ROOT . '/includes/oracle.php';
$oracleId = claimPendingOracle($userId);
if ($oracleId) {
    setFlash('success', 'Welcome! Your oracle reading is saved. You can find it any time in your oracle journal.');
    header('Location: ' . url('/oracle-reading.php') . '?id=' . $oracleId);
    exit;
}

// A Lenormand reading they asked to save before signing in (lenormand-reading.php).
require_once AS_ROOT . '/includes/lenormand.php';
$lnId = claimPendingLenormand($userId);
if ($lnId) {
    setFlash('success', 'Welcome! Your Lenormand reading is saved. You can find it any time in your Lenormand history.');
    header('Location: ' . url('/lenormand-reading.php') . '?id=' . $lnId);
    exit;
}

// A geomancy reading they asked to save before signing in (geomancy-reading.php).
require_once AS_ROOT . '/includes/geomancy-pages.php';
$geoId = claimPendingGeomancy($userId);
if ($geoId) {
    setFlash('success', 'Welcome! Your geomancy reading is saved. You can find it any time in your geomancy history.');
    header('Location: ' . url('/geomancy-reading.php') . '?id=' . $geoId);
    exit;
}

// A rune cast they asked to save before signing in (runes-reading.php).
require_once AS_ROOT . '/includes/runes-pages.php';
$runesId = claimPendingRunes($userId);
if ($runesId) {
    setFlash('success', 'Welcome! Your rune cast is saved. You can find it any time in your rune history.');
    header('Location: ' . url('/runes-reading.php') . '?id=' . $runesId);
    exit;
}
$ichingId = claimPendingIching($userId);
if ($ichingId) {
    setFlash('success', 'Welcome! Your I Ching reading is saved. You can find it any time in your I Ching history.');
    header('Location: ' . url('/iching-reading.php') . '?id=' . $ichingId);
    exit;
}

$redirect = (string) ($_GET['redirect'] ?? '');
$safe = $redirect !== ''
    && str_starts_with($redirect, BASE_PATH . '/')
    && !str_contains($redirect, '\\')
    && !preg_match('/[\x00-\x1F\x7F]/', $redirect)
    && parse_url($redirect, PHP_URL_HOST) === null;

header('Location: ' . ($safe ? $redirect : url('/dashboard.php')));
exit;
