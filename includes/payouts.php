<?php
/* Withdrawals of client money the platform holds. The bank transfer itself is made by the admin, outside Bookie. */
require_once __DIR__ . '/bachs.php';

/** One line per movement of held money. The same payment or payout can only be written once per kind. */
function ledger_add(int $tenantId, string $currency, float $amount, string $type, ?int $paymentId = null, ?int $payoutId = null): void
{
    q('INSERT IGNORE INTO ledger_entries (tenant_id, currency, amount, type, payment_id, payout_id, created_at) VALUES (?,?,?,?,?,?,?)',
        [$tenantId, $currency, $amount, $type, $paymentId, $payoutId, now_utc()]);
}

/** Takes a refunded booking's money off the business's balance. True when the platform had collected it. */
function ledger_refund(int $tenantId, int $appointmentId): bool
{
    $paid = rows("SELECT * FROM payments WHERE tenant_id = ? AND appointment_id = ? AND to_platform = 1 AND status = 'success'", [$tenantId, $appointmentId]);
    foreach ($paid as $p) ledger_add($tenantId, $p['currency'], -(float)$p['amount'], 'refund', (int)$p['id']);
    return (bool)$paid;
}

/** True once a refund has been taken off the balance for this booking. */
function ledger_refunded(int $appointmentId): bool
{
    return (bool)val("SELECT 1 FROM ledger_entries l JOIN payments p ON p.id = l.payment_id WHERE l.type = 'refund' AND p.appointment_id = ?", [$appointmentId]);
}

/** Per currency: received from clients, paid out, waiting to be paid, held (not yet paid) and available to request. */
function payout_balances(int $tenantId): array
{
    $out = [];
    $add = function (string $currency, string $key, float $amount) use (&$out) {
        $out[$currency] ??= ['received' => 0.0, 'paid' => 0.0, 'requested' => 0.0];
        $out[$currency][$key] += $amount;
    };
    // received is after refunds; both it and paid come from the ledger
    foreach (rows('SELECT currency, type, SUM(amount) AS total FROM ledger_entries WHERE tenant_id = ? GROUP BY currency, type', [$tenantId]) as $r) {
        $add($r['currency'], $r['type'] === 'payout' ? 'paid' : 'received', $r['type'] === 'payout' ? -(float)$r['total'] : (float)$r['total']);
    }
    foreach (rows("SELECT currency, SUM(amount) AS total FROM payouts WHERE tenant_id = ? AND status = 'requested' GROUP BY currency", [$tenantId]) as $r) $add($r['currency'], 'requested', (float)$r['total']);
    foreach ($out as &$b) {
        $b['held'] = round($b['received'] - $b['paid'], 2);
        $b['available'] = round($b['held'] - $b['requested'], 2);
    }
    return $out;
}

/** Money still owed to a business, by currency. */
function bookie_held(int $tenantId): array
{
    return array_filter(array_map(fn($b) => $b['held'], payout_balances($tenantId)), fn($v) => $v > 0);
}

/**
 * Records a withdrawal request. The business row is locked so two requests sent together cannot both use the same money.
 * Returns an error message, or null when saved.
 */
function payout_request(int $tenantId, int $userId, string $currency, float $amount, string $bank, string $name, string $number): ?string
{
    db()->beginTransaction();
    try {
        val('SELECT id FROM tenants WHERE id = ? FOR UPDATE', [$tenantId]);
        $available = payout_balances($tenantId)[$currency]['available'] ?? 0;
        $error = $amount <= 0 ? 'Enter an amount above zero.' : ($amount > $available + 0.001 ? 'That is more than you have available.' : null);
        if (!$error) insert('payouts', ['tenant_id' => $tenantId, 'requested_by' => $userId, 'currency' => $currency, 'amount' => $amount, 'status' => 'requested',
            'bank_name' => $bank, 'account_name' => $name, 'account_number' => encrypt_secret($number), 'created_at' => now_utc()]);
        db()->commit();
        return $error;
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}

/** "****1234" for screens where the full number is not needed. */
function masked_account(string $stored): string { return '••••' . substr(decrypt_secret($stored), -4); }
