<?php
declare(strict_types=1);

/* ───────────────────────────────────────────── events ─── */

function ph_event(int $id): ?array
{
    $st = ph_db()->prepare('SELECT * FROM ph_events WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function ph_events_between(string $from, string $to, bool $includeClosedNights = true): array
{
    $sql = 'SELECT * FROM ph_events WHERE event_date BETWEEN ? AND ?'
         . ($includeClosedNights ? '' : " AND type <> 'closed'")
         . ' ORDER BY event_date, start_time, id';
    $st = ph_db()->prepare($sql);
    $st->execute([$from, $to]);
    return $st->fetchAll();
}

/**
 * Big vs. smaller, Jassen's rule (2026-12-04):
 *   big     = themed or special member-chef dinners, fee of $25 or more, visiting-club
 *             events, Change of Watch, holiday parties
 *   smaller = Wednesday socials and Lite Bites, burgers and dogs, potlucks, pizza, tastings
 * A manual choice on the event always wins.
 */
function ph_auto_size(array $e): string
{
    if (in_array($e['type'] ?? 'club', ['private', 'meeting', 'training', 'closed'], true)) {
        return 'smaller';
    }
    $name = strtolower((string) ($e['name'] ?? ''));
    $fee  = ph_num($e['fee'] ?? null);
    if (preg_match('/lite bites|burger|dogs|potluck|pizza|tasting|social|wednesday|happy hour|game|movie|meeting|training|seminar|cleaning/', $name)) {
        return $fee !== null && $fee >= 25 ? 'big' : 'smaller';
    }
    if ($fee !== null && $fee >= 25) {
        return 'big';
    }
    if (preg_match('/change of watch|holiday|christmas|new year|thanksgiving|friendsgiving|yacht club|\byc\b|visiting|rendezvous|gala|dinner|opening day|luau|ferragosto|oktoberfest|feast|fest\b|party|celebration|prime rib|cioppino/', $name)) {
        return 'big';
    }
    return 'smaller';
}

/** Volunteer slots a night needs, before any edits. */
function ph_default_slots(array $e): array
{
    $type = $e['type'] ?? 'club';
    if (in_array($type, ['private', 'meeting', 'closed'], true)) {
        return [];
    }
    $big   = ($e['size'] ?? 'smaller') === 'big';
    $slots = ['supervisor' => 1, 'cashier' => 1, 'bartender' => $big ? 2 : 1, 'helper' => $big ? 4 : 2];
    if (preg_match('/burger|dogs|grill|bbq|barbecue|brats/i', (string) ($e['name'] ?? ''))) {
        $slots['grillmeister'] = 1;
    }
    return $slots;
}

function ph_slots(array $e): array
{
    $s = json_decode((string) ($e['slots'] ?? ''), true);
    return is_array($s) ? array_map('intval', $s) : ph_default_slots($e);
}

const PH_EVENT_FIELDS = [
    'event_date', 'start_time', 'end_time', 'name', 'type', 'size', 'size_manual', 'status', 'hosts',
    'host_email', 'host_phone', 'blurb', 'menu', 'cocktail', 'special_needs', 'fee', 'guest_cap',
    'reg_deadline', 'est_guests', 'est_revenue', 'est_expense', 'registered', 'attendance', 'revenue',
    'expense', 'bar_sales', 'slots', 'sponsor', 'staffing_note', 'notes', 'source',
];

/** Insert or update. New events in the future get a checklist. Returns the id. */
function ph_save_event(array $in, ?int $id = null): int
{
    $db  = ph_db();
    $old = $id ? ph_event($id) : null;
    $e   = array_merge($old ?? [], $in);

    if (empty($e['size_manual'])) {
        $e['size'] = ph_auto_size($e);
    }
    if (($e['slots'] ?? '') === '' || ($old && ($old['size'] ?? '') !== ($e['size'] ?? '') && empty($in['slots']))) {
        $e['slots'] = json_encode(ph_default_slots($e));
    }
    if (($e['type'] ?? '') === 'private' && in_array($e['status'] ?? '', ['host_needed', 'info_needed'], true)) {
        $e['status'] = 'private';
    }

    $cols = array_values(array_filter(PH_EVENT_FIELDS, fn($c) => array_key_exists($c, $e)));
    $vals = array_map(fn($c) => $e[$c] === '' && !in_array($c, ['name', 'hosts', 'host_email', 'host_phone', 'cocktail', 'slots', 'sponsor', 'source', 'start_time', 'end_time', 'status', 'type', 'size'], true) ? null : $e[$c], $cols);

    if ($old) {
        $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
        $db->prepare("UPDATE ph_events SET $set WHERE id = ?")->execute([...$vals, $id]);
        if ($old['event_date'] !== $e['event_date']) {
            $shift = (int) (new DateTimeImmutable($old['event_date']))->diff(new DateTimeImmutable($e['event_date']))->format('%r%a');
            $db->prepare('UPDATE ph_event_checklist SET due_date = DATE_ADD(due_date, INTERVAL ? DAY) WHERE event_id = ? AND due_date IS NOT NULL')
               ->execute([$shift, $id]);
        }
        if ($old['size'] !== $e['size'] || $old['type'] !== $e['type']) {
            ph_sync_checklist_extras($id);
        }
        return $id;
    }

    $db->prepare('INSERT INTO ph_events (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
       ->execute($vals);
    $newId = (int) $db->lastInsertId();
    // Meetings get no event checklist: no host, food, bar, or staffing to line up.
    if (!in_array($e['type'] ?? 'club', ['closed', 'meeting'], true)) {
        ph_build_checklist($newId);
    }
    return $newId;
}

/* ───────────────────────────────────────────── checklist ─── */

function ph_template_applies(string $applies, array $e): bool
{
    return $applies === 'all'
        || ($applies === 'big' && ($e['size'] ?? '') === 'big')
        || ($applies === 'private' && ($e['type'] ?? '') === 'private');
}

function ph_build_checklist(int $eventId): void
{
    $e = ph_event($eventId);
    if (!$e) {
        return;
    }
    $db  = ph_db();
    $ins = $db->prepare('INSERT INTO ph_event_checklist (event_id, label, due_date, item_key, sort, done_at) VALUES (?, ?, ?, ?, ?, ?)');
    $past = $e['event_date'] < ph_today();
    $finished = in_array($e['status'], ['closed', 'cancelled'], true);
    foreach ($db->query('SELECT * FROM ph_checklist_template WHERE active = 1 ORDER BY sort, id') as $t) {
        if (!ph_template_applies($t['applies'], $e)) {
            continue;
        }
        $due  = ph_add_days($e['event_date'], -(int) $t['days_before']);
        $done = $finished || ph_auto_done($t['item_key'], $e) || ($past && $t['days_before'] > 0) ? date('Y-m-d H:i:s') : null;
        $ins->execute([$eventId, $t['label'], $due, $t['item_key'], (int) $t['sort'], $done]);
    }
}

/** Items a new event already satisfies, from what's on the event itself. */
function ph_auto_done(string $key, array $e): bool
{
    $stage = array_search($e['status'] ?? 'host_needed', array_keys(PH_STATUSES), true);
    return match ($key) {
        'reserved' => true,
        'host'     => trim((string) $e['hosts']) !== '' || ($e['type'] ?? '') === 'private' || ($stage !== false && $stage >= 1),
        'size'     => true,   // set automatically; change it on the event if the rule got it wrong
        'info'     => $stage !== false && $stage >= 2,
        'sent_mb'  => $stage !== false && $stage >= 2 && ($e['status'] ?? '') !== 'private',
        'on_calendar' => in_array($e['status'] ?? '', ['on_calendar', 'held', 'closed'], true),
        'closed'   => ($e['status'] ?? '') === 'closed',
        default    => false,
    };
}

/** Add big- or private-only items after the event's size or type changes; drop unchecked ones that no longer apply. */
function ph_sync_checklist_extras(int $eventId): void
{
    $e  = ph_event($eventId);
    $db = ph_db();
    $have = [];
    $st = $db->prepare('SELECT id, label, done_at FROM ph_event_checklist WHERE event_id = ?');
    $st->execute([$eventId]);
    foreach ($st as $r) {
        $have[$r['label']] = $r;
    }
    $ins = $db->prepare('INSERT INTO ph_event_checklist (event_id, label, due_date, item_key, sort) VALUES (?, ?, ?, ?, ?)');
    $del = $db->prepare('DELETE FROM ph_event_checklist WHERE id = ?');
    foreach ($db->query("SELECT * FROM ph_checklist_template WHERE active = 1 AND applies <> 'all'") as $t) {
        $applies = ph_template_applies($t['applies'], $e);
        if ($applies && !isset($have[$t['label']])) {
            $ins->execute([$eventId, $t['label'], ph_add_days($e['event_date'], -(int) $t['days_before']), $t['item_key'], (int) $t['sort']]);
        } elseif (!$applies && isset($have[$t['label']]) && !$have[$t['label']]['done_at']) {
            $del->execute([$have[$t['label']]['id']]);
        }
    }
}

function ph_checklist(int $eventId): array
{
    $st = ph_db()->prepare('SELECT * FROM ph_event_checklist WHERE event_id = ? ORDER BY sort, id');
    $st->execute([$eventId]);
    return $st->fetchAll();
}

/** Tick or untick. Keyed items move the event along its pipeline. */
function ph_toggle_item(int $itemId, bool $done): void
{
    $db = ph_db();
    $st = $db->prepare('SELECT * FROM ph_event_checklist WHERE id = ?');
    $st->execute([$itemId]);
    $it = $st->fetch();
    if (!$it) {
        return;
    }
    $db->prepare('UPDATE ph_event_checklist SET done_at = ? WHERE id = ?')->execute([$done ? date('Y-m-d H:i:s') : null, $itemId]);
    if (!$done) {
        return;
    }
    $e = ph_event((int) $it['event_id']);
    $order = array_keys(PH_STATUSES);
    $at = array_search($e['status'], $order, true);
    $to = match ($it['item_key']) {
        'host'        => 'info_needed',
        'info'        => 'info_needed',
        'sent_mb'     => 'sent_mb',
        'on_calendar' => 'on_calendar',
        'closed'      => 'closed',
        default       => null,
    };
    if ($to && $e['type'] !== 'private' && array_search($to, $order, true) > $at && $e['status'] !== 'cancelled') {
        $db->prepare('UPDATE ph_events SET status = ? WHERE id = ?')->execute([$to, $e['id']]);
    }
}

/* ───────────────────────────────────────────── staffing ─── */

function ph_volunteers(int $eventId): array
{
    $st = ph_db()->prepare('SELECT v.*, p.knows_operation, p.email, p.phone FROM ph_event_volunteers v
                            LEFT JOIN ph_people p ON p.id = v.person_id WHERE v.event_id = ? ORDER BY FIELD(v.role,
                            "host","chef","supervisor","cashier","bartender","grillmeister","helper"), v.name');
    $st->execute([$eventId]);
    return $st->fetchAll();
}

/**
 * Corey's rules of thumb (2026-12-04): with 10 or more registered, try to stay
 * open. Closing is the last resort, decided by the Rear Commodore, Peggy, and
 * Mary Beth together (Mary Beth, 2026-12-04). Never open without someone there who understands the whole operation.
 */
function ph_staffing(array $e, ?array $vols = null): array
{
    $vols  = $vols ?? ph_volunteers((int) $e['id']);
    $need  = ph_slots($e);
    $have  = [];
    $knows = false;
    foreach ($vols as $v) {
        $have[$v['role']] = ($have[$v['role']] ?? 0) + 1;
        if (!empty($v['knows_operation'])) {
            $knows = true;
        }
    }
    $short = [];
    foreach ($need as $role => $n) {
        if (($have[$role] ?? 0) < $n) {
            $short[$role] = $n - ($have[$role] ?? 0);
        }
    }
    $threshold = (int) ph_setting('open_threshold', '10');
    $reg       = $e['registered'] !== null ? (int) $e['registered'] : null;
    $issues    = [];
    if ($short) {
        $issues[] = 'Short: ' . implode(', ', array_map(fn($r, $n) => $n . ' ' . strtolower(PH_ROLES[$r] ?? $r) . ($n > 1 ? 's' : ''), array_keys($short), $short));
    }
    if ($need && !$knows) {
        $issues[] = 'Nobody marked as knowing the whole operation';
    }
    if ($reg !== null && $reg < $threshold && in_array($e['type'], ['club', 'training'], true)) {
        $issues[] = "Only $reg registered (rule of thumb: $threshold to stay open). Talk with Peggy and Mary Beth";
    }
    return ['need' => $need, 'have' => $have, 'short' => $short, 'knows' => $knows, 'issues' => $issues, 'ok' => !$issues];
}

/* ───────────────────────────────────────────── people ─── */

function ph_people(string $where = '1=1', array $args = []): array
{
    $st = ph_db()->prepare("SELECT * FROM ph_people WHERE $where ORDER BY name");
    $st->execute($args);
    return $st->fetchAll();
}

function ph_person_by_name(string $name): ?array
{
    $st = ph_db()->prepare('SELECT * FROM ph_people WHERE name = ?');
    $st->execute([trim($name)]);
    return $st->fetch() ?: null;
}

function ph_contact(string $firstName): ?array
{
    $st = ph_db()->prepare('SELECT * FROM ph_people WHERE is_contact = 1 AND name LIKE ? ORDER BY id LIMIT 1');
    $st->execute([$firstName . '%']);
    return $st->fetch() ?: null;
}

/** Hosts ranked by events hosted in a date range, from the free-text host field. */
function ph_host_ranking(string $from, string $to): array
{
    $count = [];
    foreach (ph_events_between($from, $to, false) as $e) {
        if ($e['status'] === 'cancelled') {
            continue;
        }
        foreach (array_unique(ph_split_names($e['hosts'])) as $n) {
            $count[$n] = ($count[$n] ?? 0) + 1;
        }
    }
    arsort($count);
    return $count;
}

/* ───────────────────────────────────────────── alerts ─── */

/** Everything the dashboard should shout about, within the planning horizon. */
function ph_alerts(): array
{
    $today = ph_today();
    $end   = ph_add_days($today, ph_horizon());
    $db    = ph_db();
    $a     = ['host' => [], 'info' => [], 'mb' => [], 'staff' => [], 'overdue' => [], 'closeout' => [], 'bigmonths' => []];

    foreach (ph_events_between($today, $end, false) as $e) {
        if ($e['status'] === 'cancelled') {
            continue;
        }
        if ($e['status'] === 'host_needed') {
            $a['host'][] = $e;
        } elseif ($e['status'] === 'info_needed') {
            $a['info'][] = $e;
        }
        if (in_array($e['status'], ['host_needed', 'info_needed'], true) && ph_days_from_today($e['event_date']) <= 45 && $e['type'] !== 'private') {
            $a['mb'][] = $e;
        }
        if (ph_days_from_today($e['event_date']) <= 14) {
            $s = ph_staffing($e);
            if (!$s['ok']) {
                $a['staff'][] = ['event' => $e, 'issues' => $s['issues']];
            }
        }
    }

    $st = $db->prepare("SELECT c.*, e.name, e.event_date FROM ph_event_checklist c JOIN ph_events e ON e.id = c.event_id
                        WHERE c.done_at IS NULL AND c.due_date < ? AND e.status <> 'cancelled' AND e.event_date >= ?
                        ORDER BY c.due_date LIMIT 60");
    $st->execute([$today, ph_add_days($today, -45)]);
    $a['overdue'] = $st->fetchAll();

    $st = $db->prepare("SELECT * FROM ph_events WHERE event_date < ? AND event_date >= ? AND type NOT IN ('closed','meeting')
                        AND status NOT IN ('closed','cancelled') ORDER BY event_date");
    $st->execute([$today, ph_add_days($today, -60)]);
    $a['closeout'] = $st->fetchAll();

    $st = $db->prepare("SELECT DATE_FORMAT(event_date, '%Y-%m') m, COUNT(*) n FROM ph_events WHERE size = 'big' AND type <> 'closed'
                        AND status <> 'cancelled' AND event_date BETWEEN ? AND ? GROUP BY m HAVING n > 1");
    $st->execute([$today, $end]);
    $a['bigmonths'] = $st->fetchAll();

    return $a;
}

function ph_big_count(string $month): int
{
    $st = ph_db()->prepare("SELECT COUNT(*) FROM ph_events WHERE size = 'big' AND type <> 'closed' AND status <> 'cancelled' AND DATE_FORMAT(event_date, '%Y-%m') = ?");
    $st->execute([$month]);
    return (int) $st->fetchColumn();
}

/* ───────────────────────────────────────────── money ─── */

function ph_profit(array $e): ?float
{
    if ($e['revenue'] === null && $e['expense'] === null) {
        return null;
    }
    return (float) $e['revenue'] - (float) $e['expense'];
}

function ph_est_profit(array $e): ?float
{
    $rev = $e['est_revenue'] !== null ? (float) $e['est_revenue']
         : (($e['fee'] !== null && $e['est_guests'] !== null) ? (float) $e['fee'] * (int) $e['est_guests'] : null);
    if ($rev === null && $e['est_expense'] === null) {
        return null;
    }
    return (float) $rev - (float) $e['est_expense'];
}
