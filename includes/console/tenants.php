<?php
require __DIR__ . '/../admin.php';
require __DIR__ . '/../payouts.php';

$find = fn (int $id) => row('SELECT * FROM tenants WHERE id = ? AND deleted_at IS NULL', [$id]);

if (is_post()) {
    $t = $find((int)post('id'));
    $action = post('action');
    $reason = mb_substr(post('reason'), 0, 500);
    if (!$t) flash('That tenant no longer exists.', 'error');
    elseif ($action === 'edit') {
        $name = mb_substr(post('name'), 0, 120);
        $email = strtolower(post('email'));
        if ($name === '' || ($email !== '' && !valid_email($email))) flash('Enter a business name and a valid email address.', 'error');
        else {
            q('UPDATE tenants SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?',
              [$name, $email ?: null, mb_substr(post('phone'), 0, 40) ?: null, mb_substr(post('address'), 0, 255) ?: null, $t['id']]);
            admin_log("edited tenant $name");
            flash("$name saved.");
        }
    } elseif ($action === 'suspend' && $t['status'] === 'active') {
        if ($reason === '') flash('Write a reason before suspending.', 'error');
        else {
            q("UPDATE tenants SET status = 'suspended', suspend_reason = ? WHERE id = ?", [$reason, $t['id']]);
            admin_log("suspended tenant {$t['name']}: $reason");
            flash("{$t['name']} is suspended. " . admin_notify(tenant_emails($t), "Your Bookie account for {$t['name']} is suspended",
                "The Bookie account for {$t['name']} has been suspended. Nobody on the account can sign in and your booking page is offline until it is restored.", $reason, (int)$t['id']));
        }
    } elseif ($action === 'reactivate' && $t['status'] !== 'active') {
        q("UPDATE tenants SET status = 'active', suspend_reason = NULL WHERE id = ?", [$t['id']]);
        admin_log("reactivated tenant {$t['name']}");
        flash("{$t['name']} is active again. " . admin_notify(tenant_emails($t), "Your Bookie account for {$t['name']} is active again",
            "The Bookie account for {$t['name']} has been restored. You can sign in and take bookings again.", '', (int)$t['id']));
    } elseif ($action === 'delete') {
        if (mb_strtolower(post('confirm_name')) !== mb_strtolower(trim($t['name']))) flash('The name did not match, so nothing was deleted.', 'error');
        elseif ($reason === '') flash('Write a reason before deleting.', 'error');
        elseif (bookie_held((int)$t['id'])) flash("Bookie is holding client payments for {$t['name']}, so it cannot be deleted. Suspend it instead.", 'error');
        else {
            $to = tenant_emails($t);   // read before the users are gone
            remove_business((int)$t['id']);
            admin_log("deleted tenant {$t['name']}: $reason");
            flash("{$t['name']} was deleted. " . admin_notify($to, "Your Bookie account for {$t['name']} has been deleted",
                "The Bookie account for {$t['name']}, its users and its website have been deleted. Booking and payment records are kept as the law requires.", $reason, null));
        }
    }
    redirect('admin/tenants.php');
}

