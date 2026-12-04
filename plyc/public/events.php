<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();

$year   = (int) ($_GET['y'] ?? date('Y'));
$status = $_GET['status'] ?? '';
$size   = $_GET['size'] ?? '';
$q      = trim((string) ($_GET['q'] ?? ''));

$where = ['YEAR(event_date) = ?'];
$args  = [$year];
if (isset(PH_STATUSES[$status])) { $where[] = 'status = ?'; $args[] = $status; }
if (in_array($size, ['big', 'smaller'], true)) { $where[] = "size = ? AND type <> 'closed'"; $args[] = $size; }
if (empty($_GET['closed'])) { $where[] = "type <> 'closed'"; }
if ($q !== '') { $where[] = '(name LIKE ? OR hosts LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
$st = ph_db()->prepare('SELECT * FROM ph_events WHERE ' . implode(' AND ', $where) . ' ORDER BY event_date, start_time');
$st->execute($args);
$rows = $st->fetchAll();
$years = ph_db()->query('SELECT DISTINCT YEAR(event_date) y FROM ph_events ORDER BY y DESC')->fetchAll(PDO::FETCH_COLUMN) ?: [date('Y')];

$tot = ['n' => 0, 'att' => 0, 'rev' => 0, 'exp' => 0, 'lost' => 0, 'withpl' => 0];
foreach ($rows as $r) {
    $tot['n']++;
    $tot['att'] += (int) $r['attendance'];
    if (($p = ph_profit($r)) !== null) {
        $tot['withpl']++;
        $tot['rev'] += (float) $r['revenue'];
        $tot['exp'] += (float) $r['expense'];
        if ($p < 0) $tot['lost']++;
    }
}

ph_head('Events', 'events.php');
?>
<div class="row between gap"><h1>Events, <?= $year ?></h1><a class="btn" href="<?= ph_url('event-edit.php') ?>">New event</a></div>
<form class="card form" method="get">
  <div><label>Year</label><select name="y"><?php foreach ($years as $y): ?><option<?= (int) $y === $year ? ' selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?></select></div>
  <div><label>Status</label><select name="status"><option value="">Any</option><?php foreach (PH_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
  <div><label>Size</label><select name="size"><option value="">Any</option><option value="big"<?= $size === 'big' ? ' selected' : '' ?>>Big</option><option value="smaller"<?= $size === 'smaller' ? ' selected' : '' ?>>Smaller</option></select></div>
  <div><label>Search</label><input name="q" value="<?= h($q) ?>" placeholder="Name or host"></div>
  <div><label><input type="checkbox" name="closed" value="1"<?= !empty($_GET['closed']) ? ' checked' : '' ?>> Show closed nights</label></div>
  <div style="align-self:end"><button class="btn sm">Filter</button></div>
</form>

<div class="kpis" style="margin-top:16px">
  <div class="kpi"><b><?= $tot['n'] ?></b><span>events</span></div>
  <div class="kpi"><b><?= number_format($tot['att']) ?></b><span>attendance recorded</span></div>
  <div class="kpi"><b><?= ph_money($tot['rev'] - $tot['exp']) ?></b><span>profit before the bar, <?= $tot['withpl'] ?> events with numbers</span></div>
  <div class="kpi<?= $tot['lost'] ? ' warn' : '' ?>"><b><?= $tot['lost'] ?></b><span>lost money</span></div>
</div>

<section class="card scroll">
  <table class="t">
    <tr><th>Date</th><th>Event</th><th>Hosts</th><th>Status</th><th class="num">Price</th><th class="num">Came</th><th class="num">Profit</th></tr>
    <?php foreach ($rows as $r): $p = ph_profit($r); ?>
      <tr><td class="d"><?= h(ph_date($r['event_date'], 'D M j')) ?></td>
        <td><a href="<?= ph_url('event.php?id=' . (int) $r['id']) ?>"><?= h($r['name']) ?></a> <?= ph_size_chip($r) ?></td>
        <td class="small"><?= h($r['hosts']) ?></td><td><?= ph_status_chip($r['status']) ?></td>
        <td class="num"><?= $r['fee'] !== null ? ph_money($r['fee']) : '' ?></td>
        <td class="num"><?= h((string) $r['attendance']) ?></td>
        <td class="num" style="<?= $p !== null && $p < 0 ? 'color:var(--red)' : '' ?>"><?= $p !== null ? ph_money($p) : '' ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$rows): ?><p class="muted">No events match.</p><?php endif; ?>
</section>
<?php ph_foot();
