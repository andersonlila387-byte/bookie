<?php
/* One tenant's details. */
require __DIR__ . '/../admin.php';

$t = row('SELECT * FROM tenants WHERE id = ? AND deleted_at IS NULL', [(int)get('id')]);
if (!$t) { flash('That tenant no longer exists.', 'error'); redirect('admin/tenants.php'); }
$id = (int)$t['id'];
$sub = bookie_subscription($id);
$members = rows("SELECT * FROM users WHERE tenant_id = ? ORDER BY role, name", [$id]);
$count = fn (string $table) => (int)val("SELECT COUNT(*) FROM $table WHERE tenant_id = ?", [$id]);
$paid = (float)val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE tenant_id = ? AND kind = 'subscription' AND status = 'success' AND currency = ?", [$id, $t['currency']]);
$details = [
    'Contact email' => $t['email'], 'Phone' => $t['phone'], 'Address' => $t['address'],
    'Country' => bookie_countries()[$t['country']][0] ?? $t['country'], 'Currency' => $t['currency'], 'Time zone' => $t['timezone'],
    'Booking page' => '/' . $t['slug'], 'Joined' => gmdate('j M Y', strtotime($t['created_at'])),
    'Plan' => ($sub['plan_name'] ?: 'No plan') . ($sub['current_period_end'] ? ' until ' . gmdate('j M Y', strtotime($sub['current_period_end'])) : ''),
    'Paid to Bookie' => money($paid, $t['currency'], 0),
];

$_SERVER['SCRIPT_NAME'] = 'tenants.php';   // keeps Tenants highlighted in the sidebar
admin_start('Tenant');
?>
<div class="mb-4 flex flex-wrap items-end gap-3"><div class="mr-auto"><h2 class="flex items-center gap-3 text-2xl font-bold"><?= e($t['name']) ?> <?= status_badge($t['status']) ?></h2>
  <p class="text-sm text-slate-500">Tenant information</p></div>
  <a class="btn-ghost btn-sm" href="<?= url('admin/tenants.php') ?>">Back to tenants</a>
  <a class="btn-ghost btn-sm" href="<?= url("admin/tenants.php?edit=$id") ?>">Edit</a>
  <?php if ($t['status'] === 'active'): ?><a class="btn-danger btn-sm" href="<?= url("admin/tenants.php?suspend=$id") ?>">Suspend</a>
  <?php else: ?><a class="btn-primary btn-sm" href="<?= url("admin/tenants.php?reactivate=$id") ?>">Reactivate</a><?php endif ?></div>

<?php if ($t['suspend_reason']) echo '<p class="mb-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-700"><b>Suspended because:</b> ' . e($t['suspend_reason']) . '</p>'; ?>

<div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
  <?= admin_stat('Users', count($members), 'Owners and staff', 'users') . admin_stat('Bookings', $count('appointments'), 'All time', 'clock')
    . admin_stat('Services', $count('services'), 'On their page', 'sparkles') . admin_stat('Payments', $count('payments'), 'Plan and booking', 'card') ?>
</div>

<div class="grid gap-4 lg:grid-cols-2">
  <section class="card"><div class="card-head"><h3 class="card-title">Business details</h3></div>
    <dl class="divide-y divide-slate-100 px-5 text-sm"><?php foreach ($details as $label => $value)
        echo '<div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">' . e($label) . '</dt><dd class="min-w-0 break-words text-right font-medium">' . e($value ?: 'Not given') . '</dd></div>'; ?></dl></section>
  <section class="card"><div class="card-head"><h3 class="card-title">Users</h3><a class="text-sm font-semibold text-brand-700" href="<?= url("admin/users.php?tenant=$id") ?>">Manage</a></div>
    <ul class="divide-y divide-slate-100 px-5"><?php foreach ($members as $m): ?>
      <li class="flex items-center justify-between gap-3 py-2.5 text-sm"><span class="min-w-0"><b class="block truncate"><?= e($m['name']) ?></b><span class="block truncate text-xs text-slate-500"><?= e($m['email']) ?></span></span>
        <span class="shrink-0"><span class="badge-gray"><?= e($m['role']) ?></span> <?= $m['is_active'] ? '' : '<span class="badge-red">' . ($m['suspend_reason'] ? 'suspended' : 'disabled') . '</span>' ?></span></li>
    <?php endforeach ?></ul></section>
</div>
<?php app_end();
