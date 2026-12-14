<?php
require __DIR__ . '/../includes/staff.php';
$zone = new DateTimeZone($tz);
if (is_post()) {
    if (post('action') === 'remove') {
        q('DELETE FROM time_off WHERE id = ? AND user_id = ?', [(int)post('id'), $uid]);
        flash('Time off removed.');
    } else {
        $date = post('date');
        $end = post('end_date') ?: $date;
        $all = post('all_day') === '1';
        $from = $all ? '00:00' : post('from');
        $to = $all ? '23:59' : post('to');
        $valid = fn($v, $f) => ($d = DateTime::createFromFormat("!$f", $v)) && $d->format($f) === $v;
        if (!$valid($date, 'Y-m-d') || !$valid($end, 'Y-m-d') || !$valid($from, 'H:i') || !$valid($to, 'H:i') || "$date $from" >= "$end $to") {
            flash('Check the dates and times.', 'error');
        } else {
            insert('time_off', ['tenant_id' => $tid, 'user_id' => $uid, 'start_at' => local_to_utc("$date $from", $zone),
                'end_at' => local_to_utc($all ? "$end 23:59:59" : "$end $to", $zone), 'all_day' => $all ? 1 : 0, 'reason' => mb_substr(post('reason'), 0, 255)]);
            log_event("Time off added: $date", 'info', $tid);
            flash('Date blocked. Existing bookings in that period are not changed, so check your appointments.');
        }
    }
    redirect('staff/timeoff.php');
}
$list = rows('SELECT * FROM time_off WHERE user_id = ? AND end_at >= ? ORDER BY start_at', [$uid, now_utc()]);
app_start('staff', 'Time Off', 'Block dates and times from your booking schedule');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <form method="post" class="card self-start p-5"><?= csrf_field() ?><h3 class="card-title mb-4">Add Exception</h3>
    <?= field('Date', 'date', 'date', '', 'required min="' . date('Y-m-d') . '"') . field('Until (optional)', 'end_date', 'date') ?>
    <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="all_day" value="1" checked onchange="document.getElementById('times').classList.toggle('hidden', this.checked)"> All Day</label>
    <div id="times" class="hidden grid-cols-2 gap-3 [&:not(.hidden)]:grid"><?= field('From', 'from', 'time', '09:00') . field('To', 'to', 'time', '12:00') ?></div>
    <?= field('Note / reason', 'reason', 'text', '', 'placeholder="e.g. Dentist appointment"') ?>
    <button class="btn-primary w-full">Block Date</button></form>
  <section class="card lg:col-span-2"><div class="card-head"><h3 class="card-title">Upcoming Time Off</h3></div>
    <?php foreach ($list as $o): ?><div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm"><span class="mr-auto"><b><?= e(utc_to_local($o['start_at'], $tz, $o['all_day'] ? 'D, M j Y' : 'D, M j · g:i A')) ?></b> to <?= e(utc_to_local($o['end_at'], $tz, $o['all_day'] ? 'D, M j Y' : 'D, M j · g:i A')) ?><span class="block text-xs text-slate-500"><?= e($o['reason']) ?></span></span>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button name="action" value="remove" class="btn-danger btn-sm">Remove</button></form></div><?php endforeach ?>
    <?php if (!$list) echo '<p class="empty">No upcoming time off scheduled.</p>'; ?></section>
</div>
<?php app_end();
