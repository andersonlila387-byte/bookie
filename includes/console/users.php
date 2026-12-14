<?php
require __DIR__ . '/../admin.php';

$find = fn (int $id) => row('SELECT u.*, a.password_hash, t.name AS business, t.email AS business_email, t.status AS tenant_status FROM users u JOIN tenants t ON t.id = u.tenant_id LEFT JOIN accounts a ON a.id = u.account_id WHERE u.id = ?', [$id]);
$owners = fn (int $tenantId) => (int)val("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND role = 'owner' AND is_active = 1", [$tenantId]);
$soleOwner = fn (array $u) => $u['role'] === 'owner' && (int)val("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND role = 'owner' AND id <> ?", [$u['tenant_id'], $u['id']]) === 0;
/* The person and their business are both told. */
$recipients = fn (array $u) => array_values(array_unique([...tenant_emails(['id' => $u['tenant_id'], 'email' => $u['business_email']]), strtolower($u['email'])]));
$only = (int)get('tenant');
$back = 'admin/users.php' . ($only ? "?tenant=$only" : '');

if (is_post()) {
    $user = $find((int)post('id'));
    $action = post('action');
    $reason = mb_substr(post('reason'), 0, 500);
    if (!$user) flash('That user no longer exists.', 'error');
    elseif ($action === 'edit') {
        $name = mb_substr(post('name'), 0, 120);
        $email = strtolower(post('email'));
        $role = post('role') === 'owner' ? 'owner' : 'staff';
        if ($name === '' || !valid_email($email)) flash('Enter a name and a valid email address.', 'error');
        elseif ($email !== strtolower($user['email']) && (account_by_email($email) || val('SELECT 1 FROM users WHERE tenant_id = ? AND email = ?', [$user['tenant_id'], $email]))) flash('Another account already uses that email.', 'error');
        elseif ($user['role'] === 'owner' && $role === 'staff' && $owners((int)$user['tenant_id']) < 2) flash('A business must keep at least one owner.', 'error');
        else {
            // changing how or as what they sign in ends their current session
            $changed = $email !== strtolower($user['email']) || $role !== $user['role'] ? 1 : 0;
            q('UPDATE users SET name = ?, email = ?, role = ?, session_version = session_version + ? WHERE id = ?', [$name, $email, $role, $changed, $user['id']]);
            // a new email is a new sign-in name, everywhere this person works
            if ($email !== strtolower($user['email']) && $user['account_id']) {
                q('UPDATE accounts SET email = ? WHERE id = ?', [$email, $user['account_id']]);
                q('UPDATE users SET email = ?, session_version = session_version + 1 WHERE account_id = ? AND id <> ?', [$email, $user['account_id'], $user['id']]);
            }
            admin_log("edited user $email" . ($changed ? " (was {$user['email']}, {$user['role']})" : ''));
            flash("$name saved.");
        }
    } elseif ($action === 'reset') {
        send_link($user['email'], 'Reset your Bookie password', 'Bookie support started a password reset for your account. The link lasts one hour.', 'Reset password',
            url('reset.php?token=' . make_token((int)$user['id'], 'reset', 1)), (int)$user['tenant_id']);
        admin_log("password reset sent to {$user['email']}");
        flash(mail_configured() ? 'Password reset link sent.' : 'Email is not set up, so the reset link was not sent.', mail_configured() ? 'success' : 'error');
    } elseif ($action === 'suspend' && !$user['suspend_reason']) {
        if ($reason === '') flash('Write a reason before suspending.', 'error');
        else {
            q('UPDATE users SET is_active = 0, suspend_reason = ?, session_version = session_version + 1 WHERE id = ?', [$reason, $user['id']]);
            admin_log("suspended user {$user['email']}: $reason");
            flash("{$user['name']} is suspended. " . admin_notify($recipients($user), "Bookie account suspended: {$user['name']}",
                "The Bookie sign-in for {$user['name']} ({$user['email']}) at {$user['business']} has been suspended.", $reason, (int)$user['tenant_id']));
        }
    } elseif ($action === 'reactivate' && !$user['is_active']) {
        q('UPDATE users SET is_active = 1, suspend_reason = NULL, session_version = session_version + 1 WHERE id = ?', [$user['id']]);
        admin_log("reactivated user {$user['email']}");
        flash("{$user['name']} is active again. " . admin_notify($recipients($user), "Bookie account restored: {$user['name']}",
            "The Bookie sign-in for {$user['name']} ({$user['email']}) at {$user['business']} is active again.", '', (int)$user['tenant_id']));
    } elseif ($action === 'delete') {
        if ($soleOwner($user)) flash('This is the only owner. Delete the tenant instead.', 'error');
        elseif ($reason === '') flash('Write a reason before deleting.', 'error');
        else {
            $to = $recipients($user);   // read before the account is gone
            q('DELETE FROM users WHERE id = ?', [$user['id']]);
            drop_orphan_accounts();
            admin_log("deleted user {$user['email']}: $reason");
            flash("{$user['name']} was deleted. " . admin_notify($to, "Bookie account deleted: {$user['name']}",
                "The Bookie sign-in for {$user['name']} ({$user['email']}) at {$user['business']} has been permanently deleted.", $reason, (int)$user['tenant_id']));
        }
    } elseif ($action === 'login_as') {
        if (!$user['is_active'] || $user['tenant_status'] !== 'active' || !$user['password_hash']) flash('That account cannot sign in right now.', 'error');
        else {
            admin_log("signed in as {$user['email']}");
            $admins = [(int)$admin['id'], (int)$admin['session_version']];
            login_user($user);
            $_SESSION['impersonator'] = $admins;
            redirect(home_path($user['role']));
        }
    }
    redirect($back);
}

