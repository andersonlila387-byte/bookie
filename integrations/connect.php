<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/integrations.php';
$u = require_role('owner', 'staff');
$back = $u['role'] === 'owner' ? 'owner/settings.php#connections' : 'staff/settings.php';
$provider = post('provider');
if (!is_post() || !isset(oauth_providers()[$provider]) || !oauth_configured($provider)) redirect($back);
if (post('action') === 'disconnect') {
    q('DELETE FROM integration_accounts WHERE user_id = ? AND provider = ?', [$u['id'], $provider]);
    flash('Disconnected.');
    redirect($back);
}
$_SESSION['oauth'] = ['provider' => $provider, 'state' => bin2hex(random_bytes(20))];
$p = oauth_providers()[$provider];
redirect($p['auth'] . '?' . http_build_query(['response_type' => 'code', 'client_id' => app_config()[$provider]['client_id'],
    'redirect_uri' => oauth_redirect_uri(), 'state' => $_SESSION['oauth']['state']] + $p['extra']));
