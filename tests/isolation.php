<?php
/* One business must never reach another's records, and the main flows still work. */
require __DIR__ . '/lib.php';
require_once 'includes/money.php';
$start = test_start();
$ids = [];
$rates = val("SELECT value FROM platform_settings WHERE name = 'rates'");
try {
    [$a, $au] = make_business('Sample Alpha', 'iso-a@example.com');
    [$b, $bu] = make_business('Sample Beta', 'iso-b@example.com');
    $ids = [$a['id'], $b['id']];
    $service = (int)val('SELECT id FROM services WHERE tenant_id = ? LIMIT 1', [$a['id']]);
    $appt = create_booking((int)$a['id'], ['service_ids' => [$service], 'provider_id' => (int)$au['id'], 'start' => gmdate('Y-m-d 10:00:00', time() + 5 * 86400),
        'name' => 'Private Client', 'email' => 'iso-client@example.com', 'by_team' => true]);
    $client = (int)val('SELECT id FROM clients WHERE tenant_id = ?', [$a['id']]);
    $sf = (int)val('SELECT id FROM storefronts WHERE tenant_id = ?', [$a['id']]);

    $other = sign_in('iso-b@example.com');
    foreach (["owner/appointment.php?id={$appt['id']}", "owner/clients.php?id=$client", 'owner/clients.php', 'owner/appointments.php', 'owner/', "owner/editor.php?site=$sf", 'owner/reviews.php'] as $page) {
        $p = $other(app_url($page));
        check("another business sees nothing private on $page", !str_contains($p['body'], 'Private Client') && !str_contains($p['body'], 'iso-client@') && !str_contains($p['body'], 'Sample Alpha, booked'));
    }
    $c = csrf($other(app_url('owner/discounts.php')));
    $other(app_url('owner/clients.php'), form($c + ['id' => $client, 'notes' => 'changed by another']));
    $other(app_url("owner/appointment.php?id={$appt['id']}"), form($c + ['action' => 'status', 'status' => 'canceled']));
    $other(app_url('owner/websites.php'), form($c + ['action' => 'rename', 'id' => $sf, 'name' => 'Taken']));
    check('another business cannot change them', !val('SELECT notes FROM clients WHERE id = ?', [$client]) && val('SELECT status FROM appointments WHERE id = ?', [$appt['id']]) === 'confirmed' && val('SELECT name FROM storefronts WHERE id = ?', [$sf]) === 'Sample Alpha');

    add_user((int)$a['id'], 'Sample Staff', 'iso-staff@example.com');
    $staff = sign_in('iso-staff@example.com');
    $blocked = true;
    foreach (['owner/', 'owner/clients.php', 'owner/discounts.php', "owner/editor.php?site=$sf"] as $page) $blocked = $blocked && $staff(app_url($page), null, false)['code'] !== 200;
    check('staff are not let into owner pages', $blocked);
    check('signed-out visitors are sent to sign in', str_contains(browser()(app_url('owner/clients.php'))['url'], 'login'));

    // a booking for another business's service or provider is refused
    $refused = 0;
    foreach ([[$service, (int)$bu['id']], [$service, (int)$au['id']]] as [$s, $p]) {
        try { create_booking((int)$b['id'], ['service_ids' => [$s], 'provider_id' => $p, 'start' => gmdate('Y-m-d 11:00:00', time() + 5 * 86400), 'name' => 'X', 'email' => 'x@example.com', 'by_team' => true]); }
        catch (BookingError $ex) { $refused++; }
    }
    check('booking across businesses is refused', $refused === 2);
    $taken = false;
    try { create_booking((int)$a['id'], ['service_ids' => [$service], 'provider_id' => (int)$au['id'], 'start' => $appt['start_at'], 'name' => 'Y', 'email' => 'y@example.com', 'by_team' => true]); }
    catch (BookingError $ex) { $taken = true; }
    check('the same time cannot be booked twice', $taken);

    q("REPLACE INTO platform_settings (name, value, updated_at) VALUES ('rates', ?, ?)", [json_encode(['NGN' => 2000]), now_utc()]);
    saved_rates(true);
    check('saved exchange rates are used', convert_money(1, 'USD', 'NGN') == 2000.0);
} finally {
    if ($rates === false) q("DELETE FROM platform_settings WHERE name = 'rates'");
    else q("UPDATE platform_settings SET value = ? WHERE name = 'rates'", [$rates]);
    test_end($start, $ids);
}
exit($GLOBALS['fails'] ? 1 : 0);
