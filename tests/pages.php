<?php
/* Every signed-in page opens without errors, for owner, staff and admin. */
require __DIR__ . '/lib.php';
$start = test_start();
$ids = [];
$admins = [];
try {
    [$t, $u] = make_business('Sample Pages Co', 'pages-owner@example.com');
    $ids[] = $t['id'];
    $tid = (int)$t['id'];
    add_user($tid, 'Sample Staff', 'pages-staff@example.com');
    $staffId = (int)val("SELECT id FROM users WHERE email = 'pages-staff@example.com'");
    $service = (int)val('SELECT id FROM services WHERE tenant_id = ? LIMIT 1', [$tid]);
    $appt = create_booking($tid, ['service_ids' => [$service], 'provider_id' => (int)$u['id'], 'start' => gmdate('Y-m-d 10:00:00', time() + 3 * 86400),
        'name' => 'Sample Client', 'email' => 'pages-client@example.com', 'by_team' => true]);
    $admins[] = insert('super_admins', ['name' => 'Sample Admin', 'email' => 'pages-admin@example.com', 'password_hash' => password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), 'created_at' => now_utc()]);

    $open = function (string $who, $get, array $pages) {
        foreach ($pages as $page) {
            $p = $get(app_url($page));
            if (!clean_page($p) || str_contains($p['url'], 'login')) check("$who: $page", false, $p['code'] . ' ' . $p['url']);
        }
        check("$who: " . count($pages) . ' pages open', true);
    };
    $open('owner', sign_in('pages-owner@example.com'), ['owner/', 'owner/appointments.php', "owner/appointment.php?id={$appt['id']}", 'owner/staff.php', "owner/member.php?id=$staffId",
        'owner/clients.php', 'owner/services.php', 'owner/service_edit.php', "owner/service_edit.php?id=$service", 'owner/discounts.php', 'owner/reviews.php', 'owner/forms.php',
        'owner/websites.php', 'owner/editor.php', 'owner/booking_page.php', 'owner/payouts.php', 'owner/activity.php', 'owner/billing.php', 'owner/settings.php']);
    $open('staff', sign_in('pages-staff@example.com'), ['staff/', 'staff/appointments.php', 'staff/availability.php', 'staff/timeoff.php', 'staff/profile.php', 'staff/settings.php']);
    $admin = browser();
    $login = app_url('admin/login.php');
    $admin($login, form(csrf($admin($login)) + ['email' => 'pages-admin@example.com', 'password' => TEST_PASSWORD]));
    $open('admin', $admin, ['admin/', 'admin/tenants.php', "admin/tenant.php?id=$tid", 'admin/users.php', 'admin/subscriptions.php', 'admin/plans.php', 'admin/payments.php',
        'admin/incoming.php', 'admin/payouts.php', 'admin/payment_api.php', 'admin/email.php', 'admin/logs.php', 'admin/security.php']);
    foreach (['', 'login.php', 'signup.php', 'forgot.php', 'terms.php', 'privacy.php'] as $page) {
        $p = browser()(app_url($page));
        if (!clean_page($p)) check("public: $page", false, (string)$p['code']);
    }
    check('public pages open', true);
} finally {
    test_end($start, $ids);
    foreach ($admins as $id) q('DELETE FROM super_admins WHERE id = ?', [$id]);
}
exit($GLOBALS['fails'] ? 1 : 0);
