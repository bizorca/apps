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

$redirect = (string) ($_GET['redirect'] ?? '');
$safe = $redirect !== ''
    && str_starts_with($redirect, BASE_PATH . '/')
    && !str_contains($redirect, '\\')
    && !preg_match('/[\x00-\x1F\x7F]/', $redirect)
    && parse_url($redirect, PHP_URL_HOST) === null;

header('Location: ' . ($safe ? $redirect : url('/dashboard.php')));
exit;
