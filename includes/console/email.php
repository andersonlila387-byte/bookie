<?php
require __DIR__ . '/../admin.php';
require_once __DIR__ . '/../mailer.php';
$s = smtp_settings();

if (is_post()) {
    $action = post('action');
    if ($action === 'save') {
        $host = strtolower(post('host'));
        $port = (int)post('port');
        $secure = in_array(post('secure'), ['tls', 'ssl', ''], true) ? post('secure') : 'tls';
        $user = post('user');
        $from = strtolower(post('from'));
        $pass = (string)($_POST['pass'] ?? '');
        // never hand a saved password to a different server or login
        $keep = $pass === '' && $host === $s['host'] && $user === $s['user'];
        if (!preg_match('/^[a-z0-9.\-]+$/', $host)) flash('Enter the server name, for example smtp.hostinger.com.', 'error');
        elseif ($port < 1 || $port > 65535) flash('Enter a port number, usually 465 or 587.', 'error');
        elseif (!valid_email($from)) flash('Enter the email address messages are sent from.', 'error');
        elseif ($user !== '' && $pass === '' && !$keep) flash('Enter the password for this login.', 'error');
        else {
            $data = ['host' => $host, 'port' => $port, 'secure' => $secure, 'user' => $user, 'from' => $from,
                'from_name' => mb_substr(post('from_name') ?: 'Bookie', 0, 80), 'pass' => encrypt_secret($keep ? $s['pass'] : $pass)];
            q("REPLACE INTO platform_settings (name, value, updated_at) VALUES ('smtp', ?, ?)", [json_encode($data), now_utc()]);
            admin_log('email settings changed');
            flash('Saved. Send a test email to confirm it works.');
        }
    } elseif ($action === 'test') {
        $to = strtolower(post('to'));
        if (!valid_email($to)) flash('Enter a valid address to send the test to.', 'error');
        elseif (!mail_configured()) flash('Save your mail server first.', 'error');
        elseif (!rate_limit('mailtest:' . $admin['id'], 10, 900)) flash('Too many tests. Wait a few minutes.', 'error');
        elseif (send_mail($to, 'Bookie test email', mail_template('It works', '<p>Your Bookie platform can now send email.</p>'))) flash("Test email sent to $to.");
        else flash('Not sent: ' . val('SELECT error FROM email_outbox ORDER BY id DESC LIMIT 1'), 'error');
    } elseif ($action === 'verification') {
        $on = post('verify') === '1';
        q("REPLACE INTO platform_settings (name, value, updated_at) VALUES ('verify_email', ?, ?)", [$on ? '1' : '0', now_utc()]);
        admin_log('email verification turned ' . ($on ? 'on' : 'off'));
        flash('Email verification is now ' . ($on ? 'on.' : 'off.'));
    } elseif ($action === 'remove') {
        q("DELETE FROM platform_settings WHERE name = 'smtp'");
        admin_log('email settings removed');
        flash('Email settings removed.');
    }
    redirect('admin/email.php');
}

$on = mail_configured();
admin_start('Email (SMTP)');
?>
<div class="max-w-2xl space-y-5">
  <div><h2 class="text-2xl font-bold">Email (SMTP)</h2><p class="text-sm text-slate-500">The mail server Bookie sends through.</p></div>
  <p class="rounded-md border px-4 py-3 text-sm <?= $on ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' ?>">
    <?= $on ? 'Email is on, sending through ' . e($s['host']) . ($s['source'] === 'config' ? ' (set in config.php).' : '.') : 'Email is off. Verification, password reset and booking emails are only recorded in System Logs.' ?></p>
  <?php $verify = email_verification_on(); ?>
  <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="verification">
    <h3 class="card-title mb-1 flex items-center gap-2">Email verification <span class="<?= $verify ? 'badge-green' : 'badge-gray' ?>"><?= $verify ? 'On' : 'Off' ?></span></h3>
    <p class="mb-4 text-xs text-slate-500"><?= $verify ? 'New businesses must click the emailed link before they can sign in.' : 'New businesses go straight in after signing up. Nobody checks that the email is theirs.' ?></p>
    <?php if ($verify && !$on) echo '<p class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Email is off, so verification links cannot be delivered. On a live site new sign-ups would be stuck.</p>'; ?>
    <button class="<?= $verify ? 'btn-ghost' : 'btn-primary' ?>" name="verify" value="<?= $verify ? '0' : '1' ?>"><?= $verify ? 'Turn verification off' : 'Turn verification on' ?></button>
  </form>
  <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="save"><h3 class="card-title mb-1">Mail server</h3>
    <p class="mb-4 text-xs text-slate-500">Use the SMTP details from your email provider. For a Hostinger mailbox: smtp.hostinger.com, port 465, SSL, and the full email address as the username.</p>
    <div class="grid gap-x-4 sm:grid-cols-2">
      <?= field('Server (host)', 'host', 'text', $s['host'], 'required placeholder="smtp.hostinger.com"') . field('Port', 'port', 'number', (string)$s['port'], 'required min="1" max="65535"') ?>
      <label class="mb-4 block"><span class="label">Security</span><select class="input" name="secure"><?= options_html(['ssl' => 'SSL (port 465)', 'tls' => 'STARTTLS (port 587)', '' => 'None (local testing only)'], (string)$s['secure']) ?></select></label>
      <?= field('Username', 'user', 'text', $s['user'], 'autocomplete="off" placeholder="hello@yourdomain.com"') ?>
      <?= field('Password', 'pass', 'password', '', 'autocomplete="new-password" placeholder="' . ($s['pass'] !== '' ? 'Saved. Leave empty to keep it' : '') . '"') ?>
      <?= field('From email', 'from', 'email', $on ? $s['from'] : '', 'required placeholder="hello@yourdomain.com"') . field('From name', 'from_name', 'text', $s['from_name'], 'maxlength="80"') ?>
    </div>
    <button class="btn-primary">Save settings</button>
  </form>
  <form method="post" class="card p-6"><?= csrf_field() ?><input type="hidden" name="action" value="test"><h3 class="card-title mb-4">Send a test email</h3>
    <?= field('Send to', 'to', 'email', $admin['email'], 'required') ?><button class="btn-dark">Send test</button></form>
  <?php if ($s['source'] === 'admin'): ?><form method="post" data-confirm="Remove the saved email settings?"><?= csrf_field() ?><button name="action" value="remove" class="btn-ghost text-rose-600">Remove settings</button></form><?php endif ?>
</div>
<?php app_end();
