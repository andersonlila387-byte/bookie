<?php
/* The platform's own Bachs keys: plan payments, and client payments for businesses using Bookie's checkout. */
require __DIR__ . '/../admin.php';
require __DIR__ . '/../bachs.php';
$s = bachs_platform();

if (is_post()) {
    $action = post('action');
    // these keys decide where money goes, so changing them needs the password again
    if (in_array($action, ['save', 'disconnect'], true)
        && (!rate_limit('payapi:' . $admin['id'], 8, 900) || !password_verify((string)($_POST['password'] ?? ''), $admin['password_hash']))) {
        flash('Enter your admin password correctly to change the payment keys.', 'error');
    } elseif ($action === 'save') {
        $secret = post('secret') !== '' ? post('secret') : $s['secret'];
        $hook = post('webhook') !== '' ? post('webhook') : $s['webhook'];
        if (!preg_match('/^sk_(sandbox|live)_[\w-]+$/', $secret)) flash('A Bachs secret key starts with sk_sandbox_ or sk_live_.', 'error');
        elseif (strlen($hook) > 200) flash('That webhook signing secret is too long.', 'error');
        else {
            $open = post('checkout') === '1';
            q("REPLACE INTO platform_settings (name, value, updated_at) VALUES ('bachs', ?, ?)",
              [json_encode(['secret' => encrypt_secret($secret), 'webhook' => encrypt_secret($hook), 'checkout' => $open]), now_utc()]);
            admin_log('payment API saved, checkout for businesses ' . ($open ? 'on' : 'off'));
            flash('Saved. Use Test connection to check the key.');
        }
    } elseif ($action === 'disconnect') {
        q("DELETE FROM platform_settings WHERE name = 'bachs'");
        admin_log('payment API disconnected');
        flash('Disconnected.');
    } elseif ($action === 'test') {
        if ($s['secret'] === '') flash('Save a secret key first.', 'error');
        else {
            // asks for a checkout that does not exist: a good key is answered "not found", a bad one "unauthorised"
            $code = http_json('GET', bachs_base($s['secret']) . '/v1/checkout-sessions/connection-test', ["Authorization: Bearer {$s['secret']}"])['code'];
            if (in_array($code, [200, 404], true)) flash('Connected. Bachs accepted the key.');
            elseif (in_array($code, [401, 403], true)) flash('Bachs rejected the key. Check it and save again.', 'error');
            else flash("Could not confirm the key (Bachs answered $code).", 'error');
        }
    }
    redirect('admin/payment_api.php');
}

$mode = $s['secret'] === '' ? ['Not connected', 'badge-gray'] : (str_starts_with($s['secret'], 'sk_live_') ? ['Live', 'badge-green'] : ['Sandbox (test money)', 'badge-amber']);
$using = (int)val('SELECT COUNT(*) FROM tenants WHERE bookie_checkout = 1');
$hook = url('webhook/bachs.php');

admin_start('Payment API');
?>
<div class="mb-4"><h2 class="flex items-center gap-3 text-2xl font-bold">Payment API <span class="<?= $mode[1] ?>"><?= e($mode[0]) ?></span></h2>
  <p class="text-sm text-slate-500">Connect your Bachs account to power Bookie's checkout.</p></div>

<div class="grid gap-4 lg:grid-cols-3">
  <form method="post" class="card p-5 lg:col-span-2" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <h3 class="card-title mb-3">Bachs keys</h3>
    <label class="mb-4 block"><span class="label">Secret key</span><input class="input" type="password" name="secret" autocomplete="new-password" placeholder="<?= $s['secret'] !== '' ? 'Saved. Leave empty to keep it' : 'sk_sandbox_… or sk_live_…' ?>"></label>
    <label class="mb-4 block"><span class="label">Webhook signing secret</span><input class="input" type="password" name="webhook" autocomplete="new-password" placeholder="<?= $s['webhook'] !== '' ? 'Saved. Leave empty to keep it' : 'From your Bachs webhook endpoint' ?>"></label>
    <label class="mb-4 flex items-start gap-2 rounded-lg border border-slate-200 p-3 text-sm"><input type="checkbox" class="check mt-0.5" name="checkout" value="1"<?= $s['checkout'] ? ' checked' : '' ?>>
      <span><b>Let businesses use Bookie's checkout</b><span class="block text-xs text-slate-500">Their clients' payments come to your Bachs account and you owe them the money. They request it under Payouts.</span></span></label>
    <label class="mb-4 block"><span class="label">Your admin password</span><input class="input" type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn-primary">Save</button>
  </form>

  <div class="space-y-4">
    <div class="card p-5"><h3 class="card-title mb-2">Webhook address</h3>
      <p class="mb-3 text-xs text-slate-500">Add this in Bachs for the event collection.succeeded. It only works once the site is online.</p>
      <div class="flex gap-2"><input class="input !text-xs" readonly id="hook" value="<?= e($hook) ?>"><button type="button" class="btn-ghost btn-sm" data-copy="#hook">Copy</button></div></div>
    <div class="card p-5"><h3 class="card-title mb-2">Connection</h3>
      <p class="mb-3 text-xs text-slate-500"><?= $using ?> business<?= $using === 1 ? '' : 'es' ?> chose Bookie's checkout.<?= $s['source'] === 'config' && $s['secret'] !== '' ? ' The key in use comes from config.php.' : '' ?></p>
      <form method="post"><?= csrf_field() ?><button class="btn-ghost w-full" name="action" value="test">Test connection</button></form>
      <?php if ($s['source'] === 'admin'): ?><form method="post" class="mt-3 border-t border-slate-100 pt-3" data-confirm="Disconnect? Bookie's checkout stops, and payments still waiting cannot be confirmed.">
        <?= csrf_field() ?><input class="input mb-2" type="password" name="password" required placeholder="Your admin password" aria-label="Your admin password" autocomplete="current-password">
        <button class="btn-danger w-full" name="action" value="disconnect">Disconnect</button></form><?php endif ?></div>
  </div>
</div>
<?php app_end();
