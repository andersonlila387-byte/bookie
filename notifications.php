<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = require_role('owner', 'staff');
if (is_post()) { q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now_utc(), $u['id']]); redirect('notifications.php'); }
$list = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$u['id']]);
require_once __DIR__ . '/includes/scheduling.php';
app_start($u['role'], 'Notifications', 'Booking updates for you', '<form method="post">' . csrf_field() . '<button class="btn-ghost">Mark all read</button></form>');
echo '<div class="card divide-y divide-slate-100">';
foreach ($list as $n) {
    echo '<div class="px-5 py-3 ' . ($n['read_at'] ? 'opacity-60' : '') . '"><p class="text-sm font-semibold">' . e($n['title']) . '</p><p class="text-xs text-slate-500">' . e($n['body']) . ' · ' . e(utc_to_local($n['created_at'], $u['tenant_timezone'])) . '</p></div>';
}
if (!$list) echo '<p class="empty">No notifications yet.</p>';
echo '</div>';
app_end();
