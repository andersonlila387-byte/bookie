<?php
require __DIR__ . '/../admin.php';
require __DIR__ . '/../integrations.php';

$subs = admin_subscriptions();
$states = array_count_values(array_column($subs, 'state')) + ['active' => 0, 'trial' => 0, 'expired' => 0, 'suspended' => 0];
$paying = array_filter($subs, fn($s) => $s['state'] === 'active');
$mrr = array_sum(array_map(fn($s) => (float)$s['price_ngn'], $paying));
$lapsed = count(array_filter($subs, fn($s) => $s['lapsed']));
$churn = count($paying) + $lapsed ? $lapsed / (count($paying) + $lapsed) * 100 : 0;
$monthStart = gmdate('Y-m-01 00:00:00');
$newThisMonth = count(array_filter($subs, fn($s) => $s['created_at'] >= $monthStart));

// plan money actually received, in naira, in 24 seven-day blocks ending today
$weeks = 24;
$start = strtotime(gmdate('Y-m-d') . ' 00:00:00 UTC') - ($weeks * 7 - 1) * 86400;
$bins = array_fill(0, $weeks, 0.0);
foreach (rows("SELECT amount, currency, paid_at FROM payments WHERE kind = 'subscription' AND status = 'success' AND paid_at >= ?", [gmdate('Y-m-d H:i:s', $start)]) as $p) {
    $i = intdiv(strtotime($p['paid_at'] . ' UTC') - $start, 7 * 86400);
    if ($i >= 0 && $i < $weeks) $bins[$i] += admin_naira((float)$p['amount'], $p['currency']);
}
$collected = array_sum($bins);
$peak = max($bins);
// round the top of the scale up to a readable number
$step = pow(10, max(0, (int)floor(log10(max(1, $peak)))));
$scale = max(100, ceil($peak / $step) * $step);
$best = $peak > 0 ? array_search($peak, $bins, true) : -1;

$plans = rows('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY sort_order');
foreach ($plans as &$pl) {
    $mine = array_filter($paying, fn($s) => (int)$s['plan_id'] === (int)$pl['id']);
    $pl['subs'] = count($mine);
    $pl['mrr'] = $pl['subs'] * (float)$pl['price_ngn'];
}
unset($pl);
usort($plans, fn($a, $b) => [$b['mrr'], $a['sort_order']] <=> [$a['mrr'], $b['sort_order']]);
$plans = array_slice($plans, 0, 3);
$recent = array_slice(array_values(array_filter($subs, fn($s) => $s['plan_id'])), 0, 6);

$mailFailed = (int)val("SELECT COUNT(*) FROM email_outbox WHERE status = 'failed' AND created_at > ?", [gmdate('Y-m-d H:i:s', time() - 86400)]);
$system = [
    'Database' => ['Operational', true],
    'Email' => !mail_configured() ? ['Not set up', false] : ($mailFailed ? ["$mailFailed failed today", false] : ['Operational', true]),
    'Plan payments' => (app_config()['bachs']['secret_key'] ?? '') !== '' ? ['Connected', true] : ['No Bachs key', false],
];
$signups = array_slice($subs, 0, 5);
$ngn = fn (float $v, int $d = 0) => money($v, PLATFORM_CURRENCY, $d);

$stat = function (string $label, string $value, string $note, string $icon) {
    return '<div class="card p-4"><div class="flex items-center justify-between gap-2"><p class="text-sm font-medium text-slate-600">' . e($label) . '</p>'
        . '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-accent/10 text-accent">' . icon($icon, 'h-4 w-4') . '</span></div>'
        . '<p class="stat-value !mt-1">' . e($value) . '</p><p class="mt-0.5 text-xs text-slate-500">' . e($note) . '</p></div>';
};
$badge = fn (string $state) => status_badge($state);

admin_start('Dashboard');
?>
<h1 class="sr-only">Dashboard</h1>
<div class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
  <?= $stat('MRR', $ngn($mrr), 'Monthly value of paid plans', 'card')
    . $stat('ARR', $ngn($mrr * 12), 'MRR × 12', 'chart')
    . $stat('Active subscribers', (string)count($paying), "$newThisMonth new business" . ($newThisMonth === 1 ? '' : 'es') . ' this month', 'users')
    . $stat('Churn rate', number_format($churn, 1) . '%', "$lapsed lapsed in the last 30 days", 'clock') ?>
