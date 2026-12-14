<?php
/* Scheduling engine: slot generation, conflict detection, holds and booking transactions.
   Database times are UTC; weekly hours are wall-clock times in the provider's time zone. */
require_once __DIR__ . '/integrations.php';

const SLOT_STEP_MINUTES = 15;
const HOLD_MINUTES = 10;
const PAYMENT_MINUTES = 30;
const BOOK_AHEAD_DAYS = 90;

class BookingError extends RuntimeException {}

function location_labels(): array { return ['in_person' => 'In person', 'phone' => 'Phone call', 'google_meet' => 'Google Meet', 'zoom' => 'Zoom']; }

function provider_timezone(int $providerId): DateTimeZone
{
    return new DateTimeZone((string)val('SELECT COALESCE(u.timezone, t.timezone) FROM users u JOIN tenants t ON t.id = u.tenant_id WHERE u.id = ?', [$providerId]) ?: 'UTC');
}
function local_to_utc(string $local, DateTimeZone $tz): string
{
    return (new DateTime($local, $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}
function utc_to_local(string $utc, string $tz, string $format = 'D, M j Y · g:i A'): string
{
    return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz))->format($format);
}

/** Replaces a provider's weekly hours. $hours: [dayOfWeek => ['09:00','17:00']] */
function save_hours(int $tenantId, int $userId, array $hours): void
{
    q('DELETE FROM availability WHERE tenant_id = ? AND user_id = ?', [$tenantId, $userId]);
    foreach ($hours as $day => [$from, $to]) {
        if ($day < 1 || $day > 7 || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $from) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $to) || $from >= $to) continue;
        insert('availability', ['tenant_id' => $tenantId, 'user_id' => $userId, 'day_of_week' => $day, 'start_time' => $from, 'end_time' => $to]);
    }
}

/** Active services of one business, restricted to $ids. Throws if any id is foreign or inactive. */
function booking_services(int $tenantId, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids || count($ids) > 8) throw new BookingError('Choose at least one service.');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $found = rows("SELECT * FROM services WHERE tenant_id = ? AND is_active = 1 AND id IN ($marks)", [$tenantId, ...$ids]);
    if (count($found) !== count($ids)) throw new BookingError('That service is no longer available.');
    return $found;
}

