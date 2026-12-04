<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    $period = preg_match('/^\d{4}-\d{2}$/', $_POST['period'] ?? '') ? $_POST['period'] : date('Y-m');
    if ($act === 'do') {
        $db->prepare('INSERT IGNORE INTO ph_duty_done (duty_id, period, done_at) VALUES (?, ?, NOW())')->execute([(int) $_POST['duty'], $period]);
    } elseif ($act === 'undo') {
        $db->prepare('DELETE FROM ph_duty_done WHERE duty_id = ? AND period = ?')->execute([(int) $_POST['duty'], $period]);
    } elseif ($act === 'add' && trim((string) $_POST['label']) !== '') {
        $db->prepare('INSERT INTO ph_duties (month, label, sort) VALUES (?, ?, 900)')->execute([max(0, min(12, (int) $_POST['month'])), trim($_POST['label'])]);
    } elseif ($act === 'remove') {
        $db->prepare('UPDATE ph_duties SET active = 0 WHERE id = ?')->execute([(int) $_POST['duty']]);
    }
    $back = ($_POST['back'] ?? '') === 'index.php' ? 'index.php' : 'duties.php?y=' . substr($period, 0, 4);
    ph_redirect($back);
}

$y = (int) ($_GET['y'] ?? date('Y'));
$duties = $db->query('SELECT * FROM ph_duties WHERE active = 1 ORDER BY month, sort, id')->fetchAll();
$done = [];
$st = $db->prepare('SELECT duty_id, period FROM ph_duty_done WHERE period LIKE ?');
$st->execute([$y . '-%']);
foreach ($st as $r) {
    $done[$r['duty_id'] . '|' . $r['period']] = true;
}
$months = [0 => 'Every month'] + array_combine(range(1, 12), array_map(fn($m) => date('F', mktime(0, 0, 0, $m, 1)), range(1, 12)));

ph_head('Duties', 'duties.php');
?>
<div class="row between gap"><h1>Rear Commodore duties, <?= $y ?></h1>
  <div class="row gap"><a class="btn ghost sm" href="?y=<?= $y - 1 ?>">← <?= $y - 1 ?></a><a class="btn ghost sm" href="?y=<?= $y + 1 ?>"><?= $y + 1 ?> →</a></div></div>
<p class="small muted">From the officers' task list. The monthly ones repeat; the dated ones come up in their month on the dashboard and calendar.</p>
<div class="grid3">
<?php foreach (range(1, 12) as $m):
  $period = sprintf('%d-%02d', $y, $m);
  $list = array_filter($duties, fn($d) => (int) $d['month'] === $m || (int) $d['month'] === 0); ?>
  <section class="card"><h2><?= h($months[$m]) ?></h2>
    <ul class="check"><?php foreach ($list as $d): $is = isset($done[$d['id'] . '|' . $period]); ?>
      <li class="<?= $is ? 'done' : '' ?>"><form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="duty" value="<?= (int) $d['id'] ?>"><input type="hidden" name="period" value="<?= $period ?>">
        <button class="box" name="act" value="<?= $is ? 'undo' : 'do' ?>" aria-label="Toggle"><?= $is ? '✓' : '' ?></button></form>
        <span class="lbl<?= (int) $d['month'] === 0 ? ' small' : '' ?>"><?= h($d['label']) ?></span></li>
    <?php endforeach; ?></ul>
  </section>
<?php endforeach; ?>
</div>
<section class="card" style="margin-top:16px"><h2>Add or remove a duty</h2>
  <form method="post" class="form"><?= tl_csrf_field() ?><input type="hidden" name="act" value="add"><input type="hidden" name="period" value="<?= $y ?>-01">
    <div><label>Month</label><select name="month"><?php foreach ($months as $k => $l): ?><option value="<?= $k ?>"><?= h($l) ?></option><?php endforeach; ?></select></div>
    <div class="full"><label>Duty</label><input name="label" required></div><div><button class="btn sm">Add</button></div></form>
  <ul class="plain small" style="margin-top:10px"><?php foreach ($duties as $d): ?><li class="row between"><span><?= h($months[(int) $d['month']]) ?>: <?= h($d['label']) ?></span>
    <form method="post" class="inline"><?= tl_csrf_field() ?><input type="hidden" name="duty" value="<?= (int) $d['id'] ?>"><input type="hidden" name="period" value="<?= $y ?>-01"><button class="copy" name="act" value="remove" data-confirm="Remove this duty?">×</button></form></li><?php endforeach; ?></ul>
</section>
<?php ph_foot();
