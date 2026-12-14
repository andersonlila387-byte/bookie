<?php
require __DIR__ . '/../includes/staff.php';
if (is_post()) {
    if (valid_timezone(post('timezone'))) q('UPDATE users SET timezone = ? WHERE id = ?', [post('timezone'), $uid]);
    save_hours($tid, $uid, hours_from_post());
    log_event('Availability updated', 'info', $tid);
    flash('Availability saved.');
    redirect('staff/availability.php');
}
app_start('staff', 'Availability', 'Set your weekly recurring hours and schedule');
?>
<form method="post" class="grid gap-5 lg:grid-cols-3"><?= csrf_field() ?>
  <section class="card lg:col-span-2"><div class="card-head"><div><h3 class="card-title">Weekly Hours</h3><p class="text-xs text-slate-500">Tick the days you work</p></div></div><?= hours_fields(hours_of($uid)) ?></section>
  <div class="space-y-5">
    <section class="card-pad"><h3 class="card-title mb-3">Settings</h3><label class="mb-4 block"><span class="label">Timezone</span><select class="input" name="timezone"><?= options_html(array_combine(timezone_identifiers_list(), timezone_identifiers_list()), $tz) ?></select></label><button class="btn-primary w-full">Save Availability</button></section>
    <section class="rounded-lg bg-gradient-to-br from-side to-accent p-5 text-sm text-white"><b class="block uppercase">How it works</b><p class="mt-2">Clients only see time slots inside these hours. Times are converted automatically between your time zone and the business's.</p></section>
  </div>
</form>
<?php app_end();