$list = rows('SELECT u.*, a.password_hash, t.name AS business, t.status AS tenant_status FROM users u JOIN tenants t ON t.id = u.tenant_id LEFT JOIN accounts a ON a.id = u.account_id'
    . ($only ? ' WHERE u.tenant_id = ?' : '') . ' ORDER BY u.created_at DESC LIMIT 1000', $only ? [$only] : []);
$stateOf = fn (array $u) => $u['suspend_reason'] ? 'suspended' : (!$u['is_active'] ? 'disabled' : ($u['tenant_status'] !== 'active' ? 'tenant suspended' : (!$u['password_hash'] ? 'invited' : 'active')));
$badge = ['suspended' => 'badge-red', 'disabled' => 'badge-gray', 'tenant suspended' => 'badge-red', 'invited' => 'badge-amber', 'active' => 'badge-green'];
$groups = ['' => ['All', fn($u) => true], 'owner' => ['Owners', fn($u) => $u['role'] === 'owner'], 'staff' => ['Staff', fn($u) => $u['role'] === 'staff'],
           'blocked' => ['Suspended', fn($u) => !$u['is_active'] || $u['tenant_status'] !== 'active']];
$group = isset($groups[get('show')]) ? get('show') : '';
$n = array_map(fn($g) => count(array_filter($list, $g[1])), $groups);
$shown = array_filter($list, $groups[$group][1]);
$link = fn (array $q) => '?' . http_build_query(array_filter(['tenant' => $only ?: null, 'show' => $group]) + $q);
$company = $only ? val('SELECT name FROM tenants WHERE id = ?', [$only]) : '';

admin_start('Users');
?>
<div class="mb-4"><h2 class="text-2xl font-bold">Users</h2><p class="text-sm text-slate-500">Everyone who can sign in, their role and their company.</p></div>

<div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
  <?= admin_stat('Total users', $n[''], $company ? "At $company" : 'Across all tenants', 'users')
    . admin_stat('Owners', $n['owner'], 'Run a workspace', 'shield')
    . admin_stat('Staff', $n['staff'], 'Work in one', 'user')
    . admin_stat('Suspended', $n['blocked'], 'Cannot sign in', 'lock') ?>
</div>

<section class="card">
  <div class="card-head flex-wrap">
    <div class="flex flex-wrap items-center gap-2">
      <?php foreach ($groups as $k => [$label]) echo '<a class="btn-sm ' . ($group === $k ? 'btn-dark' : 'btn-ghost') . '" href="?' . e(http_build_query(array_filter(['tenant' => $only ?: null, 'show' => $k]))) . '">' . $label . ' (' . $n[$k] . ')</a>';
      if ($company) echo '<a class="badge-blue !normal-case" href="?" title="Show everyone">' . e($company) . ' ×</a>'; ?></div>
    <input class="input !w-64" type="search" placeholder="Search name, email or company…" data-filter="#users" aria-label="Search users">
  </div>
  <div class="overflow-x-auto" id="users"><table class="table"><thead><tr><th>User</th><th>Role</th><th>Company</th><th>Status</th><th>Joined</th><th class="text-right">Actions</th></tr></thead><tbody>
  <?php foreach ($shown as $u): $id = (int)$u['id']; $st = $stateOf($u); ?>
    <tr data-row>
      <td><b><?= e($u['name']) ?></b><span class="block text-xs text-slate-500"><?= e($u['email']) ?></span></td>
      <td><?= e(ucfirst($u['role'])) ?></td>
      <td><a class="font-medium hover:text-brand-700" href="<?= url('admin/tenant.php?id=' . $u['tenant_id']) ?>"><?= e($u['business']) ?></a></td>
      <td><span class="<?= $badge[$st] ?>"><?= e($st) ?></span></td>
      <td class="whitespace-nowrap"><?= e(gmdate('j M Y', strtotime($u['created_at']))) ?></td>
      <td><?= row_menu("menu-$id", $u['name'], [
          ['View', $link(['view' => $id])], ['Edit', $link(['edit' => $id])],
          '<form method="post">' . csrf_field() . "<input type=\"hidden\" name=\"id\" value=\"$id\">"
            . '<button class="menu-item" name="action" value="reset" data-confirm="Send a password reset link to ' . e($u['email']) . '?">Reset password</button>'
            . '<button class="menu-item" name="action" value="login_as">Login as</button></form>',
          $u['is_active'] ? ['Suspend', $link(['suspend' => $id])] : ['Reactivate', $link(['reactivate' => $id])],
          ['!Delete', $link(['delete' => $id])]]) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody></table><?php if (!$shown) echo '<p class="empty">No users here.</p>'; ?></div>
