<?php
require __DIR__ . '/lib.php';
require 'includes/totp.php';
$start = test_start();
$ids = [];
$admins = [];
$oldSignupPages = null;
try {
    [$t, $u] = make_business('Sample Feature Co', 'feat-owner@example.com');
    $ids[] = $t['id'];
    $tid = (int)$t['id'];
    $slug = $t['slug'];
    $service = row('SELECT * FROM services WHERE tenant_id = ? ORDER BY price DESC LIMIT 1', [$tid]);
    $price = (float)$service['price'];
    $owner = sign_in('feat-owner@example.com');

    // discount codes through the real booking form
    $oc = csrf($owner(app_url('owner/discounts.php')));
    $owner(app_url('owner/discounts.php'), form($oc + ['action' => 'create', 'code' => 'half 50!', 'type' => 'percent', 'value' => '50', 'max_uses' => '1']));
    check('owner creates a discount code', (bool)val("SELECT 1 FROM coupons WHERE tenant_id = ? AND code = 'HALF50'", [$tid]));

    $guest = browser();
    $json = ['Content-Type: application/json'];
    $api = tenant_url($slug, 'api/');
    $book = function (string $time, string $coupon) use ($guest, $api, $json, $slug, $service, $u) {
        $start = gmdate("Y-m-d $time", time() + 4 * 86400);
        $hold = json_decode($guest($api . 'hold.php', json_encode(['tenant' => $slug, 'services' => [(int)$service['id']], 'provider' => (int)$u['id'], 'start' => $start]), false, $json)['body'], true);
        return json_decode($guest($api . 'book.php', json_encode(['tenant' => $slug, 'services' => [(int)$service['id']], 'hold' => $hold['token'] ?? '', 'first' => 'Ada', 'last' => 'Sample',
            'email' => 'feat-client@example.com', 'phone' => '0800', 'coupon' => $coupon]), false, $json)['body'], true);
    };
    $r = $book('10:00:00', 'WRONG');
    check('a wrong code is refused', str_contains($r['error'] ?? '', 'not valid'), json_encode($r));
    $r = $book('09:00:00', 'half50');
    $appt = row('SELECT * FROM appointments WHERE tenant_id = ?', [$tid]);
    check('booking on the business address works with the code', !empty($r['reference']) && $appt && (float)$appt['price_amount'] == $price / 2 && (float)$appt['discount'] == $price / 2, json_encode($r));
    $r = $book('11:00:00', 'HALF50');
    check('a used-up code is refused', str_contains($r['error'] ?? '', 'not valid'), json_encode($r));

    // clients
    $c = row('SELECT * FROM clients WHERE tenant_id = ?', [$tid]);
    check('the client is added to the client list', $c && $c['email'] === 'feat-client@example.com' && $c['name'] === 'Ada Sample');
    $owner(app_url('owner/clients.php'), form($oc + ['id' => $c['id'], 'notes' => '=SUM(1) prefers mornings']));
    $p = $owner(app_url("owner/clients.php?id={$c['id']}"));
    check('notes and history show', clean_page($p) && str_contains($p['body'], 'prefers mornings') && str_contains($p['body'], e($service['name'])));
    check('export is safe for spreadsheets', str_contains($owner(app_url('owner/clients.php?export=csv'))['body'], "'=SUM(1)"));

    // calendar file and review
    $manage = bookie_manage_url($appt);
    check('booking link is on the business address', str_starts_with($manage, tenant_url($slug, 'manage?')));
    $p = $guest($manage);
    check('client booking page opens', clean_page($p) && str_contains($p['body'], 'Add to calendar'), (string)$p['code']);
    $ics = $guest("$manage&ics=1");
    check('calendar file downloads', str_contains($ics['body'], 'BEGIN:VEVENT') && str_contains($ics['head'], 'text/calendar'));
    check('no review before the visit', !str_contains($p['body'], 'How was your visit'));
    q("UPDATE appointments SET status = 'completed' WHERE id = ?", [$appt['id']]);
    $p = $guest($manage);
    $guest($manage, form(csrf($p) + ['action' => 'review', 'rating' => '5', 'comment' => 'Lovely <script>']));
    check('client leaves a review', val('SELECT rating FROM reviews WHERE tenant_id = ?', [$tid]) == 5);
    $home = $guest(tenant_url($slug))['body'];
    check('review shows on the website, made harmless', str_contains($home, 'Lovely &lt;script&gt;') && str_contains($home, '<cite>Ada</cite>'));
    $owner(app_url('owner/reviews.php'), form($oc + ['id' => val('SELECT id FROM reviews WHERE tenant_id = ?', [$tid])]));
    check('owner can hide a review', !str_contains($guest(tenant_url($slug))['body'], 'Lovely'));
    foreach (['owner/reviews.php', 'owner/discounts.php', 'owner/clients.php', 'owner/'] as $x) check("$x opens", clean_page($owner(app_url($x))));

    // terms and headers
    foreach (['terms', 'privacy'] as $x) check("/$x opens", clean_page($guest(app_url("$x.php"))));
    $p = $guest(app_url('login.php'));
    check('security headers are sent', str_contains($p['head'], "frame-ancestors 'self'") && str_contains($p['head'], 'X-Frame-Options') === false || str_contains($p['head'], 'Content-Security-Policy'));
    check('booking pages may be embedded', str_contains($guest(tenant_url($slug))['head'], 'frame-ancestors *'));
    check('the manage page may not be embedded', str_contains($guest($manage)['head'], "X-Frame-Options: DENY") && str_contains($guest($manage)['head'], "frame-ancestors 'self'"));
    $s = browser();
    $sc = csrf($s(app_url('signup.php')));
    $sign = $sc + ['business' => 'Sample Terms Co', 'name' => 'Sample Person', 'email' => 'feat-terms@example.com', 'country' => 'NG', 'password' => TEST_PASSWORD, 'confirm' => TEST_PASSWORD];
    $s(app_url('signup.php'), form($sign));
    check('sign-up needs the terms accepted', !val("SELECT 1 FROM users WHERE email = 'feat-terms@example.com'"));
    $s(app_url('signup.php'), form($sign + ['agree' => '1']));
    $new = row("SELECT * FROM users WHERE email = 'feat-terms@example.com'");
    check('acceptance is recorded', $new && account_by_email('feat-terms@example.com')['terms_accepted_at'] !== null);
    if ($new) $ids[] = $new['tenant_id'];

    // admin two-step
    check('codes match the published test values', totp_code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59) === '287082' && totp_code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1111111109) === '081804');
    $admins[] = $aid = insert('super_admins', ['name' => 'Sample Admin', 'email' => 'feat-admin@example.com', 'password_hash' => password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), 'created_at' => now_utc()]);
    $login = app_url('admin/login.php');
    $creds = ['email' => 'feat-admin@example.com', 'password' => TEST_PASSWORD];
    $a = browser();
    $a($login, form(csrf($a($login)) + $creds));
    $sec = app_url('admin/security.php');
    $p = $a($sec);
    preg_match('/data-totp-key>([A-Z2-7 ]+)</', $p['body'], $m);
    $secret = str_replace(' ', '', $m[1] ?? '');
    check('admin is shown a setup key', strlen($secret) === 32);
    $a($sec, form(csrf($p) + ['action' => '2fa_on', 'current' => TEST_PASSWORD, 'code' => '000000']));
    check('a wrong code does not turn it on', !val('SELECT totp_secret FROM super_admins WHERE id = ?', [$aid]));
    $a($sec, form(csrf($p) + ['action' => '2fa_on', 'current' => TEST_PASSWORD, 'code' => totp_code($secret, time())]));
    check('the right code turns it on', (bool)val('SELECT totp_secret FROM super_admins WHERE id = ?', [$aid]));
    $b = browser();
    $p = $b($login, form(csrf($b($login)) + $creds));
    check('password alone is no longer enough', str_contains($p['body'], 'authenticator') && str_contains($b($sec)['url'], 'login'));
    $p = $b($login);
    $p = $b($login, form(csrf($p) + ['action' => 'code', 'code' => totp_code($secret, time())]));
    check('the code completes the sign-in', str_contains($b($sec)['body'], 'Two-step sign-in'));
} finally {
    q("DELETE FROM rate_limits WHERE bucket LIKE 'signup:%' AND id > ?", [$start['rate_limits']]);
    test_end($start, $ids);
    foreach ($admins as $id) q('DELETE FROM super_admins WHERE id = ?', [$id]);
}
exit($GLOBALS['fails'] ? 1 : 0);
