<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

if (ph_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $act = $_POST['act'] ?? '';
    if ($act === 'add' && trim((string) $_POST['payee']) !== '') {
        $db->prepare('INSERT INTO ph_reimbursements (event_id, payee, amount, purpose, received_on) VALUES (?, ?, ?, ?, ?)')
           ->execute([(int) $_POST['event_id'] ?: null, trim($_POST['payee']), ph_num($_POST['amount'] ?? '') ?? 0, trim((string) $_POST['purpose']), ph_today()]);
    } elseif ($act === 'sent') {
        $db->prepare('UPDATE ph_reimbursements SET sent_on = ? WHERE id = ?')->execute([ph_today(), $id]);
    } elseif ($act === 'paid') {
        $db->prepare('UPDATE ph_reimbursements SET paid_on = ?, check_no = ? WHERE id = ?')->execute([ph_today(), trim((string) ($_POST['check_no'] ?? '')), $id]);
    } elseif ($act === 'delete') {
        $db->prepare('DELETE FROM ph_reimbursements WHERE id = ?')->execute([$id]);
    }
    ph_redirect('money.php');
}

$open = $db->query('SELECT r.*, e.name ename, e.event_date FROM ph_reimbursements r LEFT JOIN ph_events e ON e.id = r.event_id WHERE r.paid_on IS NULL ORDER BY r.received_on, r.id')->fetchAll();
$paid = $db->query('SELECT r.*, e.name ename, e.event_date FROM ph_reimbursements r LEFT JOIN ph_events e ON e.id = r.event_id WHERE r.paid_on IS NOT NULL ORDER BY r.paid_on DESC LIMIT 40')->fetchAll();
$recent = ph_events_between(ph_add_days(ph_today(), -90), ph_add_days(ph_today(), 30), false);

$y = (int) date('Y');
$money = $db->prepare("SELECT size, COUNT(*) n, SUM(revenue) rev, SUM(expense) exp, SUM(revenue - expense < 0) lost
                       FROM ph_events WHERE YEAR(event_date) = ? AND revenue IS NOT NULL AND type <> 'closed' GROUP BY size");
$money->execute([$y]);
$bySize = $money->fetchAll();

ph_head('Money', 'money.php');
?>
<h1>Money</h1>
<div class="grid2">
  <section class="card">
    <h2>Reimbursements to process</h2>
    <p class="small muted">The current Request for Payment form (rev. January 2025): receipts by vendor and budget account, second approval over $2,500. Email it to the Treasurer; as Rear Commodore you're the approver.</p>
    <?php if (!$open): ?><p class="muted">Nothing waiting.</p><?php endif; ?>
    <table class="t">
      <?php foreach ($open as $r): ?>
      <tr><td><b><?= h($r['payee']) ?></b> <?= ph_money($r['amount'], true) ?><div class="small muted"><?= h($r['purpose']) ?><?= $r['ename'] ? ' · <a href="' . ph_url('event.php?id=' . (int) $r['event_id']) . '">' . h($r['ename']) . '</a>' : '' ?></div></td>
        <td class="small"><?= $r['sent_on'] ? 'Sent to Paul ' . h(ph_date($r['sent_on'], 'M j')) : 'Received ' . h(ph_date($r['received_on'], 'M j')) ?></td>
        <td class="small"><form method="post" class="row gap"><?= tl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <?php if (!$r['sent_on']): ?><button class="btn ghost sm" name="act" value="sent">Sent to Paul</button><?php endif; ?>
          <input name="check_no" placeholder="Check #" style="width:80px"><button class="btn ghost sm" name="act" value="paid">Paid</button>
          <button class="copy" name="act" value="delete" data-confirm="Delete this reimbursement?">×</button></form></td></tr>
      <?php endforeach; ?>
    </table>
    <form method="post" class="form" style="margin-top:10px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add">
      <div><label>Payee</label><input name="payee" required></div>
      <div><label>Amount</label><input name="amount" inputmode="decimal" required></div>
      <div><label>Event</label><select name="event_id"><option value="">(none)</option><?php foreach ($recent as $e): ?><option value="<?= (int) $e['id'] ?>"><?= h(ph_date($e['event_date'], 'M j') . ' ' . $e['name']) ?></option><?php endforeach; ?></select></div>
      <div class="full"><label>For</label><input name="purpose"></div>
      <div><button class="btn sm">Add</button></div>
    </form>
  </section>

  <section class="card">
    <h2><?= $y ?> events by size</h2>
    <table class="t"><tr><th>Size</th><th class="num">Events with numbers</th><th class="num">Profit</th><th class="num">Per event</th><th class="num">Lost money</th></tr>
      <?php foreach ($bySize as $s): $pr = (float) $s['rev'] - (float) $s['exp']; ?>
        <tr><td><?= h(ucfirst($s['size'])) ?></td><td class="num"><?= (int) $s['n'] ?></td><td class="num"><?= ph_money($pr) ?></td><td class="num"><?= ph_money($pr / max(1, (int) $s['n'])) ?></td><td class="num"><?= (int) $s['lost'] ?></td></tr>
      <?php endforeach; ?></table>
    <?php if (!$bySize): ?><p class="muted small">No close-out numbers for <?= $y ?> yet.</p><?php endif; ?>
    <p class="small muted">Profit is ticket money minus food and other costs, before bar sales.</p>
    <h3 style="margin-top:14px">Recently paid</h3>
    <ul class="plain small"><?php foreach ($paid as $r): ?><li><?= h(ph_date($r['paid_on'], 'M j')) ?> · <?= h($r['payee']) ?> <?= ph_money($r['amount'], true) ?><?= $r['check_no'] ? ' · #' . h($r['check_no']) : '' ?></li><?php endforeach; ?></ul>
  </section>
</div>
<?php ph_foot();
