<?php
/* Withdrawal requests. The admin sends the money from their own bank, then records it here. */
require __DIR__ . '/../admin.php';
require __DIR__ . '/../payouts.php';

$find = fn (int $id) => row('SELECT p.*, t.name AS business, t.email AS business_email FROM payouts p JOIN tenants t ON t.id = p.tenant_id WHERE p.id = ?', [$id]);

if (is_post()) {
    $p = $find((int)post('id'));
    $action = post('action');
    $note = mb_substr($action === 'reject' ? post('reason') : post('reference'), 0, 500);
    if (!$p) flash('That request no longer exists.', 'error');
    elseif (in_array($action, ['paid', 'reject'], true)) {
        if ($note === '') flash($action === 'paid' ? 'Enter the bank transfer reference.' : 'Write a reason before rejecting.', 'error');
        // only a request still waiting can be decided, so it cannot be paid twice
        elseif (!q("UPDATE payouts SET status = ?, note = ?, decided_at = ? WHERE id = ? AND status = 'requested'", [$action === 'paid' ? 'paid' : 'rejected', $note, now_utc(), $p['id']])->rowCount()) flash('That request was already handled.', 'error');
        else {
            if ($action === 'paid') ledger_add((int)$p['tenant_id'], $p['currency'], -(float)$p['amount'], 'payout', null, (int)$p['id']);
            $money = money((float)$p['amount'], $p['currency']);
            $to = tenant_emails(['id' => $p['tenant_id'], 'email' => $p['business_email']]);
            admin_log(($action === 'paid' ? 'paid' : 'rejected') . " payout of $money for {$p['business']}: $note");
            flash($action === 'paid'
                ? "Marked as paid. " . admin_notify($to, "Your payout of $money has been sent", "We have sent $money to your {$p['bank_name']} account. Transfer reference: $note.", '', (int)$p['tenant_id'])
                : "Request rejected. " . admin_notify($to, "Your payout of $money was not approved", "Your request to withdraw $money was not approved. The money stays in your balance.", $note, (int)$p['tenant_id']));
        }
    }
    redirect('admin/payouts.php');
}

$list = rows("SELECT p.*, t.name AS business FROM payouts p JOIN tenants t ON t.id = p.tenant_id ORDER BY p.status = 'requested' DESC, p.id DESC LIMIT 1000");
$waiting = array_values(array_filter($list, fn($p) => $p['status'] === 'requested'));
$paid = array_values(array_filter($list, fn($p) => $p['status'] === 'paid'));
$total = function (array $sums): string {
    return $sums ? implode(' · ', array_map(fn($c, $v) => money($v, $c, 0), array_keys($sums), $sums)) : money(0, PLATFORM_CURRENCY, 0);
};
$sum = function (array $rows): array {
    $out = [];
    foreach ($rows as $p) $out[$p['currency']] = ($out[$p['currency']] ?? 0) + (float)$p['amount'];
    return $out;
};
$held = [];
foreach (array_column(rows('SELECT DISTINCT tenant_id FROM payments WHERE to_platform = 1'), 'tenant_id') as $tid)
    foreach (bookie_held((int)$tid) as $c => $v) $held[$c] = ($held[$c] ?? 0) + $v;
$month = array_filter($paid, fn($p) => substr((string)$p['decided_at'], 0, 7) === gmdate('Y-m'));
$state = in_array(get('state'), ['requested', 'paid', 'rejected'], true) ? get('state') : '';
$shown = $state ? array_filter($list, fn($p) => $p['status'] === $state) : $list;
$badge = ['requested' => 'badge-amber', 'paid' => 'badge-green', 'rejected' => 'badge-red', 'canceled' => 'badge-gray'];

admin_start('Payouts');
?>
<div class="mb-4"><h2 class="text-2xl font-bold">Payouts</h2><p class="text-sm text-slate-500">Send the money from your bank, then mark the request as paid here.</p></div>

<div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
  <?= admin_stat('Waiting', count($waiting), 'Requests to review', 'clock')
    . admin_stat('Requested', $total($sum($waiting)), 'Waiting to be sent', 'card')
    . admin_stat('Paid this month', $total($sum($month)), count($month) . ' payout' . (count($month) === 1 ? '' : 's'), 'check')
    . admin_stat('Held in total', $total($held), 'Owed to businesses', 'building') ?>
