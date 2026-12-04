<?php
require __DIR__ . '/_bootstrap.php';
$me = ph_admin();
$db = ph_db();

if (ph_post()) {
    $act = $_POST['act'] ?? '';
    if ($act === 'settings') {
        ph_set_setting('horizon_days', (string) max(14, min(365, (int) $_POST['horizon_days'])));
        ph_set_setting('open_threshold', (string) max(1, min(100, (int) $_POST['open_threshold'])));
        ph_set_setting('from_email', trim((string) $_POST['from_email']));
        ph_set_setting('signature', str_replace("\r", '', trim((string) $_POST['signature'])));
        ph_flash('Settings saved.');
    } elseif ($act === 'ics') {
        ph_set_setting('ics_token', bin2hex(random_bytes(24)));
        ph_flash('New calendar link made. Re-subscribe on your phone; the old link no longer works.');
    } elseif ($act === 'tpl_add' && trim((string) $_POST['label']) !== '') {
        $db->prepare('INSERT INTO ph_checklist_template (label, days_before, applies, sort) VALUES (?, ?, ?, ?)')
           ->execute([trim($_POST['label']), (int) $_POST['days_before'], in_array($_POST['applies'], ['all', 'big', 'private'], true) ? $_POST['applies'] : 'all', (int) $_POST['sort'] ?: 500]);
        ph_flash('Added to the master checklist. New events will get it.');
    } elseif ($act === 'tpl_save') {
        $st = $db->prepare('UPDATE ph_checklist_template SET label = ?, days_before = ?, applies = ?, sort = ? WHERE id = ?');
        foreach ((array) ($_POST['tpl'] ?? []) as $id => $t) {
            $st->execute([trim((string) $t['label']), (int) $t['days_before'], in_array($t['applies'], ['all', 'big', 'private'], true) ? $t['applies'] : 'all', (int) $t['sort'], (int) $id]);
        }
        ph_flash('Master checklist saved. Existing events keep their own lists.');
    } elseif ($act === 'forget') {
        ph_forget_everywhere((int) $me['id']);
        tl_logout();
        ph_redirect('/account/login.php?next=' . rawurlencode(PH_BASE . '/index.php'));
    } elseif ($act === 'tpl_del') {
        $db->prepare('UPDATE ph_checklist_template SET active = 0 WHERE id = ?')->execute([(int) $_POST['id']]);
    }
    ph_redirect('settings.php');
}

$tpl = $db->query('SELECT * FROM ph_checklist_template WHERE active = 1 ORDER BY sort, id')->fetchAll();
$token = ph_setting('ics_token');
ph_head('Settings', 'settings.php');
?>
<h1>Settings</h1>
<div class="grid2">
  <form method="post" class="card"><?= tl_csrf_field() ?><input type="hidden" name="act" value="settings">
    <h2>Planning</h2>
    <div class="form">
      <div><label>Plan ahead (days)</label><input type="number" name="horizon_days" value="<?= h(ph_setting('horizon_days', '90')) ?>"></div>
      <div><label>Registrations to stay open</label><input type="number" name="open_threshold" value="<?= h(ph_setting('open_threshold', '10')) ?>"></div>
      <div class="full"><label>Drafts open in this Gmail account</label><input type="email" name="from_email" value="<?= h(ph_setting('from_email')) ?>"></div>
      <div class="full"><label>Signature on drafts</label><textarea name="signature" rows="3"><?= h(str_replace('\n', "\n", ph_setting('signature'))) ?></textarea></div>
    </div>
    <p style="margin-top:10px"><button class="btn sm">Save</button></p>
  </form>

  <section class="card" id="ics">
    <h2>Calendar on your phone</h2>
    <?php if ($token): $url = PH_URL . '/ics.php?t=' . $token; ?>
      <div class="dpart"><div class="dlabel">Subscription link <button type="button" class="copy" data-copy="icsurl">Copy</button></div><input id="icsurl" readonly value="<?= h($url) ?>"></div>
      <p class="small">iPhone: Settings → Calendar → Accounts → Add Account → Other → Add Subscribed Calendar, then paste. Google Calendar: Other calendars → From URL.</p>
    <?php else: ?><p class="small">No link yet.</p><?php endif; ?>
    <form method="post"><?= tl_csrf_field() ?><input type="hidden" name="act" value="ics"><button class="btn sm"<?= $token ? ' data-confirm="Make a new link? The old one stops working."' : '' ?>><?= $token ? 'Reset the link' : 'Make a link' ?></button></form>
  </section>
</div>

<section class="card" style="margin-top:16px">
  <h2>On your iPhone home screen</h2>
  <p class="small">In Safari, open <b>tools.bizorca.com/plyc</b>, sign in, tap the Share button, then <b>Add to Home Screen</b>. Helm opens full screen with its own icon and keeps you signed in for <?= PH_REMEMBER_DAYS ?> days on that phone.</p>
  <form method="post"><?= tl_csrf_field() ?><input type="hidden" name="act" value="forget"><button class="btn ghost sm" data-confirm="Sign out of Helm on every device, including the home-screen app?">Sign out of Helm everywhere</button></form>
</section>

<form method="post" class="card" style="margin-top:16px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="tpl_save">
  <h2>Master checklist</h2>
  <p class="small muted">Every new event gets these items. Days before is counted back from the event date; a negative number means after it. "Big" and "Private" items are added only to those events. Changing this list doesn't touch events that already exist.</p>
  <div class="scroll"><table class="t">
    <tr><th>Item</th><th>Days before</th><th>Applies to</th><th>Order</th><th></th></tr>
    <?php foreach ($tpl as $t): ?>
      <tr><td><input name="tpl[<?= (int) $t['id'] ?>][label]" value="<?= h($t['label']) ?>"></td>
        <td style="width:110px"><input type="number" name="tpl[<?= (int) $t['id'] ?>][days_before]" value="<?= (int) $t['days_before'] ?>"></td>
        <td style="width:130px"><select name="tpl[<?= (int) $t['id'] ?>][applies]"><?php foreach (['all' => 'All', 'big' => 'Big', 'private' => 'Private'] as $k => $l): ?><option value="<?= $k ?>"<?= $t['applies'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></td>
        <td style="width:90px"><input type="number" name="tpl[<?= (int) $t['id'] ?>][sort]" value="<?= (int) $t['sort'] ?>"></td>
        <td><button class="copy" form="del<?= (int) $t['id'] ?>" data-confirm="Remove this item from the master checklist?">×</button></td></tr>
    <?php endforeach; ?>
  </table></div>
  <p style="margin-top:10px"><button class="btn sm">Save checklist</button></p>
</form>
<?php foreach ($tpl as $t): ?><form id="del<?= (int) $t['id'] ?>" method="post"><?= tl_csrf_field() ?><input type="hidden" name="act" value="tpl_del"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"></form><?php endforeach; ?>
<form method="post" class="card form" style="margin-top:16px"><?= tl_csrf_field() ?><input type="hidden" name="act" value="tpl_add">
  <div class="full"><h2>Add a checklist item</h2></div>
  <div class="full"><label>Item</label><input name="label" required></div>
  <div><label>Days before</label><input type="number" name="days_before" value="14"></div>
  <div><label>Applies to</label><select name="applies"><option value="all">All</option><option value="big">Big</option><option value="private">Private</option></select></div>
  <div><label>Order</label><input type="number" name="sort" value="500"></div>
  <div style="align-self:end"><button class="btn sm">Add</button></div>
</form>
<?php ph_foot();
