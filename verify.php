<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = find_token(get('token'), 'verify');
if ($u) {
    q('UPDATE accounts SET email_verified_at = ? WHERE id = ?', [now_utc(), $u['account_id']]);
    use_token((int)$u['token_id']);
    log_event('Email verified', 'info', (int)$u['tenant_id'], (int)$u['id']);
    unset($_SESSION['pending'], $_SESSION['dev_link']);
}
auth_start('Verify email', $u ? 'Email verified' : 'Link not valid',
    $u ? 'Your workspace is ready. Log in to finish setting it up.' : 'This link has expired or was already used. Log in and we will send a new one.', false, $u ? 'check' : 'clock', true);
?>
<a class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110" href="<?= url('login.php') ?>">Log in</a>
<?php auth_end();
