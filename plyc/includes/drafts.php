<?php
declare(strict_types=1);

/*
 * Email drafts. Helm never sends mail (Jassen's rule, 2026-12-04): he copies
 * each draft into Gmail from jassen.bowman@gmail.com, or opens it there with
 * the prefilled compose link. Mary Beth sends the member communications about
 * Wreck Room events, so the main announcement goes through her.
 */

const PH_DRAFT_KINDS = [
    'mb'         => 'Mary Beth: calendar and member announcement',
    'peggy_reg'  => 'Peggy: set up registration',
    'host'       => 'Host: planning details and headcount',
    'geoff'      => 'Geoff: bar special and bartenders',
    'oncall'     => 'On-call list: volunteers needed',
    'peggy_low'  => 'Peggy: low registration or staffing',
    'supervisor' => 'Supervisor: the write-up after the event',
    'paul'       => 'Paul: reimbursements',
    'thanks'     => 'Thank-you to hosts and volunteers',
    'liz'        => 'Liz: outside publicity (optional)',
];

function ph_addr(?array $p, string $fallback): string
{
    if ($p && trim($p['email']) !== '') {
        return $p['name'] . ' <' . $p['email'] . '>';
    }
    return $p ? $p['name'] . ' (add an email in People)' : $fallback;
}

function ph_sig(): string
{
    return str_replace('\n', "\n", ph_setting('signature', "Jassen Bowman\nRear Commodore, Port Ludlow Yacht Club"));
}

function ph_event_lines(array $e, bool $money = true): string
{
    $l   = [];
    $l[] = 'Event: ' . $e['name'];
    $l[] = 'Date: ' . ph_date($e['event_date'], 'l, F j, Y');
    $l[] = 'Time: ' . ph_time12($e['start_time']) . ' to ' . ph_time12($e['end_time']);
    if (trim((string) $e['hosts']) !== '') {
        $l[] = 'Hosts: ' . $e['hosts'];
    }
    if ($money && $e['fee'] !== null) {
        $l[] = 'Price: ' . ((float) $e['fee'] > 0 ? ph_money($e['fee'], fmod((float) $e['fee'], 1) != 0) . ' per person' : 'Free');
    }
    if ($e['guest_cap']) {
        $l[] = 'Limit: ' . $e['guest_cap'] . ' guests';
    }
    if ($e['reg_deadline']) {
        $l[] = 'Register by: ' . ph_date($e['reg_deadline'], 'l, F j');
    }
    if (trim((string) $e['menu']) !== '') {
        $l[] = "Menu:\n" . trim($e['menu']);
    }
    if (trim((string) $e['cocktail']) !== '') {
        $l[] = 'Specialty cocktail: ' . $e['cocktail'];
    }
    return implode("\n", $l);
}

