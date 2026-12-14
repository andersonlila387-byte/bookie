<?php
/* The link emailed to a client: view, reschedule or cancel without an account. The token is the key. */
require_once __DIR__ . '/../includes/public.php';
require_once __DIR__ . '/../includes/layout.php';

header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
$a = row('SELECT a.*, t.name AS business, t.slug, t.timezone, u.name AS provider FROM appointments a JOIN tenants t ON t.id = a.tenant_id
          LEFT JOIN users u ON u.id = a.provider_id WHERE a.reference = ?', [get('ref')]);
if (!$a || !hash_equals($a['manage_token'], get('token'))) { http_response_code(404); auth_start('Booking', 'Booking not found', 'Check the link in your email.'); auth_end(); exit; }
$self = 'booking/manage.php?ref=' . urlencode($a['reference']) . '&token=' . urlencode($a['manage_token']);
$open = in_array($a['status'], ['pending', 'confirmed'], true) && $a['start_at'] > now_utc();
$minutes = (int)((strtotime($a['end_at']) - strtotime($a['start_at'])) / 60);
$reviewed = (bool)val('SELECT 1 FROM reviews WHERE appointment_id = ?', [$a['id']]);

if (get('ics') === '1') {
    $esc = fn (string $v) => addcslashes(str_replace(["\r", "\n"], ' ', $v), ',;\\');
    $at = fn (string $utc) => gmdate('Ymd\THis\Z', strtotime("$utc UTC"));
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="booking-' . $a['reference'] . '.ics"');
    echo implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Bookie//Booking//EN', 'BEGIN:VEVENT', 'UID:' . $a['reference'] . '@bookie',
        'DTSTAMP:' . $at(now_utc()), 'DTSTART:' . $at($a['start_at']), 'DTEND:' . $at($a['end_at']), 'SUMMARY:' . $esc($a['service_names'] . ' at ' . $a['business']),
        'DESCRIPTION:' . $esc('Reference ' . $a['reference'] . ($a['meeting_url'] ? ' ' . $a['meeting_url'] : '')), 'END:VEVENT', 'END:VCALENDAR']) . "\r\n";
    exit;
}

if (is_post() && post('action') === 'review' && $a['status'] === 'completed' && !$reviewed && rate_limit('manage:' . client_ip(), 20, 600)) {
    csrf_check();
    $rating = (int)post('rating');
    if ($rating < 1 || $rating > 5) flash('Choose from 1 to 5 stars.', 'error');
    else {
        // only the first name is shown on the website
        q('INSERT IGNORE INTO reviews (tenant_id, appointment_id, rating, comment, name, created_at) VALUES (?,?,?,?,?,?)',
          [$a['tenant_id'], $a['id'], $rating, mb_substr(post('comment'), 0, 600), mb_substr(strtok($a['client_name'], ' ') ?: 'Client', 0, 80), now_utc()]);
        flash('Thank you for your review.');
    }
    redirect($self);
}

if (is_post() && $open && post('action') !== 'review' && rate_limit('manage:' . client_ip(), 20, 600)) {
    try {
        if (post('action') === 'cancel') {
            set_appointment_status($a, 'canceled');
            flash('Your booking has been canceled.' . ($a['payment_status'] === 'paid' ? ' Contact the business about your refund.' : ''));
        } elseif (post('action') === 'move') {
            reschedule_appointment($a, post('start'), (int)$a['provider_id'], false);
            flash('Your booking has been moved.');
        }
    } catch (BookingError $ex) { flash($ex->getMessage(), 'error'); }
    redirect($self);
}

$date = get('date');
$slots = $open && $date !== '' && $a['provider_id'] ? provider_slots((int)$a['tenant_id'], (int)$a['provider_id'], $date, $minutes, (int)$a['id']) : [];
auth_start('Your booking', $a['business'], 'Reference ' . $a['reference']);
?>
<div class="rounded-md bg-slate-50 p-4 text-sm">
  <p class="font-bold"><?= e($a['service_names']) ?></p>
  <p><?= e(utc_to_local($a['start_at'], $a['timezone'])) ?> (<?= e($a['timezone']) ?>)</p>
  <p class="text-slate-500">With <?= e($a['provider']) ?> · <?= e(location_labels()[$a['location_type']] ?? '') ?></p>
  <?php if ($a['meeting_url']): ?><p><a class="underline" href="<?= e($a['meeting_url']) ?>" rel="noopener">Join meeting</a></p><?php endif ?>
  <p class="mt-2 flex gap-2"><?= status_badge($a['status']) . status_badge($a['payment_status']) ?></p>
</div>
<?php if ($a['status'] !== 'canceled'): ?><a class="btn-ghost mt-4 w-full" href="<?= e(url($self . '&ics=1')) ?>">Add to calendar</a><?php endif ?>
<?php if ($a['status'] === 'completed' && !$reviewed): ?>
<form method="post" action="<?= e(url($self)) ?>" class="mt-5"><?= csrf_field() ?><input type="hidden" name="action" value="review">
  <h2 class="mb-2 font-bold">How was your visit?</h2>
  <label class="mb-3 block"><span class="label">Rating</span><select class="input" name="rating" required><option value="">Choose…</option><option value="5">★★★★★ Excellent</option><option value="4">★★★★ Good</option><option value="3">★★★ Okay</option><option value="2">★★ Poor</option><option value="1">★ Bad</option></select></label>
  <label class="mb-3 block"><span class="label">Comment (optional). Your first name is shown with it.</span><textarea class="input" name="comment" rows="3" maxlength="600"></textarea></label>
  <button class="btn-primary w-full">Send review</button></form>
<?php endif ?>
<?php if ($open): ?>
<form class="mt-4" method="get"><input type="hidden" name="ref" value="<?= e($a['reference']) ?>"><input type="hidden" name="token" value="<?= e($a['manage_token']) ?>">
  <label class="label" for="d">Move to another day</label><div class="flex gap-2"><input id="d" class="input" type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" required><button class="btn-ghost">Show times</button></div></form>
<?php if ($date !== ''): ?><form method="post" action="<?= e(url($self)) ?>" class="mt-3 grid grid-cols-3 gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="move">
  <?php foreach ($slots as $s): ?><button class="btn-ghost btn-sm" name="start" value="<?= e($s) ?>"><?= e(utc_to_local($s, $a['timezone'], 'g:i A')) ?></button><?php endforeach ?>
  <?php if (!$slots) echo '<p class="col-span-3 text-sm text-slate-500">No free times that day.</p>'; ?></form><?php endif ?>
<form method="post" action="<?= e(url($self)) ?>" class="mt-5" data-confirm="Cancel this booking?"><?= csrf_field() ?><button name="action" value="cancel" class="btn-danger w-full">Cancel booking</button></form>
<?php endif;
auth_end();
