<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    if (!valid_email($email)) { flash('Enter a valid email address.', 'error'); redirect('forgot.php'); }
    send_reset_link($email);
    $_SESSION['pending'] = ['email' => $email, 'for' => 'reset', 'failed' => false];
    redirect('check-email.php');
}
auth_start('Forgot password', 'Reset password', 'We will email you a single-use link', false, 'lock', true);
?>
<form method="post"><?= csrf_field() . field('Email', 'email', 'email', '', 'required autofocus placeholder="you@business.com"', 'mail') ?>
  <button class="btn w-full bg-gradient-to-b from-brand-500 to-brand-700 py-3 text-white shadow-lg shadow-brand-700/20 hover:brightness-110">Send reset link</button></form>
<p class="mt-4 text-center text-sm"><a class="font-semibold text-brand-700 hover:underline" href="<?= url('login.php') ?>">Back to log in</a></p>
<?php auth_end();