/** @return array{kind:string,label:string,to:string,cc:string,bcc:string,subject:string,body:string} */
function ph_draft(string $kind, array $e): array
{
    $sig   = ph_sig();
    $date  = ph_date($e['event_date'], 'l, F j');
    $vols  = ph_volunteers((int) $e['id']);
    $staff = ph_staffing($e, $vols);
    $hostFirst = ($n = ph_split_names((string) $e['hosts'])) ? explode(' ', $n[0])[0] : 'there';
    $d = ['kind' => $kind, 'label' => PH_DRAFT_KINDS[$kind] ?? $kind, 'to' => '', 'cc' => '', 'bcc' => '', 'subject' => '', 'body' => ''];

    switch ($kind) {
        case 'mb':
            $d['to'] = ph_addr(ph_contact('Mary Beth'), 'Mary Beth Butkovic');
            $d['subject'] = 'For the calendar: ' . $e['name'] . ', ' . $date;
            $blurb = trim((string) $e['blurb']);
            $d['body'] = "Hi Mary Beth,\n\nHere's the next Wreck Room event for the calendar, Squarespace, and the member announcement.\n\n"
                . ph_event_lines($e) . "\n\n"
                . ($blurb !== '' ? "Blurb for the announcement:\n$blurb\n\n" : "The host is still finishing the blurb; I'll send it as soon as I have it.\n\n")
                . "Let me know if anything's missing.\n\nThanks,\n$sig";
            break;

        case 'peggy_reg':
            $d['to'] = ph_addr(ph_contact('Peggy'), 'Peggy Kulm');
            $d['subject'] = 'Registration: ' . $e['name'] . ', ' . $date;
            $d['body'] = "Hi Peggy,\n\nCould you set up registration for this one?\n\n" . ph_event_lines($e)
                . "\n\nThe guest limit includes volunteers and drop-ins. Please hold firm on the registration deadline; walk-ins are hard on the chefs.\n\nThanks,\n$sig";
            break;

        case 'host':
            $d['to'] = trim((string) $e['host_email']) !== '' ? $e['hosts'] . ' <' . $e['host_email'] . '>' : ($e['hosts'] ?: 'Host');
            $d['subject'] = $e['name'] . ' on ' . $date . ': details and headcount';
            $missing = [];
            foreach (['blurb' => 'a short blurb for the announcement', 'menu' => 'the menu', 'guest_cap' => 'the most guests you want to register, including volunteers and drop-ins', 'fee' => 'the price per person', 'est_expense' => 'your estimated food and décor costs', 'special_needs' => 'serving pieces, signage, or table setup you need'] as $f => $label) {
                if ($e[$f] === null || trim((string) $e[$f]) === '') {
                    $missing[] = '- ' . $label;
                }
            }
            $d['body'] = "Hi $hostFirst,\n\nThanks again for hosting " . $e['name'] . " on $date. "
                . ($missing ? "To get it on the calendar I still need:\n\n" . implode("\n", $missing) . "\n\nThe planning form has spaces for all of it, or just reply here."
                            : 'I have everything I need for the calendar.')
                . ($e['registered'] !== null ? "\n\nRight now " . $e['registered'] . ' people are registered.' : '')
                . "\n\nEvents run 5:00 to 8:00 pm in the Wreck Room unless we've agreed otherwise. Save your receipts for reimbursement.\n\nThanks,\n$sig";
            break;

        case 'geoff':
            $d['to'] = ph_addr(ph_contact('Geoff'), 'Geoff Charlton');
            $d['subject'] = 'Bar for ' . $e['name'] . ', ' . $date;
            $d['body'] = "Hi Geoff,\n\n" . $e['name'] . " is on $date"
                . (trim((string) $e['cocktail']) !== '' ? ', and the hosts would like a specialty cocktail: ' . $e['cocktail'] . '.' : '.')
                . "\n\nWe're planning for " . ($e['guest_cap'] ?: $e['est_guests'] ?: 'the usual crowd') . ' and need '
                . (ph_slots($e)['bartender'] ?? 1) . " bartender(s). Anything you need from me?\n\nThanks,\n$sig";
            break;

        case 'oncall':
            $short = $staff['short'] ?: ph_slots($e);
            $want  = array_keys($short);
            $list  = [];
            foreach (ph_people('on_call = 1 AND active = 1') as $p) {
                $roles = ph_csv($p['on_call_roles']);
                if (!$roles || array_intersect($roles, $want)) {
                    $list[] = trim($p['email']) !== '' ? $p['email'] : $p['name'] . ' (no email)';
                }
            }
            $d['to'] = ph_setting('from_email', 'jassen.bowman@gmail.com');
            $d['bcc'] = implode(', ', $list) ?: '(nobody on the on-call list yet: add people in People)';
            $d['subject'] = 'Can you help at the Wreck Room ' . ph_date($e['event_date'], 'l') . '?';
            $need = implode("\n", array_map(fn($r, $n) => "- $n " . strtolower(PH_ROLES[$r] ?? $r) . ($n > 1 ? 's' : ''), array_keys($short), $short));
            $d['body'] = "Hi everyone,\n\nYou're on my short list of people I can ask at the last minute, and I'm asking. "
                . $e['name'] . " is $date, " . ph_time12($e['start_time']) . " to " . ph_time12($e['end_time']) . ", and we're still short:\n\n$need\n\n"
                . "If you can take a spot, just reply and tell me which one. Thank you!\n\n$sig";
            break;

        case 'peggy_low':
            $d['to'] = ph_addr(ph_contact('Peggy'), 'Peggy Kulm');
            $d['subject'] = 'Staffing for ' . $e['name'] . ', ' . $date;
            $d['body'] = "Hi Peggy,\n\nChecking in on " . $e['name'] . " ($date). "
                . ($e['registered'] !== null ? 'We have ' . $e['registered'] . ' registered. ' : '')
                . ($staff['issues'] ? "Here's where it stands:\n\n- " . implode("\n- ", $staff['issues']) . "\n\n" : '')
                . "I'd rather stay open if we can. Could you check with a few of the people who registered to see whether anyone can step in to help? "
                . "If it doesn't come together, let's talk and decide together whether to close the night.\n\nThanks,\n$sig";
            break;

        case 'supervisor':
            $sup = array_values(array_filter($vols, fn($v) => $v['role'] === 'supervisor'));
            $d['to'] = $sup ? ($sup[0]['email'] ? $sup[0]['name'] . ' <' . $sup[0]['email'] . '>' : $sup[0]['name']) : 'Supervisor';
            $d['subject'] = 'After ' . $e['name'] . ': the quick write-up';
            $first = $sup ? explode(' ', $sup[0]['name'])[0] : 'there';
            $d['body'] = "Hi $first,\n\nThanks for supervising " . $e['name'] . " on $date. After the night, please send me two things:\n\n"
                . "- the number of people who attended\n- the names of the volunteers who worked\n\n"
                . "No write-up about how it went is needed. And please email a photo of the sign-in sheet to Kathleen Taylor and Peggy Kulm for the stats.\n\nThanks,\n$sig";
            break;

        case 'paul':
            $d['to'] = ph_addr(ph_contact('Paul'), 'Paul Harrington');
            $st = ph_db()->prepare('SELECT * FROM ph_reimbursements WHERE event_id = ? AND sent_on IS NULL');
            $st->execute([$e['id']]);
            $rows = $st->fetchAll();
            $total = array_sum(array_map(fn($r) => (float) $r['amount'], $rows));
            $d['subject'] = 'Reimbursements: ' . $e['name'] . ', ' . ph_date($e['event_date'], 'n/j/y');
            $d['body'] = "Hi Paul,\n\nAttached are the payment request forms and receipts for " . $e['name'] . " (" . ph_date($e['event_date'], 'F j, Y') . ").\n\n"
                . ($rows ? implode("\n", array_map(fn($r) => '- ' . $r['payee'] . ': ' . ph_money($r['amount'], true) . ($r['purpose'] ? ' (' . $r['purpose'] . ')' : ''), $rows)) . "\n\nTotal: " . ph_money($total, true) . "\n\n" : "- (add each request in Helm under Money)\n\n")
                . "Approved by me as Rear Commodore. Let me know if anything's missing.\n\nThanks,\n$sig";
            break;

        case 'thanks':
            $names = array_unique(array_merge(ph_split_names((string) $e['hosts']), array_column($vols, 'name')));
            $emails = [];
            foreach ($names as $n) {
                $p = ph_person_by_name($n);
                $emails[] = $p && $p['email'] ? $p['email'] : $n;
            }
            $d['to'] = ph_setting('from_email', 'jassen.bowman@gmail.com');
            $d['bcc'] = implode(', ', $emails);
            $d['subject'] = 'Thank you for ' . $e['name'];
            $d['body'] = "Hi everyone,\n\nThank you for making " . $e['name'] . " happen on $date."
                . ($e['attendance'] ? ' We had ' . $e['attendance'] . ' people through the door.' : '')
                . "\n\nThe Wreck Room runs on volunteers, and you showed up. I appreciate it.\n\n$sig";
            break;

        case 'liz':
            $d['to'] = ph_addr(ph_contact('Liz'), 'Liz Healy');
            $d['subject'] = 'Outside publicity: ' . $e['name'] . ', ' . $date;
            $d['body'] = "Hi Liz,\n\nIf there's room on the bulletin boards or in The Voice, this one's open to guests:\n\n" . ph_event_lines($e)
                . (trim((string) $e['blurb']) !== '' ? "\n\n" . trim($e['blurb']) : '') . "\n\nMary Beth is sending the member announcement.\n\nThanks,\n$sig";
            break;
    }
    return $d;
}

function ph_gmail_url(array $d): string
{
    $clean = fn(string $s) => implode(',', array_filter(array_map(function ($a) {
        return preg_match('/[^\s<>,]+@[^\s<>,]+/', $a, $m) ? $m[0] : '';
    }, explode(',', $s))));
    $q = [
        'authuser' => ph_setting('from_email', 'jassen.bowman@gmail.com'),
        'view'     => 'cm',
        'fs'       => '1',
        'to'       => $clean($d['to']),
        'cc'       => $clean($d['cc']),
        'bcc'      => $clean($d['bcc']),
        'su'       => $d['subject'],
        'body'     => $d['body'],
    ];
    return 'https://mail.google.com/mail/?' . http_build_query(array_filter($q, fn($v) => $v !== ''), '', '&', PHP_QUERY_RFC3986);
}
