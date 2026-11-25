<?php
/**
 * POST: save (or update) the signed-in person's journal check-in for one day.
 * The Moon's sign and phase and the day tone are recomputed here from the
 * chart, never taken from the form.
 */
require __DIR__ . '/_bootstrap.php';
require_once AS_ROOT . '/includes/western-forecast.php';
requireLogin();

$userId = (int) getCurrentUserId();
$return = (string) ($_POST['return'] ?? '');
$safeReturn = str_starts_with($return, url('/forecast-personal.php')) && !preg_match('/[\x00-\x1F\x7F\\\\]/', $return)
    ? $return : url('/forecast-personal.php');

$fail = function (string $msg) use ($safeReturn): never {
    setFlash('error', h($msg));
    header('Location: ' . $safeReturn);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . url('/forecast-personal.php'));
    exit;
}
if (!verifyCSRFToken((string) ($_POST['csrf_token'] ?? ''))) {
    $fail('That form expired. Please try again.');
}

$ctz = as_w_tz_valid((string) ($_POST['ctz'] ?? '')) ? (string) $_POST['ctz'] : 'UTC';
$day = as_w_valid_date($_POST['day'] ?? '');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone($ctz)))->modify('+1 day')->format('Y-m-d');
if ($day === null || $day >= $tomorrow) {
    $fail('Check-ins are for today or an earlier day.');
}
$mood = filter_var($_POST['mood'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
if ($mood === false || $mood === null) {
    $fail('Pick a mood from 1 to 5.');
}
$energyRaw = $_POST['energy'] ?? '';
$energy = $energyRaw === '' ? null : filter_var($energyRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
if ($energy === false) {
    $fail('Energy runs from 1 to 5.');
}
$note = trim(mb_substr(str_replace("\0", '', (string) ($_POST['note'] ?? '')), 0, 2000));

// The chart: a saved one the person owns, else the posted birth details.
$chartId = null;
$p = null;
if (!empty($_POST['chart_id'])) {
    $row = as_w_get_chart($userId, (int) $_POST['chart_id']);
    if (!$row) {
        $fail('That chart was not found.');
    }
    $chartId = (int) $row['id'];
    $p = as_w_row_to_params($row);
} else {
    $parsed = as_w_parse_params($_POST);
    if (!$parsed['params']) {
        $fail('The chart details were missing. Open your forecast again and retry.');
    }
    $p = $parsed['params'];
    $found = as_w_find_saved($userId, $p);
    $chartId = $found ? (int) $found['id'] : null;
}

$c = as_w_compute($p);
$sky = as_w_checkin_sky($c['chart'], $day, $ctz);

getDB()->prepare('INSERT INTO as_checkins (user_id, chart_id, day, mood, energy, note, moon_sign, moon_phase, day_tone_score, flowing, tense)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) AS new
    ON DUPLICATE KEY UPDATE chart_id = new.chart_id, mood = new.mood, energy = new.energy, note = new.note,
        moon_sign = new.moon_sign, moon_phase = new.moon_phase, day_tone_score = new.day_tone_score, flowing = new.flowing, tense = new.tense')
    ->execute([$userId, $chartId, $day, $mood, $energy, $note === '' ? null : $note,
        $sky['moon_sign'], $sky['moon_phase'], $sky['score'], $sky['flowing'], $sky['tense']]);

setFlash('success', 'Check-in saved. See how your days add up on <a class="underline" href="' . h(url('/trends.php')) . '">Trends</a>.');
header('Location: ' . $safeReturn);
exit;
