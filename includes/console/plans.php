<?php
require __DIR__ . '/../admin.php';
if (is_post() && post('action') === 'rates') {
    $rates = [];
    foreach (post_list('rate') as $code => $value) if (isset(bookie_currencies()[$code]) && $code !== 'USD' && (float)$value > 0) $rates[$code] = round((float)$value, 4);
    q("REPLACE INTO platform_settings (name, value, updated_at) VALUES ('rates', ?, ?)", [json_encode($rates), now_utc()]);
    admin_log('saved exchange rates');
    flash('Exchange rates saved.');
    redirect('admin/plans.php');
}
if (is_post()) {
    $id = (int)post('id');
    $name = mb_substr(post('name'), 0, 80);
    if ($name === '' || (float)post('price') < 0) flash('Enter a name and price.', 'error');
    else {
        $features = implode(',', array_filter(array_map(fn($f) => str_replace(' ', '_', trim($f)), explode(',', post('features')))));
        $limit = post('staff_limit') === '' ? null : max(0, (int)post('staff_limit'));
        $data = [$name, round((float)post('price'), 2), $limit, $features, post('popular') === '1' ? 1 : 0, post('active') === '1' ? 1 : 0];
        if ($id) q('UPDATE subscription_plans SET name=?, price_ngn=?, staff_limit=?, features=?, is_popular=?, is_active=? WHERE id=?', [...$data, $id]);
        else q('INSERT INTO subscription_plans (name, price_ngn, staff_limit, features, is_popular, is_active, sort_order) VALUES (?,?,?,?,?,?,?)', [...$data, (int)val('SELECT COALESCE(MAX(sort_order),0)+1 FROM subscription_plans')]);
        admin_log("saved plan $name");
        flash('Plan saved.');
    }
    redirect('admin/plans.php');
}
$plans = rows('SELECT p.*, (SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id = p.id) AS tenants FROM subscription_plans p ORDER BY sort_order');
admin_start('Subscription Plans');
$planForm = function (?array $p) {
    echo '<form method="post" class="card p-5">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)($p['id'] ?? 0) . '">';
    echo '<h3 class="card-title mb-3">' . ($p ? e($p['name']) . ' <span class="text-xs text-slate-400">' . (int)$p['tenants'] . ' businesses</span>' : 'New plan') . '</h3>';
    echo field('Name', 'name', 'text', $p['name'] ?? '', 'required') . field('Monthly price (₦ naira)', 'price', 'number', (string)($p['price_ngn'] ?? ''), 'min="0" step="0.01" required');
    echo field('Staff limit (empty = unlimited)', 'staff_limit', 'number', (string)($p['staff_limit'] ?? ''), 'min="0"') . field('Features (comma separated)', 'features', 'text', (string)($p['features'] ?? 'bookings_unlimited,calendar_sync'));
    echo '<label class="mb-1 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="popular" value="1"' . (!empty($p['is_popular']) ? ' checked' : '') . '> Mark as popular</label>';
    echo '<label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="active" value="1"' . (!$p || $p['is_active'] ? ' checked' : '') . '> On sale</label><button class="btn-dark">Save</button></form>';
};
echo '<div class="mb-4 flex items-end"><div class="mr-auto"><h2 class="text-2xl font-bold">Subscription Plans</h2><p class="text-sm text-slate-500">Manage SaaS billing tiers and features. Prices are in naira and converted for businesses in other currencies.</p></div><button class="btn-dark" data-toggle="#new">+ Create plan</button></div>';
echo '<div id="new" class="mb-4 hidden max-w-md">';
$planForm(null);
echo '</div><div class="grid gap-4 md:grid-cols-3">';
foreach ($plans as $p) $planForm($p);
echo '</div>';
if (!$plans) echo '<div class="card empty">No subscription plans have been created yet.</div>';
echo '<form method="post" class="card mt-5 p-5">' . csrf_field() . '<input type="hidden" name="action" value="rates"><h3 class="card-title">Exchange rates</h3><p class="mb-3 text-xs text-slate-500">How much of each currency equals one US dollar. Used to convert plan prices and admin totals.</p><div class="grid gap-x-4 sm:grid-cols-3 lg:grid-cols-6">';
foreach (bookie_currencies() as $code => [$symbol, $rate]) if ($code !== 'USD') echo field($code, "rate[$code]", 'number', (string)$rate, 'min="0.0001" step="0.0001" required');
echo '</div><button class="btn-dark">Save rates</button></form>';
app_end();
