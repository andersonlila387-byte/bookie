<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/integrations.php';
$u = require_role('owner', 'staff');
$back = $u['role'] === 'owner' ? 'owner/settings.php#connections' : 'staff/settings.php';
$pending = $_SESSION['oauth'] ?? null;
unset($_SESSION['oauth']);
if (!$pending || !hash_equals($pending['state'], get('state')) || get('code') === '') { flash('The connection was cancelled.', 'error'); redirect($back); }
$token = oauth_token_request($pending['provider'], ['grant_type' => 'authorization_code', 'code' => get('code'), 'redirect_uri' => oauth_redirect_uri()]);
if ($token) {
    oauth_save((int)$u['tenant_id'], (int)$u['id'], $pending['provider'], $token);
    log_event(ucfirst($pending['provider']) . ' connected', 'info');
    flash('Connected.');
} else flash('The provider did not accept the connection. Check the client ID, secret and redirect URI.', 'error');
redirect($back);