</div>

<section class="card">
  <div class="card-head flex-wrap"><div class="flex flex-wrap gap-2">
      <?php foreach (['' => 'All', 'requested' => 'Waiting', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $k => $text)
          echo '<a class="btn-sm ' . ($state === $k ? 'btn-dark' : 'btn-ghost') . '" href="?state=' . $k . '">' . $text . ' (' . ($k ? count(array_filter($list, fn($p) => $p['status'] === $k)) : count($list)) . ')</a>'; ?></div>
    <input class="input !w-64" type="search" placeholder="Search business or reference…" data-filter="#payouts" aria-label="Search payouts"></div>
  <div class="overflow-x-auto" id="payouts"><table class="table"><thead><tr><th>Requested</th><th>Business</th><th>Amount</th><th>Pay to</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
  <?php foreach ($shown as $p): $id = (int)$p['id']; ?>
    <tr data-row><td class="whitespace-nowrap"><?= e(gmdate('j M Y', strtotime($p['created_at']))) ?></td>
      <td><a class="font-bold hover:text-brand-700" href="<?= url('admin/tenant.php?id=' . $p['tenant_id']) ?>"><?= e($p['business']) ?></a></td>
      <td class="whitespace-nowrap font-semibold"><?= e(money((float)$p['amount'], $p['currency'])) ?></td>
      <td><?= e($p['account_name']) ?><span class="block text-xs text-slate-400"><?= e($p['bank_name'] . ' ' . masked_account($p['account_number'])) ?></span></td>
      <td><span class="<?= $badge[$p['status']] ?>"><?= e($p['status'] === 'requested' ? 'waiting' : $p['status']) ?></span><?php if ($p['note']) echo '<span class="mt-1 block max-w-[14rem] text-xs text-slate-500">' . e($p['note']) . '</span>'; ?></td>
      <td><?php if ($p['status'] === 'requested') echo row_menu("menu-$id", $p['business'], [['Mark as paid', "?pay=$id"], ['!Reject', "?reject=$id"]]); ?></td></tr>
  <?php endforeach ?>
  </tbody></table><?php if (!$shown) echo '<p class="empty">No payout requests yet.</p>'; ?></div>
</section>

<?php
$hidden = fn (int $id, string $action) => csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . $action . '">';

if (($p = $find((int)get('pay'))) && $p['status'] === 'requested') {
    dialog_start('Mark as paid', $p['business']);
    echo '<p class="mb-3 text-sm text-slate-600">First send the money from your bank to this account.</p><dl class="mb-4 divide-y divide-slate-100 rounded-lg bg-slate-50 px-3 text-sm">';
    foreach (['Amount' => money((float)$p['amount'], $p['currency']), 'Bank' => $p['bank_name'], 'Account name' => $p['account_name'], 'Account number' => decrypt_secret($p['account_number'])] as $label => $value)
        echo '<div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">' . e($label) . '</dt><dd class="min-w-0 break-words text-right font-semibold">' . e($value) . '</dd></div>';
    echo '</dl><form method="post">' . $hidden((int)$p['id'], 'paid') . field('Bank transfer reference', 'reference', 'text', '', 'required maxlength="120" autofocus')
        . '<button class="btn-primary w-full">I have sent it, mark as paid</button></form>';
    dialog_end();
}
if (($p = $find((int)get('reject'))) && $p['status'] === 'requested') {
    dialog_start('Reject payout', $p['business'] . ' · ' . money((float)$p['amount'], $p['currency']));
    echo '<p class="mb-3 text-sm text-slate-600">The money stays in their balance. We email them your reason.</p><form method="post">' . $hidden((int)$p['id'], 'reject')
        . '<label class="mb-3 block"><span class="label">Reason</span><textarea class="input" name="reason" rows="3" maxlength="500" required autofocus></textarea></label><button class="btn-danger w-full">Reject and send email</button></form>';
    dialog_end();
}
app_end();
