<?php
require __DIR__ . '/../includes/owner.php';

$all = rows('SELECT a.*, u.name AS provider FROM appointments a LEFT JOIN users u ON u.id = a.provider_id WHERE a.tenant_id = ? ORDER BY a.start_at DESC LIMIT 500', [$tid]);
if (get('export') === 'csv') {
    csv_download('appointments.csv', ['Reference', "Start ($tz)", 'Client', 'Email', 'Phone', 'Service', 'Provider', 'Price', 'Currency', 'Status', 'Payment'],
        array_map(fn($a) => [$a['reference'], utc_to_local($a['start_at'], $tz, 'Y-m-d H:i'), $a['client_name'], $a['client_email'], $a['client_phone'], $a['service_names'], $a['provider'], $a['price_amount'], $a['currency'], $a['status'], $a['payment_status']], $all));
}

$todayKey = utc_to_local(now_utc(), $tz, 'Y-m-d');
$now = now_utc();
$tab = in_array(get('tab'), ['today', 'upcoming', 'past', 'unpaid'], true) ? get('tab') : 'all';
$status = get('status');
$needle = mb_strtolower(get('q'));
$match = function (array $a) use ($tab, $status, $needle, $todayKey, $now, $tz) {
    if ($tab === 'today' && utc_to_local($a['start_at'], $tz, 'Y-m-d') !== $todayKey) return false;
    if ($tab === 'upcoming' && ($a['start_at'] < $now || $a['status'] === 'canceled')) return false;
    if ($tab === 'past' && $a['start_at'] >= $now) return false;
    if ($tab === 'unpaid' && ($a['payment_status'] !== 'unpaid' || $a['status'] === 'canceled')) return false;
    if ($status !== '' && $a['status'] !== $status) return false;
    return $needle === '' || str_contains(mb_strtolower("{$a['client_name']} {$a['client_email']} {$a['service_names']} {$a['reference']} {$a['provider']}"), $needle);
};
$shown = array_values(array_filter($all, $match));
$paid = array_sum(array_map(fn($a) => $a['payment_status'] === 'paid' ? (float)$a['price_amount'] : 0, $all));

app_start('owner', 'Appointments', "Master schedule · $tz", '<a class="btn-ghost" href="?export=csv">Export CSV</a>');
?>
<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
  <?= stat_card('Total (loaded)', count($all), 'Max 500 recent') ?>
  <?= stat_card('Today', count(array_filter($all, fn($a) => utc_to_local($a['start_at'], $tz, 'Y-m-d') === $todayKey))) ?>
  <?= stat_card('Upcoming', count(array_filter($all, fn($a) => $a['start_at'] >= $now && $a['status'] !== 'canceled')), '', 'text-accent') ?>
  <?= stat_card('Canceled', count(array_filter($all, fn($a) => $a['status'] === 'canceled')), '', '!text-rose-600') ?>
  <?= stat_card('Paid revenue', money($paid, $currency, 0), "Paid only · $currency") ?>
</div>
<section class="card">
  <form class="flex flex-wrap items-center gap-2 p-4">
    <?php foreach (['all' => 'All', 'today' => 'Today', 'upcoming' => 'Upcoming', 'past' => 'Past', 'unpaid' => 'Unpaid'] as $k => $label): ?>
      <button name="tab" value="<?= $k ?>" class="<?= $tab === $k ? 'btn-primary' : 'btn-ghost' ?> btn-sm"><?= $label ?></button>
    <?php endforeach ?>
    <input class="input ml-auto !w-64" type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Search client, email, service…">
    <select class="input !w-40" name="status" onchange="this.form.submit()"><?= options_html(['' => 'All statuses', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'canceled' => 'Canceled', 'no_show' => 'No show'], $status) ?></select>
  </form>
  <p class="flex justify-between bg-slate-50 px-4 py-2 text-xs text-slate-500"><span>Showing <b><?= count($shown) ?></b> of <?= count($all) ?></span><span>Times in <?= e($tz) ?></span></p>
  <div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Date &amp; time</th><th>Client</th><th>Service / provider</th><th>Price</th><th>Status</th><th>Payment</th><th class="text-right">Actions</th></tr></thead>
    <tbody><?php foreach ($shown as $a): ?>
      <tr><td class="whitespace-nowrap font-semibold"><?= e(utc_to_local($a['start_at'], $tz)) ?></td>
        <td><?= e($a['client_name']) ?><span class="block text-xs text-slate-400"><?= e($a['client_email']) ?></span></td>
        <td><?= e($a['service_names']) ?><span class="block text-xs text-slate-400"><?= e($a['provider']) ?> · <?= e(location_labels()[$a['location_type']] ?? '') ?></span></td>
        <td><?= money((float)$a['price_amount'], $a['currency']) ?></td><td><?= status_badge($a['status']) ?></td><td><?= status_badge($a['payment_status']) ?></td>
        <td class="text-right"><a class="btn-ghost btn-sm" href="<?= url('owner/appointment.php?id=' . $a['id']) ?>">Manage</a></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php if (!$shown): ?><div class="empty"><b class="block text-slate-700">No appointments <?= $all ? 'match' : 'yet' ?></b>Create a booking or share your public link.</div><?php endif ?>
</section>
<?php app_end();
