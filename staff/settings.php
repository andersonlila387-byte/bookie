<?php
require __DIR__ . '/../includes/staff.php';
require __DIR__ . '/../includes/connections.php';
if (is_post()) {
    if (post('action') === 'preferences') {
        q('UPDATE users SET notify_email = ?, notify_sms = ? WHERE id = ?', [post('notify_email') === '1' ? 1 : 0, post('notify_sms') === '1' ? 1 : 0, $uid]);
        flash('Preferences saved.');
    } else {
        $problem = password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])
            ? password_problem((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? '')) : 'Your current password is wrong.';
        if ($problem) flash($problem, 'error');
        else {
            set_account_password((int)$u['account_id'], (string)$_POST['password']);
            $_SESSION['sv']++;
            session_regenerate_id(true);
            log_event('Password changed', 'security', $tid);
            flash('Password updated.');
        }
    }
    redirect('staff/settings.php');
}
app_start('staff', 'Account Settings', 'Manage your profile and security preferences');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <form method="post" class="card p-5 lg:col-span-2"><?= csrf_field() ?><h3 class="card-title mb-4">Security</h3>
    <?= field('Current password', 'current', 'password', '', 'required autocomplete="current-password"') . field('New password', 'password', 'password', '', 'required minlength="8" autocomplete="new-password"') . field('Confirm new password', 'confirm', 'password', '', 'required autocomplete="new-password"') ?>
    <button class="btn-dark">Update Password</button></form>
  <div class="space-y-5">
    <form method="post" class="card-pad"><?= csrf_field() ?><input type="hidden" name="action" value="preferences"><h3 class="card-title mb-3">Preferences</h3>
      <label class="mb-3 flex justify-between text-sm">Email Notifications <input type="checkbox" class="check" name="notify_email" value="1" <?= $u['notify_email'] ? 'checked' : '' ?>></label>
      <label class="mb-4 flex justify-between text-sm">SMS Alerts <input type="checkbox" class="check" name="notify_sms" value="1" <?= $u['notify_sms'] ? 'checked' : '' ?>></label>
      <?php if (!sms_configured()) echo '<p class="mb-3 text-xs text-slate-400">SMS is not set up on this server yet.</p>'; ?>
      <button class="btn-ghost">Save preferences</button></form>
    <?= connections_card($uid) ?>
  </div>
</div>
<?php app_end();
