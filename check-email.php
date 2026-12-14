<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if ($u = current_user()) redirect(home_path($u['role']));
$p = $_SESSION['pending'] ?? null;
if (!$p) redirect('login.php');
$reset = $p['for'] === 'reset';

if (is_post()) {
    csrf_check();
    if (!rate_limit('resend:' . $p['email'], 3, 900)) flash('Please wait a few minutes before asking again.', 'error');
    elseif ($reset) { send_reset_link($p['email']); flash('Sent again.'); }
    else {
        $u = row('SELECT u.id, u.tenant_id FROM users u JOIN accounts a ON a.id = u.account_id WHERE a.email = ? AND a.email_verified_at IS NULL LIMIT 1', [$p['email']]);
        $_SESSION['pending']['failed'] = $u && !send_verify_link((int)$u['id'], $p['email'], (int)$u['tenant_id']);
        if (!$_SESSION['pending']['failed']) flash('Sent again.');
    }
    redirect('check-email.php');
}

auth_start('Check your email', 'Check your email', '', false, 'mail', true);
?>
<?php if ($p['failed']): ?>
  <p class="text-sm text-slate-600">Your account is ready, but we could not send the email to <b class="break-all text-slate-900"><?= e($p['email']) ?></b> just now. Try again in a moment.</p>
<?php else: ?>
  <p class="text-sm text-slate-600"><?= $reset ? 'If an account exists for' : 'We sent a confirmation link to' ?> <b class="break-all text-slate-900"><?= e($p['email']) ?></b><?= $reset ? ', a password reset link is on its way. It works once, for one hour.' : '. Open it to activate your workspace. It works once, for 48 hours.' ?></p>
  <p class="mt-3 text-xs text-slate-400">Nothing yet? Give it a minute and look in your spam folder.</p>
<?php endif ?>
<form method="post" class="mt-5"><?= csrf_field() ?><button class="btn w-full border border-slate-200 bg-white py-3 text-slate-700 hover:bg-slate-50">Send it again</button></form>
<p class="mt-5 text-center text-sm"><a class="font-semibold text-brand-700 hover:underline" href="<?= url('login.php') ?>">Back to log in</a></p>
<?php auth_end();
