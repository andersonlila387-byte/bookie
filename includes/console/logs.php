<?php
require __DIR__ . '/../admin.php';
$logs = rows('SELECT l.*, t.name AS business FROM system_logs l LEFT JOIN tenants t ON t.id = l.tenant_id ORDER BY l.id DESC LIMIT 1000');
if (get('export') === 'csv') csv_download('system-logs.csv', ['Timestamp (UTC)', 'Level', 'Business', 'Message', 'IP'], array_map(fn($l) => [$l['created_at'], $l['level'], $l['business'], $l['message'], $l['ip']], $logs));
if (is_post() && post('action') === 'retry') {
    require_once __DIR__ . '/../mailer.php';
    deliver_outbox((int)post('id')) ? flash('Sent.') : flash('Still failing. Check the SMTP or SMS settings.', 'error');
    redirect('admin/logs.php?view=outbox');
}
$view = get('view') === 'outbox' ? 'outbox' : 'events';
admin_start('System Logs');
?>
<div class="mb-4 flex flex-wrap items-end gap-2"><div class="mr-auto"><h2 class="text-2xl font-bold">System Logs</h2><p class="text-sm text-slate-500">Monitor security events, errors, and platform actions.</p></div>
  <a class="btn-sm <?= $view === 'events' ? 'btn-dark' : 'btn-ghost' ?>" href="?">Events</a><a class="btn-sm <?= $view === 'outbox' ? 'btn-dark' : 'btn-ghost' ?>" href="?view=outbox">Email &amp; SMS outbox</a>
  <a class="btn-ghost" href="?export=csv">Export CSV</a><a class="btn-dark" href="?view=<?= $view ?>">Refresh</a></div>
<?php if ($view === 'events'): ?>
<section class="card overflow-x-auto"><table class="table"><thead><tr><th>Timestamp (UTC)</th><th>Level</th><th>Event message</th><th>Business</th><th>IP address</th></tr></thead><tbody>
<?php foreach ($logs as $l) echo '<tr><td class="whitespace-nowrap text-xs">' . e($l['created_at']) . '</td><td>' . status_badge($l['level']) . '</td><td>' . e($l['message']) . '</td><td class="text-xs">' . e($l['business']) . '</td><td class="font-mono text-xs">' . e($l['ip']) . '</td></tr>'; ?>
</tbody></table><?php if (!$logs) echo '<p class="empty">No events yet.</p>'; ?></section>
<?php else: $mail = rows('SELECT * FROM email_outbox ORDER BY id DESC LIMIT 100'); ?>
<?php if (!mail_configured()) echo '<p class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">SMTP is not configured, so messages are recorded here and not sent.</p>'; ?>
<section class="card divide-y divide-slate-100"><?php foreach ($mail as $m): ?>
  <details class="px-5 py-3 text-sm"><summary class="cursor-pointer"><?= status_badge($m['status']) ?> <b><?= e($m['subject']) ?></b> to <?= e($m['recipient']) ?> <span class="text-xs text-slate-400"><?= e($m['created_at']) ?></span></summary>
    <?php // shown as plain text so message HTML never runs inside the admin session ?>
    <p class="mt-2 whitespace-pre-wrap break-all text-xs text-slate-600"><?= e(trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], "\n", $m['body']))))) ?></p>
    <?php if ($m['error']) echo '<p class="text-xs text-rose-600">' . e($m['error']) . '</p>'; ?>
    <?php if ($m['status'] === 'failed'): ?><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button name="action" value="retry" class="btn-ghost btn-sm">Retry</button></form><?php endif ?></details>
<?php endforeach; if (!$mail) echo '<p class="empty">Nothing sent yet.</p>'; ?></section>
<?php endif; app_end();
