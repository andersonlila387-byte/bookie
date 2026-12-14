<?php
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../layout.php';
require __DIR__ . '/../totp.php';
if (current_admin()) redirect('admin/');

// First run only: create the single master account, from this computer.
$initialise = !val('SELECT 1 FROM super_admins');
if ($initialise && !is_local_visit()) { http_response_code(403); exit('Platform initialization is only allowed from the server itself (http://localhost).'); }

function admin_session(array $a): void
{
    session_regenerate_id(true);
    $_SESSION = ['super_admin_id' => (int)$a['id'], 'role' => 'super_admin', 'asv' => (int)$a['session_version'], 'last_seen' => time()];
}

if (is_post()) {
    csrf_check();
    // second step: the password was right, now the code from the phone
    if (post('action') === 'code') {
        $wait = $_SESSION['two_step'] ?? null;
        $a = $wait && time() - $wait['at'] < 300 ? row('SELECT * FROM super_admins WHERE id = ?', [$wait['id']]) : null;
        if (!$a) { unset($_SESSION['two_step']); flash('That took too long. Sign in again.', 'error'); redirect('admin/login.php'); }
        if (!rate_limit('admin2:' . $a['id'], 6, 900)) { flash('Too many attempts. Wait 15 minutes.', 'error'); redirect('admin/login.php'); }
        if (totp_ok(decrypt_secret($a['totp_secret']), post('code'))) {
            admin_session($a);
            log_event('Admin signed in', 'security', 0, 0);
            redirect('admin/');
        }
        log_event("Wrong admin sign-in code for {$a['email']}", 'security', 0, 0);
        flash('That code is not right.', 'error');
        redirect('admin/login.php');
    }
    $email = strtolower(post('email'));
    $pw = (string)($_POST['password'] ?? '');
    if ($initialise) {
        $problem = mb_strlen(post('name')) < 2 || !valid_email($email) ? 'Enter your name and a valid email.' : password_problem($pw, (string)($_POST['confirm'] ?? ''));
        if ($problem) { flash($problem, 'error'); redirect('admin/login.php'); }
        $id = insert('super_admins', ['name' => post('name'), 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now_utc()]);
        log_event('Platform initialised', 'security', 0, 0);
        admin_session(['id' => $id, 'session_version' => 1]);
        redirect('admin/');
    }
    if (!rate_limit('admin:' . client_ip(), 6, 900)) { flash('Too many attempts. Wait 15 minutes.', 'error'); redirect('admin/login.php'); }
    $a = row('SELECT * FROM super_admins WHERE email = ?', [$email]);
    if ($a && password_verify($pw, $a['password_hash'])) {
        if ($a['totp_secret']) { $_SESSION['two_step'] = ['id' => (int)$a['id'], 'at' => time()]; redirect('admin/login.php'); }
        unset($_SESSION['two_step']);
        admin_session($a);
        log_event('Admin signed in', 'security', 0, 0);
        redirect('admin/');
    }
    log_event("Failed admin sign-in for $email", 'security', 0, 0);
    flash('Access denied.', 'error');
    redirect('admin/login.php');
}

$points = [
    ['chart', 'Revenue and subscriptions'],
    ['building', 'Businesses and users'],
    ['file', 'Logs of every action'],
];
$button = 'btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110';

header('X-Frame-Options: DENY');
html_head(($initialise ? 'Set up admin' : 'Admin sign in') . ' · Bookie', 'min-h-screen bg-white font-sans text-slate-800');
?>
<main class="auth-screen grid lg:grid-cols-2">
  <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 p-10 text-white lg:flex lg:flex-col xl:p-14">
    <svg class="pointer-events-none absolute inset-0 h-full w-full text-white/10" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M60 0v230l70 70v200l-70 70v230M540 0v230l-70 70v200l70 70v230M180 0v130l60 60M420 0v130l-60 60M180 800V670l60-60M420 800V670l-60-60"/></svg>
    <div class="relative flex items-center gap-2.5"><?= bookie_logo(true, 'h-10 w-10') ?></div>
    <div class="relative my-auto max-w-md">
      <h2 class="text-4xl font-bold leading-tight">Run Bookie from one place.</h2>
      <p class="mt-4 text-brand-100">The back office for your booking platform.</p>
      <ul class="mt-8 space-y-4">
        <?php foreach ($points as [$ic, $title]): ?>
          <li class="flex items-center gap-4"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10"><?= icon($ic, 'h-5 w-5') ?></span>
            <b class="text-sm"><?= e($title) ?></b></li>
        <?php endforeach ?>
      </ul>
    </div>
    <p class="relative text-xs text-brand-200">Private area. For the Bookie team only.</p>
  </aside>

  <section class="flex flex-col overflow-y-auto px-5 py-4 sm:px-10">
    <div class="m-auto w-full max-w-sm">
      <div class="mb-8 flex items-center gap-2.5 lg:hidden"><?= bookie_logo(false, 'h-10 w-10') ?></div>
      <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700"><?= icon('shield', 'h-3.5 w-3.5') ?> Platform admin</span>
      <h1 class="mt-4 text-2xl font-bold text-slate-900"><?= $initialise ? 'Set up your admin account' : 'Welcome back' ?></h1>
      <p class="mb-7 mt-1 text-sm text-slate-500"><?= $initialise ? 'You do this once. It is the master account for the whole platform, so choose a password you use nowhere else.' : 'Sign in to manage your platform.' ?></p>
      <?= flash_html() ?>
      <?php if (!$initialise && isset($_SESSION['two_step']) && time() - $_SESSION['two_step']['at'] < 300): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="code">
        <?= field('6-digit code from your authenticator app', 'code', 'text', '', 'required autofocus inputmode="numeric" autocomplete="one-time-code" maxlength="7"', 'lock') ?>
        <button class="<?= $button ?>">Verify</button>
      </form>
      <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <?php if ($initialise) echo field('Full name', 'name', 'text', '', 'required autocomplete="name" placeholder="Your name"', 'user'); ?>
        <?= field('Email', 'email', 'email', '', 'required autofocus autocomplete="username" placeholder="you@yourdomain.com"', 'mail') ?>
        <?= field('Password', 'password', 'password', '', 'required ' . ($initialise ? 'minlength="8" autocomplete="new-password" placeholder="8+ characters, letters and numbers"' : 'autocomplete="current-password" placeholder="Your password"'), 'lock') ?>
        <?php if ($initialise) echo field('Confirm password', 'confirm', 'password', '', 'required autocomplete="new-password" placeholder="Type it again"', 'lock'); ?>
        <button class="<?= $button ?>"><?= $initialise ? 'Create admin account' : 'Sign in' ?></button>
      </form>
      <?php endif ?>
      <p class="mt-5 text-center text-xs text-slate-400">After 6 attempts, sign-in pauses for 15 minutes.</p>
      <p class="mt-4 border-t border-slate-100 pt-4 text-center text-sm text-slate-500">Run a business on Bookie? <a class="font-semibold text-brand-700 hover:underline" href="<?= url('login.php') ?>">Sign in here</a></p>
    </div>
  </section>
</main>
</body></html>
