<?php
require __DIR__ . '/_bootstrap.php';
ph_admin();

$id = (int) ($_GET['id'] ?? 0);
$e  = $id ? ph_event($id) : null;
if ($id && !$e) {
    ph_redirect('events.php');
}

if (ph_post()) {
    if (($_POST['act'] ?? '') === 'delete' && $e) {
        ph_db()->prepare('DELETE FROM ph_events WHERE id = ?')->execute([$id]);
        ph_flash('Event deleted.');
        ph_redirect('events.php');
    }
    $in = [
        'event_date'    => (string) ($_POST['event_date'] ?? ''),
        'start_time'    => (string) ($_POST['start_time'] ?: '17:00'),
        'end_time'      => (string) ($_POST['end_time'] ?: '20:00'),
        'name'          => trim((string) ($_POST['name'] ?? '')),
        'type'          => array_key_exists($_POST['type'] ?? '', PH_TYPES) ? $_POST['type'] : 'club',
        'size_manual'   => ($_POST['size'] ?? 'auto') === 'auto' ? 0 : 1,
        'size'          => in_array($_POST['size'] ?? '', ['big', 'smaller'], true) ? $_POST['size'] : 'smaller',
        'hosts'         => trim((string) ($_POST['hosts'] ?? '')),
        'host_email'    => trim((string) ($_POST['host_email'] ?? '')),
        'host_phone'    => trim((string) ($_POST['host_phone'] ?? '')),
        'sponsor'       => trim((string) ($_POST['sponsor'] ?? '')),
        'blurb'         => trim((string) ($_POST['blurb'] ?? '')),
        'menu'          => trim((string) ($_POST['menu'] ?? '')),
        'cocktail'      => trim((string) ($_POST['cocktail'] ?? '')),
        'special_needs' => trim((string) ($_POST['special_needs'] ?? '')),
        'fee'           => ph_num($_POST['fee'] ?? ''),
        'guest_cap'     => ph_int($_POST['guest_cap'] ?? ''),
        'reg_deadline'  => ($_POST['reg_deadline'] ?? '') ?: null,
        'est_guests'    => ph_int($_POST['est_guests'] ?? ''),
        'est_revenue'   => ph_num($_POST['est_revenue'] ?? ''),
        'est_expense'   => ph_num($_POST['est_expense'] ?? ''),
    ];
    if (!$e) {
        $in['status'] = $in['type'] === 'private' ? 'private' : ($in['hosts'] !== '' ? 'info_needed' : 'host_needed');
    } elseif ($e['status'] === 'host_needed' && $in['hosts'] !== '') {
        $in['status'] = 'info_needed';
    }
    if ($in['type'] === 'private' && $in['guest_cap'] === null) {
        $in['guest_cap'] = 65;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['event_date']) || $in['name'] === '') {
        ph_flash('A date and a name are required.');
        ph_redirect('event-edit.php' . ($id ? '?id=' . $id : ''));
    }
    $newId = ph_save_event($in, $id ?: null);
    if ($e && $e['hosts'] === '' && $in['hosts'] !== '') {
        $st = ph_db()->prepare("SELECT id FROM ph_event_checklist WHERE event_id = ? AND item_key = 'host' AND done_at IS NULL");
        $st->execute([$newId]);
        if ($iid = $st->fetchColumn()) {
            ph_toggle_item((int) $iid, true);
        }
    }
    ph_flash($e ? 'Saved.' : 'Event added, with its checklist.');
    ph_redirect('event.php?id=' . $newId);
}

