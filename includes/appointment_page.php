<?php
/* View / edit one appointment. Used by owner (all, plus new bookings) and staff (own only).
   Expects $u, $tid, $tz; $area = 'owner' | 'staff'. */
$id = (int)get('id');
$self = "$area/appointment.php" . ($id ? "?id=$id" : '');
$appt = null;
if ($id) {
    $appt = row('SELECT * FROM appointments WHERE id = ? AND tenant_id = ?' . ($area === 'staff' ? ' AND provider_id = ' . (int)$u['id'] : ''), [$id, $tid]);
    if (!$appt) { flash('Appointment not found.', 'error'); redirect("$area/appointments.php"); }
} elseif ($area !== 'owner') redirect("$area/appointments.php");

if (is_post()) {
    try {
        $action = post('action');
        if ($action === 'create') {
            $providerId = (int)post('provider_id');
            $start = local_to_utc(post('date') . ' ' . post('time'), provider_timezone($providerId));
            $new = create_booking($tid, ['service_ids' => post_list('services'), 'provider_id' => $providerId, 'start' => $start, 'name' => post('name'), 'email' => strtolower(post('email')),
                'phone' => post('phone'), 'location_type' => post('location_type'), 'notes' => post('notes'), 'by_team' => true]);
            flash('Booking created.');
            redirect("owner/appointment.php?id={$new['id']}");
        }
        if ($action === 'status') { set_appointment_status($appt, post('status')); flash('Status updated.'); }
        if ($action === 'payment' && $area === 'owner' && in_array(post('payment_status'), ['unpaid', 'paid', 'refunded', 'not_required'], true)) {
            require_once __DIR__ . '/payouts.php';
            if (post('payment_status') !== 'refunded' && ledger_refunded($id)) throw new BookingError('A refund was already taken off your balance for this booking.');
            q('UPDATE appointments SET payment_status = ? WHERE id = ? AND tenant_id = ?', [post('payment_status'), $id, $tid]);
            if (post('payment_status') === 'refunded' && ledger_refund($tid, $id)) log_event("Refund of booking {$appt['reference']} taken off the held balance", 'info', $tid);
            log_event("Booking {$appt['reference']} payment marked " . post('payment_status'), 'info', $tid);
            flash('Payment status updated.');
        }
        if ($action === 'reschedule') {
            $providerId = $area === 'staff' ? (int)$u['id'] : (int)post('provider_id');
            if (!val('SELECT 1 FROM users WHERE id = ? AND tenant_id = ?', [$providerId, $tid])) throw new BookingError('Choose a provider.');
            reschedule_appointment($appt, local_to_utc(post('date') . ' ' . post('time'), provider_timezone($providerId)), $providerId, true);
            flash('Appointment moved.');
        }
        if ($action === 'details') {
            if (!valid_email(post('email')) || post('name') === '') throw new BookingError('Enter a name and valid email.');
            q('UPDATE appointments SET client_name = ?, client_email = ?, client_phone = ?, notes = ?, meeting_url = ? WHERE id = ? AND tenant_id = ?',
              [post('name'), strtolower(post('email')), post('phone'), post('notes'), filter_var(post('meeting_url'), FILTER_VALIDATE_URL) && str_starts_with(post('meeting_url'), 'http') ? post('meeting_url') : null, $id, $tid]);
            flash('Details saved.');
        }
    } catch (BookingError $ex) { flash($ex->getMessage(), 'error'); }
    catch (Exception $ex) { flash('Check the date and time.', 'error'); }
    redirect($self);
}

$providers = rows('SELECT id, name FROM users WHERE tenant_id = ? AND is_active = 1 AND is_provider = 1 ORDER BY name', [$tid]);
$providerOptions = array_column($providers, 'name', 'id');

if (!$appt) {
    $services = rows('SELECT id, name, duration_minutes, price FROM services WHERE tenant_id = ? AND is_active = 1 ORDER BY name', [$tid]);
    app_start($area, 'New booking', "Times in $tz");
    ?>
    <form method="post" class="card grid max-w-2xl gap-x-4 p-6 sm:grid-cols-2"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <fieldset class="mb-4 sm:col-span-2"><legend class="label">Services</legend><div class="grid gap-2 sm:grid-cols-2">
        <?php foreach ($services as $s): ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="services[]" value="<?= $s['id'] ?>"> <?= e($s['name']) ?> <span class="text-xs text-slate-400"><?= $s['duration_minutes'] ?> min</span></label><?php endforeach ?></div></fieldset>
      <label class="mb-4"><span class="label">Provider</span><select class="input" name="provider_id"><?= options_html($providerOptions, (string)$u['id']) ?></select></label>
      <label class="mb-4"><span class="label">Method</span><select class="input" name="location_type"><?= options_html(location_labels(), 'in_person') ?></select></label>
      <?= field('Date', 'date', 'date', utc_to_local(now_utc(), $tz, 'Y-m-d'), 'required') . field('Time', 'time', 'time', '10:00', 'required') ?>
      <?= field('Client name', 'name', 'text', '', 'required') . field('Client email', 'email', 'email', '', 'required') . field('Phone', 'phone') . field('Notes', 'notes') ?>
      <div class="sm:col-span-2"><button class="btn-primary">Create booking</button></div>
    </form>
    <?php
    app_end();
    return;
}

