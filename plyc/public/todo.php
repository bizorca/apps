<?php
/*
 * To Do: everything the Rear Commodore has to do or watch, on one page.
 * Pulls from his own tasks (ph_todos), event checklist items due within 14 days
 * (later ones stay on their event pages), this month's and next
 * month's duties, the Jib Sheet deadline, board action items that are his,
 * reimbursements to send, and close-outs. Ticking an item here ticks it at
 * its source.
 */
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();
$today = ph_today();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    $id  = (int) ($_POST['id'] ?? 0);
    switch ($act) {
        case 'add':
            $title = trim((string) ($_POST['title'] ?? ''));
            if ($title !== '') {
                $due = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['due_date'] ?? '') ? $_POST['due_date'] : null;
                $ev  = (int) ($_POST['event_id'] ?? 0) ?: null;
                $db->prepare('INSERT INTO ph_todos (title, kind, due_date, event_id, notes) VALUES (?, ?, ?, ?, ?)')
                   ->execute([$title, ($_POST['kind'] ?? '') === 'watch' ? 'watch' : 'task', $due, $ev, trim((string) ($_POST['notes'] ?? ''))]);
                ph_flash('Added.');
            }
            break;
        case 'todo_done':
            $db->prepare('UPDATE ph_todos SET done_at = NOW() WHERE id = ?')->execute([$id]);
            break;
        case 'todo_undo':
            $db->prepare('UPDATE ph_todos SET done_at = NULL WHERE id = ?')->execute([$id]);
            break;
        case 'todo_del':
            $db->prepare('DELETE FROM ph_todos WHERE id = ?')->execute([$id]);
            break;
        case 'todo_due':
            $due = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['due_date'] ?? '') ? $_POST['due_date'] : null;
            $db->prepare('UPDATE ph_todos SET due_date = ? WHERE id = ?')->execute([$due, $id]);
            break;
        case 'chk':
            ph_toggle_item($id, true);
            break;
        case 'duty':
            $period = preg_match('/^\d{4}-\d{2}$/', $_POST['period'] ?? '') ? $_POST['period'] : date('Y-m');
            $db->prepare('INSERT IGNORE INTO ph_duty_done (duty_id, period, done_at) VALUES (?, ?, NOW())')->execute([$id, $period]);
            break;
        case 'board':
            $db->prepare('UPDATE ph_board_items SET done_at = NOW() WHERE id = ?')->execute([$id]);
            break;
    }
    ph_redirect('todo.php');
}

/* ── gather ── */
$items = [];   // each: date (Y-m-d|null), label, src, href, act, id, extra(hidden fields), sub
$add = function (array $i) use (&$items) {
    $items[] = $i + ['date' => null, 'sub' => '', 'href' => '', 'act' => '', 'id' => 0, 'extra' => [], 'notes' => ''];
};

foreach ($db->query('SELECT t.*, e.name ev_name, e.event_date ev_date FROM ph_todos t LEFT JOIN ph_events e ON e.id = t.event_id
                     WHERE t.done_at IS NULL AND t.kind = \'task\' ORDER BY t.due_date IS NULL, t.due_date, t.id') as $t) {
    $add(['date' => $t['due_date'], 'label' => $t['title'], 'src' => 'Mine', 'act' => 'todo_done', 'id' => (int) $t['id'], 'mine' => true,
          'notes' => (string) $t['notes'], 'href' => $t['event_id'] ? ph_url('event.php?id=' . (int) $t['event_id']) : '',
          'sub' => $t['ev_name'] ? $t['ev_name'] . ', ' . ph_date($t['ev_date'], 'M j') : '']);
}

