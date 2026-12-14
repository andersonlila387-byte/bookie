<?php
/* Discount codes clients can enter when they book. */
require __DIR__ . '/../includes/owner.php';

if (is_post()) {
    $action = post('action');
    if ($action === 'create') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', post('code')));
        $type = post('type') === 'fixed' ? 'fixed' : 'percent';
        $value = round((float)post('value'), 2);
        $max = post('max_uses') === '' ? null : max(1, (int)post('max_uses'));
        $until = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('expires_on')) ? post('expires_on') : null;
        if (strlen($code) < 3 || strlen($code) > 30) flash('A code needs 3 to 30 letters or numbers.', 'error');
        elseif ($value <= 0 || ($type === 'percent' && $value > 100)) flash('Enter an amount above zero (a percentage up to 100).', 'error');
        elseif (val('SELECT 1 FROM coupons WHERE tenant_id = ? AND code = ?', [$tid, $code])) flash('You already have that code.', 'error');
        else {
            insert('coupons', ['tenant_id' => $tid, 'code' => $code, 'type' => $type, 'value' => $value, 'max_uses' => $max, 'expires_on' => $until]);
            flash("Code $code is ready to share.");
        }
    } elseif ($action === 'toggle') {
        q('UPDATE coupons SET is_active = 1 - is_active WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
    } elseif ($action === 'delete') {
        q('DELETE FROM coupons WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
        flash('Code deleted.');
    }
    redirect('owner/discounts.php');
}
$list = rows('SELECT * FROM coupons WHERE tenant_id = ? ORDER BY id DESC', [$tid]);
app_start('owner', 'Discount codes', 'Clients type the code on the booking form');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <section class="card overflow-x-auto lg:col-span-2"><table class="w-full text-sm">
    <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="px-4 py-2">Code</th><th class="px-4 py-2">Takes off</th><th class="px-4 py-2">Used</th><th class="px-4 py-2">Ends</th><th class="px-4 py-2"></th></tr></thead>
    <tbody class="divide-y divide-slate-100"><?php foreach ($list as $c): ?><tr class="<?= $c['is_active'] ? '' : 'opacity-50' ?>"><td class="px-4 py-3 font-mono font-bold"><?= e($c['code']) ?></td>
      <td class="px-4 py-3"><?= $c['type'] === 'percent' ? (float)$c['value'] . '%' : money((float)$c['value'], $currency) ?></td><td class="px-4 py-3"><?= (int)$c['used'] ?><?= $c['max_uses'] ? ' of ' . (int)$c['max_uses'] : '' ?></td><td class="px-4 py-3"><?= e($c['expires_on'] ?: 'No end') ?></td>
      <td class="px-4 py-3"><form method="post" class="flex justify-end gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button name="action" value="toggle" class="btn-ghost btn-sm"><?= $c['is_active'] ? 'Pause' : 'Resume' ?></button><button name="action" value="delete" class="btn-danger btn-sm">Delete</button></form></td></tr><?php endforeach ?></tbody>
  </table><?php if (!$list) echo '<p class="empty">No codes yet.</p>'; ?></section>
  <form method="post" class="card-pad self-start"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h3 class="card-title mb-3">New code</h3>
    <?= field('Code', 'code', 'text', '', 'required minlength="3" maxlength="30" placeholder="WELCOME10"') ?>
    <label class="mb-4 block"><span class="label">Kind</span><select class="input" name="type"><option value="percent">Percent off</option><option value="fixed">Amount off (<?= e($currency) ?>)</option></select></label>
    <?= field('Value', 'value', 'number', '', 'required min="0.01" step="0.01"') . field('Most times it can be used (optional)', 'max_uses', 'number', '', 'min="1"') . field('Last day (optional)', 'expires_on', 'date') ?>
    <button class="btn-primary">Create code</button></form>
</div>
<?php app_end();
