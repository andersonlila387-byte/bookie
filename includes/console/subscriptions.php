<?php
require __DIR__ . '/../admin.php';

$plans = rows('SELECT * FROM subscription_plans ORDER BY sort_order');
if (is_post()) {
    $back = 'admin/subscriptions.php' . (get('state') !== '' ? '?state=' . urlencode(get('state')) : '');
    $t = row('SELECT id, name FROM tenants WHERE id = ? AND deleted_at IS NULL', [(int)post('tenant_id')]);
    if (!$t) { flash('That business no longer exists.', 'error'); redirect($back); }
    if (post('action') === 'end') {
        q('UPDATE subscriptions SET current_period_end = ? WHERE tenant_id = ? AND current_period_end > ?', [now_utc(), $t['id'], now_utc()]);
        admin_log("ended the subscription of {$t['name']}");
        flash("{$t['name']}: subscription ended.");
    } else {
        $plan = row('SELECT id, name FROM subscription_plans WHERE id = ?', [(int)post('plan_id')]);
        $type = post('type') === 'trial' ? 'trial' : 'active';
        $ends = DateTime::createFromFormat('!Y-m-d', post('ends'), new DateTimeZone('UTC'));
        if (!$plan || !$ends || $ends->format('Y-m-d') !== post('ends')) flash('Choose a plan and a valid end date.', 'error');
        else {
            q('INSERT INTO subscriptions (tenant_id, plan_id, status, current_period_end) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), status = VALUES(status), current_period_end = VALUES(current_period_end)',
              [$t['id'], $plan['id'], $type, $ends->format('Y-m-d') . ' 23:59:59']);
            admin_log("set {$t['name']} to {$plan['name']} ($type) until " . $ends->format('Y-m-d'));
            flash("{$t['name']}: subscription updated.");
        }
    }
    redirect($back);
}

$all = admin_subscriptions();
$counts = array_count_values(array_column($all, 'state')) + ['active' => 0, 'trial' => 0, 'expired' => 0, 'suspended' => 0];
$state = isset($counts[get('state')]) ? get('state') : '';
$list = $state ? array_filter($all, fn($s) => $s['state'] === $state) : $all;

$daysLeft = fn (?string $end) => $end ? (int)ceil((strtotime($end . ' UTC') - time()) / 86400) : null;
$mrr = array_sum(array_map(fn($s) => $s['state'] === 'active' ? (float)$s['price_ngn'] : 0, $all));
$endingSoon = count(array_filter($all, fn($s) => in_array($s['state'], ['active', 'trial'], true) && $daysLeft($s['current_period_end']) <= 7));
$lapsed = count(array_filter($all, fn($s) => $s['lapsed']));
$stats = [
    ['Active subscribers', (string)$counts['active'], 'On a paid plan', 'users'],
    ['Monthly revenue', money($mrr, PLATFORM_CURRENCY, 0), 'Value of paid plans', 'card'],
    ['On free trial', (string)$counts['trial'], 'Not paying yet', 'sparkles'],
    ['Ending in 7 days', (string)$endingSoon, 'Paid plans and trials', 'clock'],
    ['Expired', (string)$counts['expired'], "$lapsed paid plan" . ($lapsed === 1 ? '' : 's') . ' lapsed in 30 days', 'activity'],
];
admin_start('Subscriptions');
?>
<div class="mb-4 flex flex-wrap items-end gap-3"><div class="mr-auto"><h2 class="text-2xl font-bold">Subscriptions</h2><p class="text-sm text-slate-500">Which plan each business is on, and until when.</p></div></div>

<div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
  <?php foreach ($stats as [$label, $value, $note, $icon]): ?>
    <div class="card p-4"><div class="flex items-start justify-between gap-2"><p class="text-sm font-medium text-slate-600"><?= e($label) ?></p>
      <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-accent/10 text-accent"><?= icon($icon, 'h-4 w-4') ?></span></div>
      <p class="stat-value !mt-1"><?= e($value) ?></p><p class="mt-0.5 text-xs text-slate-500"><?= e($note) ?></p></div>
  <?php endforeach ?>
