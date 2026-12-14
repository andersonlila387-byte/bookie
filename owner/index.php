<?php
require __DIR__ . '/../includes/owner.php';

$zone = new DateTimeZone($tz);
$now = new DateTime('now', $zone);
$periods = ['week' => 'This week', 'month' => 'This month', 'quarter' => 'Last 3 months'];
$period = isset($periods[get('period')]) ? get('period') : 'month';
$from = new DateTime($period === 'week' ? 'monday this week' : ($period === 'month' ? 'first day of this month' : 'first day of -2 months'), $zone);
$from->setTime(0, 0);
$step = ['week' => '+1 week', 'month' => '+1 month', 'quarter' => '+3 months'][$period];
$to = (clone $from)->modify($step);
$prevFrom = (clone $from)->modify(str_replace('+', '-', $step));
$utc = fn(DateTime $d) => local_to_utc($d->format('Y-m-d H:i:s'), $zone);

/** The four headline figures for one period. */
$figures = function (string $a, string $b) use ($tid): array {
    $r = row("SELECT COUNT(*) AS bookings, COUNT(DISTINCT client_email) AS clients,
                     COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN price_amount ELSE 0 END), 0) AS revenue,
                     SUM(start_at < ?) AS past, SUM(status = 'no_show') AS missed
              FROM appointments WHERE tenant_id = ? AND status <> 'canceled' AND start_at >= ? AND start_at < ?", [now_utc(), $tid, $a, $b]);
    $r['showup'] = (int)$r['past'] ? (int)round(100 - 100 * (int)$r['missed'] / (int)$r['past']) : null;
    return $r;
};
$cur = $figures($utc($from), $utc($to));
$old = $figures($utc($prevFrom), $utc($from));
$change = function ($new, $before) {
    if ($new === null || !$before) return '<span class="text-slate-400">No earlier figures yet</span>';
    $p = (int)round(($new - $before) * 100 / $before);
    if ($p === 0) return '<span class="text-slate-400">No change</span>';
    return '<span class="font-semibold ' . ($p < 0 ? 'text-rose-600' : 'text-emerald-600') . '">' . ($p < 0 ? '↓ ' : '↑ ') . abs($p) . '%</span> <span class="text-slate-400">vs before</span>';
};

// revenue per day (per week over three months) and how clients meet, for the two charts
$rows = rows("SELECT start_at, price_amount, payment_status, location_type FROM appointments WHERE tenant_id = ? AND status <> 'canceled' AND start_at >= ? AND start_at < ?", [$tid, $utc($from), $utc($to)]);
$buckets = [];
$size = $period === 'quarter' ? '+1 week' : '+1 day';
for ($d = clone $from; $d < $to; $d->modify($size)) $buckets[$d->format('Y-m-d')] = 0;
$channels = [];
foreach ($rows as $a) {
    $label = location_labels()[$a['location_type']] ?? 'Other';
    $channels[$label] = ($channels[$label] ?? 0) + 1;
    if ($a['payment_status'] !== 'paid') continue;
    $day = utc_to_local($a['start_at'], $tz, 'Y-m-d');
    $key = null;
    foreach ($buckets as $k => $v) if ($k <= $day) $key = $k;
    if ($key !== null) $buckets[$key] += (float)$a['price_amount'];
}
arsort($channels);
$shades = ['#115e59', '#14b8a6', '#99f6e4', '#cbd5e1'];

$pending = (int)val("SELECT COUNT(*) FROM appointments WHERE tenant_id = ? AND status = 'pending'", [$tid]);
$providers = (int)val("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND is_active = 1 AND is_provider = 1 AND account_id IS NOT NULL", [$tid]);
$services = (int)val('SELECT COUNT(*) FROM services WHERE tenant_id = ? AND is_active = 1', [$tid]);
$hasHours = (bool)val('SELECT 1 FROM availability WHERE tenant_id = ?', [$tid]);
$gateway = (bool)val('SELECT bachs_secret FROM tenants WHERE id = ?', [$tid]);
$setup = [['Public booking page active', 'Share your booking link', true], ['At least one service', "$services services", $services > 0],
    ['Bookable providers', "$providers ready", $providers > 0], ['Working hours set', $hasHours ? 'Schedules configured' : 'Add hours under Staff', $hasHours],
    ['Payments (Bachs)', $gateway ? 'Connected' : 'Optional: add keys to take payments', $gateway]];
$done = count(array_filter($setup, fn($s) => $s[2]));

