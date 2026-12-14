<?php
/* POST: confirms a held slot, and starts payment when the business has Bachs connected. */
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/bachs.php';
$in = json_input();
api_run(str_in($in, 'tenant'), 'book', 12, function (array $t) use ($in) {
    $tid = (int)$t['id'];
    if (str_in($in, 'website') !== '') throw new BookingError('Booking could not be completed.');   // honeypot
    $services = booking_services($tid, (array)($in['services'] ?? []));
    // the hold must be ours and match the request
    $hold = row('SELECT * FROM slot_holds WHERE token = ? AND tenant_id = ? AND expires_at > ?', [str_in($in, 'hold'), $tid, now_utc()]);
    if (!$hold) throw new BookingError('Your reserved time expired. Please pick a time again.');

    $answers = [];
    foreach ($services as $s) {
        if (!$s['form_id']) continue;
        foreach (rows('SELECT * FROM form_fields WHERE form_id = ? AND tenant_id = ? ORDER BY sort_order, id', [$s['form_id'], $tid]) as $f) {
            $v = str_in((array)($in['answers'] ?? []), (string)$f['id']);
            if ($f['required'] && $v === '') throw new BookingError("Please answer: {$f['label']}");
            if ($v !== '') $answers[$f['id']] = [$f['label'], $v];
        }
    }
    [$secret, $toPlatform] = bachs_collector($tid);
    $appt = create_booking($tid, [
        'service_ids' => array_column($services, 'id'), 'provider_id' => (int)$hold['provider_id'], 'start' => $hold['start_at'],
        'name' => trim(str_in($in, 'first') . ' ' . str_in($in, 'last')), 'email' => strtolower(str_in($in, 'email')), 'phone' => str_in($in, 'phone'),
        'location_type' => str_in($in, 'method'), 'answers' => array_values($answers), 'hold_token' => $hold['token'], 'coupon' => str_in($in, 'coupon'), 'online_payment' => $secret !== '' && bachs_supports($t['currency']),
    ]);

    $payUrl = null;
    if ($appt['status'] === 'pending') {
        $ref = 'bk_' . bin2hex(random_bytes(10));
        insert('payments', ['tenant_id' => $tid, 'kind' => 'booking', 'to_platform' => (int)$toPlatform, 'appointment_id' => $appt['id'], 'reference' => $ref, 'amount' => $appt['price_amount'], 'currency' => $appt['currency'], 'created_at' => now_utc()]);
        $payUrl = bachs_checkout($secret, $ref, $appt['client_email'], $appt['client_name'], url('booking/pay_callback.php'), bookie_manage_url($appt), PAYMENT_MINUTES);
        if (!$payUrl) {   // gateway unreachable: keep the booking and let the client pay at the appointment
            q("UPDATE appointments SET status = 'confirmed', expires_at = NULL WHERE id = ?", [$appt['id']]);
            log_event("Bachs unavailable, booking {$appt['reference']} set to pay later", 'warning', $tid);
            booking_announce((int)$appt['id'], 'confirmed');
        }
    }
    return ['reference' => $appt['reference'], 'manage' => bookie_manage_url($appt), 'payUrl' => $payUrl,
        'when' => utc_to_local($appt['start_at'], $t['timezone']), 'saved' => (float)$appt['discount'] > 0 ? money((float)$appt['discount'], $t['currency']) : '', 'payMinutes' => PAYMENT_MINUTES];
});
