<?php
/* Bachs (bachs.io) hosted checkout. Sandbox and live differ only by the key; amounts are decimal strings. */
require_once __DIR__ . '/integrations.php';

/** Currencies Bachs can collect. Anything else is paid at the appointment (bookings) or billed in USD (plans). */
const BACHS_CURRENCIES = ['USD', 'NGN', 'GHS', 'KES', 'MWK', 'RWF', 'TZS', 'UGX', 'XAF', 'XOF', 'ZMW'];
function bachs_supports(string $currency): bool { return in_array($currency, BACHS_CURRENCIES, true); }

function bachs_secret_for(int $tenantId): string
{
    return decrypt_secret((string)val('SELECT bachs_secret FROM tenants WHERE id = ?', [$tenantId]));
}
/** The platform's own Bachs account: saved in Admin > Payment API, else from config.php. Keys come back decrypted. */
function bachs_platform(bool $refresh = false): array
{
    static $s = null;
    if ($s === null || $refresh) {
        $saved = val("SELECT value FROM platform_settings WHERE name = 'bachs'");
        if ($saved) {
            $s = json_decode($saved, true) + ['source' => 'admin'];
            $s['secret'] = decrypt_secret($s['secret']);
            $s['webhook'] = decrypt_secret($s['webhook']);
        } else {
            $c = app_config()['bachs'] ?? [];
            $s = ['secret' => (string)($c['secret_key'] ?? ''), 'webhook' => (string)($c['webhook_secret'] ?? ''), 'checkout' => false, 'source' => 'config'];
        }
    }
    return $s;
}
function bachs_platform_secret(): string { return bachs_platform()['secret']; }
/** Has the admin opened Bookie's checkout to businesses? */
function bookie_checkout_open(): bool { return bachs_platform()['checkout'] && bachs_platform_secret() !== ''; }
/** The key that collects a business's client payments, and whether that money lands with the platform. */
function bachs_collector(int $tenantId): array
{
    $own = bachs_secret_for($tenantId);
    if ($own !== '') return [$own, false];
    if (bookie_checkout_open() && val('SELECT bookie_checkout FROM tenants WHERE id = ?', [$tenantId])) return [bachs_platform_secret(), true];
    return ['', false];
}
/** Signing secret of the webhook endpoint: a business's own, or the platform's when $tenantId is null. */
function bachs_webhook_secret(?int $tenantId): string
{
    if ($tenantId === null) return bachs_platform()['webhook'];
    return decrypt_secret((string)val('SELECT bachs_webhook FROM tenants WHERE id = ?', [$tenantId]));
}
/** Can this business take online payment right now? */
function bachs_ready(array $tenant): bool
{
    return bachs_supports((string)$tenant['currency']) && (!empty($tenant['bachs_secret']) || (!empty($tenant['bookie_checkout']) && bookie_checkout_open()));
}

function bachs_base(string $secret): string
{
    $override = (string)(app_config()['bachs']['api_url'] ?? '');   // local testing only
    if ($override !== '' && (app_config()['env'] ?? '') === 'local') return rtrim($override, '/');
    return str_starts_with($secret, 'sk_live_') ? 'https://api.bachs.io' : 'https://sandbox-api.bachs.io';
}

function bachs_amount(float $amount, string $currency): string
{
    return number_format($amount, in_array($currency, ['RWF', 'UGX', 'XAF', 'XOF'], true) ? 0 : 2, '.', '');
}

/**
 * Creates a checkout for a row already in `payments` and returns the hosted page URL, or null.
 * Bachs adds ?checkout_id=... to $successUrl, so that URL must not have a query string of its own.
 */
