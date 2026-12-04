<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();
$db = ph_db();

if (ph_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['act'] ?? '') === 'delete' && $id) {
        $db->prepare('UPDATE ph_people SET active = 0 WHERE id = ?')->execute([$id]);
        ph_flash('Moved to inactive.');
        ph_redirect('people.php');
    }
    $roles = array_values(array_intersect(array_keys(PH_ROLES), (array) ($_POST['on_call_roles'] ?? [])));
    $row = [
        trim((string) $_POST['name']), trim((string) $_POST['role']), trim((string) $_POST['email']), trim((string) $_POST['phone']),
        empty($_POST['is_contact']) ? 0 : 1, empty($_POST['on_call']) ? 0 : 1, implode(',', $roles),
        empty($_POST['knows_operation']) ? 0 : 1, trim((string) $_POST['notes']), empty($_POST['active']) ? 0 : 1,
    ];
    if ($row[0] === '') {
        ph_flash('A name is required.');
        ph_redirect('people.php');
    }
    try {
        if ($id) {
            $db->prepare('UPDATE ph_people SET name=?, role=?, email=?, phone=?, is_contact=?, on_call=?, on_call_roles=?, knows_operation=?, notes=?, active=? WHERE id=?')
               ->execute([...$row, $id]);
            $db->prepare('UPDATE ph_event_volunteers SET name = ? WHERE person_id = ?')->execute([$row[0], $id]);
        } else {
            $db->prepare('INSERT INTO ph_people (name, role, email, phone, is_contact, on_call, on_call_roles, knows_operation, notes, active) VALUES (?,?,?,?,?,?,?,?,?,?)')
               ->execute($row);
        }
        ph_flash('Saved ' . $row[0] . '.');
    } catch (PDOException $ex) {
        ph_flash('Someone named ' . $row[0] . ' is already in the list.');
    }
    ph_redirect('people.php');
}

