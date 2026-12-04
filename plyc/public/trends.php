<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    if ($act === 'month' && preg_match('/^\d{4}-\d{2}$/', $_POST['month'] ?? '')) {
        $db->prepare('INSERT INTO ph_stats_monthly (month, signins, members, guests, visiting, volunteers, bar_sales, notes) VALUES (?,?,?,?,?,?,?,?)
                      AS n ON DUPLICATE KEY UPDATE signins=n.signins, members=n.members, guests=n.guests, visiting=n.visiting, volunteers=n.volunteers, bar_sales=n.bar_sales, notes=n.notes')
           ->execute([$_POST['month'], ph_int($_POST['signins']), ph_int($_POST['members']), ph_int($_POST['guests']), ph_int($_POST['visiting']),
                      ph_int($_POST['volunteers']), ph_num($_POST['bar_sales']), trim((string) $_POST['notes'])]);
        ph_flash('Saved ' . ph_date($_POST['month'] . '-01', 'F Y') . '.');
    } elseif ($act === 'year' && (int) $_POST['year'] > 1990) {
        $db->prepare('INSERT INTO ph_stats_yearly (year, bar_sales, volunteers, signins, visits_per_member, notes) VALUES (?,?,?,?,?,?)
                      AS n ON DUPLICATE KEY UPDATE bar_sales=n.bar_sales, volunteers=n.volunteers, signins=n.signins, visits_per_member=n.visits_per_member, notes=n.notes')
           ->execute([(int) $_POST['year'], ph_num($_POST['bar_sales']), ph_int($_POST['volunteers']), ph_int($_POST['signins']), ph_num($_POST['visits_per_member']), trim((string) $_POST['notes'])]);
        ph_flash('Saved ' . (int) $_POST['year'] . '.');
    }
    ph_redirect('trends.php#enter');
}

$Y = (int) ($_GET['y'] ?? date('Y'));
$monthly = [];
foreach ($db->query('SELECT * FROM ph_stats_monthly') as $r) {
    $monthly[$r['month']] = $r;
}
$yearly = $db->query('SELECT * FROM ph_stats_yearly ORDER BY year')->fetchAll();
$labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$series = function (int $y, string $f) use ($monthly) {
    $out = [];
    for ($m = 1; $m <= 12; $m++) {
        $k = sprintf('%d-%02d', $y, $m);
        $out[] = isset($monthly[$k]) && $monthly[$k][$f] !== null ? (float) $monthly[$k][$f] : null;
    }
    return $out;
};
$cur = $series($Y, 'signins');
$prev = $series($Y - 1, 'signins');
$avg = [];
for ($m = 0; $m < 12; $m++) {
    $vals = [];
    for ($y = $Y - 4; $y <= $Y - 1; $y++) {
        $v = $series($y, 'signins')[$m];
        if ($v !== null) $vals[] = $v;
    }
    $avg[] = $vals ? round(array_sum($vals) / count($vals)) : null;
}
$lastMonth = 0;
foreach ($cur as $i => $v) if ($v !== null) $lastMonth = $i + 1;
$ytd = function (int $y, string $f) use ($series, $lastMonth) {
    $s = array_slice($series($y, $f), 0, $lastMonth);
    $s = array_filter($s, fn($v) => $v !== null);
    return $s ? array_sum($s) : null;
};
$pct = fn($a, $b) => ($a !== null && $b) ? round(($a - $b) / $b * 100) : null;

// Events: profit by month this year, by size, best and worst of the last 12 months.
$ev = $db->prepare("SELECT * FROM ph_events WHERE event_date BETWEEN ? AND ? AND type <> 'closed' AND status <> 'cancelled'");
$ev->execute(["$Y-01-01", "$Y-12-31"]);
$evs = $ev->fetchAll();
$pm = array_fill(1, 12, 0.0);
$bigPer = array_fill(1, 12, 0);
$sizeAgg = ['big' => [0, 0.0, 0], 'smaller' => [0, 0.0, 0]];
foreach ($evs as $e) {
    $m = (int) substr($e['event_date'], 5, 2);
    if ($e['size'] === 'big') $bigPer[$m]++;
    if (($p = ph_profit($e)) !== null) {
        $pm[$m] += $p;
        $sizeAgg[$e['size']][0]++;
        $sizeAgg[$e['size']][1] += $p;
        if ($p < 0) $sizeAgg[$e['size']][2]++;
    }
}
$last12 = $db->prepare("SELECT name, event_date, revenue - expense p FROM ph_events WHERE revenue IS NOT NULL AND event_date BETWEEN ? AND ? AND type <> 'closed' ORDER BY p");
$last12->execute([ph_add_days(ph_today(), -365), ph_today()]);
$l12 = $last12->fetchAll();
$worst = array_slice(array_filter($l12, fn($r) => $r['p'] < 0), 0, 8);
$best = array_slice(array_reverse(array_filter($l12, fn($r) => $r['p'] > 0)), 0, 8);

ph_head('Trends', 'trends.php');
?>
<div class="row between gap"><h1>Trends, <?= $Y ?></h1>
  <div class="row gap"><a class="btn ghost sm" href="?y=<?= $Y - 1 ?>">← <?= $Y - 1 ?></a><a class="btn ghost sm" href="?y=<?= $Y + 1 ?>"><?= $Y + 1 ?> →</a></div></div>

<div class="kpis">
  <?php foreach (['signins' => 'Sign-ins', 'members' => 'Member visits', 'guests' => 'Guests', 'visiting' => 'Visiting yacht clubs'] as $f => $l):
    $a = $ytd($Y, $f); $b = $ytd($Y - 1, $f); $p = $pct($a, $b); ?>
    <div class="kpi<?= $p !== null && $p < -10 ? ' warn' : '' ?>"><b><?= $a !== null ? number_format($a) : '—' ?></b>
      <span><?= h($l) ?><?= $lastMonth ? ', Jan to ' . h($labels[$lastMonth - 1]) : '' ?><?= $p !== null ? ' · ' . ($p >= 0 ? '+' : '') . $p . '% vs ' . ($Y - 1) : '' ?></span></div>
  <?php endforeach; ?>
</div>

<div class="grid2">
  <section class="card"><h2>Monthly sign-ins</h2>
    <div class="legend"><span><i style="background:var(--c1)"></i><?= $Y ?></span><span><i style="background:var(--c2)"></i><?= $Y - 1 ?></span><span><i style="background:var(--c2);opacity:.5"></i><?= $Y - 4 ?> to <?= $Y - 1 ?> average (dashed)</span></div>
    <?= ph_svg_lines($labels, [
        ['name' => ($Y - 4) . ' to ' . ($Y - 1) . ' average', 'values' => $avg, 'cls' => 'c2', 'dash' => true],
        ['name' => (string) ($Y - 1), 'values' => $prev, 'cls' => 'c2'],
        ['name' => (string) $Y, 'values' => $cur, 'cls' => 'c1'],
    ], '', 240, 'Monthly sign-ins') ?></section>

  <section class="card"><h2>Profit before the bar, by month</h2>
    <?= ph_svg_bars(array_map(fn($m) => ['label' => $labels[$m - 1], 'value' => $pm[$m], 'hi' => true], range(1, 12)), '$', 240, 'Event profit by month') ?>
    <p class="small muted">Ticket money minus food and other costs, from each event's close-out.
      <?php foreach ($sizeAgg as $s => $v) if ($v[0]) echo h(ucfirst($s)) . ': ' . $v[0] . ' events, ' . ph_money($v[1] / $v[0]) . ' each, ' . $v[2] . ' lost money. '; ?></p></section>
</div>

<div class="grid2">
  <section class="card"><h2>Big events per month</h2>
    <?= ph_svg_bars(array_map(fn($m) => ['label' => $labels[$m - 1], 'value' => $bigPer[$m], 'hi' => $bigPer[$m] <= 1], range(1, 12)), '', 200, 'Big events per month') ?>
    <p class="small muted">Dark bars are on target (one or none); pale bars have more than one. Members asked for about one big event a month.</p></section>
  <section class="card"><h2>Volunteers per year</h2>
    <?= ph_svg_bars(array_map(fn($r) => ['label' => "'" . substr((string) $r['year'], 2), 'value' => (float) $r['volunteers'], 'hi' => (int) $r['year'] === $Y, 'title' => $r['year'] . ': ' . $r['volunteers'] . ' volunteers' . ($r['notes'] ? ' (' . $r['notes'] . ')' : '')], array_filter($yearly, fn($r) => $r['volunteers'] !== null)), '', 200, 'Volunteers per year') ?></section>
</div>

<div class="grid2">
  <section class="card"><h2>Bar sales per year</h2>
    <?= ph_svg_bars(array_map(fn($r) => ['label' => "'" . substr((string) $r['year'], 2), 'value' => (float) $r['bar_sales'], 'hi' => (int) $r['year'] === $Y, 'title' => $r['year'] . ': ' . ph_money($r['bar_sales']) . ($r['notes'] ? ' (' . $r['notes'] . ')' : '')], array_filter($yearly, fn($r) => $r['bar_sales'] !== null)), '$', 220, 'Bar sales per year') ?></section>
  <section class="card"><h2>Biggest wins and losses, last 12 months</h2>
    <?= ph_svg_hbars(array_merge(array_map(fn($r) => ['label' => $r['name'], 'value' => (float) $r['p']], $best), array_map(fn($r) => ['label' => $r['name'], 'value' => (float) $r['p']], array_reverse($worst))), '$', 'Event profit, best and worst') ?></section>
</div>

<section class="card" id="enter" style="margin-top:16px">
  <h2>Enter monthly statistics</h2>
  <p class="small muted">From Kathleen's monthly packet. Saving a month that's already there replaces it.</p>
  <form method="post" class="form"><?= tl_csrf_field() ?><input type="hidden" name="act" value="month">
    <div><label>Month</label><input type="month" name="month" required value="<?= date('Y-m', strtotime('first day of last month')) ?>"></div>
    <div><label>Total sign-ins</label><input type="number" name="signins"></div>
    <div><label>Members</label><input type="number" name="members"></div>
    <div><label>Guests</label><input type="number" name="guests"></div>
    <div><label>Visiting yacht clubs</label><input type="number" name="visiting"></div>
    <div><label>Volunteers</label><input type="number" name="volunteers"></div>
    <div><label>Bar sales</label><input name="bar_sales" inputmode="decimal"></div>
    <div><label>Notes</label><input name="notes"></div>
    <div style="align-self:end"><button class="btn sm">Save month</button></div>
  </form>
  <details style="margin-top:10px"><summary class="small">Yearly totals (bar sales, volunteers, visits per member)</summary>
    <form method="post" class="form"><?= tl_csrf_field() ?><input type="hidden" name="act" value="year">
      <div><label>Year</label><input type="number" name="year" value="<?= $Y ?>"></div>
      <div><label>Bar sales</label><input name="bar_sales" inputmode="decimal"></div>
      <div><label>Volunteers</label><input type="number" name="volunteers"></div>
      <div><label>Sign-ins</label><input type="number" name="signins"></div>
      <div><label>Visits per member</label><input name="visits_per_member" inputmode="decimal"></div>
      <div><label>Notes</label><input name="notes" placeholder="e.g., through September"></div>
      <div style="align-self:end"><button class="btn sm">Save year</button></div></form></details>
  <details style="margin-top:10px"><summary class="small">Table of what's entered for <?= $Y ?></summary>
    <div class="scroll"><table class="t"><tr><th>Month</th><th class="num">Sign-ins</th><th class="num">Members</th><th class="num">Guests</th><th class="num">Visiting</th><th class="num">Volunteers</th><th class="num">Bar</th></tr>
      <?php for ($m = 1; $m <= 12; $m++): $k = sprintf('%d-%02d', $Y, $m); $r = $monthly[$k] ?? null; ?>
        <tr><td><?= $labels[$m - 1] ?></td><td class="num"><?= h((string) ($r['signins'] ?? '')) ?></td><td class="num"><?= h((string) ($r['members'] ?? '')) ?></td><td class="num"><?= h((string) ($r['guests'] ?? '')) ?></td><td class="num"><?= h((string) ($r['visiting'] ?? '')) ?></td><td class="num"><?= h((string) ($r['volunteers'] ?? '')) ?></td><td class="num"><?= $r && $r['bar_sales'] !== null ? ph_money($r['bar_sales']) : '' ?></td></tr>
      <?php endfor; ?></table></div></details>
</section>
<?php ph_foot();
