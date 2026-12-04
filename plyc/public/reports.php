<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

$r = $_GET['r'] ?? '';
$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m', strtotime('first day of last month'));
$mStart = $month . '-01';
$mEnd = date('Y-m-t', strtotime($mStart));
$mName = ph_date($mStart, 'F Y');

/** Report body as plain HTML (no classes needed), so it pastes into Word cleanly. */
function ph_report(string $r, string $month, string $mStart, string $mEnd, string $mName): array
{
    $db = ph_db();
    $today = ph_today();
    switch ($r) {
        case 'board': {
            $held = array_values(array_filter(ph_events_between($mStart, $mEnd, false), fn($e) => $e['status'] !== 'cancelled' && $e['type'] !== 'meeting'));
            $cancelled = array_values(array_filter(ph_events_between($mStart, $mEnd, false), fn($e) => $e['status'] === 'cancelled'));
            $att = 0; $pl = 0.0; $plN = 0; $lost = 0; $big = 0;
            foreach ($held as $e) {
                $att += (int) $e['attendance'];
                if ($e['size'] === 'big') $big++;
                if (($p = ph_profit($e)) !== null) { $pl += $p; $plN++; if ($p < 0) $lost++; }
            }
            $st = $db->prepare('SELECT * FROM ph_stats_monthly WHERE month = ?');
            $st->execute([$month]);
            $s = $st->fetch();
            $st->execute([(string) ((int) substr($month, 0, 4) - 1) . substr($month, 4)]);
            $s0 = $st->fetch();
            $ahead = array_values(array_filter(ph_events_between($today, ph_add_days($today, ph_horizon()), false), fn($e) => $e['status'] !== 'cancelled'));
            $needHost = array_filter($ahead, fn($e) => $e['status'] === 'host_needed');
            $owed = $db->query('SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM ph_reimbursements WHERE paid_on IS NULL')->fetch();
            $repairs = $db->query("SELECT title FROM ph_upkeep WHERE status = 'open' AND kind = 'repair'")->fetchAll(PDO::FETCH_COLUMN);

            $h = '<h1>Rear Commodore\'s Report</h1><p>Wreck Room activity for ' . h($mName) . '. Prepared ' . h(ph_date($today, 'F j, Y')) . '.</p>';
            $h .= '<h2>Events</h2><p>' . count($held) . ' events (' . $big . ' big, ' . (count($held) - $big) . ' smaller)'
                . ($att ? ', with ' . number_format($att) . ' attendees recorded' : '') . '.'
                . ($plN ? ' Event profit before the bar: ' . ph_money($pl) . ' across ' . $plN . ' events with numbers' . ($lost ? '; ' . $lost . ' lost money' : '') . '.' : '')
                . ($cancelled ? ' Cancelled: ' . h(implode(', ', array_column($cancelled, 'name'))) . '.' : '') . '</p>';
            if ($held) {
                $h .= '<table border="1" cellpadding="4" cellspacing="0"><tr><th>Date</th><th>Event</th><th>Hosts</th><th>Attended</th><th>Profit</th></tr>';
                foreach ($held as $e) {
                    $p = ph_profit($e);
                    $h .= '<tr><td>' . h(ph_date($e['event_date'], 'M j')) . '</td><td>' . h($e['name']) . '</td><td>' . h($e['hosts']) . '</td><td>' . h((string) $e['attendance']) . '</td><td>' . ($p !== null ? ph_money($p) : '') . '</td></tr>';
                }
                $h .= '</table>';
            }
            if ($s) {
                $h .= '<h2>Sign-ins</h2><p>' . number_format((int) $s['signins']) . ' sign-ins'
                    . ($s0 && $s0['signins'] ? ' (' . number_format((int) $s0['signins']) . ' in ' . h(ph_date($s0['month'] . '-01', 'F Y')) . ')' : '')
                    . ($s['members'] !== null ? ': ' . (int) $s['members'] . ' members' : '') . ($s['guests'] !== null ? ', ' . (int) $s['guests'] . ' guests' : '')
                    . ($s['visiting'] !== null ? ', ' . (int) $s['visiting'] . ' from visiting yacht clubs' : '') . '.'
                    . ($s['volunteers'] !== null ? ' ' . (int) $s['volunteers'] . ' volunteers worked.' : '') . '</p>';
            }
            $h .= '<h2>Looking ahead</h2><p>' . count($ahead) . ' events on the calendar for the next ' . ph_horizon() . ' days.'
                . ($needHost ? ' Still looking for hosts for: ' . h(implode('; ', array_map(fn($e) => ph_date($e['event_date'], 'M j') . ' ' . $e['name'], $needHost))) . '.' : ' Every one has a host.') . '</p>';
            if ($owed['n'] || $repairs) {
                $h .= '<h2>Other</h2><ul>' . ($owed['n'] ? '<li>' . (int) $owed['n'] . ' reimbursements in process (' . ph_money($owed['s'], true) . ').</li>' : '')
                    . implode('', array_map(fn($t) => '<li>Open repair: ' . h($t) . '</li>', $repairs)) . '</ul>';
            }
            return ['Rear Commodore report, ' . $mName, $h];
        }

        case 'closeout': {
            $e = ph_event((int) ($_GET['id'] ?? 0));
            if (!$e) return ['Close-out', '<p>No such event.</p>'];
            $vols = ph_volunteers((int) $e['id']);
            $p = ph_profit($e);
            $h = '<h1>' . h($e['name']) . '</h1><p>' . h(ph_date($e['event_date'], 'l, F j, Y')) . ($e['hosts'] ? ' · Hosts: ' . h($e['hosts']) : '') . '</p>';
            $h .= '<table border="1" cellpadding="4" cellspacing="0">'
                . '<tr><th>Attendance</th><td>' . h((string) ($e['attendance'] ?? '')) . ($e['registered'] !== null ? ' (registered ' . (int) $e['registered'] . ')' : '') . '</td></tr>'
                . '<tr><th>Price</th><td>' . ($e['fee'] !== null ? ph_money($e['fee'], true) : '') . '</td></tr>'
                . '<tr><th>Ticket revenue</th><td>' . ($e['revenue'] !== null ? ph_money($e['revenue'], true) : '') . '</td></tr>'
                . '<tr><th>Food and other costs</th><td>' . ($e['expense'] !== null ? ph_money($e['expense'], true) : '') . '</td></tr>'
                . '<tr><th>Profit before the bar</th><td>' . ($p !== null ? ph_money($p, true) : '') . '</td></tr>'
                . '<tr><th>Bar sales</th><td>' . ($e['bar_sales'] !== null ? ph_money($e['bar_sales'], true) : '') . '</td></tr>'
                . '<tr><th>Estimate going in</th><td>' . (($ep = ph_est_profit($e)) !== null ? ph_money($ep) : '') . '</td></tr></table>';
            if ($vols) {
                $h .= '<h2>Volunteers</h2><ul>' . implode('', array_map(fn($v) => '<li>' . h($v['name']) . ', ' . h(strtolower(PH_ROLES[$v['role']] ?? $v['role'])) . '</li>', $vols)) . '</ul>';
            }
            if ($e['notes']) $h .= '<h2>Notes for next time</h2><p>' . nl2br(h($e['notes'])) . '</p>';
            if ($e['staffing_note']) $h .= '<h2>Staffing</h2><p>' . nl2br(h($e['staffing_note'])) . '</p>';
            return ['Close-out: ' . $e['name'], $h];
        }

        case 'jib': {
            $next = date('Y-m', strtotime($today . ' first day of next month'));
            $nStart = $next . '-01';
            $nEnd = date('Y-m-t', strtotime($nStart));
            $coming = array_values(array_filter(ph_events_between($today, $nEnd, false), fn($e) => $e['status'] !== 'cancelled' && $e['type'] !== 'private'));
            $past = array_values(array_filter(ph_events_between(ph_add_days($today, -31), ph_add_days($today, -1), false), fn($e) => $e['status'] !== 'cancelled'));
            $names = [];
            foreach ($past as $e) {
                foreach (ph_split_names($e['hosts']) as $n) $names[$n] = true;
                foreach (ph_volunteers((int) $e['id']) as $v) $names[$v['name']] = true;
            }
            $h = '<h1>Jib Sheet: Rear Commodore</h1><p><em>Starter notes. Rewrite in your own words.</em></p>';
            $h .= '<h2>Coming up in the Wreck Room</h2><ul>' . implode('', array_map(fn($e) => '<li><b>' . h(ph_date($e['event_date'], 'l, F j')) . ':</b> ' . h($e['name'])
                . ($e['fee'] !== null && (float) $e['fee'] > 0 ? ' (' . ph_money($e['fee']) . ')' : '') . ($e['hosts'] ? ', hosted by ' . h($e['hosts']) : '') . '</li>', $coming)) . '</ul>';
            $need = array_filter($coming, fn($e) => $e['status'] === 'host_needed');
            if ($need) $h .= '<p>Looking for hosts: ' . h(implode('; ', array_map(fn($e) => ph_date($e['event_date'], 'M j') . ' ' . $e['name'], $need))) . '. Reply if one of these sounds like yours.</p>';
            if ($names) $h .= '<h2>Thank you</h2><p>To everyone who hosted and volunteered this past month: ' . h(implode(', ', array_keys($names))) . '.</p>';
            return ['Jib Sheet starter, ' . ph_date($nStart, 'F Y'), $h];
        }

        case 'year': {
            $y = (int) ($_GET['y'] ?? date('Y'));
            $evs = array_values(array_filter(ph_events_between("$y-01-01", "$y-12-31", false), fn($e) => $e['status'] !== 'cancelled'));
            $att = 0; $pl = 0.0; $plN = 0; $lost = 0; $big = 0;
            foreach ($evs as $e) {
                $att += (int) $e['attendance'];
                if ($e['size'] === 'big') $big++;
                if (($p = ph_profit($e)) !== null) { $pl += $p; $plN++; if ($p < 0) $lost++; }
            }
            $hosts = ph_host_ranking("$y-01-01", "$y-12-31");
            $st = $db->prepare('SELECT SUM(signins) s, SUM(volunteers) v FROM ph_stats_monthly WHERE month LIKE ?');
            $st->execute(["$y-%"]);
            $s = $st->fetch();
            $h = '<h1>Wreck Room year in review, ' . $y . '</h1>';
            $h .= '<ul><li>' . count($evs) . ' events: ' . $big . ' big, ' . (count($evs) - $big) . ' smaller.</li>'
                . ($att ? '<li>' . number_format($att) . ' attendees recorded at events.</li>' : '')
                . ($s && $s['s'] ? '<li>' . number_format((int) $s['s']) . ' Wreck Room sign-ins.</li>' : '')
                . ($plN ? '<li>Event profit before the bar: ' . ph_money($pl) . ' across ' . $plN . ' events; ' . $lost . ' lost money.</li>' : '')
                . '<li>' . count($hosts) . ' different hosts.</li></ul>';
            if ($hosts) {
                $h .= '<h2>Hosts</h2><ol>' . implode('', array_map(fn($n, $c) => '<li>' . h($n) . ': ' . $c . '</li>', array_keys(array_slice($hosts, 0, 15, true)), array_slice($hosts, 0, 15, true))) . '</ol>';
            }
            return ['Year in review ' . $y, $h];
        }
    }
    return ['', ''];
}

