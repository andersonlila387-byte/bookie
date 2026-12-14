<?php
/* One person in several businesses: invite, join with the same password, switch, and stay separated. */
require __DIR__ . '/lib.php';
require_once 'includes/team.php';
$start = test_start();
$ids = [];
$admins = [];
/** A working invite link for a pending member (the emailed one is not readable from here). */
$invite = fn (int $userId) => app_url('invite.php?token=' . make_token($userId, 'invite', 2));
$signup = function (string $email, string $business) {
    $s = browser();
    $c = csrf($s(app_url('signup.php')));
    $s(app_url('signup.php'), form($c + ['business' => $business, 'name' => 'Sample Person', 'email' => $email, 'country' => 'NG', 'password' => TEST_PASSWORD, 'confirm' => TEST_PASSWORD, 'agree' => '1']));
};
try {
    [$a] = make_business('Sample North', 'mem-a@example.com');
    [$b] = make_business('Sample South', 'mem-b@example.com');
    [$c] = make_business('Sample East', 'mem-c@example.com');
    $ids = [$a['id'], $b['id'], $c['id']];
    $owner = sign_in('mem-a@example.com');

    // a new person accepts an invite and sets a password
    check('owner invites a new person', invite_member((int)$a['id'], 'Kemi Sample', 'mem-kemi@example.com', 'staff') === null);
    $ua = (int)val("SELECT id FROM users WHERE tenant_id = ? AND email = 'mem-kemi@example.com'", [$a['id']]);
    check('they are pending until they accept', !val('SELECT account_id FROM users WHERE id = ?', [$ua]) && !account_by_email('mem-kemi@example.com'));
    $g = browser();
    $p = $g($invite($ua));
    $g($p['url'], form(csrf($p) + ['password' => TEST_PASSWORD, 'confirm' => TEST_PASSWORD]));
    check('accepting creates their sign-in', account_by_email('mem-kemi@example.com') && val('SELECT account_id FROM users WHERE id = ?', [$ua]));
    check('the same person cannot be added twice', invite_member((int)$a['id'], 'Kemi Sample', 'mem-kemi@example.com', 'staff') !== null);

    // a second business invites the same email
    check('a second business can invite the same email', invite_member((int)$b['id'], 'Kemi Sample', 'mem-kemi@example.com', 'owner') === null);
    $ub = (int)val("SELECT id FROM users WHERE tenant_id = ? AND email = 'mem-kemi@example.com'", [$b['id']]);
    $k = sign_in('mem-kemi@example.com');
    check('a pending invite gives no access yet', !str_contains($k(app_url('staff/'))['body'], 'Switch business'));
    $g = browser();
    $link = $invite($ub);
    $p = $g($link);
    check('they are asked for the password they have', str_contains($p['body'], 'already have a Bookie sign-in') && !str_contains($p['body'], 'New password'), substr(strip_tags($p['body']), 0, 200));
    $g($link, form(csrf($p) + ['password' => 'Wrong#Pass123']));
    check('a wrong password does not join', !val('SELECT account_id FROM users WHERE id = ?', [$ub]));
    $p = $g($link);
    $g($link, form(csrf($p) + ['password' => TEST_PASSWORD]));
    check('the right password joins, with one account', val('SELECT COUNT(DISTINCT account_id) FROM users WHERE id IN (?,?) AND account_id IS NOT NULL', [$ua, $ub]) == 1 && val("SELECT COUNT(*) FROM accounts WHERE email = 'mem-kemi@example.com'") == 1);

    // switching
    $k = sign_in('mem-kemi@example.com');
    $p = $k(app_url('staff/'));
    check('the menu offers the other business', str_contains($p['body'], 'Switch business') && str_contains($p['body'], 'Sample South'));
    $k(app_url('switch.php'), form(csrf($p) + ['membership' => $ub]));
    $p = $k(app_url('owner/'));
    check('switching opens it with their role there', clean_page($p) && !str_contains($p['url'], 'staff') && str_contains($p['body'], 'Sample South'), $p['url']);
    $uc = (int)val("SELECT id FROM users WHERE tenant_id = ?", [$c['id']]);
    $k(app_url('switch.php'), form(csrf($p) + ['membership' => $uc]));
    check('they cannot switch into a business they do not belong to', !str_contains($k(app_url('owner/'))['body'], 'Sample East'));
    $p = $k(app_url('owner/staff.php'));
    check('each business sees only its own team', !str_contains($p['body'], 'mem-a@example.com') && !str_contains($p['body'], 'mem-c@'));
    $k(app_url('switch.php'), form(csrf($k(app_url('owner/'))) + ['membership' => $ua]));
    check('back in the first business they are staff again', str_contains($k(app_url('owner/'))['url'], 'staff'));
    check('next sign-in opens the business used last', str_contains(sign_in('mem-kemi@example.com')(app_url('staff/'))['body'], 'Sample North'));

    // leaving one business keeps the other
    q('UPDATE users SET is_active = 0 WHERE id = ?', [$ua]);
    $p = sign_in('mem-kemi@example.com')(app_url('owner/'));
    check('deactivated in one, they still reach the other', str_contains($p['body'], 'Sample South') && !str_contains($p['body'], 'Switch business'));
    q('UPDATE users SET is_active = 1 WHERE id = ?', [$ua]);

    // one password everywhere
    $p = $k(app_url('staff/settings.php'));
    $k(app_url('staff/settings.php'), form(csrf($p) + ['action' => 'password', 'current' => TEST_PASSWORD, 'password' => 'Changed#Pass2026', 'confirm' => 'Changed#Pass2026']));
    check('a password change applies to every business', password_verify('Changed#Pass2026', account_by_email('mem-kemi@example.com')['password_hash']));

    // an owner deletes a business that has money records
    q("INSERT INTO payments (tenant_id, kind, to_platform, reference, amount, currency, status, created_at) VALUES (?, 'booking', 0, ?, 100, 'NGN', 'success', ?)", [$a['id'], 'mem_' . bin2hex(random_bytes(5)), now_utc()]);
    $p = $owner(app_url('owner/settings.php'));
    $owner(app_url('owner/settings.php'), form(csrf($p) + ['action' => 'delete', 'confirm_name' => $a['name'], 'current' => TEST_PASSWORD]));
    check('an owner can delete a business with payment records', val('SELECT deleted_at FROM tenants WHERE id = ?', [$a['id']]) !== null && val('SELECT COUNT(*) FROM payments WHERE tenant_id = ?', [$a['id']]) == 1);
    check('the person who works elsewhere keeps their sign-in', (bool)account_by_email('mem-kemi@example.com'));
    check('a person with no business left is removed', !account_by_email('mem-a@example.com'));

    // sign-up still refuses an existing email, but not a merely invited one
    $signup('mem-kemi@example.com', 'Sample Twice');
    check('sign-up refuses an email that has an account', !val("SELECT 1 FROM tenants WHERE name = 'Sample Twice'"));
    invite_member((int)$c['id'], 'New Person', 'mem-new@example.com', 'staff');
    $signup('mem-new@example.com', 'Sample Own');
    $own = val("SELECT id FROM tenants WHERE name = 'Sample Own'");
    if ($own) $ids[] = $own;
    check('an invited person can still open their own business', (bool)$own);
} finally {
    q("DELETE FROM rate_limits WHERE id > ?", [$start['rate_limits']]);
    test_end($start, $ids);
}
exit($GLOBALS['fails'] ? 1 : 0);
