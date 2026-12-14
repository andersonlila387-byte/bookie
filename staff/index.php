<?php
require __DIR__ . '/../includes/staff.php';

$zone = new DateTimeZone($tz);
$today = local_to_utc((new DateTime('today', $zone))->format('Y-m-d 00:00:00'), $zone);
$tomorrow = local_to_utc((new DateTime('tomorrow', $zone))->format('Y-m-d 00:00:00'), $zone);
$schedule = rows("SELECT * FROM appointments WHERE provider_id = ? AND tenant_id = ? AND status <> 'canceled' AND start_at >= ? AND start_at < ? ORDER BY start_at", [$uid, $tid, $today, $tomorrow]);
$upcoming = (int)val("SELECT COUNT(*) FROM appointments WHERE provider_id = ? AND status IN ('confirmed','pending') AND start_at >= ?", [$uid, now_utc()]);
$completed = (int)val("SELECT COUNT(*) FROM appointments WHERE provider_id = ? AND status = 'completed'", [$uid]);
$next = row("SELECT * FROM appointments WHERE provider_id = ? AND status = 'confirmed' AND start_at >= ? ORDER BY start_at LIMIT 1", [$uid, now_utc()]);

app_start('staff', 'Dashboard', (new DateTime('now', $zone))->format('l, F j, Y'));
?>
<h2 class="text-xl font-bold">Welcome back, <?= e($u['name']) ?>!</h2><p class="mb-5 text-sm text-slate-500">Here is what's happening with your schedule today.</p>
<?php if (!hours_of($uid)): ?>
<div class="mb-5 flex flex-wrap items-center gap-3 rounded-lg bg-accent/10 p-5"><div class="mr-auto"><b class="text-sm">Set Your Availability</b><p class="text-sm text-slate-600">You have no working hours set. Clients cannot book you until you define your weekly schedule.</p></div><a class="btn-primary" href="<?= url('staff/availability.php') ?>">Update Availability</a></div>
<?php endif ?>
<div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
  <?= stat_card('Today', count($schedule)) . stat_card('Upcoming', $upcoming) . stat_card('Completed', $completed) ?>
  <div class="rounded-lg bg-gradient-to-br from-side to-accent p-5 text-white"><p class="text-[11px] font-bold uppercase">Next up</p>
    <p class="text-lg font-bold"><?= $next ? e($next['client_name']) : 'No upcoming' ?></p><p class="text-xs opacity-80"><?= $next ? e(utc_to_local($next['start_at'], $tz)) : 'Enjoy your free time!' ?></p></div>
</div>
<div class="grid gap-5 lg:grid-cols-3">
  <section class="card lg:col-span-2"><div class="card-head"><h3 class="card-title">Today's Schedule</h3><a class="text-xs font-semibold text-accent" href="<?= url('staff/appointments.php') ?>">View All</a></div>
    <?php foreach ($schedule as $a): ?><a href="<?= url('staff/appointment.php?id=' . $a['id']) ?>" class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm hover:bg-slate-50"><b class="w-20"><?= e(utc_to_local($a['start_at'], $tz, 'g:i A')) ?></b><span class="mr-auto"><?= e($a['client_name']) ?> · <?= e($a['service_names']) ?></span><?= status_badge($a['status']) ?></a><?php endforeach ?>
    <?php if (!$schedule) echo '<p class="empty">No appointments scheduled for today.</p>'; ?></section>
  <section class="card-pad self-start"><h3 class="card-title mb-3">Quick Links</h3>
    <a class="mb-2 block rounded-md border border-slate-100 p-3 text-sm hover:bg-slate-50" href="<?= url('staff/availability.php') ?>"><b>Update Availability</b><span class="block text-xs text-slate-500">Manage your working hours</span></a>
    <a class="block rounded-md border border-slate-100 p-3 text-sm hover:bg-slate-50" href="<?= url('staff/settings.php') ?>"><b>Account Settings</b><span class="block text-xs text-slate-500">Password &amp; preferences</span></a></section>
</div>
<?php app_end();