$edit = isset($_GET['id']) ? ($db->query('SELECT * FROM ph_people WHERE id = ' . (int) $_GET['id'])->fetch() ?: null) : null;
$show = $_GET['show'] ?? 'contacts';
$all  = ph_people($show === 'inactive' ? 'active = 0' : 'active = 1');
$volCounts = [];
foreach ($db->query("SELECT person_id, COUNT(*) n, MAX(e.event_date) last FROM ph_event_volunteers v JOIN ph_events e ON e.id = v.event_id
                     WHERE e.event_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY person_id") as $r) {
    $volCounts[(int) $r['person_id']] = $r;
}
$yearAgo = ph_add_days(ph_today(), -365);
$hosts = ph_host_ranking($yearAgo, ph_today());
$totalHosted = array_sum($hosts);
$top3 = array_sum(array_slice($hosts, 0, 3));
$onCall = array_filter($all, fn($p) => $p['on_call']);

ph_head('People', 'people.php');
$p = $edit ?? ['id' => 0, 'name' => '', 'role' => '', 'email' => '', 'phone' => '', 'is_contact' => 0, 'on_call' => 0, 'on_call_roles' => '', 'knows_operation' => 0, 'notes' => '', 'active' => 1];
?>
<h1>People</h1>
<p class="small muted">Only the people you work with: officers, coordinators, hosts, and volunteers. The member roster stays out of Helm.</p>

<div class="grid2">
  <section class="card">
    <div class="row gap" style="margin-bottom:8px">
      <?php foreach (['contacts' => 'Who gets what', 'oncall' => 'On-call list', 'all' => 'Everyone', 'inactive' => 'Inactive'] as $k => $l): ?>
        <a class="btn <?= $show === $k ? '' : 'ghost ' ?>sm" href="?show=<?= $k ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($show === 'oncall'): ?>
      <p class="small">People who said yes to a last-minute email. Corey's tip: ask at the Activities Planning meeting who's willing to be on it.</p>
    <?php endif; ?>
    <table class="t">
      <tr><th>Name</th><th><?= $show === 'contacts' ? 'Role' : 'Notes' ?></th><th class="num" title="Volunteer shifts, last 12 months">Shifts</th></tr>
      <?php foreach ($all as $r):
        if ($show === 'contacts' && !$r['is_contact']) continue;
        if ($show === 'oncall' && !$r['on_call']) continue; ?>
        <tr><td><a href="?id=<?= (int) $r['id'] ?>&show=<?= h($show) ?>"><?= h($r['name']) ?></a>
          <?= $r['knows_operation'] ? ' <span title="Knows the whole operation">⚓</span>' : '' ?><?= $r['on_call'] ? ' <span class="chip small" title="On the on-call list">on call</span>' : '' ?>
          <div class="small muted"><?= h($r['email']) ?> <?= h($r['phone']) ?></div></td>
          <td class="small"><?= h($show === 'contacts' ? $r['role'] : ($r['on_call_roles'] ? str_replace(',', ', ', $r['on_call_roles']) : $r['role'])) ?></td>
          <td class="num"><?= (int) ($volCounts[(int) $r['id']]['n'] ?? 0) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </section>

  <div>
    <form method="post" class="card"><?= tl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
      <h2><?= $p['id'] ? 'Edit ' . h($p['name']) : 'Add someone' ?></h2>
      <div class="form">
        <div><label>Name</label><input name="name" required value="<?= h($p['name']) ?>"></div>
        <div><label>Role</label><input name="role" value="<?= h($p['role']) ?>" placeholder="e.g., Bar Manager"></div>
        <div><label>Email</label><input type="email" name="email" value="<?= h($p['email']) ?>"></div>
        <div><label>Phone</label><input name="phone" value="<?= h($p['phone']) ?>"></div>
        <div class="full"><label><input type="checkbox" name="is_contact" value="1"<?= $p['is_contact'] ? ' checked' : '' ?>> Officer or coordinator I send things to</label></div>
        <div class="full"><label><input type="checkbox" name="knows_operation" value="1"<?= $p['knows_operation'] ? ' checked' : '' ?>> Knows the whole operation (can run a night)</label></div>
        <div class="full"><label><input type="checkbox" name="on_call" value="1"<?= $p['on_call'] ? ' checked' : '' ?>> On the on-call list for last-minute gaps</label>
          <div class="row gap small"><?php foreach (['supervisor', 'cashier', 'bartender', 'helper', 'grillmeister'] as $r): ?>
            <label style="display:inline"><input type="checkbox" name="on_call_roles[]" value="<?= $r ?>"<?= in_array($r, ph_csv($p['on_call_roles']), true) ? ' checked' : '' ?>> <?= h(PH_ROLES[$r]) ?></label><?php endforeach; ?></div></div>
        <div class="full"><label>Notes</label><textarea name="notes" rows="2"><?= h($p['notes']) ?></textarea></div>
        <div class="full"><label><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : '' ?>> Active</label></div>
      </div>
      <p class="row gap" style="margin-top:10px"><button class="btn sm">Save</button><?php if ($p['id']): ?><a class="btn ghost sm" href="?show=<?= h($show) ?>">New person</a><?php endif; ?></p>
    </form>

    <section class="card">
      <h2>Hosts, last 12 months</h2>
      <?php if ($totalHosted && $top3 / $totalHosted > 0.4): ?>
        <p class="small"><span class="chip warn">Same few people</span> The top three hosts ran <?= round($top3 / $totalHosted * 100) ?>% of hosted events.</p>
      <?php endif; ?>
      <?php $chart = []; foreach (array_slice($hosts, 0, 12, true) as $n => $c) { $chart[] = ['label' => $n, 'value' => $c]; } ?>
      <?= ph_svg_hbars($chart, '', 'Events hosted per person') ?>
      <?php if (!$hosts): ?><p class="muted small">No hosted events in the last year yet.</p><?php endif; ?>
    </section>
  </div>
</div>
<?php ph_foot();
