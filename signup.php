<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/catalog.php';
if ($u = current_user()) redirect(home_path($u['role']));

$old = ['business' => '', 'name' => '', 'email' => '', 'country' => 'NG'];$step = 1;
if (is_post()) {
    csrf_check();
    foreach (array_keys($old) as $k) $old[$k] = post($k);
    $email = strtolower($old['email']);
    $error = null;
    if (!rate_limit('signup:' . client_ip(), 10, 3600)) $error = 'Too many sign-ups from this address. Try again later.';
    elseif (mb_strlen($old['business']) < 2 || mb_strlen($old['name']) < 2) $error = 'Enter your business name and your name.';
    elseif (!valid_email($email)) $error = 'Enter a valid email address.';
    elseif ($p = password_problem((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''))) $error = $p;
    elseif (account_by_email($email)) $error = 'An account with that email already exists. Try logging in.';
    elseif (post('agree') !== '1') $error = 'Please accept the Terms and Privacy Policy.';

    if (!$error) {
        db()->beginTransaction();
        $tid = create_tenant(mb_substr($old['business'], 0, 120), $old['country']);
        $uid = insert('users', ['tenant_id' => $tid, 'name' => mb_substr($old['name'], 0, 120), 'email' => $email,
            'role' => 'owner', 'created_at' => now_utc()]);
        link_account($uid, $email, password_hash((string)$_POST['password'], PASSWORD_DEFAULT), false, true);
        db()->commit();
        log_event("New business signed up: {$old['business']}", 'info', $tid, $uid);
        if (email_verification_on()) {
            $_SESSION['pending'] = ['email' => $email, 'for' => 'verify', 'failed' => !send_verify_link($uid, $email, $tid)];
            redirect('check-email.php');
        }
        login_user(row('SELECT * FROM users WHERE id = ?', [$uid]));
        redirect('onboarding/');
    }
    flash($error, 'error');
    // reopen the step the problem is on
    if (mb_strlen($old['business']) >= 2 && mb_strlen($old['name']) >= 2) $step = 2;
}

auth_start('Sign up', 'Open your workspace', BOOKIE_TRIAL_DAYS . ' days free. No card needed.', false, '', true);
?>
<form method="post" data-steps="<?= $step ?>">
  <?= csrf_field() ?>
  <ol class="mb-6 hidden grid-cols-2 gap-3 text-xs font-semibold" data-step-nav>
    <li class="flex items-center gap-2 border-b-2 pb-2"><?= icon('building', 'h-4 w-4') ?> Your business</li>
    <li class="flex items-center gap-2 border-b-2 pb-2"><?= icon('lock', 'h-4 w-4') ?> Your login</li>
  </ol>
  <div data-step="1">
    <?= field('Business name', 'business', 'text', $old['business'], 'required minlength="2" maxlength="120" autocomplete="organization" placeholder="Studio Lane"', 'building') ?>
    <?= field('Your name', 'name', 'text', $old['name'], 'required minlength="2" maxlength="120" autocomplete="name" placeholder="Ada Obi"', 'user') ?>
    <label class="mb-4 block"><span class="label">Country</span><span class="relative block"><?= icon('globe', 'pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400') ?><select class="input !py-3 pl-11" name="country"><?= options_html(array_map(fn($c) => $c[0], bookie_countries()), $old['country']) ?></select></span></label>
    <button type="button" hidden data-step-next class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Continue</button>
  </div>
  <div data-step="2">
    <?= field('Email', 'email', 'email', $old['email'], 'required autocomplete="username" placeholder="you@business.com"', 'mail') ?>
    <?= field('Password', 'password', 'password', '', 'required minlength="8" autocomplete="new-password" placeholder="8+ characters, letters and numbers"', 'lock') ?>
    <?= field('Confirm password', 'confirm', 'password', '', 'required autocomplete="new-password" placeholder="Type it again"', 'lock') ?>
    <label class="mb-4 flex items-start gap-2 text-xs text-slate-500"><input type="checkbox" class="check mt-0.5" name="agree" value="1" required>
      <span>I accept the <a class="font-semibold text-brand-700 underline" href="<?= url('terms.php') ?>" target="_blank">Terms</a> and <a class="font-semibold text-brand-700 underline" href="<?= url('privacy.php') ?>" target="_blank">Privacy Policy</a>.</span></label>
    <div class="flex gap-3">
      <button type="button" hidden data-step-back class="btn border border-slate-200 bg-white px-5 py-3 text-slate-600 hover:bg-slate-50">Back</button>
      <button class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Start free</button>
    </div>
  </div>
</form>
<p class="mt-5 text-center text-sm">Already have one? <a class="font-semibold text-brand-700 hover:underline" href="<?= url('login.php') ?>">Log in</a></p>
<?php auth_end();
