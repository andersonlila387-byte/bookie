<?php
require __DIR__ . '/../admin.php';
require __DIR__ . '/../totp.php';
if (is_post()) {
    if (in_array(post('action'), ['2fa_on', '2fa_off'], true)) {
        $on = post('action') === '2fa_on';
        $secret = $on ? (string)($_SESSION['new_totp'] ?? '') : decrypt_secret($admin['totp_secret']);
        if (!password_verify((string)($_POST['current'] ?? ''), $admin['password_hash'])) flash('Your password is wrong.', 'error');
        elseif ($secret === '' || !totp_ok($secret, post('code'))) flash('That code is not right. Try the newest one.', 'error');
        else {
            q('UPDATE super_admins SET totp_secret = ? WHERE id = ?', [$on ? encrypt_secret($secret) : null, $admin['id']]);
            unset($_SESSION['new_totp']);
            admin_log('two-step sign-in ' . ($on ? 'turned on' : 'turned off'));
            flash('Two-step sign-in is ' . ($on ? 'on.' : 'off.'));
        }
    } elseif (post('action') === 'profile') {
        $email = strtolower(post('email'));
        if (mb_strlen(post('name')) < 2 || !valid_email($email)) flash('Enter a name and valid email.', 'error');
        else { q('UPDATE super_admins SET name = ?, email = ? WHERE id = ?', [post('name'), $email, $admin['id']]); admin_log('profile updated'); flash('Saved.'); }
    } else {
        $problem = password_verify((string)($_POST['current'] ?? ''), $admin['password_hash'])
            ? password_problem((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? '')) : 'Your current password is wrong.';
        if ($problem) flash($problem, 'error');
        else {
            q('UPDATE super_admins SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $admin['id']]);
            $_SESSION['asv']++;
            session_regenerate_id(true);
            admin_log('password changed');
            flash('Password updated.');
        }
    }
    redirect('admin/security.php');
}
if (!$admin['totp_secret']) $_SESSION['new_totp'] ??= totp_secret();
admin_start('Security Settings');
?>
<div class="max-w-2xl space-y-5">
  <div><h2 class="text-2xl font-bold">Security Settings</h2><p class="text-sm text-slate-500">Manage your platform administration account.</p></div>
  <section class="card p-6"><h3 class="card-title mb-1">Your private sign-in address</h3><p class="mb-3 text-xs text-slate-500">Bookmark it and share it only with people who run the platform. /admin shows "Page not found". To change it, edit admin_path in config.php.</p>
    <p class="break-all rounded-md border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm"><?= e(url('admin/login.php')) ?></p></section>
  <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $admin['totp_secret'] ? '2fa_off' : '2fa_on' ?>">
    <h3 class="card-title mb-1">Two-step sign-in <span class="ml-1 text-xs font-semibold <?= $admin['totp_secret'] ? 'text-emerald-600' : 'text-amber-600' ?>"><?= $admin['totp_secret'] ? 'On' : 'Off' ?></span></h3>
    <?php if (!$admin['totp_secret']): $key = $_SESSION['new_totp']; ?>
      <p class="mb-3 text-sm text-slate-500">In Google Authenticator or a similar app choose "Enter a setup key", type this key, then enter the code it shows.</p>
      <p class="mb-3 break-all rounded-md border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm" data-totp-key><?= e(trim(chunk_split($key, 4, ' '))) ?></p>
    <?php else: ?><p class="mb-3 text-sm text-slate-500">Each sign-in asks for a code from your phone. To turn it off, confirm below.</p><?php endif ?>
    <div class="grid gap-x-4 sm:grid-cols-2"><?= field('Your password', 'current', 'password', '', 'required autocomplete="current-password"') . field('6-digit code', 'code', 'text', '', 'required inputmode="numeric" maxlength="7"') ?></div>
    <button class="<?= $admin['totp_secret'] ? 'btn-danger' : 'btn-primary' ?>"><?= $admin['totp_secret'] ? 'Turn off' : 'Turn on' ?></button>
    <p class="mt-2 text-xs text-slate-400">Keep the key somewhere safe. If you lose your phone, it is how you set up a new one.</p></form>
  <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="profile"><h3 class="card-title mb-4">Personal Information</h3>
    <div class="grid gap-x-4 sm:grid-cols-2"><?= field('Full name', 'name', 'text', $admin['name'], 'required') . field('Email address', 'email', 'email', $admin['email'], 'required') ?></div><button class="btn-dark">Save changes</button></form>
  <form method="post" class="card border-rose-100 p-6"><?= csrf_field() ?><h3 class="card-title mb-4">Change Password</h3>
    <?= field('Current password', 'current', 'password', '', 'required autocomplete="current-password"') ?>
    <div class="grid gap-x-4 sm:grid-cols-2"><?= field('New password', 'password', 'password', '', 'required minlength="8" autocomplete="new-password"') . field('Confirm password', 'confirm', 'password', '', 'required autocomplete="new-password"') ?></div>
    <button class="btn-primary">Update password</button></form>
</div>
<?php app_end();
