<?php
const BOOKIE_STOREFRONT_LIMIT = 5;
const BOOKIE_TRIAL_DAYS = 14;

/** Current plan for a business, with whether it is still valid. */
function bookie_subscription(int $tenantId): array
{
    $s = row('SELECT s.*, p.name AS plan_name, p.staff_limit, p.features, p.price_ngn FROM subscriptions s
              LEFT JOIN subscription_plans p ON p.id = s.plan_id WHERE s.tenant_id = ?', [$tenantId]);
    if (!$s) return ['status' => 'expired', 'plan_name' => 'No plan', 'staff_limit' => 1, 'features' => '', 'active' => false, 'current_period_end' => null, 'plan_id' => null];
    $s['active'] = $s['status'] !== 'expired' && $s['current_period_end'] > now_utc();
    if (!$s['active']) { $s['status'] = 'expired'; $s['staff_limit'] = 1; $s['features'] = ''; }
    return $s;
}
function bookie_has_feature(int $tenantId, string $feature): bool
{
    return in_array($feature, explode(',', (string)bookie_subscription($tenantId)['features']), true);
}
/** Staff = team members other than the owner who signed up. */
function bookie_staff_limit_check(int $tenantId): array
{
    $limit = bookie_subscription($tenantId)['staff_limit'];
    $used = (int)val('SELECT COUNT(*) - 1 FROM users WHERE tenant_id = ? AND is_active = 1', [$tenantId]);
    return ['used' => max(0, $used), 'limit' => $limit, 'allowed' => $limit === null || $used < (int)$limit];
}
function bookie_storefront_limit_check(PDO $pdo, int $tenantId): array
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM storefronts WHERE tenant_id = ?');
    $st->execute([$tenantId]);
    $used = (int)$st->fetchColumn();
    return ['used' => $used, 'limit' => BOOKIE_STOREFRONT_LIMIT, 'allowed' => $used < BOOKIE_STOREFRONT_LIMIT];
}
