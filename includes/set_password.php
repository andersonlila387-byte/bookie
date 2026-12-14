<?php
/* $type is 'reset' or 'invite'. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
$token = get('token');
$u = find_token($token, $type);
if (!$u || !$u['is_active']) { flash('That link is invalid or has expired.', 'error'); redirect('login.php'); }
if ($type === 'reset' && !$u['account_id']) { flash('That link is invalid or has expired.', 'error'); redirect('login.php'); }
// someone who already has a sign-in joins with the password they know
$existing = $type === 'invite' ? account_by_email($u['email']) : null;
if (is_post() && $existing) {
    csrf_check();
    if (!rate_limit('join:' . $u['id'], 8, 900)) flash('Too many attempts. Wait 15 minutes and try again.', 'error');
    elseif (!password_verify((string)($_POST['password'] ?? ''), $existing['password_hash'])) flash('That password is not right.', 'error');
    else {
        link_account((int)$u['id'], $u['email'], $existing['password_hash']);
        q('UPDATE accounts SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [now_utc(), $existing['id']]);
        use_token((int)$u['token_id']);
        log_event('Invitation accepted', 'security', (int)$u['tenant_id'], (int)$u['id']);
        flash('You have joined. Log in, then switch business from the menu.');
        redirect('login.php');
    }
    redirect('invite.php?token=' . urlencode($token));
}
if (is_post()) {
    csrf_check();
    $problem = password_problem((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''));
    if ($problem) flash($problem, 'error');
    else {
        $accountId = $u['account_id'] ? (int)$u['account_id'] : link_account((int)$u['id'], $u['email'], password_hash((string)$_POST['password'], PASSWORD_DEFAULT));
        // also signs out any session still using the old password
        set_account_password($accountId, (string)$_POST['password']);
        q('UPDATE accounts SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [now_utc(), $accountId]);
        use_token((int)$u['token_id']);
        log_event($type === 'invite' ? 'Invitation accepted' : 'Password reset', 'security', (int)$u['tenant_id'], (int)$u['id']);
        flash('Password saved. You can log in now.');
        redirect('login.php');
    }
    redirect(($type === 'invite' ? 'invite' : 'reset') . '.php?token=' . urlencode($token));
}
auth_start('Set password', $type === 'invite' ? 'Join the team' : 'Choose a new password', $u['email'], false, $type === 'invite' ? 'users' : 'lock', true);
if ($existing): ?>
<p class="mb-4 text-sm text-slate-600">You already have a Bookie sign-in. Enter your password to join <b><?= e((string)val('SELECT name FROM tenants WHERE id = ?', [$u['tenant_id']])) ?></b>.</p>
<form method="post"><?= csrf_field() . field('Your password', 'password', 'password', '', 'required autocomplete="current-password"', 'lock') ?>
  <button class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Join the team</button></form>
<p class="mt-4 text-sm"><a class="font-semibold text-brand-700 hover:underline" href="<?= url('forgot.php') ?>">Forgot password?</a></p>
<?php auth_end(); exit; endif ?>
<form method="post"><?= csrf_field() . field('New password', 'password', 'password', '', 'required minlength="8" autocomplete="new-password"', 'lock') . field('Confirm password', 'confirm', 'password', '', 'required autocomplete="new-password"', 'lock') ?>
  <button class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Save password</button></form>
<?php auth_end();
