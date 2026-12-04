<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();

$m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$first = new DateTimeImmutable($m . '-01');
$gridStart = $first->modify('-' . $first->format('w') . ' days');
$gridEnd   = $first->modify('last day of this month');
$gridEnd   = $gridEnd->modify('+' . (6 - (int) $gridEnd->format('w')) . ' days');
$events = ph_events_between($gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d'));
$byDay = [];
foreach ($events as $e) {
    $byDay[$e['event_date']][] = $e;
}
$duties = ph_db()->prepare('SELECT label FROM ph_duties WHERE active = 1 AND month = ? ORDER BY sort');
$duties->execute([(int) $first->format('n')]);
$duties = $duties->fetchAll(PDO::FETCH_COLUMN);
$board = ph_db()->prepare('SELECT meet_date FROM ph_board_meetings WHERE meet_date BETWEEN ? AND ?');
$board->execute([$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')]);
$board = array_flip($board->fetchAll(PDO::FETCH_COLUMN));
$today = ph_today();
$big = ph_big_count($m);
$view = ($_GET['view'] ?? 'grid') === 'list' ? 'list' : 'grid';

ph_head('Calendar', 'calendar.php');
?>
<div class="row between gap">
  <h1><?= h($first->format('F Y')) ?></h1>
  <div class="row gap">
    <a class="btn ghost sm" href="?m=<?= $first->modify('-1 month')->format('Y-m') ?>&view=<?= $view ?>">← Prev</a>
    <a class="btn ghost sm" href="?m=<?= date('Y-m') ?>&view=<?= $view ?>">Today</a>
    <a class="btn ghost sm" href="?m=<?= $first->modify('+1 month')->format('Y-m') ?>&view=<?= $view ?>">Next →</a>
    <a class="btn ghost sm" href="?m=<?= $m ?>&view=<?= $view === 'grid' ? 'list' : 'grid' ?>"><?= $view === 'grid' ? 'List view' : 'Month view' ?></a>
    <a class="btn sm" href="<?= ph_url('event-edit.php') ?>">New event</a>
  </div>
</div>
<p class="row gap small">
  <span><b><?= $big ?></b> big event<?= $big === 1 ? '' : 's' ?> this month<?= $big > 1 ? ' <span class="chip warn">more than one</span>' : '' ?></span>
  <?php foreach (['host_needed', 'info_needed', 'sent_mb', 'on_calendar', 'private'] as $s): ?><?= ph_status_chip($s) ?><?php endforeach; ?>
  <span class="muted">A dark left edge marks a big event. Board meetings show in gold.</span>
</p>

<?php if ($view === 'grid'): ?>
<div class="scroll"><table class="cal">
  <tr><?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d): ?><th><?= $d ?></th><?php endforeach; ?></tr>
  <?php for ($d = $gridStart; $d <= $gridEnd; $d = $d->modify('+1 day')):
    $ymd = $d->format('Y-m-d');
    if ($d->format('w') === '0') echo '<tr>'; ?>
    <td class="<?= $d->format('Y-m') !== $m ? 'out' : '' ?><?= $ymd === $today ? ' today' : '' ?>">
      <div class="row between"><span class="n"><?= $d->format('j') ?></span>
        <a class="small noprint" href="<?= ph_url('event-edit.php?event_date=' . $ymd) ?>" aria-label="Add an event on <?= h($d->format('M j')) ?>" style="text-decoration:none">+</a></div>
      <?php if (isset($board[$ymd])): ?><div class="duty">Board meeting</div><?php endif; ?>
      <?php if ($d->format('j') === '20' && $d->format('Y-m') === $m): ?><div class="duty">Jib Sheet due</div><?php endif; ?>
      <?php foreach ($byDay[$ymd] ?? [] as $e): ?>
        <a class="ev st-<?= h($e['status']) ?><?= $e['size'] === 'big' && $e['type'] !== 'closed' ? ' big' : '' ?>" href="<?= ph_url('event.php?id=' . (int) $e['id']) ?>" title="<?= h(PH_STATUSES[$e['status']] ?? '') ?><?= $e['hosts'] ? ' · ' . h($e['hosts']) : '' ?>"><?= h($e['name']) ?></a>
      <?php endforeach; ?>
    </td>
  <?php if ($d->format('w') === '6') echo '</tr>'; endfor; ?>
</table></div>
<?php else: ?>
<section class="card"><ul class="plain">
  <?php foreach ($events as $e): if (substr($e['event_date'], 0, 7) !== $m) continue; ?>
    <li class="row between gap"><span><?= ph_event_link($e) ?> <?= ph_size_chip($e) ?> <span class="small muted"><?= h($e['hosts']) ?></span></span><?= ph_status_chip($e['status']) ?></li>
  <?php endforeach; ?>
</ul></section>
<?php endif; ?>

<?php if ($duties): ?>
<section class="card" style="margin-top:16px"><h2>Rear Commodore duties for <?= h($first->format('F')) ?></h2>
  <ul class="plain"><?php foreach ($duties as $d): ?><li><?= h($d) ?></li><?php endforeach; ?></ul>
  <p class="small"><a href="<?= ph_url('duties.php') ?>">Check them off</a></p></section>
<?php endif; ?>

<section class="card" style="margin-top:16px">
  <h2>On your phone</h2>
  <p class="small">Subscribe to this private calendar link in Apple Calendar or Google Calendar to see every event there. Anyone with the link can see event names and dates, so keep it to yourself. <a href="<?= ph_url('settings.php#ics') ?>">Get or reset the link</a>.</p>
</section>
<?php ph_foot();
