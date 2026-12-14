<?php
require __DIR__ . '/lib.php';
require 'includes/payouts.php';
$start = test_start();
$ids = [];
$admins = [];
try {
    [$t, $u] = make_business('Sample Money Co', 'money-owner@example.com');
    $ids[] = $t['id'];
    $tid = (int)$t['id'];
    $service = (int)val('SELECT id FROM services WHERE tenant_id = ? ORDER BY price DESC LIMIT 1', [$tid]);
    $appt = create_booking($tid, ['service_ids' => [$service], 'provider_id' => (int)$u['id'], 'start' => gmdate('Y-m-d 10:00:00', time() + 3 * 86400),
        'name' => 'Sample Client', 'email' => 'money-client@example.com', 'by_team' => true]);
    $pay = insert('payments', ['tenant_id' => $tid, 'kind' => 'booking', 'to_platform' => 1, 'appointment_id' => $appt['id'], 'reference' => 'tst_' . bin2hex(random_bytes(6)),
        'amount' => 3000, 'currency' => 'NGN', 'status' => 'success', 'created_at' => now_utc(), 'paid_at' => now_utc()]);
    ledger_add($tid, 'NGN', 3000, 'payment', $pay);
    ledger_add($tid, 'NGN', 3000, 'payment', $pay);
    check('a payment is only counted once', payout_balances($tid)['NGN']['available'] == 3000);
    check('a payout cannot exceed the balance', payout_request($tid, (int)$u['id'], 'NGN', 3001, 'Sample Bank', 'Sample', '0000000000') !== null);

    $b = sign_in('money-owner@example.com');
    $url = app_url("owner/appointment.php?id={$appt['id']}");
    $c = csrf($b($url));
    $b($url, form($c + ['action' => 'payment', 'payment_status' => 'refunded']));
    check('recording a refund takes it off the balance', (payout_balances($tid)['NGN']['available'] ?? -1) == 0);
    $b($url, form($c + ['action' => 'payment', 'payment_status' => 'paid']));
    check('a recorded refund cannot be silently undone', val('SELECT payment_status FROM appointments WHERE id = ?', [$appt['id']]) === 'refunded' && payout_balances($tid)['NGN']['available'] == 0);
    $b($url, form($c + ['action' => 'payment', 'payment_status' => 'refunded']));
    check('a refund is only taken off once', payout_balances($tid)['NGN']['held'] == 0);

    // the admin deletes the business
    $admins[] = $aid = insert('super_admins', ['name' => 'Sample Admin', 'email' => 'money-admin@example.com', 'password_hash' => password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), 'created_at' => now_utc()]);
    $a = browser();
    $login = app_url('admin/login.php');
    $a($login, form(csrf($a($login)) + ['email' => 'money-admin@example.com', 'password' => TEST_PASSWORD]));
    $list = app_url('admin/tenants.php');
    $ac = csrf($a("$list?delete=$tid"));
    $a($list, form($ac + ['action' => 'delete', 'tenant_id' => $tid, 'id' => $tid, 'confirm_name' => $t['name'], 'reason' => 'Test removal']));
    $row = row('SELECT * FROM tenants WHERE id = ?', [$tid]);
    check('deleting a business marks it deleted', $row && $row['deleted_at'] !== null);
    check('its sign-ins and website are gone', !val('SELECT 1 FROM users WHERE tenant_id = ?', [$tid]) && !val('SELECT 1 FROM storefronts WHERE tenant_id = ?', [$tid]));
    check('bookings, payments and ledger are kept', val('SELECT COUNT(*) FROM appointments WHERE tenant_id = ?', [$tid]) == 1 && val('SELECT COUNT(*) FROM payments WHERE tenant_id = ?', [$tid]) == 1 && val('SELECT COUNT(*) FROM ledger_entries WHERE tenant_id = ?', [$tid]) >= 2);
    check('it no longer shows in the admin list', !str_contains($a($list)['body'], 'Sample Money Co</'));
    check('its website is offline', browser()(tenant_url($t['slug']))['code'] === 404);
    $blocked = false;
    try { q('DELETE FROM tenants WHERE id = ?', [$tid]); } catch (PDOException $ex) { $blocked = true; }
    check('the database refuses to erase a business with money records', $blocked);
} finally {
    test_end($start, $ids);
    foreach ($admins as $id) q('DELETE FROM super_admins WHERE id = ?', [$id]);
}
exit($GLOBALS['fails'] ? 1 : 0);