$list = fn(string $where, array $p, int $limit = 6) => rows("SELECT a.*, u.name AS provider FROM appointments a LEFT JOIN users u ON u.id = a.provider_id WHERE a.tenant_id = ? AND a.status <> 'canceled' AND $where ORDER BY a.start_at LIMIT $limit", [$tid, ...$p]);
$today = (clone $now)->setTime(0, 0);
$coming = $list('a.start_at >= ?', [$utc($today)]);
$unpaid = $list("a.payment_status = 'unpaid' AND a.price_amount > 0 AND a.start_at >= ?", [now_utc()]);
$top = rows("SELECT s.name, COUNT(a.id) AS n FROM services s LEFT JOIN appointment_services x ON x.service_id = s.id
             LEFT JOIN appointments a ON a.id = x.appointment_id AND a.status <> 'canceled' WHERE s.tenant_id = ? GROUP BY s.id ORDER BY n DESC, s.name LIMIT 5", [$tid]);
$activity = rows('SELECT message, created_at FROM system_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT 6', [$tid]);
$public = bookie_public_url($u['tenant_slug']);

$agendaRow = fn(array $a) => '<a href="' . url('owner/appointment.php?id=' . $a['id']) . '" class="flex items-center gap-3 border-t border-slate-100 px-5 py-3 text-sm hover:bg-slate-50"><b class="w-32 shrink-0">' . e(utc_to_local($a['start_at'], $tz, 'M j, g:i A')) . '</b><span class="min-w-0 flex-1 truncate">' . e($a['client_name']) . ' · ' . e($a['service_names']) . ' <span class="text-slate-400">with ' . e($a['provider']) . '</span></span>' . status_badge($a['status']) . '</a>';

$picker = '<form><select name="period" class="input !w-auto !rounded-lg" onchange="this.form.submit()" aria-label="Period">' . options_html($periods, $period) . '</select></form>'
    . '<a class="btn-ghost !rounded-lg" href="' . url('owner/appointments.php?export=csv') . '">Export CSV</a>';
app_start('owner', 'Dashboard', 'Here is how your business is doing ' . strtolower($periods[$period] === 'Last 3 months' ? 'over the last 3 months' : $periods[$period]) . '.', $picker, 'Welcome back, ' . explode(' ', $u['name'])[0] . ' 👋');

$stats = [['calendar', 'Total bookings', number_format((int)$cur['bookings']), $change((int)$cur['bookings'], (int)$old['bookings'])],
    ['card', 'Revenue', money((float)$cur['revenue'], $currency, 0), $change((float)$cur['revenue'], (float)$old['revenue'])],
    ['users', 'Clients', number_format((int)$cur['clients']), $change((int)$cur['clients'], (int)$old['clients'])],
    ['activity', 'Show-up rate', $cur['showup'] === null ? '–' : $cur['showup'] . '%', $change($cur['showup'], $old['showup'])]];
?>
<?php if ($pending): ?><a href="<?= url('owner/appointments.php?status=pending') ?>" class="mb-4 block rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><b><?= $pending ?></b> <?= $pending === 1 ? 'booking is' : 'bookings are' ?> waiting for your confirmation →</a><?php endif ?>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4"><?php foreach ($stats as [$i, $label, $value, $note]): ?>
  <div class="card !rounded-xl p-4"><p class="flex items-center gap-2 text-xs font-medium text-slate-500"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-accent text-white"><?= icon($i, 'h-4 w-4') ?></span><?= $label ?></p>
    <p class="mt-3 text-2xl font-bold text-slate-900"><?= e($value) ?></p><p class="mt-1 text-[11px]"><?= $note ?></p></div>
<?php endforeach ?></div>

<div class="mb-5 grid gap-4 lg:grid-cols-3">
  <section class="card !rounded-xl lg:col-span-2"><div class="card-head"><h3 class="card-title">Revenue overview</h3><span class="text-xs text-slate-400">Paid bookings, <?= e($currency) ?></span></div><div class="h-64 p-4"><canvas id="revenue"></canvas></div></section>
  <section class="card !rounded-xl"><div class="card-head"><h3 class="card-title">Booking channels</h3><a class="text-xs font-semibold text-accent" href="<?= url('owner/appointments.php') ?>">View details</a></div>
    <?php if ($channels): ?><div class="h-44 p-4"><canvas id="channels"></canvas></div>
    <ul class="space-y-1.5 px-5 pb-4 text-xs"><?php $k = 0; foreach ($channels as $label => $n) echo '<li class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full" style="background:' . $shades[$k++ % 4] . '"></i><span class="mr-auto text-slate-600">' . e($label) . '</span><b>' . $n . '</b></li>'; ?></ul>
    <?php else: ?><p class="empty">No bookings in this period.</p><?php endif ?></section>
</div>

<?php if ($done < count($setup)): ?>
<section class="card mb-5 p-5">
  <div class="mb-3 flex items-center justify-between"><div><h3 class="card-title">Workspace setup</h3><p class="text-xs text-slate-500"><?= $done ?> of <?= count($setup) ?> ready</p></div>
    <div class="flex items-center gap-2 text-xs font-bold"><div class="h-1.5 w-32 rounded bg-slate-100"><div class="h-1.5 rounded bg-accent" style="width:<?= $done * 20 ?>%"></div></div><?= $done * 20 ?>%</div></div>
  <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-5"><?php foreach ($setup as [$t, $note, $ok]): ?>
    <div class="rounded-md border p-3 <?= $ok ? 'border-slate-100 bg-slate-50' : 'border-amber-200 bg-amber-50' ?>"><p class="text-xs font-semibold"><?= $ok ? '✓' : '!' ?> <?= e($t) ?></p><p class="text-[11px] text-slate-500"><?= e($note) ?></p></div>
  <?php endforeach ?></div>
</section>
<?php endif ?>

<div class="mb-5 grid gap-4 lg:grid-cols-3">
  <section class="card !rounded-xl lg:col-span-2"><div class="card-head"><h3 class="card-title">Coming up</h3><a class="text-xs font-semibold text-accent" href="<?= url('owner/appointments.php?tab=upcoming') ?>">All</a></div>
    <?php foreach ($coming as $a) echo $agendaRow($a); if (!$coming): ?><div class="empty"><b class="block text-slate-700">Nothing scheduled</b>Share your booking link or create a booking.</div><?php endif ?></section>
  <section class="card !rounded-xl"><div class="card-head"><h3 class="card-title">Top services</h3><a class="text-xs font-semibold text-accent" href="<?= url('owner/services.php') ?>">Manage</a></div>
    <div class="space-y-3 p-5"><?php $max = max(1, ...array_column($top ?: [['n' => 1]], 'n')); foreach ($top as $t): ?>
      <div><div class="flex justify-between text-sm"><span><?= e($t['name']) ?></span><span><?= (int)$t['n'] ?></span></div><div class="mt-1 h-1.5 rounded bg-slate-100"><div class="h-1.5 rounded bg-accent" style="width:<?= max(4, $t['n'] * 100 / $max) ?>%"></div></div></div>
    <?php endforeach ?></div></section>
</div>

<div class="mb-5 grid gap-4 lg:grid-cols-2">
  <section class="card !rounded-xl"><div class="card-head"><h3 class="card-title">Unpaid bookings</h3><span class="badge-gray"><?= count($unpaid) ?></span></div>
    <?php foreach ($unpaid as $a) echo $agendaRow($a); if (!$unpaid) echo '<p class="empty">No unpaid upcoming bookings.</p>'; ?></section>
  <section class="card !rounded-xl"><div class="card-head"><h3 class="card-title">Recent activity</h3><a class="text-xs font-semibold text-accent" href="<?= url('owner/activity.php') ?>">All</a></div>
    <?php foreach ($activity as $l) echo '<p class="border-t border-slate-100 px-5 py-2 text-xs">' . e($l['message']) . '<span class="block text-slate-400">' . e(utc_to_local($l['created_at'], $tz, 'M j, g:i A')) . '</span></p>'; if (!$activity) echo '<p class="empty">No recent activity.</p>'; ?></section>
</div>

<section class="card-pad flex flex-wrap items-center gap-3"><div class="mr-auto min-w-0"><p class="label">Your public booking link</p><p class="break-all text-sm font-semibold"><?= e($public) ?></p></div>
  <button class="btn-ghost" data-copy="<?= e($public) ?>">Copy</button><a class="btn-ghost" href="<?= e($public) ?>" target="_blank">Open</a><a class="btn-primary" href="<?= url('owner/booking_page.php') ?>">Embed &amp; share</a></section>

<script src="<?= asset('assets/vendor/chart.js') ?>"></script>
<script>
new Chart(document.getElementById('revenue'), {type:'line', data:{labels:<?= json_encode(array_map(fn($k) => date('j M', strtotime($k)), array_keys($buckets))) ?>,
  datasets:[{data:<?= json_encode(array_values($buckets)) ?>, borderColor:'#0f766e', backgroundColor:'rgba(15,118,110,.12)', fill:true, tension:.35, pointRadius:0, pointHitRadius:12, borderWidth:2}]},
  options:{animation:false, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{x:{grid:{display:false}, ticks:{maxTicksLimit:8}}, y:{beginAtZero:true, grid:{color:'#f1f5f9'}}}}});
if (document.getElementById('channels')) new Chart(document.getElementById('channels'), {type:'doughnut', data:{labels:<?= json_encode(array_keys($channels)) ?>,
  datasets:[{data:<?= json_encode(array_values($channels)) ?>, backgroundColor:<?= json_encode($shades) ?>, borderWidth:0}]},
  options:{animation:false, maintainAspectRatio:false, cutout:'70%', plugins:{legend:{display:false}}}});
</script>
<?php app_end();
