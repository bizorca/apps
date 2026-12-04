<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();

$id = (int) ($_GET['id'] ?? 0);
$e  = ph_event($id);
if (!$e) {
    http_response_code(404);
    ph_head('Not found');
    echo '<p>No such event. <a href="' . ph_url('events.php') . '">All events</a></p>';
    ph_foot();
    exit;
}
$db = ph_db();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    switch ($act) {
        case 'toggle':
            ph_toggle_item((int) $_POST['item'], ($_POST['to'] ?? '') === '1');
            ph_redirect('event.php?id=' . $id . '#checklist');
        case 'add_item':
            $label = trim((string) ($_POST['label'] ?? ''));
            if ($label !== '') {
                $due = ($_POST['due'] ?? '') !== '' ? $_POST['due'] : null;
                $db->prepare('INSERT INTO ph_event_checklist (event_id, label, due_date, sort) VALUES (?, ?, ?, ?)')
                   ->execute([$id, $label, $due, 500]);
            }
            ph_redirect('event.php?id=' . $id . '#checklist');
        case 'del_item':
            $db->prepare('DELETE FROM ph_event_checklist WHERE id = ? AND event_id = ?')->execute([(int) $_POST['item'], $id]);
            ph_redirect('event.php?id=' . $id . '#checklist');
        case 'add_vol':
            $name = trim((string) ($_POST['name'] ?? ''));
            $role = (string) ($_POST['role'] ?? 'helper');
            if ($name !== '' && isset(PH_ROLES[$role])) {
                $p = ph_person_by_name($name);
                if (!$p) {
                    $db->prepare('INSERT INTO ph_people (name) VALUES (?)')->execute([$name]);
                    $p = ph_person_by_name($name);
                }
                if (!empty($_POST['knows'])) {
                    $db->prepare('UPDATE ph_people SET knows_operation = 1 WHERE id = ?')->execute([$p['id']]);
                }
                $db->prepare('INSERT INTO ph_event_volunteers (event_id, role, person_id, name) VALUES (?, ?, ?, ?)')
                   ->execute([$id, $role, $p['id'], $p['name']]);
            }
            ph_redirect('event.php?id=' . $id . '#staffing');
        case 'del_vol':
            $db->prepare('DELETE FROM ph_event_volunteers WHERE id = ? AND event_id = ?')->execute([(int) $_POST['vol'], $id]);
            ph_redirect('event.php?id=' . $id . '#staffing');
        case 'slots':
            $slots = [];
            foreach (PH_ROLES as $r => $_) {
                $n = (int) ($_POST['slot_' . $r] ?? 0);
                if ($n > 0) {
                    $slots[$r] = $n;
                }
            }
            ph_save_event(['slots' => json_encode($slots)], $id);
            ph_redirect('event.php?id=' . $id . '#staffing');
        case 'staffing':
            ph_save_event(['registered' => ph_int($_POST['registered'] ?? ''), 'staffing_note' => trim((string) ($_POST['staffing_note'] ?? ''))], $id);
            ph_flash('Staffing saved.');
            ph_redirect('event.php?id=' . $id . '#staffing');
        case 'status':
            if (isset(PH_STATUSES[$_POST['status'] ?? ''])) {
                ph_save_event(['status' => $_POST['status']], $id);
            }
            ph_redirect('event.php?id=' . $id);
        case 'closeout':
            ph_save_event([
                'attendance' => ph_int($_POST['attendance'] ?? ''),
                'revenue'    => ph_num($_POST['revenue'] ?? ''),
                'expense'    => ph_num($_POST['expense'] ?? ''),
                'bar_sales'  => ph_num($_POST['bar_sales'] ?? ''),
                'notes'      => trim((string) ($_POST['notes'] ?? '')),
            ], $id);
            if (($e['status'] ?? '') !== 'closed' && $e['event_date'] < ph_today() && $e['status'] !== 'cancelled') {
                ph_save_event(['status' => 'held'], $id);
            }
            ph_flash('Close-out numbers saved.');
            ph_redirect('event.php?id=' . $id . '#closeout');
        case 'log_draft':
            $db->prepare('INSERT INTO ph_comms (event_id, kind, to_text, subject, body) VALUES (?, ?, ?, ?, ?)')
               ->execute([$id, (string) $_POST['kind'], mb_substr((string) $_POST['to'], 0, 500), (string) $_POST['subject'], (string) $_POST['body']]);
            $key = ['mb' => 'sent_mb'][$_POST['kind']] ?? null;
            if ($key) {
                $it = $db->prepare('SELECT id FROM ph_event_checklist WHERE event_id = ? AND item_key = ? AND done_at IS NULL');
                $it->execute([$id, $key]);
                if ($iid = $it->fetchColumn()) {
                    ph_toggle_item((int) $iid, true);
                }
            }
            ph_flash('Logged as sent.');
            ph_redirect('event.php?id=' . $id . '#drafts');
        case 'add_reimb':
            if (trim((string) $_POST['payee']) !== '') {
                $db->prepare('INSERT INTO ph_reimbursements (event_id, payee, amount, purpose, received_on) VALUES (?, ?, ?, ?, ?)')
                   ->execute([$id, trim($_POST['payee']), ph_num($_POST['amount'] ?? '') ?? 0, trim((string) $_POST['purpose']), ph_today()]);
            }
            ph_redirect('event.php?id=' . $id . '#money');
    }
    ph_redirect('event.php?id=' . $id);
}

