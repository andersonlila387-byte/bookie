<?php
/* Moves a signed-in person to another business they belong to. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = require_role('owner', 'staff');   // checks the form token on POST
if (!is_post() || !empty($_SESSION['impersonator'])) redirect(home_path($u['role']));

foreach (memberships((int)$u['account_id']) as $m) {
    if ((int)$m['id'] !== (int)post('membership') || !can_use($m)) continue;
    login_user($m);
    log_event('Switched business', 'info', (int)$m['tenant_id'], (int)$m['id']);
    flash("You are now in {$m['tenant_name']}.");
    redirect($m['role'] === 'owner' && !$m['onboarded'] ? 'onboarding/' : home_path($m['role']));
}
flash('You cannot open that business.', 'error');
redirect(home_path($u['role']));