</div>

<div class="mt-3 grid gap-3 md:mt-4 md:gap-4 lg:grid-cols-5">
  <section class="card p-5 lg:col-span-3">
    <div class="flex items-baseline justify-between gap-3"><h3 class="card-title text-base">Revenue growth</h3><p class="text-xs text-slate-500">Plan payments, last 24 weeks: <b class="text-slate-900"><?= e($ngn($collected)) ?></b></p></div>
    <div class="relative mt-5 flex gap-3">
      <div class="flex h-40 flex-col justify-between text-right text-[10px] text-slate-500">
        <?php foreach ([1, .75, .5, .25, 0] as $f) echo '<span class="leading-none">' . e($ngn($scale * $f)) . '</span>'; ?></div>
      <div class="min-w-0 flex-1">
        <div class="flex h-40 items-end justify-between" role="img" aria-label="<?= e('Plan payments per week, ' . $ngn($collected) . ' in total') ?>">
          <?php foreach ($bins as $i => $v): $lit = max(1, (int)ceil($v / $scale * 10)); ?>
            <span class="flex h-full flex-col-reverse items-center justify-between" title="<?= e('Week to ' . gmdate('j M', $start + ($i * 7 + 6) * 86400) . ': ' . $ngn($v)) ?>">
              <?php for ($d = 0; $d < 10; $d++) echo '<i class="block h-2 w-2 rounded-full ' . ($d >= $lit ? 'invisible' : ($i === $best ? 'bg-accent' : ($v > 0 ? 'bg-slate-300' : 'bg-slate-200'))) . '"></i>'; ?></span>
          <?php endforeach ?>
        </div>
        <div class="mt-2 flex justify-between text-[10px] text-slate-500"><?php for ($i = 0; $i < 6; $i++) echo '<span>' . gmdate('M', $start + ($i * 4 + 2) * 7 * 86400) . '</span>'; ?></div>
      </div>
      <?php if ($best < 0): ?><p class="absolute inset-x-0 top-12 text-center text-sm text-slate-500">No plan payments yet</p><?php endif ?>
    </div>
  </section>

  <section class="card p-5 lg:col-span-2">
    <h3 class="card-title text-base">Subscription health</h3>
    <?php $total = count($subs); $parts = ['active' => ['Active', '#14b8a6'], 'trial' => ['Trial', '#5eead4'], 'expired' => ['Expired', '#f59e0b'], 'suspended' => ['Suspended', '#f43f5e']]; ?>
    <div class="relative mx-auto mt-3 max-w-[15rem]">
      <svg viewBox="0 0 200 108" class="w-full" fill="none" stroke-width="9" role="img" aria-label="Businesses by subscription state">
        <path d="M20 100A80 80 0 0 1 180 100" stroke="#eef2f7" stroke-linecap="round"/>
        <?php $at = 0; foreach ($parts as $k => [$label, $color]) {
            $len = $total ? $states[$k] / $total * 100 : 0;
            if ($len > 0) echo '<path d="M20 100A80 80 0 0 1 180 100" pathLength="100" stroke="' . $color . '" stroke-dasharray="' . round(max(.5, $len - 1.2), 2) . ' 200" stroke-dashoffset="' . round(-$at, 2) . '"/>';
            $at += $len;
        } ?>
      </svg>
      <div class="absolute inset-x-0 bottom-0 text-center"><p class="text-3xl font-bold text-slate-900"><?= $total ?></p><p class="text-xs text-slate-500">Total businesses</p></div>
    </div>
    <dl class="mt-5 grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
      <?php foreach ($parts as $k => [$label, $color]) echo '<div><dt class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full" style="background:' . $color . '"></span>' . $label . '</dt><dd class="mt-0.5 text-sm font-bold text-slate-900">' . ($total ? number_format($states[$k] / $total * 100, 1) : '0.0') . '%</dd></div>'; ?>
    </dl>
  </section>

  <section class="card p-5 lg:col-span-3">
    <div class="mb-3 flex items-center justify-between"><h3 class="card-title text-base">Top plans by revenue</h3><a class="text-xs font-semibold text-slate-500 hover:text-accent" href="<?= url('admin/plans.php') ?>">View all</a></div>
    <div class="grid gap-3 sm:grid-cols-3">
      <?php foreach ($plans as $i => $pl): ?>
        <div class="flex flex-col rounded-xl border border-slate-100 p-3.5">
          <p class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="grid h-7 w-7 place-items-center rounded-lg bg-accent/10 text-accent"><?= icon(['sparkles', 'chart', 'building'][$i % 3], 'h-4 w-4') ?></span><?= e($pl['name']) ?></p>
          <p class="mt-4 text-2xl font-bold text-slate-900"><?= e($ngn((float)$pl['price_ngn'])) ?><span class="text-sm font-medium text-slate-500">/mo</span></p>
          <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500"><?= icon('users', 'h-3.5 w-3.5') . (int)$pl['subs'] ?> paying</p>
          <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-500"><?= icon('card', 'h-3.5 w-3.5') . e($ngn($pl['mrr'])) ?> MRR</p>
          <a class="btn-ghost btn-sm mt-4 !rounded-full" href="<?= url('admin/plans.php') ?>">Edit <?= e($pl['name']) ?></a>
        </div>
      <?php endforeach; if (!$plans) echo '<p class="text-sm text-slate-500">No plans on sale.</p>'; ?>
    </div>
  </section>

  <section class="card p-5 lg:col-span-2">
    <div class="mb-2 flex items-center justify-between"><h3 class="card-title text-base">Recent subscriptions</h3><a class="text-xs font-semibold text-slate-500 hover:text-accent" href="<?= url('admin/subscriptions.php') ?>">View all</a></div>
    <?php foreach ($recent as $s): ?>
      <div class="flex items-center gap-2.5 py-2.5 text-xs">
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-accent/10 font-bold text-accent"><?= e(strtoupper(mb_substr($s['name'], 0, 1))) ?></span>
        <span class="min-w-0 flex-1"><b class="block truncate text-slate-900"><?= e($s['name']) ?></b><span class="text-slate-500"><?= e($s['plan_name']) ?> · <?= e($ngn((float)$s['price_ngn'])) ?>/mo</span></span>
        <span class="hidden text-slate-500 sm:block"><?= e(gmdate('j M Y', strtotime($s['created_at']))) ?></span>
        <?= $badge($s['state']) ?>
      </div>
    <?php endforeach; if (!$recent) echo '<p class="empty">No subscriptions yet.</p>'; ?>
  </section>

  <section class="card p-5 lg:col-span-3">
    <div class="mb-2 flex items-center justify-between"><h3 class="card-title text-base">New sign-ups</h3><a class="text-xs font-semibold text-slate-500 hover:text-accent" href="<?= url('admin/tenants.php') ?>">View all</a></div>
    <?php foreach ($signups as $s) echo '<p class="flex items-center justify-between gap-3 py-2 text-sm"><span class="min-w-0 truncate"><b class="text-slate-900">' . e($s['name']) . '</b> <span class="font-mono text-xs text-slate-500">/' . e($s['slug']) . '</span></span><span class="shrink-0 text-xs text-slate-500">' . e(gmdate('j M Y', strtotime($s['created_at']))) . '</span></p>';
      if (!$signups) echo '<p class="empty">No businesses yet.</p>'; ?>
  </section>

  <section class="card p-5 lg:col-span-2">
    <h3 class="card-title mb-2 text-base">System status</h3>
    <?php foreach ($system as $name => [$text, $ok]) echo '<p class="flex justify-between py-2 text-sm"><span class="text-slate-500">' . $name . '</span><b class="' . ($ok ? 'text-emerald-600' : 'text-amber-600') . '">● ' . e($text) . '</b></p>'; ?>
  </section>
</div>
<?php app_end();