/** Providers who perform every chosen service. */
function providers_for(int $tenantId, array $serviceIds): array
{
    $marks = implode(',', array_fill(0, count($serviceIds), '?'));
    return rows("SELECT u.id, u.name, u.avatar_url, u.position FROM users u JOIN provider_services ps ON ps.provider_id = u.id
                 WHERE u.tenant_id = ? AND u.is_active = 1 AND u.is_provider = 1 AND u.account_id IS NOT NULL AND ps.service_id IN ($marks)
                 GROUP BY u.id HAVING COUNT(DISTINCT ps.service_id) = ? ORDER BY u.name", [$tenantId, ...$serviceIds, count($serviceIds)]);
}

/** Every period in which the provider cannot be booked, within [from,to) (UTC). */
function busy_periods(int $providerId, string $from, string $to, int $buffer, int $ignoreAppointment = 0, string $ignoreHold = ''): array
{
    $now = now_utc();
    $busy = [];
    $appts = rows("SELECT start_at, end_at FROM appointments WHERE provider_id = ? AND id <> ? AND status <> 'canceled'
                   AND NOT (status = 'pending' AND expires_at IS NOT NULL AND expires_at < ?) AND start_at < ? AND end_at > ?",
                  [$providerId, $ignoreAppointment, $now, $to, $from]);
    foreach ($appts as $a) $busy[] = [gmdate('Y-m-d H:i:s', strtotime($a['start_at']) - $buffer * 60), gmdate('Y-m-d H:i:s', strtotime($a['end_at']) + $buffer * 60)];
    foreach (rows('SELECT start_at, end_at FROM slot_holds WHERE provider_id = ? AND token <> ? AND expires_at > ? AND start_at < ? AND end_at > ?',
                  [$providerId, $ignoreHold, $now, $to, $from]) as $h) $busy[] = [$h['start_at'], $h['end_at']];
    foreach (rows('SELECT start_at, end_at FROM time_off WHERE user_id = ? AND start_at < ? AND end_at > ?', [$providerId, $to, $from]) as $o) $busy[] = [$o['start_at'], $o['end_at']];
    return $busy;
}

function overlaps(string $start, string $end, array $periods): bool
{
    foreach ($periods as [$bs, $be]) if ($start < $be && $end > $bs) return true;
    return false;
}

/** Free start times (UTC) for one provider on one local calendar date. */
function provider_slots(int $tenantId, int $providerId, string $date, int $minutes, int $ignoreAppointment = 0, string $ignoreHold = '', bool $external = true): array
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return [];
    $tz = provider_timezone($providerId);
    $hours = row('SELECT start_time, end_time FROM availability WHERE tenant_id = ? AND user_id = ? AND day_of_week = ?', [$tenantId, $providerId, (int)$d->format('N')]);
    if (!$hours) return [];
    $open = local_to_utc("$date {$hours['start_time']}", $tz);
    $close = local_to_utc("$date {$hours['end_time']}", $tz);
    if (strtotime($open) > time() + BOOK_AHEAD_DAYS * 86400) return [];
    $buffer = (int)val('SELECT buffer_minutes FROM tenants WHERE id = ?', [$tenantId]);
    $busy = busy_periods($providerId, $open, $close, $buffer, $ignoreAppointment, $ignoreHold);
    if ($external) $busy = array_merge($busy, calendar_busy($providerId, $open, $close));
    $slots = [];
    for ($t = strtotime($open); $t + $minutes * 60 <= strtotime($close); $t += SLOT_STEP_MINUTES * 60) {
        if ($t <= time()) continue;
        $s = gmdate('Y-m-d H:i:s', $t);
        if (!overlaps($s, gmdate('Y-m-d H:i:s', $t + $minutes * 60), $busy)) $slots[] = $s;
    }
    return $slots;
}

/** Merged free times across providers: [startUtc => [providerIds]] */
function open_slots(int $tenantId, array $providerIds, string $date, int $minutes): array
{
    $out = [];
    foreach ($providerIds as $pid) foreach (provider_slots($tenantId, (int)$pid, $date, $minutes) as $s) $out[$s][] = (int)$pid;
    ksort($out);
    return $out;
}

/**
 * Runs $fn while holding a row lock on the provider, so two requests for the same provider are serialised.
 * This is what prevents double booking under concurrency.
 */
