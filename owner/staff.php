<?php
require __DIR__ . '/../includes/owner.php';

if (is_post()) {
    $err = invite_member($tid, post('name'), post('email'), post('role'), post('position'));
    $err ? flash($err, 'error') : flash('Invitation sent.');
    redirect('owner/staff.php');
}
$team = rows('SELECT * FROM users WHERE tenant_id = ? ORDER BY role, name', [$tid]);
$seats = bookie_staff_limit_check($tid);
app_start('owner', 'Staff', 'Invite and manage providers on your team');
?>
<div class="mb-5 flex flex-wrap items-center justify-end gap-3">
  <span class="rounded border border-accent/40 bg-accent/10 px-3 py-1 text-xs font-bold uppercase"><?= count(array_filter($team, fn($m) => $m['is_active'])) ?> active members</span>
  <span class="text-xs text-slate-500"><?= $seats['used'] ?> / <?= $seats['limit'] ?? '∞' ?> staff seats</span></div>
<div class="grid gap-5 lg:grid-cols-3">
  <form method="post" class="card self-start p-6"><?= csrf_field() ?><h3 class="card-title mb-4">Invite Team Member</h3>
    <?= field('Full name', 'name', 'text', '', 'required placeholder="Jane Doe"') . field('Email address', 'email', 'email', '', 'required placeholder="jane@example.com"') . field('Position', 'position', 'text', '', 'placeholder="Stylist"') ?>
    <label class="mb-4 block"><span class="label">Account role</span><select class="input" name="role"><option value="staff">Staff / Provider</option><option value="owner">Owner (full access)</option></select></label>
    <p class="mb-3 text-xs text-slate-500">An invitation link will be emailed so they can set their own password.</p>
    <button class="btn-primary w-full">Send invitation</button>
  </form>
  <section class="card lg:col-span-2" id="directory"><div class="card-head"><h3 class="card-title">Directory</h3><input class="input !w-56" type="search" placeholder="Search staff…" data-filter="#directory"></div>
    <?php foreach ($team as $m): ?>
      <div data-row class="flex items-center gap-4 border-b border-slate-100 px-5 py-4">
        <span class="grid h-11 w-11 place-items-center rounded-full bg-slate-100 font-bold"><?= e(strtoupper(mb_substr($m['name'], 0, 1))) ?></span>
        <div class="min-w-0 flex-1"><p class="text-sm font-semibold"><?= e($m['name']) ?> <?php if ($m['id'] == $u['id']) echo '<span class="badge-gray">you</span>'; ?></p><p class="truncate text-xs text-slate-500"><?= e($m['email']) ?></p></div>
        <?php if (!$m['is_active']) echo status_badge('suspended'); elseif (!$m['account_id']) echo '<span class="badge-amber">invited</span>'; ?>
        <span class="badge <?= $m['role'] === 'owner' ? 'bg-side text-amber-100' : 'bg-slate-100 text-slate-600' ?>"><?= e($m['role']) ?></span>
        <a class="rounded p-2 text-slate-400 hover:bg-slate-100" href="<?= url('owner/member.php?id=' . $m['id']) ?>" title="Manage <?= e($m['name']) ?>" aria-label="Manage <?= e($m['name']) ?>"><?= icon('cog', 'h-4 w-4') ?></a>
      </div>
    <?php endforeach ?>
  </section>
</div>
<?php app_end();
