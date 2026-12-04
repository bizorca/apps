<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

const PH_UPKEEP = ['repair' => 'Repair or maintenance', 'supply' => 'Supply need', 'inventory' => 'Inventory item', 'vendor' => 'Vendor or contractor'];

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($act === 'add' && trim((string) $_POST['title']) !== '') {
        $db->prepare('INSERT INTO ph_upkeep (kind, title, vendor, cost, item_date, notes) VALUES (?, ?, ?, ?, ?, ?)')
           ->execute([isset(PH_UPKEEP[$_POST['kind']]) ? $_POST['kind'] : 'repair', trim($_POST['title']), trim((string) $_POST['vendor']),
                      ph_num($_POST['cost'] ?? ''), ($_POST['item_date'] ?? '') ?: null, trim((string) $_POST['notes'])]);
    } elseif ($act === 'done') {
        $db->prepare("UPDATE ph_upkeep SET status = 'done' WHERE id = ?")->execute([$id]);
    } elseif ($act === 'reopen') {
        $db->prepare("UPDATE ph_upkeep SET status = 'open' WHERE id = ?")->execute([$id]);
    } elseif ($act === 'delete') {
        $db->prepare('DELETE FROM ph_upkeep WHERE id = ?')->execute([$id]);
    }
    ph_redirect('upkeep.php');
}

$rows = $db->query("SELECT * FROM ph_upkeep ORDER BY status = 'done', kind, COALESCE(item_date, created_at) DESC")->fetchAll();
ph_head('Upkeep', 'upkeep.php');
?>
<h1>Wreck Room upkeep</h1>
<p class="small muted">Repairs, supply needs the supervisors flag, the capital inventory, and the vendors you call (EZ-AD, Tom's Plumbing, USA Equipment Direct, caterers).</p>
<div class="grid2">
  <section class="card">
    <?php foreach (PH_UPKEEP as $k => $label): $list = array_filter($rows, fn($r) => $r['kind'] === $k); if (!$list) continue; ?>
      <h2><?= h($label) ?>s</h2>
      <ul class="check"><?php foreach ($list as $r): $done = $r['status'] === 'done'; ?>
        <li class="<?= $done ? 'done' : '' ?>"><form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="box" name="act" value="<?= $done ? 'reopen' : 'done' ?>" aria-label="Toggle"><?= $done ? '✓' : '' ?></button></form>
          <span class="lbl"><?= h($r['title']) ?><?= $r['vendor'] ? ' · ' . h($r['vendor']) : '' ?><?= $r['cost'] !== null ? ' · ' . ph_money($r['cost'], true) : '' ?>
            <?= $r['notes'] ? '<div class="small muted">' . nl2br(h($r['notes'])) . '</div>' : '' ?></span>
          <span class="due"><?= h(ph_date($r['item_date'], 'M j, Y')) ?></span>
          <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="copy" name="act" value="delete" data-confirm="Delete this entry?">×</button></form></li>
      <?php endforeach; ?></ul>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="muted">Nothing logged yet.</p><?php endif; ?>
  </section>
  <form method="post" class="card"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add">
    <h2>Add</h2>
    <div class="form">
      <div><label>Kind</label><select name="kind"><?php foreach (PH_UPKEEP as $k => $l): ?><option value="<?= $k ?>"><?= h($l) ?></option><?php endforeach; ?></select></div>
      <div><label>Date</label><input type="date" name="item_date" value="<?= ph_today() ?>"></div>
      <div class="full"><label>What</label><input name="title" required placeholder="e.g., Bar fridge not holding temperature"></div>
      <div><label>Vendor</label><input name="vendor"></div>
      <div><label>Cost</label><input name="cost" inputmode="decimal"></div>
      <div class="full"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <p style="margin-top:10px"><button class="btn sm">Add</button></p>
  </form>
</div>
<?php ph_foot();
