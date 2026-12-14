<?php
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/bachs.php';

// plans are billed in the business currency when Bachs can collect it, otherwise in US dollars
$bill = bachs_supports($currency) ? $currency : 'USD';
if (get('checkout_id') !== '') {
    $mine = val("SELECT reference FROM payments WHERE gateway_id = ? AND tenant_id = ? AND kind = 'subscription'", [get('checkout_id'), $tid]);
    $mine && bachs_settle($mine) ? flash('Payment confirmed. Your plan is active.') : flash('That payment could not be confirmed.', 'error');
    redirect('owner/billing.php');
}
if (is_post()) {
    $plan = row('SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1', [(int)post('plan_id')]);
    $secret = bachs_platform_secret();
    if (!$plan) flash('Choose a plan.', 'error');
    elseif ($secret === '') flash('Online plan payment is not set up on this platform yet. Ask the administrator to activate your plan.', 'error');
    else {
        $ref = 'sub_' . bin2hex(random_bytes(10));
        $amount = plan_price((float)$plan['price_ngn'], $bill);
        insert('payments', ['tenant_id' => $tid, 'kind' => 'subscription', 'plan_id' => $plan['id'], 'reference' => $ref, 'amount' => $amount, 'currency' => $bill, 'created_at' => now_utc()]);
        $go = bachs_checkout($secret, $ref, $u['email'], $u['name'], url('owner/billing.php'), url('owner/billing.php'));
        if ($go) redirect($go);
        flash('Bachs did not accept the request. Check the platform key.', 'error');
    }
    redirect('owner/billing.php');
}

$sub = bookie_subscription($tid);
$plans = rows('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY sort_order');
$history = rows("SELECT p.*, s.name AS plan FROM payments p LEFT JOIN subscription_plans s ON s.id = p.plan_id WHERE p.tenant_id = ? AND p.kind = 'subscription' ORDER BY p.id DESC LIMIT 20", [$tid]);
$seats = bookie_staff_limit_check($tid);
$sfl = bookie_storefront_limit_check($pdo, $tid);
app_start('owner', 'Billing', 'Your Bookie subscription');
?>
<div class="mb-5 grid gap-3 sm:grid-cols-3">
  <?= stat_card('Current plan', $sub['plan_name'] . ($sub['status'] === 'trial' ? ' (trial)' : ''), $sub['current_period_end'] ? ($sub['active'] ? 'Until ' : 'Expired ') . utc_to_local($sub['current_period_end'], $tz, 'M j, Y') : '') ?>
  <?= stat_card('Staff seats', $seats['used'] . ' / ' . ($seats['limit'] ?? '∞')) . stat_card('Storefronts', $sfl['used'] . ' / ' . $sfl['limit']) ?>
</div>
<div class="mb-5 grid gap-4 md:grid-cols-3"><?php foreach ($plans as $p): $current = $sub['active'] && $sub['status'] === 'active' && (int)$sub['plan_id'] === (int)$p['id']; ?>
  <form method="post" class="card flex flex-col p-6 <?= $p['is_popular'] ? 'ring-2 ring-accent' : '' ?>"><?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
    <h3 class="font-bold"><?= e($p['name']) ?></h3><p class="mt-2 text-2xl font-bold"><?= money(plan_price((float)$p['price_ngn'], $bill), $bill, 0) ?> <span class="text-xs text-slate-400">/ month</span></p>
    <ul class="my-4 flex-1 space-y-1 text-sm text-slate-600"><?php foreach (explode(',', $p['features']) as $f) echo '<li>✓ ' . e(str_replace('_', ' ', $f)) . '</li>'; ?><li>✓ <?= $p['staff_limit'] ? "Up to {$p['staff_limit']} staff" : 'Unlimited staff' ?></li></ul>
    <button class="btn-primary"><?= $current ? 'Renew' : 'Choose plan' ?></button></form>
<?php endforeach ?></div>
<section class="card"><div class="card-head"><h3 class="card-title">Payment history</h3></div>
  <table class="table"><thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($history as $h) echo '<tr><td>' . e(utc_to_local($h['created_at'], $tz, 'M j, Y')) . '</td><td>' . e($h['plan']) . '</td><td>' . money((float)$h['amount'], $h['currency']) . '</td><td>' . status_badge($h['status']) . '</td></tr>'; ?>
  </tbody></table><?php if (!$history) echo '<p class="empty">No payments yet.</p>'; ?></section>
<?php app_end();