$list = rows("SELECT t.*, (SELECT email FROM users WHERE tenant_id = t.id AND role = 'owner' ORDER BY id LIMIT 1) AS owner_email,
              (SELECT COUNT(*) FROM users WHERE tenant_id = t.id) AS members FROM tenants t WHERE t.deleted_at IS NULL ORDER BY t.created_at DESC");
$suspended = count(array_filter($list, fn($t) => $t['status'] !== 'active'));
$new = count(array_filter($list, fn($t) => strtotime($t['created_at'] . ' UTC') > time() - 30 * 86400));
$state = in_array(get('state'), ['active', 'suspended'], true) ? get('state') : '';
$shown = $state ? array_filter($list, fn($t) => $t['status'] === $state) : $list;

admin_start('Tenants');
?>
<div class="mb-4"><h2 class="text-2xl font-bold">Tenants</h2><p class="text-sm text-slate-500">Every business registered on Bookie.</p></div>

<div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
  <?= admin_stat('Total tenants', count($list), 'Registered businesses', 'building')
    . admin_stat('Active', count($list) - $suspended, 'Can sign in and take bookings', 'check')
    . admin_stat('Suspended', $suspended, 'Locked out for now', 'lock')
    . admin_stat('New in 30 days', $new, 'Recent sign-ups', 'sparkles') ?>
</div>

<section class="card">
  <div class="card-head flex-wrap">
    <div class="flex flex-wrap gap-2">
      <?php foreach (['' => 'All (' . count($list) . ')', 'active' => 'Active (' . (count($list) - $suspended) . ')', 'suspended' => "Suspended ($suspended)"] as $k => $label)
          echo '<a class="btn-sm ' . ($state === $k ? 'btn-dark' : 'btn-ghost') . '" href="?state=' . $k . '">' . e($label) . '</a>'; ?></div>
    <input class="input !w-64" type="search" placeholder="Search business or email…" data-filter="#tenants" value="<?= e(get('q')) ?>" aria-label="Search tenants">
  </div>
  <div class="overflow-x-auto" id="tenants"><table class="table"><thead><tr><th>Tenant</th><th>Contact email</th><th>Users</th><th>Plan</th><th>Status</th><th>Joined</th><th class="text-right">Actions</th></tr></thead><tbody>
  <?php foreach ($shown as $t): $sub = bookie_subscription((int)$t['id']); $id = (int)$t['id']; ?>
    <tr data-row>
      <td><a class="font-bold hover:text-brand-700" href="<?= url("admin/tenant.php?id=$id") ?>"><?= e($t['name']) ?></a><span class="block font-mono text-xs text-slate-400">/<?= e($t['slug']) ?></span></td>
      <td><?= e($t['email'] ?: $t['owner_email']) ?></td>
      <td><a class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline" href="<?= url("admin/users.php?tenant=$id") ?>" title="See these users"><?= icon('users', 'h-4 w-4') . (int)$t['members'] ?></a></td>
      <td><?= e($sub['plan_name'] ?: 'No plan') ?></td>
      <td><?= status_badge($t['status']) ?></td>
      <td class="whitespace-nowrap"><?= e(gmdate('j M Y', strtotime($t['created_at']))) ?></td>
      <td><?= row_menu("menu-$id", $t['name'], [
          ['View', url("admin/tenant.php?id=$id")], ['Edit', "?edit=$id"],
          ['Change plan', url("admin/subscriptions.php?edit=$id")], ['Users', url("admin/users.php?tenant=$id")],
          $t['status'] === 'active' ? ['Suspend', "?suspend=$id"] : ['Reactivate', "?reactivate=$id"],
          ['!Delete', "?delete=$id"]]) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody></table><?php if (!$shown) echo '<p class="empty">No tenants here.</p>'; ?></div>
</section>

<?php
$hidden = fn (int $id, string $action) => csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . $action . '">';

if ($t = $find((int)get('edit'))) {
    dialog_start('Edit tenant', $t['name']);
    echo '<form method="post">' . $hidden((int)$t['id'], 'edit')
        . field('Business name', 'name', 'text', $t['name'], 'required maxlength="120" autofocus')
        . field('Contact email', 'email', 'email', (string)$t['email'], 'maxlength="190"')
        . field('Phone', 'phone', 'text', (string)$t['phone'], 'maxlength="40"')
        . field('Address', 'address', 'text', (string)$t['address'], 'maxlength="255"')
        . '<button class="btn-primary w-full">Save changes</button></form>';
    dialog_end();
}
if (($t = $find((int)get('suspend'))) && $t['status'] === 'active') {
    dialog_start('Suspend tenant', $t['name']);
    echo '<p class="mb-3 text-sm text-slate-600">Its users are signed out and its booking page goes offline. We email this to <b>' . e(implode(', ', tenant_emails($t)) ?: 'nobody: no address on file') . '</b>.</p>'
        . '<form method="post">' . $hidden((int)$t['id'], 'suspend') . reason_fields() . '<button class="btn-danger w-full">Suspend and send email</button></form>';
    dialog_end();
}
if (($t = $find((int)get('reactivate'))) && $t['status'] !== 'active') {
    dialog_start('Reactivate tenant', $t['name']);
    if ($t['suspend_reason']) echo '<p class="mb-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600"><b>Suspended because:</b> ' . e($t['suspend_reason']) . '</p>';
    echo '<p class="mb-3 text-sm text-slate-600">They can sign in again, and we email them to say so.</p>'
        . '<form method="post">' . $hidden((int)$t['id'], 'reactivate') . '<button class="btn-primary w-full">Reactivate</button></form>';
    dialog_end();
}
if ($t = $find((int)get('delete'))) {
    dialog_start('Delete tenant', $t['name']);
    echo '<p class="mb-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">This deletes the sign-ins and website of the business and cannot be undone. Booking and payment records are kept. To lock it out for a while, suspend it instead.</p>'
        . '<form method="post">' . $hidden((int)$t['id'], 'delete') . reason_fields()
        . field('Type ' . $t['name'] . ' to confirm', 'confirm_name', 'text', '', 'required autocomplete="off"')
        . '<button class="btn-danger w-full">Delete and send email</button></form>';
    dialog_end();
}
app_end();