$ptz = provider_timezone((int)$appt['provider_id'])->getName();
$answers = rows('SELECT label, value FROM form_responses WHERE appointment_id = ? AND tenant_id = ?', [$id, $tid]);
app_start($area, 'Booking ' . $appt['reference'], $appt['service_names'], '<a class="btn-ghost" href="' . url("$area/appointments.php") . '">Back</a>');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <div class="space-y-5 lg:col-span-2">
    <section class="card-pad"><p class="text-xl font-bold"><?= e(utc_to_local($appt['start_at'], $tz)) ?></p>
      <p class="mt-1 text-sm text-slate-500"><?= (strtotime($appt['end_at']) - strtotime($appt['start_at'])) / 60 ?> minutes · <?= e(location_labels()[$appt['location_type']] ?? '') ?> · <?= money((float)$appt['price_amount'], $appt['currency']) ?></p>
      <p class="mt-3 flex gap-2"><?= status_badge($appt['status']) . status_badge($appt['payment_status']) ?></p>
      <?php if ($appt['meeting_url']): ?><p class="mt-2 text-sm"><a class="underline" href="<?= e($appt['meeting_url']) ?>" target="_blank" rel="noopener">Join meeting</a></p><?php endif ?>
    </section>
    <form method="post" class="card grid gap-x-4 p-5 sm:grid-cols-2"><?= csrf_field() ?><input type="hidden" name="action" value="details">
      <?= field('Client name', 'name', 'text', $appt['client_name'], 'required') . field('Email', 'email', 'email', $appt['client_email'], 'required') . field('Phone', 'phone', 'text', (string)$appt['client_phone']) . field('Meeting link', 'meeting_url', 'url', (string)$appt['meeting_url']) ?>
      <label class="mb-4 sm:col-span-2"><span class="label">Notes</span><textarea class="input" name="notes" rows="3"><?= e($appt['notes']) ?></textarea></label>
      <div><button class="btn-primary">Save details</button></div>
    </form>
    <?php if ($answers): ?><section class="card-pad"><h3 class="card-title mb-2">Intake answers</h3><?php foreach ($answers as $r) echo '<p class="text-sm"><b>' . e($r['label']) . ':</b> ' . e($r['value']) . '</p>'; ?></section><?php endif ?>
  </div>
  <div class="space-y-5">
    <section class="card-pad"><h3 class="card-title mb-3">Status</h3>
      <form method="post" class="flex flex-wrap gap-2" data-confirm="Change the status of this booking?"><?= csrf_field() ?><input type="hidden" name="action" value="status">
        <?php foreach (['confirmed' => 'Confirm', 'completed' => 'Completed', 'no_show' => 'No show', 'canceled' => 'Cancel booking'] as $s => $label) if ($s !== $appt['status']): ?>
          <button name="status" value="<?= $s ?>" class="<?= $s === 'canceled' ? 'btn-danger' : 'btn-ghost' ?> btn-sm"><?= $label ?></button><?php endif ?>
      </form>
      <?php if ($area === 'owner'): ?><form method="post" class="mt-4 flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="payment">
        <select class="input" name="payment_status" aria-label="Payment status"><?= options_html(['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded', 'not_required' => 'Free'], $appt['payment_status']) ?></select><button class="btn-ghost">Save</button></form><?php endif ?>
    </section>
    <form method="post" class="card-pad"><?= csrf_field() ?><input type="hidden" name="action" value="reschedule"><h3 class="card-title mb-3">Reschedule</h3>
      <?php if ($area === 'owner'): ?><label class="mb-4 block"><span class="label">Provider</span><select class="input" name="provider_id"><?= options_html($providerOptions, (string)$appt['provider_id']) ?></select></label><?php endif ?>
      <?= field('Date', 'date', 'date', utc_to_local($appt['start_at'], $ptz, 'Y-m-d'), 'required') . field('Time (' . $ptz . ')', 'time', 'time', utc_to_local($appt['start_at'], $ptz, 'H:i'), 'required') ?>
      <button class="btn-primary">Move booking</button>
    </form>
  </div>
</div>
<?php app_end();