$v = fn(string $k, string $d = '') => h((string) ($e[$k] ?? ($_GET[$k] ?? $d)));
ph_head($e ? 'Edit ' . $e['name'] : 'New event', 'events.php');
?>
<h1><?= $e ? 'Edit: ' . h($e['name']) : 'New event' ?></h1>
<form method="post" class="card"><?= tl_csrf_field() ?>
  <div class="form">
    <div class="full"><label for="n">Event name</label><input id="n" name="name" required value="<?= $v('name') ?>"></div>
    <div><label for="dt">Date</label><input id="dt" type="date" name="event_date" required value="<?= $v('event_date', ph_add_days(ph_today(), ph_horizon())) ?>"></div>
    <div><label for="st">Start</label><input id="st" type="time" name="start_time" value="<?= $v('start_time', '17:00') ?>"></div>
    <div><label for="et">End</label><input id="et" type="time" name="end_time" value="<?= $v('end_time', '20:00') ?>"></div>
    <div><label for="ty">Type</label><select id="ty" name="type"><?php foreach (PH_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= ($e['type'] ?? 'club') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
    <div><label for="sz">Size</label><select id="sz" name="size">
      <option value="auto"<?= empty($e['size_manual']) ? ' selected' : '' ?>>Automatic<?= $e ? ' (now ' . h($e['size']) . ')' : '' ?></option>
      <option value="big"<?= !empty($e['size_manual']) && $e['size'] === 'big' ? ' selected' : '' ?>>Big</option>
      <option value="smaller"<?= !empty($e['size_manual']) && $e['size'] === 'smaller' ? ' selected' : '' ?>>Smaller</option></select></div>
    <div class="full small muted">Automatic: big for themed or member-chef dinners, $25 or more, visiting clubs, Change of Watch, and holiday parties; smaller for Wednesday socials, Lite Bites, burgers and dogs, potlucks, pizza, and tastings.</div>

    <div class="full"><h2 style="margin-top:8px">Host</h2></div>
    <div class="full"><label for="h">Host(s)</label><input id="h" name="hosts" list="people" value="<?= $v('hosts') ?>" placeholder="Leave blank if you still need one"></div>
    <div><label for="he">Host email</label><input id="he" type="email" name="host_email" value="<?= $v('host_email') ?>"></div>
    <div><label for="hp">Host phone</label><input id="hp" name="host_phone" value="<?= $v('host_phone') ?>"></div>
    <div><label for="sp">Sponsoring member (private events)</label><input id="sp" name="sponsor" value="<?= $v('sponsor') ?>"></div>

    <div class="full"><h2 style="margin-top:8px">From the planning form</h2></div>
    <div class="full"><label for="bl">Blurb for the announcement</label><textarea id="bl" name="blurb" rows="3"><?= $v('blurb') ?></textarea></div>
    <div class="full"><label for="mn">Menu</label><textarea id="mn" name="menu" rows="3"><?= $v('menu') ?></textarea></div>
    <div><label for="ck">Specialty cocktail</label><input id="ck" name="cocktail" value="<?= $v('cocktail') ?>"></div>
    <div><label for="fe">Price per person</label><input id="fe" name="fee" inputmode="decimal" value="<?= $v('fee') ?>"></div>
    <div><label for="gc">Guest limit (incl. volunteers, drop-ins)</label><input id="gc" type="number" min="0" name="guest_cap" value="<?= $v('guest_cap') ?>"></div>
    <div><label for="rd">Registration deadline</label><input id="rd" type="date" name="reg_deadline" value="<?= $v('reg_deadline') ?>"></div>
    <div><label for="eg">Estimated guests</label><input id="eg" type="number" min="0" name="est_guests" value="<?= $v('est_guests') ?>"></div>
    <div><label for="er">Estimated revenue</label><input id="er" name="est_revenue" inputmode="decimal" value="<?= $v('est_revenue') ?>" placeholder="price × guests if blank"></div>
    <div><label for="ex">Estimated food, décor, and other costs</label><input id="ex" name="est_expense" inputmode="decimal" value="<?= $v('est_expense') ?>"></div>
    <div class="full"><label for="sn">Special needs: serving pieces, signage, table setup</label><textarea id="sn" name="special_needs" rows="2"><?= $v('special_needs') ?></textarea></div>
  </div>
  <p class="row gap" style="margin-top:14px"><button class="btn"><?= $e ? 'Save' : 'Add event' ?></button>
    <a class="btn ghost" href="<?= $e ? ph_url('event.php?id=' . $id) : ph_url('index.php') ?>">Cancel</a></p>
</form>
<datalist id="people"><?php foreach (ph_people('active = 1') as $p): ?><option value="<?= h($p['name']) ?>"><?php endforeach; ?></datalist>
<?php if ($e): ?>
<form method="post" class="card" style="margin-top:16px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="delete">
  <p class="small muted">Cancelling a night? Set its status to Cancelled instead, so it stays in the history.</p>
  <button class="btn red sm" data-confirm="Delete this event, its checklist, volunteers, and drafts? This can't be undone.">Delete event</button></form>
<?php endif;
ph_foot();
