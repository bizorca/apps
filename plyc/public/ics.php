<?php
/*
 * Private calendar feed for Jassen's phone. No login (calendar apps can't sign
 * in); a long random token from Settings guards it instead, compared with
 * hash_equals. Event names, dates, hosts, and status only.
 */
require __DIR__ . '/_bootstrap.php';

$token = (string) ph_setting('ics_token', '');
if ($token === '' || !hash_equals($token, (string) ($_GET['t'] ?? ''))) {
    http_response_code(404);
    exit('Not found');
}

$from = ph_add_days(ph_today(), -120);
$to   = ph_add_days(ph_today(), 400);
$esc  = fn(string $s) => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s);
$fold = function (string $line): string {
    $out = '';
    while (strlen($line) > 74) {
        $cut = 74;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) $cut--;
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line . "\r\n";
};

$o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//PLYC Helm//EN\r\nCALSCALE:GREGORIAN\r\nX-WR-CALNAME:PLYC Helm\r\nX-WR-TIMEZONE:America/Los_Angeles\r\n";
foreach (ph_events_between($from, $to, false) as $e) {
    if ($e['status'] === 'cancelled') continue;
    $d = str_replace('-', '', $e['event_date']);
    $s = str_replace(':', '', $e['start_time']) . '00';
    $t = str_replace(':', '', $e['end_time']) . '00';
    $desc = (PH_STATUSES[$e['status']] ?? '') . ($e['size'] === 'big' ? ' · Big event' : '') . ($e['hosts'] ? "\nHosts: " . $e['hosts'] : '') . "\n" . PH_URL . '/event.php?id=' . $e['id'];
    $o .= "BEGIN:VEVENT\r\n";
    $o .= $fold('UID:plyc-helm-' . $e['id'] . '@tools.bizorca.com');
    $o .= 'DTSTAMP:' . gmdate('Ymd\THis\Z') . "\r\n";
    $o .= "DTSTART;TZID=America/Los_Angeles:{$d}T{$s}\r\nDTEND;TZID=America/Los_Angeles:{$d}T{$t}\r\n";
    $o .= $fold('SUMMARY:' . $esc(($e['status'] === 'host_needed' ? '[Host needed] ' : '') . $e['name']));
    $o .= $fold('DESCRIPTION:' . $esc($desc));
    $o .= $fold('URL:' . PH_URL . '/event.php?id=' . $e['id']);
    $o .= "LOCATION:Wreck Room\\, Port Ludlow Yacht Club\r\nEND:VEVENT\r\n";
}
$o .= "END:VCALENDAR\r\n";

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="plyc-helm.ics"');
echo $o;
