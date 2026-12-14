<?php
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/connections.php';
require __DIR__ . '/../includes/payouts.php';

if (is_post()) {
    $action = post('action');
    try {
        if ($action === 'profile') {
            if (post('name') === '') throw new RuntimeException('The business needs a name.');
            $slug = slugify(post('slug') ?: post('name'));
            if (val('SELECT 1 FROM tenants WHERE slug = ? AND id <> ?', [$slug, $tid])) throw new RuntimeException('That booking address is taken.');
            if (post('email') !== '' && !valid_email(post('email'))) throw new RuntimeException('Enter a valid support email.');
            q('UPDATE tenants SET name=?, slug=?, email=?, phone=?, address=?, description=?, buffer_minutes=?, logo_url=COALESCE(?, logo_url) WHERE id=?',
              [post('name'), $slug, post('email'), post('phone'), post('address'), post('description'), max(0, min(120, (int)post('buffer'))), save_image('logo', 8388608, null, 600, true), $tid]);
            flash('Business profile saved.');
        } elseif ($action === 'region') {
            if (!isset(bookie_countries()[post('country')], bookie_currencies()[post('currency')]) || !valid_timezone(post('timezone'))) throw new RuntimeException('Check the region settings.');
            q('UPDATE tenants SET country=?, currency=?, timezone=? WHERE id=?', [post('country'), post('currency'), post('timezone'), $tid]);
            flash('Regional settings saved.');
        } elseif ($action === 'payments') {
            $secret = post('secret');
            $hook = post('webhook_secret');
            if ($secret !== '' && !preg_match('/^sk_(sandbox|live)_[\w-]+$/', $secret)) throw new RuntimeException('A Bachs secret key starts with sk_sandbox_ or sk_live_.');
            if (strlen($hook) > 200) throw new RuntimeException('That webhook signing secret is too long.');
            // empty fields keep what is stored
            q('UPDATE tenants SET bachs_secret=COALESCE(?, bachs_secret), bachs_webhook=COALESCE(?, bachs_webhook) WHERE id=?',
              [$secret !== '' ? encrypt_secret($secret) : null, $hook !== '' ? encrypt_secret($hook) : null, $tid]);
            if (post('remove') === '1') q('UPDATE tenants SET bachs_secret=NULL, bachs_webhook=NULL WHERE id=?', [$tid]);
            if (post('checkout_shown') === '1') q('UPDATE tenants SET bookie_checkout = ? WHERE id = ?', [post('bookie_checkout') === '1' ? 1 : 0, $tid]);
            log_event('Payment keys updated', 'security', $tid);
            flash('Payment settings saved.');
        } elseif ($action === 'password') {
            if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) throw new RuntimeException('Your current password is wrong.');
            if ($p = password_problem((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''))) throw new RuntimeException($p);
            set_account_password((int)$u['account_id'], (string)$_POST['password']);
            $_SESSION['sv']++;
            session_regenerate_id(true);
            log_event('Password changed', 'security', $tid);
            flash('Password updated.');
        } elseif ($action === 'delete') {
            if (!empty($_SESSION['impersonator'])) throw new RuntimeException('Support access cannot delete a workspace.');
            if (post('confirm_name') !== $u['tenant_name'] || !password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) throw new RuntimeException('Type the business name exactly and enter your password.');
            q('DELETE FROM system_logs WHERE tenant_id=?', [$tid]);
            q('DELETE FROM email_outbox WHERE tenant_id=?', [$tid]);
            remove_business($tid);
            log_event("Workspace deleted: {$u['tenant_name']}", 'security', 0, 0);
            $_SESSION = [];
            flash('Your workspace has been deleted. Booking and payment records are kept as the law requires.');
            redirect('login.php');
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'error'); }
    redirect('owner/settings.php#' . $action);
}

