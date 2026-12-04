<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();

$today = ph_today();
$end   = ph_add_days($today, ph_horizon());
$a     = ph_alerts();
$up    = array_values(array_filter(ph_events_between($today, $end, false), fn($e) => $e['status'] !== 'cancelled'));
$month = (int) date('n');

$duties = ph_db()->prepare('SELECT d.*, x.done_at FROM ph_duties d LEFT JOIN ph_duty_done x ON x.duty_id = d.id AND x.period = ?
                            WHERE d.active = 1 AND d.month IN (0, ?) ORDER BY d.month DESC, d.sort');
$duties->execute([date('Y-m'), $month]);
$duties = $duties->fetchAll();

$owed = ph_db()->query('SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM ph_reimbursements WHERE paid_on IS NULL')->fetch();
$jib  = (new DateTimeImmutable($today))->format('d') <= 20 ? date('Y-m-20') : date('Y-m-20', strtotime('first day of next month'));
$bigThisMonth = ph_big_count(date('Y-m'));

ph_head('Dashboard', 'index.php');
?>
<div class="row between gap"><h1>Next <?= ph_horizon() ?> days</h1><a class="btn" href="<?= ph_url('event-edit.php') ?>">New event</a></div>

<div class="kpis">
  <div class="kpi"><b><?= count($up) ?></b><span>events through <?= h(ph_date($end, 'M j')) ?></span></div>
  <div class="kpi<?= $a['host'] ? ' warn' : '' ?>"><b><?= count($a['host']) ?></b><span>need a host</span></div>
  <div class="kpi<?= $a['info'] ? ' warn' : '' ?>"><b><?= count($a['info']) ?></b><span>need information</span></div>
  <div class="kpi<?= $a['staff'] ? ' warn' : '' ?>"><b><?= count($a['staff']) ?></b><span>staffing gaps, next 14 days</span></div>
  <div class="kpi<?= $a['overdue'] ? ' warn' : '' ?>"><b><?= count($a['overdue']) ?></b><span>overdue checklist items</span></div>
  <div class="kpi"><b><?= $bigThisMonth ?></b><span>big events this month (aim: about 1)</span></div>
</div>

<div class="grid2">
  <section class="card">
    <h2>Coming up</h2>
    <?php if (!$up): ?><p class="muted">Nothing on the calendar yet. <a href="<?= ph_url('event-edit.php') ?>">Add an event</a>.</p><?php endif; ?>
    <ul class="plain">
      <?php foreach ($up as $e):
        $done = ph_db()->prepare('SELECT COUNT(*) t, SUM(done_at IS NOT NULL) d FROM ph_event_checklist WHERE event_id = ?');
        $done->execute([$e['id']]);
        $c = $done->fetch(); $pct = $c['t'] ? round($c['d'] / $c['t'] * 100) : 0; ?>
        <li>
          <div class="row between gap"><span><?= ph_event_link($e) ?> <?= ph_size_chip($e) ?></span><?= ph_status_chip($e['status']) ?></div>
          <div class="row gap small muted"><span><?= h($e['hosts'] ?: 'No host yet') ?></span>
            <?php if ($c['t']): ?><span title="Checklist"><?= (int) $c['d'] ?>/<?= (int) $c['t'] ?> done</span><?php endif; ?></div>
          <?php if ($c['t']): ?><div class="bar" aria-hidden="true"><i style="width:<?= $pct ?>%"></i></div><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <div>
    <?php if ($a['staff']): ?>
    <section class="card">
      <h2>Staffing, next 14 days</h2>
      <ul class="plain"><?php foreach ($a['staff'] as $s): ?>
        <li><?= ph_event_link($s['event']) ?><ul class="issues"><?php foreach ($s['issues'] as $i): ?><li><?= h($i) ?></li><?php endforeach; ?></ul></li>
      <?php endforeach; ?></ul>
      <p class="small muted">Rule of thumb: 10 registered means try to stay open. Closing is the last resort, decided by you, Peggy, and Mary Beth together. Mary Beth sends volunteer calls and closure notices, and would rather get a call or text about a problem night.</p>
    </section>
    <?php endif; ?>

    <?php if ($a['host'] || $a['info']): ?>
    <section class="card">
      <h2>Needs attention</h2>
      <?php if ($a['host']): ?><h3>Need a host</h3><ul class="plain"><?php foreach ($a['host'] as $e): ?><li><?= ph_event_link($e) ?> <span class="small muted"><?= ph_days_from_today($e['event_date']) ?> days out</span></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($a['info']): ?><h3 style="margin-top:10px">Need information from the host</h3><ul class="plain"><?php foreach ($a['info'] as $e): ?><li><?= ph_event_link($e) ?> <span class="small muted"><?= h($e['hosts']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($a['mb']): ?><p class="small" style="margin-top:8px"><span class="chip warn"><?= count($a['mb']) ?></span> within 45 days and not yet sent to Mary Beth.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($a['overdue']): ?>
    <section class="card">
      <h2>Overdue checklist items</h2>
      <ul class="plain"><?php foreach (array_slice($a['overdue'], 0, 15) as $o): ?>
        <li><a href="<?= ph_url('event.php?id=' . (int) $o['event_id']) ?>"><?= h($o['name']) ?></a>: <?= h($o['label']) ?> <span class="small" style="color:var(--red)">due <?= h(ph_date($o['due_date'], 'M j')) ?></span></li>
      <?php endforeach; ?></ul>
      <?php if (count($a['overdue']) > 15): ?><p class="small muted">and <?= count($a['overdue']) - 15 ?> more.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($a['closeout']): ?>
    <section class="card">
      <h2>To close out</h2>
      <ul class="plain"><?php foreach ($a['closeout'] as $e): ?><li><?= ph_event_link($e) ?> <span class="small muted">write-up, sign-in sheet, receipts, actuals</span></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php if ($a['bigmonths']): ?>
    <section class="card">
      <h2>Big events stacking up</h2>
      <p class="small">Members asked for about one big event a month (2025 survey).</p>
      <ul class="plain"><?php foreach ($a['bigmonths'] as $b): ?><li><?= h(ph_date($b['m'] . '-01', 'F Y')) ?>: <b><?= (int) $b['n'] ?></b> big events</li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>This month</h2>
      <ul class="plain">
        <li>Jib Sheet article due <b><?= h(ph_date($jib, 'M j')) ?></b> <a class="small" href="<?= ph_url('reports.php?r=jib') ?>">starter draft</a></li>
        <?php if ($owed['n']): ?><li><a href="<?= ph_url('money.php') ?>"><?= (int) $owed['n'] ?> reimbursements</a> not yet paid, <?= ph_money($owed['s'], true) ?></li><?php endif; ?>
        <?php foreach ($duties as $d): ?>
          <li><form method="post" action="<?= ph_url('duties.php') ?>" class="inline"><?= tl_csrf_field() ?>
            <input type="hidden" name="duty" value="<?= (int) $d['id'] ?>"><input type="hidden" name="period" value="<?= date('Y-m') ?>"><input type="hidden" name="back" value="index.php">
            <ul class="check"><li class="<?= $d['done_at'] ? 'done' : '' ?>"><button class="box" name="act" value="<?= $d['done_at'] ? 'undo' : 'do' ?>" aria-label="Toggle"><?= $d['done_at'] ? '✓' : '' ?></button><span class="lbl"><?= h($d['label']) ?></span></li></ul></form></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
<?php ph_foot();
