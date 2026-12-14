<?php
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/payouts.php';

if (is_post()) {
    if (post('action') === 'cancel') {
        $done = q("UPDATE payouts SET status = 'canceled', decided_at = ? WHERE id = ? AND tenant_id = ? AND status = 'requested'", [now_utc(), (int)post('id'), $tid])->rowCount();
        $done ? flash('Request canceled.') : flash('That request can no longer be canceled.', 'error');
    } else {
        $currency = post('currency');
        $amount = round((float)str_replace(',', '', post('amount')), 2);
        $bank = mb_substr(post('bank_name'), 0, 80);
        $name = mb_substr(post('account_name'), 0, 120);
        $number = strtoupper(str_replace([' ', '-'], '', post('account_number')));
        // the password again, because this decides where money is sent
        if (!rate_limit('payout:' . $u['id'], 8, 900)) flash('Too many attempts. Wait 15 minutes.', 'error');
        elseif (!password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) flash('Your password is wrong.', 'error');
        elseif ($bank === '' || $name === '' || !preg_match('/^[A-Z0-9]{6,34}$/', $number)) flash('Enter the bank, the account name and a valid account number.', 'error');
        elseif ($error = payout_request($tid, (int)$u['id'], $currency, $amount, $bank, $name, $number)) flash($error, 'error');
        else {
            $money = money($amount, $currency);
            log_event("Payout requested: $money", 'security', $tid);
            foreach (array_column(rows('SELECT email FROM super_admins'), 'email') as $to)
                send_mail($to, 'Payout requested', mail_template('Payout requested', '<p>A business has asked to withdraw ' . e($money) . '. Sign in to the admin to review it.</p>'), $tid);
            flash("Request for $money sent. You will get an email when it is paid.");
        }
    }
    redirect('owner/payouts.php');
}

$balances = payout_balances($tid);
$history = rows('SELECT * FROM payouts WHERE tenant_id = ? ORDER BY id DESC LIMIT 100', [$tid]);
$last = $history[0] ?? null;
$can = array_filter($balances, fn($b) => $b['available'] > 0);
$badge = ['requested' => 'badge-amber', 'paid' => 'badge-green', 'rejected' => 'badge-red', 'canceled' => 'badge-gray'];

app_start('owner', 'Payouts', "Money your clients paid through Bookie's checkout");

if (!$balances && !$history) {
    echo '<p class="card empty">Nothing to pay out yet. Money appears here when clients pay through Bookie\'s checkout, which you can choose in <a class="font-semibold text-accent underline" href="' . url('owner/settings.php') . '">Settings</a>.</p>';
    app_end();
    exit;
}
?>
<?php foreach ($balances as $currency => $b): ?>
  <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
    <?= stat_card('Available to withdraw', money(max(0, $b['available']), $currency), 'Ready when you are') . stat_card('Waiting to be paid', money($b['requested'], $currency), 'Requested') . stat_card('Paid out so far', money($b['paid'], $currency), 'Sent to your bank') ?>
  </div>
<?php endforeach ?>

<div class="grid gap-4 lg:grid-cols-3">
  <form method="post" class="card p-5" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="request"><h3 class="card-title mb-3">Request a payout</h3>
    <?php if (!$can): ?><p class="text-sm text-slate-500">You have nothing available to withdraw right now.</p><?php else: ?>
      <?php if (count($can) > 1): ?><label class="mb-4 block"><span class="label">Currency</span><select class="input" name="currency"><?= options_html(array_combine(array_keys($can), array_keys($can)), (string)array_key_first($can)) ?></select></label>
      <?php else: ?><input type="hidden" name="currency" value="<?= e((string)array_key_first($can)) ?>"><?php endif ?>
      <?= field('Amount', 'amount', 'number', count($can) === 1 ? number_format(reset($can)['available'], 2, '.', '') : '', 'required min="0.01" step="0.01"')
        . field('Bank', 'bank_name', 'text', $last['bank_name'] ?? '', 'required maxlength="80"')
        . field('Account name', 'account_name', 'text', $last['account_name'] ?? '', 'required maxlength="120"')
        . field('Account number', 'account_number', 'text', $last ? decrypt_secret($last['account_number']) : '', 'required maxlength="40" inputmode="numeric"')
        . field('Your password', 'password', 'password', '', 'required autocomplete="current-password"') ?>
      <button class="btn-primary w-full">Request payout</button>
    <?php endif ?>
  </form>

  <section class="card lg:col-span-2"><div class="card-head"><h3 class="card-title">History</h3></div>
    <div class="overflow-x-auto"><table class="table"><thead><tr><th>Requested</th><th>Amount</th><th>Account</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($history as $p): ?>
      <tr><td class="whitespace-nowrap"><?= e(gmdate('j M Y', strtotime($p['created_at']))) ?></td><td class="whitespace-nowrap font-semibold"><?= e(money((float)$p['amount'], $p['currency'])) ?></td>
        <td><?= e($p['bank_name']) ?><span class="block text-xs text-slate-400"><?= e(masked_account($p['account_number'])) ?></span></td>
        <td><span class="<?= $badge[$p['status']] ?>"><?= e($p['status']) ?></span><?php if ($p['note']) echo '<span class="mt-1 block text-xs text-slate-500">' . ($p['status'] === 'paid' ? 'Ref: ' : '') . e($p['note']) . '</span>'; ?></td>
        <td class="text-right"><?php if ($p['status'] === 'requested'): ?><form method="post" data-confirm="Cancel this request?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn-ghost btn-sm" name="action" value="cancel">Cancel</button></form><?php endif ?></td></tr>
    <?php endforeach ?>
    </tbody></table><?php if (!$history) echo '<p class="empty">No requests yet.</p>'; ?></div></section>
</div>
<?php app_end();
