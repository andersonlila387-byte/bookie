<?php
require __DIR__ . '/../includes/owner.php';

$id = (int)get('id');
$m = row('SELECT * FROM users WHERE id = ? AND tenant_id = ?', [$id, $tid]);
if (!$m) redirect('owner/staff.php');

if (is_post()) {
    $action = post('action');
    if ($action === 'profile') {
        $role = post('role') === 'owner' ? 'owner' : 'staff';
        if ($id === (int)$u['id']) $role = 'owner';   // you cannot demote yourself
        q('UPDATE users SET name = ?, position = ?, role = ?, is_provider = ?, session_version = session_version + ? WHERE id = ? AND tenant_id = ?',
          [post('name') ?: $m['name'], post('position'), $role, post('is_provider') === '1' ? 1 : 0, $role === $m['role'] ? 0 : 1, $id, $tid]);
        q('DELETE FROM provider_services WHERE provider_id = ?', [$id]);
        foreach (post_list('services') as $sid) {
            if (val('SELECT 1 FROM services WHERE id = ? AND tenant_id = ?', [(int)$sid, $tid])) q('INSERT IGNORE INTO provider_services (provider_id, service_id) VALUES (?,?)', [$id, (int)$sid]);
        }
        flash('Saved.');
    } elseif ($action === 'hours') {
        save_hours($tid, $id, hours_from_post());
        flash('Working hours saved.');
    } elseif ($action === 'invite' && !$m['account_id']) {
        send_invite($tid, $id, $m['email']);
        flash('Invitation sent again.');
    } elseif ($action === 'toggle' && $id !== (int)$u['id']) {
        if ($m['suspend_reason']) flash('Bookie suspended this account. Contact Bookie support.', 'error');
        elseif (!$m['is_active'] && !bookie_staff_limit_check($tid)['allowed']) flash('Your plan has no free staff seats.', 'error');
        else {
            q('UPDATE users SET is_active = 1 - is_active, session_version = session_version + 1 WHERE id = ? AND tenant_id = ?', [$id, $tid]);
            log_event(($m['is_active'] ? 'Deactivated ' : 'Reactivated ') . $m['email'], 'security', $tid);
            flash($m['is_active'] ? 'Member deactivated. Reassign or cancel their upcoming bookings.' : 'Member reactivated.');
        }
    }
    redirect("owner/member.php?id=$id");
}

$services = rows('SELECT s.id, s.name, ps.provider_id FROM services s LEFT JOIN provider_services ps ON ps.service_id = s.id AND ps.provider_id = ? WHERE s.tenant_id = ? ORDER BY s.name', [$id, $tid]);
app_start('owner', $m['name'], $m['email'], '<a class="btn-ghost" href="' . url('owner/staff.php') . '">Back to team</a>');
?>
<div class="grid gap-5 lg:grid-cols-2">
  <div class="space-y-5">
    <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <?= field('Full name', 'name', 'text', $m['name'], 'required') . field('Position', 'position', 'text', (string)$m['position']) ?>
      <label class="mb-4 block"><span class="label">Role</span><select class="input" name="role" <?= $id === (int)$u['id'] ? 'disabled' : '' ?>><?= options_html(['staff' => 'Staff / Provider', 'owner' => 'Owner (full access)'], $m['role']) ?></select></label>
      <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="is_provider" value="1" <?= $m['is_provider'] ? 'checked' : '' ?>> Takes appointments</label>
      <fieldset class="mb-4"><legend class="label">Services they perform</legend><div class="grid gap-1 sm:grid-cols-2">
        <?php foreach ($services as $s): ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="services[]" value="<?= $s['id'] ?>" <?= $s['provider_id'] ? 'checked' : '' ?>> <?= e($s['name']) ?></label><?php endforeach ?></div></fieldset>
      <button class="btn-primary">Save</button>
    </form>
    <div class="card-pad flex flex-wrap gap-3">
      <?php if (!$m['account_id']): ?><form method="post"><?= csrf_field() ?><button name="action" value="invite" class="btn-ghost">Resend invitation</button></form><?php endif ?>
      <?php if ($id !== (int)$u['id']): ?><form method="post" data-confirm="<?= $m['is_active'] ? 'Deactivate this member? They will be signed out.' : 'Reactivate this member?' ?>"><?= csrf_field() ?><button name="action" value="toggle" class="<?= $m['is_active'] ? 'btn-danger' : 'btn-ghost' ?>"><?= $m['is_active'] ? 'Deactivate' : 'Reactivate' ?></button></form><?php endif ?>
    </div>
  </div>
  <form method="post" class="card self-start"><?= csrf_field() ?><input type="hidden" name="action" value="hours"><div class="card-head"><h3 class="card-title">Working hours</h3><span class="text-xs text-slate-400"><?= e($m['timezone'] ?: $tz) ?></span></div>
    <?= hours_fields(hours_of($id)) ?><div class="p-5"><button class="btn-primary">Save hours</button></div></form>
</div>
<?php app_end();