function with_provider_lock(int $providerId, callable $fn)
{
    $pdo = db();
    // READ COMMITTED so the checks after the lock see bookings committed while we waited
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        q('SELECT id FROM users WHERE id = ? FOR UPDATE', [$providerId]);
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Reserves a slot for a few minutes while the client fills in their details. */
function hold_slot(int $tenantId, array $providerIds, string $start, int $minutes, string $replaceToken = ''): array
{
    if ($replaceToken !== '') q('DELETE FROM slot_holds WHERE token = ? AND tenant_id = ?', [$replaceToken, $tenantId]);
    shuffle($providerIds);
    foreach ($providerIds as $pid) {
        $date = utc_to_local($start, provider_timezone((int)$pid)->getName(), 'Y-m-d');
        if (!in_array($start, provider_slots($tenantId, (int)$pid, $date, $minutes), true)) continue;
        $hold = with_provider_lock((int)$pid, function () use ($tenantId, $pid, $start, $minutes, $date) {
            if (!in_array($start, provider_slots($tenantId, (int)$pid, $date, $minutes, 0, '', false), true)) return null;
            $token = bin2hex(random_bytes(16));
            insert('slot_holds', ['tenant_id' => $tenantId, 'provider_id' => $pid, 'start_at' => $start,
                'end_at' => gmdate('Y-m-d H:i:s', strtotime($start) + $minutes * 60), 'token' => $token,
                'expires_at' => gmdate('Y-m-d H:i:s', time() + HOLD_MINUTES * 60)]);
            return ['token' => $token, 'provider_id' => (int)$pid];
        });
        if ($hold) return $hold;
    }
    throw new BookingError('Sorry, that time was just taken. Please pick another.');
}

/**
 * Creates an appointment. $d: service_ids, provider_id, start (UTC), name, email, phone, location_type,
 * answers [[label,value]], notes, hold_token, online_payment (bool), by_team (bool: may book outside public slots).
 */
function create_booking(int $tenantId, array $d): array
{
    $services = booking_services($tenantId, $d['service_ids']);
    $ids = array_map(fn($s) => (int)$s['id'], $services);
    $minutes = (int)array_sum(array_column($services, 'duration_minutes'));
    $price = (float)array_sum(array_column($services, 'price'));
    $providerId = (int)$d['provider_id'];
    if (!in_array($providerId, array_map(fn($p) => (int)$p['id'], providers_for($tenantId, $ids)), true)) throw new BookingError('That provider does not offer the chosen service.');
    if (trim($d['name']) === '' || !valid_email($d['email'])) throw new BookingError('Enter your name and a valid email address.');

    $allowed = array_intersect(...array_map(fn($s) => explode(',', $s['location_type']), $services)) ?: explode(',', $services[0]['location_type']);
    $location = in_array($d['location_type'] ?? '', $allowed, true) ? $d['location_type'] : reset($allowed);
    $start = $d['start'];
    $end = gmdate('Y-m-d H:i:s', strtotime($start) + $minutes * 60);
    $date = utc_to_local($start, provider_timezone($providerId)->getName(), 'Y-m-d');
    $holdToken = (string)($d['hold_token'] ?? '');
    $byTeam = !empty($d['by_team']);
    $online = !$byTeam && !empty($d['online_payment']) && $price > 0;

    // the calendar lookup is a network call, so it happens before the lock is taken
    if (!$byTeam && overlaps($start, $end, calendar_busy($providerId, $start, $end))) throw new BookingError('Sorry, that time was just taken. Please pick another.');

    $appt = with_provider_lock($providerId, function () use ($tenantId, $providerId, $d, $services, $minutes, &$price, &$online, $start, $end, $date, $holdToken, $byTeam, $location) {
        if ($byTeam) {
            if (overlaps($start, $end, busy_periods($providerId, $start, $end, 0))) throw new BookingError('That provider already has something at this time.');
        } elseif (!in_array($start, provider_slots($tenantId, $providerId, $date, $minutes, 0, $holdToken, false), true)) {
            throw new BookingError('Sorry, that time was just taken. Please pick another.');
        }
        // a discount code is checked and counted inside the lock, so its last use cannot be taken twice
        $code = strtoupper(trim((string)($d['coupon'] ?? '')));
        $discount = 0.0;
        if ($code !== '') {
            $c = row('SELECT * FROM coupons WHERE tenant_id = ? AND code = ? FOR UPDATE', [$tenantId, $code]);
            $today = utc_to_local(now_utc(), (string)val('SELECT timezone FROM tenants WHERE id = ?', [$tenantId]), 'Y-m-d');
            if (!$c || !$c['is_active'] || ($c['expires_on'] && $c['expires_on'] < $today) || ($c['max_uses'] !== null && $c['used'] >= $c['max_uses'])) {
                throw new BookingError('That discount code is not valid.');
            }
            $discount = round(min($price, $c['type'] === 'percent' ? $price * (float)$c['value'] / 100 : (float)$c['value']), 2);
            $price = round($price - $discount, 2);
            $online = $online && $price > 0;
            q('UPDATE coupons SET used = used + 1 WHERE id = ?', [$c['id']]);
        }
        $data = [
            'discount' => $discount, 'coupon_code' => $code ?: null,
            'tenant_id' => $tenantId, 'provider_id' => $providerId, 'service_id' => $services[0]['id'],
            'service_names' => mb_substr(implode(', ', array_column($services, 'name')), 0, 400),
            'reference' => strtoupper(bin2hex(random_bytes(5))), 'manage_token' => bin2hex(random_bytes(24)),
            'client_name' => mb_substr(trim($d['name']), 0, 160), 'client_email' => $d['email'], 'client_phone' => mb_substr((string)($d['phone'] ?? ''), 0, 40),
            'start_at' => $start, 'end_at' => $end, 'status' => $online ? 'pending' : 'confirmed',
            'payment_status' => $price > 0 ? 'unpaid' : 'not_required', 'price_amount' => $price,
            'currency' => (string)val('SELECT currency FROM tenants WHERE id = ?', [$tenantId]), 'location_type' => $location,
            'notes' => mb_substr((string)($d['notes'] ?? ''), 0, 1000),
            'expires_at' => $online ? gmdate('Y-m-d H:i:s', time() + PAYMENT_MINUTES * 60) : null, 'created_at' => now_utc(),
        ];
        $data['id'] = insert('appointments', $data);
        q('INSERT INTO clients (tenant_id, email, name, phone, created_at) VALUES (?,?,?,?,?)
           ON DUPLICATE KEY UPDATE name = VALUES(name), phone = COALESCE(NULLIF(VALUES(phone), \'\'), phone)',
          [$tenantId, strtolower($data['client_email']), $data['client_name'], $data['client_phone'], now_utc()]);
        foreach ($services as $s) insert('appointment_services', ['appointment_id' => $data['id'], 'service_id' => $s['id']]);
        foreach ($d['answers'] ?? [] as [$label, $value]) insert('form_responses', ['tenant_id' => $tenantId, 'appointment_id' => $data['id'], 'label' => $label, 'value' => mb_substr($value, 0, 2000)]);
        if ($holdToken !== '') q('DELETE FROM slot_holds WHERE token = ?', [$holdToken]);
        return $data;
    });

    log_event("Booking {$appt['reference']} created for {$appt['client_name']}", 'info', $tenantId);
    if ($appt['status'] === 'confirmed') booking_announce((int)$appt['id'], 'confirmed');
    return $appt;
}

/** Calendar, email, SMS and in-app notices after a change. $what: confirmed | rescheduled | canceled */
function booking_announce(int $id, string $what): void
{
    $a = row('SELECT a.*, t.name AS business, t.timezone, u.name AS provider, u.email AS provider_email, u.notify_email, u.notify_sms, u.phone AS provider_phone
              FROM appointments a JOIN tenants t ON t.id = a.tenant_id LEFT JOIN users u ON u.id = a.provider_id WHERE a.id = ?', [$id]);
    if (!$a) return;
    if ($what === 'canceled') calendar_remove($a); else { calendar_sync($id); $a['meeting_url'] = val('SELECT meeting_url FROM appointments WHERE id = ?', [$id]); }

    $when = utc_to_local($a['start_at'], $a['timezone']) . ' (' . $a['timezone'] . ')';
    $title = "Booking $what: {$a['service_names']}";
    $body = '<p>Hello ' . e($a['client_name']) . ',</p><p>Your booking with <b>' . e($a['business']) . '</b> is ' . $what . '.</p><p>' . e($a['service_names']) . '<br>' . e($when)
        . ($a['provider'] ? '<br>With ' . e($a['provider']) : '') . '<br>' . e(location_labels()[$a['location_type']] ?? '')
        . ($a['meeting_url'] ? ': <a href="' . e($a['meeting_url']) . '">' . e($a['meeting_url']) . '</a>' : '') . '<br>Reference ' . e($a['reference']) . '</p>';
    send_mail($a['client_email'], "{$a['business']}: $title", mail_template($title, $body, $what === 'canceled' ? '' : 'Manage booking', $what === 'canceled' ? '' : bookie_manage_url($a)), (int)$a['tenant_id'], true);

    $team = rows("SELECT id FROM users WHERE tenant_id = ? AND (role = 'owner' OR id = ?) AND is_active = 1", [$a['tenant_id'], (int)$a['provider_id']]);
    foreach ($team as $m) notify_user((int)$a['tenant_id'], (int)$m['id'], $title, "{$a['client_name']} · $when");
    if ($a['provider_email'] && $a['notify_email']) send_mail($a['provider_email'], $title, mail_template($title, '<p>' . e($a['client_name']) . '<br>' . e($when) . '</p>'), (int)$a['tenant_id'], true);
    if ($a['provider_phone'] && $a['notify_sms']) send_sms($a['provider_phone'], "$title. {$a['client_name']}, $when", (int)$a['tenant_id']);
}

/** Called once a payment is verified. */
function booking_paid(int $appointmentId): void
{
    $a = row('SELECT * FROM appointments WHERE id = ?', [$appointmentId]);
    if (!$a) return;
    q("UPDATE appointments SET payment_status = 'paid', expires_at = NULL WHERE id = ?", [$appointmentId]);
    if ($a['status'] === 'confirmed') return;
    // If the payment window lapsed, the time may now belong to someone else or the booking was released.
    $clash = $a['status'] === 'canceled' || ($a['expires_at'] && $a['expires_at'] < now_utc()
        && overlaps($a['start_at'], $a['end_at'], busy_periods((int)$a['provider_id'], $a['start_at'], $a['end_at'], 0, $appointmentId)));
    if ($clash) {
        log_event("Booking {$a['reference']} was paid after its time was released. Refund or reschedule it.", 'error', (int)$a['tenant_id']);
        foreach (rows("SELECT id FROM users WHERE tenant_id = ? AND role = 'owner'", [$a['tenant_id']]) as $o)
            notify_user((int)$a['tenant_id'], (int)$o['id'], "Paid booking needs attention: {$a['reference']}", 'Payment arrived after the slot was released.');
        return;
    }
    q("UPDATE appointments SET status = 'confirmed' WHERE id = ?", [$appointmentId]);
    booking_announce($appointmentId, 'confirmed');
}

function set_appointment_status(array $appt, string $status): void
{
    if (!in_array($status, ['pending', 'confirmed', 'completed', 'canceled', 'no_show'], true) || $status === $appt['status']) return;
    if ($appt['status'] === 'canceled' && overlaps($appt['start_at'], $appt['end_at'], busy_periods((int)$appt['provider_id'], $appt['start_at'], $appt['end_at'], 0, (int)$appt['id'])))
        throw new BookingError('That time has been taken since the booking was canceled.');
    q('UPDATE appointments SET status = ?, expires_at = NULL WHERE id = ? AND tenant_id = ?', [$status, $appt['id'], $appt['tenant_id']]);
    log_event("Booking {$appt['reference']} marked $status", 'info', (int)$appt['tenant_id']);
    if ($status === 'canceled') booking_announce((int)$appt['id'], 'canceled');
    elseif ($status === 'confirmed') booking_announce((int)$appt['id'], 'confirmed');
}

/** Moves an appointment to a new start (UTC), optionally to another provider. */
function reschedule_appointment(array $appt, string $start, int $providerId, bool $byTeam): void
{
    $minutes = (int)((strtotime($appt['end_at']) - strtotime($appt['start_at'])) / 60);
    $end = gmdate('Y-m-d H:i:s', strtotime($start) + $minutes * 60);
    with_provider_lock($providerId, function () use ($appt, $start, $end, $providerId, $byTeam, $minutes) {
        $date = utc_to_local($start, provider_timezone($providerId)->getName(), 'Y-m-d');
        $free = $byTeam ? !overlaps($start, $end, busy_periods($providerId, $start, $end, 0, (int)$appt['id']))
                        : in_array($start, provider_slots((int)$appt['tenant_id'], $providerId, $date, $minutes, (int)$appt['id'], '', false), true);
        if (!$free) throw new BookingError('That time is not available.');
        q('UPDATE appointments SET start_at = ?, end_at = ?, provider_id = ?, reminder_sent_at = NULL WHERE id = ? AND tenant_id = ?',
          [$start, $end, $providerId, $appt['id'], $appt['tenant_id']]);
    });
    if ($providerId !== (int)$appt['provider_id']) calendar_remove($appt);
    log_event("Booking {$appt['reference']} rescheduled", 'info', (int)$appt['tenant_id']);
    if ($appt['status'] === 'confirmed') booking_announce((int)$appt['id'], 'rescheduled');
}