if ($r !== '') {
    [$title, $body] = ph_report($r, $month, $mStart, $mEnd, $mName);
    if (($_GET['format'] ?? '') === 'doc') {
        header('Content-Type: application/msword; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9 ._-]/', '', $title) . '.doc"');
        echo '<html><head><meta charset="utf-8"><title>' . h($title) . '</title><style>body{font-family:Calibri,Arial,sans-serif;font-size:11pt} h1{font-size:16pt} h2{font-size:13pt} th{text-align:left}</style></head><body>' . $body . '</body></html>';
        exit;
    }
}

ph_head($r ? 'Report' : 'Reports', 'reports.php');
?>
<h1>Reports</h1>
<div class="grid3 noprint">
  <form class="card" method="get"><input type="hidden" name="r" value="board"><h2>Monthly board report</h2>
    <p class="small muted">Last month's events, sign-ins, what's coming, and open money and repairs.</p>
    <label>Month</label><input type="month" name="month" value="<?= h($month) ?>"><p style="margin-top:8px"><button class="btn sm">Build</button></p></form>
  <form class="card" method="get"><input type="hidden" name="r" value="jib"><h2>Jib Sheet starter</h2>
    <p class="small muted">Next month's events and thanks to last month's hosts and volunteers. Due around the 20th.</p><p><button class="btn sm">Build</button></p></form>
  <form class="card" method="get"><input type="hidden" name="r" value="year"><h2>Year in review</h2>
    <p class="small muted">Events, attendance, profit, and every host.</p><label>Year</label><input type="number" name="y" value="<?= (int) ($_GET['y'] ?? date('Y')) ?>">
    <p style="margin-top:8px"><button class="btn sm">Build</button></p></form>
</div>
<p class="small muted noprint">Event close-out summaries are on each event's page.</p>
<?php if ($r !== '' && $body !== ''): ?>
  <p class="row gap noprint" style="margin-top:16px">
    <a class="btn" href="?<?= h(http_build_query(array_merge($_GET, ['format' => 'doc']))) ?>">Download for Word</a>
    <button type="button" class="btn ghost" onclick="window.print()">Print</button></p>
  <article class="printable"><?= $body ?></article>
<?php endif;
ph_foot();
