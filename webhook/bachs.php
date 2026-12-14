<?php
/* Bachs webhook. ?tenant=slug for a business's own account; no parameter for the platform's account. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/bachs.php';
if (!is_post()) { http_response_code(405); exit; }
$raw = (string)file_get_contents('php://input', false, null, 0, 200000);
$tenant = get('tenant') !== '' ? row('SELECT id FROM tenants WHERE slug = ?', [get('tenant')]) : null;
if (get('tenant') !== '' && !$tenant) { http_response_code(401); exit; }
if (!bachs_signature_ok($raw, bachs_webhook_secret($tenant ? (int)$tenant['id'] : null), $_SERVER)) { http_response_code(401); exit; }

$event = json_decode($raw, true) ?: [];
$type = (string)($event['type'] ?? '');
$checkout = (string)($event['data']['checkout_id'] ?? '');
$payment = $checkout !== '' ? row('SELECT reference, tenant_id, kind, to_platform FROM payments WHERE gateway_id = ?', [$checkout]) : null;
insert('webhook_events', ['tenant_id' => $tenant['id'] ?? null, 'event' => mb_substr($type, 0, 80), 'reference' => mb_substr($payment['reference'] ?? $checkout, 0, 80), 'created_at' => now_utc()]);
// only settle payments that belong to the signer
$mine = $payment && ($tenant ? $payment['kind'] === 'booking' && !$payment['to_platform'] && (int)$payment['tenant_id'] === (int)$tenant['id']
                             : $payment['kind'] === 'subscription' || $payment['to_platform']);
if ($mine && in_array($type, ['collection.succeeded', 'checkout.completed'], true) && !bachs_settle($payment['reference'])) {
    http_response_code(503);   // could not confirm with Bachs yet: ask it to send the event again
    exit;
}
http_response_code(200);
