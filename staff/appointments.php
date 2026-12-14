<?php
require __DIR__ . '/../includes/staff.php';

$all = rows('SELECT * FROM appointments WHERE provider_id = ? AND tenant_id = ? ORDER BY start_at DESC LIMIT 500', [$uid, $tid]);
$now = now_utc();
$group = function (array $a) use ($now) {
    if ($a['status'] === 'canceled') return 'cancelled';
    if ($a['status'] === 'completed' || $a['status'] === 'no_show' || $a['end_at'] < $now) return 'finished';
    return $a['start_at'] <= $now ? 'ongoing' : 'upcoming';
};
$counts = ['all' => count($all), 'ongoing' => 0, 'upcoming' => 0, 'finished' => 0, 'cancelled' => 0];
foreach ($all as $a) $counts[$group($a)]++;
$tab = isset($counts[get('tab')]) ? get('tab') : 'all';
$needle = mb_strtolower(get('q'));
$view = get('view') === 'grid' ? 'grid' : 'list';
$shown = array_filter($all, fn($a) => ($tab === 'all' || $group($a) === $tab) && ($needle === '' || str_contains(mb_strtolower("{$a['client_name']} {$a['reference']} {$a['service_names']}"), $needle)));
if (get('export') === 'csv') {
    csv_download('my-appointments.csv', ['Reference', "Start ($tz)", 'Client', 'Email', 'Phone', 'Service', 'Status'],
        array_map(fn($a) => [$a['reference'], utc_to_local($a['start_at'], $tz, 'Y-m-d H:i'), $a['client_name'], $a['client_email'], $a['client_phone'], $a['service_names'], $a['status']], $shown));
}
$link = fn(array $extra) => '?' . http_build_query($extra + ['tab' => $tab, 'view' => $view, 'q' => get('q')]);

app_start('staff', 'Appointments', "Your bookings · $tz");
?>
<nav class="mb-4 flex flex-wrap gap-4 border-b border-slate-200 text-xs font-bold uppercase">
  <?php foreach (['all' => 'All', 'ongoing' => 'On going', 'upcoming' => 'Upcoming', 'finished' => 'Finished', 'cancelled' => 'Cancelled'] as $k => $l): ?>
    <a class="border-b-2 px-1 py-2 <?= $tab === $k ? 'border-accent text-accent' : 'border-transparent text-slate-500' ?>" href="<?= $link(['tab' => $k]) ?>"><?= $l ?> <span class="badge-gray"><?= $counts[$k] ?></span></a>
  <?php endforeach ?>
</nav>
<form class="card mb-4 flex flex-wrap items-center gap-3 p-3"><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="view" value="<?= $view ?>">
  <input class="input mr-auto !w-80" type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Search an appointment by client or ID…">
  <a class="btn bg-accent text-white btn-sm" href="<?= $link(['export' => 'csv']) ?>">Export to CSV</a>
  <a class="btn-sm <?= $view === 'list' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= $link(['view' => 'list']) ?>">List</a><a class="btn-sm <?= $view === 'grid' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= $link(['view' => 'grid']) ?>">Grid</a>
</form>
<div class="<?= $view === 'grid' ? 'grid gap-3 sm:grid-cols-2 lg:grid-cols-3' : 'space-y-2' ?>">
  <?php foreach ($shown as $a): ?>
    <a href="<?= url('staff/appointment.php?id=' . $a['id']) ?>" class="card flex gap-3 p-4 text-sm hover:border-accent <?= $view === 'grid' ? 'flex-col' : 'flex-wrap items-center' ?>">
      <b class="w-56"><?= e(utc_to_local($a['start_at'], $tz)) ?></b><span class="mr-auto"><?= e($a['client_name']) ?><span class="block text-xs text-slate-500"><?= e($a['service_names']) ?> · <?= e($a['reference']) ?></span></span><span><?= status_badge($a['status']) ?></span></a>
  <?php endforeach ?>
</div>
<?php if (!$shown) echo '<p class="empty">You have no appointments here.</p>'; app_end();
