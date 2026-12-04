<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    $mid = (int) ($_POST['meeting'] ?? 0);
    if ($act === 'meeting' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['meet_date'] ?? '')) {
        $db->prepare('INSERT IGNORE INTO ph_board_meetings (meet_date) VALUES (?)')->execute([$_POST['meet_date']]);
        $st = $db->prepare('SELECT id FROM ph_board_meetings WHERE meet_date = ?');
        $st->execute([$_POST['meet_date']]);
        ph_redirect('board.php?m=' . (int) $st->fetchColumn());
    } elseif ($act === 'item' && trim((string) $_POST['text']) !== '') {
        $db->prepare('INSERT INTO ph_board_items (meeting_id, kind, text, owner) VALUES (?, ?, ?, ?)')
           ->execute([$mid ?: null, ($_POST['kind'] ?? '') === 'agenda' ? 'agenda' : 'action', trim($_POST['text']), trim((string) $_POST['owner'])]);
    } elseif ($act === 'toggle') {
        $db->prepare('UPDATE ph_board_items SET done_at = IF(done_at IS NULL, NOW(), NULL) WHERE id = ?')->execute([(int) $_POST['item']]);
    } elseif ($act === 'del') {
        $db->prepare('DELETE FROM ph_board_items WHERE id = ?')->execute([(int) $_POST['item']]);
    } elseif ($act === 'save' && $mid) {
        $db->prepare('UPDATE ph_board_meetings SET notes = ?, report = ? WHERE id = ?')->execute([trim((string) $_POST['notes']), trim((string) $_POST['report']), $mid]);
        ph_flash('Saved.');
    }
    ph_redirect('board.php' . ($mid ? '?m=' . $mid : ''));
}

$meetings = $db->query('SELECT * FROM ph_board_meetings ORDER BY meet_date DESC LIMIT 24')->fetchAll();
$mid = (int) ($_GET['m'] ?? 0);
if (!$mid) {
    foreach ($meetings as $m) {
        if ($m['meet_date'] >= ph_today()) $mid = (int) $m['id'];
    }
    $mid = $mid ?: (int) ($meetings[0]['id'] ?? 0);
}
$cur = null;
foreach ($meetings as $m) if ((int) $m['id'] === $mid) $cur = $m;
$items = $cur ? $db->query('SELECT * FROM ph_board_items WHERE meeting_id = ' . $mid . ' ORDER BY kind, id')->fetchAll() : [];
$carried = $db->query('SELECT i.*, m.meet_date FROM ph_board_items i LEFT JOIN ph_board_meetings m ON m.id = i.meeting_id
                       WHERE i.kind = "action" AND i.done_at IS NULL' . ($cur ? ' AND (i.meeting_id IS NULL OR i.meeting_id <> ' . $mid . ')' : '') . ' ORDER BY i.created_at')->fetchAll();

$itemList = function (array $list) {
    $o = '<ul class="check">';
    foreach ($list as $i) {
        $o .= '<li class="' . ($i['done_at'] ? 'done' : '') . '"><form method="post" class="inline">' . tl_csrf_field() . '<input type="hidden" name="item" value="' . (int) $i['id'] . '"><input type="hidden" name="meeting" value="' . (int) $i['meeting_id'] . '">'
            . '<button class="box" name="act" value="toggle" aria-label="Toggle">' . ($i['done_at'] ? '✓' : '') . '</button></form><span class="lbl">' . h($i['text'])
            . ($i['owner'] ? ' <span class="small muted">· ' . h($i['owner']) . '</span>' : '') . (isset($i['meet_date']) && $i['meet_date'] ? ' <span class="small muted">(from ' . h(ph_date($i['meet_date'], 'M j')) . ')</span>' : '') . '</span>'
            . '<form method="post" class="inline">' . tl_csrf_field() . '<input type="hidden" name="item" value="' . (int) $i['id'] . '"><input type="hidden" name="meeting" value="' . (int) $i['meeting_id'] . '"><button class="copy" name="act" value="del" aria-label="Delete">×</button></form></li>';
    }
    return $o . '</ul>';
};

ph_head('Board', 'board.php');
?>
<div class="row between gap"><h1>Board meetings</h1>
  <form method="post" class="row gap"><?= tl_csrf_field() ?><input type="hidden" name="act" value="meeting"><input type="date" name="meet_date" required style="width:auto"><button class="btn sm">Add meeting</button></form></div>
<p class="row gap small"><?php foreach ($meetings as $m): ?><a class="btn <?= (int) $m['id'] === $mid ? '' : 'ghost ' ?>sm" href="?m=<?= (int) $m['id'] ?>"><?= h(ph_date($m['meet_date'], 'M j, Y')) ?></a><?php endforeach; ?></p>

<?php if ($cur): ?>
<div class="grid2">
  <section class="card">
    <h2><?= h(ph_date($cur['meet_date'], 'l, F j, Y')) ?></h2>
    <h3>To raise</h3>
    <?= $itemList(array_filter($items, fn($i) => $i['kind'] === 'agenda')) ?>
    <h3 style="margin-top:12px">Action items from this meeting</h3>
    <?= $itemList(array_filter($items, fn($i) => $i['kind'] === 'action')) ?>
    <form method="post" class="form" style="margin-top:10px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="item"><input type="hidden" name="meeting" value="<?= $mid ?>">
      <div><label>Kind</label><select name="kind"><option value="agenda">Topic to raise</option><option value="action">Action item</option></select></div>
      <div><label>Owner</label><input name="owner" placeholder="Me"></div>
      <div class="full"><label>Text</label><input name="text" required></div>
      <div><button class="btn sm">Add</button></div></form>
    <?php if ($carried): ?><h3 style="margin-top:14px">Still open from earlier meetings</h3><?= $itemList($carried) ?><?php endif; ?>
  </section>
  <form method="post" class="card"><?= tl_csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="meeting" value="<?= $mid ?>">
    <div class="row between"><h2>My report</h2><a class="small" href="<?= ph_url('reports.php?r=board&month=' . date('Y-m', strtotime($cur['meet_date'] . ' -1 month'))) ?>">Build from last month's numbers</a></div>
    <textarea name="report" rows="12" placeholder="Paste or write the Rear Commodore's report here."><?= h($cur['report']) ?></textarea>
    <label style="margin-top:10px">Notes from the meeting</label><textarea name="notes" rows="6"><?= h($cur['notes']) ?></textarea>
    <p style="margin-top:10px"><button class="btn sm">Save</button></p>
  </form>
</div>
<?php else: ?>
<p class="muted">Add the next board meeting date to start an agenda. The December meeting is on the 3rd at 10:30 am.</p>
<?php endif;
ph_foot();