$e      = ph_event($id);
$items  = ph_checklist($id);
$vols   = ph_volunteers($id);
$staff  = ph_staffing($e, $vols);
$people = ph_people('active = 1');
$comms  = $db->prepare('SELECT * FROM ph_comms WHERE event_id = ? ORDER BY created_at DESC');
$comms->execute([$id]);
$comms  = $comms->fetchAll();
$reimb  = $db->prepare('SELECT * FROM ph_reimbursements WHERE event_id = ? ORDER BY id');
$reimb->execute([$id]);
$reimb  = $reimb->fetchAll();
$today  = ph_today();
$days   = ph_days_from_today($e['event_date']);
$profit = ph_profit($e);
$est    = ph_est_profit($e);

$phase = function (?string $due) use ($e): string {
    if (!$due) {
        return 'Your own items';
    }
    $before = (int) (new DateTimeImmutable($due))->diff(new DateTimeImmutable($e['event_date']))->format('%r%a');
    return match (true) {
        $before >= 60 => 'About 90 days out',
        $before >= 21 => '60 to 21 days out',
        $before >= 1  => 'The weeks before',
        default       => 'After the event',
    };
};
$doneN = count(array_filter($items, fn($i) => $i['done_at']));

ph_head($e['name'], 'events.php');
?>
<p class="small noprint"><a href="<?= ph_url('calendar.php?m=' . substr($e['event_date'], 0, 7)) ?>">← <?= h(ph_date($e['event_date'], 'F Y')) ?></a></p>
<div class="row between gap">
  <div>
    <h1><?= h($e['name']) ?></h1>
    <p class="row gap" style="margin-top:-6px">
      <b><?= h(ph_date($e['event_date'], 'l, F j, Y')) ?></b>
      <span class="muted"><?= h(ph_time12($e['start_time'])) ?> to <?= h(ph_time12($e['end_time'])) ?></span>
      <?= ph_size_chip($e) ?> <?= ph_status_chip($e['status']) ?>
      <span class="chip"><?= h(PH_TYPES[$e['type']] ?? $e['type']) ?></span>
      <span class="muted small"><?= $days === 1 ? 'tomorrow' : ($days > 1 ? $days . ' days out' : ($days === 0 ? 'today' : ($days === -1 ? 'yesterday' : abs($days) . ' days ago'))) ?></span>
    </p>
  </div>
  <div class="row gap noprint">
    <form method="post" class="row gap"><?= tl_csrf_field() ?><input type="hidden" name="act" value="status">
      <select name="status" aria-label="Status"><?php foreach (PH_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $k === $e['status'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
      <button class="btn ghost sm">Set</button></form>
    <a class="btn" href="<?= ph_url('event-edit.php?id=' . $id) ?>">Edit details</a>
  </div>
</div>

<div class="grid2">
  <section class="card" id="checklist">
    <div class="row between"><h2>Checklist</h2><span class="small muted"><?= $doneN ?> of <?= count($items) ?> done</span></div>
    <?php if ($items): ?><div class="bar" aria-hidden="true"><i style="width:<?= round($doneN / max(1, count($items)) * 100) ?>%"></i></div><?php endif; ?>
    <?php $cur = null; foreach ($items as $it):
      $ph = $phase($it['due_date']);
      if ($ph !== $cur): if ($cur !== null) echo '</ul>'; $cur = $ph; ?><div class="phase"><?= h($ph) ?></div><ul class="check"><?php endif;
      $late = !$it['done_at'] && $it['due_date'] && $it['due_date'] < $today; ?>
      <li class="<?= $it['done_at'] ? 'done' : '' ?><?= $late ? ' late' : '' ?>">
        <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="item" value="<?= (int) $it['id'] ?>"><input type="hidden" name="to" value="<?= $it['done_at'] ? '0' : '1' ?>">
          <button class="box" aria-label="<?= $it['done_at'] ? 'Uncheck' : 'Check' ?>: <?= h($it['label']) ?>"><?= $it['done_at'] ? '✓' : '' ?></button></form>
        <span class="lbl"><?= h($it['label']) ?></span>
        <span class="due" title="<?= $it['done_at'] ? 'Done ' . h($it['done_at']) : '' ?>"><?= $it['done_at'] ? h(ph_date(substr($it['done_at'], 0, 10), 'M j')) : ($it['due_date'] ? 'due ' . h(ph_date($it['due_date'], 'M j')) : '') ?></span>
        <form method="post" class="inline noprint"><?= tl_csrf_field() ?><input type="hidden" name="act" value="del_item"><input type="hidden" name="item" value="<?= (int) $it['id'] ?>">
          <button class="copy" data-confirm="Remove this item from this event?" aria-label="Remove">×</button></form>
      </li>
    <?php endforeach; if ($cur !== null) echo '</ul>'; ?>
    <?php if (!$items): ?><p class="muted">No checklist on this one (closed nights don't get one).</p><?php endif; ?>
    <form method="post" class="form noprint" style="margin-top:12px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add_item">
      <div class="full"><label for="ni">Add an item for this event</label><input id="ni" name="label" placeholder="e.g., Borrow Tish's silver trays"></div>
      <div><label for="nd">Due</label><input id="nd" type="date" name="due"></div>
      <div style="align-self:end"><button class="btn sm">Add</button></div>
    </form>
  </section>

  <div>
    <section class="card" id="staffing">
      <div class="row between"><h2>Staffing</h2><?= $staff['ok'] ? '<span class="chip ok">Covered</span>' : '<span class="chip warn">Needs work</span>' ?></div>
      <?php if ($staff['issues']): ?><ul class="issues"><?php foreach ($staff['issues'] as $i): ?><li><?= h($i) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <table class="t" style="margin-top:8px"><tr><th>Role</th><th>Needed</th><th>Who</th></tr>
        <?php $roles = array_unique(array_merge(array_keys($staff['need']), array_column($vols, 'role')));
        foreach (array_keys(PH_ROLES) as $r): if (!in_array($r, $roles, true)) continue; ?>
        <tr><td><?= h(PH_ROLES[$r]) ?></td><td class="num"><?= (int) ($staff['need'][$r] ?? 0) ?></td>
          <td><?php foreach ($vols as $v): if ($v['role'] !== $r) continue; ?>
            <span class="row gap" style="display:inline-flex"><?= h($v['name']) ?><?= $v['knows_operation'] ? ' <span title="Knows the whole operation">⚓</span>' : '' ?>
              <form method="post" class="inline noprint"><?= tl_csrf_field() ?><input type="hidden" name="act" value="del_vol"><input type="hidden" name="vol" value="<?= (int) $v['id'] ?>"><button class="copy" aria-label="Remove <?= h($v['name']) ?>">×</button></form></span><br>
          <?php endforeach; ?></td></tr>
        <?php endforeach; ?>
      </table>
      <form method="post" class="form noprint" style="margin-top:10px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add_vol">
        <div><label for="vr">Role</label><select id="vr" name="role"><?php $firstShort = array_key_first($staff['short']) ?? 'helper'; foreach (PH_ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $k === $firstShort ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
        <div><label for="vn">Name</label><input id="vn" name="name" list="people" required></div>
        <div class="full"><label><input type="checkbox" name="knows" value="1"> Knows the whole operation</label></div>
        <div><button class="btn sm">Add volunteer</button></div>
      </form>
      <datalist id="people"><?php foreach ($people as $p): ?><option value="<?= h($p['name']) ?>"><?php endforeach; ?></datalist>
      <details class="noprint" style="margin-top:8px"><summary class="small">Change how many of each role this night needs</summary>
        <form method="post" class="form"><?= tl_csrf_field() ?><input type="hidden" name="act" value="slots">
          <?php foreach (PH_ROLES as $k => $l): ?><div><label><?= h($l) ?></label><input type="number" min="0" max="20" name="slot_<?= $k ?>" value="<?= (int) ($staff['need'][$k] ?? 0) ?>"></div><?php endforeach; ?>
          <div style="align-self:end"><button class="btn sm">Save</button></div></form>
      </details>
      <form method="post" class="form noprint" style="margin-top:10px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="staffing">
        <div><label for="rg">Registered so far</label><input id="rg" type="number" min="0" name="registered" value="<?= h((string) $e['registered']) ?>"></div>
        <div class="full"><label for="sn">Staffing notes and decisions (stay open, close, who stepped in)</label><textarea id="sn" name="staffing_note" rows="2"><?= h($e['staffing_note']) ?></textarea></div>
        <div><button class="btn sm">Save</button></div>
      </form>
      <?php $mb = ph_contact('Mary'); $mbPhone = $mb ? trim((string) $mb['phone']) : ''; ?>
      <?php if (!$staff['ok'] && $mbPhone !== ''): $tel = preg_replace('/[^0-9+]/', '', $mbPhone); ?>
        <p class="row gap noprint" style="margin-top:10px"><a class="btn sm" href="tel:<?= h($tel) ?>">Call Mary Beth</a><a class="btn ghost sm" href="sms:<?= h($tel) ?>">Text Mary Beth</a><span class="small muted"><?= h($mbPhone) ?></span></p>
      <?php endif; ?>
      <p class="small muted">Rule of thumb: 10 registered, try to stay open. Ask Peggy to check whether registrants can step up, and ask Mary Beth to send the volunteer call. Closing is the last resort, decided by you, Peggy, and Mary Beth together.</p>
    </section>

    <section class="card">
      <h2>Details</h2>
      <table class="t">
        <tr><th>Hosts</th><td><?= h($e['hosts'] ?: '—') ?><?= $e['host_email'] ? '<br><span class="small">' . h($e['host_email']) . '</span>' : '' ?><?= $e['host_phone'] ? ' <span class="small">' . h($e['host_phone']) . '</span>' : '' ?></td></tr>
        <?php if ($e['type'] === 'private'): ?><tr><th>Sponsor</th><td><?= h($e['sponsor'] ?: '—') ?></td></tr><?php endif; ?>
        <tr><th>Price</th><td><?= $e['fee'] !== null ? ph_money($e['fee'], true) . ' per person' : '—' ?></td></tr>
        <tr><th>Guest limit</th><td><?= h((string) ($e['guest_cap'] ?? '—')) ?><?= $e['reg_deadline'] ? ' · register by ' . h(ph_date($e['reg_deadline'], 'M j')) : '' ?></td></tr>
        <tr><th>Estimate</th><td><?= $e['est_guests'] ? (int) $e['est_guests'] . ' guests · ' : '' ?><?= $e['est_revenue'] !== null ? 'revenue ' . ph_money($e['est_revenue']) . ' · ' : '' ?><?= $e['est_expense'] !== null ? 'cost ' . ph_money($e['est_expense']) . ' · ' : '' ?><?= $est !== null ? '<b>' . ph_money($est) . '</b>' : '—' ?></td></tr>
        <tr><th>Cocktail</th><td><?= h($e['cocktail'] ?: '—') ?></td></tr>
        <tr><th>Menu</th><td><?= nl2br(h($e['menu'] ?: '—')) ?></td></tr>
        <tr><th>Blurb</th><td><?= nl2br(h($e['blurb'] ?: '—')) ?></td></tr>
        <tr><th>Special needs</th><td><?= nl2br(h($e['special_needs'] ?: '—')) ?></td></tr>
        <?php if ($e['source']): ?><tr><th>Imported from</th><td class="small muted"><?= h($e['source']) ?></td></tr><?php endif; ?>
      </table>
    </section>
  </div>
</div>

<div class="grid2">
  <section class="card" id="closeout">
    <h2>Close-out</h2>
    <p class="small muted">From the supervisor's write-up (attendee count and volunteer names) and the receipts.</p>
    <form method="post" class="form"><?= tl_csrf_field() ?><input type="hidden" name="act" value="closeout">
      <div><label>Attendance</label><input type="number" min="0" name="attendance" value="<?= h((string) $e['attendance']) ?>"></div>
      <div><label>Ticket revenue</label><input name="revenue" inputmode="decimal" value="<?= h((string) $e['revenue']) ?>"></div>
      <div><label>Food and other costs</label><input name="expense" inputmode="decimal" value="<?= h((string) $e['expense']) ?>"></div>
      <div><label>Bar sales</label><input name="bar_sales" inputmode="decimal" value="<?= h((string) $e['bar_sales']) ?>"></div>
      <div class="full"><label>Notes for next time</label><textarea name="notes" rows="2"><?= h($e['notes']) ?></textarea></div>
      <div><button class="btn sm">Save close-out</button></div>
    </form>
    <?php if ($profit !== null): ?><p>Profit before the bar: <b style="color:<?= $profit < 0 ? 'var(--red)' : 'var(--ok)' ?>"><?= ph_money($profit, true) ?></b><?= $e['attendance'] ? ' · ' . ph_money($profit / max(1, (int) $e['attendance']), true) . ' per person' : '' ?></p><?php endif; ?>
    <p class="small"><a href="<?= ph_url('reports.php?r=closeout&id=' . $id) ?>">Close-out summary</a></p>
  </section>

  <section class="card" id="money">
    <h2>Reimbursements</h2>
    <?php if ($reimb): ?><table class="t"><tr><th>Payee</th><th class="num">Amount</th><th>Status</th></tr>
      <?php foreach ($reimb as $r): ?><tr><td><?= h($r['payee']) ?><div class="small muted"><?= h($r['purpose']) ?></div></td><td class="num"><?= ph_money($r['amount'], true) ?></td>
        <td class="small"><?= $r['paid_on'] ? 'Paid ' . h(ph_date($r['paid_on'], 'M j')) : ($r['sent_on'] ? 'Sent to Paul ' . h(ph_date($r['sent_on'], 'M j')) : 'Received') ?></td></tr><?php endforeach; ?></table>
    <?php else: ?><p class="muted small">None yet.</p><?php endif; ?>
    <form method="post" class="form noprint" style="margin-top:8px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add_reimb">
      <div><label>Payee</label><input name="payee" list="people" required></div>
      <div><label>Amount</label><input name="amount" inputmode="decimal" required></div>
      <div class="full"><label>For</label><input name="purpose" placeholder="Groceries, Costco"></div>
      <div><button class="btn sm">Add</button></div>
    </form>
    <p class="small"><a href="<?= ph_url('money.php') ?>">All reimbursements</a></p>
  </section>
</div>

<section class="card" id="drafts">
  <h2>Email drafts</h2>
  <p class="small muted">Nothing here is sent. Copy each part into Gmail, or open it in Gmail ready to check and send from <?= h(ph_setting('from_email')) ?>. "Mark as sent" logs it.</p>
  <?php foreach (PH_DRAFT_KINDS as $k => $label):
    if ($k === 'paul' && !$reimb) continue;
    if (in_array($k, ['supervisor', 'thanks'], true) && $days > 7) continue;
    if ($k === 'peggy_low' && $staff['ok']) continue;
    if ($k === 'oncall' && !$staff['short']) continue;
    $sent = array_filter($comms, fn($c) => $c['kind'] === $k); ?>
    <details><summary><?= h($label) ?><?= $sent ? ' <span class="chip ok">sent ' . h(ph_date(substr(reset($sent)['created_at'], 0, 10), 'M j')) . '</span>' : '' ?></summary>
      <?= ph_draft_box(ph_draft($k, $e), $id) ?></details>
  <?php endforeach; ?>
  <?php if ($comms): ?><h3 style="margin-top:14px">Sent log</h3><ul class="plain small"><?php foreach ($comms as $c): ?><li><span class="d"><?= h(ph_date(substr($c['created_at'], 0, 10), 'M j')) ?></span> <?= h($c['subject']) ?> <span class="muted">to <?= h(mb_strimwidth($c['to_text'], 0, 80, '…')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php ph_foot();
