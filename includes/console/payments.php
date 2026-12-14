<?php
require __DIR__ . '/../admin.php';
// "plans" is Bookie's own income; "bookings" is money clients paid to businesses
$kind = get('view') === 'bookings' ? 'booking' : 'subscription';
$list = rows('SELECT p.*, t.name AS business, s.name AS plan FROM payments p JOIN tenants t ON t.id = p.tenant_id LEFT JOIN subscription_plans s ON s.id = p.plan_id WHERE p.kind = ? ORDER BY p.id DESC LIMIT 1000', [$kind]);
if (get('export') === 'csv') csv_download('payments.csv', ['Date (UTC)', 'Business', 'Reference', 'Plan', 'Amount', 'Currency', 'Status'],
    array_map(fn($p) => [$p['created_at'], $p['business'], $p['reference'], $p['plan'], $p['amount'], $p['currency'], $p['status']], $list));
$totals = [];
foreach ($list as $p) if ($p['status'] === 'success') $totals[$p['currency']] = ($totals[$p['currency']] ?? 0) + (float)$p['amount'];
admin_start('Billing & Invoices');
?>
<div class="mb-4 flex flex-wrap items-end gap-2"><div class="mr-auto"><h2 class="text-2xl font-bold">Billing &amp; Invoices</h2>
    <p class="text-sm text-slate-500"><?= $kind === 'subscription' ? 'What businesses have paid you for their plans.' : 'What clients have paid businesses when booking. This money is not yours.' ?>
    <?php if ($totals) echo ' Received: <b class="text-slate-900">' . e(implode(' · ', array_map(fn($c, $v) => money($v, $c), array_keys($totals), $totals))) . '</b>'; ?></p></div>
  <a class="btn-sm <?= $kind === 'subscription' ? 'btn-dark' : 'btn-ghost' ?>" href="?">Plan payments</a><a class="btn-sm <?= $kind === 'booking' ? 'btn-dark' : 'btn-ghost' ?>" href="?view=bookings">Booking payments</a>
  <a class="btn-sm btn-ghost" href="?view=<?= $kind === 'booking' ? 'bookings' : 'plans' ?>&export=csv">Export CSV</a></div>
<section class="card overflow-x-auto"><table class="table"><thead><tr><th>Date (UTC)</th><th>Business</th><th>Reference</th><?= $kind === 'subscription' ? '<th>Plan</th>' : '' ?><th>Amount</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $p) echo '<tr><td class="whitespace-nowrap text-xs">' . e($p['created_at']) . '</td><td><b>' . e($p['business']) . '</b></td><td class="font-mono text-xs">' . e($p['reference']) . '</td>'
    . ($kind === 'subscription' ? '<td>' . e($p['plan']) . '</td>' : '') . '<td class="whitespace-nowrap">' . e(money((float)$p['amount'], $p['currency'])) . '</td><td>' . status_badge($p['status']) . '</td></tr>'; ?>
</tbody></table><?php if (!$list) echo '<p class="empty">No payments yet.</p>'; ?></section>
<?php app_end();