$t = row('SELECT * FROM tenants WHERE id = ?', [$tid]);
$webhook = url('webhook/bachs.php?tenant=' . $t['slug']);
app_start('owner', 'Settings', 'Business profile, region, payments and security');
?>
<div class="grid gap-5 lg:grid-cols-4">
  <nav class="space-y-1 self-start text-sm lg:sticky lg:top-4">
    <?php foreach (['profile' => 'Business profile', 'region' => 'Country & currency', 'payments' => 'Payment gateway', 'connections' => 'Calendar & meetings', 'password' => 'Security & password', 'delete' => 'Danger zone'] as $k => $l) echo "<a class=\"block rounded-md px-4 py-2 hover:bg-accent/10\" href=\"#$k\">" . e($l) . '</a>'; ?>
  </nav>
  <div class="space-y-5 lg:col-span-3">
    <form method="post" enctype="multipart/form-data" id="profile" class="card grid gap-x-4 p-5 sm:grid-cols-2"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <h3 class="card-title mb-4 sm:col-span-2">Business profile</h3>
      <?= field('Business name', 'name', 'text', $t['name'], 'required') . field('Booking address (slug)', 'slug', 'text', $t['slug']) . field('Support email', 'email', 'email', (string)$t['email']) . field('Phone', 'phone', 'text', (string)$t['phone']) . field('Address', 'address', 'text', (string)$t['address']) . field('Buffer between bookings (minutes)', 'buffer', 'number', (string)$t['buffer_minutes'], 'min="0" max="120" step="5"') ?>
      <label class="mb-4 sm:col-span-2"><span class="label">Description</span><textarea class="input" name="description" rows="3"><?= e($t['description']) ?></textarea></label>
      <label class="mb-4 sm:col-span-2"><span class="label">Logo</span><input class="input" type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
      <div><button class="btn-primary">Save profile</button></div>
    </form>
    <form method="post" id="region" class="card p-5"><?= csrf_field() ?><input type="hidden" name="action" value="region"><h3 class="card-title mb-4">Country &amp; currency</h3>
      <label class="mb-4 block"><span class="label">Business country</span><select class="input" name="country"><?= options_html(array_map(fn($c) => $c[0], bookie_countries()), $t['country']) ?></select></label>
      <label class="mb-4 block"><span class="label">Currency</span><select class="input" name="currency"><?= options_html(array_combine(array_keys(bookie_currencies()), array_keys(bookie_currencies())), $t['currency']) ?></select></label>
      <p class="-mt-2 mb-4 text-xs text-slate-500">Display example: <b><?= money(1500, $t['currency']) ?></b>. Bachs collects USD, NGN and several African currencies. Existing prices are not converted.</p>
      <label class="mb-4 block"><span class="label">Business timezone</span><select class="input" name="timezone"><?= options_html(array_combine(timezone_identifiers_list(), timezone_identifiers_list()), $t['timezone']) ?></select></label>
      <button class="btn-primary">Save regional settings</button>
    </form>
    <form method="post" id="payments" class="card p-5" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="payments"><h3 class="card-title">Bachs payments</h3>
      <p class="mb-4 text-xs text-slate-500">Accept payments during booking with your own <a class="font-semibold text-accent underline" href="https://bachs.io" target="_blank" rel="noopener">Bachs</a> account. Currency: <b><?= e($t['currency']) ?></b><?= $t['bachs_secret'] ? ' · <span class="badge-green">connected</span>' : '' ?></p>
      <?php if (!bachs_supports($t['currency'])): ?><p class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Bachs cannot collect <?= e($t['currency']) ?>, so clients will pay at the appointment.</p><?php endif ?>
      <?php if (bookie_checkout_open() && bachs_supports($t['currency'])): ?>
        <div class="mb-4 rounded-lg border border-slate-200 p-3 text-sm"><input type="hidden" name="checkout_shown" value="1">
          <label class="flex items-start gap-2"><input type="checkbox" class="check mt-0.5" name="bookie_checkout" value="1"<?= $t['bookie_checkout'] ? ' checked' : '' ?>>
            <span><b>Use Bookie's checkout</b><span class="block text-xs text-slate-500">No Bachs account needed. Clients pay Bookie, and Bookie holds the money until it pays you out. Your own key below is used instead if you add one.</span></span></label></div>
      <?php endif; if ($held = bookie_held($tid)): ?>
        <p class="mb-4 rounded-lg bg-slate-50 p-3 text-sm">Bookie is holding <b><?= e(implode(' · ', array_map(fn($c, $v) => money((float)$v, $c), array_keys($held), $held))) ?></b> of your clients' payments. <a class="font-semibold text-accent underline" href="<?= url('owner/payouts.php') ?>">Withdraw it</a></p>
      <?php endif ?>
      <label class="mb-4 block"><span class="label">Secret key</span><span class="flex gap-2"><input class="input" type="password" id="sk" name="secret" autocomplete="new-password" placeholder="<?= $t['bachs_secret'] ? 'Saved. Leave empty to keep it' : 'sk_sandbox_…' ?>"><button type="button" class="btn-ghost" data-reveal="#sk">Show</button></span></label>
      <label class="mb-1 block"><span class="label">Webhook signing secret</span><input class="input" type="password" name="webhook_secret" autocomplete="new-password" placeholder="<?= $t['bachs_webhook'] ? 'Saved. Leave empty to keep it' : 'From your Bachs webhook endpoint' ?>"></label>
      <p class="mb-4 text-xs text-slate-500">Both are stored encrypted and used only on the server.</p>
      <?php if ($t['bachs_secret']): ?><label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="remove" value="1"> Disconnect Bachs</label><?php endif ?>
      <button class="btn-primary">Save payment keys</button>
      <p class="label mt-5">Webhook URL (add it in Bachs, event collection.succeeded)</p><div class="flex gap-2"><input class="input !text-xs" readonly id="hook" value="<?= e($webhook) ?>"><button type="button" class="btn-ghost" data-copy="#hook">Copy</button></div>
    </form>
    <div id="connections"><?= connections_card((int)$u['id']) ?></div>
    <form method="post" id="password" class="card p-5"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h3 class="card-title mb-4">Security &amp; password</h3>
      <?= field('Current password', 'current', 'password', '', 'required autocomplete="current-password"') . field('New password', 'password', 'password', '', 'required minlength="8" autocomplete="new-password"') . field('Confirm new password', 'confirm', 'password', '', 'required autocomplete="new-password"') ?>
      <button class="btn-dark">Update password</button>
    </form>
    <form method="post" id="delete" class="card border-rose-200 p-5" data-confirm="Permanently delete this workspace and every booking in it?"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <h3 class="card-title text-rose-600">Danger zone</h3><p class="mb-4 text-sm text-slate-500">Deletes the workspace, staff, services and appointment history. This cannot be undone.</p>
      <?= field('Type "' . $u['tenant_name'] . '" to confirm', 'confirm_name', 'text', '', 'required autocomplete="off"') . field('Your password', 'current', 'password', '', 'required') ?>
      <button class="btn-danger">Delete workspace</button>
    </form>
  </div>
</div>
<?php app_end();
