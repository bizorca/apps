<?php
/**
 * POST: save the chart described by the posted birth details.
 * Signed in: saved now. Signed out: kept in the session as as_pending_chart,
 * then sign-in or registration returns through auth-return.php, which saves it.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-chart.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . url('/birth-chart.php'));
    exit;
}
if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
    setFlash('error', 'That form expired. Please try saving again.');
    header('Location: ' . url('/birth-chart.php'));
    exit;
}

$parsed = as_w_parse_params($_POST);
if (!$parsed['params']) {
    setFlash('error', 'Those birth details could not be saved. Please make the chart again.');
    header('Location: ' . url('/birth-chart.php'));
    exit;
}
$p = $parsed['params'];
$label = as_w_clean_text($_POST['label'] ?? '', 60);
$chartUrl = url('/chart.php') . '?' . as_w_query($p);

$userId = getCurrentUserId();
if (!$userId) {
    tl_session(true);
    $_SESSION['as_pending_chart'] = ['params' => $p, 'label' => $label];
    $intent = ($_POST['intent'] ?? '') === 'login' ? 'login' : 'register';
    header('Location: ' . authUrl($intent, $chartUrl));
    exit;
}

$id = as_w_save_chart($userId, $p, $label);
if ($id === 0) {
    setFlash('error', 'You have reached the limit of ' . AS_W_MAX_CHARTS . ' saved charts. Delete one on My Charts to save another.');
} else {
    setFlash('success', 'Chart saved. You can rename it or make it your primary chart on <a class="underline" href="' . h(url('/my-charts.php')) . '">My Charts</a>.');
}
header('Location: ' . $chartUrl);
exit;