</section>

<?php
$hidden = fn (int $id, string $action) => csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . $action . '">';

if ($u = $find((int)get('view'))) {
    dialog_start($u['name'], $u['email']);
    echo '<dl class="divide-y divide-slate-100 text-sm">';
    foreach (['Company' => $u['business'], 'Role' => ucfirst($u['role']), 'Status' => ucfirst($stateOf($u)), 'Phone' => $u['phone'], 'Position' => $u['position'],
              'Email confirmed' => $u['email_verified_at'] ? gmdate('j M Y', strtotime($u['email_verified_at'])) : 'No', 'Joined' => gmdate('j M Y', strtotime($u['created_at'])),
              'Suspended because' => $u['suspend_reason'] ?: null] as $label => $value)
        if ($label !== 'Suspended because' || $value) echo '<div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">' . e($label) . '</dt><dd class="min-w-0 break-words text-right font-medium">' . e($value ?: 'Not given') . '</dd></div>';
    echo '</dl>';
    dialog_end();
}
if ($u = $find((int)get('edit'))) {
    dialog_start('Edit user', $u['business']);
    echo '<form method="post">' . $hidden((int)$u['id'], 'edit')
        . field('Name', 'name', 'text', $u['name'], 'required maxlength="120" autofocus')
        . field('Sign-in email', 'email', 'email', $u['email'], 'required maxlength="190"')
        . '<label class="mb-4 block"><span class="label">Role</span><select class="input" name="role">' . options_html(['owner' => 'Owner', 'staff' => 'Staff'], $u['role']) . '</select></label>'
        . '<button class="btn-primary w-full">Save changes</button></form>';
    dialog_end();
}
if (($u = $find((int)get('suspend'))) && $u['is_active']) {
    dialog_start('Suspend user', $u['name'] . ' · ' . $u['business']);
    echo '<p class="mb-3 text-sm text-slate-600">They are signed out and cannot sign in. We email this to <b>' . e(implode(', ', $recipients($u))) . '</b>.</p>';
    if ($soleOwner($u)) echo '<p class="mb-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-700">This is the only owner, so nobody will be able to manage the business.</p>';
    echo '<form method="post">' . $hidden((int)$u['id'], 'suspend') . reason_fields() . '<button class="btn-danger w-full">Suspend and send email</button></form>';
    dialog_end();
}
if (($u = $find((int)get('reactivate'))) && !$u['is_active']) {
    dialog_start('Reactivate user', $u['name'] . ' · ' . $u['business']);
    if ($u['suspend_reason']) echo '<p class="mb-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600"><b>Suspended because:</b> ' . e($u['suspend_reason']) . '</p>';
    echo '<p class="mb-3 text-sm text-slate-600">They can sign in again, and we email them and the business to say so.</p>'
        . '<form method="post">' . $hidden((int)$u['id'], 'reactivate') . '<button class="btn-primary w-full">Reactivate</button></form>';
    dialog_end();
}
if ($u = $find((int)get('delete'))) {
    dialog_start('Delete user', $u['name'] . ' · ' . $u['business']);
    if ($soleOwner($u)) echo '<p class="mb-3 text-sm text-slate-600">This is the only owner of the business, so the account cannot be deleted on its own.</p><a class="btn-danger w-full" href="' . url('admin/tenants.php?delete=' . $u['tenant_id']) . '">Delete the tenant instead</a>';
    else echo '<p class="mb-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">This permanently removes the account. It cannot be undone. Their bookings stay, with no staff member assigned.</p>'
        . '<form method="post">' . $hidden((int)$u['id'], 'delete') . reason_fields() . '<button class="btn-danger w-full">Delete and send email</button></form>';
    dialog_end();
}
app_end();