function bachs_checkout(string $secret, string $reference, string $email, string $name, string $successUrl, string $cancelUrl, int $minutes = 60): ?string
{
    $p = row('SELECT * FROM payments WHERE reference = ?', [$reference]);
    if (!$p || $secret === '') return null;
    $r = http_json('POST', bachs_base($secret) . '/v1/checkout-sessions',
        ["Authorization: Bearer $secret", 'Content-Type: application/json', "Idempotency-Key: $reference"],
        json_encode([
            'pricing' => ['currency' => $p['currency'], 'amount' => bachs_amount((float)$p['amount'], $p['currency'])],
            'customer' => ['email' => $email, 'name' => $name],
            'reference' => $reference,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'expires_in_minutes' => max(1, min(1440, $minutes)),
        ]));
    if (!$r['ok'] || empty($r['data']['checkout_url']) || empty($r['data']['checkout_id'])) {
        log_event("Bachs did not create a checkout (HTTP {$r['code']})", 'warning', (int)$p['tenant_id']);
        return null;
    }
    q('UPDATE payments SET gateway_id = ? WHERE id = ?', [$r['data']['checkout_id'], $p['id']]);
    return $r['data']['checkout_url'];
}

/**
 * Confirms a payment with Bachs and applies it once. Used by both the return page and the webhook,
 * so whichever arrives first wins and the second does nothing.
 */
function bachs_settle(string $reference): bool
{
    $p = row('SELECT * FROM payments WHERE reference = ?', [$reference]);
    if (!$p) return false;
    if ($p['status'] === 'success') return true;
    $secret = $p['kind'] === 'booking' && !$p['to_platform'] ? bachs_secret_for((int)$p['tenant_id']) : bachs_platform_secret();
    if ($secret === '' || !$p['gateway_id']) return false;
    $r = http_json('GET', bachs_base($secret) . '/v1/checkout-sessions/' . rawurlencode($p['gateway_id']), ["Authorization: Bearer $secret"]);
    $d = $r['data'];
    if (!$r['ok'] || ($d['payment_status'] ?? '') !== 'succeeded') return false;
    // amount, currency and reference must match what we asked for
    if ((float)($d['amount'] ?? 0) + 0.001 < (float)bachs_amount((float)$p['amount'], $p['currency'])
        || ($d['currency'] ?? '') !== $p['currency'] || (!empty($d['reference']) && $d['reference'] !== $reference)) {
        log_event("Payment $reference amount or currency mismatch", 'security', (int)$p['tenant_id']);
        return false;
    }
    if (!q("UPDATE payments SET status = 'success', paid_at = ? WHERE id = ? AND status <> 'success'", [now_utc(), $p['id']])->rowCount()) return true;

    if ($p['to_platform']) {
        require_once __DIR__ . '/payouts.php';
        ledger_add((int)$p['tenant_id'], $p['currency'], (float)$p['amount'], 'payment', (int)$p['id']);
    }
    if ($p['kind'] === 'booking') {
        require_once __DIR__ . '/scheduling.php';
        booking_paid((int)$p['appointment_id']);
    } else {
        $end = val('SELECT current_period_end FROM subscriptions WHERE tenant_id = ? AND plan_id = ? AND status = ?', [$p['tenant_id'], $p['plan_id'], 'active']);
        $from = max(time(), $end ? strtotime($end) : 0);
        q("INSERT INTO subscriptions (tenant_id, plan_id, status, current_period_end) VALUES (?,?, 'active', ?)
           ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), status = 'active', current_period_end = VALUES(current_period_end)",
          [$p['tenant_id'], $p['plan_id'], gmdate('Y-m-d H:i:s', strtotime('+1 month', $from))]);
        log_event('Subscription payment received', 'info', (int)$p['tenant_id']);
    }
    return true;
}

/** Checks a webhook delivery: HMAC-SHA256 of "timestamp.body", at most five minutes old. */
function bachs_signature_ok(string $raw, string $secret, array $server): bool
{
    if ($secret === '') return false;
    $time = (string)($server['HTTP_X_BACHS_TIMESTAMP'] ?? '');
    $given = [(string)($server['HTTP_X_BACHS_SIGNATURE'] ?? '')];
    foreach (explode(',', (string)($server['HTTP_X_BACHS_SIGNATURE_V2'] ?? '')) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') $time = $v;
        if ($k === 'v1') $given[] = $v;
    }
    if (!ctype_digit($time) || abs(time() - (int)$time) > 300) return false;
    $expected = hash_hmac('sha256', "$time.$raw", $secret);
    foreach ($given as $sig) if ($sig !== '' && hash_equals($expected, $sig)) return true;
    return false;
}