$st = $db->prepare("SELECT c.*, e.name, e.event_date FROM ph_event_checklist c JOIN ph_events e ON e.id = c.event_id
                    WHERE c.done_at IS NULL AND e.status <> 'cancelled' AND c.due_date IS NOT NULL
                      AND c.due_date <= ? AND e.event_date >= ? ORDER BY c.due_date, e.event_date, c.sort");
$st->execute([ph_add_days($today, 14), ph_add_days($today, -45)]);
foreach ($st as $c) {
    $add(['date' => $c['due_date'], 'label' => $c['label'], 'src' => 'Checklist', 'act' => 'chk', 'id' => (int) $c['id'],
          'href' => ph_url('event.php?id=' . (int) $c['event_id'] . '#checklist'), 'sub' => $c['name'] . ', ' . ph_date($c['event_date'], 'M j')]);
}

foreach ([0, 1] as $ahead) {
    $first  = (new DateTimeImmutable($today))->modify('first day of this month')->modify("+$ahead month");
    $period = $first->format('Y-m');
    $st = $db->prepare('SELECT d.* FROM ph_duties d LEFT JOIN ph_duty_done x ON x.duty_id = d.id AND x.period = ?
                        WHERE d.active = 1 AND d.month IN (0, ?) AND x.duty_id IS NULL ORDER BY d.month DESC, d.sort');
    $st->execute([$period, (int) $first->format('n')]);
    foreach ($st as $d) {
        $add(['date' => $first->modify('last day of this month')->format('Y-m-d'), 'label' => $d['label'], 'src' => 'Duty ' . $first->format('M'),
              'act' => 'duty', 'id' => (int) $d['id'], 'extra' => ['period' => $period], 'href' => ph_url('duties.php')]);
    }
}

$jib = (int) date('j', strtotime($today)) <= 20 ? date('Y-m-20', strtotime($today)) : date('Y-m-20', strtotime($today . ' first day of next month'));
$add(['date' => $jib, 'label' => 'Jib Sheet article', 'src' => 'Deadline', 'href' => ph_url('reports.php?r=jib'), 'sub' => 'Starter draft in Reports']);

$next = $db->prepare('SELECT meet_date FROM ph_board_meetings WHERE meet_date >= ? ORDER BY meet_date LIMIT 1');
$next->execute([$today]);
$nextBoard = $next->fetchColumn() ?: null;
if ($nextBoard) {
    $add(['date' => ph_add_days($nextBoard, -2), 'label' => 'Board report for the ' . ph_date($nextBoard, 'M j') . ' meeting', 'src' => 'Board',
          'href' => ph_url('reports.php?r=board'), 'sub' => 'Draft in Reports, agenda in Board']);
}
foreach ($db->query("SELECT i.* FROM ph_board_items i WHERE i.kind = 'action' AND i.done_at IS NULL") as $b) {
    if (trim($b['owner']) === '' || preg_match('/^(me|jassen|rc|rear commodore)\b/i', trim($b['owner']))) {
        $add(['date' => $nextBoard, 'label' => $b['text'], 'src' => 'Board action', 'act' => 'board', 'id' => (int) $b['id'], 'href' => ph_url('board.php')]);
    }
}

foreach ($db->query('SELECT r.*, e.name FROM ph_reimbursements r LEFT JOIN ph_events e ON e.id = r.event_id WHERE r.sent_on IS NULL') as $r) {
    $add(['date' => $r['received_on'] ? ph_add_days($r['received_on'], 7) : null, 'label' => 'Send ' . $r['payee'] . "'s reimbursement (" . ph_money($r['amount'], true) . ') to Paul',
          'src' => 'Money', 'href' => ph_url('money.php'), 'sub' => (string) $r['name']]);
}

$a = ph_alerts();
foreach ($a['closeout'] as $e) {
    $add(['date' => ph_add_days($e['event_date'], 7), 'label' => 'Close out: attendance, volunteers, money', 'src' => 'Close-out',
          'href' => ph_url('event.php?id=' . (int) $e['id'] . '#closeout'), 'sub' => $e['name'] . ', ' . ph_date($e['event_date'], 'M j')]);
}

$buckets = ['Overdue' => [], 'Today' => [], 'Next 7 days' => [], 'Next 30 days' => [], 'Later, or no date' => []];
foreach ($items as $i) {
    $d = $i['date'];
    $k = $d === null ? 'Later, or no date' : ($d < $today ? 'Overdue' : ($d === $today ? 'Today' : ($d <= ph_add_days($today, 7) ? 'Next 7 days' : ($d <= ph_add_days($today, 30) ? 'Next 30 days' : 'Later, or no date'))));
    $buckets[$k][] = $i;
}
foreach ($buckets as &$b) {
    usort($b, fn($x, $y) => [$x['date'] ?? '9999', $x['src']] <=> [$y['date'] ?? '9999', $y['src']]);
}
unset($b);

/* watch list */
$watch = $db->query("SELECT t.*, e.name ev_name FROM ph_todos t LEFT JOIN ph_events e ON e.id = t.event_id
                     WHERE t.done_at IS NULL AND t.kind = 'watch' ORDER BY t.due_date IS NULL, t.due_date, t.id")->fetchAll();
$unpaid = $db->query('SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM ph_reimbursements WHERE sent_on IS NOT NULL AND paid_on IS NULL')->fetch();
$upkeep = $db->query("SELECT * FROM ph_upkeep WHERE status = 'open' ORDER BY item_date IS NULL, item_date, id LIMIT 12")->fetchAll();
$doneRecent = $db->query('SELECT * FROM ph_todos WHERE done_at >= NOW() - INTERVAL 14 DAY ORDER BY done_at DESC LIMIT 12')->fetchAll();
$events = ph_events_between(ph_add_days($today, -14), ph_add_days($today, ph_horizon()), false);

function ph_when(?string $d, string $today): string
{
    if ($d === null) {
        return '';
    }
    $n = ph_days_from_today($d);
    $rel = match (true) {
        $n === 0 => 'today', $n === 1 => 'tomorrow', $n === -1 => 'yesterday',
        $n < 0 => abs($n) . ' days late', $n <= 7 => 'in ' . $n . ' days', default => '',
    };
    return h(ph_date($d, 'D M j')) . ($rel ? ' <span class="' . ($n < 0 ? 'late' : 'muted') . '">· ' . $rel . '</span>' : '');
}

ph_head('To Do', 'todo.php');
?>
<div class="row between gap"><h1>To Do</h1>
  <span class="small muted"><?= count($items) ?> open · ticking one here ticks it where it lives · event checklists show 14 days out</span></div>

<details class="card noprint" <?= $items ? '' : 'open' ?>><summary>Add a task or something to keep an eye on</summary>
  <form method="post" class="form" style="margin-top:8px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add">
    <div class="full"><label for="tt">What</label><input id="tt" name="title" required maxlength="255"></div>
    <div><label for="td">Due</label><input id="td" type="date" name="due_date"></div>
    <div><label for="tk">Kind</label><select id="tk" name="kind"><option value="task">Task (I do it)</option><option value="watch">Keep an eye on</option></select></div>
    <div><label for="te">Event (optional)</label><select id="te" name="event_id"><option value="">None</option>
      <?php foreach ($events as $e): ?><option value="<?= (int) $e['id'] ?>"><?= h(ph_date($e['event_date'], 'M j') . ' ' . $e['name']) ?></option><?php endforeach; ?></select></div>
    <div class="full"><label for="tn">Notes</label><textarea id="tn" name="notes" rows="2"></textarea></div>
    <div><button class="btn sm">Add</button></div>
  </form>
</details>

<div class="todo-grid">
  <div>
  <?php foreach ($buckets as $name => $list): if (!$list) continue; ?>
    <section class="card todo-b<?= $name === 'Overdue' ? ' late-b' : '' ?>">
      <h2><?= h($name) ?> <span class="muted small">(<?= count($list) ?>)</span></h2>
      <ul class="check">
      <?php foreach ($list as $i): ?>
        <li<?= $i['date'] !== null && $i['date'] < $today ? ' class="late"' : '' ?>>
          <?php if ($i['act']): ?>
            <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="act" value="<?= h($i['act']) ?>"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
              <?php foreach ($i['extra'] as $k => $v): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
              <button class="box" title="Mark done" aria-label="Mark done: <?= h($i['label']) ?>"></button></form>
          <?php else: ?><span class="box-spacer" aria-hidden="true"></span><?php endif; ?>
          <span class="lbl">
            <?= $i['href'] ? '<a href="' . h($i['href']) . '">' . h($i['label']) . '</a>' : h($i['label']) ?>
            <span class="chip src"><?= h($i['src']) ?></span>
            <?php if ($i['sub']): ?><br><span class="small muted"><?= h($i['sub']) ?></span><?php endif; ?>
            <?php if ($i['notes'] !== ''): ?><br><span class="small"><?= nl2br(h($i['notes'])) ?></span><?php endif; ?>
          </span>
          <span class="due"><?= ph_when($i['date'], $today) ?>
            <?php if (!empty($i['mine'])): ?>
              <details class="mini"><summary class="small">edit</summary>
                <form method="post" class="row gap"><?= tl_csrf_field() ?><input type="hidden" name="act" value="todo_due"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                  <input type="date" name="due_date" value="<?= h((string) $i['date']) ?>" style="width:auto"><button class="btn ghost sm">Save</button></form>
                <form method="post"><?= tl_csrf_field() ?><input type="hidden" name="act" value="todo_del"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                  <button class="btn ghost sm" data-confirm="Delete this task?">Delete</button></form>
              </details>
            <?php endif; ?></span>
        </li>
      <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
  <?php if (!$items): ?><section class="card"><p>Nothing on the list. Enjoy it while it lasts.</p></section><?php endif; ?>
  </div>

  <div>
    <section class="card">
      <h2>Keep an eye on</h2>
      <ul class="plain">
        <?php foreach ($watch as $w): ?>
          <li class="row between gap"><span><?= h($w['title']) ?><?= $w['ev_name'] ? ' <span class="small muted">· ' . h($w['ev_name']) . '</span>' : '' ?>
            <?= $w['due_date'] ? '<br><span class="small muted">by ' . h(ph_date($w['due_date'], 'D M j')) . '</span>' : '' ?>
            <?= trim((string) $w['notes']) !== '' ? '<br><span class="small">' . nl2br(h($w['notes'])) . '</span>' : '' ?></span>
            <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="act" value="todo_done"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><button class="btn ghost sm">Settled</button></form></li>
        <?php endforeach; ?>
        <?php foreach ($a['staff'] as $s): ?>
          <li><?= ph_event_link($s['event']) ?> <span class="chip warn">staffing</span><ul class="issues"><?php foreach ($s['issues'] as $x): ?><li><?= h($x) ?></li><?php endforeach; ?></ul></li>
        <?php endforeach; ?>
        <?php foreach ($a['host'] as $e): ?><li><?= ph_event_link($e) ?> <span class="chip st-host_needed">needs a host</span></li><?php endforeach; ?>
        <?php foreach ($a['info'] as $e): ?><li><?= ph_event_link($e) ?> <span class="chip st-info_needed">needs information</span></li><?php endforeach; ?>
        <?php foreach ($a['bigmonths'] as $m): ?><li><?= h(date('F Y', strtotime($m['m'] . '-01'))) ?> has <?= (int) $m['n'] ?> big events <span class="small muted">(members asked for about one)</span></li><?php endforeach; ?>
        <?php if ((int) $unpaid['n']): ?><li><a href="<?= ph_url('money.php') ?>"><?= (int) $unpaid['n'] ?> reimbursement<?= (int) $unpaid['n'] === 1 ? '' : 's' ?> sent to Paul, not yet paid</a> <span class="small muted">(<?= ph_money($unpaid['s'], true) ?>)</span></li><?php endif; ?>
        <?php foreach ($upkeep as $u): ?><li><a href="<?= ph_url('upkeep.php') ?>"><?= h($u['title']) ?></a> <span class="small muted">· <?= h($u['kind']) ?></span></li><?php endforeach; ?>
        <?php if (!$watch && !$a['staff'] && !$a['host'] && !$a['info'] && !$a['bigmonths'] && !(int) $unpaid['n'] && !$upkeep): ?><li class="muted">All quiet.</li><?php endif; ?>
      </ul>
    </section>

    <?php if ($doneRecent): ?>
    <section class="card">
      <h2>Done lately</h2>
      <ul class="plain small">
        <?php foreach ($doneRecent as $d): ?>
          <li class="row between gap"><span><s><?= h($d['title']) ?></s> <span class="muted"><?= h(ph_date(substr($d['done_at'], 0, 10), 'M j')) ?></span></span>
            <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="act" value="todo_undo"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="copy">Undo</button></form></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php ph_foot();
