<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if ($u = current_user()) redirect(home_path($u['role']));

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $ip = client_ip();
    $password = (string)($_POST['password'] ?? '');
    if (!rate_limit("login:$ip", 20, 900) || !rate_limit('login:' . $email, 8, 900)) {
        flash('Too many attempts. Wait 15 minutes and try again.', 'error');
        redirect('login.php');
    }
    $account = account_by_email($email);
    // verify against a dummy hash when the account is unknown so timing does not reveal it
    $ok = password_verify($password, $account['password_hash'] ?? '$2y$10$usesomesillystringforsalthashedvaluexxxxxxxxxxxxxxxxxxxxx');
    // one sign-in can cover several businesses; open the one used last
    $all = $account ? memberships((int)$account['id']) : [];
    $usable = array_values(array_filter($all, 'can_use'));
    $user = $usable[0] ?? $all[0] ?? null;
    if ($user && $ok && !$user['is_active'] && $user['suspend_reason']) {
        flash('Your account is suspended. Check your email or contact Bookie support.', 'error');
    } elseif (!$user || !$ok || (!$user['is_active'])) {
        log_event("Failed sign-in for $email", 'security', $user ? (int)$user['tenant_id'] : null);
        flash('Wrong email or password.', 'error');
    } elseif (!$account['email_verified_at'] && email_verification_on()) {
        $_SESSION['pending'] = ['email' => $email, 'for' => 'verify', 'failed' => !send_verify_link((int)$user['id'], $email, (int)$user['tenant_id'])];
        redirect('check-email.php');
    } elseif ($user['tenant_status'] !== 'active') {
        flash('This workspace is suspended. Contact Bookie support.', 'error');
    } else {
        login_user($user);
        log_event('Signed in', 'info', (int)$user['tenant_id'], (int)$user['id']);
        redirect($user['role'] === 'owner' && !$user['onboarded'] ? 'onboarding/' : home_path($user['role']));
    }
    redirect('login.php');
}

auth_start('Log in', 'Welcome back', 'Sign in to your workspace', false, '', true);
?>
<form method="post">
  <?= csrf_field() ?>
  <?= field('Email', 'email', 'email', '', 'required autofocus autocomplete="username" placeholder="you@business.com"', 'mail') ?>
  <?= field('Password', 'password', 'password', '', 'required autocomplete="current-password" placeholder="Your password"', 'lock') ?>
  <button class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Log in</button>
</form>
<p class="mt-4 flex justify-between text-sm"><a class="font-semibold text-brand-700 hover:underline" href="<?= url('forgot.php') ?>">Forgot password?</a><a class="font-semibold text-brand-700 hover:underline" href="<?= url('signup.php') ?>">Create a workspace</a></p>
<?php auth_end();
