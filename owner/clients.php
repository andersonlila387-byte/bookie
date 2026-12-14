<?php
/* Everyone who has booked, with their history and the team's notes. */
require __DIR__ . '/../includes/owner.php';

if (is_post()) {
    q('UPDATE clients SET notes = ? WHERE id = ? AND tenant_id = ?', [mb_substr(post('notes'), 0, 2000), (int)post('id'), $tid]);
    flash('Notes saved.');
    redirect('owner/clients.php?id=' . (int)post('id'));
}

$list = rows("SELECT c.*, COUNT(a.id) AS visits, MAX(a.start_at) AS last_at, COALESCE(SUM(CASE WHEN a.payment_status = 'paid' THEN a.price_amount END), 0) AS spent
              FROM clients c LEFT JOIN appointments a ON a.tenant_id = c.tenant_id AND a.client_email = c.email AND a.status <> 'canceled'
              WHERE c.tenant_id = ? GROUP BY c.id ORDER BY last_at DESC LIMIT 2000", [$tid]);

if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="clients.csv"');
    $out = fopen('php://output', 'w');
    // a leading = + - @ would run as a formula in a spreadsheet
    $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'$v" : (string)$v;
    fputcsv($out, ['Name', 'Email', 'Phone', 'Visits', 'Paid', 'Notes']);
    foreach ($list as $c) fputcsv($out, array_map($safe, [$c['name'], $c['email'], $c['phone'], $c['visits'], $c['spent'], $c['notes']]));
    exit;
}

$find = strtolower(get('q'));
if ($find !== '') $list = array_filter($list, fn ($c) => str_contains(strtolower($c['name'] . ' ' . $c['email'] . ' ' . $c['phone']), $find));
$one = null;
foreach ($list as $c) if ((int)$c['id'] === (int)get('id')) $one = $c;

app_start('owner', 'Clients', 'Everyone who has booked with you', '<a class="btn-ghost" href="?export=csv">Export CSV</a>');
if ($one): $history = rows('SELECT * FROM appointments WHERE tenant_id = ? AND client_email = ? ORDER BY start_at DESC LIMIT 50', [$tid, $one['email']]); ?>
  <section class="card mb-5 grid gap-5 p-6 lg:grid-cols-2">
    <div><h2 class="text-lg font-bold"><?= e($one['name']) ?></h2><p class="mb-3 text-sm text-slate-500"><?= e($one['email']) ?><?= $one['phone'] ? ' · ' . e($one['phone']) : '' ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $one['id'] ?>"><label class="label" for="notes">Notes (only your business sees these)</label>
        <textarea id="notes" class="input mb-3" name="notes" rows="4" maxlength="2000"><?= e($one['notes']) ?></textarea><button class="btn-primary">Save notes</button></form></div>
    <div><h3 class="card-title mb-2">History</h3><ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto text-sm">
      <?php foreach ($history as $a): ?><li class="flex justify-between gap-3 py-2"><a class="hover:underline" href="<?= url('owner/appointment.php?id=' . $a['id']) ?>"><?= e($a['service_names']) ?><span class="block text-xs text-slate-400"><?= e(utc_to_local($a['start_at'], $tz)) ?></span></a><?= status_badge($a['status']) ?></li><?php endforeach ?></ul></div>
  </section>
<?php endif ?>
<form class="mb-4 flex max-w-sm gap-2"><input class="input" name="q" value="<?= e(get('q')) ?>" placeholder="Search name, email or phone"><button class="btn-ghost">Search</button></form>
<section class="card overflow-x-auto"><table class="w-full text-sm">
  <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="px-4 py-2">Client</th><th class="px-4 py-2">Phone</th><th class="px-4 py-2">Visits</th><th class="px-4 py-2">Last booking</th><th class="px-4 py-2 text-right">Paid</th></tr></thead>
  <tbody class="divide-y divide-slate-100">
  <?php foreach ($list as $c): ?><tr><td class="px-4 py-3"><a class="font-semibold text-slate-900 hover:text-accent" href="?id=<?= $c['id'] ?>"><?= e($c['name']) ?></a><span class="block text-xs text-slate-400"><?= e($c['email']) ?></span></td>
    <td class="px-4 py-3"><?= e($c['phone']) ?></td><td class="px-4 py-3"><?= (int)$c['visits'] ?></td><td class="whitespace-nowrap px-4 py-3"><?= $c['last_at'] ? e(utc_to_local($c['last_at'], $tz, 'j M Y')) : '' ?></td><td class="px-4 py-3 text-right"><?= money((float)$c['spent'], $currency) ?></td></tr><?php endforeach ?>
  </tbody></table><?php if (!$list) echo '<p class="empty">No clients yet. They appear here after their first booking.</p>'; ?></section>
<?php app_end();