</div>

<section class="card">
  <div class="card-head flex-wrap">
    <div class="flex flex-wrap gap-2"><a class="btn-sm <?= $state === '' ? 'btn-dark' : 'btn-ghost' ?>" href="?">All (<?= count($all) ?>)</a>
      <?php foreach ($counts as $k => $n) echo '<a class="btn-sm ' . ($state === $k ? 'btn-dark' : 'btn-ghost') . '" href="?state=' . $k . '">' . ucfirst($k) . ' (' . $n . ')</a>'; ?></div>
    <input class="input !w-64" type="search" placeholder="Search business or email…" data-filter="#subs" aria-label="Search subscriptions">
  </div>
  <div class="overflow-x-auto" id="subs"><table class="table"><thead><tr><th>Business</th><th>Plan</th><th>Monthly</th><th>Status</th><th>Ends</th><th class="text-right">Actions</th></tr></thead><tbody>
  <?php foreach ($list as $s): $left = $daysLeft($s['current_period_end']); ?>
    <tr data-row>
      <td><b><?= e($s['name']) ?></b><span class="block text-xs text-slate-400"><?= e($s['owner_email']) ?></span></td>
      <td><?= e($s['plan_name'] ?? 'No plan') ?></td>
      <td class="whitespace-nowrap"><?= $s['plan_id'] ? e(money((float)$s['price_ngn'], PLATFORM_CURRENCY, 0)) : '' ?></td>
      <td><?= status_badge($s['state']) ?></td>
      <td class="whitespace-nowrap"><?php if ($s['current_period_end']): ?><?= e(gmdate('j M Y', strtotime($s['current_period_end']))) ?>
        <span class="block text-xs text-slate-400"><?= $left > 0 ? "in $left day" . ($left === 1 ? '' : 's') : 'ended' ?></span><?php endif ?></td>
      <td><?= row_menu('menu-' . $s['id'], $s['name'], [['Edit subscription', '?' . http_build_query(['state' => $state, 'edit' => $s['id']])], ['View tenant', url('admin/tenant.php?id=' . $s['id'])]]) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody></table><?php if (!$list) echo '<p class="empty">Nothing here yet.</p>'; ?></div>
</section>

<?php foreach ($list as $s): if ((int)get('edit') !== (int)$s['id']) continue; $live = $s['current_period_end'] && $s['current_period_end'] > now_utc(); ?>
  <?php dialog_start('Edit subscription', $s['name']) ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="tenant_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="save">
        <label class="mb-4 block"><span class="label">Plan</span><select class="input" name="plan_id" autofocus><?= options_html(array_column(array_map(fn($p) => ['id' => $p['id'], 'label' => $p['name'] . ' · ' . money((float)$p['price_ngn'], PLATFORM_CURRENCY, 0)], $plans), 'label', 'id'), (string)$s['plan_id']) ?></select></label>
        <label class="mb-4 block"><span class="label">Type</span><select class="input" name="type"><?= options_html(['active' => 'Paid', 'trial' => 'Free trial'], $s['sub_status'] === 'trial' ? 'trial' : 'active') ?></select></label>
        <label class="mb-2 block"><span class="label">Ends on</span><input class="input" type="date" name="ends" required value="<?= e($live ? substr($s['current_period_end'], 0, 10) : gmdate('Y-m-d', strtotime('+1 month'))) ?>"></label>
        <p class="mb-4 text-xs text-slate-400">Saving here takes no payment. A paid plan set here still counts in your monthly revenue.</p>
        <button class="btn-primary w-full">Save changes</button>
      </form>
      <?php if ($live): ?><form method="post" class="mt-2" data-confirm="End this subscription now? The business loses its plan features straight away.">
        <?= csrf_field() ?><input type="hidden" name="tenant_id" value="<?= (int)$s['id'] ?>"><button name="action" value="end" class="btn-danger w-full">End subscription</button></form><?php endif ?>
  <?php dialog_end() ?>
<?php endforeach ?>
<?php app_end();
