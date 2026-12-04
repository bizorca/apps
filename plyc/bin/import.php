<?php
/**
 * Import events and statistics from the JSON built by Dropbox/PLYC/Helm Import/extract.py.
 *
 *   php plyc/bin/import.php <helm-import.json> [--dry-run]
 *
 * Safe to rerun: an event with the same date and name is skipped, and stats rows
 * are upserted. Future events get their checklist; past ones don't.
 * The JSON holds members' names, so it lives in Dropbox, never in this repo.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

foreach ([__DIR__ . '/..', __DIR__ . '/../../private_html/plyc'] as $dir) {
    if (is_file($dir . '/includes/config.php')) {
        define('PH_ROOT', realpath($dir));
        break;
    }
}
require PH_ROOT . '/includes/config.php';

$file = $argv[1] ?? '';
$dry = in_array('--dry-run', $argv, true);
$data = json_decode((string) @file_get_contents($file), true);
if (!is_array($data)) {
    fwrite(STDERR, "Usage: php import.php <helm-import.json> [--dry-run]\n");
    exit(1);
}

$db = ph_db();
$exists = $db->prepare('SELECT id FROM ph_events WHERE event_date = ? AND name = ?');
$today = ph_today();
$n = ['events' => 0, 'skipped' => 0, 'months' => 0, 'years' => 0];

$db->beginTransaction();
foreach ($data['events'] ?? [] as $e) {
    $name = trim((string) ($e['name'] ?? ''));
    $date = (string) ($e['date'] ?? '');
    if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $n['skipped']++;
        continue;
    }
    $exists->execute([$date, $name]);
    if ($exists->fetchColumn()) {
        $n['skipped']++;
        continue;
    }
    $type = isset(PH_TYPES[$e['type'] ?? '']) ? $e['type'] : 'club';
    $status = isset(PH_STATUSES[$e['status'] ?? '']) ? $e['status'] : 'host_needed';
    if (preg_match('/cancel/i', $name . ' ' . ($e['notes'] ?? ''))) {
        $status = 'cancelled';
    } elseif ($date < $today && $type !== 'closed') {
        $status = 'closed';
    }
    $in = [
        'event_date' => $date, 'name' => $name, 'type' => $type, 'status' => $status,
        'hosts' => trim((string) ($e['hosts'] ?? '')),
        'fee' => $e['fee'] ?? null, 'est_guests' => isset($e['est_guests']) ? (int) round((float) $e['est_guests']) : null,
        'est_revenue' => $e['est_revenue'] ?? null, 'est_expense' => $e['est_expense'] ?? null,
        'attendance' => isset($e['attendance']) ? (int) round((float) $e['attendance']) : null,
        'revenue' => $e['revenue'] ?? null, 'expense' => $e['expense'] ?? null,
        'notes' => trim((string) ($e['notes'] ?? '')), 'source' => mb_substr((string) ($e['source'] ?? ''), 0, 190),
    ];
    if ($in['type'] === 'private') {
        $in['guest_cap'] = 65;
    }
    if (!$dry) {
        $newId = ph_save_event($in);
        // Steps already due before Helm existed were handled the old way (spreadsheet
        // and email), so they start checked. Only what's still ahead stays open.
        $db->prepare('UPDATE ph_event_checklist SET done_at = NOW() WHERE event_id = ? AND done_at IS NULL AND due_date < ?')
           ->execute([$newId, $today]);
    }
    $n['events']++;
}

$m = $db->prepare('INSERT INTO ph_stats_monthly (month, signins, members, guests, visiting, volunteers, bar_sales) VALUES (?,?,?,?,?,?,?)
                   AS x ON DUPLICATE KEY UPDATE signins=x.signins, members=x.members, guests=x.guests, visiting=x.visiting, volunteers=x.volunteers, bar_sales=x.bar_sales');
foreach ($data['monthly_stats'] ?? [] as $r) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string) ($r['month'] ?? ''))) continue;
    if (!$dry) $m->execute([$r['month'], $r['signins'] ?? null, $r['members'] ?? null, $r['guests'] ?? null, $r['visiting'] ?? null, $r['volunteers'] ?? null, $r['bar_sales'] ?? null]);
    $n['months']++;
}
$y = $db->prepare('INSERT INTO ph_stats_yearly (year, bar_sales, volunteers, signins, visits_per_member, notes) VALUES (?,?,?,?,?,?)
                   AS x ON DUPLICATE KEY UPDATE bar_sales=x.bar_sales, volunteers=x.volunteers, signins=x.signins, visits_per_member=x.visits_per_member, notes=x.notes');
foreach ($data['yearly'] ?? [] as $r) {
    if (empty($r['year'])) continue;
    $note = (int) $r['year'] === 2026 ? 'January to September' : '';
    if (!$dry) $y->execute([(int) $r['year'], $r['bar_sales'] ?? null, $r['volunteers'] ?? null, $r['signins'] ?? null, $r['visits_per_member'] ?? null, $note]);
    $n['years']++;
}
$dry ? $db->rollBack() : $db->commit();

printf("%s%d events imported, %d skipped, %d months, %d years of stats.\n", $dry ? '[dry run] ' : '', $n['events'], $n['skipped'], $n['months'], $n['years']);
