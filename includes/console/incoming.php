<?php
/* Client payments that came into the platform's account through Bookie's checkout. */
require __DIR__ . '/../admin.php';
require __DIR__ . '/../payouts.php';

$list = rows("SELECT p.*, t.name AS business, a.client_name, a.client_email FROM payments p
              JOIN tenants t ON t.id = p.tenant_id LEFT JOIN appointments a ON a.id = p.appointment_id
              WHERE p.kind = 'booking' AND p.to_platform = 1 ORDER BY p.id DESC LIMIT 2000");
$label = ['success' => 'paid', 'initialized' => 'pending', 'failed' => 'failed'];
if (get('export') === 'csv') csv_download('bookie-checkout-payments.csv', ['Date (UTC)', 'Business', 'Client', 'Client email', 'Reference', 'Amount', 'Currency', 'Status'],
    array_map(fn($p) => [$p['created_at'], $p['business'], $p['client_name'], $p['client_email'], $p['reference'], $p['amount'], $p['currency'], $label[$p['status']]], $list));

$paid = array_values(array_filter($list, fn($p) => $p['status'] === 'success'));
// totals stay per currency: money in different currencies is not added together
$total = function (array $rows): string {
    $sum = [];
    foreach ($rows as $p) $sum[$p['currency']] = ($sum[$p['currency']] ?? 0) + (float)$p['amount'];
    return $sum ? implode(' · ', array_map(fn($c, $v) => money($v, $c, 0), array_keys($sum), $sum)) : money(0, PLATFORM_CURRENCY, 0);
};
$month = array_filter($paid, fn($p) => substr((string)$p['paid_at'], 0, 7) === gmdate('Y-m'));
$byBusiness = [];
foreach ($paid as $p) $byBusiness[$p['tenant_id']][] = $p;
$state = in_array(get('state'), ['success', 'initialized'], true) ? get('state') : '';
$shown = $state ? array_filter($list, fn($p) => $p['status'] === $state) : $list;

$owed = [];
$held = [];
foreach (array_keys($byBusiness) as $id) {
    $owed[$id] = bookie_held((int)$id);
    foreach ($owed[$id] as $c => $v) $held[$c] = ($held[$c] ?? 0) + $v;
}
$amounts = fn (array $sums) => $sums ? implode(' · ', array_map(fn($c, $v) => money($v, $c, 0), array_keys($sums), $sums)) : money(0, PLATFORM_CURRENCY, 0);

admin_start('Payments');
?>
<div class="mb-4 flex flex-wrap items-end gap-2"><div class="mr-auto"><h2 class="text-2xl font-bold">Payments</h2><p class="text-sm text-slate-500">Money clients paid through Bookie's checkout.</p></div>
  <a class="btn-sm btn-ghost" href="?export=csv">Export CSV</a></div>

<div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
  <?= admin_stat('Held for businesses', $amounts($held), 'Not yet paid out', 'card')
    . admin_stat('This month', $total($month), count($month) . ' payment' . (count($month) === 1 ? '' : 's'), 'chart')
    . admin_stat('Businesses', count(array_filter($owed)), 'With money held', 'building')
    . admin_stat('Pending', count($list) - count($paid), 'Checkouts not completed', 'clock') ?>
</div>

<?php if ($byBusiness): ?><section class="card mb-4"><div class="card-head"><h3 class="card-title">Balance by business</h3></div>
  <div class="overflow-x-auto"><table class="table"><thead><tr><th>Business</th><th>Payments</th><th>Received</th><th class="text-right">Still held</th></tr></thead><tbody>
  <?php foreach ($byBusiness as $tid => $rows) echo '<tr><td><a class="font-bold hover:text-brand-700" href="' . url('admin/tenant.php?id=' . $tid) . '">' . e($rows[0]['business']) . '</a></td><td>' . count($rows) . '</td><td>' . e($total($rows)) . '</td><td class="text-right font-semibold">' . e($amounts($owed[$tid])) . '</td></tr>'; ?>
  </tbody></table></div></section><?php endif ?>

<section class="card">
  <div class="card-head flex-wrap"><div class="flex flex-wrap gap-2">
      <?php foreach (['' => 'All (' . count($list) . ')', 'success' => 'Paid (' . count($paid) . ')', 'initialized' => 'Pending (' . (count($list) - count($paid)) . ')'] as $k => $text)
          echo '<a class="btn-sm ' . ($state === $k ? 'btn-dark' : 'btn-ghost') . '" href="?state=' . $k . '">' . e($text) . '</a>'; ?></div>
    <input class="input !w-64" type="search" placeholder="Search business, client or reference…" data-filter="#incoming" aria-label="Search payments"></div>
  <div class="overflow-x-auto" id="incoming"><table class="table"><thead><tr><th>Date (UTC)</th><th>Business</th><th>Client</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($shown as $p): ?>
    <tr data-row><td class="whitespace-nowrap text-xs"><?= e($p['created_at']) ?></td><td><b><?= e($p['business']) ?></b></td>
      <td><?= e($p['client_name']) ?><span class="block text-xs text-slate-400"><?= e($p['client_email']) ?></span></td>
      <td class="font-mono text-xs"><?= e($p['reference']) ?></td><td class="whitespace-nowrap"><?= e(money((float)$p['amount'], $p['currency'])) ?></td>
      <td><span class="<?= ['success' => 'badge-green', 'initialized' => 'badge-amber', 'failed' => 'badge-red'][$p['status']] ?>"><?= e($label[$p['status']]) ?></span></td></tr>
  <?php endforeach ?>
  </tbody></table><?php if (!$shown) echo '<p class="empty">No payments through Bookie\'s checkout yet.</p>'; ?></div>
</section>
<?php app_end();
